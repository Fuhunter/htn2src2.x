<?php
if ( !defined('IN_HTN') )
{
  die('Hacking attempt');
}
//Einstellungen / Optionen
$error="";$ok="";
$dbpdo = new Dbpdo();
$db = $dbpdo->get_db();
/*
$name['update_int'];
$name['min_attack_def'];
$name['min_incative'];
$name['max_members'];
MAX_USERS_PER_SERVER
SID_ONLINE_TIMEOUT
$name['re_install'];
*/
// Umrechnen in Std
$name['remote_hijack']=($name['remote_hijack']/60/60);

// Einstellung in der Tabelle `setting` speichern (anlegen, falls es sie noch nicht gibt)
function htn_save_setting($db, $key, $value)
{
  $stmt=$db->prepare("SELECT setting_id FROM setting WHERE name=:name");
  $stmt->execute(array(':name'=>$key));
  if ($stmt->fetch())
    $stmt=$db->prepare("UPDATE setting SET value=:value WHERE name=:name");
  else
    $stmt=$db->prepare("INSERT INTO setting SET value=:value, name=:name");
  $stmt->execute(array(':name'=>$key, ':value'=>(string)$value));
}

// Prüfen ob Formular versendet wurde
if (isset($_POST['submit']) && ($_POST['submit'] ?? '') == "Speichern")
{
 $fields = array('pc'=>'Maximale Anzahl der Pc pro Spieler', 'cluster'=>'Maximale Members pro Cluster',
   'remote'=>'Remote Hijack Intervale', 'server'=>'Server Limit', 'online'=>'Online Time');
 foreach ($fields as $f => $label) {
   if (!preg_match('/^[0-9]+([.,][0-9]+)?$/', trim((string)($_POST[$f] ?? '')))) $error.="Bitte das Feld ".$label." mit einer Zahl Ausfüllen.<br>";
 }
 $style=(string)($_POST['style'] ?? '');
 if (!isset($stylesheets[$style])) $error.="Bitte Option Standard Layout Ausfüllen.<br>";
 $install=(($_POST['install'] ?? 'true')=='' ? '' : 'true');
 $ircserver=trim((string)($_POST['ircserver'] ?? ''));
 if ($ircserver!='' && !preg_match('/^[a-z0-9.-]+$/i', $ircserver)) $error.="Bitte einen gültigen IRC-Server Eintragen.<br>";

 if ($error=="")
 {
  htn_save_setting($db, 'max_pc', (int)$_POST['pc']);
  htn_save_setting($db, 'max_members', (int)$_POST['cluster']);
  htn_save_setting($db, 'remote_hijack', (int)round((float)str_replace(',', '.', $_POST['remote'])*60*60));
  htn_save_setting($db, 'server_limit', (int)$_POST['server']);
  htn_save_setting($db, 'online_time', (int)$_POST['online']);
  htn_save_setting($db, 'default_style', $style);
  htn_save_setting($db, 're_install', $install);
  htn_save_setting($db, 'irc_server', $ircserver);

  $ok="Einstellungen wurden gespeichert!";
  //Daten Aktualisieren
  $sql="SELECT name,value From setting";
  $stmt=$db->prepare($sql);
  $stmt->execute();
  while (($row = $stmt->fetch(PDO::FETCH_OBJ)))
  {
   $name[$row->name]=$row->value;
  }
  $name['remote_hijack']=($name['remote_hijack']/60/60);
 }

}

?>
<div class="content" id="work">
 <p><?php echo $error . $ok; ?></p>  
 <h3>Einstellung / Option</h3>

 <FORM action="index.php?m=opt&amp;sid=<?php echo htmlspecialchars($sid); ?>" method="post" class="lock"> 
  <label class="option">Maximale Anzahl der Pc pro Spieler</label>
  <INPUT name="pc" size="1" value="<?php if (isset($name['max_pc'])){echo htmlspecialchars((string)$name['max_pc']);}?>"maxlength="60">
  <label class="rechts">Standard Layout</label>
  <select name="style">
   <option value="standard" <?php  if (isset($name['default_style']) && $name['default_style']=="standard"){echo"selected";}?> >standard</option>
   <option value="crystal" <?php  if (isset($name['default_style']) && $name['default_style']=="crystal"){echo"selected";}?>>crystal</option>
   <option value="konsole" <?php  if (isset($name['default_style']) && $name['default_style']=="konsole"){echo"selected";}?>>konsole</option>
   <option value="anti-ie" <?php  if (isset($name['default_style']) && $name['default_style']=="anti-ie"){echo"selected";}?>>anti-ie</option>
   <option value="modern" <?php  if (isset($name['default_style']) && $name['default_style']=="modern"){echo"selected";}?>>modern</option>
  </select>
  <br>
  <label class="option">Maximale Members pro Cluster</label>
  <INPUT name="cluster" size="1" value="<?php if (isset($name['max_members'])){echo htmlspecialchars((string)$name['max_members']);}?>" maxlength="60"><br>
  <label class="option">Remote Hijack Intervale (Std)</label>
  <INPUT name="remote" size="1" value="<?php if (isset($name['remote_hijack'])){echo htmlspecialchars((string)$name['remote_hijack']);}?>"maxlength="60"><br>
  <label class="option">Maximale Spieler Pro Server</label>
  <INPUT name="server" size="1" value="<?php if (isset($name['server_limit'])){echo htmlspecialchars((string)$name['server_limit']);}?>"><br>
  <label class="option">Maximale Spieler Login dauer</label>
  <INPUT name="online" size="1" value="<?php if (isset($name['online_time'])){echo htmlspecialchars((string)$name['online_time']);}?>"><br>
  <br>
  <label class="rechts">Neu Installieren?</label>
  <select name="install">
   <option value="true" <?php  if (isset($name['re_install']) && $name['re_install']=="true"){echo"selected";}?> >Nein</option>
   <option value="" <?php  if (isset($name['re_install']) && $name['re_install']==""){echo"selected";}?>>Ja</option>
  </select>
  <br>
	<h3>IRC</h3>
	<label class="option">Server:</label>
	<INPUT name="ircserver" size="30" value="<?php if (isset($name['irc_server'])){echo htmlspecialchars((string)$name['irc_server']);}?>"><br>
	<br>
  <INPUT type="submit" name="submit" value="Speichern">
 </FORM>

</div>