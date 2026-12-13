<?php
if ( !defined('IN_HTN') )
{
  die('Hacking attempt');
}
// Wartungs Arbeiten
$grund="Im Moment wird am Server gearbeitet.
Bitte probiere es doch später noch einmal.";
if (file_exists('data/work.txt') && trim((string)file_get_contents('data/work.txt')) != '') $grund = file_get_contents('data/work.txt');
$error="";$ok="";$wartung="";

// Prüfen ob Formular versendet wurde
if (isset($_POST['submit']) && ($_POST['submit'] ?? '') == "Speichern")
{
 if (trim((string)($_POST['grund'] ?? ''))!=""){$grund=(string)$_POST['grund'];}
  else{$error.="Bitte das Feld Grund der Wartung Ausfüllen.<br>"; }
 if (($_POST['wartung'] ?? '')=="yes" || ($_POST['wartung'] ?? '')=="no"){$wartung=$_POST['wartung'];}
  else{$error.="Bitte Option Wartung Ein/Aus Auswählen.<br>"; }
 if ($error=="" && $wartung!="" )
 {
  //Wartung ein: data/work.txt enthält den Grund, der den Spielern angezeigt wird
  if ($wartung=="yes"){ file_put_contents('data/work.txt', $grund); }
  //Wartung aus
  if ($wartung=="no"){ @unlink('data/work.txt'); }
  $ok="Einstellung wurde gespeichert!(Wartung:".htmlspecialchars($wartung).")";
 }
}

?>
<div class="content" id="work">
 <p><?php echo $error . $ok; ?></p>
  <h2>Serverarbeiten / Wartungs Modus</h2>
  <p>Wartungsmodus ist im Moment <strong><?php echo file_exists('data/work.txt') ? 'an' : 'aus'; ?></strong>.</p>
  <form action="index.php?m=wart&amp;sid=<?php echo htmlspecialchars($sid); ?>" method="post" class="lock">
  <label>Grund der Wartung / Serverarbeiten</label><br>
  <textarea name="grund" rows="5" cols="45"><?php echo htmlspecialchars($grund); ?></textarea><br>
  <input type="radio" name="wartung" value="yes" />Einschalten
  <input type="radio" name="wartung" value="no" />Auschalten<br>
  <input type="submit" name="submit" value="Speichern" />
 </form>
  </div>
