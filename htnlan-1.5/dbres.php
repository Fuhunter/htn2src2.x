<?php
/*
 * dbres.php - PHP 8 compatibility layer for HackTheNet
 *
 * Replaces the ext/mysql functions (removed in PHP 7) with thin wrappers
 * around mysqli and provides a locale-independent German replacement for
 * strftime() (deprecated since PHP 8.1).
 *
 * HTN.LAN: htn_db_open() verbindet mit den Daten aus config.php und wählt
 * die Datenbank aus.
 *
 * The file name matches the "*res.php" rule in .htaccess, so it cannot be
 * requested directly.
 */

if (!defined('IN_HTN')) {
  die('Hacking attempt');
}

mysqli_report(MYSQLI_REPORT_OFF);

$GLOBALS['htn_db'] = null;

/**
 * Connects to MySQL. Settings come from config.php and can be overridden
 * with the environment variables HTN_DB_HOST, HTN_DB_PORT, HTN_DB_USER,
 * HTN_DB_PASSWORD and HTN_DB_SOCKET.
 */
function db_connect($host, $user, $password)
{
  $host = getenv('HTN_DB_HOST') !== false ? getenv('HTN_DB_HOST') : $host;
  $user = getenv('HTN_DB_USER') !== false ? getenv('HTN_DB_USER') : $user;
  $password = getenv('HTN_DB_PASSWORD') !== false ? getenv('HTN_DB_PASSWORD') : $password;
  $port = getenv('HTN_DB_PORT') !== false ? (int)getenv('HTN_DB_PORT') : 3306;
  $socket = getenv('HTN_DB_SOCKET') !== false ? getenv('HTN_DB_SOCKET') : null;
  if ($host === '') $host = 'localhost';

  $db = @mysqli_connect($host, $user, $password, '', $port, $socket);
  if (!$db) return false;
  mysqli_set_charset($db, 'utf8mb4');
  // Die Spiellogik stammt aus MySQL-4-Zeiten: sie schreibt z.B. '' in
  // Zahlenspalten und lässt Spalten ohne Default weg. Daher kein Strict Mode.
  mysqli_query($db, "SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION'");
  $GLOBALS['htn_db'] = $db;
  return $db;
}

/** Verbindet (falls nötig) und wählt die Spiel-Datenbank aus. */
function htn_db_open()
{
  global $db_host, $db_username, $db_password, $database_prefix, $database_suffix;
  if (!$GLOBALS['htn_db'] && !db_connect($db_host, $db_username, $db_password)) return false;
  return db_select_db($database_prefix.$database_suffix);
}

function db_link()
{
  return $GLOBALS['htn_db'];
}

function db_select_db($name)
{
  return $GLOBALS['htn_db'] ? mysqli_select_db($GLOBALS['htn_db'], $name) : false;
}

function db_raw_query($q)
{
  if (!$GLOBALS['htn_db']) return false;
  return mysqli_query($GLOBALS['htn_db'], $q);
}

function db_db_query($dbname, $q)
{
  db_select_db($dbname);
  return db_raw_query($q);
}

function db_escape($s)
{
  if ($s === null) return '';
  if (is_bool($s)) $s = (int)$s;
  if (!$GLOBALS['htn_db']) return addslashes((string)$s);
  return mysqli_real_escape_string($GLOBALS['htn_db'], (string)$s);
}

function db_error()
{
  return $GLOBALS['htn_db'] ? mysqli_error($GLOBALS['htn_db']) : 'not connected';
}

function db_errno()
{
  return $GLOBALS['htn_db'] ? mysqli_errno($GLOBALS['htn_db']) : 2002;
}

function db_close()
{
  if ($GLOBALS['htn_db']) mysqli_close($GLOBALS['htn_db']);
  $GLOBALS['htn_db'] = null;
  return true;
}

function db_num_rows($r)
{
  return ($r instanceof mysqli_result) ? mysqli_num_rows($r) : 0;
}

function db_fetch_assoc($r)
{
  if (!($r instanceof mysqli_result)) return false;
  $row = mysqli_fetch_assoc($r);
  return $row === null ? false : $row;
}

function db_fetch_array($r)
{
  if (!($r instanceof mysqli_result)) return false;
  $row = mysqli_fetch_array($r);
  return $row === null ? false : $row;
}

function db_fetch_row($r)
{
  if (!($r instanceof mysqli_result)) return false;
  $row = mysqli_fetch_row($r);
  return $row === null ? false : $row;
}

/** Emulates mysql_result($result, $row, $field). */
function db_result($r, $row = 0, $field = 0)
{
  if (!($r instanceof mysqli_result)) return false;
  $row = (int)$row;
  if ($row < 0 || $row >= mysqli_num_rows($r)) return false;
  mysqli_data_seek($r, $row);
  $data = mysqli_fetch_array($r);
  if (!$data) return false;
  return array_key_exists($field, $data) ? $data[$field] : false;
}

function db_data_seek($r, $row)
{
  if (!($r instanceof mysqli_result)) return false;
  return mysqli_data_seek($r, (int)$row);
}

function db_insert_id()
{
  return $GLOBALS['htn_db'] ? mysqli_insert_id($GLOBALS['htn_db']) : 0;
}

function db_affected_rows()
{
  return $GLOBALS['htn_db'] ? mysqli_affected_rows($GLOBALS['htn_db']) : 0;
}

function db_free_result($r)
{
  if ($r instanceof mysqli_result) mysqli_free_result($r);
  return true;
}

/**
 * Locale-independent replacement for strftime() with German names.
 * Supports the format specifiers used by HackTheNet.
 */
function htn_strftime($format, $ts = null)
{
  static $days = array('Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag');
  static $months = array(1=>'Januar','Februar','März','April','Mai','Juni','Juli','August','September','Oktober','November','Dezember');
  if ($ts === null) $ts = time();
  $ts = (int)$ts;
  $map = array(
    '%a' => mb_substr($days[(int)date('w', $ts)], 0, 2),
    '%A' => $days[(int)date('w', $ts)],
    '%b' => mb_substr($months[(int)date('n', $ts)], 0, 3),
    '%B' => $months[(int)date('n', $ts)],
    '%d' => date('d', $ts),
    '%e' => date('j', $ts),
    '%m' => date('m', $ts),
    '%y' => date('y', $ts),
    '%Y' => date('Y', $ts),
    '%H' => date('H', $ts),
    '%M' => date('i', $ts),
    '%S' => date('s', $ts),
    '%x' => date('d.m.Y', $ts),
    '%X' => date('H:i:s', $ts),
    '%%' => '%',
  );
  return strtr($format, $map);
}
