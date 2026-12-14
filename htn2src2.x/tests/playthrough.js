#!/usr/bin/env node
/*
 * HackTheNet 2.x playthrough test.
 *
 * Plays the game through a real browser: registers two new players (with the
 * world map), logs in, solves the hourly session confirmation (captcha),
 * crawls every in-game page reachable by links, upgrades the PC, writes
 * mails, founds and joins a cluster, posts on the cluster board, changes
 * settings and the password, uses the notepad and PC search, lets an admin
 * use the admin control panel and attack a player.
 *
 * Every page is checked for PHP error output. The PHP error log (if given)
 * is checked afterwards by tests/check-log.sh.
 *
 * The captcha code is read from the database like a human reads the image,
 * so the test needs a command that runs SQL:
 *
 *   HTN_URL=http://localhost:8080/ \
 *   HTN_SQL="mysql -h127.0.0.1 -uhtn -phtn htn_server1" node tests/playthrough.js
 *
 * With docker compose:
 *   HTN_SQL="docker compose exec -T db mysql -uhtn -phtn htn_server1" ...
 *
 * The test expects a fresh database (DATABASE.DUMP.SQL) and the game running
 * with HTN_ACTIVATION_PER_EMAIL=0 (activation link shown instead of mailed).
 */
const { chromium } = require('playwright');
// Passwort der mitgelieferten Admin-/Test-Accounts (docker compose: HTN_ADMIN_PASSWORD)
const ADMIN_PW = process.env.HTN_ADMIN_PASSWORD || 'htn-test-admin';
const { execSync } = require('child_process');

const BASE = (process.env.HTN_URL || 'http://localhost:8080/').replace(/\/?$/, '/');
const SQL = process.env.HTN_SQL || 'mysql -h127.0.0.1 -uhtn -phtn htn_server1';
const RUN = Date.now().toString(36).slice(-5);
const failures = [];
let pagesVisited = 0;

function fail(msg) {
  failures.push(msg);
  console.log('  FAIL: ' + msg);
}

function sql(query) {
  return execSync(`${SQL} -N -B`, { input: query, stdio: ['pipe', 'pipe', 'ignore'] }).toString().trim();
}

const BAD_OUTPUT = [
  /Fatal error/i, /Parse error/i, /<b>Warning<\/b>/i, /<b>Notice<\/b>/i, /<b>Deprecated<\/b>/i,
  /Uncaught/i, /Datenbankfehler/, /caused an error/, /Datenbankzugriff gescheitert/,
  /Ungültige Anforderung|Ung&uuml;ltige Anforderung/, /Sitzung ung/, /Hacking attempt/,
  /INVALID SESSION/, /Fehler beim Auswaehlen/,
];

async function check(page, what) {
  pagesVisited++;
  const html = await page.content();
  for (const re of BAD_OUTPUT) {
    if (re.test(html)) {
      fail(`${what}: page contains ${re} (${page.url()})`);
      return false;
    }
  }
  return true;
}

// Stündliche Session-Bestätigung: Code "vom Bild abtippen"
async function confirmSession(page, nick) {
  if (!(await page.$('#confirm-session'))) return;
  const code = sql(`SELECT v.chars FROM users u JOIN verifyimgs v ON v.id=u.verifyimg WHERE u.name='${nick}'`);
  const img = await page.$('#confirm-session img');
  if (img) {
    const ok = await img.evaluate(i => i.complete && i.naturalWidth === 100);
    if (!ok) fail('captcha image not rendered');
  }
  await page.fill('#confirm-session input[name=chars]', code);
  await Promise.all([page.waitForNavigation(), page.click('#confirm-session input[type=submit]')]);
  await check(page, 'session confirmation');
  if (await page.$('#confirm-session')) fail('session confirmation did not accept the code');
}

let currentNick = null;

async function go(page, url, what) {
  const resp = await page.goto(url.startsWith('http') ? url : BASE + url);
  if (resp && resp.status() >= 500) fail(`${what}: HTTP ${resp.status()}`);
  if (currentNick && (await page.$('#confirm-session'))) await confirmSession(page, currentNick);
  await check(page, what || url);
}

function sidOf(page) {
  const m = page.url().match(/sid=([0-9a-zA-Z]+)/);
  return m ? m[1] : null;
}

async function register(page, nick, pwd, country) {
  console.log(`Register ${nick} (${country})`);
  await go(page, 'pub.php?a=register', 'register form');
  await page.fill('#_nick', nick);
  await page.fill('#_email', `${nick.toLowerCase()}@example.invalid`);
  await page.fill('#_password', pwd);
  await Promise.all([page.waitForNavigation(), page.click('#register-step1 input[type=submit]')]);
  await check(page, 'register step 2');
  // Weltkarte -> Kontinent -> Land, wie ein Spieler
  const continent = { deutschland: 'europa', usa: 'amerika', japan: 'asien' }[country];
  // <area>-Elemente einer Image-Map gelten für Playwright als unsichtbar
  await page.$eval(`area[href="javascript:showMap('${continent}')"]`, a => a.click());
  await Promise.all([page.waitForNavigation(),
    page.$eval(`area[href*="selectCountry('${country}')"]`, a => a.click())]);
  await check(page, 'register step 3');
  const text = await page.textContent('#register-step3');
  if (!text.includes(`Passwort: ${pwd}`)) fail(`chosen password not confirmed for ${nick}`);
  const link = await page.getAttribute('#register-step3 a[href*="regactivate"]', 'href');
  if (!link) { fail(`no activation link for ${nick}`); return false; }
  await go(page, link, 'activate account');
  if (!/Account aktiviert/.test(await page.content())) { fail(`activation failed for ${nick}`); return false; }
  return true;
}

async function login(page, nick, pwd) {
  for (let attempt = 0; attempt < 3; attempt++) {
    await go(page, 'pub.php', 'start page');
    await page.fill('input[name=nick]', nick);
    await page.fill('input[name=pwd]', pwd);
    await Promise.all([page.waitForNavigation(), page.click('#public-login input[type=submit]')]);
    // Beim ersten Login nach UPDATE_INTERVAL berechnet der Server die Punkte
    if (/Kalkulation der Punktest/.test(await page.content())) continue;
    currentNick = nick;
    await confirmSession(page, nick);
    await check(page, `login ${nick}`);
    const sid = sidOf(page);
    if (!sid) fail(`login ${nick} failed: ${page.url()}`);
    return sid;
  }
  fail(`login ${nick}: server keeps calculating`);
  return null;
}

async function logout(page, sid) {
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');
  currentNick = null;
}

// Links, die Daten löschen, die Runde beenden oder das Spiel sperren
const SKIP = /secret\.php|logout|a=delete|delacc|do_leave|delcluster|leave|derefer|kick|javascript:|mailto:|redir=|do=pcs|do=newround|do=server|#$/i;

async function crawl(page, sid, limit) {
  const seen = new Set();
  const queue = [`game.php?m=start&sid=${sid}`];
  while (queue.length && seen.size < limit) {
    const url = queue.shift();
    const key = url.replace(/sid=[^&]+/, '').replace(/#.*/, '');
    if (seen.has(key)) continue;
    seen.add(key);
    await go(page, url, 'crawl ' + key);
    const links = await page.$$eval('a[href]', as => as.map(a => a.getAttribute('href')));
    for (let href of links) {
      if (!href || SKIP.test(href) || /^https?:/.test(href) || !/sid=/.test(href)) continue;
      href = href.replace(/&amp;/g, '&').replace(/^\.\//, '');
      if (!seen.has(href.replace(/sid=[^&]+/, '').replace(/#.*/, ''))) queue.push(href);
    }
  }
  console.log(`  crawled ${seen.size} pages`);
}

async function submitForm(page, formSelector, what) {
  await Promise.all([page.waitForNavigation(), page.$eval(formSelector, f => f.submit())]);
  if (currentNick && (await page.$('#confirm-session'))) await confirmSession(page, currentNick);
  await check(page, what);
}

// Passwort vergessen: Die Mails landen im Test über HTN_MAIL_LOG in einer Datei
// im Web-Container; HTN_MAIL_CMD gibt sie aus (z. B. docker compose exec -T web cat /tmp/htn-mail.log).
const MAIL_CMD = process.env.HTN_MAIL_CMD || '';
function resetLinks(uid) {
  let out = '';
  try { out = require('child_process').execSync(MAIL_CMD, { stdio: ['ignore', 'pipe', 'ignore'] }).toString(); } catch (e) { return []; }
  return [...out.matchAll(/pub\.php\?a=newpwdconfirm&\S+/g)].map(m => m[0]).filter(l => uid === '' || l.includes(`&u=${uid}&`));
}

async function requestNewPassword(page, nick, email) {
  await go(page, 'pub.php?d=newpwd', 'new password form');
  await page.fill('#public-newpwd input[name=nick]', nick);
  await page.fill('#public-newpwd input[name=email]', email);
  await submitForm(page, '#public-newpwd form', 'request new password');
  return page.$eval('.content .important', e => e.innerHTML).catch(() => '');
}

async function tryLogin(page, nick, pwd) {
  try { return await login(page, nick, pwd); } catch (e) { return null; }
}

async function checkPasswordReset(page, nick, email, oldPwd) {
  console.log(`Password reset for ${nick}`);
  if (!MAIL_CMD) { fail('HTN_MAIL_CMD not set: password reset link cannot be read'); return null; }
  const before = resetLinks('').length;
  const known = await requestNewPassword(page, nick, email);
  const unknown = await requestNewPassword(page, 'niemand' + RUN, 'niemand' + RUN + '@example.invalid');
  const wrongMail = await requestNewPassword(page, nick, 'falsch' + RUN + '@example.invalid');
  if (known !== unknown || known !== wrongMail) fail('password reset: answer reveals whether the account exists');
  if (!/Link/.test(known)) fail('password reset: no confirmation message');
  // Die Anfrage allein ändert nichts
  let sid = await tryLogin(page, nick, oldPwd);
  if (!sid) { fail('password reset: old password stopped working after the request'); return null; }
  await logout(page, sid);
  const all = resetLinks('');
  const link = all.length > before ? all[all.length - 1] : null;
  if (!link) { fail('password reset: no mail with a link was sent'); return null; }
  const id = (link.match(/&u=(\d+)/) || [])[1];
  if (resetLinks(id).length !== 1) fail('password reset: more than one mail sent (rate limit)');
  // Gefälschtes Token, Token eines anderen Accounts
  await go(page, link.replace(/t=[0-9a-f]+/, 't=' + '0'.repeat(32)), 'forged reset link');
  if (await page.$('#newpwd')) fail('password reset: forged token accepted');
  await go(page, link.replace(/&u=\d+/, `&u=${id === '1' ? 2 : 1}`), 'reset link for another user');
  if (await page.$('#newpwd')) fail('password reset: token accepted for another user');
  // Echter Link, dann ein zweites Mal
  await go(page, link, 'reset link');
  const pwd = await page.textContent('#newpwd').catch(() => null);
  if (!pwd) { fail('password reset: valid link did not set a new password'); return null; }
  await go(page, link, 'reused reset link');
  if (await page.$('#newpwd')) fail('password reset: link could be used twice');
  sid = await tryLogin(page, nick, pwd.trim());
  if (!sid) fail('password reset: new password does not work');
  else await logout(page, sid);
  return pwd.trim();
}

(async () => {
  const browser = await chromium.launch();
  const ctx = await browser.newContext();
  const page = await ctx.newPage();
  page.on('pageerror', e => console.log('  (js) ' + e.message));

  await go(page, 'pub.php', 'start page');
  for (const d of ['faq', 'credits', 'rules', 'impressum', 'stats', 'newpwd']) {
    await go(page, `pub.php?d=${d}`, `public page ${d}`);
  }

  const p1 = `Alpha${RUN}`, p2 = `Bravo${RUN}`;
  const pw1 = 'geheim-alpha', pw2 = 'geheim-bravo';
  if (!(await register(page, p1, pw1, 'deutschland')) || !(await register(page, p2, pw2, 'usa'))) {
    throw new Error('registration failed');
  }

  // ---- Spieler 1 ----
  let sid = await login(page, p1, pw1);
  console.log(`Play as ${p1}`);
  await crawl(page, sid, 120);

  // PC auswählen und Upgrades starten
  await go(page, `game.php?m=pcs&sid=${sid}`, 'pc list');
  const pcLink = await page.$('a[href*="a=selpc"]');
  const p1pc = pcLink ? ((await pcLink.getAttribute('href')).match(/pcid=(\d+)/) || [])[1] : null;
  if (pcLink) { await Promise.all([page.waitForNavigation(), pcLink.click()]); await check(page, 'select pc'); }
  else fail('no PC link for player 1');
  const p1ip = ((await page.textContent('body')).match(/10\.47\.\d+\.\d+/) || [])[0];
  if (!p1ip) fail('IP of player 1 not shown');
  await go(page, `game.php?m=upgradelist&sid=${sid}`, 'upgrade list');
  const upLinks = await page.$$eval('a[href*="m=upgrade&"], a[href*="a=upgrade&"]', as => as.map(a => a.getAttribute('href')));
  if (upLinks.length === 0) fail('no upgrade possible for a new player');
  for (const href of upLinks.slice(0, 2)) await go(page, href.replace(/&amp;/g, '&'), 'start upgrade');
  await go(page, `game.php?m=upgradelist&sid=${sid}`, 'upgrade list after upgrade');
  if (!/Abbrechen|cancelupgrade/i.test(await page.content())) fail('started upgrade not listed');

  // Notiz und PC-Suche (neu in 2.x)
  await go(page, `game.php?m=notiz&sid=${sid}`, 'notepad');
  await page.fill('form[name=frm] textarea', 'Meine Notiz – äöü');
  await submitForm(page, 'form[name=frm]', 'save notepad');
  await go(page, `game.php?m=notiz&sid=${sid}`, 'notepad');
  if (!(await page.content()).includes('Meine Notiz – äöü')) fail('notepad not saved');
  await go(page, `game.php?m=pc_suche&sid=${sid}`, 'pc search');
  if (await page.$('form[name=frm] textarea')) {
    await page.fill('form[name=frm] textarea', 'POINTS >= 0');
    await submitForm(page, 'form[name=frm]', 'pc search execute');
  } else fail('pc search: no form');

  // Mail an Spieler 2
  await go(page, `mail.php?m=newmailform&sid=${sid}`, 'new mail form');
  await page.fill('form[action*="sendmail"] input[name=recipient]', p2).catch(() => fail('mail form: recipient field'));
  await page.fill('form[action*="sendmail"] input[name=subject]', 'Hallo Bravo – Grüße');
  await page.fill('form[action*="sendmail"] textarea[name=text]', 'Testnachricht mit Umlauten: äöüß');
  await submitForm(page, 'form[action*="sendmail"]', 'send mail');

  // Cluster gründen
  await go(page, `cluster.php?a=start&sid=${sid}`, 'cluster start');
  await page.fill('form[action*="page=found"] input[name=name]', `Testcluster ${RUN}`);
  await page.fill('form[action*="page=found"] input[name=code]', `TC${RUN}`);
  await submitForm(page, 'form[action*="page=found"]', 'found cluster');
  await crawl(page, sid, 60);

  // Cluster-Board
  await go(page, `cboard.php?a=newthreadform&sid=${sid}`, 'board new thread form');
  if (await page.$('form[name=formular]')) {
    await page.fill('form[name=formular] input[name=title]', 'Willkommen').catch(() => {});
    await page.fill('form[name=formular] textarea[name=text]', 'Erster Beitrag – äöü');
    await submitForm(page, 'form[name=formular]', 'post on board');
    if (!(await page.content()).includes('Willkommen')) fail('board post not shown');
  } else fail('board: no post form');

  // Optionen speichern, Passwort ändern
  await go(page, `user.php?a=config&sid=${sid}`, 'settings');
  await submitForm(page, 'form[action*="saveconfig"]', 'save settings');
  await go(page, `user.php?a=config&sid=${sid}`, 'settings');
  await page.fill('input[name=oldpwd]', pw1);
  await page.fill('form[action*="newpwd"] input[name=pwd]', 'neues-passwort');
  await submitForm(page, 'form[action*="newpwd"]', 'change password');
  if (!/Passwort ge/.test(await page.content())) fail('password change failed');
  await logout(page, sid);

  // ---- Spieler 2: Mail lesen, Aufnahme in den Cluster beantragen ----
  sid = await login(page, p2, pw2);
  console.log(`Play as ${p2}`);
  await go(page, `mail.php?m=start&sid=${sid}`, 'inbox');
  if (!/Hallo Bravo/.test(await page.content())) fail('mail from player 1 not in inbox');
  const mailLink = await page.$('a[href*="a=read"]');
  if (mailLink) {
    await Promise.all([page.waitForNavigation(), mailLink.click()]); await check(page, 'read mail');
    if (!/Umlauten: äöüß/.test(await page.content())) fail('mail text (UTF-8) not shown correctly');
  } else fail('no link to read the mail');
  // Über das Profil des Absenders zu seinem Cluster
  const senderLink = await page.$(`a[href*="info"][href*="user="]:has-text("${p1}")`);
  if (senderLink) { await Promise.all([page.waitForNavigation(), senderLink.click()]); await check(page, 'sender profile'); }
  else await go(page, `ranking.php?m=ranking&sid=${sid}`, 'ranking');
  const clusterId = await page.evaluate(code => {
    const a = [...document.querySelectorAll('a[href*="cluster="]')].find(x => x.textContent.includes(code));
    return a ? (a.getAttribute('href').match(/cluster=(\d+)/) || [])[1] : null;
  }, `Testcluster ${RUN}`);
  if (!clusterId) fail('cluster of player 1 not found via profile');
  await go(page, `cluster.php?page=request1&cluster=${clusterId}&sid=${sid}`, 'cluster request form');
  await submitForm(page, 'form[action*="request2"]', 'cluster request');
  await crawl(page, sid, 60);
  await logout(page, sid);

  // ---- Spieler 1 (neues Passwort) nimmt Spieler 2 auf ----
  sid = await login(page, p1, 'neues-passwort');
  await go(page, `cluster.php?page=req_verw&sid=${sid}`, 'cluster requests');
  const radio = await page.$('input[type=radio][value=yes]');
  if (!radio) fail('cluster request of player 2 not listed');
  else { await radio.check(); await submitForm(page, 'form[action*="savereqverw"]', 'accept request'); }
  await logout(page, sid);

  // ---- Spieler 2 tritt bei ----
  sid = await login(page, p2, pw2);
  await go(page, `cluster.php?page=join&cluster=${clusterId}&sid=${sid}`, 'join cluster');
  await go(page, `cluster.php?a=start&sid=${sid}`, 'cluster overview');
  if (!(await page.content()).includes(`TC${RUN}`)) fail('player 2 did not join the cluster');

  // ---- Sicherheit (Spieler 2 ist einfaches Cluster-Mitglied) ----
  console.log('Security checks as ' + p2);
  const post = async (url, form) => {
    const res = await page.request.post(BASE + url, { form });
    pagesVisited++;
    return res.text();
  };
  await go(page, `game.php?m=pcs&sid=${sid}`, 'pc list');
  const p2link = await page.$('a[href*="a=selpc"]');
  const p2pc = p2link ? ((await p2link.getAttribute('href')).match(/pcid=(\d+)/) || [])[1] : null;
  if (!p2pc || !p1pc) fail('security: PC ids unknown');
  else {
    // Überweisung / Angriff nur mit eigenen PCs
    if (!/berweisung ung/.test(await post(`game.php?a=transfer&sid=${sid}`, { pc: p2pc, tcode: 'x' }))) fail('security: transfer with own PC not processed');
    if ((await post(`game.php?a=transfer&sid=${sid}`, { pc: p1pc, tcode: 'x' })).trim() !== '') fail('security: transfer with a foreign PC accepted');
    // PC-Namen werden escaped gespeichert
    await post(`game.php?a=renamepcs&sid=${sid}`, { ['pc' + p2pc]: '<b id=xss1>X</b>' });
    await go(page, `game.php?m=pcs&sid=${sid}`, 'pc list after rename');
    if (await page.$('#xss1')) fail('security: PC name not escaped');
  }
  // Rundmail und Cluster-Einstellungen nur für Admins des Clusters
  await post(`cluster.php?a=clustermsg&sid=${sid}`, { new: '1', subject: 'xss3', text: '<b>x</b>' });
  if (sql("SELECT COUNT(*) FROM mails WHERE subject LIKE '%xss3%'") !== '0') fail('security: cluster member could send a cluster mail');
  await post(`cluster.php?a=savecfg&sid=${sid}`, { name: 'Gekapert', code: 'HACK' });
  await go(page, `cluster.php?a=start&sid=${sid}`, 'cluster overview');
  if (!(await page.content()).includes(`TC${RUN}`)) fail('security: cluster member could change the cluster settings');
  // Weiterleitung escaped die URL
  const deref = await (await page.request.get(BASE + 'derefer.php?u=' + encodeURIComponent('http://x"><b id=xss2>y</b>'))).text();
  if (deref.includes('<b id=xss2>')) fail('security: derefer.php not escaped');
  // Subnetz-Parameter wird gefiltert
  await page.goto(BASE + `game.php?m=subnet&subnet=${encodeURIComponent('1<b id=xss4>')}&sid=${sid}`);
  if (await page.$('#xss4')) fail('security: subnet parameter not escaped');
  // Session-ID allein reicht nicht: ohne Sitzungs-Cookie wird die Spiel-URL abgelehnt
  {
    const bare = await browser.newContext();
    const bp = await bare.newPage();
    await bp.goto(BASE + `game.php?m=start&sid=${sid}`);
    if (!/Sitzung ung/.test(await bp.content())) fail('security: game page opened with sid but without session cookie');
    await bp.goto(BASE + `verify.php?a=image&sid=${sid}`);
    if (!/Session-ID unbekannt/.test(await bp.content())) fail('security: verify.php accepted sid without session cookie');
    await bp.goto(BASE + `login.php?a=logout&sid=${sid}`);
    await bare.close();
    pagesVisited += 3;
    await go(page, `game.php?m=start&sid=${sid}`, 'game page still works with cookie');
  }
  await logout(page, sid);

  async function attack(sid, script) {
    await go(page, `game.php?m=pcs&sid=${sid}`, 'pc list');
    const own = await page.$('a[href*="a=selpc"]');
    if (own) { await Promise.all([page.waitForNavigation(), own.click()]); await check(page, 'select pc'); }
    await go(page, `battle.php?m=opc&sid=${sid}`, 'operation center');
    if (!(await page.$('textarea[name=code]'))) {
      fail('operation center not available (attack cooldown? the test expects a fresh database): '
        + (await page.textContent('#attacks').catch(() => '')).replace(/\s+/g, ' ').slice(0, 200));
      return '';
    }
    await page.fill('textarea[name=code]', script);
    await submitForm(page, 'form[name=frm]', 'attack script');
    if (!(await page.$('input[name=acode]'))) {
      fail('attack was not accepted: ' + (await page.textContent('#attacks')).replace(/\s+/g, ' ').slice(0, 300));
      return '';
    }
    await submitForm(page, 'form:has(input[name=acode])', 'attack confirm');
    if (await page.$('form[action*="a=execute"]')) await submitForm(page, 'form[action*="a=execute"]', 'attack execute');
    const result = (await page.textContent('#attacks').catch(() => '')).replace(/\s+/g, ' ');
    console.log('  attack result: ' + result.slice(0, 160));
    return result;
  }

  // ---- Admin: Admin-Bereich, Scan, PC von Spieler 1 bearbeiten ----
  if (!p1ip || !p1pc) fail('IP/PC of player 1 unknown');
  sid = await login(page, 'Administrator', ADMIN_PW);
  console.log('Play as Administrator');
  {
    const post = async (url, form) => { const res = await page.request.post(BASE + url, { form }); pagesVisited++; return res.text(); };
    await go(page, `game.php?m=pcs&sid=${sid}`, 'admin pc list');
    const al = await page.$('a[href*="a=selpc"]');
    const adminPc = al ? ((await al.getAttribute('href')).match(/pcid=(\d+)/) || [])[1] : null;
    if (!adminPc || !p1pc) fail('security: admin/player PC id unknown');
    else {
      if (!/Operation Center/.test(await post(`battle.php?a=opc_submit&sid=${sid}`, { pcid: adminPc, code: '' }))) fail('security: opc_submit with own PC not processed');
      if ((await post(`battle.php?a=opc_submit&sid=${sid}`, { pcid: p1pc, code: '' })).trim() !== '') fail('security: attack with a foreign PC accepted');
    }
  }
  await crawl(page, sid, 100);
  await go(page, `user.php?a=acp&sid=${sid}`, 'admin control panel');
  for (const d of ['logs', 'sysmsg', 'fillcountry', 'server', 'newround']) {
    await go(page, `user.php?a=acp&do=${d}&sid=${sid}`, `acp ${d}`);
  }
  await go(page, `user.php?a=acp&do=logs&log=ip&sid=${sid}`, 'acp ip log');
  // Systemnachricht an alle Spieler
  await go(page, `user.php?a=acp&do=sysmsg&sid=${sid}`, 'acp sysmsg');
  if (await page.$('form textarea[name=text]')) {
    await page.fill('form textarea[name=text]', 'Wartung heute – äöü');
    await submitForm(page, 'form:has(textarea[name=text])', 'acp send sysmsg');
  } else fail('acp sysmsg: no form');
  await attack(sid, `TARGET ${p1ip}\nREMOTE SCAN\nMSG { Hallo! }`);
  // Neue Spieler sind geschützt; der Admin baut die Verteidigung aus, damit sie angreifbar werden
  await go(page, `secret.php?a=file&type=pc&id=${p1pc}&sid=${sid}`, 'admin: edit pc');
  for (const f of ['fw', 'av', 'ids']) await page.fill(`input[name=${f}]`, '5');
  await submitForm(page, 'form[action*="a=save"]', 'admin: save pc');
  await go(page, `ranking.php?m=ranking&sid=${sid}`, 'ranking');
  await logout(page, sid);

  // ---- Administrator2: echter Angriff (Kampfberechnung) ----
  sid = await login(page, 'Administrator2', ADMIN_PW);
  console.log('Play as Administrator2 (attacks ' + p1 + ')');
  const r = await attack(sid, `TARGET ${p1ip}\nREMOTE SMASH CPU`);
  if (!/Angriff|erfolgreich|gescheitert|bemerkt/i.test(r)) fail('no attack result shown');
  await logout(page, sid);

  // ---- Spieler 1 sieht den Angriff und die Systemnachricht ----
  sid = await login(page, p1, 'neues-passwort');
  await go(page, `mail.php?m=start&sid=${sid}`, 'inbox of victim');
  if (!/Wartung heute/.test(await page.content())) fail('system message from admin not received');
  await logout(page, sid);

  // ---- Registrierung: Feldtrenner '|' / Zeilenumbrüche im Land und in der E-Mail ----
  console.log('Security checks: registration fields');
  {
    const reg = async (url, form) => { pagesVisited++; return (await page.request.post(BASE + url, { form })).text(); };
    const nick = `Cntry${RUN}`;
    let html = await reg('pub.php?a=regsubmit', { server: '1', nick, email: `x|1|${nick}@example.invalid`, password: 'geheim-cntry' });
    if (/name="code"/.test(html)) fail("security: registration accepted an email address with '|'");
    html = await reg('pub.php?a=regsubmit', { server: '1', nick, email: `${nick.toLowerCase()}@example.invalid`, password: 'geheim-cntry', country: 'deutschland|yes' });
    const code = (html.match(/name="code" value="([a-z0-9]+)"/i) || [])[1];
    if (!code) fail('security: registration step 1 failed');
    else {
      for (const bad of ['deutschland|yes', 'deutschland\n|yes', 'deutschland\r\nyes']) {
        html = await reg('pub.php?a=regsubmit2', { code, country: bad });
        if (!/hle ein Land auf der Karte/.test(html)) fail(`security: country ${JSON.stringify(bad)} accepted`);
      }
      html = await reg('pub.php?a=regsubmit2', { code, country: 'deutschland' });
      const act = (html.match(/href="([^"]*regactivate[^"]*)"/) || [])[1];
      if (!act) fail('security: registration with a valid country failed');
      else {
        await go(page, act.replace(/&amp;/g, '&'), 'activate account (country check)');
        const row = sql(`SELECT CONCAT(bigacc, '/', extacc_id, '/', email) FROM users WHERE name='${nick}'`);
        if (row !== `no//${nick.toLowerCase()}@example.invalid`) fail(`security: registration stored unexpected values: ${row}`);
      }
    }
  }

  // ---- Passwort vergessen: einmaliger Link statt sofortigem Zurücksetzen ----
  await checkPasswordReset(page, p1, `${p1.toLowerCase()}@example.invalid`, 'neues-passwort');

  await browser.close();
  console.log(`\n${pagesVisited} page loads, ${failures.length} failures`);
  process.exit(failures.length ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
