#!/usr/bin/env node
/*
 * HackTheNet Reloaded playthrough test.
 *
 * Plays the game through a real browser: registers two new players, logs in,
 * crawls every in-game page reachable by links, upgrades the PC, writes mails,
 * founds and joins a cluster, posts on the cluster board, changes settings and
 * the password, and lets an admin attack a player.
 *
 * Every page is checked for PHP error output. The PHP error log (if given)
 * is checked afterwards by tests/check-log.sh.
 *
 *   HTN_URL=http://localhost:8080/ node tests/playthrough.js
 *
 * The game asks every player once per hour to type the code of an anti-bot
 * image (captcha, always on). The test reads the expected code server-side
 * from the database with HTN_MYSQL, a command that runs SQL from stdin:
 *
 *   HTN_URL=http://localhost:8080/ \
 *   HTN_MYSQL='docker compose exec -T db mysql -uhtn -phtn htn2' \
 *   node tests/playthrough.js
 *
 * Default: local MySQL ("mysql -h127.0.0.1 -uhtn -phtnpass htn_rel").
 */
const { chromium } = require('playwright');
// Passwort der mitgelieferten Admin-/Test-Accounts (docker compose: HTN_ADMIN_PASSWORD)
const ADMIN_PW = process.env.HTN_ADMIN_PASSWORD || 'htn-test-admin';
const { execSync } = require('child_process');

const BASE = (process.env.HTN_URL || 'http://localhost:8080/').replace(/\/?$/, '/');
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

const MYSQL = process.env.HTN_MYSQL || 'mysql -h127.0.0.1 -uhtn -phtnpass htn_rel';
let captchasSolved = 0;

function sql(query) {
  return execSync(`${MYSQL} -N -B`, { input: query, stdio: ['pipe', 'pipe', 'ignore'] }).toString().trim();
}

async function solveCaptcha(page) {
  if (!(await page.$('#confirm-session'))) return;
  const sid = sidOf(page) || '';
  if (!/^[0-9a-f]+$/.test(sid)) return;
  const img = await page.getAttribute('#confirm-session img', 'src');
  const r = await page.request.get(BASE + img);
  if (r.headers()['content-type'] !== 'image/png' || (await r.body()).length < 100) fail('captcha image missing');
  if (captchasSolved === 0 && !solveCaptcha.triedWrong) {
    // Ein falscher Code muss abgelehnt werden
    solveCaptcha.triedWrong = true;
    await page.fill('input[name=chars]', '#!#');
    await Promise.all([page.waitForNavigation(), page.click('#confirm-session input[type=submit]')]);
    if (!/falsch abgetippt/.test(await page.content())) fail('wrong captcha code was accepted');
    await page.goto(BASE + `game.php?m=start&sid=${sid}`);
    if (!(await page.$('#confirm-session'))) { fail('captcha not shown again'); return; }
    return solveCaptcha(page);
  }
  const code = sql(`SELECT v.chars FROM users u JOIN verifyimgs v ON v.id=u.verifyimg WHERE u.sid='${sid}';`);
  if (!code) fail('captcha code not found in database (check HTN_MYSQL)');
  await page.fill('input[name=chars]', code);
  await Promise.all([page.waitForNavigation(), page.click('#confirm-session input[type=submit]')]);
  if (await page.$('#confirm-session') || /falsch abgetippt/.test(await page.content())) fail('captcha not accepted');
  else captchasSolved++;
}

async function go(page, url, what) {
  const resp = await page.goto(url.startsWith('http') ? url : BASE + url);
  if (resp && resp.status() >= 500) fail(`${what}: HTTP ${resp.status()}`);
  await solveCaptcha(page);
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
    await go(page, 'pub.php', 'start page');
    await page.fill('input[name=nick]', nick);
    await page.fill('input[name=pwd]', pwd);
    await Promise.all([page.waitForNavigation(), page.click('#public-login input[type=submit]')]);
    // Beim ersten Login nach UPDATE_INTERVAL berechnet der Server die Punkte
    if (/Kalkulation der Punktest/.test(await page.content())) continue;
    await solveCaptcha(page);
    await check(page, `login ${nick}`);
    const sid = sidOf(page);
    if (!sid) fail(`login ${nick} failed: ${page.url()}`);
    return sid;
  }
  fail(`login ${nick}: server keeps calculating`);
  return null;
}

const SKIP = /secret\.php|admin\/|logout|a=delete|delacc|do_leave|delcluster|leave|derefer|kick|javascript:|mailto:|redir=|#$/i;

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
  await Promise.all([page.waitForNavigation(), page.$eval(formSelector, f => f.submit())]);
  await check(page, what);
}

(async () => {
  const browser = await chromium.launch();
  const ctx = await browser.newContext();
  const page = await ctx.newPage();
  page.on('pageerror', e => console.log('  (js) ' + e.message));

  // Mit Apache (Docker): interne Dateien dürfen nicht ausgeliefert werden
  if (process.env.HTN_CHECK_HTACCESS) {
    for (const blocked of ['DATABASE.DUMP.SQL', 'dbres.php', 'config.php', 'include/compat.php', 'admin/gres.php',
                           'data/static/kb.html', 'data/pubtxt/faq.txt', 'migrations/001-mysql8-php85.sql', 'new_images.php']) {
      const r = await page.request.get(BASE + blocked);
      if (r.status() !== 403) fail(`${blocked} is served (HTTP ${r.status()})`);
    }
  }

  await go(page, 'pub.php', 'start page');
  for (const d of ['faq', 'credits', 'rules', 'impressum', 'stats', 'newpwd', 'regelverstoss']) {
    await go(page, `pub.php?d=${d}`, `public page ${d}`);
  }

  const p1 = `Alpha${RUN}`, p2 = `Bravo${RUN}`;
  const pw1 = await register(page, p1, 'deutschland');
  const pw2 = await register(page, p2, 'usa');
  if (!pw1 || !pw2) throw new Error('registration failed');

  // ---- Spieler 1 ----
  let sid = await login(page, p1, pw1);
  console.log(`Play as ${p1}`);
  await checkLeakedSid(browser, page, sid, [
    [`game.php?m=start&sid=${sid}`, /Sitzung ung/],
    [`verify.php?a=image&sid=${sid}`, /Session-ID unbekannt/],
  ]);
  await crawl(page, sid, 120);

  // Seiten, die nicht verlinkt sind
  await go(page, `forschung.php?page=start&sid=${sid}`, 'forschung');
  await go(page, `search.php?sid=${sid}`, 'search form');
  await go(page, `distrattack.php?a=list&sid=${sid}`, 'distributed attacks');
  await go(page, `cboard.php?sid=${sid}`, 'cluster board without cluster');

  // PC auswählen und Upgrades starten
  await go(page, `game.php?m=start&sid=${sid}`, 'overview');
  const pcLink = await page.$('a[href*="a=selpc"]');
  const p1pc = pcLink ? ((await pcLink.getAttribute('href')).match(/pcid=(\d+)/) || [])[1] : null;
  if (pcLink) { await Promise.all([page.waitForNavigation(), pcLink.click()]); await check(page, 'select pc'); }
  const p1ip = ((await page.textContent('body')).match(/10\.47\.\d+\.\d+/) || [])[0];
  if (!p1ip) fail('IP of player 1 not shown');
  await go(page, `game.php?m=upgradelist&sid=${sid}`, 'upgrade list');
  const upLinks = await page.$$eval('a[href*="m=upgrade&"]', as => as.map(a => a.getAttribute('href')));
  if (upLinks.length === 0) fail('no upgrade possible for a new player');
  for (const href of upLinks.slice(0, 2)) await go(page, href.replace(/&amp;/g, '&'), 'start upgrade');
  await go(page, `game.php?m=pc&sid=${sid}`, 'pc after upgrade');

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
  } else fail('board: no post form');

  // Cluster-Einstellungen speichern (savemycluster) – Regressionstest
  await go(page, `cluster.php?page=config&sid=${sid}`, 'cluster settings');
  if (await page.$('form[action*="savecfg"]')) {
    await page.fill('form[action*="savecfg"] textarea[name=about]', `Cluster-Info ${RUN} <b>x</b>`);
    await submitForm(page, 'form[action*="savecfg"]', 'save cluster settings');
    if (!/bernommen/.test(await page.content())) fail('cluster settings not saved');
    if (!(await page.content()).includes(`Cluster-Info ${RUN}`)) fail('cluster info text not stored');
  } else fail('cluster settings form missing');

  // PC-Name mit HTML wird escaped gespeichert und ausgegeben – Regressionstest
  await go(page, `game.php?a=renamepclist&sid=${sid}`, 'rename pcs');
  const pcInput = await page.$('form[action*="renamepcs"] input[name^=pc]');
  if (pcInput) {
    await pcInput.fill('<script>x</script>');
    await submitForm(page, 'form[action*="renamepcs"]', 'rename pc');
    const html = await page.content();
    if (html.includes('<script>x</script>')) fail('PC name not escaped (XSS)');
    if (!html.includes('&lt;script&gt;x')) fail('renamed PC name not shown');
    await page.fill('form[action*="renamepcs"] input[name^=pc]', `PC ${RUN}`);
    await submitForm(page, 'form[action*="renamepcs"]', 'rename pc back');
  } else fail('pc rename form missing');

  // Optionen speichern, Passwort ändern
  await go(page, `user.php?a=config&sid=${sid}`, 'settings');
  await submitForm(page, 'form[action*="saveconfig"]', 'save settings');
  await go(page, `user.php?a=config&sid=${sid}`, 'settings');
  await page.fill('form[action*="newpwd"] input[name=apwd]', pw1);
  await page.fill('form[action*="newpwd"] input[name=pwd]', 'neues-passwort');
  await page.fill('form[action*="newpwd"] input[name=pwd2]', 'neues-passwort');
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
  else await go(page, `ranking.php?m=ranking&sid=${sid}`, 'ranking');
  const clusterId = await page.evaluate(code => {
    const a = [...document.querySelectorAll('a[href*="cluster="]')].find(x => x.textContent.includes(code));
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
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

  async function attack(sid, script) {
    await go(page, `game.php?m=start&sid=${sid}`, 'overview');
    const own = await page.$('a[href*="a=selpc"]');
    if (own) await Promise.all([page.waitForNavigation(), own.click()]);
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

  async function adminEditPc(sid, id, values) {
    await go(page, `secret.php?a=file&type=pc&id=${id}&sid=${sid}`, 'admin: edit pc ' + id);
    for (const [f, v] of Object.entries(values)) await page.fill(`input[name=${f}]`, v);
    await submitForm(page, 'form[action*="a=save"]', 'admin: save pc ' + id);
  }

  // ---- Administrator: PCs bearbeiten, Scan und echter Angriff ----
  if (!p1ip || !p1pc) fail('IP/PC of player 1 unknown');
  sid = await login(page, 'Administrator', ADMIN_PW);
  console.log('Play as Administrator');
  await checkLeakedSid(browser, page, sid, [
    [`secret.php?sid=${sid}`, /Sitzung ung/],
    [`admin/index.php?sid=${sid}`, /Kein Zugriff/],
  ]);
  await crawl(page, sid, 80);
  // Der Admin-PC (ID 1) startet ohne Software; zum Angreifen braucht er MK, SDK usw.
  await adminEditPc(sid, 1, { cpu: '20', ram: '9', mk: '10', sdk: '5', ips: '5', lan: '5', rh: '1' });
  // Neue Spieler sind geschützt; der Admin baut ihre Verteidigung aus, damit sie angreifbar werden
  await adminEditPc(sid, p1pc, { fw: '5', av: '5', ids: '5' });
  await attack(sid, `TARGET ${p1ip}\nREMOTE SCAN\nMSG { Hallo! }`);
  const r = await attack(sid, `TARGET ${p1ip}\nREMOTE SMASH CPU`);
  if (!/Angriff|erfolgreich|gescheitert|bemerkt/i.test(r)) fail('no attack result shown');
  await go(page, `ranking.php?m=ranking&sid=${sid}`, 'ranking');
  // Administrationsbereich (admin/)
  await go(page, `admin/index.php?sid=${sid}`, 'admin area');
  for (const m of ['news', 'opt', 'wart', 'lock', 'fill']) await go(page, `admin/index.php?m=${m}&sid=${sid}`, 'admin ' + m);
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

  // ---- Spieler 1 sieht den Angriff ----
  sid = await login(page, p1, 'neues-passwort');
  await go(page, `mail.php?m=start&sid=${sid}`, 'inbox of victim');
  await go(page, `login.php?a=logout&sid=${sid}`, 'logout');

  // ---- Passwort vergessen (Einmal-Link) ----
  await checkPasswordReset(page, p2, pw2);

  await browser.close();
  console.log(`captchas solved: ${captchasSolved}`);
  if (captchasSolved === 0) fail('no captcha was shown');
  console.log(`\n${pagesVisited} page loads, ${failures.length} failures`);
  process.exit(failures.length ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
