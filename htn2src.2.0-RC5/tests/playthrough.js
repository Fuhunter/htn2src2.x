#!/usr/bin/env node
/*
 * HackTheNet playthrough test.
 *
 * Plays the game through a real browser: registers two new players, logs in,
 * crawls every in-game page reachable by links, upgrades the PC, writes mails,
 * founds and joins a cluster, posts on the cluster board, changes settings and
 * the password, and lets an admin attack a player.
 *
 * Every page is checked for PHP error output. The PHP error log (if given)
 * is checked afterwards by tests/check-log.sh.
 *
 *   HTN_URL=http://localhost:8085/ node tests/playthrough.js
 */
const { chromium } = require('playwright');
const { execSync } = require('child_process');
// Passwort der mitgelieferten Admin-/Test-Accounts (docker compose: HTN_ADMIN_PASSWORD)
const ADMIN_PW = process.env.HTN_ADMIN_PASSWORD || 'htn-test-admin';

const BASE = (process.env.HTN_URL || 'http://localhost:8085/').replace(/\/?$/, '/');
const RUN = Date.now().toString(36).slice(-5);
const failures = [];
let pagesVisited = 0;

function fail(msg) {
  failures.push(msg);
  console.log('  FAIL: ' + msg);
}

const BAD_OUTPUT = [
  /Fatal error/i, /Parse error/i, /<b>Warning<\/b>/i, /<b>Notice<\/b>/i, /<b>Deprecated<\/b>/i,
  /Uncaught/i, /Datenbankfehler/, /caused an error/, /Datenbankzugriff gescheitert/,
  /Ungültige Anforderung|Ung&uuml;ltige Anforderung/, /Sitzung ung/,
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

async function go(page, url, what) {
  const resp = await page.goto(url.startsWith('http') ? url : BASE + url);
  if (resp && resp.status() >= 500) fail(`${what}: HTTP ${resp.status()}`);
  await check(page, what || url);
}

function sidOf(page) {
  const m = page.url().match(/sid=([0-9a-zA-Z]+)/);
  return m ? m[1] : null;
}

async function register(page, nick, country) {
  console.log(`Register ${nick} (${country})`);
  await go(page, 'pub.htn?a=register', 'register form');
  await page.fill('#_nick', nick);
  await page.fill('#_email', `${nick.toLowerCase()}@example.invalid`);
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
  const pwd = (text.match(/Passwort: (\S+)/) || [])[1];
  if (!pwd) { fail(`no password shown for ${nick}`); return null; }
  const link = await page.getAttribute('#register-step3 a', 'href');
  await go(page, link, 'activate account');
  if (!/Account aktiviert/.test(await page.content())) fail(`activation failed for ${nick}`);
  return pwd;
}

async function login(page, nick, pwd) {
  for (let attempt = 0; attempt < 3; attempt++) {
    await go(page, 'pub.htn', 'start page');
    await page.fill('input[name=nick]', nick);
    await page.fill('input[name=pwd]', pwd);
    await Promise.all([page.waitForNavigation(), page.click('#public-login input[type=submit]')]);
    // Beim ersten Login nach UPDATE_INTERVAL berechnet der Server die Punkte
    if (/Kalkulation der Punktest/.test(await page.content())) continue;
    await check(page, `login ${nick}`);
    const sid = sidOf(page);
    if (!sid) fail(`login ${nick} failed: ${page.url()}`);
    return sid;
  }
  fail(`login ${nick}: server keeps calculating`);
  return null;
}

const SKIP = /secret\.htn|logout|a=delete|delacc|do_leave|delcluster|leave|derefer|kick|javascript:|mailto:|redir=|#$/i;

async function crawl(page, sid, limit) {
  const seen = new Set();
  const queue = [`game.htn?m=start&sid=${sid}`];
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
  try { out = execSync(MAIL_CMD, { stdio: ['ignore', 'pipe', 'ignore'] }).toString(); } catch (e) { return []; }
  return [...out.matchAll(/pub\.htn\?a=newpwdconfirm&\S+/g)].map(m => m[0]).filter(l => uid === '' || l.includes(`&u=${uid}&`));
}

async function requestNewPassword(page, nick, email) {
  await go(page, 'pub.htn?d=newpwd', 'new password form');
  await page.fill('#public-newpwd input[name=nick]', nick);
  await page.fill('#public-newpwd input[name=email]', email);
  await submitForm(page, '#public-newpwd form', 'request new password');
  return page.$eval('.content .important', e => e.innerHTML).catch(() => '');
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
  let sid = await login(page, nick, oldPwd);
  if (!sid) { fail('password reset: old password stopped working after the request'); return null; }
  await go(page, `login.htn?a=logout&sid=${sid}`, 'logout');
  const all = resetLinks('');
  const link = all.length > before ? all[all.length - 1] : null;
  if (!link) { fail('password reset: no mail with a link was sent'); return null; }
  const id = (link.match(/&u=(\d+)/) || [])[1];
  if (resetLinks(id).length !== 1) fail('password reset: more than one mail sent (rate limit)');
  // Gefälschtes Token
  const forged = link.replace(/t=[0-9a-f]+/, 't=' + '0'.repeat(32));
  await go(page, forged, 'forged reset link');
  if (await page.$('#newpwd')) fail('password reset: forged token accepted');
  const otherUser = link.replace(/&u=\d+/, `&u=${id === '1' ? 2 : 1}`);
  await go(page, otherUser, 'reset link for another user');
  if (await page.$('#newpwd')) fail('password reset: token accepted for another user');
  // Echter Link
  await go(page, link, 'reset link');
  const pwd = await page.textContent('#newpwd').catch(() => null);
  if (!pwd) { fail('password reset: valid link did not set a new password'); return null; }
  await go(page, link, 'reused reset link');
  if (await page.$('#newpwd')) fail('password reset: link could be used twice');
  sid = await login(page, nick, pwd.trim());
  if (!sid) fail('password reset: new password does not work');
  else await go(page, `login.htn?a=logout&sid=${sid}`, 'logout');
  return pwd.trim();
}

(async () => {
  const browser = await chromium.launch();
  const ctx = await browser.newContext();
  const page = await ctx.newPage();
  page.on('pageerror', e => console.log('  (js) ' + e.message));

  await go(page, 'pub.htn', 'start page');
  for (const d of ['faq', 'credits', 'rules', 'impressum', 'stats', 'newpwd', 'regelverstoss']) {
    await go(page, `pub.htn?d=${d}`, `public page ${d}`);
  }

  // Sicherheit: Meldungstexte werden escaped, leere Passwörter nie akzeptiert
  const xss = '<br id=x onfocus=alert(1)><img src=x onerror=alert(2)>';
  for (const k of ['ok', 'error']) {
    await page.goto(BASE + `pub.htn?${k}=` + encodeURIComponent(xss));
    if (/onfocus=alert|<img src="?x/i.test(await page.content())) fail(`?${k}= is not escaped`);
  }
  await page.goto(BASE + 'pub.htn');
  await page.fill('input[name=nick]', 'Administrator');
  await page.fill('input[name=pwd]', '');
  await Promise.all([page.waitForNavigation(), page.click('#public-login input[type=submit]')]);
  if (sidOf(page)) fail('login with empty password was accepted');

  // Sicherheit: Registrierung lehnt unbekannte Länder und Trennzeichen ('|', Zeilenumbruch) ab
  {
    const nick = `Charlie${RUN}`;
    await go(page, 'pub.htn?a=register', 'register form (country check)');
    await page.fill('#_nick', nick);
    await page.fill('#_email', `${nick.toLowerCase()}@example.invalid`);
    await Promise.all([page.waitForNavigation(), page.click('#register-step1 input[type=submit]')]);
    await check(page, 'register step 2 (country check)');
    const code = await page.getAttribute('form[name=coolform] input[name=code]', 'value');
    for (const bad of ['narnia', 'deutschland|1', 'deutschland\nx', 'usa\r\n', '']) {
      const resp = await page.request.post(BASE + 'pub.htn?a=regsubmit2', { form: { code, country: bad } });
      const html = await resp.text();
      pagesVisited++;
      if (!/Bitte ein Land/.test(html) || /Passwort: /.test(html)) fail(`registration accepted country ${JSON.stringify(bad)}`);
      for (const re of BAD_OUTPUT) if (re.test(html)) fail(`country ${JSON.stringify(bad)}: page contains ${re}`);
    }
  }

  const p1 = `Alpha${RUN}`, p2 = `Bravo${RUN}`;
  const pw1 = await register(page, p1, 'deutschland');
  const pw2 = await register(page, p2, 'usa');
  if (!pw1 || !pw2) throw new Error('registration failed');

  // ---- Spieler 1 ----
  let sid = await login(page, p1, pw1);
  console.log(`Play as ${p1}`);
  await crawl(page, sid, 120);

  // Sicherheit: die SID allein (z.B. aus einem geleakten Link) reicht nicht, das Session-Cookie gehört dazu
  {
    const ctx2 = await browser.newContext();
    const other = await ctx2.newPage();
    await other.goto(BASE + `game.htn?m=start&sid=${sid}`);
    pagesVisited++;
    const html = await other.content();
    if (!/Sitzung ung/.test(html) || /logout/i.test(html)) fail('game page opened with the sid but without the session cookie');
    // Fremder Logout-Link ohne Cookie darf die Sitzung nicht beenden
    await other.goto(BASE + `login.htn?a=logout&sid=${sid}`);
    pagesVisited++;
    await ctx2.close();
    await go(page, `game.htn?m=start&sid=${sid}`, 'overview after foreign sid use');
  }

  // PC auswählen und Upgrades starten
  await go(page, `game.htn?m=start&sid=${sid}`, 'overview');
  const pcLink = await page.$('a[href*="a=selpc"]');
  const p1pc = pcLink ? ((await pcLink.getAttribute('href')).match(/pcid=(\d+)/) || [])[1] : null;
  if (pcLink) { await Promise.all([page.waitForNavigation(), pcLink.click()]); await check(page, 'select pc'); }
  const p1ip = ((await page.textContent('body')).match(/10\.47\.\d+\.\d+/) || [])[0];
  if (!p1ip) fail('IP of player 1 not shown');
  await go(page, `game.htn?m=upgradelist&sid=${sid}`, 'upgrade list');
  const upLinks = await page.$$eval('a[href*="m=upgrade&"]', as => as.map(a => a.getAttribute('href')));
  if (upLinks.length === 0) fail('no upgrade possible for a new player');
  for (const href of upLinks.slice(0, 2)) await go(page, href.replace(/&amp;/g, '&'), 'start upgrade');
  await go(page, `game.htn?m=pc&sid=${sid}`, 'pc after upgrade');

  // Sicherheit: PC-Namen mit HTML werden escaped gespeichert (stored XSS)
  if (p1pc) {
    const evil = `<b id=xss${RUN}>X</b>`;
    await page.request.post(BASE + `game.htn?a=renamepcs&sid=${sid}`, { form: { [`pc${p1pc}`]: evil } });
    await go(page, `game.htn?a=renamepclist&sid=${sid}`, 'rename pc list');
    if (await page.$(`#xss${RUN}`)) fail('PC name with HTML is rendered unescaped');
    await page.request.post(BASE + `game.htn?a=renamepcs&sid=${sid}`, { form: { [`pc${p1pc}`]: `PC ${RUN}` } });
  }

  // Mail an Spieler 2
  await go(page, `mail.htn?m=newmailform&sid=${sid}`, 'new mail form');
  await page.fill('form[action*="sendmail"] input[name=recipient]', p2).catch(() => fail('mail form: recipient field'));
  await page.fill('form[action*="sendmail"] input[name=subject]', 'Hallo Bravo – Grüße');
  await page.fill('form[action*="sendmail"] textarea[name=text]', 'Testnachricht mit Umlauten: äöüß');
  await submitForm(page, 'form[action*="sendmail"]', 'send mail');

  // Cluster gründen
  await go(page, `cluster.htn?a=start&sid=${sid}`, 'cluster start');
  await page.fill('form[action*="page=found"] input[name=name]', `Testcluster ${RUN}`);
  await page.fill('form[action*="page=found"] input[name=code]', `TC${RUN}`);
  await submitForm(page, 'form[action*="page=found"]', 'found cluster');
  await crawl(page, sid, 60);

  // Cluster-Board
  await go(page, `cboard.htn?a=newthreadform&sid=${sid}`, 'board new thread form');
  if (await page.$('form[name=formular]')) {
    await page.fill('form[name=formular] input[name=title]', 'Willkommen').catch(() => {});
    await page.fill('form[name=formular] textarea[name=text]', 'Erster Beitrag – äöü');
    await submitForm(page, 'form[name=formular]', 'post on board');
  } else fail('board: no post form');

  // Optionen speichern, Passwort ändern
  await go(page, `user.htn?a=config&sid=${sid}`, 'settings');
  await submitForm(page, 'form[action*="saveconfig"]', 'save settings');
  await go(page, `user.htn?a=config&sid=${sid}`, 'settings');
  await page.fill('input[name=oldpwd]', pw1);
  await page.fill('form[action*="newpwd"] input[name=pwd]', 'neues-passwort');
  await submitForm(page, 'form[action*="newpwd"]', 'change password');
  if (!/Passwort ge/.test(await page.content())) fail('password change failed');
  await go(page, `login.htn?a=logout&sid=${sid}`, 'logout');

  // ---- Spieler 2: Mail lesen, Aufnahme in den Cluster beantragen ----
  sid = await login(page, p2, pw2);
  console.log(`Play as ${p2}`);
  await go(page, `mail.htn?m=start&sid=${sid}`, 'inbox');
  if (!/Hallo Bravo/.test(await page.content())) fail('mail from player 1 not in inbox');
  const mailLink = await page.$('a[href*="a=read"]');
  if (mailLink) {
    await Promise.all([page.waitForNavigation(), mailLink.click()]); await check(page, 'read mail');
    if (!/Umlauten: äöüß/.test(await page.content())) fail('mail text (UTF-8) not shown correctly');
  }
  // Über das Profil des Absenders zu seinem Cluster
  const senderLink = await page.$(`a[href*="info"][href*="user="]:has-text("${p1}")`);
  if (senderLink) { await Promise.all([page.waitForNavigation(), senderLink.click()]); await check(page, 'sender profile'); }
  else await go(page, `ranking.htn?m=ranking&sid=${sid}`, 'ranking');
  const clusterId = await page.evaluate(code => {
    const a = [...document.querySelectorAll('a[href*="cluster="]')].find(x => x.textContent.includes(code));
    return a ? (a.getAttribute('href').match(/cluster=(\d+)/) || [])[1] : null;
  }, `Testcluster ${RUN}`);
  if (!clusterId) fail('cluster of player 1 not found via profile');
  await go(page, `cluster.htn?page=request1&cluster=${clusterId}&sid=${sid}`, 'cluster request form');
  await submitForm(page, 'form[action*="request2"]', 'cluster request');
  await crawl(page, sid, 60);
  await go(page, `login.htn?a=logout&sid=${sid}`, 'logout');

  // ---- Spieler 1 (neues Passwort) nimmt Spieler 2 auf ----
  sid = await login(page, p1, 'neues-passwort');
  await go(page, `cluster.htn?page=req_verw&sid=${sid}`, 'cluster requests');
  const radio = await page.$('input[type=radio][value=yes]');
  if (!radio) fail('cluster request of player 2 not listed');
  else { await radio.check(); await submitForm(page, 'form[action*="savereqverw"]', 'accept request'); }
  await go(page, `login.htn?a=logout&sid=${sid}`, 'logout');

  // ---- Spieler 2 tritt bei ----
  sid = await login(page, p2, pw2);
  await go(page, `cluster.htn?page=join&cluster=${clusterId}&sid=${sid}`, 'join cluster');
  await go(page, `cluster.htn?a=start&sid=${sid}`, 'cluster overview');
  if (!(await page.content()).includes(`TC${RUN}`)) fail('player 2 did not join the cluster');
  await go(page, `login.htn?a=logout&sid=${sid}`, 'logout');

  async function attack(sid, script) {
    await go(page, `game.htn?m=start&sid=${sid}`, 'overview');
    const own = await page.$('a[href*="a=selpc"]');
    if (own) await Promise.all([page.waitForNavigation(), own.click()]);
    await go(page, `battle.htn?m=opc&sid=${sid}`, 'operation center');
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
  await attack(sid, `TARGET ${p1ip}\nREMOTE SCAN\nMSG { Hallo! }`);
  // Neue Spieler sind geschützt; der Admin baut die Verteidigung aus, damit sie angreifbar werden
  await go(page, `secret.htn?a=file&type=pc&id=${p1pc}&sid=${sid}`, 'admin: edit pc');
  for (const f of ['fw', 'av', 'ids']) await page.fill(`input[name=${f}]`, '5');
  await submitForm(page, 'form[action*="a=save"]', 'admin: save pc');
  await go(page, `ranking.htn?m=ranking&sid=${sid}`, 'ranking');
  await go(page, `login.htn?a=logout&sid=${sid}`, 'logout');

  // ---- Administrator2: echter Angriff (Kampfberechnung) ----
  sid = await login(page, 'Administrator2', ADMIN_PW);
  console.log('Play as Administrator2 (attacks ' + p1 + ')');
  // Sicherheit: mit dem PC eines anderen Spielers darf man nicht angreifen
  if (p1pc && p1ip) {
    const resp = await page.request.post(BASE + `battle.htn?sid=${sid}&action=opc_submit`,
      { form: { pcid: p1pc, code: `TARGET ${p1ip}\nREMOTE SCAN` } });
    const body = await resp.text();
    if (/name="acode"/.test(body) || !/Ung(ü|&uuml;)ltige Anforderung/.test(body)) fail('attack with a foreign PC was not rejected');
  }
  const r = await attack(sid, `TARGET ${p1ip}\nREMOTE SMASH CPU`);
  if (!/Angriff|erfolgreich|gescheitert|bemerkt/i.test(r)) fail('no attack result shown');
  await go(page, `login.htn?a=logout&sid=${sid}`, 'logout');

  // ---- Spieler 1 sieht den Angriff ----
  sid = await login(page, p1, 'neues-passwort');
  await go(page, `mail.htn?m=start&sid=${sid}`, 'inbox of victim');
  await go(page, `login.htn?a=logout&sid=${sid}`, 'logout');

  // ---- Passwort vergessen: einmaliger Link statt sofortigem Zurücksetzen ----
  await checkPasswordReset(page, p1, `${p1.toLowerCase()}@example.invalid`, 'neues-passwort');

  await browser.close();
  console.log(`\n${pagesVisited} page loads, ${failures.length} failures`);
  process.exit(failures.length ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
