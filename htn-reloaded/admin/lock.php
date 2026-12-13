<?php
if ( !defined('IN_HTN') )
{
  die('Hacking attempt');
}
// User Sperren
$error="";$ok="";$grund="";$locktime="";$adminname=$usr['name'];$lock='yes';$username='';
// Daten Abfragen wenn Formular abgeschickt wurde
if (isset($_POST['submit']) && ($_POST['submit'] ?? '') == "Abschicken")
{
 if (trim((string)($_POST['adminname'] ?? ''))!=""){$adminname=trim((string)$_POST['adminname']);}
  else{$error.="Bitte das Feld Gesperrt von Ausfüllen.<br>";}
 if (trim((string)($_POST['username'] ?? ''))!=""){$username=trim((string)$_POST['username']);}
  else{$error.="Bitte das Feld User Name Ausfüllen.<br>";}
 if (($_POST['locktime'] ?? '')!=""){
   // Angabe in Stunden, 0 = unbegrenzt
   $hours=(float)$_POST['locktime'];
   $locktime=($hours>0 ? time()+(int)($hours*60*60) : 0);
 }
  else{$error.="Bitte das Feld Dauer der Sperrung Ausfüllen.<br>Angaben in Stunden. 0 für Endlose Sperrung<br>";}
 if (trim((string)($_POST['grund'] ?? ''))!=""){$grund=trim((string)$_POST['grund']);}
  else{$error.="Bitte das Feld Grund der Gesperrt Ausfüllen.<br>"; }
 $lock=(($_POST['lock'] ?? '')=='no' ? 'no' : 'yes');

 if ($lock=="no" && $username!=""){$error="";$locktime=0;}
 if ($error=="")
 { // Daten in die Db Schreiben
  if (!getuser($username, 'name')) {
   $error="Diesen Benutzer gibt es nicht!";
  } else {
   db_query("UPDATE users SET locked='".$lock."',locked_till='".(int)$locktime."',locked_by='".db_escape($adminname)."'
  ,locked_reason='".db_escape($grund)."'
  WHERE name='".db_escape($username)."'");
   $ok="Daten wurden gespeichert!";
  }
 }
}


?>
<div class="content" id="work">
 <p><?php echo $error . htmlspecialchars($ok); ?></p>
 <h3>User Sperren / Sperrung Aufheben</h3>

 <form action="index.php?m=lock&amp;sid=<?php echo htmlspecialchars($sid); ?>" method="post" class="lock">
  <label>Gesperrt von</label>
  <input name="adminname" size="15" value="<?php echo htmlspecialchars($adminname); ?>" maxlength="60"><br>
  <label class="lock">User Name</label>
  <input name="username" size="15" maxlength="60">
  <label>Dauer der Sperrung</label>
  <input name="locktime" size="5" maxlength="60"><br>
  <label>Grund der Sperrung</label><br>
  <textarea name="grund" rows="5" cols="45"><?php echo htmlspecialchars($grund); ?></textarea><br>
  <input type="radio" name="lock" value="yes" checked>Sperren
  <input type="radio" name="lock" value="no">Aufheben<br>
  <input type="reset" value="Löschen">
  <input type="submit" name="submit" value="Abschicken">
 </form>

</div>
