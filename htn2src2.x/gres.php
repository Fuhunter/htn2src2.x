<?php

if ( !defined('IN_HTN') )
{
  die('Hacking attempt');
}

$_query_cnt = 0;

define('LF', "\n");

if ( file_exists('data/work.txt')== true || file_exists('data/mysql-backup.txt')==true)
{
  $STYLESHEET = 'crystal';
  include_once('layout.php');
  createlayout_top('HackTheNet - Serverarbeiten', true);
  echo '
  <div class="content" id="work">
  <h2>Serverarbeiten</h2>
  <div class="info">
  <h3>Information</h3>
  <p>Im Moment wird am Server gearbeitet.<br />
  Bitte probiere es doch später noch einmal.<br />
  Du kannst auch so lange dem <a href="http://web43.mwi5.de/Beta-Tests/forumshow-6.html">Forum</a> einen Besuch abstatten.</p>
  </div>
  </div>
  ';
  createlayout_bottom();
  exit();
}

include_once 'config.php';
$STYLESHEET = $standard_stylesheet;

include_once 'dbres.php';
if ( $db_use_this_values )
{
  $dbcon = db_connect($db_host, $db_username, $db_password);
}
else
{
  $dbcon = db_connect('localhost', '', '');
}

if(!$dbcon) die('Datenbankzugriff gescheitert! Bitte nochmal probieren.');
db_select_db(dbname(1)); # Standard-Datenbank, z.B. für die öffentlichen Seiten

$notif = '';

# Laufzeit-Verzeichnisse anlegen, falls sie fehlen (leere Ordner sind nicht im Git)
foreach(array('data/regtmp', 'data/_server1/tmp', 'data/_server1/usrimgs') as $htn_dir)
{
  if(!is_dir($htn_dir)) @mkdir($htn_dir, 0777, true);
}

if ( file_exists('data/mysql-backup-prepare.txt')== true ) 
{
  $notif='<div class="work">
  <h3>Server-Arbeiten</h3>
  <p>Das Spiel wird für ca. eine Minute nicht zugänglich sein.</p></div>';
}
if ( file_exists('data/longwork-prepare.txt')== true ) 
{
  $notif='<div class="work">
  <h3>Server-Arbeiten</h3>
  <p>Das Spiel wird in ca. 2 Minuten für längere Zeit nicht zugänglich sein.</p></div>';
}
if(isset($_GET['ok'])) 
{
  $ok=htn_notice_text($_GET['ok'] ?? '');
  $notif.='<div class="ok">
  <h3>Aktion ausgef&uuml;hrt</h3>
  <p>'.$ok.'</p></div>
  ';
}
if(isset($_GET['error'])) 
{
  $errmsg=htn_notice_text($_GET['error'] ?? '');
  $notif.='<div class="error">
  <h3>Fehler</h3>
  <p>'.$errmsg.'</p></div>
  ';
}

$host=($_SERVER['HTTP_HOST'] ?? '');
$localhost=false;
#$localhost= (($host == 'localhost' || $host == 'htn.lh') ? true : false);
#if($host == 'htnsrv.org') $localhost = false;


function dbname($srvid = -1)
{
  global $database_prefix, $database_suffix, $enable_multi_server_support, $database_name;
  if( $enable_multi_server_support )
  {
    return $database_prefix . $srvid . $database_suffix;
  }
  else
  {
    return $database_name;
  }
}

function db_select($name)
{
  $r = db_select_db($name);
  if($r == false)
  {
    error_log('HTN: cannot select database '.$name.': '.db_error());
    die('Fehler beim Auswaehlen der Datenbank!');
  }
  return $r;
}

function db_query($q)
{
  global $_query_cnt;
  
  $r = db_raw_query($q);
  $_query_cnt++;
  if($r === false)
  {
    error_log('HTN SQL error: '.db_error().' in query: '.$q);
    if(defined('HTN_DEBUG') && HTN_DEBUG) die('<tt>'.htmlspecialchars($q).'</tt><br />caused an error:<br />'.htmlspecialchars(db_error()));
    die('Datenbankfehler! Bitte nochmal probieren.');
  }
  return $r;
}

$cpu_levels=array(0=>120, 1=>266, 2=>300, 3=>450, 4=>600, 5=>800,
6=>1000, 7=>1200, 8=>1500, 9=>1800, 10=>2000, 11=>2200, 12=>2400,
13=>2600, 14=>2800, 15=>3000, 16=>3200, 17=>3400, 18=>3600,
19=>3800, 20=>4000, 21=>4400);

$ram_levels=array(0=>16, 1=>32, 2=>64, 3=>128, 4=>256, 5=>512,
6=>1024, 7=>2048, 8=>3072, 9=>4096);

define('DPH_ADS',22);
define('DPH_DIALER',24);
define('DPH_AUCTIONS',26);
define('DPH_BANKHACK',32);

function gFormatText(&$s) 
{
  global $sid;
  # GEILE FUNKTION!!! VOLL DYNAMISCH COOL!!
  
  $dat[0]['pattern']='/\\[usr\\=(.*?)\\](.*?)\\[\\/usr\\]/is';
  $dat[0]['replace']='<a href="user.php?a=info&amp;sid='.$sid.'&amp;user=\\1">\\2</a>';
  $dat[1]['pattern']='/\\[cluster\\=(.*?)\\](.*?)\\[\\/cluster\\]/is';
  $dat[1]['replace']='<a href="cluster.php?a=info&amp;sid='.$sid.'&amp;cluster=\\1">\\2</a>';
  
  foreach($dat as $item):
  $s=preg_replace($item['pattern'],$item['replace'],$s);
  endforeach;
  
  $s=str_replace('%sid%',$sid,$s);
  
  return $s;
}

function write_session_data() 
{
  # Die Session liegt in der Datenbank: nur den aktuellen PC merken.
  global $usrid,$pcid;
  db_query('UPDATE users SET sid_pc=\''.(int)$pcid.'\' WHERE id=\''.(int)$usrid.'\' LIMIT 1;');
}

// Text für ?ok=/?error=-Meldungen: alles escapen, nur Zeilenumbrüche (<br>) bleiben erhalten.
function htn_notice_text($text) {
  $text=preg_replace('#<br\s*/?>#i', "\n", (string)$text);
  return nl2br(htmlspecialchars(strip_tags($text), ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'));
}

/**
* Sitzungs-Cookie: Die Session-ID steht in jeder URL (sie dient auch als
* CSRF-Schutz). Damit eine geleakte URL allein nicht reicht, bekommt der
* Browser beim Login zusätzlich ein zufälliges Cookie; in der Datenbank
* steht nur dessen SHA-256-Hash (users.sid_key).
**/
function htn_session_cookie_name($usrid)
{
  return 'htnk'.(int)$usrid;
}

function htn_session_cookie_options($expires)
{
  $path=str_replace('\\','/',dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
  if($path=='' || $path=='.') $path='/';
  $path=rtrim($path,'/').'/';
  $https=(!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS'])!='off')
    || (getenv('HTN_TRUST_PROXY')==='1' && strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))=='https');
  return array('expires'=>$expires, 'path'=>$path, 'secure'=>$https, 'httponly'=>true, 'samesite'=>'Lax');
}

# Setzt ein neues Cookie und liefert den zu speichernden Hash
function htn_session_cookie_issue($usrid)
{
  $key=bin2hex(random_bytes(16));
  setcookie(htn_session_cookie_name($usrid), $key, htn_session_cookie_options(0));
  $_COOKIE[htn_session_cookie_name($usrid)]=$key;
  return hash('sha256',$key);
}

function htn_session_cookie_valid($usrid, $stored)
{
  $stored=(string)$stored;
  $cookie=$_COOKIE[htn_session_cookie_name($usrid)] ?? '';
  if($stored=='' || !is_string($cookie) || $cookie=='') return false;
  return hash_equals($stored, hash('sha256',$cookie));
}

function htn_session_cookie_clear($usrid)
{
  setcookie(htn_session_cookie_name($usrid), '', htn_session_cookie_options(time()-3600));
}

/**
* Mailversand. Mit HTN_MAIL_LOG=<Datei> (nur für Tests/Entwicklung, im Betrieb
* leer lassen) werden Mails in diese Datei geschrieben statt verschickt.
**/
function htn_mail($to, $subject, $body, $headers='')
{
  $log=(string)getenv('HTN_MAIL_LOG');
  if($log!=='')
  {
    return @file_put_contents($log, 'To: '.$to."\n".'Subject: '.$subject."\n\n".$body."\n-----\n", FILE_APPEND|LOCK_EX)!==false;
  }
  return @mail($to, $subject, $body, $headers);
}

/**
* Basis-URL des Spiels für Links in Mails. Im Betrieb HTN_BASE_URL setzen,
* sonst wird sie aus der Anfrage abgeleitet (Host-Header).
**/
function htn_base_url()
{
  $u=(string)getenv('HTN_BASE_URL');
  if($u!=='') return rtrim($u,'/').'/';
  $o=htn_session_cookie_options(0);
  $host=preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
  if($host==='') $host='localhost';
  return ($o['secure'] ? 'https' : 'http').'://'.$host.$o['path'];
}

/**
* Passwort vergessen: einmaliger Link statt sofortigem Zurücksetzen.
* Gespeichert wird nur der SHA-256 des Tokens: "hash|gültig bis|ausgestellt".
**/
define('HTN_PWRESET_TTL', 3600);
define('HTN_PWRESET_INTERVAL', 300);

function htn_pwreset_file($server, $usrid)
{
  return 'data/regtmp/pwreset_'.(int)$server.'_'.(int)$usrid.'.txt';
}

# Legt ein neues Token an und gibt es zurück; false, wenn vor kurzem schon eins verschickt wurde.
function htn_pwreset_issue($server, $usrid)
{
  $f=htn_pwreset_file($server,$usrid);
  $old=@file_get_contents($f);
  if($old!==false)
  {
    $p=explode('|',trim($old));
    if(time()-(int)($p[2] ?? 0) < HTN_PWRESET_INTERVAL) return false;
  }
  $token=bin2hex(random_bytes(16));
  file_put_contents($f, hash('sha256',$token).'|'.(time()+HTN_PWRESET_TTL).'|'.time(), LOCK_EX);
  return $token;
}

# Prüft und verbraucht ein Token (nur einmal gültig).
function htn_pwreset_consume($server, $usrid, $token)
{
  if((int)$usrid<1 || !is_string($token) || !preg_match('/^[0-9a-f]{32}$/', $token)) return false;
  $f=htn_pwreset_file($server,$usrid);
  $x=@file_get_contents($f);
  if($x===false) return false;
  $p=explode('|',trim($x));
  if(count($p)<2 || (int)$p[1]<time()) { @unlink($f); return false; }
  if(!hash_equals($p[0], hash('sha256',$token))) return false;
  @unlink($f);
  return true;
}

function htn_password_hash($pwd)
{
  return password_hash((string)$pwd, PASSWORD_DEFAULT);
}

/**
* Prüft ein Passwort. Alte MD5-Hashes werden beim ersten erfolgreichen
* Login durch password_hash() ersetzt.
**/
function htn_password_check($pwd, $stored, $usrid=0)
{
  $pwd=(string)$pwd; $stored=(string)$stored;
  if ($pwd === '') return false; // leere Passwörter (z.B. Seed-Accounts im Dump) nie akzeptieren
  if($stored=='') return false;
  if(substr($stored,0,1)=='$')
  {
    if(!password_verify($pwd,$stored)) return false;
    if($usrid>0 && password_needs_rehash($stored, PASSWORD_DEFAULT))
    {
      db_query('UPDATE users SET password=\''.db_escape(htn_password_hash($pwd)).'\' WHERE id=\''.(int)$usrid.'\' LIMIT 1;');
    }
    return true;
  }
  if(strlen($stored)==32 && hash_equals(strtolower($stored), md5($pwd)))
  {
    if($usrid>0) db_query('UPDATE users SET password=\''.db_escape(htn_password_hash($pwd)).'\' WHERE id=\''.(int)$usrid.'\' LIMIT 1;');
    return true;
  }
  return false;
}

function is_noranKINGuser($ix)
{
  global $no_ranking_users, $server;
  $list=$no_ranking_users;
  if(is_array($list)) $list=$list['server'.(int)$server] ?? ''; # vor ingame.php noch nach Server gruppiert
  return (in_array((string)$ix, array_map('trim', explode(',', (string)$list)), true));
}

function rem_esc_chars($s) 
{
  return preg_replace('(\\\\|\\\')','',$s);
}

function file_get($filename) 
{
  //----------- File Get -----------------
  if(function_exists('file_get_contents')) return file_get_contents($filename);
  $fdata = '';
  $file = @fopen($filename, 'r');
  if ($file) 
  {
    if ($fsize = @filesize($filename)) 
    {
      $fdata = fread($file, $fsize);
    }
    else 
    {
      while (!feof($file)) $fdata .= fread($file, 1024);
    }
    fclose($file);
  }
  return $fdata;
}

function file_put($filename,$strContent) 
{
  //----------- File Put -----------------
  if(function_exists('file_put_contents')) return file_put_contents($filename,$strContent);
  
  $fpms=(int)@fileperms($filename); if($fpms<666 && $fpms!=0) @chmod($filename,0666);
  if(strlen($strContent)<1) 
  {
    @unlink($filename); return true; 
  }
  $file = @fopen($filename, 'w+');
  if($file) 
  {
    fwrite($file,$strContent);
    fclose($file);
    $r=true;
  }
  else $r=false;
  $fpms=(int)@fileperms($filename); if($fpms<666 && $fpms!=0) @chmod($filename,0666);
  return $r;
}


/**
* Generiert einen zufällig zusammengesetzen String
* @return string Zufälliiger String
* @param $chars Länge des Strings
**/
function random_string($chars = 6)
{
  
  // Kryptographisch sicher (Session-IDs, Registrierungs- und Formular-Codes)
  return substr(bin2hex(random_bytes((int)ceil($chars/2))), 0, $chars);
}

function randomchar() 
{
  $s=random_string(16);
  return substr($s,random_int(0,strlen($s)-1),1);
}

function no_($code=-1) 
{
  //------------------------- NO!!! -------------------------------
  simple_message('Ung&uuml;ltige Anforderung!<br /><span style="font-size:10pt;">(Code: '.$code.')</font>');
}

function NiceTime($ts=0) 
{
  //------------------------- NiceTime -------------------------------
  if($ts==0) $ts=time();
  $r=nicetime_getstr($ts,'%A, %d. %B, um ');
  return htn_strftime($r.'%H:%M Uhr',$ts);
}

function NiceTime_GetStr($ts,$default) 
{
  $heute=htn_strftime('%x');
  $gestern=htn_strftime('%x',time()-86400); $vorgestern=htn_strftime('%x',time()-2*86400);
  $morgen=htn_strftime('%x',time()+86400); $uebermorgen=htn_strftime('%x',time()+2*86400);
  switch(htn_strftime('%x', $ts)) 
  {
    case $heute: $r=''; break;
    case $gestern: $r='gestern '; break;
    case $vorgestern: $r='vorgestern '; break;
    case $morgen: $r='morgen '; break;
    case $uebermorgen: $r='&uuml;bermorgen '; break;
    default: $r=$default;
  }
  return $r;
}

function NiceTime2($ts=0,$seconds=false,$zw=' ',$end='') 
{
  //------------------------- NiceTime2 -------------------------------
  if($ts==0) $ts=time();
  $r=NiceTime_GetStr($ts,'%d.%m.');
  if($seconds==false) $x=$r.$zw.'%H:%M'.$end; else $x=$r.$zw.'%H:%M:%S'.$end;
  return htn_strftime($x,$ts);
}

function NiceTime3($ts=0,$zw=' um ') 
{
  //------------------------- NiceTime3 -------------------------------
  if($ts==0) $ts=time();
  $r=NiceTime_GetStr($ts,'%a, %d. %b.');
  return htn_strftime($r.$zw.'%X Uhr',$ts);
}

function NiceTime4($ts=0,$zw=' um ') 
{
  if($ts==0) $ts=time();
  return htn_strftime('%d.%m.'.$zw.'%H:%M',$ts);
}

function calc_time($start,$end=0,$precision=4) 
{
  //------------------------- Calc Time -------------------------------
  if($end==0) $end=microtime(true);
  $runtime=(float)$end-(float)$start;
  if($precision>0) return round($runtime,$precision);
  else return $runtime;
}

function getfilecount($verz) 
{
  //------------------------- Get File Count -------------------------------
  $cnt=0;
  $h=@opendir($verz);
  if(!$h) return 0;
  while(($fn=readdir($h)) !== false) 
  {
    if(is_file($verz.'/'.$fn) && substr($fn,0,1)!='.') $cnt++;
  }
  closedir($h);
  return $cnt;
}

function joinex($a,$trenn,$unique=true,$rtrim=false) 
{
  //------------------------- JOIN EX -------------------------------
  $str='';
  if($unique===true) $a=array_unique($a);
  foreach($a as $item) 
  {
    if(trim($item)!='') $str.=trim($item).$trenn;
  }
  if(!$rtrim) return ltrim($str,$trenn); else return trim($str,$trenn);
}

function GetCluster($val,$by='id') 
{
  $r=db_query('SELECT * FROM clusters WHERE `'.db_escape($by).'` = \''.db_escape($val).'\' LIMIT 1');
  return ((int)@db_num_rows($r)>0 ? db_fetch_assoc($r) : false);
}

function GetUser($val,$by='id') 
{
  $r=db_query('SELECT * FROM users WHERE `'.db_escape($by).'` = \''.db_escape($val).'\' LIMIT 1');
  return ((int)@db_num_rows($r)>0 ? db_fetch_assoc($r) : false);
}

function GetPC($id,$by='id')
{
  $r=db_query('SELECT * FROM pcs WHERE `'.db_escape($by).'` = \''.db_escape($id).'\' LIMIT 1');
  return ((int)@db_num_rows($r)>0 ? db_fetch_assoc($r) : false);
}

function GetCountry($type,$val) 
{
  //---------- Get Country -----------------
  include('data/static/country_data.inc.php');
  reset($countrys);
  if($type != 'id')
  {
    foreach($countrys as $bez=>$item):
    if($item[$type]==$val) 
    {
      return $item; break; 
    }
    endforeach;
  }
  else
  {
    if(isset($countrys[$val])) return $countrys[$val];
  }
  return false;
}

function SubnetFromIP($ip) 
{
  # SUBNET FROM IP - DEPRECATED!!
  return (int)substr($ip,0,strpos($ip,'.'));
}

function simple_message($msg,$type='warning') 
{
  include_once('layout.php');
  switch($type) 
  {
    case 'success': 
    {
      $id='ok'; $c='Erfolg'; 
    }
    break;
    case 'error': 
    {
      $id='error'; $c='Fehler'; 
    }
    break;
    case 'tip': 
    {
      $id='tip'; $c='Tipp'; 
    }
    break;
    case 'info': 
    {
      $id='info'; $c='Information'; 
    }
    break;
    default: 
    {
      $id='important'; $c='Hinweis'; 
    }
  }
  createlayout_top('HackTheNet - Hinweis');
  echo '<div class="content">';
  echo '<h2>HackTheNet</h2>';
  echo '<br /><br />';
  echo '<div class="'.$id.'"><h3>'.$c.'</h3><p>'.$msg.'</p></div>';
  createlayout_bottom();
}

#function xpoint($v) 
#{
#  return 3*pow((float)1.43047659,(float)$v);  
#}
function xpoint($v) 
{
  return 3*pow((float)1.408659,(float)$v);  
}

function getPCPoints($pc,$mode='byid') 
{
  //---------- Get PC Points -----------------
  global $STYLESHEET,  $DATADIR;
  global $cpu_levels, $ram_levels;
  if($mode=='byid')
  $pcdat=@db_fetch_assoc(db_query('SELECT * FROM pcs WHERE id=\''.db_escape($pc).'\''));
  else
  $pcdat=$pc;
  $pcpoints=0;
  $pcpoints+=$pcdat['cpu']*10;
  $pcpoints+=$pcdat['ram']*10;
  $pcpoints+=xpoint($pcdat['mm']);
  $pcpoints+=xpoint($pcdat['bb']);
  $pcpoints+=xpoint($pcdat['lan']);
  $pcpoints+=xpoint($pcdat['fw']);
  $pcpoints+=xpoint($pcdat['mk']);
  $pcpoints+=xpoint($pcdat['av']);
  $pcpoints+=xpoint($pcdat['sdk']);
  $pcpoints+=xpoint($pcdat['ips']);
  $pcpoints+=xpoint($pcdat['ids']);
  $pcpoints=round($pcpoints,0);
  $pcpoints-=31;
  return $pcpoints;
}


function GetIP() 
{
  //------------------------- Get IP -------------------------------
  // X-Forwarded-For/Client-IP sind vom Client frei wählbar: nur hinter einem eigenen
  // Reverse-Proxy auswerten (HTN_TRUST_PROXY=1).
  if(getenv('HTN_TRUST_PROXY')!=='1') return array('ip'=>(string)($_SERVER['REMOTE_ADDR'] ?? ''), 'proxy'=>'');
  $proxy='';
  if(($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')) 
  {
    if(($_SERVER['HTTP_CLIENT_IP'] ?? '')) 
    {
      $proxy=($_SERVER['HTTP_CLIENT_IP'] ?? ''); 
    }
    else 
    {
      $proxy=($_SERVER['REMOTE_ADDR'] ?? ''); 
    }
    $ip = ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
  }
  else 
  {
    if(($_SERVER['HTTP_CLIENT_IP'] ?? '')) 
    {
      $ip=($_SERVER['HTTP_CLIENT_IP'] ?? ''); 
    }
    else 
    {
      $ip=($_SERVER['REMOTE_ADDR'] ?? ''); 
    }
  }
  if($ip != ($_SERVER['REMOTE_ADDR'] ?? '')) $ip = ($_SERVER['REMOTE_ADDR'] ?? '') . ' (' . $ip . ')';
  $r['ip']=preg_replace('/[^0-9a-fA-F.:, ()]/','',(string)$ip); $r['proxy']=preg_replace('/[^0-9a-fA-F.:, ()]/','',(string)$proxy);
  return $r;
}

function addpc($country,$usrid,$byid=true) 
{
  //--------- ADD PC ------------
  global $STYLESHEET,  $DATADIR, $server;
  
  if($byid==true) 
  {
    $c=GetCountry('id',$country);
    $subnet=$c['subnet'];
  }
  else 
  {
    $c=getcountry('subnet',$country);
    $subnet=$country;
  }
  
  $r=db_query('SELECT id FROM pcs WHERE ip LIKE \''.db_escape($subnet).'.%\'');
  $cnt=db_num_rows($r);
  $xip=$cnt+1;
  
  if($xip<=254) 
  {
    $ip=$subnet.'.'.$xip;
    
    $ts=time();
    
    db_query('INSERT INTO pcs(id, name,     ip,    owner,  cpu, ram, lan, mm, bb, ads, dialer, auctions, bankhack, fw, mk, av, ids, ips, rh, sdk, trojan, credits, lmupd, country, points, la, di, dt, lrh) VALUES('
    .'0, \'NoName\', \''.db_escape($ip).'\', \''.$usrid.'\', 0, 0,   1,   1,  1,  1,   0,      0,        0,        0,  0,  0,  0,   0,   0,  0,   0,      \''.startgeld.'\',    \''.$ts.'\', \''.db_escape($c['id']).'\',0,      \'\',  \'\', \'\', \'\')');
    
    return db_insert_id();
    
  }
  else 
  {
    return false;
  }
}

function getnextramlevel($stage) 
{
  //----------------- Next RAM Level -----------------------
  global $ram_levels;
  if($stage>=$ram_levels[0]) $stage=array_search($stage,$ram_levels);
  return $stage+1;
}

function getnextcpulevel($stage) 
{
  //----------------- Next CPU Level -----------------------
  global $cpu_levels;
  if($stage>=$cpu_levels[0]) $stage=array_search($stage,$cpu_levels);
  return $stage+1;
}

function getlastcpulevel($stage) 
{
  //----------------- Last CPU Level -----------------------
  global $cpu_levels;
  if($stage>=$cpu_levels[0]) $stage=array_search($stage,$cpu_levels);
  if($stage>0) 
  {
    return $stage-1;
  }
  else return 0;
}

function cleardir($verz) 
{
  // ----------------- CLEAR DIR ----------------
  $h=@opendir($verz);
  if(!$h) return;
  while(($fn=@readdir($h)) !== false) 
  {
    if(@is_file($verz.'/'.$fn) && substr($fn,0,1)!='.') 
    {
      @unlink($verz.'/'.$fn);
    }
  }
  @closedir($h);
}

$reload_lock_time=120; // in Minuten
$lock_ip=1; // 1=an 0=aus

$ipfn='data/reloadsperre_IPs.dat';


function delete_account($usrid) 
{
  // ------------------ DELETE ACCOUNT ---------------
  $usr=@getuser($usrid);
  if($usr!==false) 
  {
    $c=$usr['cluster'];
    if($c!='') 
    {
      $c=@db_num_rows(@db_query('SELECT * FROM users WHERE cluster='.(int)($c)));
      if($c < 2) 
      {
        deletecluster($c,true);
      }
      else 
      {
        $r=db_query('SELECT id FROM users WHERE cluster='.$usr['cluster'].' AND clusterstat=1000;');
        $admins=@db_num_rows($r);
        if($usr['clusterstat']==1000 && $admins<2) 
        {
          $r=db_query('SELECT * FROM users WHERE cluster='.(int)($usr['cluster']).';');
          db_query('UPDATE users SET clusterstat=1000 WHERE id='.db_result($r,0,'id').';');
        }
      }
    }
    db_query('DELETE FROM mails WHERE user=\''.$usrid.'\';');
    db_query('DELETE FROM sysmsgs WHERE user=\''.$usrid.'\';');
    db_query('DELETE FROM users WHERE id=\''.$usrid.'\';');
    db_query('DELETE FROM abooks WHERE user=\''.$usrid.'\';');
    return $usr;
  }
  else return false;
}

function deletecluster($cid,$silent=false) 
{
  // ------- DELETE CLUSTER ---------
  global $sid;
  
  db_query('DELETE FROM clusters WHERE id=\''.db_escape($cid).'\' LIMIT 1');
  db_query('DELETE FROM cboards WHERE cluster=\''.db_escape($cid).'\'');
  db_query('DELETE FROM cl_reqs WHERE cluster=\''.db_escape($cid).'\'');
  db_query('UPDATE users SET clusterstat=0, cm=\'\', cluster=0 WHERE cluster=\''.db_escape($cid).'\'');
  
  if($silent===false) simple_message('Der Cluster '.$cid.' wurde gel&ouml;scht.<br /><a href="cluster.php?mode=start&sid='.$sid.'">Weiter</a>');
}

settype($rem_e_a,'array');
function rem_emptys(&$a) 
{
  // ------------------ REMOVE EMPTY ARRAY ELEMENTS ---------------
  global $rem_e_a;
  $rem_e_a=array_splice($rem_e_a,0,0);
  settype($rem_e_a,'array');
  array_walk($a,'rem_e_callback');
  $a=$rem_e_a;
  return $rem_e_a;
}

function rem_e_callback($s) 
{
  global $rem_e_a;
  $s=trim($s);
  if($s!='') array_push($rem_e_a,$s);
}

function check_email($email) 
{
  // ------------------ CHECK EMAIL ---------------
  return filter_var((string)$email, FILTER_VALIDATE_EMAIL) !== false;
}

function GetTableInfo($table,$db='') 
{
  global $server;
  if($db=='') $db=dbname($server);
  $sql='SHOW TABLE STATUS FROM '.db_escape($db).' LIKE \''.db_escape($table).'\';';
  #echo $sql;
  $r=db_db_query($db,$sql);
  #echo mysql_error();
  return db_fetch_assoc($r);
}

function GetOnlineUserCnt($server) 
{
  $r = db_db_query(dbname($server),'SELECT COUNT(id) FROM users WHERE sid_lastcall > ' . (time() - SID_ONLINE_TIMEOUT));
  $tmp = db_fetch_row($r);
  return $tmp[0];
}

function dereferurl($url) 
{
  return 'derefer.php?u='.urlencode($url);
}

function processupgrades(&$pc,$savepc=true) 
{
  //----------------- PROCRESS UPGRADES -------------------
  global $bucks, $usr;
  $pcid=$pc['id']; # h4ck
  
  # Upgrade-Vorgänge verarbeiten
  $r = db_query('SELECT * FROM `upgrades` WHERE `pc`=\''.$pcid.'\' AND `end`<=\''.time().'\' ORDER BY `start` ASC');
  $cnt = @db_num_rows($r);
  if($cnt > 0)
  {
    $maxxupgrades = 5;
    if($cnt > $maxxupgrades)
    {
      db_query('DELETE FROM `upgrades` WHERE `pc`=\''.$pcid.'\' ORDER BY `end` DESC LIMIT '.($cnt-$maxxupgrades).';');
    }
    $sql='UPDATE `pcs` SET ';
    $sql2='DELETE FROM `upgrades` WHERE id IN(';
    $i=0;
    while($data = db_fetch_assoc($r))
    {
      #print_r($data);
      $item=$data['item'];
      if(isavailb($item, $pc) == true)
      {
        $newlv = itemnextlevel($item,$pc[$item]);
        $newlv = (float)$newlv;
        $pc[$item]=$newlv;
      }
      else
      {
        $newlv = '';
        $sql2.=$data['id'];
        if($i<$cnt-1) $sql2.=', ';
      }
      if($newlv != '')
      {
        $sql.=' `'.db_escape($item).'`=\''.db_escape($newlv).'\'';
        $sql2.=$data['id'];
        if($i<$cnt-1)
        {
          $sql.=', '; $sql2.=', '; 
        }
      }
      $i++;
      if($i > $maxxupgrades) break;
    }
    $sql=trim($sql, ' ,');
    $sql2=rtrim($sql2, ' ,');
    $sql2.=');';
    if(strlen($sql) > strlen('UPDATE `pcs` SET '))
    {
      $sql=$sql.' WHERE `id`=\''.db_escape($pc['id']).'\' LIMIT 1;';
      if($savepc && strlen($sql) > strlen('UPDATE `pcs` SET  WHERE `id`=\'1\' LIMIT 1;')) db_query($sql);
    }
    if(strlen($sql2) > strlen('DELETE FROM `upgrades` WHERE id IN();')) db_query($sql2);
  }
  
  # Geld updaten:
  if($pc['lmupd']+60<=time())
  {
    $plus=(int)round(get_gdph($pc)*((time()-$pc['lmupd'])/3600),0);
    $pc['credits']+=$plus;
    $max=getmaxbb($pc);
    if($pc['credits']>$max) 
    {
      $owner_cluster=(is_array($usr) && isset($usr['id']) && $usr['id']==$pc['owner']) ? $usr['cluster'] : ($pc['owner_cluster'] ?? '');
      $c=($owner_cluster!='') ? getcluster($owner_cluster) : false;
      if($c!==false && $c['id']!=19) 
      {
        $credits=$c['money']+($pc['credits']-$max);
        db_query('UPDATE clusters SET money='.db_escape($credits).' WHERE id=\''.db_escape($usr['cluster']).'\'');
      }
      $pc['credits']=$max;
    }
    db_query('UPDATE pcs SET credits=\''.db_escape($pc['credits']).'\', lmupd=\''.time().'\' WHERE id=\''.$pcid.'\'');
  }
  $bucks=number_format($pc['credits'],0,',','.');
}


function itemmaxval($id) 
{
  //-------------------- ITEM MAX VALUE ------------------------
  global $cpu_levels, $ram_levels, $GAME_MODE;
  switch($id) 
  {
    case 'cpu': return count($cpu_levels)-1; break;
    case 'ram': return count($ram_levels)-1; break;
    case 'sdk': return 5; break;
    case 'trojan': return 5; break;
    case 'rh': return 5; break;
    case 'mm': return 10; break;
    case 'mk': return 12; break;
    default:
      return ($GAME_MODE == '2.1' ? 1000 : 10);
    break;
  }
}

function itemnextlevel($id,$curlevel) 
{
  //------------------ ITEM NEXT LEVEL -----------------------
  if($id == 'cpu') 
  {
    return getnextcpulevel($curlevel);
  }
  elseif($id == 'ram') 
  {
    return getnextramlevel($curlevel);
  }
  else 
  {
    if($curlevel<1) $curlevel=0.5;
    $curlevel+=0.5;
    return $curlevel;
  }
}
function formatitemlevel($id,$val) 
{
  //--------------------- FORMAT ITEM LEVEL ----------------------
  global $cpu_levels,$ram_levels;
  if($id=='ram') $val=$ram_levels[$val];
  elseif($id=='cpu') $val=$cpu_levels[$val];
  elseif((float)$val==0) $val='0.0';
  elseif(strlen((string)$val)==1 || $val==10) $val=$val.'.0';
  if($id=='cpu') $sval=$val.' Mhz'; elseif($id=='ram') $sval=$val.' MB RAM'; else $sval='v '.$val;
  return $sval;
}

function calc_mph($level,$factor) 
{
  //---------- Calc Money per Hour -----------------
  #return floor(pow($factor,2)*$level/20);
  return floor(pow($factor,2)*($level/20)*geschwindigkeit); // Bucksbunker * Geschwindigkeit
}

function get_gdph($_pc='') 
{
  //---------- Get Total Money per Hour -----------------
  global $STYLESHEET,  $DATADIR, $pc;
  if($_pc=='') $_pc=$pc;
  return calc_mph($_pc['ads'],DPH_ADS)+calc_mph($_pc['dialer'],DPH_DIALER)+
  calc_mph($_pc['auctions'],DPH_AUCTIONS)+calc_mph($_pc['bankhack'],DPH_BANKHACK);
}

function getmaxbb($_pc='') 
{
  //---------- Get Max BucksBunker -----------------
  global $STYLESHEET,  $DATADIR, $pc;
  if($_pc=='') $_pc=$pc;
  $max=floor((float)$_pc['bb']*13130);
  return $max;
}

function isavailb($id,$pc) 
{
  // ------------------------- Is Available (build) -------------------------------
  global $cpu_levels,$ram_levels;
  $b=false;
  /*
  $cpu_levels=array(0=>120, 1=>266, 2=>300, 3=>450, 4=>600, 5=>800,
  6=>1000, 7=>1200, 8=>1500, 9=>1800, 10=>2000, 11=>2200, 12=>2400,
  13=>2600, 14=>2800, 15=>3000, 16=>3200, 17=>3400, 18=>3600,
  19=>3800, 20=>4000, 21=>4400);
  
  $ram_levels=array(0=>16, 1=>32, 2=>64, 3=>128, 4=>256, 5=>512,
  6=>1024, 7=>2048, 8=>3072, 9=>4096);
  */
  switch($id) 
  {
    case 'cpu': $b=($pc[$id] < itemmaxval($id)); break;
    case 'ram': $b=($pc[$id] < itemmaxval($id)); break;
    case 'mm': $b=($pc[$id] < itemmaxval($id)); break;
    case 'bb': $b=($pc[$id] < itemmaxval($id)); break;
    case 'lan': $b=($pc[$id] < itemmaxval($id)); break;
    case 'fw': $b=($pc['cpu']>=6 && $pc['ram']>=2 && $pc[$id]<itemmaxval($id)); break;
    case 'mk': $b=($pc['cpu']>=12 && $pc['sdk']>=3 && $pc[$id]<itemmaxval($id)); break;
    case 'av': $b=($pc['cpu']>=10 && $pc['ram']>=3 && $pc[$id]<itemmaxval($id)); break;
    case 'sdk': $b=($pc['cpu']>=8 && $pc['ram']>=2 && $pc[$id]<itemmaxval($id)); break;
    case 'ips': $b=($pc['cpu']>=8 && $pc['sdk']>=2 && $pc[$id]<itemmaxval($id)); break;
    case 'ids': $b=($pc['cpu']>=15 && $pc['sdk']>=3 && $pc[$id]<itemmaxval($id)); break;
    case 'trojan': $b=($pc['mk']>=4 && $pc[$id]<itemmaxval($id) && $pc['ram']>=4); break;
    case 'rh': $b=($pc['cpu']>=19 && $pc['ram']>=8 && $pc['sdk']>=5 && $pc['mk']>=12 && $pc[$id]<itemmaxval($id)); break;
    default: $b=2; break;
  }
  return $b;
}

function isavailh($id,$pc) 
{
  //------------------------- Is Available (have)-------------------------------
  global $cpu_levels,$ram_levels;
  $b=false;
  switch($id) 
  {
    case 'cpu': $b=true; break;
    case 'ram': $b=true; break;
    case 'mm': $b=true; break;
    case 'bb': $b=true; break;
    case 'lan': $b=true; break;
    case 'fw': $b=((float)$pc[$id]>=1); break;
    case 'mk': $b=((float)$pc[$id]>=1); break;
    case 'av': $b=((float)$pc[$id]>=1); break;
    case 'sdk': $b=((float)$pc[$id]>=1); break;
    case 'ips': $b=((float)$pc[$id]>=1); break;
    case 'ids': $b=((float)$pc[$id]>=1); break;
    case 'trojan': $b=((float)$pc[$id]>=1); break;
    case 'rh': $b=((float)$pc[$id]>=1); break;
    
    case 'scan': $b=($pc['mk']>=2); break;
    case 'smash': $b=($pc['mk']>=6); break;
    case 'block': $b=($pc['mk']>=8 && $pc['ram']>=9); break;
    
    case 'da': $b=($pc['lan']>=2 && $pc['sdk']>=4 && $pc['mk']>=7 && $pc['ram']>=8); break;
    default: $b=2; break;
  }
  return $b;
}

/** string safeentities(text)
* ----------------------------
* Wandelt Sonderzeichen in Entitäten um vermeidet jedoch mehrfache Entschärfungen wie wie &amp;amp;auml;
* aus Marcels lib_string_tools
* Parameter:
* string $text : Umzuwandelnder Text
**/
function safeentities($text) 
{
  return preg_replace('/&(amp;)+([\\w#]+);/i', '&\\2;', htmlentities((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
}

/**
* Formatiert eine Zahl
* @return string
* @param float  $num Zahl
* @param int  $precision Nachkommastellen
**/
function numfmt($num, $precision=1) 
{
  return number_format((float)$num, $precision, ',', '.');
}

function human2int($input)
{
  $scale=1;
  $notations=array(
  'k'=>1000,
  'm'=>1000*1000,
  'g'=>1000*1000*1000,
  't'=>1000*1000*1000*1000,
  // keys in lowercase!
  );
  $input=strtolower(trim($input));
  $input=preg_replace("/[^0-9,".implode('', array_keys($notations))."]+/", '', $input);
  foreach ($notations as $key=>$factor)
  {
    while (substr($input,-1,1)==$key)
    {
      $scale*=$factor;
      $input=substr($input,0,-1);
    }
  }
  $input=preg_replace("/[^0-9,]+/",'',$input);
  $input=str_replace(',','.',$input); // float
  $output=round(floatval($input)*$scale);
  return $output;
} // human2int()

if (file_exists("./data/serverstop.txt"))
{
	$stop_time = file_get("./data/serverstop.txt");
if(time() > (int)$stop_time) { 
         $STYLESHEET='crystal';
  include_once('layout.php');
  createlayout_top('HackTheNet - Runde beendet', true);
  echo '
<div class="content" id="work">
<h2>Server-Runde beendet</h2>
<div class="info">
<h3>Information</h3>
<p>Die aktuelle Runde ist beendet!<br />
<a href="http://web43.mwi5.de/Beta-Tests/forumshow-6.html">HIER</a> erfährst du, wann eine neue beginnt.</p>
</div>
</div>
';
  createlayout_bottom();
  exit();
}
}


?>