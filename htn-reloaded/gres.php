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
    $ok = nl2br(strip_tags((string)$_GET['ok'], '<br>'));
    $notif .= '<div class="ok">
  <h3>Aktion ausgef&uuml;hrt</h3>
  <p>' . $ok . '</p></div>
  ';
}
if (isset($_GET['error']))
{
    $errmsg = nl2br(strip_tags((string)$_GET['error'], '<br>'));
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

$reload_lock_time = 120; // in Minuten
$lock_ip = 1; // 1=an 0=aus

$ipfn = 'data/reloadsperre_IPs.dat';

$rem_e_a = array();
