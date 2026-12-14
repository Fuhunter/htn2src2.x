<?php


// HTN.LAN by Schnitzel
// Changelog gres.php
// 1. mehr Punkte als normal (Mit der Variable 'geschwindigkeit') - 6.9.2004
// 2. Bucksbunker auf * geschwindigkeit erhöht...
// 3. Veränderung der UpdateZeit des MM
// 4. Startgeld definierbar

if ( !defined('IN_HTN') )
{
  die('Hacking attempt');
}
include_once 'config.php';
#if($_COOKIE['SSL']=='yes' && $_SERVER[HTTP_HOST]!='ssl-id1.de') {
#  header('Location: http://ssl-id1.de/htn.ir0.de'.$_SERVER[REQUEST_URI]);
#}

define('LF', "\n");
$db_querys=0;
$db_querys_time=0;
$db_querys_sql=array();

#if($_SERVER[REMOTE_ADDR]!='213.54.101.168') {
if ( file_exists('data/work.txt')== true || file_exists('data/mysql-backup.txt')==true)
  {
         $STYLESHEET='crystal';
  include_once('layout.php');
  createlayout_top('HackTheNet - Serverarbeiten', true);
  echo '
<div class="content" id="work">
<h2>Server-Reset</h2>
<div class="info">
<h3>Information</h3>
<p>Im Moment wird am Server gearbeitet.<br />
Für weitere Informationen, besuche das HTN.LAN-<a href="http://www.htn-lan.com/forum/">Forum</a></p>
</div>
</div>
';
  createlayout_bottom();
  exit();
}

#} #else ini_set('display_errors',1);

include_once 'dbres.php';
$dbcon=db_connect($db_host, $db_username, $db_password);
$dbsel=$dbcon ? db_select_db(dbname()) : false;

if(!$dbcon) die('Datenbankzugriff gescheitert! Bitte nochmal probieren.');
if(!$dbsel) die('Datenbankzugriff gescheitert! Bitte nochmal probieren.');

/* ohne magic quotes brauch man das ja nicht mehr
foreach($_POST as $bez=>$val) $_POST[$bez]=rem_esc_chars($val);
foreach($_GET as $bez=>$val) $_GET[$bez]=rem_esc_chars($val);
foreach($_REQUEST as $bez=>$val) $_REQUEST[$bez]=rem_esc_chars($val);
reset($_POST); reset($_REQUEST); reset($_GET); */

$notif='';

# Laufzeit-Verzeichnisse anlegen, falls sie fehlen (leere Ordner sind nicht im Git)
foreach(array('data/login','data/regtmp','data/_server1/tmp','data/_server1/usrimgs') as $htn_dir) {
  if(!is_dir($htn_dir)) @mkdir($htn_dir, 0777, true);
}
if ( file_exists('data/mysql-backup-prepare.txt')== true ) {
  $notif='<div class="work">
<h3>Server-Arbeiten</h3>
<p>Das Spiel wird für ca. eine Minute nicht zugänglich sein.</p></div>';
}
if ( file_exists('data/longwork-prepare.txt')== true ) {
  $notif='<div class="work">
<h3>NEUER SERVER</h3>
<p>Dies ist unser neuer Server! Die aktuelle Runde wird auf diesem Server als Test für die Geschwinigkeit laufen.<br>
Viel Spass beim hacken.</p></div>';
}
if(isset($_GET['ok'])) {
  $ok=htn_notice_text($_GET['ok'] ?? '');
  $notif.='<div class="ok">
<h3>Aktion ausgef&uuml;hrt</h3>
<p>'.$ok.'</p></div>
';
}
if(isset($_GET['error'])) {
  $errmsg=htn_notice_text($_GET['error'] ?? '');
  $notif.='<div class="error">
<h3>Fehler</h3>
<p>'.$errmsg.'</p></div>
';
  }


$host=($_SERVER['HTTP_HOST'] ?? '');
$localhost=$host=='localhost'||$host=='htn.lc' ? true : false;
#$localhost=false;
#if($host=='htnsrv.org') $localhost=false;


$STYLESHEET=$standard_stylesheet;

//die('Aus technischen Grnden ist HackTheNet nicht erreichbar.<br />Das Forum ist jedoch zum Glck weiter online unter <a href="http://forum.hackthenet.org/">http://forum.hackthenet.org/</a>.');

function dbname($srvid=-1) {
  global $database_prefix, $database_suffix;
  return $database_prefix;
}

function db_query($q)
{
  global $db_querys, $db_querys_time;
  $start=microtime(true);
  $r = db_raw_query($q);
  $end=microtime(true);
  if($r === false)
  {
    error_log('HTN SQL error: '.db_error().' in query: '.$q);
    if(defined('HTN_DEBUG') && HTN_DEBUG) die('<tt>'.htmlspecialchars($q).'</tt><br />caused an error:<br />'.htmlspecialchars(db_error()));
    die('Datenbankfehler! Bitte nochmal probieren.');
  }
  $db_querys++;
  $db_querys_time=$db_querys_time + calc_time($start, $end, 10);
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

function gFormatText(&$s) {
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

function removeFormatText(&$s) {

$dat[0]['pattern']='/\\[usr\\=(.*?)\\](.*?)\\[\\/usr\\]/is';
$dat[0]['replace']='\\2';
$dat[1]['pattern']='/\\[cluster\\=(.*?)\\](.*?)\\[\\/cluster\\]/is';
$dat[1]['replace']='\\2';

foreach($dat as $item):
  $s=preg_replace($item['pattern'],$item['replace'],$s);
endforeach;

return $s;
}

function write_session_data() {
global $usrid,$pcid,$sid,$server,$sidkey;
// 4. Feld: SHA-256 des Session-Cookies (siehe htn_sk_new())
file_put('data/login/'.$sid.'.txt', $server."\x0b".$usrid."\x0b".$pcid."\x0b".(string)$sidkey);
}

function is_noranKINGuser($ix) {
static $ids=null;
global $no_ranking_users;
if($ids===null) $ids=array_map('intval', explode(',',$no_ranking_users));
return in_array((int)$ix, $ids, true);
}

/**
 * Passwort-Hashing. Alte Accounts haben noch MD5-Hashes; diese werden beim
 * nächsten erfolgreichen Login automatisch auf password_hash() umgestellt.
 */
// Text für ?ok=/?error=-Meldungen: alles escapen, nur Zeilenumbrüche (<br>) bleiben erhalten.
function htn_notice_text($text) {
  $text=preg_replace('#<br\s*/?>#i', "\n", (string)$text);
  return nl2br(htmlspecialchars(strip_tags($text), ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'));
}

function htn_password_hash($pwd) {
  return password_hash((string)$pwd, PASSWORD_DEFAULT);
}

function htn_password_check($pwd, $stored, $usrid=0) {
  $pwd=(string)$pwd; $stored=(string)$stored;
  if($stored=='') return false;
  if(substr($stored,0,1)=='$') {
    if(!password_verify($pwd,$stored)) return false;
    if($usrid>0 && password_needs_rehash($stored, PASSWORD_DEFAULT)) {
      db_query('UPDATE users SET password=\''.db_escape(htn_password_hash($pwd)).'\' WHERE id=\''.db_escape($usrid).'\' LIMIT 1;');
    }
    return true;
  }
  if(strlen($stored)==32 && hash_equals(strtolower($stored), md5($pwd))) {
    if($usrid>0) db_query('UPDATE users SET password=\''.db_escape(htn_password_hash($pwd)).'\' WHERE id=\''.db_escape($usrid).'\' LIMIT 1;');
    return true;
  }
  return false;
}

function create_sid() {
  // Kryptographisch sichere Session-ID (nur [0-9a-f]).
  return bin2hex(random_bytes(16));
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

function rem_esc_chars($s) {
  return preg_replace('(\\\\|\\\')','',$s);
}

   function file_get($filename) { //----------- File Get -----------------
       global $STYLESHEET, $REMOTE_FILES_DIR, $DATADIR;
       $fdata = '';
       $file = @fopen($filename, 'r');
       if ($file) {
           if ($fsize = @filesize($filename)) {
               $fdata = fread($file, $fsize);
           } else {
               while (!feof($file)) $fdata .= fread($file, 1024);
           }
           fclose($file);
       }
       if(($_SERVER['HTTP_HOST'] ?? '')=='localhost') return str_replace("\r",'',$fdata); else return $fdata;
   }

   function file_put($filename,$strContent) { //----------- File Put -----------------
        global $STYLESHEET, $REMOTE_FILES_DIR, $DATADIR;
       $fpms=(int)@fileperms($filename); if($fpms<666 && $fpms!=0) @chmod($filename,0666);
       if(strlen($strContent)<1) { @unlink($filename); return true; }
       $file = @fopen($filename, 'w+');
       if($file) {
           fwrite($file,$strContent);
           fclose($file);
           $r=true;
       } else $r=false;
  $fpms=(int)@fileperms($filename); if($fpms<666 && $fpms!=0) @chmod($filename,0666);
  return $r;
   }

if(!function_exists('html_entity_decode')) {
  // For users prior to PHP 4.3.0 do this:
  function html_entity_decode($string)
  {
    $trans_tbl = get_html_translation_table(HTML_ENTITIES);
    $trans_tbl = array_flip($trans_tbl);
    return strtr($string, $trans_tbl);
  }
}

function RandomX($chars=6,$cs=true) { //------------------------ RandomX --------------------------
$alphabet='123456789abcdefghijklmnopqrstuvwxyz'.($cs ? 'ABCDEFGHIJKLMNOPQRSTUVWXYZ' : '');
$s='';
for($i=0;$i<$chars;$i++) $s.=$alphabet[random_int(0,strlen($alphabet)-1)];
return $s;
}

function randomchar() {
return randomx(1);
}

function no_($code=-1) { //------------------------- NO!!! -------------------------------
simple_message('Ung&uuml;ltige Anforderung!<br /><span style="font-size:10pt;">(Code: '.htmlspecialchars((string)$code).')</span>');
exit; // Anfragen nach einer Ablehnung nie weiter ausführen
}

function NiceTime($ts=0) {  //------------------------- NiceTime -------------------------------
if($ts==0) $ts=time();
$r=nicetime_getstr($ts,'%A, %d. %B, um ');
return htn_strftime($r.'%H:%M Uhr',$ts);
}

function NiceTime_GetStr($ts,$default) {
$heute=htn_strftime('%x');
$gestern=htn_strftime('%x',time()-86400); $vorgestern=htn_strftime('%x',time()-2*86400);
$morgen=htn_strftime('%x',time()+86400); $uebermorgen=htn_strftime('%x',time()+2*86400);
switch(htn_strftime('%x', $ts)) {
case $heute: $r=''; break;
case $gestern: $r='gestern '; break;
case $vorgestern: $r='vorgestern '; break;
case $morgen: $r='morgen '; break;
case $uebermorgen: $r='&uuml;bermorgen '; break;
default: $r=$default;
}
return $r;
}

function NiceTime2($ts=0,$seconds=false,$zw=' ',$end='') {  //------------------------- NiceTime2 -------------------------------
if($ts==0) $ts=time();
$r=NiceTime_GetStr($ts,'%d.%m.');
if($seconds==false) $x=$r.$zw.'%H:%M'.$end; else $x=$r.$zw.'%H:%M:%S'.$end;
return htn_strftime($x,$ts);
}

function NiceTime3($ts=0,$zw=' um ') {  //------------------------- NiceTime3 -------------------------------
if($ts==0) $ts=time();
$r=NiceTime_GetStr($ts,'%a, %d. %b.');
return htn_strftime($r.$zw.'%X Uhr',$ts);
}

function NiceTime4($ts=0,$zw=' um ') {
if($ts==0) $ts=time();
return htn_strftime('%d.%m.'.$zw.'%H:%M',$ts);
}

function calc_time($start,$end=0,$precision=4) { //------------------------- Calc Time -------------------------------
if($end==0) $end=microtime(true);
$runtime=(float)$end-(float)$start;
if($precision>0) return round($runtime,$precision);
else return $runtime;
}

function getfilecount($verz) { //------------------------- Get File Count -------------------------------
$cnt=0;
$h=@opendir($verz);
if(!$h) return 0;
while($fn=readdir($h)) {
if(is_file($verz.'/'.$fn) && substr($fn,0,1)!='.') $cnt++;
}
closedir($h);
return $cnt;
}

function joinex($a,$trenn,$unique=true,$rtrim=false) { //------------------------- JOIN EX -------------------------------
$str='';
if($unique===true) $a=array_unique($a);
foreach($a as $item) {
  if(trim($item)!='') $str.=trim($item).$trenn;
}
if(!$rtrim) return ltrim($str,$trenn); else return trim($str,$trenn);
}

function GetCluster($val,$by='id') {
$r=db_query('SELECT * FROM clusters WHERE `'.db_escape($by).'` = \''.db_escape($val).'\' LIMIT 1');
return ((int)@db_num_rows($r)>0 ? db_fetch_assoc($r) : false);
}

function GetUser($val,$by='id') {
$r=db_query('SELECT * FROM users WHERE `'.db_escape($by).'` = \''.db_escape($val).'\' LIMIT 1');
return ((int)@db_num_rows($r)>0 ? db_fetch_assoc($r) : false);
}

function GetPC($id,$by='id') {
$r=db_query('SELECT * FROM pcs WHERE `'.db_escape($by).'` = \''.db_escape($id).'\' LIMIT 1');
return ((int)@db_num_rows($r)>0 ? db_fetch_assoc($r) : false);
}

function GetNews($val,$by='id') {
$r=db_query('SELECT * FROM news WHERE `'.db_escape($by).'` = \''.db_escape($val).'\' LIMIT 1');
return ((int)@db_num_rows($r)>0 ? db_fetch_assoc($r) : false);
}



function GetCountry($type,$val) { //---------- Get Country -----------------
include('data/static/country_data.inc.php');
reset($countrys);
foreach($countrys as $bez=>$item):
  if($item[$type]==$val) { return $item; break; }
endforeach;
return false;
}

function SubnetFromIP($ip) { # SUBNET FROM IP - DEPRECATED!!
return (int)substr($ip,0,strpos($ip,'.'));
}

function simple_message($msg,$type='warning') {
include_once('layout.php');
switch($type) {
case 'success': { $id='ok'; $c='Erfolg'; } break;
case 'error': { $id='error'; $c='Fehler'; } break;
case 'tip': { $id='tip'; $c='Tipp'; } break;
case 'info': { $id='info'; $c='Information'; } break;
default: { $id='important'; $c='Hinweis'; }
}
createlayout_top('HackTheNet - Hinweis');
echo '<div class="content">';
echo '<h2>HackTheNet</h2>';
echo '<br /><br />';
echo '<div class="'.$id.'"><h3>'.$c.'</h3><p>'.$msg.'</p></div>';
createlayout_bottom();
}

function simple_message_single($msg,$type='warning') {
include_once('layout.php');
switch($type) {
case 'success': { $id='ok'; $c='Erfolg'; } break;
case 'error': { $id='error'; $c='Fehler'; } break;
case 'tip': { $id='tip'; $c='Tipp'; } break;
case 'info': { $id='info'; $c='Information'; } break;
default: { $id='important'; $c='Hinweis'; }
}
createlayout_top_single('HackTheNet - Hinweis');
echo '<div class="content"  style="margin:0; padding:0;">';
echo '<br /><br />';
echo '<div class="'.$id.'"  style="margin:0; padding:0;"><h3 style="margin:0; padding:0; padding-left:50px; padding-top:10px;">'.$c.'</h3><p  style="margin:0; padding:0;">'.$msg.'</p></div>';
createlayout_bottom_single();
}

#function xpoint($v) {  return 3*pow((float)1.43047659,(float)$v);  }
function xpoint($v) {  return 3*pow((float)1.408659,(float)$v);  }

function getPCPoints($pc,$mode='byid') { //---------- Get PC Points -----------------
global $STYLESHEET, $REMOTE_FILES_DIR, $DATADIR;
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


function GetIP() { //------------------------- Get IP -------------------------------
// X-Forwarded-For/Client-IP kann jeder Client fälschen: nur hinter einem eigenen
// Reverse-Proxy (HTN_TRUST_PROXY=1) auswerten und nur gültige IP-Adressen übernehmen.
$ip=(string)($_SERVER['REMOTE_ADDR'] ?? ''); $proxy='';
if(getenv('HTN_TRUST_PROXY')==='1' && ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')!='') {
  $fwd=trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
  if(filter_var($fwd, FILTER_VALIDATE_IP)) { $proxy=$ip; $ip=$fwd; }
}
$r['ip']=$ip; $r['proxy']=$proxy;
return $r;
}

function addpc($country,$usrid,$byid=true) { //--------- ADD PC ------------
global $STYLESHEET, $REMOTE_FILES_DIR, $DATADIR;

if($byid==true) {
  $c=GetCountry('id',$country);
  $subnet=$c['subnet'];
} else {
  $c=getcountry('subnet',$country);
  $subnet=$country;
}

$r=db_query('SELECT * FROM pcs WHERE ip LIKE \''.db_escape($subnet).'.%\'');
$cnt=db_num_rows($r);
$xip=$cnt+1;

if($xip<=254) {
    $ip=$subnet.'.'.$xip;

    $ts=time();
    	if (file_exists("./data/newround.txt"))
	{
		$starttime = file_get("./data/newround.txt");
	}
	else
	{
		$starttime = time();
	}
    db_query('INSERT INTO pcs(id, name,     ip,    owner,  cpu, ram, lan, mm, bb, ads, dialer, auctions, bankhack, fw, mk, av, ids, ips, rh, sdk, trojan, credits, lmupd, country, points, la, di, dt, lrh) VALUES('
                                .'0, \'NoName\', \''.db_escape($ip).'\', \''.db_escape($usrid).'\', 0, 0,   1,   1,  1,  1,   0,      0,        0,        0,  0,  0,  0,   0,   0,  0,   0,      '. startgeld .',    '.$starttime.' , \''.db_escape($c['id']).'\',0,      \'\',  \'\', \'\', \'\')'); // 4. Startgeldvariable eingefügt

    return db_insert_id();

} else {
  return false;
}
}

function getnextramlevel($stage) { //----------------- Next RAM Level -----------------------
global $ram_levels;
if($stage>=$ram_levels[0]) $stage=array_search($stage,$ram_levels);
return $stage+1;
}

function getnextcpulevel($stage) { //----------------- Next CPU Level -----------------------
global $cpu_levels;
if($stage>=$cpu_levels[0]) $stage=array_search($stage,$cpu_levels);
return $stage+1;
}

function getlastcpulevel($stage) { //----------------- Last CPU Level -----------------------
global $cpu_levels;
if($stage>=$cpu_levels[0]) $stage=array_search($stage,$cpu_levels);
if($stage>0) {
  return $stage-1;
} else return 0;
}

function cleardir($verz) { // ----------------- CLEAR DIR ----------------
$h=@opendir($verz);
if(!$h) return;
while($fn=@readdir($h)) {
  if(@is_file($verz.'/'.$fn) && substr($fn,0,1)!='.') {
    @unlink($verz.'/'.$fn);
  }
}
@closedir($h);
}

$reload_lock_time=120; // in Minuten
$lock_ip=1; // 1=an 0=aus

$ipfn='data/reloadsperre_IPs.dat';

function reloadsperre_iCheckIP($cur_ip,$save) { // ----------------- iCheckIP ----------------
  global $ipfn,$reload_lock_time;
  $found=0;
  $cur_ip=trim($cur_ip);
  $a=@file($ipfn);
  $datei=fopen($ipfn,'w+');
  $ts=time();
  for($i=0;$i<count($a);$i++) {
    list($ip_addr,$old_ts)=explode('|',$a[$i]);
    $old_ts=(int)trim($old_ts);
    $tm=$old_ts+($reload_lock_time*60);
    # $tm=Zeit, wo abl&auml;uft
    # $ts=aktuelle Zeit
    if($ts<$tm) { # noch nicht abgelaufen!
      if(trim($ip_addr)==$cur_ip) $found=1;
      fwrite($datei,$ip_addr.'|'.$old_ts."\n");
    }
  }
  if($save==true) fwrite($datei,$cur_ip.'|'.$ts."\n");
  #echo 'save=\''.$save.\'';
  fclose($datei);
  return $found;
}

function reloadsperre_CheckIP($save) { // ------------------ reloadsperre_CheckIP ---------------
  global $lock_ip;
  $ip=GetIP();
  $ip=$ip['ip'];
  if($lock_ip==0) return true;
  elseif(reloadsperre_iCheckIP($ip,$save)==0) return true;
  else return false;
}

function delete_account($usrid) { // ------------------ DELETE ACCOUNT ---------------
$usr=@getuser($usrid);
if($usr!==false) {
  $c=$usr['cluster'];
  if($c!='') {
    $c=@db_num_rows(@db_query('SELECT * FROM users WHERE cluster='.db_escape($c)));
    if($c < 2) {
      deletecluster($c,true);
    } else {
      $r=db_query('SELECT id FROM users WHERE cluster='.db_escape($usr['cluster']).' AND clusterstat='.(CS_ADMIN).';');
      $admins=@db_num_rows($r);
      if($usr['clusterstat']==CS_ADMIN && $admins<2) {
        $r=db_query('SELECT * FROM users WHERE cluster='.db_escape($usr['cluster']).';');
        db_query('UPDATE users SET clusterstat='.(CS_ADMIN).' WHERE id='.db_result($r,0,'id').';');
      }
    }
  }
  db_query('DELETE FROM mails WHERE user=\''.db_escape($usrid).'\';');
  db_query('DELETE FROM sysmsgs WHERE user=\''.db_escape($usrid).'\';');
  db_query('DELETE FROM users WHERE id=\''.db_escape($usrid).'\';');
  db_query('DELETE FROM abooks WHERE user=\''.db_escape($usrid).'\';');
  return $usr;
} else return false;
}

function deletecluster($cid,$silent=false) { // ------- DELETE CLUSTER ---------
global $sid;

db_query('DELETE FROM clusters WHERE id=\''.db_escape($cid).'\' LIMIT 1');
db_query('DELETE FROM cboards WHERE cluster=\''.db_escape($cid).'\'');
db_query('DELETE FROM cl_reqs WHERE cluster=\''.db_escape($cid).'\'');
db_query('UPDATE users SET clusterstat=0, cm=\'\', cluster=0 WHERE cluster=\''.db_escape($cid).'\'');

if($silent===false) simple_message('Der Cluster '.$cid.' wurde gel&ouml;scht.<br /><a href="cluster.php?mode=start&sid='.$sid.'">Weiter</a>');
}

settype($rem_e_a,'array');
function rem_emptys(&$a) { // ------------------ REMOVE EMPTY ARRAY ELEMENTS ---------------
  global $rem_e_a;
  $rem_e_a=array_splice($rem_e_a,0,0);
  settype($rem_e_a,'array');
  array_walk($a,'rem_e_callback');
  $a=$rem_e_a;
  return $rem_e_a;
}

function rem_e_callback($s) {
  global $rem_e_a;
  $s=trim($s);
  if($s!='') array_push($rem_e_a,$s);
}

function check_email($email) { // ------------------ CHECK EMAIL ---------------
return filter_var((string)$email, FILTER_VALIDATE_EMAIL) !== false;
}

function GetTableInfo($table,$db='') {
global $server;
if($db=='') $db=dbname($server);
$sql='SHOW TABLE STATUS FROM '.db_escape($db).' LIKE \''.db_escape($table).'\';';
#echo $sql;
$r=db_db_query($db,$sql);
#echo mysql_error();
if ($r) {
return db_fetch_assoc($r);
}
}

function GetOnlineUserCnt($server) {
$cnt=0;
$h=@opendir('data/login');
if(!$h) return 0;
while($fn=readdir($h)) {
if(is_file('data/login/'.$fn) && substr($fn,0,1)==$server && substr_count($fn,'lock')==0) $cnt++;
}
closedir($h);
return $cnt;
}

function dereferurl($url) {
return 'derefer.php?u='.urlencode($url);
}

function processupgrades(&$pc,$savepc=true) { //----------------- PROCRESS UPGRADES -------------------
global $bucks, $usr;
  $pcid=$pc['id']; # h4ck
  
  # Upgrade-Vorgänge verarbeiten
  $r=db_query('SELECT * FROM `upgrades` WHERE `pc`=\''.db_escape($pcid).'\' AND `end`<=\''.time().'\' ORDER BY `start` ASC;');
  $cnt=@db_num_rows($r);
  if($cnt>0) {
    $sql='UPDATE `pcs` SET ';
    $sql2='DELETE FROM `upgrades` WHERE id IN(';
    $i=0;
    while($data=db_fetch_assoc($r))
    {
      #print_r($data);
      $item=$data['item'];
      if(isavailb($item, $pc)==true) {
        $newlv=itemnextlevel($item,$pc[$item]);
        $pc[$item]=$newlv;
        $sql.=' `'.db_escape($item).'`=\''.db_escape($newlv).'\'';
        $sql2.=$data['id'];
        if($i<$cnt-1) { $sql.=', '; $sql2.=', '; }
      }
      $i++;
    }
    $sql=rtrim($sql, ' ,');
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
  if($pc['lmupd']+10<=time()) { // 3. +10 anstatt +60 geupdatet
    $plus=(int)round(get_gdph($pc)*((time()-$pc['lmupd'])/3600),0);
    $pccredits = $pc['credits']; 
    $clustersave = false;
    $pc['credits']+=$plus;
    $max=getmaxbb($pc);
    if($pc['credits']>$max) {
      $clustersave = true;
      $c=(is_array($usr) && !empty($usr['cluster'])) ? getcluster($usr['cluster']) : false;
      if($c!==false) {
        $credits=$c['money']+($pc['credits']-$max);
        db_query('UPDATE clusters SET money='.db_escape($credits).' WHERE id=\''.db_escape($usr['cluster']).'\'');
      }
      $pc['credits']=$max;
    }
    if ($pccredits>$pc['credits'] && !$clustersave) { $pc['credits'] = $pccredits; }
    db_query('UPDATE pcs SET credits=\''.db_escape($pc['credits']).'\', lmupd=\''.time().'\' WHERE id=\''.db_escape($pcid).'\'');
  }
$bucks=number_format($pc['credits'],0,',','.');
}


function itemmaxval($id) { //-------------------- ITEM MAX VALUE ------------------------
global $cpu_levels,$ram_levels;
switch($id) {
case 'cpu': return count($cpu_levels)-1; break;
case 'ram': return count($ram_levels)-1; break;
case 'sdk': return 5; break;
case 'trojan': return 5; break;
default: return 10; break;
}
}

function itemnextlevel($id,$curlevel) { //------------------ ITEM NEXT LEVEL -----------------------
if($id=='cpu') {
  return getnextcpulevel($curlevel);
} elseif($id=='ram') {
  return getnextramlevel($curlevel);
} else {
  if($curlevel<1) $curlevel=0.5;
  $curlevel+=0.5;
  return $curlevel;
}
}
function formatitemlevel($id,$val) { //--------------------- FORMAT ITEM LEVEL ----------------------
global $cpu_levels,$ram_levels;
if($id=='ram') $val=$ram_levels[$val];
elseif($id=='cpu') $val=$cpu_levels[$val];
elseif((float)$val==0) $val='0.0';
elseif(strlen((string)$val)==1 || $val==10) $val=$val.'.0';
if($id=='cpu') $sval=$val.' Mhz'; elseif($id=='ram') $sval=$val.' MB RAM'; else $sval='v '.$val;
return $sval;
}

function calc_mph($level,$factor) { //---------- Calc Money per Hour -----------------
#return floor(pow($factor,2)*$level/20); // 1. alte Version
return floor(pow($factor,2)*$level/(20/geschwindigkeit)); // 1. Neue Version (*geschwindigkeit so viele Credits)
}

function get_gdph($_pc='') { //---------- Get Total Money per Hour -----------------
global $STYLESHEET, $REMOTE_FILES_DIR, $DATADIR, $pc;
if($_pc=='') $_pc=$pc;
return calc_mph($_pc['ads'],DPH_ADS)+calc_mph($_pc['dialer'],DPH_DIALER)+
  calc_mph($_pc['auctions'],DPH_AUCTIONS)+calc_mph($_pc['bankhack'],DPH_BANKHACK);
}

function getmaxbb($_pc='') { //---------- Get Max BucksBunker -----------------
global $STYLESHEET, $REMOTE_FILES_DIR, $DATADIR, $pc;
if($_pc=='') $_pc=$pc;
$max=floor((float)$_pc['bb']*13130*geschwindigkeit); // 2. Kapazität um *geschwindigkeit erhöht.
return $max;
}

function isavailb($id,$pc) { //------------------------- Is Available (build) -------------------------------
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
switch($id) {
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
  case 'rh': $b=($pc['cpu']>=18 && $pc['ram']>=7 && $pc['sdk']>=5 && $pc['mk']>=10 && $pc[$id]<itemmaxval($id)); break;
  default: $b=2; break;
}
return $b;
}

function isavailh($id,$pc) { //------------------------- Is Available (have)-------------------------------
global $cpu_levels,$ram_levels;
$b=false;
switch($id) {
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
function safeentities($text) {
  return preg_replace('/&(amp;)+([\\w#]+);/i', '&\\2;', htmlentities((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
}

function text_replace($text) {
  $text = str_replace("[b]", "<b>", $text);
  $text = str_replace("[/b]", "</b>", $text);
  $text = str_replace("[scroll]", "<marquee>", $text);
  $text = str_replace("[/scroll]", "</marquee>", $text);
  $text = str_replace("[fade]", "<span style=\"height: 1; Filter: Alpha(Opacity=100, FinishOpacity=0, Style=1, StartX=0, FinishX=100%)\">", $text);
  $text = str_replace("[/fade]", "</span>", $text);
  $text = str_replace("[glow]", "<span style=\"filter: glow(color=red); height:20\">", $text);
  $text = str_replace("[/glow]", "</span>", $text);
  $text = str_replace("[shadow]", "<span style=\"filter: shadow(color=red); height:20\">", $text);
  $text = str_replace("[/shadow]", "</span>", $text);
  $text = str_replace("[highlight]", "<span style=\"background-color: red\">", $text);
  $text = str_replace("[/highlight]", "</span>", $text);
  $text = str_replace("[u]", "<u>", $text);
  $text = str_replace("[/u]", "</u>", $text);
  $text = str_replace("[i]", "<i>", $text);
  $text = str_replace("[/i]", "</i>", $text);
  // [url] und [email]: nur http(s)-Links bzw. Mailadressen, Attribute werden maskiert
  $text = str_replace(array('[url=&quot;', '&quot;]'), array('[url="', '"]'), $text);
  $text = preg_replace_callback('~\[url\](?:(https?://)|www\.)?([^\[]*)\[/url\]~i', function($m) {
    $url = ($m[1] != '' ? $m[1] : 'http://'.(stripos($m[0], '[url]www.') === 0 ? 'www.' : '')).$m[2];
    if(!htn_safe_url($url)) return $m[0];
    return '<a href="'.htmlspecialchars($url, ENT_QUOTES, 'UTF-8', false).'" target="_new">'.$m[2].'</a>';
  }, $text);
  $text = preg_replace_callback('~\[url="?([^\]"\[]*)"?\]([^\[]*)\[/url\]~i', function($m) {
    $url = preg_match('~^https?://~i', $m[1]) ? $m[1] : 'http://'.$m[1];
    if(!htn_safe_url($url)) return $m[0];
    return '<a href="'.htmlspecialchars($url, ENT_QUOTES, 'UTF-8', false).'">'.$m[2].'</a>';
  }, $text);
  $text = preg_replace_callback('~\[email(?:=([^\]\[]*))?\]([^\[]*)\[/email\]~i', function($m) {
    $mail = ($m[1] ?? '') != '' ? $m[1] : $m[2];
    if(!filter_var(html_entity_decode($mail, ENT_QUOTES, 'UTF-8'), FILTER_VALIDATE_EMAIL)) return $m[0];
    return '<a href="mailto:'.htmlspecialchars($mail, ENT_QUOTES, 'UTF-8', false).'">'.$m[2].'</a>';
  }, $text);
  $text = str_replace("[center]", "<center>", $text);
  $text = str_replace("[/center]", "</center>", $text);
  $text = str_replace("[*]", "<li>", $text);
  $text = str_replace("[list]", "<ul>", $text);
  $text = str_replace("[/list]", "</ul>", $text);
  return $text;
} 


function htn_safe_url($url) {
  return (bool)preg_match('~^https?://[^\s"\'<>]+$~i', html_entity_decode((string)$url, ENT_QUOTES, 'UTF-8'));
}

function isadmin($nickname) {
	$result1 = db_raw_query("SELECT id,stat FROM users WHERE name=\"".db_escape($nickname)."\" LIMIT 1;");
	while ($row = db_fetch_assoc($result1)) { 
		if (is_norankinguser($row['id']) && $row['stat']>=50) { return true; }
		else { return false; }
	} 
	return false;
}

function random_string($chars = 6)
{
  
  $s = uniqid(mt_rand(), true);
  $s = sha1($s);
  $s = substr($s, mt_rand(0, 40-$chars), $chars);
  
  return $s;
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

?>
