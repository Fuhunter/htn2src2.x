<?php

/**
 * includes/common_functions.php globale Funktionen.
 * stellt global benötigte Funktionen zur Verfügung.
 * @author      Ingmar
 * @copyright   HackTheNet-Team (www.hackthenet.org)
 * @version     0.0.0.5
 **/

if( !defined('IN_BB') ) die('Hacking attempt!');
if( !defined('CONFIG_LOADED') ) die('config file not loaded');


/**
 * Stellt die Verbindung zum MySQL-Server her (mysqli).
 * Zugangsdaten kommen aus core/config.php, die wiederum Umgebungsvariablen
 * (HTN_DB_HOST, HTN_DB_PORT, HTN_DB_USER, HTN_DB_PASSWORD, HTN_DB_NAME, HTN_DB_SOCKET) auswertet.
 **/
function db_connect()
{
  global $db;
  
  mysqli_report(MYSQLI_REPORT_OFF);
  $db = mysqli_init();
  $db->options(MYSQLI_OPT_LOCAL_INFILE, false); // keine lokalen Dateien laden
  $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3);
  $ok = @$db->real_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT, (DB_SOCKET !== '' ? DB_SOCKET : null));
  if(!$ok)
  {
    error_log('htnBB: database connection failed: ' . mysqli_connect_error());
    $db = NULL;
    http_response_code(503);
    die('<p><strong>Verbindung zur Datenbank konnte nicht aufgebaut werden!</strong></p>');
  }
  $db->set_charset('utf8mb4');
  // Das Board stammt aus MySQL-4.1-Zeiten: kein Strict Mode.
  $db->query("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
}


/**
 * Sendet eine Anfrage an den MySQL-Server
 * @return resource
 * @param string $query  SQL-Anfrage
 * @param bool   $silent Fehler ignorieren?
 **/
function db_query($query, $silent=false)
{
  global $_query_cnt, $db, $_real_query_cnt, $_query_time;
  
  $_query_cnt ++;
  $_real_query_cnt ++;
  
  #echo "<br /><tt>-------------------------------<br />$query<br />------------------------------</tt><br />";
  /*if(substr($query, 0, 6) == 'SELECT')
  {
    $x = $db->query("EXPLAIN $query");
    
    echo "<br /><tt>-------------------------------<br />$query<br /><br />";
    while($xx=$x->fetch_assoc())
    {  echo print_r($xx,1).'<br />'; }
    echo "<br />------------------------------</tt><br />";
  }*/
  
  $l_start_time = microtime(true);
  if($silent == false)
  {
    $retval = $db->query($query);
    $_query_time += (microtime(true) - $l_start_time);
    $err = $db->error;
    if($err != '')
    {
      inform_admin(__METHOD__."\n$query\n$err (".$db->errno.")");
      #fatal_exit(); # << ^^ common_functions.php
      return false;
    }
    
    /*if(DEBUG_MODE == 1)
    {
      // folgende 9 Zeilen von php.net
      if ($db->warning_count)
      {
        if ($result = $db->query('SHOW WARNINGS'))
        {
            $row = $result->fetch_row();
            printf("%s (%d): %s (%s)<br />\n", $row[0], $row[1], $row[2], $query);
            inform_admin(__METHOD__."\n$query\n".$row[0] . '(' . $row[1] . '):' . $row[2]);
            $result->free();
        }
      }
    }*/
    
    return $retval;
  }
  else
  {
    $tmp = @$db->query($query);
    $_query_time += (microtime(true) - $l_start_time);
    return $tmp;
  }
}



/**
 * Gibt das erste Feld der ersten Ergebnis-Zeile der Query zurück
 * @param string $query SQL-Query
 * @return mixed das erste Feld der ersten Ergebnis-Zeile
 **/
function db_get_first_row($query)
{ 
  $retval = false;
  $r_tmp = db_query($query);
  if($r_tmp)
  {
    if($r_tmp->num_rows > 0)
    {
      $retval = $r_tmp->fetch_row();
      $retval = $retval[0];
    }
    $r_tmp->free();
  }
  
  return $retval;
}


/**
 * Gibt den ersten Datensatz einer MySQL-Query als stdClass-Objekt zurück
 * @param string $query SQL-Query
 * @return stdClass erster Datensatz
 **/
function db_query_fetch($query)
{ 
  $retval = false;
  $r_tmp = db_query($query);
  if($r_tmp)
  {
    if($r_tmp->num_rows > 0)
    {
      $retval = $r_tmp->fetch_object();
    }
    $r_tmp->free();
  }
  
  return $retval;
}


/**
 * Generiert einen zufällig zusammengesetzen String
 * @return string Zufälliiger String
 * @param $chars Länge des Strings
 **/
function random_string($chars = 6)
{
  // kryptographisch sicher (wird u.a. für Session-IDs verwendet)
  return substr(bin2hex(random_bytes((int)ceil($chars / 2))), 0, $chars);
}


/**
 * Liefert IP-Adresse des zum Server verbundenenen Users
 * @return string IP-Adresse (evtl. inkl. Proxyinfos)
 **/
function client_ip()
{
  // X-Forwarded-For kann jeder Client fälschen: nur hinter einem eigenen Reverse-Proxy
  // (HTN_TRUST_PROXY=1) auswerten und nur eine gültige IP-Adresse übernehmen.
  $r = (string)($_SERVER['REMOTE_ADDR'] ?? '');
  if(getenv('HTN_TRUST_PROXY') === '1' && ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '') != '')
  {
    $fwd = trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    if(filter_var($fwd, FILTER_VALIDATE_IP)) $r = $r . ' / ' . $fwd;
  }
  return $r;
}


/**
 * Liefert Hostname des zum Server verbundenenen Users
 * @author Sven
 * @return string Hostname
 **/
function client_hostname()
{
  $ip = $_SERVER['REMOTE_ADDR'];
  
  $host = 'unknown.host';
  if (isset($_SERVER['REMOTE_HOST']))
  {
    if ($_SERVER['REMOTE_HOST'] != $ip)
    {
      $host = $_SERVER['REMOTE_HOST'];
    }
    else
    {
      $host = gethostbyaddr($ip);
    }
  }
  else
  {
    $host = gethostbyaddr($ip);
  }
  return $host;
}

/**
 * HTN-Debug-Mode-Error-Handler-Callback-Funktion
 **/
function htn_error_handler($type, $text, $file = '', $line = 0)
{
  global $ignore_errors;
  
  // mit @ unterdrückte Fehler oder bewusst ignorierte Fehler (z.B. bei mail())
  if($ignore_errors || !(error_reporting() & $type)) return true;
  
  // Alles andere übernimmt PHPs eigene Fehlerbehandlung (error_log, display_errors).
  return false;
}

/**
 * Schickt eine Fehler-Email an den Spiel-Admin
 * @param string $errmsg Fehler-Beschreibung
 **/
function inform_admin($errmsg = '', $no_output = false)
{
  global $ignore_errors;
  
  if($ignore_errors !== true)
  {
    // Fehler ins PHP-Fehlerlog schreiben; SQL und Fehlertext nur im Debug-Modus anzeigen
    error_log('htnBB: ' . str_replace("\n", ' | ', trim($errmsg)));
    if(DEBUG_MODE == 1 && $no_output == false)
    {
      echo '<pre>' . htmlspecialchars($errmsg) . '</pre>';
    }
  }
}

/**
 * Bricht das Script unter Ausgabe einer Fehlermeldung ab
 **/
function fatal_exit()
{
  die('<strong>Kritischer Fehler aufgetreten!</strong><br /><em>Der Spiel-Administrator wurde informiert!</em>');
}


/**
 * Prüft, ob check in list vorhanden ist
 * @return mixed
 * @param string $check Übergebener Parameter, der geprüft werden soll
 * @param array  $list  gültige Werte
 **/
function valid_param_value($check, $list)
{
  $x = array_search($check, $list);
  if($x != false)
    return $list[$x];
  else
  {
    reset($list);
    return current($list);
  }
}

/**
 * Prüft, ob $haystack einen Schlüssel namens $needle enthält. Falls ja, wird dessen Wert zurückgegeben, sonst $default.
 * @return mixed
 * @param array|object  $haystack haystack
 * @param string $needle needle
 * @param mixed  $default default value
 **/
function getifset($haystack, $needle, $default = '')
{
  if(is_object($haystack))
  {
    return isset($haystack->$needle) ? $haystack->$needle : $default;
  }
  if( is_array($haystack) == false || isset($haystack[$needle]) == false)
  {
    return $default;
  }
  else
  {
    return $haystack[$needle];
  }
}

/**
 * Prüft, ob $haystack einen Schlüssel namens $needle enthält und $haystack[$needle] nicht leer ist
 * Falls ja, wird dessen Wert zurückgegeben, sonst $default.
 * @return mixed
 * @param array  $haystack haystack
 * @param string $needle needle
 * @param mixed  $default default value
 **/
function getifvalue($haystack, $needle, $default = '')
{
  if(!is_array($haystack) || empty($haystack[$needle]))
  {
    return $default;
  }
  return $haystack[$needle];
}

/**
 * Erstellt eine gültige htnBB-URL
 * @return string
 * @param string  $htnfile virtuelle Datei
 * @param string $page page-Parameter
 * @param string $params weitere Parameter
 * @param bool  $html Link als HTML zurückgeben?
 **/
function bb_url($module_id, $page, $params = '', $html = true)
{
  global $sid, $session_mode, $user_logged_in, $server;
  
  if(is_array($page)) $page = trim(join('/', $page), '/');
  if(is_array($params)) $params = html_entity_decode(http_build_query($params));
  
  $url = FORUM_BASEDIR . '/bb.php/' . $module_id . '/' .
    $page . '.' . VIRTUAL_FILE_EXTENSION . ($session_mode == 'url' && $sid != '' ? '?sid=' . $sid : '') .
    ($params == '' ? '' : ($params[0] == '#' ? '' : ($session_mode == 'url' && $sid != '' ? '&' : '?')) . $params);
  
  if($html) $url = htmlspecialchars($url);
  
  return $url;
}

/**
 * Basis-URL des Servers (Schema + Host), für Links in Mails
 **/
function bb_base_url()
{
  // Feste Basis-URL bevorzugen, sonst koennte ein gefaelschter Host-Header
  // die Links in Mails auf eine fremde Seite zeigen lassen.
  $fixed = trim((string)getenv('HTN_BASE_URL'));
  if (preg_match('#^https?://[A-Za-z0-9.\-:\[\]]+$#', rtrim($fixed, '/'))) return rtrim($fixed, '/');
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
  $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
  return ($https ? 'https' : 'http') . '://' . $host;
}

function wiki_url($entry)
{
  $url = 'http://htn25.unkreativ.org/_htn.php/wiki/show/' . urlencode(str_replace(' ', '_', $entry));
  return $url;
}

/**
 * Interner HTTP 302-Redirect
 * @see bb_url()
 **/
function bb_redir($htnfile, $x, $params = '')
{
  header('Location: ' . bb_url($htnfile, $x, $params, false));
  exit;
}


/**
 * Formatiert eine Zahl
 * @return string
 * @param float  $num Zahl
 * @param int  $precision Nachkommastellen
 **/
function numfmt($num, $precision = 0)
{
  return number_format(round($num, $precision), $precision, ',', '.');
}

/**
 * Prüft anhand eines Musters, ob keine illegalen Zeichen im String vorhanden sind
 * @return bool
 * @param string  $str Zu prüfender String
 * @param string  $pattern_mode username|email Welches Pattern soll verwendet werden?
 **/
function check_string($str, $pattern_mode)
{
  $patterns['username'] = '/^[\w\-_äöüß\|\+\@\*\!\.\°\=\[\]]+$/i';
  $patterns['email'] = '/^[0-9a-z]+([-_.+]?[0-9a-z])*@[0-9a-z]+((\.|-|--)[0-9a-z]+)*\.[a-z]{2,}$/i';
  $patterns['url'] = '/(http|ftp|https):\/\/[\w]+(.[\w]+)([\w\-\.,@?^;=%&:\/~\+#]*[\w\-\@?^=%&\/~\+#])?/i';
  $patterns['numbers'] = '/^[0-9]+$/i';
  $patterns['alphanumeric'] = '/^[a-z0-9]+$/i';
  
  if(!isset($patterns[$pattern_mode]))
  {
    trigger_error('Wrong pattern in '.__METHOD__, E_USER_WARNING);
    return false;
  }
  return (bool)preg_match($patterns[$pattern_mode], (string)$str);
}

/**
 * Formatiert eine komplette Fehlermeldung und bricht dann das Script ab.
 **/
function message_die($error_message, $type = 'important', $caption = 'Fehler!')
{
  #require_once 'includes/layout.php';
  
  createlayout_top();
  include 'templates/func-message_die.php';
  createlayout_bottom();
  exit;
}

/**
 * Wird aufgerufen, wenn ein Fehler (ungültige Eingabe etc.) auftritt und 
 * der User darüber informiert werden soll
 * @param string $msg Fehlermeldung
 **/
function handle_error($msg)
{
  global $error_occured, $error_msg;
  $error_occured = true;
  $error_msg .= $msg . '<br />';
}


/**
 * Fügt ein Array unter Verwendung eines Trennzeichens in einen String zusammen
 * @author Ingmar
 * @return string
 * @param array  $a Quell-Array
 * @param string $trenn Trenn-Zeichen
 * @param bool  $unique Sollen doppelte Einträge entfernt werden?
 * @param bool  $rtrim Kein Trennzeichen am Ende des Strings?
 **/
function joinex($a, $trenn, $unique = true, $rtrim = false)
{
  $str = '';
  if($unique === true) $a = array_unique($a);
  foreach($a as $item)
  {
    if(trim($item) != '') $str .= trim($item) . $trenn;
  }
  if(!$rtrim)
    return ltrim($str, $trenn . ' ');
  else
    return trim($str, $trenn . ' ');
}

/**
 * Bereitet den übergebenen String für eine MySQL-Anfrage vor.
 * @param string $str
 * @param bool $nowildcards % und _ (Wildcards) entschärfen
 **/
function prepare_string_for_query($str, $nowildcards = false)
{
  global $db;
  
  $str = str_replace("\r\n", "\n", (string)$str);
  $str = $db->real_escape_string($str);
  if( $nowildcards )
  {
    $str = str_replace('_', '\_', $str);
    $str = str_replace('%', '\%', $str);
  }
  return $str;
}


/**
 * Wählt aus dem zweiten Parameter (sofern dieser ein Array ist) bzw. aus allen weiteren Parametern
 * den zum ersten Parameter passenden aus und gibt diesen zurück
 * @return mixed
 * @param string $key
 **/
function choose($key)
{
  if(func_num_args() <= 1)
  {
    trigger_error('choose expects at least 2 parameters!', E_USER_ERROR);
  }
  if( is_array( func_get_arg(1) ) ) // zweiter Parameter ein Array?
  {
    $dat = func_get_arg(1);
  }
  else
  {
    $dat = func_get_args();
  }
  return getifset($dat, $key, false);
}

/**
 * Macht z.B. aus "20k" 20.000
 * @param string $input
 * @return float
 * @author Unbekannter aus dem HTN-Forum ;D
 **/
function human2int($input)
{
  $scale = 1;
  $notations = array(
  'k' => 1000,
  'm' => 1000 * 1000,
  'g' => 1000 * 1000 * 1000,
  't' => 1000 * 1000 * 1000 * 1000,
  // keys in lowercase!
  );
  $input = strtolower(trim($input));
  $input = str_replace(',', '.', $input);
  $output = preg_replace('/[^0-9\.' . join('', array_keys($notations)) . ']+/', '', $input);
  foreach ($notations as $key => $factor)
  {
    while(substr($output, -1, 1) == $key)
    {
      $scale *= $factor;
      $output = substr($output, 0, -1);
    }
  }
  $output = preg_replace('/[^0-9\.]+/', '', $output);
  $output = round(floatval($output) * $scale);
  
  return $output;
} // ende human2int()


/**
 * Prüft ob $bit in $pattern enthalten ist
 * return (bool)(($pattern & $bit) == $bit);
 * @return bool
 * @param int $bit
 * @param int $pattern
 **/
function in_bit($bit, $pattern)
{
  return (bool)(($pattern & $bit) === $bit);
}


/**
 * arbeitet wie die interne PHP-Funktion array_unique, nur case-INsensitive
 * @return array
 * @param array $arr Array
 **/
function array_unique_ci($arr)
{
/*
ergebnis nach einigen tests: langsamer als die untere lösung
  $arr = array_flip($arr); // Schlüssel und Werte vertauschen
  $arr = array_change_key_case($arr, CASE_LOWER); // Alles in kleinbuchstaben
  $arr = array_flip($arr); // Schlüssel und Werte nochmal vertauschen -> wieder wie ganz am Anfang
  $arr = array_unique($arr);
  return $arr;
*/
  foreach($arr as $k => $v)
  {
    $arr[$k] = strtolower($v);
  }
  $arr = array_unique($arr);
  return $arr;
}


/**
 * berechnet aus der globalen Variable $starttime die bisherige Ausführungszeit des Scripts
 **/
function get_execution_time()
{
  global $starttime;
  $runtime = microtime(true) - $starttime;
  return $runtime * 1000;
}


/**
 * Prüft, ob ein "Derefferieren" der URL nötig ist und gibt einen entsprechenden Wert zurück
 * @autor eckhart
 **/
function dereferer($url, $htmlencode = true)
{
  // Früher über derefer.php (die im Archiv fehlt), damit die Session-ID nicht im Referer
  // landet. Heute erledigt das rel="noreferrer" an den Links (siehe bbcode_parser).
  return ($htmlencode ? htmlspecialchars($url) : $url);
}


/**
 * Passwort-Hash erzeugen (bcrypt/argon über password_hash)
 **/
function bb_password_hash($password)
{
  return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Prüft ein Passwort gegen den gespeicherten Hash. Alte SHA1-Hashes (40 Hex-Zeichen)
 * werden akzeptiert und bei erfolgreichem Login durch password_hash() ersetzt.
 * @return bool
 **/
function bb_password_check($password, $stored, $user_id = 0)
{
  $stored = (string)$stored;
  if($stored === '') return false;
  
  if($stored[0] === '$')
  {
    if(!password_verify($password, $stored)) return false;
    if($user_id > 0 && password_needs_rehash($stored, PASSWORD_DEFAULT))
    {
      db_query('UPDATE users SET password = \'' . prepare_string_for_query(bb_password_hash($password)) . '\' WHERE id = ' . (int)$user_id . ' LIMIT 1');
    }
    return true;
  }
  
  if(strlen($stored) == 40 && hash_equals($stored, sha1($password)))
  {
    if($user_id > 0)
    {
      db_query('UPDATE users SET password = \'' . prepare_string_for_query(bb_password_hash($password)) . '\' WHERE id = ' . (int)$user_id . ' LIMIT 1');
    }
    return true;
  }
  return false;
}

/**
 * Token für den "Eingeloggt bleiben"-Cookie. Hängt vom Passwort-Hash ab, wird also
 * bei einer Passwortänderung ungültig.
 **/
function bb_autologin_token($nick, $password_hash)
{
  return hash_hmac('sha256', $nick, $password_hash . '<-|%|->' . DB_NAME);
}

/**
 * CSRF-Token für zustandsändernde Aktionen (an die Session gebunden).
 **/
function bb_csrf_token()
{
  global $usr;
  $sess = ($usr instanceof user ? (string)$usr->sess_id . '|' . (int)$usr->id : '');
  return substr(hash_hmac('sha256', 'csrf|' . $sess, DB_PASSWORD . '<-|csrf|->' . DB_NAME), 0, 32);
}

/**
 * Bricht ab, wenn das CSRF-Token (GET oder POST, Parameter "ct") fehlt oder falsch ist.
 **/
function bb_csrf_check()
{
  $given = (string)($_POST['ct'] ?? ($_GET['ct'] ?? ''));
  if($given === '' || !hash_equals(bb_csrf_token(), $given))
  {
    message_die('Ungültiges Sicherheits-Token. Bitte lade die Seite neu und versuche es erneut.');
  }
}

/**
 * Setzt (oder löscht, bei $value === false) einen Cookie des Boards.
 * Host-only (kein Domain-Attribut, funktioniert also auch mit Port im Host), HttpOnly, SameSite=Lax.
 **/
function bb_setcookie($name, $value, $expires = 0)
{
  if(headers_sent()) return false;
  if($value === false)
  {
    $value = '';
    $expires = 1;
  }
  return setcookie($name, (string)$value, array(
    'expires' => $expires,
    'path' => FORUM_BASEDIR . '/',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'httponly' => true,
    'samesite' => 'Lax',
  ));
}

/**
 * Verschickt eine Mail. Zeilenumbrüche im Betreff werden entfernt (Header-Injection).
 * Mit MAIL_DISABLED wird gar nichts verschickt.
 * @return bool
 **/
function bb_mail($to, $subject, $body)
{
  global $ignore_errors;
  
  if(MAIL_DISABLED) return false;
  $subject = str_replace(array("\r", "\n"), ' ', $subject);
  if(!check_string($to, 'email')) return false;
  
  $ignore_errors = true;
  $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, FROM_MAIL_HEADER);
  $ignore_errors = false;
  return $ok;
}

/**
 * Ersatz für das in PHP 8.1 als veraltet markierte strftime(), mit deutschen Tages-
 * und Monatsnamen. Unterstützt: %a %A %b %B %d %e %m %y %Y %H %M %S %x %X %%
 **/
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


function ts_expired($timestamp)
{
  return (($timestamp < time() && $timestamp != NULL && $timestamp > 0) ? true : false);
}

?>
