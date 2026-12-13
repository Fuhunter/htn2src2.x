<?php
# Wird nur von user.php?a=acp eingebunden, nie direkt aufgerufen
if(!defined('IN_HTN') || !isset($usr['stat']) || $usr['stat']<1000) die('Hacking attempt');

# System Message coded by BODY-SNATCHER

if ($usr['stat']<1000) 

{

	simple_message('Wir wollen doch nicht hacken?!?');

	exit;

}


db_select_db(dbname($server));


if (($_POST['new'] ?? '') == "1") {

$sql = db_query('SELECT id FROM `users` ');
while($row = db_fetch_array($sql)) {
db_query("INSERT INTO sysmsgs(user, time, text, xread) values ('".(int)$row['id']."', '".time()."', '".db_escape(($_POST['text'] ?? ''))."', 'no')");
$result=db_query('SELECT mail FROM mails WHERE user=\''.$row['id'].'\' AND box=\'in\' AND xread=\'no\'');
$anz=db_num_rows($result);
$result=db_query('SELECT msg FROM sysmsgs WHERE user=\''.$row['id'].'\' AND xread=\'no\'');
$anz2=db_num_rows($result);
db_query('UPDATE users SET newmail=\''.($anz+$anz2).'\' WHERE id=\''.(int)$row['id'].'\';');
}
echo '<div class="ok"><h3>Aktion ausgef&uuml;hrt</h3><p>Die Systemnachricht wurde an alle Spieler verschickt.</p></div>';

}




echo '
<div class="content" id="messages">
<h2>Systemmessage</h2>
<div id="messages-compose">
<h3>Mail verfassen</h3>
<form action="user.php?a=acp&amp;do=sysmsg&amp;sid='.$sid.'" method="post">
<input type="hidden" name="new" value="1">
<table>
<tr id="messages-compose-recipient">
<th>Empf&auml;nger:</th>

<td>Alle User</td>
</tr>
<tr id="messages-compose-text">
<th>Text:</th>
<td><textarea name="text" rows="5" cols="50"></textarea></td>
</tr>
<tr id="messages-compose-confirm">
<td colspan="2"><input type="submit" value="Absenden" /></td>
</tr>
</table>

</form>
</div>
</div>
';

?>