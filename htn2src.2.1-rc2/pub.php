<?php

define('IN_HTN', 1);
$starttime = microtime(true);
include_once('gres.php');
include_once('layout.php');
$msg = '';

define('REG_CODE_LEN', 24);

$action = ($_REQUEST['page'] ?? '');
if($action=='') $action = ($_REQUEST['mode'] ?? '');
if($action=='') $action = ($_REQUEST['action'] ?? '');
if($action=='') $action = ($_REQUEST['a'] ?? '');
if($action=='') $action = ($_REQUEST['m'] ?? '');
if($action=='') $action = ($_REQUEST['d'] ?? '');

function showdoc($te,$fn) 
{
  $x='';
  if($te!='') $x=' - '.$te;
  createlayout_top('HackTheNet'.$x);
  $x='data/pubtxt/'.$fn;
  if(file_exists($x.'.txt'))
  readfile($x.'.txt');
  else @include($x.'.php');
  createlayout_bottom();
}

switch($action) 
{
  
  case 'faq': showdoc('FAQ','faq'); break;
  case 'credits': showdoc('Team','credits'); break;
  case 'newpwd': showdoc('Neues Passwort anfordern','newpwd'); break;
  case 'rules': showdoc('Regeln','rules'); break;
  case 'impressum': $javascript='<meta name="robots" content="noindex,nofollow">'; showdoc('Impressum','impressum'); break;
  
  case 'register':
  
  #simple_message('Im Moment ist keine Registrierung mehr möglich.');
  #exit;
  
  createlayout_top('HackTheNet - Account anlegen');
  echo '<div class="content" id="register">
  <h2>Registrieren</h2>
  ';
  if ($notif=='') 
  {
    echo '<div class="important">'.LF;
    echo '<h3>Wichtig!</h3>'.LF;
    echo '<p>Jeder User verpflichtet sich, die <a href="pub.php?d=rules">Regeln</a> einzuhalten.<br />'.LF.'Verst&ouml;&szlig;e gegen die Regeln f&uuml;hren zum Ausschluss vom Spiel!</p>'.LF;
    echo '</div>'.LF;
  }
  
  echo $notif.'
  
  <div id="register-step1">
  <h3>Schritt 1: Zugangsdaten und Server</h3>
  <form action="pub.php?a=regsubmit" method="post">
  <table>
  <tr><th>Server:</th><td>
  <input type="radio" name="server" value="1" checked="checked" /> Server 1<br />
  </td></tr>
  <tr>
  <th>Gew&uuml;nschter NickName:</th>
  <td><input name="nick" id="_nick" maxlength="20" /></td>
  </tr>
  <tr>
  <th>Deine Email-Adresse:</th>
  <td><input name="email" id="_email" maxlength="50" /><br />
  Nur wenn eine korrekte Email-Adresse angegeben wurde, kann der Account aktiviert werden!</td>
  </tr>
  <tr><th>Land für deinen PC:</th><td><select name="country">
  ';
  include('data/static/country_data.inc.php');
  foreach($countrys as $c)
  {
    echo "<option value=\"$c[id]\">$c[name] (10.47.$c[subnet].x)</option>";
  }
  echo '
  </select></td></tr>
  <tr>
  <td colspan="2" align="right">
  <input type="submit" value="Abschicken" /></td>
  </tr>
  </table>
  </form>
  </div>
  </div>
  ';
  createlayout_bottom();
  
  break;
  
  case 'regsubmit': // ----------------------- RegSubmit --------------------------
  
  $email=trim(($_POST['email'] ?? ''));
  $nick=trim(($_POST['nick'] ?? ''));
  $server=(int)($_POST['server'] ?? '');
  $country=trim(($_POST['country'] ?? ''));
  
  
  if($server<1 || $server>2) $server=1;
  db_select(dbname($server));
  
  $extacc = 'yes';
  
  $info = gettableinfo('users',dbname($server));
  if($info['Rows'] >= MAX_USERS_PER_SERVER)
  {
    simple_message('Dieser Server ist voll!');
    exit;
  }
  $e = false;
  
  $badwords='admin|king|multi|cheat|fuck|fick|sex|porn|penis|vagina|arsch|hitler|himmler|goebbels|göbbels|hure|nutte|fotze|bitch|schlampe';
  # nein, king ist kein böses, sondern ein reserviertes wort ^^
  $nickzeichen='abcdefghijklmnopqrstuvwxyzäüöABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÜß0123456789_-:@.!=?$%/&';
  function checknick($nick) 
  {
    global $STYLESHEET, $REMOTE_FILES_DIR, $DATADIR, $nickzeichen;
    $b=true;
    $len=strlen($nick);
    for($i=0;$i<$len;$i++) 
    {
      $zz=substr($nick,$i,1);
      if(strstr($nickzeichen,(string)$zz)==false) 
      {
        $b=false; break;
      }
    }
    $x=preg_replace('#[-_:@.!=?$%&/0-9]#','',$nick);
    if(trim($x)=='') $b=false;
    return $b;
  }
  
  if($nick!='') 
  {
    if(getuser($email,'email')!==false) 
    {
      $e=true; $msg.='Ein Benutzer mit dieser Emailadresse existiert bereits!<br />'; 
    }
    if(getuser($nick,'name')!==false) 
    {
      $e=true; $msg.='Ein Benutzer mit diesem Nicknamen existiert bereits!<br />'; 
    }
    if(checknick($nick)==false) 
    {
      $e=true; $msg.='Der Nickname darf NUR die Zeichen <i>'.$nickzeichen.'</i> enthalten. Au&szlig;erdem darf er nicht nur aus Sonderzeichen bestehen.<br />'; 
    }
    if(strlen($nick)<3 | strlen($nick)>20) 
    {
      $e=true; $msg.='Der Nickname muss zwischen 3 und 20 Zeichen lang sein.<br />'; 
    }
    $x=preg_replace('#[-_:@.!=?$%&/0-9]#','',$nick);
    if(preg_match('/('.$badwords.')/iu',$x)) 
    {
      $e=true; $msg.='Der Nickname darf bestimmte W&ouml;rter nicht enthalten.<br />'; 
    }
  }
  else 
  {
    $e=true; $msg.='Bitte Nickname eingeben.<br />'; 
  }
  if(!check_email($email)) 
  {
    $e=true; $msg.='Bitte eine g&uuml;ltige Email-Adresse im Format x@y.z angeben.<br />'; 
  }
  
  #$javascript = file_get('data/pubtxt/selcountry_head.txt');
  
  if($e==false) 
  {
    
    $pwd=generateMnemonicPassword();
    $tmpfnx=random_string(REG_CODE_LEN);
    $tmpfn='data/regtmp/'.$tmpfnx.'.txt';
    file_put($tmpfn, $nick.'|'.$email.'|'.$pwd.'|'.$server.'|'.$country.'|'.$extacc);
    
    /* blubb ... durch selectliste ersetzt!
    createlayout_top('HackTheNet - Account anlegen');
    
    $selcode=str_replace('%path%','images/maps',file_get('data/pubtxt/selcountry_body.txt'));
    echo '<div class="content" id="register">
    <h2>Registrierung</h2>
    <div id="register-step2">
    <h3>Schritt 2: Land auswählen</h3>
    <p>Bitte w&auml;hle jetzt, in welchem Land der Erde dein Computer stehen soll. Nat&uuml;rlich nur im Spiel und nicht in echt...</p>
    <form action="pub.php?a=regsubmit2" method="post" name="coolform">
    <input type="hidden" name="code" value="'.$tmpfnx.'" />
    <input type="hidden" name="country" value="" />
    '.$selcode.'
    </form>
    </div>
    </div>
    ';
    createlayout_bottom();*/
    
    # NEU:
    header('Location: pub.php?a=regsubmit2&code='.$tmpfnx);
    
  }
  else 
  {
    header('Location:pub.php?a=register&error='.urlencode($msg));
  }
  break;
  
  case 'regsubmit2':  // ----------------------- RegSubmit 2 --------------------------
  
  $tmpfnx=(string)($_REQUEST['code'] ?? '');
  if(!preg_match("/^[a-z0-9]+$/i", $tmpfnx)) die('FUCK OFF!');
  $fn='data/regtmp/'.$tmpfnx.'.txt';
  $regdata = explode('|',file_get($fn));
  // Nach dem ersten Aufruf steht im Datensatz nur noch der Passwort-Hash
  // (9 Felder); das Klartext-Passwort wird genau einmal angezeigt.
  if(count($regdata) != 6) { simple_message('Ung&uuml;ltiger oder bereits verwendeter Registrierungscode!'); exit; }
  list($nick,$email,$pwd,$server,$country,$extacc) = $regdata;
  $extacc_nick = $extacc_mail = $extacc_id = '';
  db_select(dbname($server));
  
  createlayout_top('HackTheNet - Account anlegen');
  echo '<div class="content" id="register">
  <h2>Registrieren</h2>
  <div id="register-step3">
  ';
  
  $c=GetCountry('id', $country);
  if($c===false) die('nix da fck nix country da blubb');
  $subnet=$c['subnet'];
  
  $r=db_query('SELECT `id` FROM `pcs` WHERE `ip` LIKE \''.db_escape($subnet).'.%\';');
  $cnt=db_num_rows($r);
  $xip=$cnt+1;
  
  if($xip > 254) 
  {
    @unlink('data/regtmp/'.$tmpfnx.'.txt');
    echo '  <div class="error"><h3>Sorry</h3>
    <p>Das gew&auml;hlte Land ist schon "voll"! Bitte such dir ein anderes Land aus!</p></div>
    <form action="pub.php?a=regsubmit" method="post">
    <input type="hidden" name="server" value="'.$server.'">
    <input type="hidden" name="nick" value="'.htmlspecialchars($nick).'">
    <input type="hidden" name="email" value="'.htmlspecialchars($email).'">
    <p><input type="submit" value=" Zur&uuml;ck "></p>
    </form>';
    echo '</div>'.LF.'</div>'; createlayout_bottom();
    exit;
  }
  
  if($nick=='' || $email=='' || $pwd=='' || $country=='' || (int)$server==0) 
  {
    simple_message('FEHLER AUFGETRETEN!','error'); exit; 
  }
  // Im Registrierungs-Datensatz nur den Hash speichern, nie das Klartext-Passwort.
  file_put($fn,$nick.'|'.$email.'|'.htn_password_hash($pwd).'|'.$country.'|'.$server.'|'.$extacc.'|'.$extacc_nick.'|'.$extacc_mail.'|'.$extacc_id);
  
  // Ohne Email-Aktivierung wird der Text als HTML angezeigt: Werte escapen.
  $h = ($account_activation_per_email ? function($v) { return $v; } : function($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); });
  $body='Hallo '.$h($nick).'!'.LF.LF.'Du hast dich bei HackTheNet ( http://www.hackthenet.org/ ) angemeldet!';
  $body.=' Hier sind deine Zugangsdaten!'.LF.LF.'Server: Server '.(int)$server.LF.'Nickname: '.$h($nick).LF.'Passwort: '.($account_activation_per_email ? $pwd : '<span id="regpwd">'.$h($pwd).'</span>').LF.LF.'Bevor du deinen';
  $body.=' neuen Account nutzen kannst, musst du ihn aktivieren! Rufe dazu die folgende URL in deinem Browser auf:'.LF.LF;
  if(!$account_activation_per_email) $body.='<a href="';
  $body.='http://'.($_SERVER['HTTP_HOST'] ?? '').($_SERVER['SCRIPT_NAME'] ?? '').'?a=regactivate&code='.$tmpfnx;
  if(!$account_activation_per_email) $body.='">aktivieren</a>';
  $body.=LF;
  
  
  if($account_activation_per_email)
  {
    if(@mail($email,'Dein HackTheNet Account',$body,'From: HackTheNet <robot@hackthenet.org>')) 
    {
      readfile('data/pubtxt/regok.txt');
    }
    else 
    {
      echo 'Beim Verschicken der Email mit deinen Zugangsdaten trat ein Fehler auf!';
    }
  }
  else
  {
    echo nl2br($body);
  }
  
  echo '</div>'.LF.'</div>'; createlayout_bottom();
  break;
  
  case 'regactivate': // ----------------------- RegActivate --------------------------
  
  if(strlen((string)($_GET['code'] ?? '')) <> REG_CODE_LEN || !preg_match('/^[a-z0-9]+$/i', (string)$_GET['code'])) 
  {
    simple_message('Keine Hackversuche bitte!'); exit; 
  }
  
  $fn='data/regtmp/'.($_GET['code'] ?? '').'.txt';
  if(file_exists($fn)==false) 
  {
    simple_message('Ung&uuml;ltiger Registrierungscode!');
  }
  else 
  {
    
    $a=explode('|',file_get($fn));
    if(count($a) != 9) { simple_message('Ung&uuml;ltiger Registrierungscode!'); exit; }
    list($nick,$email,$pwd,$country,$server,$extacc,$extacc_nick,$extacc_mail,$extacc_id)=$a;
    unlink($fn);
    
    db_select(dbname($server));
    
    if(getuser($email,'email')!==false || getuser($nick,'name')!==false) 
    {
      simple_message('Ein Benutzer mit diesem Nicknamen oder dieser Emailadresse existiert bereits!');
      exit;
    }
    
    $tableinfo=GetTableInfo('users',dbname($server));
    $autoindex=$tableinfo['Auto_increment'];
    $r=addpc($country,$autoindex);
    if($r!=false) 
    {
      
      $ts=time();
      db_query('INSERT INTO users(id, name, email,   password, pcs, liu, lic,  clusterstat, login_time) '
      .'VALUES(0, \''.db_escape($nick).'\',\''.db_escape($email).'\',\''.db_escape($pwd).'\', \''.$r.'\', \''.$ts.'\', \''.$ts.'\', 0, \''.$ts.'\');');
      
      $ownerid=db_insert_id();
      
      if($extacc=='yes')
      {
        db_query('UPDATE users SET bigacc=\'yes\', ads=\'no\', extacc_id=\'' . db_escape($extacc_id) . '\' WHERE id='.$ownerid.' LIMIT 1;');
      }
      
      
      db_query('UPDATE pcs SET owner=\''.$ownerid.'\', owner_name=\''.db_escape($nick).'\', owner_points=0, owner_cluster=0, owner_cluster_code=\'\' WHERE id='.$r);
      
      db_query('INSERT INTO rank_users VALUES(0, '.$ownerid.', \''.db_escape($nick).'\', 0, 0);');
      $rank=db_insert_id();
      db_query('UPDATE users SET `rank`='.$rank.' WHERE id='.$ownerid.';');
      
      /*setcookie('ref_user');
      setcookie('regc1','yes',time()+24*60*60);
      $dummy=reloadsperre_CheckIP(true); # IP speichern
      */
      createlayout_top('HackTheNet - Account aktivieren');
      echo '<div class="content" id="register">
      <h2>Account aktivieren</h2>
      <div id="register-activate">
      ';
      echo '<div class="ok"><h3>Account aktiviert!</h3>';
      echo '<p>Herzlichen Gl&uuml;ckwunsch!<br />Dein Account wurde aktiviert!<br />Du kannst dich jetzt auf der <a href="./">Startseite</a> einloggen!</p></div>';
      
    }
    else 
    {
      createlayout_top();
      echo '<div class="content" id="register">
      <h2>Account aktivieren</h2>
      <div id="register-activate">
      ';
      echo '<div class="error"><h3>Sorry</h3>
      
      <p>Das gew&auml;hlte Land ist schon "voll"! Bitte such dir ein anderes Land aus!</p></div>
      <form action="pub.php?a=regsubmit" method="post">
      <input type=hidden name="server" value="'.$server.'">
      <input type=hidden name="nick" value="'.htmlspecialchars($nick).'">
      <input type=hidden name="email" value="'.htmlspecialchars($email).'">
      <p><input type=submit value=" Weiter "></p>
      </form>';
    }
    
    echo '</div>'.LF.'</div>'; createlayout_bottom();
    
  }
  break;
  
  case 'newpwdsubmit': // ----------------------- NEW PWD SUBMIT --------------------------
  // Das Passwort wird hier nie geändert: Bei passenden Daten geht ein einmaliger
  // Link an die hinterlegte Adresse. Die Antwort ist immer dieselbe, damit sich
  // nicht herausfinden lässt, ob ein Account existiert.
  
  $usrname=strtolower(trim((string)($_REQUEST['nick'] ?? '')));
  $email=strtolower(trim((string)($_REQUEST['email'] ?? '')));
  $server=(int)($_POST['server'] ?? 1);
  if($server<1 || $server>2) $server=1;
  
  db_select(dbname($server));
  
  if($usrname!=='' && check_email($email)===true)
  {
    $usr=getuser($usrname,'name');
    if($usr!==false && hash_equals(strtolower((string)$usr['email']),$email))
    {
      $token=htn_pwreset_issue($server,$usr['id']);
      if($token!==false)
      {
        $link=htn_base_url().'pub.php?a=newpwdconfirm&s='.$server.'&u='.(int)$usr['id'].'&t='.$token;
        htn_mail($usr['email'],'Neues Passwort für HackTheNet',
          'Hallo '.$usr['name'].','.LF.LF.
          'für deinen Account auf Server '.$server.' wurde ein neues Passwort angefordert.'.LF.
          'Öffne diesen Link innerhalb einer Stunde, um ein neues Passwort zu bekommen:'.LF.LF.
          $link.LF.LF.
          'Wenn du das nicht warst, ignoriere diese Mail einfach. Dein bisheriges Passwort bleibt gültig.'.LF,
          'From: HackTheNet <robot@hackthenet.org>');
      }
    }
  }
  unset($usr);
  simple_message('Falls Nickname und Email-Adresse zu einem Account passen, wurde ein Link an diese Adresse geschickt. '.
    'Über den Link (eine Stunde gültig) bekommst du ein neues Passwort. Bis dahin bleibt dein bisheriges Passwort gültig.');
  
  break;
  
  case 'newpwdconfirm': // ----------------------- NEW PWD CONFIRM --------------------------
  
  $server=(int)($_GET['s'] ?? 1);
  if($server<1 || $server>2) $server=1;
  $uid=(int)($_GET['u'] ?? 0);
  $token=(string)($_GET['t'] ?? '');
  $pwd=false;
  if(htn_pwreset_consume($server,$uid,$token))
  {
    db_select(dbname($server));
    $usr=getuser($uid);
    if($usr!==false)
    {
      $pwd=generateMnemonicPassword();
      db_query('UPDATE users SET password=\''.db_escape(htn_password_hash($pwd)).'\', sid=\'\', sid_key=\'\' WHERE id=\''.(int)$usr['id'].'\' LIMIT 1;');
    }
  }
  if($pwd!==false)
  {
    simple_message('Dein neues Passwort f&uuml;r <b>'.htmlspecialchars($usr['name']).'</b> (Server '.$server.') lautet: '.
      '<b id="newpwd">'.htmlspecialchars($pwd).'</b><br /><br />Bitte melde dich an und &auml;ndere es in den Optionen.');
  }
  else
  {
    simple_message('Dieser Link ist ung&uuml;ltig oder abgelaufen. Du kannst unter &quot;Passwort vergessen&quot; einen neuen anfordern.');
  }
  unset($usr);
  break;
  
  case 'stats': // ----------------------- STATS --------------------------
  createlayout_top('HackTheNet - Statistik');
  
  function stats($server)
  {
    if(db_select_db(dbname($server)))
    {
      $uinfo=gettableinfo('users', dbname($server));
      $pcinfo=gettableinfo('pcs', dbname($server));
      $mailinfo=gettableinfo('mails', dbname($server));
      $attackinfo=gettableinfo('attacks', dbname($server));
      $upgradeinfo=gettableinfo('upgrades', dbname($server));
      
      $cnt1=$uinfo['Rows'];
      $cnt2=$pcinfo['Rows'];
      
      $attackinfo=numfmt($attackinfo['Rows'],0).' (davon ';
      $r=db_query('SELECT from_pc FROM attacks WHERE success=1;');
      $attackinfo.=numfmt(db_num_rows($r),0).' erfolgreich)';
      
      $r=db_query('SELECT SUM(credits) FROM transfers;');
      $total_credits=(int)db_result($r, 0);
      
      $cnt=$cnt2-$cnt1;
      $cnt3=(int)@file_get('data/_server'.$server.'/logins_'.htn_strftime('%x').'.txt');
      
      $cnt4=GetOnlineUserCnt($server);
      
      include('data/static/country_data.inc.php');
      echo '<h3>Server '.$server.'</h3>
      <table>
      <tr>
      <th>Registrierte User:</th>
      <td>'.numfmt($cnt1,0).' von max. '.numfmt(MAX_USERS_PER_SERVER,0).'</td>
      </tr>
      <tr>
      <th>Computer:</th>
      <td>'.numfmt($cnt2,0).' von max. '.numfmt(count($countrys)*254,0).'</td>
      </tr>
      <tr>
      <th>Upgrades am Laufen:</th>
      <td>'.numfmt($upgradeinfo['Rows'],0).'</td>
      </tr>
      <tr>
      <th>Spieler online:</th>
      <td>'.numfmt($cnt4,0).'</td>
      </tr>
      <tr>
      <th>Logins heute:</th>
      <td>'.numfmt($cnt3,0).'</td>
      </tr>
      ';
      
      $fn='data/_server'.$server.'/logins_'.htn_strftime('%x',time()-86400).'.txt';
      if(file_exists($fn)) 
      {
        $cnt=(int)file_get($fn);
        echo '<tr>'.LF.'<th>Logins gestern:</th>'.LF.'<td>'.numfmt($cnt,0).'</td>'.LF.'</tr>'.LF;
      }
      
      echo '<tr>
      <th>Verschickte Ingame-Mails:</th>
      <td>'.numfmt($mailinfo['Auto_increment'],0).'</td>
      </tr>
      <tr>
      <th>Angriffe:</th>
      <td>'.$attackinfo.'</td>
      </tr>
      <tr>
      <th>Credits überwiesen:</th>
      <td>insgesamt '.numfmt($total_credits,0).'</td>
      </tr>
      ';
      
      echo '</table>'.LF;
    }
  }
  
  echo '<div class="content" id="server-statistic">'.LF;
  echo '<h2>Statistik</h2>'.LF;
  stats(1);
  #echo '<p>&nbsp;</p>';
  #stats(2);
  
  echo '<p>&nbsp;<img src="extstats/load.png" /></p>';
  
  echo LF.'</div>';
  createlayout_bottom();
  break;
  
  case 'deleteaccount':  // ----------------------- DELETE ACCOUNT --------------------------
  $code=(string)($_GET['code'] ?? '');
  if(!preg_match('/^[a-z0-9]+$/i', $code)) $code='-';
  $x=(preg_match('/^[a-z0-9]+$/i', (string)$code) ? @file_get('data/regtmp/del_account_'.$code.'.txt') : false);
  if($x) 
  {
    $x=explode('|', $x);
    
    db_select(dbname($x[1] ?? 1));
    @unlink('data/regtmp/del_account_'.$code.'.txt');
    if($usr=@delete_account($x[0])) 
    {
      
      db_query('INSERT INTO logs SET type=\'deluser\', usr_id=\''.db_escape($usr['id']).'\', payload=\''.db_escape($usr['name']).' '.db_escape($usr['email']).' self-deleted\';');
      
      simple_message('Account '.safeentities($usr['name']).' ('.(int)$usr['id'].') gel&ouml;scht!');
      
    }
    else 
    {
      simple_message('Account existiert nicht!');
    }
    
  }
  else simple_message('Ung&uuml;ltiger Account-L&ouml;sch-Code!');
  break;

  case 'oldhome': // ----------------------- HOME --------------------------
  default:
  
  createlayout_top('HackTheNet - browserbasiertes Online-Spiel');
  include('data/pubtxt/startseite.php');
  createlayout_bottom();
  break;
  
}

function generateMnemonicPassword()
{
  
  $charset[0] = array('a', 'e', 'i', 'o', 'u');
  $charset[1] = array('b', 'c', 'd', 'f', 'g', 'h', 'j', 'k', 'l', 'm', 'n', 'p', 'r', 's', 't', 'v', 'w', 'x', 'z');
  $specials=array('!', '$', '%', '&', '/', '=', '?', '+', '-', '.', ':', ',', ';', '*', '#','_');
  
  $password = '';
  
  for ($i = 1; $i <= 8; $i++)
  {
    $password .= $charset[$i % 2][random_int(0, count($charset[$i % 2]) - 1)];
  }
  
  for ($i = 0; $i < 2; $i++)
  {
    $password[random_int(1,strlen($password)-2)] = $specials[random_int(0,count($specials) - 1)];
    $password[random_int(0,strlen($password)-1)] = (string)random_int(0, 9);
  }
  
  return $password;
}

?>