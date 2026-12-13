<?php

/**
 * user.php 
 * @author      Ingmar
 * @copyright   HackTheNet-Team (www.hackthenet.org)
 * @version     0.0.0.1
 **/

if(!defined('IN_BB')) die('Hacking attempt!');

/**
 * user module data
 **/
class htnbb_module_user extends i_htnbb_module
{
  
  public function __construct()
  {
    $this->m_id = 'user';
  }
  
  public function &set_page($pageid)
  {
    switch($pageid)
    {
    case 'register':          $this->current_page = new htn_module_page($this, $pageid, 'Account anlegen'); break;
    case 'activateaccount':   $this->current_page = new htn_module_page($this, $pageid, 'Account aktivieren');
                              $this->m_virtual_url_rewrite_params = array('key');
                              break;
    case 'profile':           $this->current_page = new htn_module_page($this, $pageid, 'Account-Optionen'); break;
    case 'lostpassword':      $this->current_page = new htn_module_page($this, $pageid, 'Neues Passwort zuschicken lassen'); break;
    case 'info':              $this->current_page = new htn_module_page($this, $pageid, 'Benutzer-Info');
                              $this->m_virtual_url_rewrite_params = array('user_id');
                              break;
    case 'mlist':             $this->current_page = new htn_module_page($this, $pageid, 'Mitgliederliste'); break;
    default: $this->current_page = false;
    }
    return $this->current_page;
  }
  
  /**
   * 
   **/
  public function register()
  {
    global $user_logged_in, $error_occured, $error_msg, $ignore_errors;
    
    if($user_logged_in) exit;
    
    $nick = '';
    $email = '';
    
    if(getifset($_GET, 'sent') == 1)
    {
      $nick = trim((string)($_POST['nick'] ?? ''));
      $email = trim((string)($_POST['email'] ?? ''));
      if(!check_string($nick, 'username')) handle_error('Bitte einen gültigen Benutzernamen eingeben und dabei auf Sonderzeichen weitgehend verzichten.');
      if(strlen($nick) < 3) handle_error('Mindestlänge für Benutzernamen: 3 Zeichen');
      if(strlen($nick) > 18) handle_error('Maximallänge für Benutzernamen: 18 Zeichen');
      if(!check_string($email, 'email')) handle_error('Bitte eine gültige Email-Adresse eingeben.');
      
      if(db_get_first_row('SELECT COUNT(*) FROM users WHERE name = \'' . prepare_string_for_query($nick) . '\'') > 0)
      {
        handle_error('Einen Benutzer mit diesem Namen gibt es bereits.');
      }
      
      if(!$error_occured)
      {
        include 'core/initial_password_generator.php';
        $initial_password = generate_initial_password();
        // In der temp-Tabelle steht nur der Hash, nie das Klartext-Passwort
        $data = array('nick' => $nick, 'email' => $email, 'password_hash' => bb_password_hash($initial_password));
        
        $key = random_string(12);
        $activation_url = bb_base_url() . bb_url('user', array('activateaccount', $key), '', false);
        
        $mail_body = 'Hallo ' . $nick . ', ' . LF . ' du hast dir einen Account im '.BOARD_TITLE.' angelegt.' . LF . LF .
          'Bevor du den Account nutzen kannst, musst du ihn aktivieren. Rufe dazu die folgende Adresse auf: ' .
          $activation_url . LF . LF .
          'Hier außerdem deine Zugangsdaten: ' . LF . 'Benutzername: ' . $nick . LF . 'Passwort: ' . $initial_password . LF . LF .
          'Das Passwort kannst du später in den Optionen jederzeit ändern.' . LF . LF;
        
        db_query('INSERT INTO `temp` SET `key` = \'' . prepare_string_for_query($key) . '\', `value` = \'' . prepare_string_for_query(serialize($data)) . '\'');
        
        if(MAIL_DISABLED)
        {
          // Kein Mailserver: Zugangsdaten und Aktivierungslink direkt anzeigen
          message_die('Mailversand ist auf diesem Server abgeschaltet. Hier sind deine Zugangsdaten:</p>' .
            '<p>Benutzername: <strong id="reg-nick">' . htmlspecialchars($nick) . '</strong><br />' .
            'Passwort: <strong id="reg-password">' . htmlspecialchars($initial_password) . '</strong></p>' .
            '<p>Notiere dir das Passwort und <a id="reg-activate" href="' . htmlspecialchars($activation_url) . '">aktiviere jetzt deinen Account</a>.', 'info', 'Information');
        }
        
        $success = bb_mail($data['email'], 'Dein ' . BOARD_TITLE . '-Account', $mail_body);
        
        if(!$success)
        {
          #message_die(nl2br($mail_body));
          message_die('Die eMail konnte nicht verschickt werden, da ein Fehler auftrat!');
        }
        else
        {
          message_die('Bitte rufe jetzt deine Emails ab und aktiviere deinen neuen Account im HTN-Forum.', 'info', 'Information');
        }
        
      }
    }
    
    include(SHOW_TEMPLATE_FILE);
  }
  
  /**
   * 
   **/
  public function activateaccount()
  {
    global $user_logged_in, $db;
    
    if($user_logged_in) exit;
    
    $key = (string)($_GET['key'] ?? '');
    $reg_dat = false;
    if(check_string($key, 'alphanumeric'))
    {
      $key = prepare_string_for_query($key);
      $reg_dat = db_get_first_row('SELECT `value` FROM temp WHERE `key` = \'' . $key . '\' LIMIT 1');
    }
    
    if(!$reg_dat)
    {
      message_die('Dieser Registrierungsschlüssel ist ungültig. Bitte starte den Registrierungsprozess von vorne.');
    }
    
    $reg_dat = unserialize($reg_dat, array('allowed_classes' => false));
    if(!is_array($reg_dat) || !isset($reg_dat['nick'], $reg_dat['email']))
    {
      message_die('Dieser Registrierungsschlüssel ist ungültig. Bitte starte den Registrierungsprozess von vorne.');
    }
    // Registrierungen von vor dem Update enthalten noch das Klartext-Passwort
    $password_hash = (isset($reg_dat['password_hash']) ? $reg_dat['password_hash'] : bb_password_hash((string)getifset($reg_dat, 'password')));
    
    if(db_get_first_row('SELECT COUNT(*) FROM users WHERE name = \'' . prepare_string_for_query($reg_dat['nick']) . '\'') > 0)
    {
      db_query('DELETE FROM temp WHERE `key` = \'' . $key . '\' LIMIT 1');
      message_die('Einen Benutzer mit diesem Namen gibt es bereits.');
    }
    
    db_query('INSERT INTO users SET name = \'' . prepare_string_for_query($reg_dat['nick']) . '\', ' .
      'password = \'' . prepare_string_for_query($password_hash) . '\', registered_time = ' . time() .
      ', email = \'' . prepare_string_for_query($reg_dat['email']) . '\', unread_post_data = \'\', unread_post_data_last_update = ' . (time() - 7 * 86400));
    
    db_query('INSERT INTO user_groups SET user_id = ' . (int)$db->insert_id . ', group_id = ' . MEMBER_GROUP . ', is_main_group = 1');
    
    db_query('DELETE FROM temp WHERE `key` = \'' . $key . '\' LIMIT 1');
    
    message_die('Dein Account ' . htmlspecialchars($reg_dat['nick']) . ' wurde aktiviert. Du kannst dich jetzt einloggen!', 'info', 'Information');
  }
  
  
  /**
   * 
   **/
  public function profile()
  {
    global $user_logged_in, $usr, $error_occured, $error_msg, $AVA_ALLOWED_MIME;
    
    if(!$user_logged_in) exit;
    
    $save_pw = (getifset($_GET, 'save_pw') == '1');
    
    if($save_pw)
    {
      $old_pw = trim((string)($_POST['old_pw'] ?? ''));
      $new_pw = trim((string)($_POST['new_pw1'] ?? ''));
      $new_pw_check = trim((string)($_POST['new_pw2'] ?? ''));
      
      if(!bb_password_check($old_pw, $usr->password))
      {
        handle_error('Das eingegebene alte Passwort ist falsch.');
      }
      
      if($new_pw !== $new_pw_check)
      {
        handle_error('Du hast dich bei der Eingabe des neuen Passwortes vertippt.');
      }
      
      if(strlen($new_pw) < 8)
      {
        handle_error('Das neue Passwort muss mindestens 8 Zeichen haben!');
      }
      
      if(!$error_occured)
      {
        $new_hash = bb_password_hash($new_pw);
        $usr->set_val('password', $new_hash);
        if(isset($_COOKIE[SAVE_LOGIN_COOKIE_NAME]))
        {
          bb_setcookie(SAVE_LOGIN_COOKIE_NAME, $usr->name . '|' . bb_autologin_token($usr->name, $new_hash), time() + 86400 * 32);
        }
      }
      
    }
    
    $editable_profile_rows = array(
      'residence' => array('type' => 'text', 'maxlen' => 32, 'caption' => 'Wohnort'),
      'jabber_id' => array('type' => 'email', 'maxlen' => 48, 'caption' => 'Jabber-ID', 'help' => 'siehe <a href="' . wiki_url('Jabber') . '">Jabber</a> im HTN-Wiki'),
      //'cluster' => array('type' => 'text', 'maxlen' => 16, 'caption' => 'Dein Cluster-Code'),
      'email' => array('type' => 'email', 'maxlen' => 32, 'caption' => 'Email-Adresse', 'needed' => 1),
      'email_public' => array('type' => 'bool', 'caption' => 'Email-Adresse', 'caption2' => 'Email-Adresse für andere Mitglieder sichtbar'),
      'invisible' => array('type' => 'bool', 'caption' => 'Online-Status', 'caption2' => 'Online-Status verstecken'),
      'scroll_menu' => array('type' => 'bool', 'caption' => 'Menü', 'caption2' => 'Menü mitscrollen lassen'),
    );
    
    $customtitle_allowed = (db_get_first_row('SELECT COUNT(*) FROM `groups` WHERE
      id IN (SELECT group_id FROM user_groups WHERE user_id = ' . $usr->id . ') AND allow_customtitle = 1') > 0);
    
    if($customtitle_allowed)
    {
      $editable_profile_rows['customtitle'] = array('type' => 'text', 'maxlen' => 50, 'caption' => 'Rang-Titel', 'blacklist' => array('admin', 'mode'));
    }
    
    $save_profile = (getifset($_GET, 'save_profile') == '1');
    
    if($save_profile)
    {
      
      foreach($editable_profile_rows as $name => $dat)
      {
        $new_val = trim((string)getifset($_POST, $name));
        if(isset($dat['maxlen'])) $new_val = mb_substr($new_val, 0, $dat['maxlen']);
        switch($dat['type'])
        {
          case 'email':
          if(!empty($new_val) || getifset($dat, 'needed', 0) == 1)
          {
            if(!check_string($new_val, 'email'))
            {
              handle_error('Bitte ins Feld ' . $dat['caption'] . ' eine gültige Email-Adresse eintragen.');
            }
          }
          break;
          case 'bool':
          $new_val = ($new_val == '1' ? '1' : '0');
          break;
          case 'text':
          if(isset($dat['blacklist']))
          {
            foreach($dat['blacklist'] as $str)
            {
              if(stripos($new_val, $str) !== false)
              {
                handle_error('Im Feld ' . $dat['caption'] . ' befindet sich ein ungültiger Ausdruck.');
              }
            }
          }
          break;
        }
        
        if(!$error_occured)
        {
          $usr->$name = $new_val;
        }
      }
      
      if(!$error_occured)
      {
        $usr->save();
      }
      
    }
    
		$save_avatar = (getifset($_GET, 'save_avatar') == '1');
    
    if($save_avatar)
    {
      
    	#if($_FILES['new_ava']['error'] == 4)
    	if(empty($_FILES['new_ava']) || $_FILES['new_ava']['error'] == UPLOAD_ERR_NO_FILE)
    	{
        #if(empty($_POST['usrimg_url']))
        #{
          if($usr->avatar && is_file('media/avatars/' . basename($usr->avatar)))
            unlink('media/avatars/' . basename($usr->avatar));
  
          $usr->set_val('avatar', '');
        /*}
        else
        {
          $url = trim($_POST['usrimg_url']);
          if(!preg_match('~^http://25-hackthe\.net/_htn\.php/usrimg/show/\d/(\d+|\w+)/info\.png$~i', $url, $match))
          {
            handle_error('Die Benutzerinfobild-URL ist nicht gültig.');
          }
          else
          {
            $usr->set_val('avatar', $url);
          }
        }*/
    	}
    	else
    	{
    		$imagetypes 		 = array('GIF', 'JPG', 'PNG', 'SWF', 'PSD', 'BMP', 'TIFF', 'TIFF', 'JPC', 'JP2', 'JPX', 'JB2', 'SWC', 'IFF', 'WBMP', 'XBM');
    		// Dateiendung wird aus dem erkannten Bildtyp abgeleitet, nie aus dem Dateinamen (sonst: shell.php mit GIF-Header)
    		$extensions = array(1 => '.gif', 2 => '.jpg', 3 => '.png');
    		$imageattributes = false;
    		if($_FILES['new_ava']['error'] == UPLOAD_ERR_OK && is_uploaded_file($_FILES['new_ava']['tmp_name']))
    		{
    		  $imageattributes = @getimagesize($_FILES['new_ava']['tmp_name']);
    		}
    		
    		if(!$imageattributes || !isset($extensions[$imageattributes[2]]))
    		{
    			handle_error( 'Nicht erlaubter Dateityp hochgeladen!' );
    		}
    		else
        
        /* Returns an array with 4 elements.
          Index 0 contains the width of the image in pixels.
          Index 1 contains the height.
          Index 2 is a flag indicating the type of the image:
          1 = GIF, 2 = JPG, 3 = PNG, 4 = SWF, 5 = PSD, 6 = BMP, 7 = TIFF(intel byte order),
          8 = TIFF(motorola byte order), 9 = JPC, 10 = JP2,
          11 = JPX, 12 = JB2, 13 = SWC, 14 = IFF, 15 = WBMP, 16 = XBM.
        */
        
    		if(!in_array($imagetypes[($imageattributes[2]-1)], $AVA_ALLOWED_MIME))
    		{
    			handle_error( 'Nicht erlaubter Dateityp hochgeladen!' );
    		}
        
    		elseif($_FILES['new_ava']['size'] > AVA_MAX_SIZE)
    		{
    			handle_error( 'Der Avatar hat eine zu große Dateigröße!' );
    		}
    		
    		elseif($imageattributes[0] > AVA_MAX_WIDTH || $imageattributes[1] > AVA_MAX_HEIGHT)
    		{
    			handle_error( 'Avatarbilder dürfen höchstens ' . AVA_MAX_WIDTH . 'x' . AVA_MAX_HEIGHT . ' Pixel groß sein!' );
    		}
    		
    		else
    		{
    			if($usr->avatar && is_file('media/avatars/' . basename($usr->avatar)))
    				unlink('media/avatars/' . basename($usr->avatar));
          
    			$ava_filename = (int)$usr->id . $extensions[$imageattributes[2]];
          
    			move_uploaded_file($_FILES['new_ava']['tmp_name'], 'media/avatars/' . $ava_filename);
    		
    			$usr->set_val('avatar', $ava_filename);
    		}
    	}
    	
    }
    
    include(SHOW_TEMPLATE_FILE);
  }
  
  
  /**
   * 
   **/
  public function lostpassword()
  {
    global $user_logged_in, $error_occured, $error_msg, $ignore_errors;
    
    $nick = trim((string)getifset($_POST, 'nick'));
    $email = trim((string)getifset($_POST, 'email'));
    
    // Schritt 2: Bestätigungslink aus der Mail -> erst jetzt wird das Passwort geändert
    if(isset($_GET['confirm']))
    {
      $uid = (int)$_GET['confirm'];
      $exp = (int)($_GET['exp'] ?? 0);
      $key = (string)($_GET['k'] ?? '');
      $user = ($uid > 0 ? user::load($uid) : false);
      if(!$user || $exp < time() || !hash_equals(lostpassword_token($user, $exp), $key))
      {
        message_die('Dieser Link ist ungültig oder abgelaufen.');
      }
      include 'core/initial_password_generator.php';
      $new_pw = generate_initial_password();
      $user->set_val('password', bb_password_hash($new_pw));
      message_die('Dein neues Passwort lautet: ' . htmlspecialchars($new_pw) . '<br />Bitte ändere es nach dem Login.', 'info', 'Information');
    }
    
    if(getifset($_GET, 'sent') == 1)
    {
      if(MAIL_DISABLED)
      {
        message_die('Auf diesem Server ist der Mailversand abgeschaltet. Bitte wende dich an einen Administrator.');
      }
      
      $user = user::load($nick, 'name');
      
      // Mail nur verschicken, wenn Nick und Adresse passen; die Antwort verrät das aber nicht.
      if($user && $email != '' && strcasecmp($user->email, $email) == 0)
      {
        $exp = time() + 3600;
        $link = bb_base_url() . bb_url('user', 'lostpassword', 'confirm=' . (int)$user->id . '&exp=' . $exp . '&k=' . lostpassword_token($user, $exp), false);
        
        bb_mail($user->email, BOARD_TITLE . ': Neues Passwort', 'Hallo ' . $user->name . ',' . LF . LF .
          'Für deinen Account wurde ein neues Passwort angefordert. Wenn du das warst, öffne innerhalb einer Stunde diesen Link:' . LF . LF .
          $link . LF . LF . 'Wenn nicht, ignoriere diese Mail einfach; dein Passwort bleibt unverändert.' . LF);
      }
      message_die('Falls Nickname und Email-Adresse zusammenpassen, wurde dir ein Bestätigungslink geschickt. Dein Passwort wird erst geändert, wenn du ihn öffnest.', 'info', 'Information');
    }
    
    include(SHOW_TEMPLATE_FILE);
  }
  
  /**
   * 
   **/
  public function info()
  {
    global $usr, $user_logged_in;
    $id = (int)($_GET['user_id'] ?? 0);
    
    $user = user::load($id);
    if(!$user) message_die('Diesen Benutzer gibt es nicht.');
    
    
    include(SHOW_TEMPLATE_FILE);
  }
  
  
  /**
   * 
   **/
  public function mlist()
  {
    global $user_logged_in, $db;
    
    if(!$user_logged_in) exit;
    
    $members_per_page = 50;
    
    $start = 0;
    $page = (int)getifset($_GET, 'page', 1);
    
    $total_pages = ceil(db_get_first_row('SELECT COUNT(*) FROM users') / $members_per_page);
    
    if($page < 1 || $page > $total_pages) $page = 1;
    
    $start = ($page - 1) * $members_per_page;
    
    $r_members = db_query('SELECT id, name, registered_time, is_admin, (SELECT rank_name FROM `groups` WHERE id = (SELECT group_id FROM user_groups WHERE user_id = users.id LIMIT 1) LIMIT 1) AS rank_title FROM users ORDER BY registered_time ASC LIMIT ' . $start . ', ' . $members_per_page);
    
    include(SHOW_TEMPLATE_FILE);
  }
  
}

/**
 * Token für den Passwort-Bestätigungslink. Wird mit der Passwortänderung ungültig (einmalig nutzbar).
 **/
function lostpassword_token($user, $exp)
{
  return substr(hash_hmac('sha256', 'lostpw|' . (int)$user->id . '|' . (int)$exp, $user->password . '<-|lp|->' . DB_PASSWORD . DB_NAME), 0, 40);
}
