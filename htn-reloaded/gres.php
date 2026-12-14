<?php
include_once ('config.php');
if (!defined('IN_HTN'))
{
    die('Hacking attempt');
}

$_query_cnt = 0;

if (!defined('LF')) define('LF', "\n");

// Globale Funktionen für die Methoden der Hilfsklassen (getuser(), db_query(), ...)
include_once ('include/compat.php');

$dbc = new dbc();
$layout = new layout();
$notif = '';

// Wartungsmodus (Administration -> Wartungs Arbeiten). Die Administration selbst bleibt erreichbar.
if (!defined('HTN_ADMIN') && (file_exists('data/work.txt') == true || file_exists('data/mysql-backup.txt') == true))
{
    $STYLESHEET = 'crystal';
    $grund = trim((string)@file_get_contents('data/work.txt'));
    if ($grund == '')
        $grund = "Im Moment wird am Server gearbeitet.\nBitte probiere es doch später noch einmal.";
    $layout->createlayout_top('HackTheNet - Serverarbeiten', true);
    echo '
  <div class="content" id="work">
  <h2>Serverarbeiten</h2>
  <div class="info">
  <h3>Information</h3>
  <p>' . nl2br(htmlspecialchars($grund)) . '</p>
  </div>
  </div>
  ';
    $layout->createlayout_bottom();
    exit();
}

$STYLESHEET = $standard_stylesheet;

// Die Verbindung wird schon in config.php geöffnet.
$dbcon = db_link();
if (!$dbcon)
    $dbcon = db_connect($db_host, $db_username, $db_password);

if (!$dbcon)
    die('Datenbankzugriff gescheitert! Bitte nochmal probieren.');

# Laufzeit-Verzeichnisse anlegen, falls sie fehlen (leere Ordner sind nicht im Git)
foreach (array('data/login', 'data/regtmp', 'data/_server1/tmp', 'data/_server1/usrimgs', 'data/_server1/verifyimgs') as $htn_dir)
{
    if (!is_dir($htn_dir))
        @mkdir($htn_dir, 0777, true);
}

if (file_exists('data/mysql-backup-prepare.txt') == true)
{
    $notif = '<div class="work">
  <h3>Server-Arbeiten</h3>
  <p>Das Spiel wird für ca. eine Minute nicht zugänglich sein.</p></div>';
}
if (file_exists('data/longwork-prepare.txt') == true)
{
    $notif = '<div class="work">
  <h3>Server-Arbeiten</h3>
  <p>Das Spiel wird in ca. 2 Minuten für längere Zeit nicht zugänglich sein.</p></div>';
}
if (isset($_GET['ok']))
{
    $ok = htn_notice_text($_GET['ok'] ?? '');
    $notif .= '<div class="ok">
  <h3>Aktion ausgef&uuml;hrt</h3>
  <p>' . $ok . '</p></div>
  ';
}
if (isset($_GET['error']))
{
    $errmsg = htn_notice_text($_GET['error'] ?? '');
    $notif .= '<div class="error">
  <h3>Fehler</h3>
  <p>' . $errmsg . '</p></div>
  ';
}

$host = ($_SERVER['HTTP_HOST'] ?? '');
$localhost = (($host == 'localhost' || $host == 'htn.lh' || $host == '127.0.0.1') ? true : false);
if ($host == 'htnsrv.org')
    $localhost = false;

$cpu_levels = array(0 => 120, 1 => 266, 2 => 300, 3 => 450, 4 => 600, 5 => 800,
    6 => 1000, 7 => 1200, 8 => 1500, 9 => 1800, 10 => 2000, 11 => 2200, 12 => 2400,
    13 => 2600, 14 => 2800, 15 => 3000, 16 => 3200, 17 => 3400, 18 => 3600, 19 =>
    3800, 20 => 4000, 21 => 4400);

$ram_levels = array(0 => 16, 1 => 32, 2 => 64, 3 => 128, 4 => 256, 5 => 512, 6 =>
    1024, 7 => 2048, 8 => 3072, 9 => 4096);

define('DPH_ADS', 22);
define('DPH_DIALER', 24);
define('DPH_AUCTIONS', 26);
define('DPH_BANKHACK', 32);

/** Passwort-Hash für neue Passwörter. */
// Text für ?ok=/?error=-Meldungen: alles escapen, nur Zeilenumbrüche (<br>) bleiben erhalten.
function htn_notice_text($text) {
  $text=preg_replace('#<br\s*/?>#i', "\n", (string)$text);
  return nl2br(htmlspecialchars(strip_tags($text), ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'));
}

function htn_password_hash($pwd)
{
    return password_hash((string)$pwd, PASSWORD_DEFAULT);
}

/**
 * Prüft ein Passwort. Alte MD5-Hashes werden beim ersten erfolgreichen
 * Login durch password_hash() ersetzt.
 */
function htn_password_check($pwd, $stored, $usrid = 0)
{
    $pwd = (string)$pwd;
    if ($pwd === '') return false; // leere Passwörter (z.B. Seed-Accounts im Dump) nie akzeptieren
    $stored = (string)$stored;
    if ($stored == '')
        return false;
    if (substr($stored, 0, 1) == '$')
    {
        if (!password_verify($pwd, $stored))
            return false;
        if ($usrid > 0 && password_needs_rehash($stored, PASSWORD_DEFAULT))
            db_query('UPDATE users SET password=\'' . db_escape(htn_password_hash($pwd)) . '\' WHERE id=\'' . (int)$usrid . '\' LIMIT 1;');
        return true;
    }
    if (strlen($stored) == 32 && hash_equals(strtolower($stored), md5($pwd)))
    {
        if ($usrid > 0)
            db_query('UPDATE users SET password=\'' . db_escape(htn_password_hash($pwd)) . '\' WHERE id=\'' . (int)$usrid . '\' LIMIT 1;');
        return true;
    }
    return false;
}

/** Kryptographisch sichere Session-ID: Server-Nummer + 31 Hex-Zeichen. */
function create_sid($server)
{
    return (int)$server . substr(bin2hex(random_bytes(16)), 0, 31);
}

// ---- Session an ein Cookie binden ----
// Die sid steht in jeder URL und dient zugleich als CSRF-Token. Damit eine
// geleakte URL (Server-Logs, Verlauf, weitergegebener Link) allein nicht
// reicht, bekommt der Browser beim Login zusätzlich ein zufälliges Cookie.
// Serverseitig wird nur dessen SHA-256-Hash gespeichert.
function htn_is_https() {
  if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') return true;
  return getenv('HTN_TRUST_PROXY') === '1' && strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}
function htn_sk_name($server, $usrid) {
  return 'htnk' . (int)$server . 'u' . (int)$usrid;
}
function htn_sk_path() {
  $p = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
  if (basename($p) === 'admin') $p = dirname($p);
  return rtrim($p, '/') . '/';
}
function htn_sk_set($server, $usrid, $value, $expires) {
  if (headers_sent()) return;
  setcookie(htn_sk_name($server, $usrid), $value, array('expires' => $expires, 'path' => htn_sk_path(),
    'secure' => htn_is_https(), 'httponly' => true, 'samesite' => 'Lax'));
}
// Neues Cookie setzen, liefert den zu speichernden Hash
function htn_sk_new($server, $usrid) {
  $tok = bin2hex(random_bytes(16));
  htn_sk_set($server, $usrid, $tok, 0);
  $_COOKIE[htn_sk_name($server, $usrid)] = $tok;
  return hash('sha256', $tok);
}
function htn_sk_valid($server, $usrid, $hash) {
  $tok = $_COOKIE[htn_sk_name($server, $usrid)] ?? '';
  $hash = trim((string)$hash);
  if (!is_string($tok) || $tok === '' || strlen($hash) !== 64) return false;
  return hash_equals($hash, hash('sha256', $tok));
}
function htn_sk_clear($server, $usrid) {
  htn_sk_set($server, $usrid, '', time() - 3600);
  unset($_COOKIE[htn_sk_name($server, $usrid)]);
}

// HTN-Reloaded speichert Sessions in der Datenbank; der Hash liegt in data/login/
function htn_sk_file($server, $usrid) {
  return __DIR__ . '/data/login/k' . (int)$server . '_' . (int)$usrid . '.key';
}
function htn_sk_store($server, $usrid) {
  $f = htn_sk_file($server, $usrid);
  if (!is_dir(dirname($f))) @mkdir(dirname($f), 0770, true);
  return @file_put_contents($f, htn_sk_new($server, $usrid), LOCK_EX) !== false;
}
function htn_sk_check($server, $usrid) {
  return htn_sk_valid($server, $usrid, (string)@file_get_contents(htn_sk_file($server, $usrid)));
}
function htn_sk_forget($server, $usrid) {
  @unlink(htn_sk_file($server, $usrid));
  htn_sk_clear($server, $usrid);
}

$reload_lock_time = 120; // in Minuten
$lock_ip = 1; // 1=an 0=aus

$ipfn = 'data/reloadsperre_IPs.dat';

$rem_e_a = array();

/**
 * Erzeugt das Anti-Bot-Bild Nr. $id (GD) für Server $server und speichert
 * den Code in der Tabelle verifyimgs. Wird von new_images.php (alle 1000)
 * und bei Bedarf von ingame.php (fehlendes Bild) aufgerufen.
 */
function htn_captcha_make($server, $id)
{
    static $fonts = null;
    if ($fonts === null) {
        $fonts = array(imageloadfont(__DIR__ . '/data/atommicclock.gdf'), imageloadfont(__DIR__ . '/data/backlash.gdf'));
    }
    $dir = __DIR__ . '/data/_server' . (int)$server . '/verifyimgs';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);

    $img = imagecreate(100, 50);
    $clr_ix = random_int(0, 1);
    $bg = $clr_ix == 1 ? imagecolorallocate($img, random_int(0, 255), random_int(0, 100), 0)
                       : imagecolorallocate($img, random_int(0, 255), 255, random_int(0, 255));
    imagefill($img, 0, 0, $bg);
    $chars = '';
    foreach (array(random_int(1, 10), random_int(35, 40), random_int(60, 70)) as $x) {
        switch (random_int(0, 2)) {
            case 0: $char = chr(random_int(65, 90)); $font = $fonts[random_int(0, 1)]; break;
            case 1: $char = (string)random_int(0, 9); $font = $fonts[0]; break;
            default: $char = chr(random_int(97, 122)); $font = $fonts[random_int(0, 1)]; break;
        }
        $chars .= $char;
        $fg = $clr_ix == 0 ? imagecolorallocate($img, random_int(0, 255), random_int(0, 100), 0)
                           : imagecolorallocate($img, random_int(0, 255), 255, random_int(0, 255));
        imagestring($img, $font, $x, random_int(1, 50 - imagefontheight($font)), $char, $fg);
    }
    imagepng($img, $dir . '/' . (int)$id . '.png');
    db_query('REPLACE INTO verifyimgs SET id=' . (int)$id . ', `chars`=\'' . db_escape($chars) . '\'');
    return $chars;
}

// ---- Passwort vergessen: Einmal-Link ----
// Das Anfordern ändert das Passwort nicht. Es wird ein zufälliger Token
// erzeugt, nur sein SHA-256-Hash gespeichert (users.pwreset_hash, gültig 1 Std.)
// und ein Link per Mail verschickt. Erst wer den Link öffnet und bestätigt,
// bekommt ein neues Passwort; danach ist der Token verbraucht.
define('HTN_PWRESET_TTL', 3600);      // Gültigkeit eines Links in Sekunden
define('HTN_PWRESET_COOLDOWN', 300);  // höchstens eine Mail pro Account in dieser Zeit
// Basis-URL für Links in Mails. Hinter einem Proxy oder mit mehreren Hostnamen
// HTN_BASE_URL setzen (z.B. https://htn.example.org/), sonst wird der Host der
// Anfrage verwendet.
function htn_base_url() {
  $u = (string)getenv('HTN_BASE_URL');
  if ($u !== '' && preg_match('~^https?://[^\s"\'<>]+$~i', $u)) return rtrim($u, '/') . '/';
  $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
  if ($host === '') $host = 'localhost';
  $dir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
  return (htn_is_https() ? 'https' : 'http') . '://' . $host . $dir . '/';
}
// Neuen Token anlegen; liefert ihn, oder '' wenn noch die Sperrzeit läuft
function htn_pwreset_issue($usr) {
  if (time() - (int)($usr['pwreset_time'] ?? 0) < HTN_PWRESET_COOLDOWN) return '';
  $tok = bin2hex(random_bytes(16));
  db_query('UPDATE users SET pwreset_hash=\'' . hash('sha256', $tok) . '\', pwreset_time=\'' . time() .
    '\' WHERE id=\'' . (int)$usr['id'] . '\' LIMIT 1');
  return $tok;
}
// Link prüfen; liefert den Benutzer oder false
function htn_pwreset_check($uid, $tok) {
  $uid = (int)$uid;
  $tok = (string)$tok;
  if ($uid < 1 || !preg_match('/^[0-9a-f]{32}$/', $tok)) return false;
  $usr = getuser($uid);
  if ($usr === false || (string)($usr['pwreset_hash'] ?? '') === '') return false;
  if (time() - (int)$usr['pwreset_time'] > HTN_PWRESET_TTL) return false;
  if (!hash_equals((string)$usr['pwreset_hash'], hash('sha256', $tok))) return false;
  return $usr;
}
// Passwort setzen und Token verbrauchen (klappt nur einmal), laufende Sitzung beenden
function htn_pwreset_consume($usr, $tok, $pwhash) {
  db_query('UPDATE users SET password=\'' . db_escape($pwhash) . '\', pwreset_hash=NULL, sid=\'\' WHERE id=\'' .
    (int)$usr['id'] . '\' AND pwreset_hash=\'' . hash('sha256', (string)$tok) . '\' LIMIT 1');
  return db_affected_rows() == 1;
}
