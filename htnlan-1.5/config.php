<?php
// HTN.LAN by Schnitzel - Konfiguration
//
// Die Einstellungen des Installations-Scripts (install.php) stehen in
// data/config.local.php (wird von install.php geschrieben, ist per .htaccess
// gesperrt). Die Datenbank-Zugangsdaten können außerdem über die
// Umgebungsvariablen HTN_DB_HOST, HTN_DB_PORT, HTN_DB_USER, HTN_DB_PASSWORD
// und HTN_DB_NAME gesetzt werden (z.B. im Docker-Container).

if(!defined('HTN_CONFIG_LOADED')) {
define('HTN_CONFIG_LOADED', true);

date_default_timezone_set(getenv('HTN_TIMEZONE') ?: 'Europe/Berlin');
define('HTN_DEBUG', getenv('HTN_DEBUG') == '1');

$htn_cfg = array();
if(is_file(__DIR__.'/data/config.local.php')) {
  $htn_cfg = include __DIR__.'/data/config.local.php';
  if(!is_array($htn_cfg)) $htn_cfg = array();
}
$htnlan_installed = !empty($htn_cfg['installed']);

$htn_c = function($key, $default) use ($htn_cfg) {
  return array_key_exists($key, $htn_cfg) ? $htn_cfg[$key] : $default;
};

define('geschwindigkeit', (float)$htn_c('speed', 30)); #Geschwindigkeit des Spieles Standart: 10;
define('startgeld', (int)$htn_c('money', 10000)); #Startgeld für neue PC's

$only_big_accounts = (bool)$htn_c('only_big_accounts', true);
$database_prefix = getenv('HTN_DB_NAME') !== false ? getenv('HTN_DB_NAME') : (string)$htn_c('db_name', 'htnlan');
$database_suffix = '';
$db_use_this_values = true;
$db_host = (string)$htn_c('db_host', 'localhost');
$db_username = (string)$htn_c('db_user', 'root');
$db_password = (string)$htn_c('db_password', '');

$standard_stylesheet='crystal';
$stylesheets['standard']=array('id'=>'standard', 'name'=>'HackTheNet Standard', 'author'=>'HackTheNet-Team', 'bigacc'=>'no');
$stylesheets['crystal']=array('id'=>'crystal', 'name'=>'HackTheNet Crystal', 'author'=>'HackTheNet-Team', 'bigacc'=>'no');
$stylesheets['blackcs']=array('id'=>'blackcs', 'name'=>'Hackthenet Black-Crystal (FF only)', 'author'=>'xXxUnKnownxXx', 'bigacc'=>'no');
$stylesheets['konsole']=array('id'=>'konsole', 'name'=>'Konsole', 'author'=>'Volkmar', 'bigacc'=>'no');
$stylesheets['anti-ie']=array('id'=>'anti-ie', 'name'=>'Anti-IE', 'author'=>'Volkmar', 'bigacc'=>'no');
$stylesheets['modern'] = array('id'=>'modern', 'name'=>'Modern', 'author'=>'Volkmar und xXxUnKnownxXx', 'bigacc'=>'no');
$stylesheets['modern-ie'] = array('id'=>'modern-ie', 'name'=>'Modern für Internet Explorer', 'author'=>'Volkmar und xXxUnKnownxXx', 'bigacc'=>'yes');

$no_ranking_users='1';
$no_ranking_clusters='2'; # Nur eine Angabe möglich

define('UPDATE_INTERVAL', (int)$htn_c('game_update', 10800)); # Interval für Punkte-Updates in Sekunden
define('MIN_ATTACK_XDEFENCE', 9);
define('MIN_INACTIVE_TIME', ((int)$htn_c('game_inactive', 259200)/geschwindigkeit)); # Inaktive Zeit vor möglichem Angriff
define('REMOTE_HIJACK_DELAY', ((int)$htn_c('game_hijack', 172800)/geschwindigkeit)); # Wartezeit zwischen zwei Remote Hijacks
define('MAX_USERS_PER_SERVER', (int)$htn_c('game_users', 4444)); # Maximale Anzahl von Spielern pro Server
define('MIN_ATTACK_POINTS', (int)$htn_c('game_attack_points', 500)); # Minimale Anzahl von Punkten bis ein Spieler angegriffen werden kann
define('NO_TRANSFER', (int)$htn_c('game_notrans', 21600)); #Anzahl Sekunden in denen kein Geld überwiesen und der Clusterbeitrag nicht erhöht werden kann
define('LOGIN_TIME', 259200); # Letzte Loginzeit < aktuelle Zeit - LOGIN_TIME = PCs des Users werden zum hijacken freigegeben

$REMOTE_FILES_DIR='.'; # dreck
$STYLESHEET_BASEDIR='styles/';

$round_duration = (int)$htn_c('round_duration', 7*24*60*60);

$admin_password = (string)$htn_c('admin_password', '');
$admin_username = (string)$htn_c('admin_username', '');
$admin_mail = (string)$htn_c('admin_mail', '');
$newround_pw = (string)$htn_c('newround_pw', '');
$computers_to_fill = (int)$htn_c('computers_to_fill', 0);

unset($htn_c);
}
