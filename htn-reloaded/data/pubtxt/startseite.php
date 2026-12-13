<div class="content" id="public"><h2>Willkommen bei HackTheNet</h2>  
                                                        
<?php

include_once('./config.php');
$langl = new lang; 

$langl->includeLang('de', 'data/pubtxt/startseite');

$usrname = ''; $pwd = ''; $sv = '';
// Gespeicherter Login: nur Server und Nickname (das Passwort wird nicht mehr im Cookie gespeichert)
if(substr_count((string)($_COOKIE['htnLoginData5'] ?? ''),'|')==1)
{
  list($server,$cnick) = explode('|',(string)$_COOKIE['htnLoginData5']);
  $usrname = 'value="'.htmlspecialchars($cnick, ENT_QUOTES, 'UTF-8').'" ';
  $sv = 'checked="checked" ';
}
echo $notif;

?>

<div id="public-login"><h3><?php echo $lang['login']?></h3>
<form action="login.php?a=login" method="post">
<input type="hidden" name="server" value="1" />
<table>
<tr><th><?php echo $lang['name']?></th><td><input name="nick" maxlength="20" <?php echo $usrname?>/></td></tr>
<tr><th><?php echo $lang['pass']?></th><td><input type="password" name="pwd" <?php echo $pwd?>/></td></tr>
<th>Erweitert:</th><td><input type="checkbox" name="save" value="yes" <?php echo $sv?>/> Login speichern<br />
<input type="checkbox" name="noipcheck" value="yes" /> <?php echo $lang['kip']?><br /><?php echo $lang['ne']?></td></tr>
<tr><th colspan="2" style="text-align:right;"><input type="submit" value="  <?php echo $lang['enter']?>  " /></th></tr>
</table>
</form>
</div>

<div id="public-statistic"><h3><?php echo $lang['stat']?></h3><p>
<?php

$get = new get();

$cnt1=$get->Get_OnlineUserCnt(1);
echo $lang['stati1'].$cnt1.'<br />'.LF;
?></p><p><a href="pub.php?d=stats"><?php echo $lang['astat']?></a></p></div>

<div class="info"><h3><?php echo $lang['anews']?></h3><p>
<?php

$get = new get();
$game = new game();

$c = $get->get_news();
if ($c)
  echo $game->infobox(nl2br((string)$c['titel']), 'info', nl2br((string)$c['news']), 'id');
?>
</p>
</div>

<div id="team-kings">
<h3><?php echo $lang['imp']?></h3>
<p><?php echo $lang['qc']?><a href="http://www.hackthenet.org/">www.hackthenet.org</a><?php echo $lang['qc2']?></p>
</div>