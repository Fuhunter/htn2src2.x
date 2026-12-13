<?php
# Wird nur von user.php?a=acp eingebunden, nie direkt aufgerufen
if(!defined('IN_HTN') || !isset($usr['stat']) || $usr['stat']<1000) die('Hacking attempt');
if ($usr['stat']<1000) 

{

	simple_message('Wir wollen doch nicht hacken?!?');

	exit;

}
$do=(string)($_REQUEST['log'] ?? '');

switch($do) 
{
case '':
echo '<div class="content" id="register">
  <h2>Logauswertung</h2>
  <div id="subnet">';
 
  echo '<h4>Logauswertung von HackTheNet</h4>';
   echo'
   <table width="50%">
   <tr>
        <th colspan="2">Logarten</th>
   </tr>
   <tr>
      <th>IP</th><td><a href="user.php?a=acp&amp;do=logs&amp;log=ip&amp;sid='.$sid.'">HIER</a></td>
   </tr>
   <tr>
      <th>Badlogins</th><td><a href="user.php?a=acp&amp;do=logs&amp;log=badlogin&amp;sid='.$sid.'">HIER</a></td>
   </tr>
   <tr>
      <th>Gelöschte Cluster & User</th><td><a href="user.php?a=acp&amp;do=logs&amp;log=deluser&amp;sid='.$sid.'">HIER</a></td>
   </tr>
   </table>
   <br><br>';
break;
case 'ip':
echo '<div class="content" id="register">
  <h2>Logauswertung</h2>
  <div id="subnet">';
 
  echo '<h4>Logauswertung von HackTheNet</h4>';
   echo'
   <table width="50%">
   <tr>
        <th colspan="2">IP-Log</th>
   </tr>';
  # IPs, die von mehreren Accounts benutzt wurden
  $sql['logs']=db_query('SELECT l.ip, GROUP_CONCAT(DISTINCT u.name ORDER BY u.name SEPARATOR \', \') AS names, COUNT(DISTINCT l.usr_id) AS cnt FROM logins l LEFT JOIN users u ON u.id=l.usr_id GROUP BY l.ip HAVING cnt > 1');
  while($logs = db_fetch_array($sql['logs'])) {
  echo '<tr>
      <th>IP ('.htmlspecialchars($logs['ip']).') genutzt von:</th><td>'.htmlspecialchars((string)$logs['names']).'</td>
  </tr>';
  }
   echo '
   </table>
   <br><br>';
break;
case 'badlogin':
break;
case 'deluser':
break;
}

?>