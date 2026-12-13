<?php
/**
* Install Script
* Installiert das Spiel und erstellt eine neue Runde.
* @author xXxUnKnownxXx
* @version 0.2 (PHP 8.5 / MySQL 8)
*
* Die Einstellungen werden in data/config.local.php gespeichert (nicht mehr in
* config.php). Das Datenbankschema steht in DATABASE.DUMP.SQL.
**/

define('IN_HTN', 1);
include_once 'config.php';
include_once 'dbres.php';

if ($htnlan_installed) {
	echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>HTN.LAN</title></head><body>';
	echo 'HTN.Lan wurde bereits installiert.<br>Wenn du HTN.Lan neu installieren willst, lösche bitte die Datei <i>data/config.local.php</i>.';
	echo '</body></html>';
	exit;
}

// Installations-Token: Nur wer Zugriff auf den Server hat, darf installieren.
// Das Token steht in HTN_INSTALL_TOKEN oder wird beim ersten Aufruf zufällig in
// data/install.token erzeugt (und ins Server-Log geschrieben:
// docker compose logs web | grep "Installations-Token").
$install_token = (string)getenv('HTN_INSTALL_TOKEN');
if ($install_token === '') {
	$tf = __DIR__.'/data/install.token';
	if (!is_file($tf)) {
		@file_put_contents($tf, bin2hex(random_bytes(12)));
		@chmod($tf, 0600);
		error_log('HTN.Lan Installations-Token: '.trim((string)@file_get_contents($tf)).' (steht auch in data/install.token)');
	}
	$install_token = trim((string)@file_get_contents($tf));
}
if ($install_token === '') {
	echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>HTN.LAN</title></head><body>data/ ist nicht beschreibbar - Installation nicht möglich.</body></html>';
	exit;
}
$given_token = (string)($_POST['install_token'] ?? ($_COOKIE['htn_install_token'] ?? ''));
if (!hash_equals($install_token, $given_token)) {
	echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>HTN.LAN Installation</title></head><body>';
	echo '<h2>HTN.Lan Installation</h2>';
	if ($given_token !== '') echo '<p style="color:red">Falsches Installations-Token.</p>';
	echo '<p>Bitte das Installations-Token eingeben. Es steht in <i>data/install.token</i> auf dem Server ';
	echo '(bzw. in der Umgebungsvariable HTN_INSTALL_TOKEN) und im Server-Log.</p>';
	echo '<form method="post" action="install.php"><input type="password" name="install_token" size="30"> <input type="submit" value="Weiter"></form>';
	echo '</body></html>';
	exit;
}
setcookie('htn_install_token', $install_token, array('httponly' => true, 'samesite' => 'Strict', 'path' => '/'));

$step = (string)($_GET['step'] ?? '');
if ($step == '') { $step = '1'; }
$do = (string)($_GET['do'] ?? '');

define('HTN_LOCAL_CONFIG', __DIR__.'/data/config.local.php');

/** Schreibt die Einstellungen (ohne PHP-Code aus Benutzereingaben) nach data/config.local.php. */
function install_write_config($cfg) {
	$php = "<?php\n// HTN.LAN Einstellungen - geschrieben von install.php am ".date('d.m.Y H:i')."\n"
	     . "if(!defined('HTN_CONFIG_LOADED')) exit;\n"
	     . "return ".var_export($cfg, true).";\n";
	$ok = @file_put_contents(HTN_LOCAL_CONFIG, $php, LOCK_EX) !== false;
	@chmod(HTN_LOCAL_CONFIG, 0640);
	if (function_exists('opcache_invalidate')) @opcache_invalidate(HTN_LOCAL_CONFIG, true);
	return $ok;
}

function install_read_config() {
	if (!is_file(HTN_LOCAL_CONFIG)) return array();
	$cfg = include HTN_LOCAL_CONFIG;
	return is_array($cfg) ? $cfg : array();
}

function h($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** Spielt DATABASE.DUMP.SQL ein. Liefert '' oder eine Fehlermeldung. */
function install_import_schema() {
	$sql = @file_get_contents(__DIR__.'/DATABASE.DUMP.SQL');
	if ($sql === false) return 'DATABASE.DUMP.SQL nicht gefunden.';
	$sql = preg_replace('~^--[^\n]*\n~m', '', $sql);
	foreach (explode(";\n", $sql) as $stmt) {
		$stmt = trim($stmt);
		if ($stmt == '') continue;
		if (!db_raw_query($stmt)) return db_error();
	}
	return '';
}

function install_writable_checks() {
	$checks = array(
		'data' => 'Ordner', 'data/newround.txt' => 'Datei', 'data/roundend.txt' => 'Datei',
		'data/install.log' => 'Datei', 'verifyimgs' => 'Ordner', 'data/login' => 'Ordner',
		'data/regtmp' => 'Ordner', 'data/_server1' => 'Ordner', 'data/_server1/usrimgs' => 'Ordner',
		'data/_server1/tmp' => 'Ordner',
	);
	foreach ($checks as $path => $type) {
		if (!file_exists($path)) {
			if ($type == 'Ordner') @mkdir($path, 0777, true); else @touch($path);
		}
	}
	return $checks;
}

$failure = 0;
$checks = install_writable_checks();
foreach ($checks as $path => $type) { if (!is_writable($path)) $failure++; }
if (version_compare(PHP_VERSION, '8.1.0', '<') || !extension_loaded('mysqli') || !extension_loaded('gd')) $failure++;
if ($failure > 0) { $step = '1'; }

?><!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>HackTheNet.LAN Install</title>
  <meta name="author" content="xXxUnKnownxXx">
  <link rel="stylesheet" href="styles/crystal/style.css" type="text/css">
  <link rel="SHORTCUT ICON" href="favicon.ico" />
</head>
<body text="#000000" bgcolor="#FFFFFF" link="#000080" alink="#000080" vlink="#000080">
  <!-- Start Head -->
  <div class="header">
  <h1>HTN.LAN V1.5 by Schnitzel</h1>
  <!-- Start Navi -->
   <ul class="navigation">
<?php
$navi = array(
	'1' => array('Schritt 1', 'Prüfen der Einstellungen', 'In diesem Schritt werden verschiedene Einstellungen geprüft.'),
	'2' => array('Schritt 2', 'Eingabe Ihrer Daten', 'In diesem Schritt <i>müssen</i> die Daten angeben, mit denen HTN.Lan später laufen wird.'),
	'3' => array('Schritt 3', 'Konfigurieren von HTN.Lan.', 'In diesem Schritt wird HTN.Lan konfiguriert.'),
	'5' => array('Schritt 4', 'Subnetze f&uuml;llen', 'In diesem Schritt werden die Subnetzte mit herrenlose(NoName) Computern gefüllt.'),
	'6' => array('Schritt 5', 'Erstellen der Anti-Bot-Bilder.', 'In diesem Schritt werden die Anit-Bot-Bilder erstellt.'),
);
foreach ($navi as $nr => $n) {
	echo '    <li>'."\n";
	echo '     <a href="#" title="">'."\n";
	echo '      '.($step == $nr ? '<font color="red">' : '').'<strong>'.$n[0].'</strong>'.($step == $nr ? '</font>' : '')."\n";
	echo '      <br />'."\n";
	echo '      <em>'.$n[1].'</em>'."\n";
	echo '     </a>'."\n";
	echo '     <div class="help">'.$n[2].'</div>'."\n";
	echo '    </li>'."\n";
}
?>
   </ul>
  <!-- End Navi -->
  </div>
  <!-- End Head -->
  <!-- Start Body -->
  <div id="abook-selpage">
<?php
switch ($step) {
default:
	echo '   <h3>Einstellungen prüfen</h3>'."\n";
	$ok = version_compare(PHP_VERSION, '8.1.0', '>=');
	echo '    <p>PHP Version: <font color="'.($ok ? 'green' : 'red').'">'.h(PHP_VERSION).'</font>'."\n";
	foreach (array('mysqli', 'gd') as $ext) {
		$ok = extension_loaded($ext);
		echo '    <br>PHP-Erweiterung "'.$ext.'": <font color="'.($ok ? 'green' : 'red').'">'.($ok ? 'vorhanden' : 'fehlt').'</font>'."\n";
	}
	foreach ($checks as $path => $type) {
		$ok = is_writable($path);
		echo '    <br>'.$type.' "'.h($path).'" beschreibbar: <font color="'.($ok ? 'green' : 'red').'">'.($ok ? 'an' : 'aus').'</font>'."\n";
	}
	if ($failure == 0) {
		echo '    <p><a href="?step=2"><b>Weiter</b></a> mit Eingabe der Daten</p>'."\n";
	} else {
		echo '    <p>Bitte ändern Sie die aktuellen Ordnerrechte-Einstellungen bzw. die PHP-Installation, bei den rot markierten Punkten.</p>'."\n";
	}
	break;

case '2':
	$env_host = getenv('HTN_DB_HOST');
	$env_user = getenv('HTN_DB_USER');
	$env_pass = getenv('HTN_DB_PASSWORD');
	$env_name = getenv('HTN_DB_NAME');
	echo '   <h3>Bitte geben Sie Ihre Daten ein</h3>'."\n";
	if ($env_host !== false || $env_user !== false || $env_pass !== false || $env_name !== false) {
		echo '   <p><i>Hinweis: Die Datenbank-Zugangsdaten wurden über Umgebungsvariablen (HTN_DB_*) gesetzt und haben Vorrang vor den Eingaben.</i></p>'."\n";
	}
	echo '    <form method="post" action="?step=3">'."\n";
	echo '     <table>'."\n";
	echo '      <tr><th>MySQL Benutzername</th><td><input type="text" size="20" name="name" value="'.h($env_user !== false ? $env_user : '').'"></td></tr>'."\n";
	echo '      <tr><th>MySQL Passwort</th><td><input type="password" size="20" name="pass"></td></tr>'."\n";
	echo '      <tr><th>MySQL Datenbank</th><td><input type="text" size="20" name="db" value="'.h($env_name !== false ? $env_name : 'htnlan').'"></td></tr>'."\n";
	echo '      <tr><th>MySQL Server</th><td><input type="text" size="20" name="host" value="'.h($env_host !== false ? $env_host : 'localhost').'"></td></tr>'."\n";
	echo '      <tr><td><input type="submit" value="   Weiter   "></td><td><input type="reset"  value="   L&ouml;schen   "></td></tr>'."\n";
	echo '     </table>'."\n";
	echo '    </form>'."\n";
	break;

case '3':
	switch ($do) {
	default:
		/**
		 * Verbindet zur Datenbank, legt sie (falls nötig) an und spielt das Schema ein.
		 **/
		$host = (string)($_POST['host'] ?? 'localhost');
		$name = (string)($_POST['name'] ?? '');
		$pass = (string)($_POST['pass'] ?? '');
		$database = getenv('HTN_DB_NAME') !== false ? getenv('HTN_DB_NAME') : trim((string)($_POST['db'] ?? ''));
		if (!preg_match('/^[A-Za-z0-9_$-]{1,64}$/', $database)) {
			echo '   <h3>Ungültiger Datenbankname!</h3><p><a href="?step=2"><b>Hier</b></a> klicken um die Daten nochmals einzugeben.</p>'."\n";
			break;
		}
		if (!db_connect($host, $name, $pass)) {
			echo '   <h3>Es konnte keine Verbindung zur Datenbank hergestellt werden.</h3><br /><p> <a href="?step=2"><b>Hier</b></a> klicken um die Daten nochmals einzugeben.</p>'."\n";
			break;
		}
		@db_raw_query('CREATE DATABASE IF NOT EXISTS `'.$database.'` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
		if (!db_select_db($database)) {
			echo '   <h3>Die Datenbank konnte nicht erstellt werden!</h3><br /><p> <a href="?step=2"><b>Hier</b></a> klicken um die Daten nochmals einzugeben.</p>'."\n";
			break;
		}
		$err = install_import_schema();
		if ($err != '') {
			echo '   <p>'.h($err).'</p>'."\n";
			echo '   <h3>Die Datenbank konnte nicht erstellt werden!</h3><br /><p> <a href="?step=2"><b>Hier</b></a> klicken um die Daten nochmals einzugeben.</p>'."\n";
			break;
		}
		$cfg = array('installed' => false, 'db_host' => $host, 'db_user' => $name, 'db_password' => $pass, 'db_name' => $database);
		if (!install_write_config($cfg)) {
			echo '   <h3>data/config.local.php konnte nicht geschrieben werden!</h3>'."\n";
			break;
		}
		echo '   <h3>Datenbank wurde erstellt und gefüllt</h3>'."\n";
		echo '   <p><a href="?step=3&amp;do=config">Weiter</a> zu den Einstellungen</p>'."\n";
		break;

	case 'config':
		echo '   <h3>HTN.Lan Einstellungen</h3>'."\n";
		echo '    <form method="post" action="?step=3&amp;do=conf_write">'."\n";
		echo '     <table>'."\n";
		$fields = array(
			array('New Round Passwort', 'newroundpw', '', 'text'),
			array('Spielgeschwindigkeit', 'speed', '30', 'text'),
			array('Startgeld', 'money', '10000', 'text'),
			array('Interval für<br /> Punkte-Updates in Sekunden', 'game_update', '10800', 'text'),
			array('Inaktive Zeit<br /> vor möglichem Angriff in Sekunden', 'game_inactive', '259200', 'text'),
			array('Wartezeit zwischen<br /> zwei Remote Hijacks in Sekunden', 'game_hijack', '172800', 'text'),
			array('Maximale Anzahl<br /> von Spielern pro Server', 'game_users', '4444', 'text'),
			array('Minimale Anzahl von Punkten<br /> bis ein Spieler angegriffen werden kann', 'game_attack_points', '500', 'text'),
			array('Zeit in der kein Geld überwiesen<br /> und der Clusterbeitrag nicht erhöht werden kann in Sekunden.', 'game_notrans', '21600', 'text'),
			array('Startzeit der Runde (leer lassen für jetzt)<br /><b>Unix-Timestamp!</b>', 'game_starttime', '', 'text'),
			array('Dauer einer Runde in <b>Tagen</b>', 'game_roundduration', '7', 'text'),
		);
		foreach ($fields as $f) {
			echo '      <tr><td>'.$f[0].'</td><td><input type="'.$f[3].'" size="20" name="'.$f[1].'" value="'.$f[2].'"></td></tr>'."\n";
			if ($f[1] == 'money') {
				echo '      <tr><td>Immer Big-Accounts erstellen?</td><td><select name="only_big_accounts"><option value="true">Ja</option><option value="false">Nein</option></select></td></tr>'."\n";
			}
		}
		echo '     </table>'."\n";
		echo '   <h3>Bitte geben Sie Ihre Daten ein</h3>'."\n";
		echo '     <table>'."\n";
		echo '      <tr><th>Admin Benutzername</th><td><input type="text" size="20" name="admin_name"></td></tr>'."\n";
		echo '      <tr><th>Admin Passwort</th><td><input type="password" size="20" name="admin_pass"></td></tr>'."\n";
		echo '      <tr><th>Admin EMail</th><td><input type="text" size="20" name="admin_mail"></td></tr>'."\n";
		echo '      <tr><td><input type="submit" value="   Weiter   "></td><td><input type="reset"  value="   L&ouml;schen   "></td></tr>'."\n";
		echo '     </table>'."\n";
		echo '    </form>'."\n";
		break;

	case 'conf_write':
		$cfg = install_read_config();
		if (empty($cfg['db_name']) || !htn_db_open()) {
			echo '   <h3><a href="?step=2">Datenbank konnte nicht ausgewählt werden.</a></h3>'."\n";
			break;
		}
		$admin_name = trim((string)($_POST['admin_name'] ?? ''));
		$admin_pass = (string)($_POST['admin_pass'] ?? '');
		$admin_mail = trim((string)($_POST['admin_mail'] ?? ''));
		$newroundpw = (string)($_POST['newroundpw'] ?? '');
		if ($admin_name == '' || strlen($admin_name) > 20 || strlen($admin_pass) < 6 || !filter_var($admin_mail, FILTER_VALIDATE_EMAIL)) {
			echo '   <h3>Bitte einen Admin-Namen (max. 20 Zeichen), ein Passwort (mind. 6 Zeichen) und eine gültige E-Mail-Adresse angeben.</h3>'."\n";
			echo '   <p><a href="?step=3&amp;do=config">Zurück</a></p>'."\n";
			break;
		}
		$num = function ($key, $default, $min = 0) {
			$v = trim((string)($_POST[$key] ?? ''));
			if (!is_numeric($v)) return $default;
			return max($min, $v + 0);
		};
		$cfg['speed'] = $num('speed', 30, 1);
		$cfg['money'] = (int)$num('money', 10000);
		$cfg['only_big_accounts'] = (($_POST['only_big_accounts'] ?? 'true') !== 'false');
		$cfg['game_update'] = (int)$num('game_update', 10800, 60);
		$cfg['game_inactive'] = (int)$num('game_inactive', 259200);
		$cfg['game_hijack'] = (int)$num('game_hijack', 172800);
		$cfg['game_users'] = (int)$num('game_users', 4444, 1);
		$cfg['game_attack_points'] = (int)$num('game_attack_points', 500);
		$cfg['game_notrans'] = (int)$num('game_notrans', 21600);
		$duration_days = $num('game_roundduration', 7, 1);
		$cfg['round_duration'] = (int)round($duration_days * 24 * 60 * 60);
		$cfg['admin_username'] = $admin_name;
		$cfg['admin_mail'] = $admin_mail;
		$cfg['admin_password'] = password_hash($admin_pass, PASSWORD_DEFAULT);
		$cfg['newround_pw'] = $newroundpw == '' ? '' : password_hash($newroundpw, PASSWORD_DEFAULT);

		$ts = time();
		db_raw_query('DELETE FROM `users` WHERE `id`=1');
		db_raw_query('DELETE FROM `pcs` WHERE `id`=1');
		db_raw_query('DELETE FROM `clusters` WHERE `id`=2');
		$ok = db_raw_query("INSERT INTO `users` (`id`, `name`, `email`, `password`, `pcs`, `stat`, `liu`, `lic`, `clusterstat`, `ads`, `bigacc`, `login_time`, `stylesheet`, `da_avail`, `pcview_ext`, `lca`, `cluster`)
			VALUES (1, '".db_escape($admin_name)."', '".db_escape($admin_mail)."', '".db_escape($cfg['admin_password'])."', '1', 1000, $ts, $ts, 1000, 'yes', 'yes', 0, 'crystal', 'no', 'yes', 0, 2)");
		$ok = $ok && db_raw_query("INSERT INTO `pcs` (`id`, `name`, `ip`, `owner`, `owner_name`, `owner_cluster`, `owner_cluster_code`, `cpu`, `ram`, `lan`, `mm`, `bb`, `ads`, `dialer`, `auctions`, `bankhack`, `fw`, `mk`, `av`, `ids`, `ips`, `rh`, `sdk`, `trojan`, `credits`, `lmupd`, `country`, `la`, `lrh`, `upgrcode`)
			VALUES (1, 'NoName', '102.1', 1, '".db_escape($admin_name)."', 2, '::root::', '21', 9, '10', '10', '10', '9', '9', '9', '9', '10', '10', '10', '10', '10', '10', '5', '5', 1000000, $ts, 'usa', $ts, $ts, '')");
		$ok = $ok && db_raw_query("INSERT INTO `clusters` (`id`, `name`, `code`, `tax`, `money`, `box1`, `box2`, `box3`, `acceptnew`, `rank`, `srate_total_cnt`, `srate_success_cnt`, `srate_noticed_cnt`, `box4`, `externb`)
			VALUES (2, '::root::', '::root::', 1, 0, 'Wichtig', 'Allgemein', 'Alte Beiträge', 'yes', 0, 0, 0, 0, 'Only Admins', 'nein')");
		// Gewinnspiel-Datensatz (wird sonst erst von newround.php angelegt)
		db_raw_query('DELETE FROM `win` WHERE `id`=1');
		$ok = $ok && db_raw_query("INSERT INTO `win` VALUES (1, 1, 0, ".time().", 0, ".time().", 0, '')");
		if (!$ok) {
			echo '   <p>'.h(db_error()).'</p><h3>Der Admin-Account konnte nicht angelegt werden.</h3>'."\n";
			break;
		}
		if (!install_write_config($cfg)) {
			echo '   <h3>data/config.local.php konnte nicht geschrieben werden!</h3>'."\n";
			break;
		}
		$start = trim((string)($_POST['game_starttime'] ?? ''));
		$start = ctype_digit($start) ? (int)$start : time();
		file_put_contents('data/newround.txt', (string)$start);
		file_put_contents('data/roundend.txt', (string)($start + $cfg['round_duration'] - 3600));
		// erste Punkteberechnung erst nach einem Intervall (sonst blockiert sie den ersten Login)
		file_put_contents('data/calc-time.dat', (string)(time() + (int)($cfg['game_update'] ?? 10800)));
		echo '   <h3>HTN.Lan wurde erfolgreich konfiguriert.</h3>'."\n";
		echo '    <p><a href="?step=5">Weiter</a> zum füllen der Subnets</p>'."\n";
		break;
	}
	break;

case '5':
	switch ($do) {
	default:
		echo '   <h3>Bitte geben Sie Ihre Daten ein</h3>'."\n";
		echo '    <form method="post" action="?step=5&amp;do=fill">'."\n";
		echo '     <table>'."\n";
		echo '      <tr><th>Wieviele Computer pro Subnet?<br><i>freilassen für nicht füllen</i></th><td><input type="text" size="20" name="x"></td></tr>'."\n";
		echo '      <tr><td><input type="submit" value="   Weiter   "></td><td><input type="reset"  value="   L&ouml;schen   "></td></tr>'."\n";
		echo '     </table>'."\n";
		echo '    </form>'."\n";
		break;

	case 'fill':
		$cfg = install_read_config();
		if (empty($cfg['admin_username']) || !htn_db_open()) {
			echo '   <h3><a href="?step=3&amp;do=config">Bitte zuerst die Einstellungen vornehmen.</a></h3>'."\n";
			break;
		}
		$x = min(254, max(0, (int)($_POST['x'] ?? 0)));
		if ($x > 0) {
			echo '   <h3>Subnets wurden gefüllt</h3><p>'."\n";
			include 'fill.php';
			echo '    <a href="?step=6">Weiter</a> mit erstellen der Anti-Bot Bilder</p>'."\n";
		} else {
			echo '   <h3>Subnets wurden nicht gefüllt</h3>'."\n";
			echo '    <p><a href="?step=6">Weiter</a> mit erstellen der Anti-Bot Bilder</p>'."\n";
		}
		$cfg['computers_to_fill'] = $x;
		install_write_config($cfg);
		break;
	}
	break;

case '6':
	$cfg = install_read_config();
	if (empty($cfg['admin_username']) || !htn_db_open()) {
		echo '   <h3><a href="?step=3&amp;do=config">Bitte zuerst die Einstellungen vornehmen.</a></h3>'."\n";
		break;
	}
	include 'new_images.php';
	$cfg['installed'] = true;
	install_write_config($cfg);
	echo '   <h3>Anti-Bot Bilder wurden erstellt</h3>'."\n";
	echo '   <p><a href="pub.php">Weiter</a> zu HTN.Lan</p>'."\n";
	break;
}
?>
  </div>
</body>
</html>
