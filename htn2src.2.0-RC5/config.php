<?php

# DATENBANKEN:
$database_prefix='htn_server';
$database_suffix='';

# Zugangsdaten für MySQL. Können auch über die Umgebungsvariablen
# HTN_DB_HOST, HTN_DB_PORT, HTN_DB_USER, HTN_DB_PASSWORD gesetzt werden.
$db_host='localhost';
$db_username='root';
$db_password='';

# Zeitzone des Spiels
date_default_timezone_set(getenv('HTN_TIMEZONE') ?: 'Europe/Berlin');

# Debug-Modus: zeigt SQL-Fehler und PHP-Fehler im Browser an.
if(!defined('HTN_DEBUG')) define('HTN_DEBUG', getenv('HTN_DEBUG') === '1');

# STYLESHEETS:
$standard_stylesheet='crystal';
$stylesheets['standard']=array('id'=>'standard', 'name'=>'HackTheNet Standard', 'author'=>'HackTheNet-Team', 'bigacc'=>'no');
$stylesheets['crystal']=array('id'=>'crystal', 'name'=>'HackTheNet Crystal', 'author'=>'HackTheNet-Team', 'bigacc'=>'no');
$stylesheets['konsole']=array('id'=>'konsole', 'name'=>'Konsole', 'author'=>'Volkmar', 'bigacc'=>'yes');
$stylesheets['anti-ie']=array('id'=>'anti-ie', 'name'=>'Anti-IE', 'author'=>'Volkmar', 'bigacc'=>'yes');

# KEINE MITSPIELER:
$no_ranking_users='1,2';
$no_ranking_clusters='2'; # Nur eine Angabe möglich

# KONSTANTEN
define('UPDATE_INTERVAL',10800);  # Interval für Punkte-Updates in Sekunden
define('MIN_ATTACK_XDEFENCE',9);
define('MIN_INACTIVE_TIME',259200);  # Inaktive Zeit vor möglichem Angriff
define('REMOTE_HIJACK_DELAY',172800);  # Wartezeit zwischen zwei Remote Hijacks
define('MAX_USERS_PER_SERVER',4444);  # Maximale Anzahl von Spielern pro Server

# DIVERSES
$REMOTE_FILES_DIR='.'; # dreck
$STYLESHEET_BASEDIR='styles/';



?>
