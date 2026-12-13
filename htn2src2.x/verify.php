<?php

define('IN_HTN',1);
include_once 'gres.php';
include_once 'captchares.php';

if(isset($_GET['sid'])) 
{
  $sid=($_GET['sid'] ?? '');
}
else 
{
  $sid=($_POST['sid'] ?? '');
}
if(!preg_match('/^[a-z0-9]+$/i',(string)$sid)) $sid='invalid'; // sid wird in Dateipfaden verwendet

if(preg_match("/^[a-z0-9]+$/i",$sid) == false || $sid == '') exit;

$server = (int)$sid[0];
if($server < 1) exit;

db_select(dbname($server));
$DATADIR = 'data/_server'.$server;

$usr = db_query('SELECT id,verifyimg,sid_key FROM users WHERE sid=\''.db_escape($sid).'\' LIMIT 1');
if( db_num_rows($usr) != 1 )
{
  die('Session-ID unbekannt!');
}
$usr = db_fetch_assoc($usr);
if(!htn_session_cookie_valid($usr['id'], $usr['sid_key']))
{
  die('Session-ID unbekannt!');
}

if(($_GET['a'] ?? '') == 'submit')
{
  $chars = ((int)$usr['verifyimg'] > 0 ? htn_captcha_code($usr['verifyimg']) : '');
  
  if($chars == '' || strtoupper($chars) != strtoupper(trim((string)($_POST['chars'] ?? ''))))
  {
    simple_message('Sicherungscode falsch abgetippt! Bitte nochmal probieren!');
    exit;
  }
  
  db_query('UPDATE users SET last_verified='.time().', verifyimg=0 WHERE id='.$usr['id'].' LIMIT 1;');
  
  # Zurück zur Seite, auf der die Bestätigung angefordert wurde (nur relative Ziele)
  $ref=(string)($_POST['ref'] ?? '');
  if($ref=='' || !preg_match('~^[a-z]+\.php\?[^\r\n]*$~i', $ref)) $ref='game.php?m=start&sid='.$sid;
  header('Location: '.$ref);
}
elseif(($_GET['a'] ?? '') == 'image')
{
  header('Content-Type: image/png');
  header('Cache-Control: no-store');
  echo htn_captcha_png(htn_captcha_code($usr['verifyimg']));
}

?>