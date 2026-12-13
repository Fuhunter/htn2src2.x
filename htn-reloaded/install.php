<?php
/**
 * Install Script
 * Installiert das Spiel und erstellt eine neue Runde.
 * @author Seberoth (PHP-8.5/MySQL-8-Port: Schema aus DATABASE.DUMP.SQL,
 *         Zugangsdaten in data/config.local.php statt config.php)
 *
 * Mit Docker wird der Installer nicht benötigt: die Datenbank wird aus
 * DATABASE.DUMP.SQL angelegt und die Zugangsdaten kommen aus HTN_DB_*.
 **/

define('IN_HTN', 1);
define('DEFAULT_LANG', 'de');

include 'config.php';

function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function back_link($msg)
{
    echo '   <h3>' . h($msg) . '</h3><p><a href="install.php?step=3">Hier</a> klicken um die Daten nochmals einzugeben.</p>' . "\n";
}

/** Zerlegt einen SQL-Dump in einzelne Anweisungen. */
function split_sql($sql)
{
    $sql = preg_replace('/^\s*(--|#).*$/m', '', $sql);
    $out = array();
    $cur = '';
    $quote = '';
    $len = strlen($sql);
    for ($i = 0; $i < $len; $i++) {
        $c = $sql[$i];
        $cur .= $c;
        if ($quote !== '') {
            if ($c === '\\') { $cur .= $sql[++$i] ?? ''; continue; }
            if ($c === $quote) $quote = '';
        } elseif ($c === "'" || $c === '"' || $c === '`') {
            $quote = $c;
        } elseif ($c === ';') {
            if (trim($cur) !== ';') $out[] = trim($cur);
            $cur = '';
        }
    }
    if (trim($cur) !== '') $out[] = trim($cur);
    return $out;
}

// Neuinstallation einer bestehenden Datenbank (Administration -> Optionen ->
// "Neu installieren") nur mit dem Passwort der konfigurierten Datenbank, damit
// niemand Fremdes das Spiel auf eine andere Datenbank umbiegen kann.
$reinstall = $htn_db_ok;

if ($htn_installed) {
    echo '<p>HackTheNet ist bereits installiert. Für eine Neuinstallation in der Administration unter Optionen "Neu installieren" wählen.</p>';
    exit;
}

// Installations-Token: Nur wer Zugriff auf den Server hat, darf (neu) installieren -
// auch wenn die Datenbank gerade nicht erreichbar ist. Das Token steht in
// HTN_INSTALL_TOKEN oder wird beim ersten Aufruf zufällig in data/install.token erzeugt
// (und ins Server-Log geschrieben).
$install_token = (string)getenv('HTN_INSTALL_TOKEN');
if ($install_token === '') {
    $tf = __DIR__ . '/data/install.token';
    if (!is_file($tf)) {
        if (!is_dir(__DIR__ . '/data')) @mkdir(__DIR__ . '/data', 0775, true);
        @file_put_contents($tf, bin2hex(random_bytes(12)));
        @chmod($tf, 0600);
        error_log('HTN Installations-Token: ' . trim((string)@file_get_contents($tf)) . ' (steht auch in data/install.token)');
    }
    $install_token = trim((string)@file_get_contents($tf));
}
$given_token = (string)($_POST['install_token'] ?? ($_COOKIE['htn_install_token'] ?? ''));
if ($install_token === '' || !hash_equals($install_token, $given_token)) {
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>HackTheNet Installation</title></head><body><h2>HackTheNet Installation</h2>';
    if ($install_token === '') echo '<p>data/ ist nicht beschreibbar - Installation nicht möglich.</p>';
    else {
        if ($given_token !== '') echo '<p style="color:red">Falsches Installations-Token.</p>';
        echo '<p>Bitte das Installations-Token eingeben. Es steht in <i>data/install.token</i> auf dem Server (bzw. in HTN_INSTALL_TOKEN) und im Server-Log.</p>';
        echo '<form method="post" action="install.php"><input type="password" name="install_token" size="30"> <input type="submit" value="Weiter"></form>';
    }
    echo '</body></html>';
    exit;
}
setcookie('htn_install_token', $install_token, array('httponly' => true, 'samesite' => 'Strict', 'path' => '/'));

$step = (string)($_GET['step'] ?? '1');
$lang = preg_match('/^[a-z]{2}$/', (string)($_POST['lang'] ?? '')) ? $_POST['lang'] : DEFAULT_LANG;

$dirs = array('data', 'data/regtmp', 'data/login', 'data/_server1', 'data/_server1/tmp', 'data/_server1/usrimgs', 'data/_server1/verifyimgs');
foreach ($dirs as $d) {
    if (!is_dir($d)) @mkdir($d, 0775, true);
}

?><!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>HackTheNet 2.1 Install</title>
  <link rel="stylesheet" href="styles/crystal/style.css" type="text/css">
  <link rel="SHORTCUT ICON" href="favicon.ico" />
</head>
<body>
  <div class="header">
  <h1>HTN 2.1</h1>
   <ul class="navigation">
    <li><div class="help">In diesem Schritt wird HTN 2.1 konfiguriert.</div></li>
    <?php foreach (array(1 => 'Sprache', 2 => 'Voraussetzungen', 3 => 'Daten', 4 => 'Installation') as $n => $t) {
        echo '<li>' . ($step == $n ? '<strong style="color:red">' : '<strong>') . 'Schritt ' . $n . ': ' . $t . '</strong></li>';
    } ?>
   </ul>
  </div>
  <div id="abook-selpage">
<?php
switch ($step) {
default:
    echo '   <h3>Bitte wählen Sie die Standard-Sprache aus</h3>
    <form method="post" action="install.php?step=2">
     <table>
      <tr><th>Sprache</th><td><select name="lang"><option value="de">Deutsch</option></select></td></tr>
      <tr><td><input type="submit" value="   Weiter   "></td></tr>
     </table>
    </form>' . "\n";
    break;

case '2':
    $failure = 0;
    echo '   <h3>Einstellungen prüfen</h3><p>' . "\n";
    $checks = array(
        'PHP-Version ' . PHP_VERSION . ' (mind. 8.1)' => version_compare(PHP_VERSION, '8.1.0', '>='),
        'PHP-Erweiterung mysqli' => extension_loaded('mysqli'),
        'PHP-Erweiterung pdo_mysql' => extension_loaded('pdo_mysql'),
        'PHP-Erweiterung gd (Anti-Bot-Bilder)' => extension_loaded('gd'),
    );
    foreach ($dirs as $d) {
        $checks['Ordner "' . $d . '" beschreibbar'] = is_writable($d);
    }
    foreach ($checks as $label => $ok) {
        echo '    ' . h($label) . ': <span style="color:' . ($ok ? 'green">ok' : 'red">fehlt') . '</span><br>' . "\n";
        if (!$ok) $failure++;
    }
    echo '</p>';
    if ($failure == 0) {
        echo '    <form method="post" action="install.php?step=3">
    <input type="hidden" name="lang" value="' . h($lang) . '">
    <p><input type="submit" value="Weiter"> mit Eingabe der Daten</p>
    </form>' . "\n";
    } else {
        echo '    <p>Bitte die rot markierten Punkte beheben.</p>' . "\n";
    }
    break;

case '3':
    echo '   <h3>Bitte geben Sie Ihre Daten ein</h3>
    <form method="post" action="install.php?step=4">
     <table>' . "\n";
    if ($reinstall) {
        echo '      <tr><td colspan="2">Die Datenbank <b>' . h($database_name) . '</b> wird neu angelegt. ALLE Spielstände gehen verloren!</td></tr>
      <tr><th>Passwort des MySQL-Benutzers ' . h($db_username) . '</th><td><input type="password" size="20" name="pass"></td></tr>' . "\n";
    } else {
        echo '      <tr><th>MySQL Server</th><td><input type="text" size="20" name="host" value="' . h($db_host) . '"></td></tr>
      <tr><th>MySQL Port</th><td><input type="text" size="6" name="port" value="3306"></td></tr>
      <tr><th>MySQL Benutzername</th><td><input type="text" size="20" name="name" value="' . h($db_username) . '"></td></tr>
      <tr><th>MySQL Passwort</th><td><input type="password" size="20" name="pass"></td></tr>
      <tr><th>MySQL Datenbank</th><td><input type="text" size="20" name="db" value="' . h($database_name) . '"></td></tr>' . "\n";
    }
    echo '      <tr><th colspan="2">&nbsp;</th></tr>
      <tr><th>Admin Benutzername</th><td><input type="text" size="20" name="admin_name" value="Administrator"></td></tr>
      <tr><th>Admin Passwort (mind. 6 Zeichen)</th><td><input type="password" size="20" name="admin_pass"></td></tr>
      <tr><th>Admin E-Mail</th><td><input type="text" size="20" name="admin_mail"></td></tr>
      <tr><td><input type="submit" value="   Installieren   "></td><td><input type="reset" value="   Löschen   "></td></tr>
     </table>
    <input type="hidden" name="lang" value="' . h($lang) . '">
    </form>' . "\n";
    break;

case '4':
    $admin_name = trim((string)($_POST['admin_name'] ?? ''));
    $admin_pass = (string)($_POST['admin_pass'] ?? '');
    $admin_mail = trim((string)($_POST['admin_mail'] ?? ''));
    if (!preg_match('/^[A-Za-z0-9_\-]{3,20}$/', $admin_name)) { back_link('Ungültiger Admin-Name (3-20 Zeichen: Buchstaben, Ziffern, _ und -).'); break; }
    if (strlen($admin_pass) < 6) { back_link('Das Admin-Passwort muss mindestens 6 Zeichen haben.'); break; }
    if (!filter_var($admin_mail, FILTER_VALIDATE_EMAIL)) { back_link('Ungültige E-Mail-Adresse.'); break; }

    if ($reinstall) {
        if ((string)$db_password === '' || !hash_equals((string)$db_password, (string)($_POST['pass'] ?? ''))) { back_link('Falsches Datenbank-Passwort.'); break; }
        $host = $db_host; $port = (int)dbPort; $user = $db_username; $pass = $db_password; $database = $database_name;
    } else {
        $host = trim((string)($_POST['host'] ?? 'localhost'));
        $port = (int)($_POST['port'] ?? 3306);
        $user = (string)($_POST['name'] ?? '');
        $pass = (string)($_POST['pass'] ?? '');
        $database = trim((string)($_POST['db'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $database)) { back_link('Ungültiger Datenbankname.'); break; }
        if ($port < 1 || $port > 65535) $port = 3306;
        mysqli_report(MYSQLI_REPORT_OFF);
        $link = @mysqli_connect($host, $user, $pass, '', $port);
        if (!$link) { back_link('Es konnte keine Verbindung zur Datenbank hergestellt werden.'); break; }
        mysqli_set_charset($link, 'utf8mb4');
        mysqli_query($link, "SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION'");
        $GLOBALS['htn_db'] = $link;
    }

    db_raw_query('CREATE DATABASE IF NOT EXISTS `' . $database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    if (!db_select_db($database)) { back_link('Die Datenbank konnte nicht erstellt werden: ' . db_error()); break; }

    $dump = @file_get_contents(__DIR__ . '/DATABASE.DUMP.SQL');
    if ($dump === false) { back_link('DATABASE.DUMP.SQL nicht gefunden.'); break; }
    $statements = split_sql($dump);
    $errors = array();
    foreach ($statements as $q) {
        if (preg_match('/^CREATE TABLE IF NOT EXISTS `([a-z_]+)`/i', $q, $m)) {
            db_raw_query('DROP TABLE IF EXISTS `' . $m[1] . '`');
        }
        if (!db_raw_query($q)) $errors[] = db_error();
    }
    if ($errors) {
        echo '<p>' . nl2br(h(implode("\n", $errors))) . '</p>';
        back_link('Die Datenbank konnte nicht gefüllt werden!');
        break;
    }

    // Test-Daten entfernen, Admin-Account einrichten
    db_raw_query('DELETE FROM users WHERE id<>1');
    db_raw_query('DELETE FROM pcs WHERE owner<>1');
    db_raw_query('DELETE FROM clusters WHERE id<>1');
    foreach (array('mails', 'logins', 'abooks_entrys', 'rank_users', 'rank_clusters', 'sysmsgs', 'logs', 'transfers', 'upgrades', 'attacks') as $t) {
        db_raw_query('DELETE FROM `' . $t . '`');
    }
    $n = db_escape($admin_name);
    db_raw_query("UPDATE users SET name='$n', email='" . db_escape($admin_mail) . "', password='" . db_escape(password_hash($admin_pass, PASSWORD_DEFAULT)) . "', sid='', lang='" . db_escape($lang) . "' WHERE id=1");
    db_raw_query("UPDATE pcs SET owner_name='$n' WHERE owner=1");
    db_raw_query("UPDATE clusters SET events='" . db_escape(date('H:i') . ' Der Cluster wird durch ' . $admin_name . ' gegr&uuml;ndet!') . "' WHERE id=1");
    db_raw_query("UPDATE setting SET value='true' WHERE name='re_install'");
    db_raw_query("UPDATE setting SET value='" . db_escape($lang) . "' WHERE name='lang'");

    if (!$reinstall) {
        $conf = array(
            'database_name' => $database, 'db_host' => $host, 'db_username' => $user,
            'db_password' => $pass, 'db_port' => $port, 'admin_email' => $admin_mail,
        );
        $php = "<?php\n// Geschrieben von install.php am " . date('Y-m-d H:i') . "\n";
        foreach ($conf as $k => $v) $php .= '$' . $k . ' = ' . var_export($v, true) . ";\n";
        if (@file_put_contents(__DIR__ . '/data/config.local.php', $php, LOCK_EX) === false) {
            echo '<p>data/config.local.php konnte nicht geschrieben werden. Bitte mit folgendem Inhalt anlegen:</p><pre>' . h($php) . '</pre>';
        }
    }

    echo '   <h3>HTN 2.1 wurde erfolgreich installiert.</h3>
    <p>Login als <b>' . h($admin_name) . '</b>. Die Administration ist im Spiel über das Menü erreichbar.</p>
    <p><a href="pub.php">Weiter</a> zu HTN 2.1</p>' . "\n";
    break;
}
?>
  </div>
</body>
</html>
