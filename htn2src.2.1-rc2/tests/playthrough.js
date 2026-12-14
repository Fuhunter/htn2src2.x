#!/usr/bin/env node
/*
 * HackTheNet 2.1 playthrough test.
 *
 * Plays the game through a real browser: registers two new players, logs in,
 * crawls every in-game page reachable by links, upgrades the PC, writes mails,
 * founds and joins a cluster, posts on the cluster board, changes settings and
 * the password, and lets the admin and the test user attack a player.
 *
 * Every page is checked for PHP error output. The PHP error log (if given)
 * is checked afterwards by tests/check-log.sh. The test expects a fresh
 * database (DATABASE.DUMP.SQL).
 *
 *   HTN_URL=http://localhost:8080/ node tests/playthrough.js
 *
 * Anti-bot images (HTN_VISUAL_CONFIRMATION=1 on the server): the test solves
 * them like a player who can read the image, by asking the database for the
 * characters. HTN_TEST_DB_CMD must then be a command that runs one SQL query
 * given as its last argument and prints the result, e.g.
 *   HTN_TEST_DB_CMD="mysql -uroot htn_server1 -N -e"
 *   HTN_TEST_DB_CMD="docker compose exec -T db mysql -uhtn -phtn htn_server1 -N -e"
 */
const { chromium } = require('playwright');
// Passwort der mitgelieferten Admin-/Test-Accounts (docker compose: HTN_ADMIN_PASSWORD)
const ADMIN_PW = process.env.HTN_ADMIN_PASSWORD || 'htn-test-admin';
const { execFileSync } = require('child_process');

const BASE = (process.env.HTN_URL || 'http://localhost:8080/').replace(/\/?$/, '/');
const DB_CMD = process.env.HTN_TEST_DB_CMD || '';
const RUN = Date.now().toString(36).slice(-5);
const failures = [];
let pagesVisited = 0;
let captchasSolved = 0;

function fail(msg) {
  failures.push(msg);
  console.log('  FAIL: ' + msg);
}

const BAD_OUTPUT = [
  /Fatal error/i, /Parse error/i, /<b>Warning<\/b>/i, /<b>Notice<\/b>/i, /<b>Deprecated<\/b>/i,
  /Uncaught/i, /Datenbankfehler/, /caused an error/, /Datenbankzugriff gescheitert/,
  /Fehler beim Auswaehlen/, /FATAL ERROR/,
  /Ungültige Anforderung|Ung&uuml;ltige Anforderung/, /Sitzung ung/,
];

function sql(query) {
  const parts = DB_CMD.split(/\s+/).filter(Boolean);
  return execFileSync(parts[0], [...parts.slice(1), query], { encoding: 'utf8' }).trim();
}

let currentNick = null;

// Anti-Bot-Bildchen: Bild laden (muss ein PNG sein) und Zeichen eintippen
async function solveCaptcha(page) {
  if (!(await page.$('form[action*="verify.php"]'))) return false;
  if (!DB_CMD) { fail('anti-bot image shown, but HTN_TEST_DB_CMD is not set'); return false; }
  const src = await page.getAttribute('form[action*="verify.php"] img', 'src');
  const img = await page.request.get(new URL(src.replace(/&amp;/g, '&'), page.url()).href);
  const body = await img.body();
  if (img.headers()['content-type'] !== 'image/png' || body.slice(1, 4).toString() !== 'PNG') {
    fail('anti-bot image is not a PNG');
  }
  const chars = sql(`SELECT v.chars FROM users u JOIN verifyimgs v ON v.id=u.verifyimg WHERE u.name='${currentNick.replace(/'/g, "''")}'`);
  if (!chars) { fail('anti-bot image: no characters in the database (run php new_images.php)'); return false; }
  await page.fill('input[name=chars]', chars);
  await Promise.all([page.waitForNavigation(), page.$eval('form[action*="verify.php"]', f => f.submit())]);
  captchasSolved++;
  return true;
}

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

async function go(page, url, what) {
  const target = url.startsWith('http') ? url : BASE + url;
  let resp = await page.goto(target);
  if (await solveCaptcha(page)) resp = await page.goto(target);
  if (resp && resp.status() >= 500) fail(`${what}: HTTP ${resp.status()}`);
  await check(page, what || url);
}

function sidOf(page) {
  const m = page.url().match(/sid=([0-9a-zA-Z]+)/);
  return m ? m[1] : null;
}

async function register(page, nick, country) {
  console.log(`Register ${nick} (${country})`);
  await go(page, 'pub.php?a=register', 'register form');
  await page.fill('#_nick', nick);
  await page.fill('#_email', `${nick.toLowerCase()}@example.invalid`);
  await page.selectOption('select[name=country]', country);
  await Promise.all([page.waitForNavigation(), page.click('#register-step1 input[type=submit]')]);
  await check(page, 'register step 2');
  const pwd = await page.textContent('#regpwd').catch(() => null);
  if (!pwd) { fail(`no password shown for ${nick}`); return null; }
  // Ein zweiter Aufruf darf das Passwort nicht noch einmal zeigen
  const again = await page.context().newPage();
  await again.goto(page.url());
  if ((await again.content()).includes(pwd)) fail('registration page shows the password twice');
  await again.close();
  const link = await page.getAttribute('#register-step3 a', 'href');
  await go(page, link, 'activate account');
  if (!/Account aktiviert/.test(await page.content())) fail(`activation failed for ${nick}`);
  return pwd;
}

async function login(page, nick, pwd) {
  currentNick = nick;
  for (let attempt = 0; attempt < 3; attempt++) {
    await go(page, 'pub.php', 'start page');
    await page.fill('#public-login input[name=nick]', nick);
    await page.fill('#public-login input[name=pwd]', pwd);
    await Promise.all([page.waitForNavigation(), page.click('#public-login input[type=submit]')]);
    // Beim ersten Login nach UPDATE_INTERVAL berechnet der Server die Punkte
    if (/Kalkulation der Punktest/.test(await page.content())) continue;
    if (await solveCaptcha(page)) await check(page, 'after anti-bot image');
    await check(page, `login ${nick}`);
    const sid = sidOf(page);
    if (!sid) {
      fail(`login ${nick} failed: ${page.url()}`);
      throw new Error(`login ${nick} failed: ` + (await page.textContent('body')).replace(/\s+/g, ' ').slice(0, 300));
    }
    return sid;
  }
  fail(`login ${nick}: server keeps calculating`);
  throw new Error('server keeps calculating');
}

const SKIP = /secret\.php|logout|a=delete|delacc|do_leave|delcluster|leave|derefer|kick|lockacc|unlockacc|movepc|javascript:|mailto:|redir=|#$/i;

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
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');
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
  else await go(page, `login.php?a=logout&sid=${sid}`, 'logout');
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
  const pw1 = await register(page, p1, 'deutschland');
  const pw2 = await register(page, p2, 'usa');
  if (!pw1 || !pw2) throw new Error('registration failed');

  // ---- Spieler 1 ----
  let sid = await login(page, p1, pw1);
  console.log(`Play as ${p1}`);
  await crawl(page, sid, 120);

  // PC auswählen und Upgrades starten
  await go(page, `game.php?m=start&sid=${sid}`, 'overview');
  const pcLink = await page.$('a[href*="selpc"]');
  const p1pc = pcLink ? ((await pcLink.getAttribute('href')).match(/pcid=(\d+)/) || [])[1] : null;
  if (pcLink) { await Promise.all([page.waitForNavigation(), pcLink.click()]); await check(page, 'select pc'); }
  await go(page, `game.php?m=pc&sid=${sid}`, 'pc');
  const p1ip = ((await page.textContent('body')).match(/10\.47\.\d+\.\d+/) || [])[0];
  if (!p1ip) fail('IP of player 1 not shown');
  await go(page, `game.php?m=upgradelist&sid=${sid}`, 'upgrade list');
  const upLinks = await page.$$eval('a[href*="m=upgrade&"], a[href*="a=upgrade&"]', as => as.map(a => a.getAttribute('href')));
  if (upLinks.length === 0) fail('no upgrade possible for a new player');
  for (const href of upLinks.slice(0, 2)) await go(page, href.replace(/&amp;/g, '&'), 'start upgrade');
  await go(page, `game.php?m=upgradelist&sid=${sid}`, 'upgrade list after upgrade');
  if (!(await page.$('a[href*="cancelupgrade"]'))) fail('started upgrades are not listed');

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
    await go(page, `cboard.php?a=board&sid=${sid}`, 'board');
    if (!/Willkommen/.test(await page.content())) fail('board post not listed');
  } else fail('board: no post form');

  // Optionen speichern, Passwort ändern
  await go(page, `user.php?a=config&sid=${sid}`, 'settings');
  await page.fill('form[action*="saveconfig"] input[name=ort]', 'Köln');
  await submitForm(page, 'form[action*="saveconfig"]', 'save settings');
  await go(page, `user.php?a=config&sid=${sid}`, 'settings');
  if ((await page.inputValue('form[action*="saveconfig"] input[name=ort]')) !== 'Köln') fail('settings not saved');
  await page.fill('input[name=oldpwd]', pw1);
  await page.fill('form[action*="newpwd"] input[name=pwd]', 'neues-passwort');
  await submitForm(page, 'form[action*="newpwd"]', 'change password');
  if (!/Passwort ge/.test(await page.content())) fail('password change failed');
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

  // ---- Spieler 2: Mail lesen, Aufnahme in den Cluster beantragen ----
  sid = await login(page, p2, pw2);
  console.log(`Play as ${p2}`);
  await go(page, `mail.php?m=start&sid=${sid}`, 'inbox');
  if (!/Hallo Bravo/.test(await page.content())) fail('mail from player 1 not in inbox');
  const mailLink = await page.$('a[href*="a=read"]');
  if (mailLink) {
    await Promise.all([page.waitForNavigation(), mailLink.click()]); await check(page, 'read mail');
    if (!/Umlauten: äöüß/.test(await page.content())) fail('mail text (UTF-8) not shown correctly');
  }
  // Über das Profil des Absenders zu seinem Cluster
  const senderLink = await page.$(`a[href*="info"][href*="user="]:has-text("${p1}")`);
  if (senderLink) { await Promise.all([page.waitForNavigation(), senderLink.click()]); await check(page, 'sender profile'); }
  else fail('sender of the mail is not linked');
  const clusterId = await page.evaluate(name => {
    const a = [...document.querySelectorAll('a[href*="cluster="]')].find(x => x.textContent.includes(name));
    return a ? (a.getAttribute('href').match(/cluster=(\d+)/) || [])[1] : null;
  }, `Testcluster ${RUN}`);
  if (!clusterId) fail('cluster of player 1 not found via profile');
  await go(page, `cluster.php?page=request1&cluster=${clusterId}&sid=${sid}`, 'cluster request form');
  await submitForm(page, 'form[action*="request2"]', 'cluster request');
  await crawl(page, sid, 60);
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

  // ---- Spieler 1 (neues Passwort) nimmt Spieler 2 auf ----
  sid = await login(page, p1, 'neues-passwort');
  await go(page, `cluster.php?page=req_verw&sid=${sid}`, 'cluster requests');
  const radio = await page.$('input[type=radio][value=yes]');
  if (!radio) fail('cluster request of player 2 not listed');
  else { await radio.check(); await submitForm(page, 'form[action*="savereqverw"]', 'accept request'); }
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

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
  // Cluster-Einstellungen nur für Admins des Clusters
  await post(`cluster.php?a=savecfg&sid=${sid}`, { name: 'Gekapert', code: 'HACK' });
  await go(page, `cluster.php?a=start&sid=${sid}`, 'cluster overview');
  if (!(await page.content()).includes(`TC${RUN}`)) fail('security: cluster member could change the cluster settings');
  // Weiterleitung und Subnetz-Parameter werden escaped
  const deref = await (await page.request.get(BASE + 'derefer.php?u=' + encodeURIComponent('http://x"><b id=xss2>y</b>'))).text();
  if (deref.includes('<b id=xss2>')) fail('security: derefer.php not escaped');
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
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

  async function attack(sid, script) {
    await go(page, `game.php?m=start&sid=${sid}`, 'overview');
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

  // ---- Admin: Scan, PC von Spieler 1 bearbeiten ----
  if (!p1ip || !p1pc) fail('IP/PC of player 1 unknown');
  sid = await login(page, 'Administrator', ADMIN_PW);
  console.log('Play as Administrator');
  await crawl(page, sid, 80);
  // Der Admin rüstet seinen PC (1) und den von TestUser (2) für Angriffe auf
  async function adminEditPc(id, values) {
    await go(page, `secret.php?a=file&type=pc&id=${id}&sid=${sid}`, 'admin: edit pc ' + id);
    for (const [f, v] of Object.entries(values)) await page.fill(`input[name=${f}]`, v);
    await submitForm(page, 'form[action*="a=save"]', 'admin: save pc ' + id);
  }
  await adminEditPc(1, { mk: '5', ips: '5' });
  await adminEditPc(2, { cpu: '12', ram: '6', mk: '8', sdk: '5', ips: '5' });
  { // erst jetzt hat der Admin-PC ein Malware-Kit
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
  const scan = await attack(sid, `TARGET ${p1ip}\nREMOTE SCAN\nMSG { Hallo! }`);
  if (!/Remote Scan/i.test(scan)) fail('scan did not run');
  // Neue Spieler sind geschützt; der Admin baut die Verteidigung aus, damit sie angreifbar werden
  await adminEditPc(p1pc, { fw: '5', av: '5', ids: '5' });
  await go(page, `ranking.php?m=ranking&sid=${sid}`, 'ranking');
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

  // ---- TestUser: echter Angriff (Kampfberechnung) ----
  sid = await login(page, 'TestUser', ADMIN_PW);
  console.log('Play as TestUser (attacks ' + p1 + ')');
  const r = await attack(sid, `TARGET ${p1ip}\nREMOTE SMASH FIREWALL`);
  if (!/Remote Smash/i.test(r) || !/erfolgreich|abgeblockt/i.test(r)) fail('no attack result shown');
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

  // ---- Spieler 1 sieht den Angriff ----
  sid = await login(page, p1, 'neues-passwort');
  await go(page, `mail.php?m=start&sid=${sid}`, 'inbox of victim');
  if (!/SMASH-Angriff/.test(await page.content())) fail('victim got no system message about the attack');
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

  // ---- Passwort vergessen: einmaliger Link statt sofortigem Zurücksetzen ----
  await checkPasswordReset(page, p1, `${p1.toLowerCase()}@example.invalid`, 'neues-passwort');

  await browser.close();
  console.log(`\n${pagesVisited} page loads, ${captchasSolved} anti-bot images solved, ${failures.length} failures`);
  process.exit(failures.length ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
