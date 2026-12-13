<?php

define('IN_HTN',1);
include 'gres.php';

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

db_select(dbname($server));
$DATADIR = 'data/_server'.$server;

$usr = db_query('SELECT id,verifyimg FROM users WHERE sid=\''.db_escape($sid).'\' LIMIT 1');
if( db_num_rows($usr) != 1 )
{
  die('Session-ID unbekannt!');
}
$usr = db_fetch_assoc($usr);
if (!htn_sk_check($server, $usr['id']))
{
  die('Session-ID unbekannt!');
}

if(($_GET['a'] ?? '') == 'submit')
{
  $r = db_query('SELECT `chars` FROM `verifyimgs` WHERE `id`=' . (int)$usr['verifyimg'] . ' LIMIT 1');
  $chars = db_result($r, 0, 'chars');
  
  if((int)$usr['verifyimg'] == 0 || $chars === false || strtoupper((string)$chars) != strtoupper(trim((string)($_POST['chars'] ?? ''))))
  {
    simple_message('Sicherungscode falsch abgetippt! Bitte nochmal probieren!');
    exit;
  }
  
  db_query('UPDATE users SET last_verified='.time().', verifyimg=0 WHERE id='.$usr['id'].' LIMIT 1;');
  
  // kein offener Redirect: immer zurueck ins Spiel
  $ref='game.php?m=start&sid='.$sid;
  header('Location: '.$ref);
}
elseif(($_GET['a'] ?? '') == 'image')
{
  header('Content-Type: image/png');
  $img = $DATADIR . '/verifyimgs/' . (int)$usr['verifyimg'] . '.png';
  if (is_file($img)) readfile($img); else http_response_code(404);
}

?>