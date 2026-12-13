<html>
<head>
<meta charset="UTF-8">
<link rel="stylesheet" type="text/css" href="styles/crystal/style.css" />
</head>
<body style="margin:0; padding:0;">
<?php
// Kleines Login-Formular zum Einbinden (z.B. per iframe) in andere Seiten.
define('IN_HTN', 1);
include_once 'config.php';
include_once 'dbres.php';

if (!$htnlan_installed || !htn_db_open()) {
  echo '<p>HTN.LAN ist im Moment nicht erreichbar.</p></body></html>';
  exit;
}

function lf_file_get($filename) {
  $s = @file_get_contents($filename);
  return $s === false ? '' : $s;
}

function lf_online_user_cnt($server) {
  $cnt=0;
  $h=@opendir('data/login');
  if(!$h) return 0;
  while(($fn=readdir($h))!==false) {
    if(is_file('data/login/'.$fn) && substr($fn,0,1)==$server && substr_count($fn,'lock')==0) $cnt++;
  }
  closedir($h);
  return $cnt;
}

$r=db_raw_query('SELECT `key` FROM `verify_imgs` ORDER BY RAND() LIMIT 1');
$key=htmlspecialchars((string)db_result($r,0,'key'));
?>

<div id="public-login" style="margin:0; padding:0;"><h3 style="margin:0; padding:0; padding-left:50px; padding-top:10px;">Log In für HTN.LAN</h3>
<?php
if (file_exists("./data/newround.txt"))
{
	$new_round_time = (int)lf_file_get("./data/newround.txt");
	if ($new_round_time > time())
	{
		echo "<p style='margin:0; padding:0;' ><b>Der Server ist zurzeit gesperrt, ab dem ". date("d.m.Y",$new_round_time)." um ". date("H:i",$new_round_time)." (Serverzeit) ist er freigegeben, du kannst dich allerdings schon registrieren!</b></p>";
	}
}
$gcnt=lf_online_user_cnt(1);
?>

<form action="login.php?a=login" method="post" target="_blank">
<table style="margin:0; padding:0;">
<tr><th>Spieler Online:</th><td><?=$gcnt?></td></tr>
<tr><th>Nickname:</th><td><input name="nick" maxlength="20" /></td></tr>
<tr><th>Passwort:</th><td><input type="password" name="pwd" /></td></tr>
<tr><th><img src="verifyimgs/<?=$key?>.png" width="100" height="50" /></th>
<td><input type="text" maxlength="3" size="10" name="chars" /><input type="hidden" name="key" value="<?=$key?>"/></td></tr>
<tr><td colspan="2"><input type="hidden" name="server" value="1" /><input type="submit" value="Enter" /></form></td></tr>
<tr><td colspan="2"><form action="pub.php?d=newpwd" method="post" target="_blank"><input type="submit" value="Passwort vergessen" /></form></td></tr>
<tr><td colspan="2"><form action="pub.php?a=register" method="post" target="_blank"><input type="submit" value="Registrieren" /></form></td></tr>
</table>
</div>
</body>
</html>
