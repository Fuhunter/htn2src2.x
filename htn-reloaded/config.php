<?php
if (!defined('IN_HTN')) define('IN_HTN', 1);

//******************// BEGINN DER HAUPT-KONFIGURATION //******************//

# DATENBANKEN:

$enable_multi_server_support = false; // Soll es mehrere Spielwelten geben?

// Hier DB-Name eintragen, falls es nur einen Server (=nur eine Datenbank gibt)
$database_name = 'htn2';

$database_prefix = '';
$database_suffix = '';

$db_use_this_values = true; // Folgende Werte zum connecten auf den MySQL-Server benutzen?
$db_host = 'localhost';
$db_username = 'root';
$db_password = '';
$db_port = 3306;

# VERSCHIEDENE EINSTELLUNGEN:
$admin_email = 'admin@localhost'; // Email-Adresse des Administrators!
$account_activation_per_email = false; // Account-Freischaltung per Email ?
$enable_visual_confirmation = false; // Anti-Bot-Bildchen? (Env: HTN_VISUAL_CONFIRMATION=1, Bilder vorher mit "php new_images.php" erzeugen)
// Um Anti-Bot-Bildchen generieren zu lassen, /new_images.php?code=sdap432i aufrufen.

$GAME_MODE = '2.1';
// hier 2.0 oder 2.1 eintragen:
// 2.1: max. 25 PCs, undendlich weit upgradebare Items
// 2.0: unendliche viele PCs, Upgrades begrenzt -> pro PC max. 1024 Punkte

# KEINE MITSPIELER:
$no_ranking_users['server1'] = '1'; // durch Komma getrennte User-IDs von nicht in der Rangliste zu fuhrenden Spielern

$no_ranking_cluster['server1'] = 1; // Nur eine Angabe möglich für ID des Admin-Clusters

//******************// ENDE DER HAUPT-KONFIGURATION //******************//

# Vom Installer (install.php) geschriebene Werte
if (is_file(__DIR__ . '/data/config.local.php')) {
  include __DIR__ . '/data/config.local.php';
}

# Umgebungsvariablen (z.B. Docker) haben Vorrang:
# HTN_DB_HOST, HTN_DB_PORT, HTN_DB_USER, HTN_DB_PASSWORD, HTN_DB_NAME, HTN_ADMIN_EMAIL
if (getenv('HTN_DB_NAME') !== false) $database_name = getenv('HTN_DB_NAME');
if (getenv('HTN_DB_HOST') !== false) $db_host = getenv('HTN_DB_HOST');
if (getenv('HTN_DB_USER') !== false) $db_username = getenv('HTN_DB_USER');
if (getenv('HTN_DB_PASSWORD') !== false) $db_password = getenv('HTN_DB_PASSWORD');
if (getenv('HTN_ADMIN_EMAIL') !== false) $admin_email = getenv('HTN_ADMIN_EMAIL');

# Zeitzone des Spiels
date_default_timezone_set(getenv('HTN_TIMEZONE') ?: 'Europe/Berlin');

# Debug-Modus: zeigt SQL-Fehler im Browser an.
if (!defined('HTN_DEBUG')) define('HTN_DEBUG', getenv('HTN_DEBUG') === '1');
if (getenv('HTN_VISUAL_CONFIRMATION') !== false) $enable_visual_confirmation = getenv('HTN_VISUAL_CONFIRMATION') === '1';

// Zugangs Konstanten (für include/dbpdo.php)
if (!defined('dbname')) {
  define('dbname', $database_name);
  define('dbServ', $db_host);
  define('dbPort', getenv('HTN_DB_PORT') !== false ? (int)getenv('HTN_DB_PORT') : (int)$db_port);
  define('dbuid', $db_username);
  define('dbPw', $db_password);
  define('prefix', $database_prefix);
}

include_once __DIR__ . '/include/startup.php';
include_once __DIR__ . '/dbres.php';

// Konfiguration Einstellungen auslesen
$name = array(
  'max_pc' => 25, 'update_int' => 10800, 'min_attack_def' => 9, 'min_incative' => 259200,
  'remote_hijack' => 172800, 'max_members' => 32, 'server_limit' => 1000, 'online_time' => 600,
  'default_style' => 'crystal', 're_install' => 'true', 'lang' => 'de', 'irc_server' => '',
);
$htn_db_ok = false;
if (!db_link()) {
  db_connect($db_host, $db_username, $db_password, $db_port);
}
if (db_link() && db_select_db($database_name)) {
  $r = db_raw_query('SELECT name,value FROM setting');
  if ($r) {
    $htn_db_ok = true;
    while ($row = db_fetch_assoc($r)) {
      $name[$row['name']] = $row['value'];
    }
  }
}

# KONSTANTEN
if (!defined('MAX_PCS_PER_USER')) {
  define('MAX_PCS_PER_USER', (int)$name['max_pc']); # Maximale Anzahl von PCs pro Benutzer (nur im 2.1er-GAME_MODE)
  define('UPDATE_INTERVAL', (int)$name['update_int']); # Interval für Punkte-Updates in Sekunden
  define('MIN_ATTACK_XDEFENCE', (int)$name['min_attack_def']);
  define('MIN_INACTIVE_TIME', (int)$name['min_incative']); # Inaktive Zeit vor möglichem Angriff
  define('REMOTE_HIJACK_DELAY', (int)$name['remote_hijack']); # Wartezeit zwischen zwei Remote Hijacks
  define('MAX_USERS_PER_SERVER', (int)$name['server_limit']); # Maximale Anzahl von Spielern pro Server
  define('SID_ONLINE_TIMEOUT', (int)$name['online_time']);
}

$t_limit_server = 1; // Server-ID eines Servers der erst später startet
$ts_server_start = mktime(10, 0, 0, 12, 18, 2004); // Wann startet er?
$transfer_ts = mktime(10, 0, 0, 1, 1, 2005); // Ab wann kann man auf ihm überweisen?

# DIVERSES
$STYLESHEET_BASEDIR = 'styles/';

# STYLESHEETS:
$standard_stylesheet = $name['default_style'];
$stylesheets['standard'] = array('id'=>'standard', 'name'=>'HackTheNet Standard', 'author'=>'HackTheNet-Team', 'bigacc'=>'no');
$stylesheets['crystal'] = array('id'=>'crystal', 'name'=>'HackTheNet Crystal', 'author'=>'HackTheNet-Team', 'bigacc'=>'no');
$stylesheets['konsole'] = array('id'=>'konsole', 'name'=>'Konsole', 'author'=>'Volkmar', 'bigacc'=>'yes');
$stylesheets['anti-ie'] = array('id'=>'anti-ie', 'name'=>'Anti-IE', 'author'=>'Volkmar', 'bigacc'=>'yes');
$stylesheets['modern'] = array('id'=>'modern', 'name'=>'Modern', 'author'=>'Volkmar und xXxUnKnownxXx', 'bigacc'=>'no');
$stylesheets['modern-ie'] = array('id'=>'modern-ie', 'name'=>'Modern f&uuml;r Internet Explorer', 'author'=>'Volkmar und xXxUnKnownxXx', 'bigacc'=>'yes');

# Installiert, sobald die Datenbank mit der Tabelle `setting` erreichbar ist.
# Über Administration -> Optionen ("Neu installieren: Ja") wird re_install
# geleert, dann leitet pub.php wieder zum Installer um.
$htn_installed = $htn_db_ok && $name['re_install'] !== '';
?>
