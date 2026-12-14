<?php

define('IN_HTN',1);
include_once 'gres.php';

$notloggedout=''; # PHP 8: Variablen initialisieren

$ref=($_SERVER['HTTP_REFERER'] ?? '');
$refd=parse_url($ref);
$refhost=(is_array($refd) ? ($refd['host'] ?? '').(isset($refd['port']) ? ':'.$refd['port'] : '') : '');
if($ref!='' && strcasecmp($refhost, ($_SERVER['HTTP_HOST'] ?? ''))!=0 && count($_GET)<2) die('Rejected! Please don\'t use your own log in pages.');

$action=($_REQUEST['page'] ?? '');
if($action=='') $action=($_REQUEST['mode'] ?? '');
if($action=='') $action=($_REQUEST['action'] ?? '');
if($action=='') $action=($_REQUEST['a'] ?? '');
if($action=='') $action=($_REQUEST['m'] ?? '');

if($action=='login')
{
 
 # Eine abgebrochene Punkteberechnung darf das Spiel nicht dauerhaft sperren
 if(file_exists('data/calc-running.dat') && filemtime('data/calc-running.dat') < time()-20*60)
 {
  @unlink('data/calc-running.dat');
 }
 
 if((int)@file_get('data/calc-time.dat')<=time() || @file_get('data/calc-running.dat')=='yes' && ($_POST['bypass'] ?? '')!=1)
 {
  $pwd = htmlspecialchars((string)($_REQUEST['pwd'] ?? ''), ENT_QUOTES, 'UTF-8');
  $nick = htmlspecialchars((string)($_REQUEST['nick'] ?? ''), ENT_QUOTES, 'UTF-8');
  $server = (int)($_REQUEST['server'] ?? '');
  $save = htmlspecialchars((string)($_POST['save'] ?? ''), ENT_QUOTES, 'UTF-8');
  $key = htmlspecialchars((string)($_POST['key'] ?? ''), ENT_QUOTES, 'UTF-8');
  $chars = htmlspecialchars((string)($_POST['chars'] ?? ''), ENT_QUOTES, 'UTF-8');
  $ipcheck = htmlspecialchars((string)($_REQUEST['noipcheck'] ?? ''), ENT_QUOTES, 'UTF-8');
  $stat=@file_get('data/calc-stat.dat');
  echo '<html>
  <head>
  <title>Sorry</title></head><body style="font-family:arial;text-align:center;vertical-align:middle;">
  <h1>Sorry</h1>
  <b>Der Server ist im Moment mit der Kalkulation der Punktest&auml;nde besch&auml;ftigt!</b>
  <br /><br />Aktueller Status: <tt>'.$stat.'</tt>
  <br /><br />
  <form action="login.php?a=login" method="post">
  <input type="hidden" value="1" name="bypass" />
  <input type="hidden" value="'.$nick.'" name="nick" />
  <input type="hidden" value="'.$pwd.'" name="pwd" />
  <input type="hidden" value="'.$server.'" name="server" />
  <input type="hidden" value="'.$save.'" name="save" />
  <input type="hidden" value="'.$key.'" name="key" />
  <input type="hidden" value="'.$chars.'" name="chars" />
  <input type="hidden" value="'.$ipcheck.'" name="noipcheck" />
  <input type="submit" value="Ignorieren" />
  </form>
  </body></html>';
  if(@file_get('data/calc-running.dat')=='') include('calc_points.php');
  exit;
 }
 
 $pwd=(string)($_POST['pwd'] ?? ($_GET['pwd'] ?? ''));
 $usrname=trim((string)($_REQUEST['nick'] ?? ''));
 $server=(int)($_REQUEST['server'] ?? '');
 if($server!=1 && $server!=2)
 {
  simple_message('Falsche Server-Angabe!');
  exit;
 }
 
 // "Login speichern" merkt sich nur noch Server und Nickname, nie das Passwort.
 if(($_POST['save'] ?? '')=='yes') 
 {
  setcookie('htnLoginData5', $server.'|'.$usrname, ['expires'=>time()+365*24*60*60, 'httponly'=>true, 'samesite'=>'Lax']);
 }
 else
 {
  setcookie('htnLoginData5', '', ['expires'=>time()-3600]);
 }
 setcookie('htnLoginData4', '', ['expires'=>time()-3600]); # alter Cookie mit Passwort-Hash
 
 db_select(dbname($server));
 
 $r=false;
 $cand=db_query('SELECT * FROM users WHERE name=\''.db_escape($usrname).'\' LIMIT 1;');
 if(db_num_rows($cand) == 1)
 {
  $cand_usr=db_fetch_assoc($cand);
  if(!htn_password_check($pwd, $cand_usr['password'], (int)$cand_usr['id']))
  {
    simple_message('Passwort für diesen Account falsch!');
    db_query('INSERT INTO logs SET type=\'badlogin\', usr_id=\'' . (int)$cand_usr['id'] . '\', payload=\'ip='.db_escape(($_SERVER["REMOTE_ADDR"] ?? '')).'\';');
    exit;
  }
  $r=db_query('SELECT * FROM users WHERE id=\''.(int)$cand_usr['id'].'\' LIMIT 1;');
 }
 
 if(@db_num_rows($r) == 1)
 {
  $usr = db_fetch_assoc($r);
  
  if($server == $t_limit_server && time() < $ts_server_start && $usr['stat'] != 1000)
  {
   simple_message('Server '.$t_limit_server.' startet erst '.nicetime($ts_server_start).'!');
   exit;
  }
  
  if(count($_GET)<2 || $usr['bigacc']=='yes') 
  {
   
   if($usr['locked']=='yes' && ($usr['locked_till']>time() || $usr['locked_till']==0))
   {
    if($usr['locked_till']==0) $time='auf unbegrenzte Zeit'; else $time=' bis '.nicetime($usr['locked_till']);
    echo '<html><head><title>Sorry</title></head><body style="font-family:arial;text-align:center;vertical-align:middle;">
    <br /><br /><br /><br />
    <h1>Account gesperrt!</h1>
    <b>Dieser Account wurde durch den Spiel-Administrator <em>'.htmlspecialchars($usr['locked_by']).'</em> '.$time.' gesperrt!</b>
    <br /><br />Der Grund dafür ist: <em>'.htmlspecialchars($usr['locked_reason']).'</em><br />Bei Fragen, Beschwerden und wenn
    du die genauen Gr&uuml;nde wissen willst, schick eine Email an <a href="mailto:'.$admin_email.'?subject='.urlencode('Sperrung des Accounts '.$usr['name']).'">'.$admin_email.'</a>!
    </body></html>';
    exit;
   }
   $sid=$server.bin2hex(random_bytes(16)); # kryptographisch sichere Session-ID
   if($usr['sid']!='')
   {
    $notloggedout='&nlo=1'; 
   }
   $usrid=$usr['id'];
   
   $p = strpos($usr['pcs'],',');
   if($p > 0)
   {
    $pcid = (int)substr($usr['pcs'], 0, $p);
   }
   else
   {
    $pcid = (int)$usr['pcs'];
   }
   #$pcid=mysql_result(db_query('SELECT id FROM pcs WHERE owner=\''.$usrid.'\' LIMIT 1'),'id');
   #write_session_data();
   
   $ip=GetIP();
   $ip2=$ip['ip'];
   $ip=($ip['proxy']=='' ? $ip['ip'] : $ip['ip'].' over '.$ip['proxy']);
   if(($_REQUEST['noipcheck'] ?? '')!='yes') 
   {
    $noipcheck=$usr['noipcheck'];
   }
   else 
   {
    $ip='noip';
    $noipcheck='yes';
   }
   @db_query('INSERT INTO logins ( ip, usr_id, time, user_agent ) VALUES ( \''.db_escape($ip2).'\', \''.$usrid.'\', \''.db_escape(time()).'\', \''.db_escape(($_SERVER['HTTP_USER_AGENT'] ?? '')).'\' );');
   $sid_key=htn_session_cookie_issue($usrid);
   db_query('UPDATE users SET sid=\''.db_escape($sid).'\', sid_key=\''.db_escape($sid_key).'\', login_time=\''.time().'\', sid_ip=\''.db_escape($ip).'\', noipcheck=\''.$noipcheck.'\', last_verified=0, sid_pc=' . $pcid . ', sid_lastcall=' . time() . ' WHERE id=\''.$usrid.'\' LIMIT 1;');
   if(is_noranKINGuser($usrid)===false) 
   {
    $s='data/_server'.$server.'/logins_'.htn_strftime('%x').'.txt';
    file_put($s,((int)@file_get($s))+1);
   }
   header('Location: game.php?m=start&sid='.$sid.$notloggedout);
   
  }
  else 
  {
   simple_message('Die Funktion des Direkt-LogIns &uuml;ber die Adresszeile steht ab sofort nur noch ExtendedAccount-Usern zur verf&uuml;gung.<br />Bitte log dich &uuml;ber die Startseite ein!','info');
  }
  
 }
 else 
 {
  simple_message('Benutzername unbekannt! Stelle sicher dass du deinen Account aktiviert hast!');
 }
 
}
elseif($action=='logout') 
{
 # ------------------------- LOG OUT ------------------------
 $sid = ($_REQUEST['sid'] ?? '');
 if(!preg_match('/^[a-z0-9]+$/i',(string)$sid)) $sid='invalid'; // sid wird in Dateipfaden verwendet

 $ip = GetIP();
 $ip = ($ip['proxy']=='' ? $ip['ip'] : $ip['ip'].' over '.$ip['proxy']);
 
  $usr = false;
  if(preg_match('/^[a-z0-9]{2,64}$/i', (string)$sid))
  {
   $server = (int)$sid[0];
   db_select(dbname($server));
   $usr = getuser($sid, 'sid');
  }
  if($usr !== false)
  {
   if($usr['sid_ip']!=$ip && $usr['sid_ip']!='noip')
   {
    exit;
   }
   if(!htn_session_cookie_valid($usr['id'], $usr['sid_key'] ?? ''))
   {
    header('Location: pub.php');
    exit;
   }
   htn_session_cookie_clear($usr['id']);
   db_query('UPDATE users SET sid=\'\', sid_key=\'\', sid_lastcall=0 WHERE id=\'' . (int)$usr['id'] . '\' AND sid=\'' . db_escape($sid) . '\'');
  }
 if(($_GET['redir'] ?? '') == 'forum') 
 {
  header('Location: http://forum.hackthenet.org/'); 
 }
 else 
 {
  header('Location: pub.php'); 
 }
 
}

?>