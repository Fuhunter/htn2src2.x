<?php

define('IN_HTN', 1);
$starttime = microtime(true);
include ('config.php');
if (!$htn_installed)
{
    header("Location: install.php");
    exit;
}
include ('gres.php');

define('REG_CODE_LEN', 24);

$layout = new layout();
$get = new get();
$pub = new pub();
$dbc = new dbc();
$gres = new gres();

$action = ($_REQUEST['page'] ?? '');
if ($action == '')
    $action = ($_REQUEST['mode'] ?? '');
if ($action == '')
    $action = ($_REQUEST['action'] ?? '');
if ($action == '')
    $action = ($_REQUEST['a'] ?? '');
if ($action == '')
    $action = ($_REQUEST['m'] ?? '');
if ($action == '')
    $action = ($_REQUEST['d'] ?? '');

switch ($action)
{

    case 'faq':
        $layout->showdoc('FAQ', 'faq');
        break;
    case 'credits':
        $layout->showdoc('Team', 'credits');
        break;
    case 'newpwd':
        $layout->showdoc('Neues Passwort anfordern', 'newpwd');
        break;
    case 'rules':
        $layout->showdoc('Regeln', 'rules');
        break;
    case 'impressum':
        $javascript = '<meta name="robots" content="noindex,nofollow">';
        $layout->showdoc('Impressum', 'impressum');
        break;

    case 'register':

        #simple_message('Im Moment ist keine Registrierung mehr möglich.');
        #exit;

        $layout->createlayout_top('HackTheNet - Account anlegen');
        echo '<div class="content" id="register">
  <h2>Registrieren</h2>
  ';
        if ($notif == '')
        {
            echo '<div class="important">' . LF;
            echo '<h3>Wichtig!</h3>' . LF;
            echo '<p>Jeder User verpflichtet sich, die <a href="pub.php?d=rules">Regeln</a> einzuhalten.<br />' .
                LF . 'Verst&ouml;&szlig;e gegen die Regeln f&uuml;hren zum Ausschluss vom Spiel!</p>' .
                LF;
            echo '</div>' . LF;
        }

        echo $notif . '
  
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
        include ('data/static/country_data.inc.php');
        foreach ($countrys as $c)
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
        $layout->createlayout_bottom();

        break;

    case 'regsubmit': // ----------------------- RegSubmit --------------------------

        $email = trim(($_POST['email'] ?? ''));
        $nick = trim(($_POST['nick'] ?? ''));
        $server = (int)($_POST['server'] ?? '');
        $country = trim(($_POST['country'] ?? ''));


        if ($server < 1 || $server > 2)
            $server = 1;
        $dbc->db_select($dbc->dbname($server));

        $extacc = 'yes';

        $info = $get->get_tableinfo('users', $dbc->dbname($server));
        if ($info['Rows'] >= MAX_USERS_PER_SERVER)
        {
            $gres->simple_message('Dieser Server ist voll!');
            exit;
        }
        $e = false;
        $msg = '';

        $badwords = 'admin|king|multi|cheat|fuck|fick|sex|porn|penis|vagina|arsch|hitler|himmler|goebbels|göbbels|hure|nutte|fotze|bitch|schlampe';
        # nein, king ist kein böses, sondern ein reserviertes wort ^^
        $nickzeichen = 'abcdefghijklmnopqrstuvwxyzäüöABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÜß0123456789_-:@.!=?$%/&';

        if ($nick != '')
        {
            if ($get->get_user($email, 'email') !== false)
            {
                $e = true;
                $msg .= 'Ein Benutzer mit dieser Emailadresse existiert bereits!<br />';
            }
            if ($get->get_user($nick, 'name') !== false)
            {
                $e = true;
                $msg .= 'Ein Benutzer mit diesem Nicknamen existiert bereits!<br />';
            }
            if ($pub->checknick($nick) == false)
            {
                $e = true;
                $msg .= 'Der Nickname darf NUR die Zeichen <i>' . $nickzeichen .
                    '</i> enthalten. Au&szlig;erdem darf er nicht nur aus Sonderzeichen bestehen.<br />';
            }
            if (strlen($nick) < 3 | strlen($nick) > 20)
            {
                $e = true;
                $msg .= 'Der Nickname muss zwischen 3 und 20 Zeichen lang sein.<br />';
            }
            $x = preg_replace('~[-_:@.!=?$%&/0-9]~', '', $nick);
            if (preg_match('~(' . $badwords . ')~iu', $x))
            {
                $e = true;
                $msg .= 'Der Nickname darf bestimmte W&ouml;rter nicht enthalten.<br />';
            }
        } else
        {
            $e = true;
            $msg .= 'Bitte Nickname eingeben.<br />';
        }
        if (!check_email($email))
        {
            $e = true;
            $msg .= 'Bitte eine g&uuml;ltige Email-Adresse im Format x@y.z angeben.<br />';
        }

        #$javascript = file_get('data/pubtxt/selcountry_head.txt');

        if ($e == false)
        {

            $pwd = $pub->generateMnemonicPassword();
            $tmpfnx = $gres->random_string(REG_CODE_LEN);
            $tmpfn = 'data/regtmp/' . $tmpfnx . '.txt';
            $get->put_file($tmpfn, $nick . '|' . $email . '|' . $pwd . '|' . $server . '|' . $country .
                '|' . $extacc);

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
            header('Location: pub.php?a=regsubmit2&code=' . $tmpfnx);

        } else
        {
            header('Location:pub.php?a=register&error=' . urlencode($msg));
        }
        break;

    case 'regsubmit2': // ----------------------- RegSubmit 2 --------------------------

        $tmpfnx = (string)($_REQUEST['code'] ?? '');
        if (!preg_match("/^[a-z0-9]+$/i", $tmpfnx))
            die('FUCK OFF!');
        $fn = 'data/regtmp/' . $tmpfnx . '.txt';
        $regdata = explode('|', (string)$get->get_file($fn));
        if (count($regdata) != 6)
        {
            $gres->simple_message('Ung&uuml;ltiger Registrierungscode!');
            exit;
        }
        list($nick, $email, $pwd, $server, $country, $extacc) = $regdata;
        $extacc_nick = $extacc_mail = $extacc_id = '';
        db_select_db($dbc->dbname($server));

        $layout->createlayout_top('HackTheNet - Account anlegen');
        echo '<div class="content" id="register">
  <h2>Registrieren</h2>
  <div id="register-step3">
  ';

        $c = $get->Get_Country('id', $country);
        if ($c === false)
            die('nix da fck nix country da blubb');
        $subnet = $c['subnet'];

        $r = $dbc->db_query('SELECT `id` FROM `pcs` WHERE `ip` LIKE \'' . db_escape
            ($subnet) . '.%\';');
        $cnt = db_num_rows($r);
        $xip = $cnt + 1;

        if ($xip > 254)
        {
            @unlink('data/regtmp/' . $tmpfnx . '.txt');
            echo '  <div class="error"><h3>Sorry</h3>
    <p>Das gew&auml;hlte Land ist schon "voll"! Bitte such dir ein anderes Land aus!</p></div>
    <form action="pub.php?a=regsubmit" method="post">
    <input type="hidden" name="server" value="' . $server . '">
    <input type="hidden" name="nick" value="' . htmlspecialchars($nick) . '">
    <input type="hidden" name="email" value="' . htmlspecialchars($email) . '">
    <p><input type="submit" value=" Zur&uuml;ck "></p>
    </form>';
            echo '</div>' . LF . '</div>';
            $layout->createlayout_bottom();
            exit;
        }

        // Ab hier nur noch den Passwort-Hash speichern
        $get->put_file($fn, $nick . '|' . $email . '|' . htn_password_hash($pwd) . '|' . $country . '|' . $server .
            '|' . $extacc . '|' . $extacc_nick . '|' . $extacc_mail . '|' . $extacc_id);
        if ($nick == '' || $email == '' || $pwd == '' || $country == '' || (int)$server ==
            0)
        {
            $gres->simple_message('FEHLER AUFGETRETEN!', 'error');
            exit;
        }

        $body = 'Hallo ' . $nick . '!' . LF . LF .
            'Du hast dich bei HackTheNet ( http://www.hackthenet.org/ ) angemeldet!';
        $body .= ' Hier sind deine Zugangsdaten!' . LF . LF . 'Server: Server ' . $server .
            LF . 'Nickname: ' . $nick . LF . 'Passwort: ' . $pwd . LF . LF .
            'Bevor du deinen';
        $body .= ' neuen Account nutzen kannst, musst du ihn aktivieren! Rufe dazu die folgende URL in deinem Browser auf:' .
            LF . LF;
        if (!$account_activation_per_email)
            $body .= '<a href="';
        $body .= (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off' ? 'https://' : 'http://') .
            htmlspecialchars((string)($_SERVER['HTTP_HOST'] ?? '')) .
            rtrim(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/pub.php')), '/\\') . '/pub.php' .
            '?a=regactivate&code=' . $tmpfnx;
        if (!$account_activation_per_email)
            $body .= '">aktivieren</a>';
        $body .= LF;


        if ($account_activation_per_email)
        {
            if (@mail($email, 'Dein HackTheNet Account', $body,
                'From: HackTheNet <robot@hackthenet.org>'))
            {
                readfile('data/pubtxt/regok.txt');
            } else
            {
                echo 'Beim Verschicken der Email mit deinen Zugangsdaten trat ein Fehler auf!';
            }
        } else
        {
            echo nl2br($body);
        }

        echo '</div>' . LF . '</div>';
        $layout->createlayout_bottom();
        break;

    case 'regactivate': // ----------------------- RegActivate --------------------------

        if (strlen((string)($_GET['code'] ?? '')) <> REG_CODE_LEN || !preg_match('/^[a-z0-9]+$/i', (string)$_GET['code']))
        {
            simple_message('Keine Hackversuche bitte!');
            exit;
        }

        $fn = 'data/regtmp/' . ($_GET['code'] ?? '') . '.txt';
        if (file_exists($fn) == false)
        {
            $gres->simple_message('Ung&uuml;ltiger Registrierungscode!');
        } else
        {

            $a = explode('|', $get->get_file($fn));
            list($nick, $email, $pwd, $country, $server, $extacc, $extacc_nick, $extacc_mail,
                $extacc_id) = explode('|', $get->get_file($fn));
            unlink($fn);

            db_select_db($dbc->dbname($server));
            $e = false;
            $msg = '';

            if ($get->get_user($email, 'email') !== false)
            {
                $e = true;
                $msg .= 'Ein Benutzer mit dieser Emailadresse existiert bereits!<br />';
            }
            if ($get->get_user($nick, 'name') !== false)
            {
                $e = true;
                $msg .= 'Ein Benutzer mit diesem Nicknamen existiert bereits!<br />';
            }
            if ($e)
            {
                $gres->simple_message($msg, 'error');
                exit;
            }

            $tableinfo = $get->Get_TableInfo('users', $dbc->dbname($server));
            $autoindex = $tableinfo['Auto_increment'];
            $r = $gres->addpc($country, $autoindex);
            if ($r != false)
            {

                $ts = time();
                $dbc->db_query('INSERT INTO users(id, name, email,   password, pcs, liu, lic,  clusterstat, login_time) ' .
                    'VALUES(0, \'' . db_escape($nick) . '\',\'' . db_escape($email) .
                    '\',\'' . db_escape($pwd) . '\', \'' . $r . '\', \'' . $ts . '\', \'' . $ts . '\', 0, \'' .
                    $ts . '\');');

                $ownerid = db_insert_id();

                if ($extacc == 'yes')
                {
                    $dbc->db_query('UPDATE users SET bigacc=\'yes\', ads=\'no\', extacc_id=\'' . $extacc_id .
                        '\' WHERE id=' . $ownerid . ' LIMIT 1;');
                }


                $dbc->db_query('UPDATE pcs SET owner=\'' . $ownerid . '\', owner_name=\'' .
                    db_escape($nick) . '\', owner_points=0, owner_cluster=0, owner_cluster_code=\'\' WHERE id=' .
                    $r);

                $dbc->db_query('INSERT INTO rank_users VALUES(0, ' . $ownerid . ', \'' .
                    db_escape($nick) . '\', 0, 0);');
                $rank = db_insert_id();
                $dbc->db_query('UPDATE users SET `rank`=' . $rank . ' WHERE id=' . $ownerid . ';');

                /*setcookie('ref_user');
                setcookie('regc1','yes',time()+24*60*60);
                $dummy=reloadsperre_CheckIP(true); # IP speichern
                */
                $layout->createlayout_top('HackTheNet - Account aktivieren');
                echo '<div class="content" id="register">
      <h2>Account aktivieren</h2>
      <div id="register-activate">
      ';
                echo '<div class="ok"><h3>Account aktiviert!</h3>';
                echo '<p>Herzlichen Gl&uuml;ckwunsch!<br />Dein Account wurde aktiviert!<br />Du kannst dich jetzt auf der <a href="./">Startseite</a> einloggen!</p></div>';

            } else
            {
                $layout->createlayout_top();
                echo '<div class="content" id="register">
      <h2>Account aktivieren</h2>
      <div id="register-activate">
      ';
                echo '<div class="error"><h3>Sorry</h3>
      
      <p>Das gew&auml;hlte Land ist schon "voll"! Bitte such dir ein anderes Land aus!</p></div>
      <form action="pub.php?a=regsubmit" method="post">
      <input type=hidden name="server" value="' . $server . '">
      <input type=hidden name="nick" value="' . htmlspecialchars($nick) . '">
      <input type=hidden name="email" value="' . htmlspecialchars($email) . '">
      <p><input type=submit value=" Weiter "></p>
      </form>';
            }

            echo '</div>' . LF . '</div>';
            $layout->createlayout_bottom();

        }
        break;

    case 'newpwdsubmit': // ----------------------- NEW PWD SUBMIT --------------------------
        // Ändert das Passwort NICHT, sondern verschickt nur einen Einmal-Link.
        // Die Antwort ist immer gleich, damit sie nicht verrät, ob es den Account gibt.

        $usrname = strtolower(trim((string)($_REQUEST['nick'] ?? '')));
        $email = strtolower(trim((string)($_REQUEST['email'] ?? '')));
        $server = (int)($_POST['server'] ?? '');
        if ($server < 1 || $server > 2)
            $server = 1;

        db_select_db(dbname($server));

        if ($usrname !== '' && check_email($email) === true)
        {
            $usr = getuser($usrname, 'name');
            if ($usr !== false && $email === strtolower((string)$usr['email']))
            {
                $tok = htn_pwreset_issue($usr);
                if ($tok !== '')
                {
                    $link = htn_base_url() . 'pub.php?a=newpwdconfirm&s=' . $server . '&u=' . (int)$usr['id'] . '&t=' . $tok;
                    @mail($email, 'Neues Passwort für HackTheNet', 'Hallo ' . $usr['name'] . ',' . LF . LF .
                        'für deinen Account auf Server ' . $server . ' wurde ein neues Passwort angefordert.' . LF .
                        'Wenn du das warst, öffne innerhalb einer Stunde diesen Link:' . LF . LF . $link . LF . LF .
                        'Wenn nicht, ignoriere diese Mail einfach; dein Passwort bleibt unverändert.' . LF,
                        'From: HackTheNet <robot@hackthenet.org>');
                }
            }
        }
        unset($usr);
        simple_message('Falls Benutzername und Email-Adresse zusammenpassen, wurde dir ein Link geschickt. ' .
            'Dein Passwort wird erst ge&auml;ndert, wenn du ihn innerhalb einer Stunde &ouml;ffnest.', 'info');

        break;

    case 'newpwdconfirm': // ----------------------- NEW PWD CONFIRM --------------------------
        // Link aus der Mail. Erst ein POST (Knopf) setzt das neue Passwort, damit
        // Link-Vorschauen von Mailprogrammen den Token nicht verbrauchen.

        $server = (int)($_REQUEST['s'] ?? '');
        if ($server < 1 || $server > 2)
            $server = 1;
        db_select_db(dbname($server));

        $uid = (int)($_REQUEST['u'] ?? 0);
        $tok = (string)($_REQUEST['t'] ?? '');
        $usr = htn_pwreset_check($uid, $tok);
        if ($usr === false)
        {
            simple_message('Dieser Link ist ung&uuml;ltig oder abgelaufen.', 'error');
            break;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST')
        {
            simple_message('Neues Passwort f&uuml;r <b>' . htmlspecialchars((string)$usr['name']) . '</b> erzeugen?' .
                '<form action="pub.php?a=newpwdconfirm" method="post">' .
                '<input type="hidden" name="s" value="' . $server . '" />' .
                '<input type="hidden" name="u" value="' . (int)$usr['id'] . '" />' .
                '<input type="hidden" name="t" value="' . htmlspecialchars($tok) . '" />' .
                '<p><input type="submit" id="newpwd-confirm" value=" Neues Passwort erzeugen " /></p></form>', 'info');
            break;
        }

        $pwd = generateMnemonicPassword();
        if (!htn_pwreset_consume($usr, $tok, htn_password_hash($pwd)))
        {
            simple_message('Dieser Link ist ung&uuml;ltig oder abgelaufen.', 'error');
            break;
        }
        simple_message('Dein neues Passwort f&uuml;r <b>' . htmlspecialchars((string)$usr['name']) . '</b> lautet: ' .
            '<b id="newpwd">' . htmlspecialchars($pwd) . '</b><br />Bitte &auml;ndere es nach dem Login.', 'success');

        break;

    case 'stats': // ----------------------- STATS --------------------------
        $layout->createlayout_top('HackTheNet - Statistik');

        echo '<div class="content" id="server-statistic">' . LF;
        echo '<h2>Statistik</h2>' . LF;
        $pub->stats(1);
        #echo '<p>&nbsp;</p>';
        #stats(2);

        echo '<p>&nbsp;<img src="extstats/load.png" /></p>';

        echo LF . '</div>';
        $layout->createlayout_bottom();
        break;

    case 'deleteaccount': // ----------------------- DELETE ACCOUNT --------------------------
        $code = (string)($_GET['code'] ?? '');
        $x = (preg_match('/^[a-z0-9]+$/i', $code) ? @file_get('data/regtmp/del_account_' . $code . '.txt') : false);
        if ($x)
        {
            $x = explode('|', $x);

            db_select_db(dbname($x[1]));
            if ($usr = @delete_account($x[0]))
            {

                db_query('INSERT INTO logs SET type=\'deluser\', usr_id=\'' .
                    db_escape($usr['id']) . '\', payload=\'' . db_escape($usr['name']) .
                    ' ' . db_escape($usr['email']) . ' self-deleted\';');

                simple_message('Account ' . $usr['name'] . ' (' . $usrid . ') gel&ouml;scht!');

            } else
            {
                simple_message('Account ' . $usr['name'] . ' existiert nicht!');
            }

        } else
            simple_message('Ung&uuml;ltiger Account-L&ouml;sch-Code!');
        break;

    case 'oldhome': // ----------------------- HOME --------------------------
    default:

        $layout->createlayout_top('HackTheNet - browserbasiertes Online-Spiel');
        include ('data/pubtxt/startseite.php');
        $layout->createlayout_bottom();
        break;

}

?>