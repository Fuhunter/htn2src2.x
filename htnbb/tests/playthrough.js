#!/usr/bin/env node
/*
 * htnBB playthrough test.
 *
 * Benutzt das Forum über einen echten Browser: registriert zwei Benutzer, macht
 * einen davon per make_admin.php zum Administrator, schreibt Themen und Antworten
 * (mit BB-Code, Smilies, Umlauten und XSS-Versuchen), zitiert, bearbeitet, sucht,
 * abonniert Themen, ändert Profil, Avatar und Passwort, und moderiert als Admin
 * (verschieben, schließen, sticky, löschen, Gruppenrechte). Zusätzlich wird alles
 * gecrawlt, was über Links erreichbar ist.
 *
 * Jede Seite wird auf PHP-Fehlerausgaben geprüft. Das PHP-Fehlerlog prüft
 * tests/check-log.sh.
 *
 *   HTN_URL=http://localhost:8080/forum/ \
 *   HTN_MAKE_ADMIN="docker compose exec -T web php /var/www/html/forum/make_admin.php" \
 *   node tests/playthrough.js
 *
 * Braucht eine frische Datenbank aus sql.sql und HTN_BB_MAIL_DISABLED=1 auf dem
 * Server (die Registrierung zeigt dann Passwort und Aktivierungslink an).
 */
const { chromium } = require('playwright');
const { execSync } = require('child_process');
const path = require('path');
const zlib = require('zlib');

const BASE = (process.env.HTN_URL || 'http://localhost:8080/forum/').replace(/\/?$/, '/');
const MAKE_ADMIN = process.env.HTN_MAKE_ADMIN || `php ${path.join(__dirname, '..', 'make_admin.php')}`;
const RUN = Date.now().toString(36).slice(-5);
const failures = [];
let pagesVisited = 0;

function fail(msg) {
  failures.push(msg);
  console.log('  FAIL: ' + msg);
}

const BAD_OUTPUT = [
  /Fatal error/i, /Parse error/i, /<b>Warning<\/b>/i, /<b>Notice<\/b>/i, /<b>Deprecated<\/b>/i,
  /Uncaught/i, /Warning: /, /Deprecated: /, /FEHLER! Der Spiel-Administrator/, /You have an error in your SQL/,
  /Verbindung zur Datenbank konnte nicht/,
];

async function check(page, what) {
  pagesVisited++;
  const html = await page.content();
  for (const re of BAD_OUTPUT) {
    if (re.test(html)) {
      fail(`${what}: page contains ${re} (${page.url()})`);
      return html;
    }
  }
  return html;
}

function url(rel) {
  return /^https?:/.test(rel) ? rel : new URL(rel, BASE).href;
}

async function go(page, rel, what) {
  const resp = await page.goto(url(rel));
  if (resp && resp.status() >= 400) fail(`${what || rel}: HTTP ${resp.status()}`);
  return check(page, what || rel);
}

// href eines Moderations-Links (mit CSRF-Token) von der aktuellen Seite
async function linkHref(page, ...parts) {
  const part = parts.join(' + ');
  const href = await page.$$eval('a', (as, ps) => (as.map(a => a.getAttribute('href') || '').find(h => ps.every(p => h.includes(p))) || ''), parts);
  if (!href) fail(`link ${part} not found`);
  else if (!/[?&]ct=[0-9a-f]{32}/.test(href)) fail(`link ${part} has no CSRF token`);
  return href.replace(/&amp;/g, '&');
}

async function clickNav(page, selector, what) {
  await Promise.all([page.waitForNavigation(), page.click(selector)]);
  return check(page, what);
}

function expect(html, re, what) {
  if (!re.test(html)) fail(`${what}: expected ${re}`);
}

function expectNot(html, re, what) {
  if (re.test(html)) fail(`${what}: did not expect ${re}`);
}

// Kleines gültiges PNG (w x h, einfarbig) für den Avatar-Upload
function png(w, h) {
  const crcTable = Array.from({ length: 256 }, (_, n) => {
    let c = n;
    for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
    return c >>> 0;
  });
  const crc = buf => { let c = 0xffffffff; for (const b of buf) c = crcTable[(c ^ b) & 0xff] ^ (c >>> 8); return (c ^ 0xffffffff) >>> 0; };
  const chunk = (type, data) => {
    const len = Buffer.alloc(4); len.writeUInt32BE(data.length);
    const td = Buffer.concat([Buffer.from(type), data]);
    const c = Buffer.alloc(4); c.writeUInt32BE(crc(td));
    return Buffer.concat([len, td, c]);
  };
  const ihdr = Buffer.alloc(13);
  ihdr.writeUInt32BE(w, 0); ihdr.writeUInt32BE(h, 4); ihdr[8] = 8; ihdr[9] = 2;
  const raw = Buffer.alloc((w * 3 + 1) * h);
  for (let y = 0; y < h; y++) for (let x = 0; x < w; x++) raw.set([30, 120, 200], y * (w * 3 + 1) + 1 + x * 3);
  return Buffer.concat([Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]),
    chunk('IHDR', ihdr), chunk('IDAT', zlib.deflateSync(raw)), chunk('IEND', Buffer.alloc(0))]);
}

function mailOf(nick) {
  return nick.toLowerCase().replace(/[^a-z0-9]/g, '') + '@example.org';
}

async function register(page, nick) {
  console.log(`Register ${nick}`);
  await go(page, 'bb.php/user/register.xhtml', 'register form');
  await page.fill('input[name=nick]', nick);
  await page.fill('input[name=email]', mailOf(nick));
  const html = await clickNav(page, '#user-register input[type=submit]', 'register submit');
  const pwd = (html.match(/id="reg-password">([^<]+)</) || [])[1];
  if (!pwd) { fail(`no password shown for ${nick} (is HTN_BB_MAIL_DISABLED=1 set?)`); return null; }
  const pw = pwd.replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"').replace(/&#0?39;/g, "'");
  const link = await page.getAttribute('#reg-activate', 'href');
  const act = await go(page, link, 'activate account');
  expect(act, /wurde aktiviert/, `activate ${nick}`);
  // Zweimal aktivieren geht nicht
  const again = await go(page, link, 'activate again');
  expect(again, /Registrierungsschlüssel ist ungültig/, 'second activation');
  return pw;
}

async function login(page, nick, pwd, opts = {}) {
  await go(page, 'bb.php/board/login.xhtml', 'login form');
  await page.fill('input[name=nick]', nick);
  await page.fill('input[name=password]', pwd);
  if (opts.nocookies) await page.check('input[name=nocookies]');
  if (opts.noautologin) await page.uncheck('input[name=autologin]');
  const html = await clickNav(page, 'form input[type=submit]', `login ${nick}`);
  if (!/Log Out/.test(html)) { fail(`login ${nick} failed`); return false; }
  expect(html, new RegExp(`Account: <em>${nick}</em>`), `logged in as ${nick}`);
  return true;
}

async function logout(page) {
  const href = await page.getAttribute('a[href*="board/logout"]', 'href');
  const html = await go(page, href, 'logout');
  expect(html, /Log In/, 'after logout');
}

// Links, die beim Crawlen nicht automatisch angeklickt werden
const SKIP = /logout|modcp\/delete|toggleclosedtopic|massunwatch|javascript:|mailto:|^#|upstrimg|backen\.pimpmybyte|unkreativ\.org|hackthenet\.org/i;

async function crawl(page, start, limit, label) {
  const seen = new Set();
  const queue = [url(start)];
  const norm = u => u.replace(/([?&])sid=[^&#]+&?/, '$1').replace(/([?&])rnd=[^&#]+&?/, '$1').replace(/#.*/, '').replace(/[?&]$/, '');
  while (queue.length && seen.size < limit) {
    const u = queue.shift();
    const key = norm(u);
    if (seen.has(key)) continue;
    seen.add(key);
    await go(page, u, `crawl(${label}) ${key.replace(BASE, '')}`);
    const links = await page.$$eval('a[href]', as => as.map(a => a.href));
    for (const href of links) {
      if (!href.startsWith(BASE) || SKIP.test(href) || !/bb\.php\//.test(href)) continue;
      if (!seen.has(norm(href))) queue.push(href);
    }
  }
  console.log(`  crawled ${seen.size} pages as ${label}`);
}

async function newTopic(page, forumId, subject, text, opts = {}) {
  const S = opts.S || (x => x);
  await go(page, S(`bb.php/board/newpost.xhtml?topic=new&forum=${forumId}`), 'new topic form');
  await page.fill('input[name=post_subject]', subject);
  await page.fill('textarea[name=post_text]', text);
  if (opts.sticky) await page.check('input[name=sticky_topic]');
  if (opts.watch) await page.check('input[name=watch_topic]');
  if (opts.preview) {
    const prev = await clickNav(page, 'input[name=preview]', 'topic preview');
    expect(prev, /<h3 class="contents">Vorschau<\/h3>/, 'preview shown');
    opts.onPreview && opts.onPreview(prev);
  }
  const html = await clickNav(page, 'input[name=submit]', `save topic "${subject}"`);
  expect(html, /Dein Beitrag wurde gespeichert/, `save topic "${subject}"`);
  const postHref = await page.getAttribute('a:text("Zum Beitrag")', 'href');
  const topicPage = await go(page, postHref, 'go to new post');
  const topicUrl = page.url().replace(/#.*/, '');
  const topicId = (topicUrl.match(/topic\/(\d+)/) || [])[1];
  return { html: topicPage, topicUrl, topicId };
}

async function reply(page, topicUrl, text, what) {
  await go(page, topicUrl, 'topic for reply');
  await page.fill('textarea[name=post_text]', text);
  const html = await clickNav(page, 'input[name=submit]', what);
  expect(html, /Dein Beitrag wurde gespeichert/, what);
  const postHref = await page.getAttribute('a:text("Zum Beitrag")', 'href');
  return (postHref.match(/post\/(\d+)/) || [])[1];
}

(async () => {
  const browser = await chromium.launch();
  const newPage = async () => {
    const ctx = await browser.newContext();
    const page = await ctx.newPage();
    page.on('pageerror', e => fail('JS error: ' + e.message + ' on ' + page.url()));
    return page;
  };

  // ---- Gast ----
  console.log('Guest');
  const guest = await newPage();
  let html = await go(guest, '', 'index.php redirect');
  expect(html, /Foren-Index/, 'board index');
  expect(html, /Allgemeine Diskussion/, 'seeded forums');
  for (const p of ['board/login', 'user/register', 'user/lostpassword', 'search/search', 'browse/forum/2']) {
    await go(guest, `bb.php/${p}.xhtml`, `guest ${p}`);
  }
  html = await go(guest, 'bb.php/admincp/overview.xhtml', 'guest admincp');
  expect(html, /nicht gefunden/, 'admincp hidden for guests');
  html = await go(guest, 'bb.php/board/newpost.xhtml?topic=new&forum=2', 'guest new topic');
  expect(html, /spezielle Berechtigungen/, 'guests cannot post');
  html = await go(guest, 'bb.php/browse/topic/999.xhtml', 'missing topic');
  expect(html, /Dieses Thema gibt es nicht/, 'missing topic message');
  html = await go(guest, 'bb.php/browse/forum/999.xhtml', 'missing forum');
  expect(html, /Dieses Forum gibt es nicht/, 'missing forum message');
  html = await go(guest, 'bb.php/user/activateaccount/xx%27OR%271.xhtml', 'bad activation key');
  expect(html, /Registrierungsschlüssel ist ungültig/, 'bad activation key');
  // Interne Dateien dürfen (unter Apache) nicht abrufbar sein
  for (const f of ['sql.sql', 'make_admin.php', 'core/config.php']) {
    const r = await guest.request.get(url(f));
    if (process.env.HTN_EXPECT_HTACCESS && r.status() < 400) fail(`${f} is reachable (HTTP ${r.status()})`);
    if (r.status() === 200 && /DB_PASSWORD/.test(await r.text())) fail(`${f} leaks its source`);
  }

  // ---- Registrierung ----
  const admin = `Admin${RUN}`, user = `Bärbel${RUN}`, user2 = `Carl${RUN}`;
  const pwA = await register(guest, admin);
  const pwU = await register(guest, user);
  const pwC = await register(guest, user2);
  if (!pwA || !pwU || !pwC) throw new Error('registration failed');
  html = await go(guest, 'bb.php/user/register.xhtml', 'register again');
  await guest.fill('input[name=nick]', user);
  await guest.fill('input[name=email]', 'x@example.org');
  html = await clickNav(guest, '#user-register input[type=submit]', 'register duplicate');
  expect(html, /gibt es bereits/, 'duplicate nick rejected');

  console.log(`Make ${admin} admin`);
  try {
    console.log('  ' + execSync(`${MAKE_ADMIN} ${admin}`, { encoding: 'utf8' }).trim());
  } catch (e) {
    fail(`make_admin failed: ${e.message}`);
  }

  // ---- Benutzer ----
  console.log(`Play as ${user}`);
  const u = await newPage();
  html = await go(u, 'bb.php/board/login.xhtml', 'login form');
  await u.fill('input[name=nick]', user);
  await u.fill('input[name=password]', 'falsch-falsch');
  html = await clickNav(u, 'form input[type=submit]', 'wrong password');
  expect(html, /Falsches Passwort/, 'wrong password rejected');
  await login(u, user, pwU);

  const xss = '<script>alert(1)</script><img src=x onerror=alert(2)>';
  const t1 = await newTopic(u, 2, `Grüße aus Köln ${RUN} ${xss}`,
    `Hällo Wörld! [b]fett[/b] [i]kursiv[/i] [u]unter[/u] [s]durch[/s] :) ;) :D\n` +
    `[quote]Ein Zitat[/quote]\n[box]Eine Box[/box]\n[code]echo 1;[/code]\n` +
    `Link: https://example.org/pfad?x=1&y=2 und [link=https://example.org/]Beispiel[/link]\n` +
    `Wiki: [[Jabber|Jabber im Wiki]]\n${xss} suchwort${RUN}`,
    { preview: true, watch: true, onPreview: h => {
      expect(h, /<strong>fett<\/strong>/, 'preview bbcode');
      expectNot(h, /<script>alert/, 'preview XSS');
    } });
  html = t1.html;
  expect(html, /<strong>fett<\/strong>/, 'bbcode b');
  expect(html, /<em>kursiv<\/em>/, 'bbcode i');
  expect(html, /<del>durch<\/del>/, 'bbcode s');
  expect(html, /<blockquote class="bb">/, 'bbcode quote');
  expect(html, /<div class="bbbox">/, 'bbcode box');
  expect(html, /<code>echo 1;<\/code>/, 'bbcode code');
  expect(html, /media\/smilies\/smile\.gif/, 'smilies');
  expect(html, /href="https:\/\/example\.org\/pfad\?x=1&amp;y=2"/, 'auto link');
  expect(html, /rel="nofollow noreferrer noopener"/, 'links without referrer');
  expect(html, />Beispiel<\/a>/, 'link tag');
  expect(html, /class="extlink2wiki"/, 'wiki link');
  expect(html, /Hällo Wörld/, 'UTF-8 text');
  expectNot(html, /<script>alert|<img src=x/, 'post XSS');
  expect(html, /&lt;script&gt;alert\(1\)&lt;\/script&gt;/, 'escaped script in post');
  if (!t1.topicId) throw new Error('topic not created');

  // Fehler: zu kurzer Titel
  await go(u, 'bb.php/board/newpost.xhtml?topic=new&forum=2', 'new topic form');
  await u.fill('input[name=post_subject]', 'kurz');
  await u.fill('textarea[name=post_text]', 'zu kurz');
  html = await clickNav(u, 'input[name=submit]', 'invalid topic');
  expect(html, /mindestens 10 Zeichen/, 'validation');

  // Kaputter BB-Code wird unformatiert angezeigt, aber ohne Fehler
  await reply(u, t1.topicUrl, '[b]falsch [i]verschachtelt[/b][/i] und noch etwas Text', 'reply broken bbcode');
  html = await go(u, t1.topicUrl, 'topic with broken bbcode');
  expect(html, /<strong>falsch \[i\]verschachtelt<\/strong>\[\/i\]/, 'mis-nested bbcode handled');
  expectNot(html, /Der Text enthält Fehler/, 'no post marked as broken');

  const t2 = await newTopic(u, 4, `Off-Topic Thema ${RUN}`, 'Ein zweites Thema mit genug Text.');
  // Ankündigungen: nur Admins dürfen Themen erstellen
  html = await go(u, 'bb.php/board/newpost.xhtml?topic=new&forum=1', 'member new announcement');
  expect(html, /spezielle Berechtigungen/, 'members cannot post announcements');
  html = await go(u, 'bb.php/admincp/overview.xhtml', 'member admincp');
  expect(html, /nicht gefunden/, 'admincp hidden for members');
  html = await go(u, `bb.php/modcp/delete.xhtml?topic=${t1.topicId}`, 'member delete topic');
  expect(html, /Keine Berechtigung/, 'members cannot delete');

  // Eigenen Beitrag bearbeiten
  await go(u, t1.topicUrl, 'topic');
  const editHref = await u.getAttribute('a[title="Bearbeiten"]', 'href');
  await go(u, editHref, 'edit form');
  await u.fill('textarea[name=post_text]', `Bearbeiteter Text mit Ümläuten und genug Länge. suchwort${RUN}`);
  html = await clickNav(u, 'input[name=submit]', 'save edit');
  expect(html, /Dein Beitrag wurde gespeichert/, 'save edit');
  html = await go(u, t1.topicUrl, 'topic after edit');
  expect(html, /Bearbeiteter Text mit Ümläuten/, 'edited text');
  expect(html, /1 Mal bearbeitet/, 'edit counter');

  // Abo
  html = await go(u, 'bb.php/watchedtopics/show.xhtml', 'watched topics');
  expect(html, new RegExp(`Grüße aus Köln ${RUN}`), 'topic is watched');
  await go(u, t1.topicUrl, 'topic');
  html = await clickNav(u, 'a:text("Benachrichtigung bei Antworten abbestellen")', 'unwatch');
  expect(html, /Benachrichtigung bei Antworten erhalten/, 'unwatched');
  html = await clickNav(u, 'a:text("Benachrichtigung bei Antworten erhalten")', 'watch again');
  await go(u, `bb.php/watchedtopics/watch.xhtml?topic=${t2.topicId}`, 'watch topic 2');
  await go(u, 'bb.php/watchedtopics/show.xhtml', 'watched topics');
  await u.check(`input[name=topic${t2.topicId}]`);
  html = await clickNav(u, '.watchedtopiclist input[type=submit]', 'mass unwatch');
  expectNot(html, /Off-Topic Thema/, 'topic 2 unwatched');
  expect(html, /Grüße aus Köln/, 'topic 1 still watched');

  // Profil
  html = await go(u, 'bb.php/user/profile.xhtml', 'profile');
  await u.fill('input[name=residence]', 'Köln <b>xss</b>');
  await u.fill('input[name=jabber_id]', `${RUN}@jabber.example.org`);
  await u.check('input[name=email_public]');
  html = await clickNav(u, 'form[action*="save_profile"] input[type=submit]', 'save profile');
  await u.fill('input[name=jabber_id]', 'keine-email');
  html = await clickNav(u, 'form[action*="save_profile"] input[type=submit]', 'save invalid profile');
  expect(html, /gültige Email-Adresse/, 'invalid jabber id rejected');

  // Avatar: gültiges PNG, dann ein als Bild getarntes PHP-Skript
  await go(u, 'bb.php/user/profile.xhtml', 'profile');
  await u.setInputFiles('input[name=new_ava]', { name: 'avatar.php', mimeType: 'image/png', buffer: png(40, 40) });
  html = await clickNav(u, 'form[action*="save_avatar"] input[type=submit]', 'upload avatar');
  expectNot(html, /Nicht erlaubter Dateityp|höchstens/, 'png avatar accepted');
  await u.setInputFiles('input[name=new_ava]', { name: 'shell.php', mimeType: 'image/gif', buffer: Buffer.from('<?php echo "pwned"; ?>') });
  html = await clickNav(u, 'form[action*="save_avatar"] input[type=submit]', 'upload fake avatar');
  expect(html, /Nicht erlaubter Dateityp/, 'fake avatar rejected');
  await u.setInputFiles('input[name=new_ava]', { name: 'big.png', mimeType: 'image/png', buffer: png(200, 200) });
  html = await clickNav(u, 'form[action*="save_avatar"] input[type=submit]', 'upload big avatar');
  expect(html, /höchstens/, 'big avatar rejected');

  html = await go(u, t1.topicUrl, 'topic with avatar');
  const ava = (html.match(/media\/avatars\/(\d+\.png)/) || [])[1];
  if (!ava) fail('avatar not shown in topic (expected <id>.png)');
  else {
    const r = await u.request.get(url(`media/avatars/${ava}`));
    if (r.status() !== 200 || !(await r.body()).slice(1, 4).equals(Buffer.from('PNG'))) fail('avatar image not served');
  }
  const infoHref = await u.getAttribute(`.poster_name a:text("${user}")`, 'href');
  html = await go(u, infoHref, 'user info');
  expect(html, /Köln &lt;b&gt;xss&lt;\/b&gt;/, 'residence escaped');
  expect(html, new RegExp(`${RUN}@jabber\\.example\\.org`), 'jabber id');

  // Suche
  await go(u, 'bb.php/search/search.xhtml', 'search');
  await u.fill('input[name=query]', `suchwort${RUN}`);
  html = await clickNav(u, '#search-search input[type=submit]', 'search submit');
  expect(html, /class="searchword"/, 'search finds post');
  await u.fill('input[name=query]', `<script>nichtda${RUN}`);
  html = await clickNav(u, '#search-search input[type=submit]', 'search no result');
  expect(html, /keine Beiträge gefunden/, 'empty search');
  expectNot(html, /<script>nichtda/, 'search XSS');

  // Passwort ändern, aus- und wieder einloggen
  await go(u, 'bb.php/user/profile.xhtml', 'profile');
  await u.fill('input[name=old_pw]', 'falsch');
  await u.fill('input[name=new_pw1]', 'NeuesPasswort1');
  await u.fill('input[name=new_pw2]', 'NeuesPasswort1');
  html = await clickNav(u, 'form[action*="save_pw"] input[type=submit]', 'change password wrong old');
  expect(html, /alte Passwort ist falsch/, 'old password checked');
  await u.fill('input[name=old_pw]', pwU);
  await u.fill('input[name=new_pw1]', 'NeuesPasswort1');
  await u.fill('input[name=new_pw2]', 'NeuesPasswort1');
  html = await clickNav(u, 'form[action*="save_pw"] input[type=submit]', 'change password');
  expect(html, /neues Passwort wurde gespeichert/, 'password changed');

  // Eingeloggt bleiben: neuer Browser-Kontext mit nur dem Autologin-Cookie
  const cookies = await u.context().cookies();
  const auto = cookies.find(c => c.name === 'htnbb_autologindata');
  if (!auto) fail('no autologin cookie');
  else {
    if (!auto.httpOnly) fail('autologin cookie is not HttpOnly');
    const ctx2 = await browser.newContext();
    await ctx2.addCookies([auto]);
    const p2 = await ctx2.newPage();
    html = await go(p2, 'bb.php/board/index.xhtml', 'autologin');
    expect(html, new RegExp(`Account: <em>${user}</em>`), 'autologin works');
    await ctx2.close();
  }
  await crawl(u, 'bb.php/board/index.xhtml', 60, user);
  await logout(u);
  html = await go(u, 'bb.php/user/profile.xhtml', 'profile after logout');
  await login(u, user, 'NeuesPasswort1', { noautologin: true });

  // ---- zweiter Benutzer: antwortet, zitiert ----
  console.log(`Play as ${user2}`);
  const c = await newPage();
  await login(c, user2, pwC);
  html = await go(c, 'bb.php/board/index.xhtml', 'index with unread');
  expect(html, /unreadposts/, 'unread marker');
  await reply(c, t1.topicUrl, `Antwort von ${user2}: Danke für den Beitrag! :P`, 'reply');
  await go(c, t1.topicUrl, 'topic');
  const quoteHref = await c.getAttribute('a[title="Mit Zitat antworten"]', 'href');
  html = await go(c, quoteHref, 'quote form');
  expect(html, /\[quote\]\[b\]Original von/, 'quote prefilled');
  html = await clickNav(c, 'input[name=submit]', 'save quote');
  expect(html, /Dein Beitrag wurde gespeichert/, 'quote saved');
  html = await go(c, 'bb.php/user/mlist.xhtml', 'member list');
  expect(html, new RegExp(user), 'member list shows users');
  await go(c, 'bb.php/board/setasread.xhtml?forum=all', 'set all read');
  await go(c, 'bb.php/board/setasread.xhtml?forum=2', 'set forum read');
  // Fremden Beitrag bearbeiten ist nicht erlaubt
  await go(c, t1.topicUrl, 'topic');
  const firstPostId = (await c.getAttribute('ul.postview li[id^=post]', 'id')).replace('post', '');
  html = await go(c, `bb.php/board/newpost.xhtml?edit=1&post=${firstPostId}`, 'edit foreign post');
  expect(html, /nur deine eigenen Beiträge/, 'foreign edit denied');

  // ---- Admin (ohne Cookies: Session-ID in der URL) ----
  console.log(`Play as ${admin} (session id in URL)`);
  const a = await newPage();
  await login(a, admin, pwA, { nocookies: true });
  if (!/sid=/.test(a.url()) && !/sid=/.test(await a.content())) fail('URL session mode: no sid in links');
  const sid = ((await a.content()).match(/sid=([0-9a-f]+)/) || [])[1];
  const S = p => `${p}${p.includes('?') ? '&' : '?'}sid=${sid}`;
  html = await go(a, S('bb.php/admincp/overview.xhtml'), 'admin overview');
  expect(html, /Administratrionsoberfl/, 'admin overview');
  html = await go(a, S('bb.php/admincp/groups.xhtml'), 'admin groups');
  await a.fill('input[name=g_2_rank_name]', 'Mitglied ✓');
  html = await clickNav(a, '#admin input[type=submit]', 'save groups');
  expect(html, /value="Mitglied ✓"/, 'group saved');
  html = await go(a, S('bb.php/admincp/grouppermissions.xhtml?group=2'), 'group permissions');
  const r = await a.request.get(url(S('bb.php/admincp/upstrimg.xhtml?str=read_topics')));
  if (r.status() !== 200 || r.headers()['content-type'] !== 'image/png') fail('upstrimg is not a PNG');
  // Mitgliedern das Erstellen von Themen in den Ankündigungen erlauben und wieder entziehen
  await a.check('input[name=p_1_create_topic]');
  html = await clickNav(a, '#admin input[type=submit]', 'save permissions');
  if (!(await a.isChecked('input[name=p_1_create_topic]'))) fail('permission not saved');
  await a.uncheck('input[name=p_1_create_topic]');
  html = await clickNav(a, '#admin input[type=submit]', 'revoke permission');
  // Regression: die Suche liefert keine Beiträge aus Foren ohne Leserecht
  await a.uncheck('input[name=p_2_read_topics]');
  html = await clickNav(a, '#admin input[type=submit]', 'revoke read permission');
  await go(u, 'bb.php/search/search.xhtml', 'search (no read permission)');
  await u.fill('input[name=query]', `suchwort${RUN}`);
  html = await clickNav(u, '#search-search input[type=submit]', 'search restricted forum');
  expect(html, /keine Beiträge gefunden/, 'search hides posts of unreadable forums');
  await a.check('input[name=p_2_read_topics]');
  html = await clickNav(a, '#admin input[type=submit]', 'restore read permission');
  if (!(await a.isChecked('input[name=p_2_read_topics]'))) fail('read permission not restored');
  // ohne CSRF-Token werden Rechte nicht gespeichert
  const resp = await a.request.post(url(S('bb.php/admincp/grouppermissions.xhtml?save=1&group=2')), { form: { x: '1' } });
  if (!/Sicherheits-Token/.test(await resp.text())) fail('permission save without CSRF token accepted');

  const ann = await newTopic(a, 1, `Wichtige Ankündigung ${RUN}`, 'Das Forum läuft jetzt mit PHP 8.5 und MySQL 8!', { sticky: true, S });
  html = await go(a, S('bb.php/browse/forum/1.xhtml'), 'announcements');
  expect(html, /Sticky: /, 'sticky topic');

  // Moderation: schließen, wieder öffnen, verschieben, Beitrag löschen, Thema löschen
  html = await go(a, S(`bb.php/browse/topic/${t1.topicId}.xhtml`), 'topic as admin');
  expect(html, /Thema verschieben/, 'mod links');
  expect(html, /font-size: xx-small/, 'admin sees poster IPs');
  // ohne CSRF-Token (z.B. von einer fremden Seite ausgelöst) passiert nichts
  html = await go(a, S(`bb.php/modcp/toggleclosedtopic.xhtml?topic=${t1.topicId}`), 'close topic without token');
  expect(html, /Sicherheits-Token/, 'close without CSRF token rejected');
  html = await go(a, S(`bb.php/browse/topic/${t1.topicId}.xhtml`), 'topic as admin');
  expectNot(html, /wiedereröffnen/, 'topic still open after tokenless request');
  html = await go(a, await linkHref(a, 'toggleclosedtopic'), 'close topic');
  expect(html, /wiedereröffnen/, 'topic closed');
  html = await go(c, `bb.php/board/newpost.xhtml?topic=${t1.topicId}`, 'reply to closed topic');
  expect(html, /Thema ist gesperrt/, 'closed topic blocks replies');
  html = await go(a, S(`bb.php/browse/topic/${t1.topicId}.xhtml`), 'closed topic as admin');
  html = await go(a, await linkHref(a, 'toggleclosedtopic'), 'reopen topic');
  expect(html, /Thema\s+schließen/, 'topic reopened');

  html = await go(a, S(`bb.php/modcp/movetopic.xhtml?topic=${t2.topicId}`), 'move topic form');
  await a.selectOption('select[name=forum]', '3');
  html = await clickNav(a, '#modcp input[type=submit]', 'move topic');
  html = await go(a, S('bb.php/browse/forum/3.xhtml'), 'target forum');
  expect(html, /Off-Topic Thema/, 'topic moved');

  // Fremden Beitrag bearbeiten (Admin darf)
  html = await go(a, S(`bb.php/board/newpost.xhtml?edit=1&post=${firstPostId}`), 'admin edit foreign post');
  await a.fill('textarea[name=post_text]', 'Vom Admin bearbeitet, weil es nötig war.');
  html = await clickNav(a, 'input[name=submit]', 'admin save edit');
  expect(html, /Dein Beitrag wurde gespeichert/, 'admin edit saved');

  // Letzten Beitrag des Themas löschen
  html = await go(a, S(`bb.php/browse/topic/${t1.topicId}.xhtml`), 'topic');
  const posts = await a.$$eval('ul.postview li[id^=post]', ls => ls.map(l => l.id.replace('post', '')));
  html = await go(a, S(`bb.php/modcp/delete.xhtml?post=${posts[posts.length - 1]}`), 'delete post without token');
  expect(html, /Sicherheits-Token/, 'delete without CSRF token rejected');
  html = await go(a, S(`bb.php/browse/topic/${t1.topicId}.xhtml`), 'topic');
  if ((await a.$$eval('ul.postview li[id^=post]', ls => ls.length)) !== posts.length) fail('post deleted without token');
  html = await go(a, await linkHref(a, 'modcp/delete', `post=${posts[posts.length - 1]}&`), 'delete post');
  const after = await a.$$eval('ul.postview li[id^=post]', ls => ls.length);
  if (after !== posts.length - 1) fail(`delete post: ${posts.length} -> ${after}`);
  // ganzes Thema löschen
  html = await go(a, S(`bb.php/browse/topic/${t2.topicId}.xhtml`), 'topic 2');
  html = await go(a, await linkHref(a, 'modcp/delete', `topic=${t2.topicId}&`), 'delete topic');
  expectNot(html, /Off-Topic Thema/, 'topic deleted');
  html = await go(a, S('bb.php/board/index.xhtml'), 'index');
  html = await go(a, S(`bb.php/user/info/${(infoHref.match(/info\/(\d+)/) || [])[1]}.xhtml`), 'admin user info');
  expect(html, /Postcount \(admin-only\)/, 'admin postcount');
  await crawl(a, S('bb.php/board/index.xhtml'), 60, admin);
  await logout(a);

  // ---- Gast liest ----
  html = await go(guest, `bb.php/browse/topic/${t1.topicId}.xhtml`, 'guest reads topic');
  expect(html, /Vom Admin bearbeitet/, 'guest sees topic');
  expectNot(html, /font-size: xx-small/, 'guest does not see IPs');
  html = await go(guest, `bb.php/browse/topic/${ann.topicId}.xhtml`, 'guest reads announcement');
  await crawl(guest, 'bb.php/board/index.xhtml', 40, 'guest');

  // Passwort vergessen (Mail ist abgeschaltet)
  await go(guest, 'bb.php/user/lostpassword.xhtml', 'lost password');
  await guest.fill('input[name=nick]', user);
  await guest.fill('input[name=email]', mailOf(user));
  html = await clickNav(guest, '#user-lostpassword input[type=submit]', 'lost password submit');
  expect(html, /Mailversand abgeschaltet|Bestätigungslink/, 'lost password answer');
  // ein gefälschter Bestätigungslink ändert nichts
  html = await go(guest, `bb.php/user/lostpassword.xhtml?confirm=1&exp=${Math.floor(Date.now() / 1000) + 600}&k=deadbeef`, 'forged reset link');
  expect(html, /ungültig oder abgelaufen/, 'forged reset link rejected');

  await browser.close();

  console.log(`\n${pagesVisited} page loads, ${failures.length} failures`);
  if (failures.length) {
    for (const f of failures) console.log(' - ' + f);
    process.exit(1);
  }
})().catch(e => {
  console.error(e);
  process.exit(2);
});
