<?php
define('IN_HTN',1);
include_once 'gres.php';
$notloggedout=''; # PHP 8: Variablen initialisieren
if (file_exists("./data/newround.txt"))
{
	$new_round_time = (int)file_get("./data/newround.txt");
}
else 
{
	$new_round_time = 1;
}
if(isadmin(trim(($_REQUEST['nick'] ?? ''))) == "true" || time() > $new_round_time) { 
if (file_exists("./data/roundend.txt"))
{
	$stop_time = (int)file_get("./data/roundend.txt");
}
else 
{
	$stop_time = PHP_INT_MAX;
}
if(time() < $stop_time) { 
$ref=($_SERVER['HTTP_REFERER'] ?? '');
$refd=parse_url($ref);
$refhost=($refd['host'] ?? '').(isset($refd['port']) ? ':'.$refd['port'] : '');
if($ref!='' && strcasecmp($refhost, ($_SERVER['HTTP_HOST'] ?? ''))!=0 && count($_GET)<2) die('Rejected! Please don\'t use your own log in pages.');

$action=($_REQUEST['page'] ?? '');
if($action=='') $action=($_REQUEST['mode'] ?? '');
if($action=='') $action=($_REQUEST['action'] ?? '');
if($action=='') $action=($_REQUEST['a'] ?? '');
if($action=='') $action=($_REQUEST['m'] ?? '');

if($action=='login') {

# Eine abgebrochene Punkteberechnung darf das Spiel nicht dauerhaft sperren
if(file_exists('data/calc-running.dat') && filemtime('data/calc-running.dat') < time()-20*60) {
  @unlink('data/calc-running.dat');
}

if((int)@file_get('data/calc-time.dat')<=time() || @file_get('data/calc-running.dat')=='yes') {
  $pwd=urlencode(($_REQUEST['pwd'] ?? ''));
  $nick=urlencode(($_REQUEST['nick'] ?? ''));
  $stat=@file_get('data/calc-stat.dat');
  $chars = ($_POST['chars'] ?? '');
  echo '<html>
<head>
<title>Sorry</title></head><body style="font-family:arial;text-align:center;vertical-align:middle;">
<h1>Sorry</h1>
<b>Der Server ist im Moment mit der Kalkulation der Punktest&auml;nde besch&auml;ftigt!</b>
<br /><br />Aktueller Status: <tt>'.$stat.'</tt>
</body></html>';
if(@file_get('data/calc-running.dat')=='') include('calc_points.php');
exit;
} else {
    $ts=time();
    if($ts%2!=0) {
      $verz='data/login';
      $h=opendir($verz);
      while($fn=readdir($h))
      {
        if(is_file($verz.'/'.$fn) && substr($fn,0,1)!='.') {
          if(fileatime($verz.'/'.$fn)+30*60 <= $ts) @unlink($verz.'/'.$fn);
        }
      }
      closedir($h);
    }
}

$pwd=(string)($_POST['pwd'] ?? ($_GET['pwd'] ?? ''));
$usrname=trim((string)($_REQUEST['nick'] ?? ''));
$server=(int)($_REQUEST['server'] ?? '');
if($server!=1 && $server!=2) exit;

// "Login speichern" merkt sich nur noch Server und Nickname, nie das Passwort.
if(($_POST['save'] ?? '')=='yes') {
  setcookie('htnLoginData5', $server.'|'.$usrname, ['expires'=>time()+365*24*60*60, 'httponly'=>true, 'samesite'=>'Lax']);
} else {
  setcookie('htnLoginData5', '', ['expires'=>time()-3600]);
}
setcookie('htnLoginData4', '', ['expires'=>time()-3600]); # alter Cookie mit Passwort-Hash

db_select_db(dbname($server));

$r=false;
$cand=db_query('SELECT * FROM users WHERE name=\''.db_escape($usrname).'\' LIMIT 1;');
if(db_num_rows($cand)==1) {
  $cand_usr=db_fetch_assoc($cand);
  if(htn_password_check($pwd, $cand_usr['password'], (int)$cand_usr['id'])) {
    $r=db_query('SELECT * FROM users WHERE id=\''.db_escape($cand_usr['id']).'\' LIMIT 1;');
  }
}

if(@db_num_rows($r)==1) {
  $usr=db_fetch_assoc($r);

/*  $onlineusers=getfilecount('data/login');
  if($usr['bigacc']!='yes' && $onlineusers>555) {
    simple_message('Leider ist die maximale Zahl von Spielern, die gleichzeitig online sein d&uuml;rfen, erreicht!
    <br />Bitte probier es in ein paar Minuten nochmal!','info');
    exit;
  } */
  
  $r = db_query('SELECT `chars` FROM `verify_imgs` WHERE `key`=\''.db_escape(($_POST['key'] ?? '')).'\' LIMIT 1;');
  if(!$chars=@db_result($r,0,'chars'))
  {
    die('Fehler aufgetreten. Bitte Startseite aufrufen und per F5 oder Klick auf Aktualisieren neu laden. Dann nochmal probieren!');
  }
  if(strtoupper($chars) != strtoupper(trim(($_POST['chars'] ?? ''))) && $usr['stat']<1000)
  {
    $sid = '';
    unset($usr);
    simple_message('Sicherungscode falsch abgetippt! Bitte nochmal probieren!');
    db_query('INSERT INTO logs SET type=\'badlogin\', payload=\'nick='.db_escape(($_REQUEST['nick'] ?? '')).', chars='.db_escape(($_REQUEST['chars'] ?? '')).'\';');
    exit;
  }
  
  if(count($_GET)<2 || $usr['bigacc']=='yes') {

  if($usr['locked']!='' && $usr['locked']!="no") {
    echo '<html><head><title>Sorry</title></head><body style="font-family:arial;text-align:center;vertical-align:middle;">
<br /><br /><br /><br />
<h1>Account gesperrt!</h1>
<b>Dieser Account wurde durch den Administrator des Spiels gesperrt!!</b>
<br /><br />Grund: '.$usr['locked'].'</body></html>';
    exit;
  }
  $sid=$server.create_sid();
  $sidfile='data/login/'.$usr['sid'].'.txt';
  if(file_exists($sidfile))
    @unlink($sidfile);
  elseif($usr['sid']!='')
    $notloggedout='&nlo=1';
  $usrid=$usr['id'];
  $pcid=db_result(db_query('SELECT id FROM pcs WHERE owner=\''.db_escape($usrid).'\' LIMIT 1'),0,'id');
  $sidkey=htn_sk_new($server,$usrid); // Session zusätzlich an ein Cookie binden
  write_session_data();

  $ip=GetIP();
  $ip2=$ip['ip'];
  $ip=($ip['proxy']=='' ? $ip['ip'] : $ip['ip'].' over '.$ip['proxy']);
  if(($_REQUEST['noipcheck'] ?? '')!='yes') {
    $noipcheck=$usr['noipcheck'];
  } else {
    $noipcheck='yes';
  }
  @db_query('INSERT INTO logins ( ip , usr_id , time ) VALUES ( \''.db_escape($ip2).'\', \''.db_escape($usrid).'\', \''.db_escape(time()).'\' );');
  db_query('UPDATE users SET sid=\''.db_escape($sid).'\', login_time=\''.db_escape(time()).'\', sid_ip=\''.db_escape($ip).'\', noipcheck=\''.db_escape($noipcheck).'\' WHERE id=\''.db_escape($usrid).'\' LIMIT 1;');
  if(is_noranKINGuser($usrid)===false) {
    $s='data/_server1/logins_'.htn_strftime('%Y%m%d').'.txt';
    file_put($s,((int)@file_get($s))+1);
  }
  header('Location: game.php?m=start&sid='.$sid.$notloggedout);

  } else {
    simple_message('Die Funktion des Direkt-LogIns &uuml;ber die Adresszeile steht ab sofort nur noch ExtendedAccount-Usern zur verf&uuml;gung.<br />Bitte log dich &uuml;ber die Startseite ein!','info');
  }

} else {
  simple_message('Benutzername unbekannt oder Passwort falsch!');
  db_query('INSERT INTO logs SET type=\'badlogin\', payload=\'nick='.db_escape(substr($usrname,0,40)).'\';');
}

} elseif($action=='logout') { # ------------------------- LOG OUT ------------------------
$sid=($_REQUEST['sid'] ?? '');
if(!preg_match('/^[a-z0-9]+$/i',(string)$sid)) $sid='invalid'; // sid wird in Dateipfaden verwendet
$fstr=@file_get('data/login/'.$sid.'.txt');
if($fstr!='') {
  $fstr=explode("\x0b",$fstr);
  $server=$fstr[0];
  // nur mit dem passenden Session-Cookie: eine geleakte URL darf niemanden ausloggen
  if(htn_sk_valid($server,$fstr[1] ?? 0,$fstr[3] ?? '')) {
    db_select_db(dbname($server));
    db_query('UPDATE users SET sid=\'\' WHERE id=\''.db_escape($fstr[1]).'\' AND sid=\''.db_escape($sid).'\'');
    unlink('data/login/'.$sid.'.txt');
    htn_sk_clear($server,$fstr[1]);
  }
}
if(($_GET['redir'] ?? '')=='forum') header('Location: http://forum.hackthenet.org/'); else header('Location: pub.php');
}

/* if(!headers_sent()) no_(1); */
} else 
{ 
	simple_message("Die aktuelle Runde ist beendet!"); 
	exit;
}
} else { simple_message("Du kannst dich nicht einloggen. Der Server ist bis am ". date("d.m.Y",$new_round_time)." um ". date("H:i",$new_round_time)." gesperrt."); }

?>
