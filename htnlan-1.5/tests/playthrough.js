#!/usr/bin/env node
/*
 * HTN.LAN playthrough test.
 *
 * Plays the game through a real browser on a fresh installation: runs the
 * installer (database, settings, filled subnets, captcha images), registers
 * two players, logs in (captcha included), crawls every in-game page reachable
 * by links, upgrades the PC, writes mails, founds and joins a cluster, posts
 * on the cluster board, changes settings and the password, looks at the
 * statistics and lets players and the admin attack each other.
 *
 * Every page is checked for PHP error output. The PHP error log (if given)
 * is checked afterwards by tests/check-log.sh.
 *
 * The login captcha is solved like a human would read it: the test looks up
 * the characters for the shown image in the database (verify_imgs). The
 * command used for that is configurable:
 *
 *   HTN_URL=http://localhost:8080/ \
 *   HTN_MYSQL='docker compose exec -T db mysql -uhtn -phtn htnlan' \
 *   node tests/playthrough.js
 *
 * The test expects an empty database (not yet installed game).
 */
const { chromium } = require('playwright');
const { execSync } = require('child_process');
// Installations-Token: 1) HTN_INSTALL_TOKEN, 2) Ausgabe von HTN_TOKEN_CMD
// (z.B. 'docker compose exec -T web cat /var/www/html/data/install.token'), 3) lokale data/install.token
const INSTALL_TOKEN = () => {
  if (process.env.HTN_INSTALL_TOKEN) return process.env.HTN_INSTALL_TOKEN;
  if (process.env.HTN_TOKEN_CMD) return execSync(process.env.HTN_TOKEN_CMD, { stdio: ['ignore', 'pipe', 'ignore'] }).toString().trim();
  return require('fs').readFileSync(require('path').join(__dirname, '..', 'data', 'install.token'), 'utf8').trim();
};

const BASE = (process.env.HTN_URL || 'http://localhost:8104/').replace(/\/?$/, '/');
const MYSQL = process.env.HTN_MYSQL || 'mysql -h127.0.0.1 -uhtn -phtnpass htn_lan';
const RUN = Date.now().toString(36).slice(-5);
const ADMIN = 'Admin', ADMIN_PW = 'admin-passwort';
const failures = [];
let pagesVisited = 0;

function fail(msg) {
  failures.push(msg);
  console.log('  FAIL: ' + msg);
}

function sql(query) {
  return execSync(`${MYSQL} -N -B`, { input: query, stdio: ['pipe', 'pipe', 'ignore'] }).toString().trim();
}

const BAD_OUTPUT = [
  /Fatal error/i, /Parse error/i, /<b>Warning<\/b>/i, /<b>Notice<\/b>/i, /<b>Deprecated<\/b>/i,
  /Uncaught/i, /Datenbankfehler/, /caused an error/, /Datenbankzugriff gescheitert/,
  /Ungültige Anforderung|Ung&uuml;ltige Anforderung/, /Sitzung ung/, /Hacking attempt/,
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

// Die Session ist an ein Cookie gebunden: wer nur die URL mit der sid kennt
// (Server-Logs, Verlauf, weitergegebener Link), kommt nicht hinein und kann
// den Spieler auch nicht ausloggen.
async function checkLeakedSid(browser, page, sid, probes) {
  const cookies = (await page.context().cookies()).filter(c => /^htnk\d+u\d+$/.test(c.name));
  if (!cookies.length) fail('no session cookie (htnk<server>u<id>) after login');
  for (const c of cookies) {
    if (!c.httpOnly || c.sameSite !== 'Lax') fail(`session cookie ${c.name}: httpOnly=${c.httpOnly} sameSite=${c.sameSite}`);
  }
  const ctx = await browser.newContext();
  const other = await ctx.newPage();
  for (const [url, re] of probes) {
    pagesVisited++;
    await other.goto(BASE + url);
    if (!re.test(await other.content())) fail(`leaked sid accepted without cookie: ${url}`);
  }
  await other.goto(BASE + `login.php?a=logout&sid=${sid}`);
  await ctx.close();
  await go(page, `game.php?m=start&sid=${sid}`, 'own session still valid after leaked-sid requests');
}

// "Passwort vergessen": Anfordern ändert nichts, erst der Einmal-Link setzt
// ein neues Passwort. Die Mail kann im Test nicht gelesen werden; der Test
// setzt deshalb den gespeicherten Token-Hash über HTN_MYSQL auf einen bekannten Wert.
async function checkPasswordReset(page, nick, pwd) {
  console.log(`Password reset for ${nick}`);
  const email = `${nick.toLowerCase()}@example.invalid`;
  const q = s => s.replace(/'/g, "''");
  const uid = sql(`SELECT id FROM users WHERE name='${q(nick)}';`);
  const pwBefore = sql(`SELECT password FROM users WHERE id=${uid};`);
  async function request(n, e, what) {
    await go(page, 'pub.php?d=newpwd', 'new password form');
    await page.fill('input[name=nick]', n);
    await page.fill('input[name=email]', e);
    await Promise.all([page.waitForNavigation(), page.click('form[action*="newpwdsubmit"] input[type=submit]')]);
    await check(page, what);
    return ((await page.textContent('div.info p').catch(() => '')) || '').replace(/\s+/g, ' ').trim();
  }
  const unknown = await request(`Nobody${RUN}`, `nobody${RUN}@example.invalid`, 'reset request (unknown account)');
  const wrongMail = await request(nick, `wrong${RUN}@example.invalid`, 'reset request (wrong email)');
  if (sql(`SELECT IFNULL(pwreset_hash,'') FROM users WHERE id=${uid};`)) fail('reset token stored for a wrong email address');
  const known = await request(nick, email, 'reset request');
  if (!/Falls Benutzername und Email-Adresse zusammenpassen/.test(known)) fail('reset request: neutral message missing');
  if (known !== unknown || known !== wrongMail) fail('reset request: response differs between known and unknown accounts');
  const hash1 = sql(`SELECT IFNULL(pwreset_hash,'') FROM users WHERE id=${uid};`);
  if (!/^[0-9a-f]{64}$/.test(hash1)) fail('reset request: no token hash stored');
  if (sql(`SELECT password FROM users WHERE id=${uid};`) !== pwBefore) fail('reset request changed the password');
  // Sperrzeit: eine zweite Anforderung erzeugt keinen neuen Token
  await request(nick, email, 'second reset request');
  if (sql(`SELECT IFNULL(pwreset_hash,'') FROM users WHERE id=${uid};`) !== hash1) fail('second reset request within 5 minutes issued a new token');
  // Altes Passwort funktioniert weiter
  const sidOld = await login(page, nick, pwd);
  if (sidOld) await go(page, `login.php?a=logout&sid=${sidOld}`, 'logout');

  const link = t => `pub.php?a=newpwdconfirm&s=1&u=${uid}&t=${t}`;
  const invalid = async (url, what) => {
    await go(page, url, what);
    if (!/Link ist ungültig oder abgelaufen/.test(await page.content())) fail(`${what}: not rejected`);
  };
  // Gefälschter / falscher Token, fremde Benutzer-ID
  await invalid(link('0123456789abcdef0123456789abcdef'), 'forged reset link');
  await invalid(link('xyz'), 'malformed reset link');
  // Bekannten Token setzen (ersetzt den Hash aus der Mail)
  const tok = [...Array(32)].map(() => '0123456789abcdef'[Math.floor(Math.random() * 16)]).join('');
  sql(`UPDATE users SET pwreset_hash=SHA2('${tok}',256), pwreset_time=UNIX_TIMESTAMP()-4000 WHERE id=${uid};`);
  await invalid(link(tok), 'expired reset link');
  sql(`UPDATE users SET pwreset_hash=SHA2('${tok}',256), pwreset_time=UNIX_TIMESTAMP() WHERE id=${uid};`);
  await invalid(`pub.php?a=newpwdconfirm&s=1&u=${Number(uid) + 1000}&t=${tok}`, 'reset link for another user id');
  // Gültiger Link: GET zeigt nur einen Knopf, das Passwort bleibt gleich
  await go(page, link(tok), 'reset link');
  if (!(await page.$('#newpwd-confirm'))) { fail('reset link: confirm button missing'); return pwd; }
  if (sql(`SELECT password FROM users WHERE id=${uid};`) !== pwBefore) fail('opening the reset link (GET) changed the password');
  await Promise.all([page.waitForNavigation(), page.click('#newpwd-confirm')]);
  await check(page, 'reset confirm');
  const newPwd = (await page.textContent('#newpwd').catch(() => '') || '').trim();
  if (!newPwd) { fail('reset confirm: no new password shown'); return pwd; }
  if (sql(`SELECT IFNULL(pwreset_hash,'') FROM users WHERE id=${uid};`)) fail('reset token not cleared after use');
  // Link ein zweites Mal (GET und POST): abgelehnt
  await invalid(link(tok), 'reused reset link');
  const r = await page.request.post(BASE + 'pub.php?a=newpwdconfirm', { form: { s: '1', u: String(uid), t: tok } });
  pagesVisited++;
  if (!/Link ist ung(ü|&uuml;)ltig oder abgelaufen/.test(await r.text())) fail('reused reset link (POST) not rejected');
  // Neues Passwort funktioniert
  const sidNew = await login(page, nick, newPwd);
  if (sidNew) await go(page, `login.php?a=logout&sid=${sidNew}`, 'logout');
  else fail('login with the new password failed');
  return newPwd;
}

async function submitForm(page, formSelector, what) {
  await Promise.all([page.waitForNavigation(), page.$eval(formSelector, f => HTMLFormElement.prototype.submit.call(f))]);
  await check(page, what);
}

async function install(page) {
  console.log('Install');
  await go(page, 'pub.php', 'start (redirects to installer)');
  if (!/install\.php/.test(page.url())) { fail('fresh game does not start the installer'); return; }
  // Ohne Installations-Token kein Zugriff auf den Installer
  await go(page, 'install.php?step=2', 'installer without token');
  if (/name="pass"/.test(await page.content())) fail('installer is usable without install token');
  await page.fill('input[name=install_token]', 'wrong-token');
  await submitForm(page, 'form[action="install.php"]', 'installer: wrong token');
  if (!/Falsches Installations-Token/.test(await page.content())) fail('wrong install token not rejected');
  await page.fill('input[name=install_token]', INSTALL_TOKEN());
  await submitForm(page, 'form[action="install.php"]', 'installer: token');
  await go(page, 'install.php?step=2', 'installer: database form');
  if (process.env.HTN_INSTALL_DB_USER) await page.fill('input[name=name]', process.env.HTN_INSTALL_DB_USER);
  if (process.env.HTN_INSTALL_DB_PASSWORD) await page.fill('input[name=pass]', process.env.HTN_INSTALL_DB_PASSWORD);
  await submitForm(page, 'form[action*="step=3"]', 'installer: create database');
  if (!/Datenbank wurde erstellt/.test(await page.content())) { fail('installer: database not created'); return; }
  await go(page, 'install.php?step=3&do=config', 'installer: settings form');
  await page.fill('input[name=newroundpw]', 'neue-runde');
  // Rundenstart vor zwei Tagen: im ersten Tag einer Runde sind Spieler unangreifbar
  await page.fill('input[name=game_starttime]', String(Math.floor(Date.now() / 1000) - 2 * 86400));
  await page.selectOption('select[name=only_big_accounts]', 'true');
  await page.fill('input[name=admin_name]', ADMIN);
  await page.fill('input[name=admin_pass]', ADMIN_PW);
  await page.fill('input[name=admin_mail]', 'admin@example.invalid');
  await submitForm(page, 'form[action*="conf_write"]', 'installer: save settings');
  if (!/erfolgreich konfiguriert/.test(await page.content())) { fail('installer: settings not saved'); return; }
  await go(page, 'install.php?step=5', 'installer: fill form');
  await page.fill('input[name=x]', '3');
  await submitForm(page, 'form[action*="do=fill"]', 'installer: fill subnets');
  if (!/Computer hinzugefügt/.test(await page.content())) fail('installer: subnets not filled');
  await go(page, 'install.php?step=6', 'installer: captcha images');
  if (!/Anti-Bot Bilder wurden erstellt/.test(await page.content())) fail('installer: captcha images not created');
  await go(page, 'install.php', 'installer after installation');
  if (!/bereits installiert/.test(await page.content())) fail('installer is not locked after installation');
}

async function register(page, nick, country) {
  console.log(`Register ${nick} (${country})`);
  await go(page, 'pub.php?a=register', 'register form');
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
  const text = await page.textContent('#register');
  const pwd = (text.match(/Passwort: (\S+)/) || [])[1];
  if (!pwd) { fail(`no password shown for ${nick}`); return null; }
  const code = (text.match(/a=regactivate&code=(\w+)/) || [])[1];
  if (!code) { fail(`no activation link for ${nick}`); return null; }
  await go(page, `pub.php?a=regactivate&code=${code}`, 'activate account');
  if (!/Account aktiviert/.test(await page.content())) fail(`activation failed for ${nick}`);
  return pwd;
}

async function login(page, nick, pwd) {
  for (let attempt = 0; attempt < 3; attempt++) {
    await go(page, 'pub.php', 'start page');
    await page.fill('#public-login input[name=nick]', nick);
    await page.fill('#public-login input[name=pwd]', pwd);
    // Captcha lesen
    const key = await page.getAttribute('#public-login input[name=key]', 'value');
    if (!key) { fail('login form: no captcha'); return null; }
    const img = await page.request.get(BASE + `verifyimgs/${key}.png`);
    if (img.status() !== 200 || !(img.headers()['content-type'] || '').includes('png')) fail('captcha image not served');
    const chars = sql(`SELECT chars FROM verify_imgs WHERE \`key\`='${key.replace(/[^A-Za-z0-9]/g, '')}'`);
    await page.fill('#public-login input[name=chars]', chars);
    await Promise.all([page.waitForNavigation(), page.click('#public-login input[type=submit]')]);
    // Beim ersten Login nach UPDATE_INTERVAL berechnet der Server die Punkte
    if (/Kalkulation der Punktest/.test(await page.content())) continue;
    await check(page, `login ${nick}`);
    const sid = sidOf(page);
    if (!sid) fail(`login ${nick} failed: ${page.url()} ${(await page.textContent('body')).replace(/\s+/g, ' ').slice(0, 200)}`);
    return sid;
  }
  fail(`login ${nick}: server keeps calculating`);
  return null;
}

async function wrongCaptcha(page, nick, pwd) {
  await go(page, 'pub.php', 'start page');
  await page.fill('#public-login input[name=nick]', nick);
  await page.fill('#public-login input[name=pwd]', pwd);
  await page.fill('#public-login input[name=chars]', '###');
  await Promise.all([page.waitForNavigation(), page.click('#public-login input[type=submit]')]);
  await check(page, 'login with wrong captcha');
  if (sidOf(page) || !/Sicherungscode falsch/.test(await page.content())) fail('wrong captcha was accepted');
}

const SKIP = /secret\.php|logout|a=delete|delacc|do_leave|delcluster|leave|derefer|kick|lock|javascript:|mailto:|redir=|fillcountry|calc_points|a=multi|newround|#$/i;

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
      if (href.startsWith('?')) href = url.replace(/\?.*/, '') + href;
      if (!seen.has(href.replace(/sid=[^&]+/, '').replace(/#.*/, ''))) queue.push(href);
    }
  }
  console.log(`  crawled ${seen.size} pages`);
}

async function selectFirstPc(page, sid) {
  await go(page, `game.php?m=start&sid=${sid}`, 'overview');
  await go(page, `game.php?m=pcs&sid=${sid}`, 'pc list');
  const link = await page.$('a[href*="m=selpc"]');
  if (!link) { fail('no own PC listed'); return {}; }
  const pcid = ((await link.getAttribute('href')).match(/pcid=(\d+)/) || [])[1];
  await Promise.all([page.waitForNavigation(), link.click()]);
  await check(page, 'select pc');
  const ip = ((await page.textContent('body')).match(/10\.47\.(\d+\.\d+)/) || [])[1];
  return { pcid, ip };
}

async function attack(page, sid, script) {
  // battle.php lehnt Aufrufe ab, die weniger als 3 Sekunden auseinander liegen ("Nicht so schnell")
  await page.waitForTimeout(3100);
  await go(page, `battle.php?m=opc&sid=${sid}`, 'operation center');
  if (!(await page.$('textarea[name=code]'))) {
    fail('operation center not available: '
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

(async () => {
  const browser = await chromium.launch();
  const ctx = await browser.newContext();
  const page = await ctx.newPage();
  page.on('pageerror', e => console.log('  (js) ' + e.message));

  await install(page);

  await go(page, 'pub.php', 'start page');
  for (const d of ['faq', 'credits', 'rules', 'impressum', 'stats', 'newpwd', 'regelverstoss', 'refinfo']) {
    await go(page, `pub.php?d=${d}`, `public page ${d}`);
  }
  await go(page, 'login_form.php', 'embeddable login form');
  // Nur unter Apache (.htaccess) gesperrt, nicht mit "php -S"
  if (process.env.HTN_CHECK_HTACCESS) for (const blocked of ['data/config.local.php', 'DATABASE.DUMP.SQL', 'dbres.php', 'config.php']) {
    const r = await page.request.get(BASE + blocked);
    const body = await r.text();
    if (/db_password|CREATE TABLE|mysqli_/.test(body)) fail(`${blocked} leaks its contents`);
  }

  const p1 = `Alpha${RUN}`, p2 = `Bravo${RUN}`;
  const pw1 = await register(page, p1, 'deutschland');
  const pw2 = await register(page, p2, 'usa');
  if (!pw1 || !pw2) throw new Error('registration failed');

  await wrongCaptcha(page, p1, pw1);

  // ---- Spieler 1 ----
  let sid = await login(page, p1, pw1);
  console.log(`Play as ${p1}`);
  await checkLeakedSid(browser, page, sid, [
    [`game.php?m=start&sid=${sid}`, /Sitzung ung/],
    [`mail.php?m=inbox&sid=${sid}`, /Sitzung ung/],
  ]);
  await crawl(page, sid, 120);

  // PC auswählen und Upgrades starten
  const { pcid: p1pc, ip: p1ip } = await selectFirstPc(page, sid);
  if (!p1ip) fail('IP of player 1 not shown');
  await go(page, `game.php?m=upgradelist&sid=${sid}`, 'upgrade list');
  const upLinks = await page.$$eval('a[href*="m=upgrade&"]', as => as.map(a => a.getAttribute('href')));
  if (upLinks.length === 0) fail('no upgrade possible for a new player');
  for (const href of upLinks.slice(0, 2)) await go(page, href.replace(/&amp;/g, '&'), 'start upgrade');
  await go(page, `game.php?m=upgradelist&sid=${sid}`, 'upgrade list after upgrade');

  // Regression: PC-Namen mit HTML/SQL werden escaped gespeichert (kein XSS, keine Injection)
  const othersBefore = sql(`SELECT COUNT(*) FROM pcs WHERE name LIKE 'pwn%'`);
  await go(page, `game.php?a=renamepclist&sid=${sid}`, 'rename pcs');
  await page.fill('input[name=allpcs]', '<script>x</script>", name="pwn');
  await submitForm(page, 'form[action*="renamepcs"]', 'rename pcs');
  const stored = sql(`SELECT name FROM pcs WHERE id=${p1pc}`);
  if (stored.includes('<script>')) fail(`PC name stored unescaped: ${stored}`);
  if (sql(`SELECT COUNT(*) FROM pcs WHERE name LIKE 'pwn%'`) !== othersBefore) fail('SQL injection via PC rename');
  await go(page, `game.php?m=pcs&sid=${sid}`, 'pc list');
  if ((await page.content()).includes('<script>x</script>')) fail('PC name output not escaped (XSS)');

  // Regression: News-Kommentar mit SQL-Payload wird harmlos gespeichert
  sql(`INSERT INTO news (time, autor, autor_id, title, text) VALUES (UNIX_TIMESTAMP(), 'CI', 1, 'Testnews ${RUN}', 'Hallo')`);
  const newsId = sql(`SELECT id FROM news WHERE title='Testnews ${RUN}'`);
  await go(page, `game.php?m=comment&id=${newsId}&sid=${sid}`, 'news comments');
  await page.fill('input[name=titel]', `Kommentar ${RUN}`);
  await page.fill('textarea[name=text]', `x"), ("", "pwned", 0, "", 0, ${newsId}, "inj", "inj") -- <b>${RUN}</b>`);
  await submitForm(page, 'form[action*="b=add"]', 'post news comment');
  if (sql(`SELECT COUNT(*) FROM news_comment WHERE news_id=${newsId}`) !== '1') fail('news comment SQL injection (row count)');
  if (sql(`SELECT COUNT(*) FROM news_comment WHERE autor='pwned'`) !== '0') fail('news comment SQL injection');
  if (sql(`SELECT COUNT(*) FROM news_comment WHERE news_id=${newsId} AND text LIKE '%<b>%'`) !== '0') fail('news comment HTML stored unescaped');
  await go(page, `game.php?m=pc&sid=${sid}`, 'pc after upgrade');

  // Mail an Spieler 2
  await go(page, `mail.php?m=newmailform&sid=${sid}`, 'new mail form');
  await page.fill('form[action*="sendmail"] input[name=recipient]', p2).catch(() => fail('mail form: recipient field'));
  await page.fill('form[action*="sendmail"] input[name=subject]', 'Hallo Bravo – Grüße');
  await page.fill('form[action*="sendmail"] textarea[name=text]', 'Testnachricht mit Umlauten: äöüß [b]fett[/b] [url]https://example.org/[/url]');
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
    if (!/Willkommen/.test(await page.content())) {
      await go(page, `cboard.php?sid=${sid}`, 'board');
      if (!/Willkommen/.test(await page.content())) fail('board post not shown');
    }
  } else fail('board: no post form');

  // Optionen speichern, Passwort ändern
  await go(page, `user.php?a=config&sid=${sid}`, 'settings');
  await submitForm(page, 'form[action*="saveconfig"]', 'save settings');
  await go(page, `user.php?a=config&sid=${sid}`, 'settings');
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
  } else fail('no mail to read');
  const senderLink = await page.$(`a[href*="info"][href*="user="]:has-text("${p1}")`);
  if (senderLink) { await Promise.all([page.waitForNavigation(), senderLink.click()]); await check(page, 'sender profile'); }
  else await go(page, `ranking.php?m=ranking&sid=${sid}`, 'ranking');
  let clusterId = await page.evaluate(code => {
    const a = [...document.querySelectorAll('a[href*="cluster="]')].find(x => x.textContent.includes(code));
    return a ? (a.getAttribute('href').match(/cluster=(\d+)/) || [])[1] : null;
  }, `TC${RUN}`);
  if (!clusterId) {
    clusterId = sql(`SELECT id FROM clusters WHERE code='TC${RUN}'`);
    if (!clusterId) fail('cluster of player 1 not found');
  }
  await go(page, `cluster.php?page=info&cluster=${clusterId}&sid=${sid}`, 'cluster info');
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
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

  // ---- Admin: Bereiche durchsehen, PC von Spieler 1 aufrüsten ----
  // (rh=1 macht den PC in HTN.Lan auch in der Startphase angreifbar)
  sid = await login(page, ADMIN, ADMIN_PW);
  console.log('Play as ' + ADMIN);
  await checkLeakedSid(browser, page, sid, [[`secret.php?sid=${sid}`, /Sitzung ung/]]);
  await crawl(page, sid, 100);
  for (const a of ['', 'a=news&b=add', 'a=multi']) {
    await go(page, a.startsWith('a=multi') ? `user.php?${a}&sid=${sid}` : `secret.php?${a}&sid=${sid}`, 'admin page ' + a);
  }
  if (!p1pc) fail('PC of player 1 unknown');
  await go(page, `secret.php?a=file&type=pc&id=${p1pc}&sid=${sid}`, 'admin: edit pc');
  for (const [f, v] of [['mk', '6'], ['sdk', '3'], ['ips', '3'], ['cpu', '10'], ['ram', '5'], ['rh', '1']]) {
    await page.fill(`input[name=${f}]`, v).catch(() => fail(`admin: field ${f} missing`));
  }
  await submitForm(page, 'form[action*="a=save"]', 'admin: save pc');
  // eigener PC des Admins: Geld und Trojaner für die Angriffe
  await go(page, `secret.php?a=file&type=pc&id=1&sid=${sid}`, 'admin: edit own pc');
  for (const [f, v] of [['credits', '100000'], ['trojan', '3']]) {
    await page.fill(`input[name=${f}]`, v).catch(() => fail(`admin: field ${f} missing`));
  }
  await submitForm(page, 'form[action*="a=save"]', 'admin: save own pc');
  // Benutzer-Editor: leeres Passwortfeld behält den Hash, ein neues wird gehasht
  const p1id = sql(`SELECT id FROM users WHERE name='${p1}'`);
  const p1hash = sql(`SELECT password FROM users WHERE id=${parseInt(p1id, 10)}`);
  await go(page, `secret.php?a=file&type=user&id=${p1id}&sid=${sid}`, 'admin: edit user');
  if ((await page.inputValue('input[name=password]').catch(() => 'missing')) !== '') fail('admin: password field not empty');
  await submitForm(page, 'form[action*="a=save"]', 'admin: save user unchanged');
  if (sql(`SELECT password FROM users WHERE id=${parseInt(p1id, 10)}`) !== p1hash) fail('admin: empty password field changed the hash');
  await go(page, `secret.php?a=file&type=user&id=${p1id}&sid=${sid}`, 'admin: edit user again');
  await page.fill('input[name=password]', 'neues-passwort');
  await submitForm(page, 'form[action*="a=save"]', 'admin: save user password');
  const newhash = sql(`SELECT password FROM users WHERE id=${parseInt(p1id, 10)}`);
  if (!newhash.startsWith('$2') || newhash === p1hash) fail('admin: new password not stored as hash: ' + newhash.slice(0, 4));
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

  // ---- Spieler 1 greift einen herrenlosen PC an ----
  sid = await login(page, p1, 'neues-passwort');
  await selectFirstPc(page, sid);
  const subnet = p1ip.split('.')[0];
  const noname = sql(`SELECT ip FROM pcs WHERE owner=0 AND ip LIKE '${subnet}.%' ORDER BY id LIMIT 1`);
  if (!noname) fail('no NoName PC in the subnet of player 1');
  await go(page, `game.php?m=subnet&subnet=${subnet}&sid=${sid}`, 'subnet');
  let r = await attack(page, sid, `TARGET 10.47.${noname}\nREMOTE SCAN`);
  if (!/Angriff|erfolgreich|gescheitert|bemerkt|Scan/i.test(r)) fail('no scan result shown');
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

  // ---- Admin greift Spieler 1 an (Kampfberechnung) ----
  sid = await login(page, ADMIN, ADMIN_PW);
  await selectFirstPc(page, sid);
  r = await attack(page, sid, `TARGET 10.47.${p1ip}\nREMOTE SMASH CPU`);
  if (!/Angriff|erfolgreich|gescheitert|bemerkt/i.test(r)) fail('no attack result shown');
  r = await attack(page, sid, `TARGET 10.47.${noname}\nTROJAN TRANSFER`);
  await go(page, `distrattack.php?page=list&sid=${sid}`, 'distributed attacks');
  await go(page, `game.php?m=stats&sid=${sid}`, 'statistics');
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

  // ---- Spieler 1 sieht den Angriff ----
  sid = await login(page, p1, 'neues-passwort');
  await go(page, `mail.php?m=start&sid=${sid}`, 'inbox of victim');
  await go(page, `mail.php?m=outbox&sid=${sid}`, 'outbox of victim');
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

  await go(page, 'pub.php?d=stats', 'public statistics');

  // ---- Passwort vergessen (Einmal-Link) ----
  await checkPasswordReset(page, p2, pw2);

  await browser.close();
  console.log(`\n${pagesVisited} page loads, ${failures.length} failures`);
  process.exit(failures.length ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
