<?php
/**
 * Macht einen registrierten Benutzer zum Administrator (Kommandozeile).
 *
 *   php make_admin.php <Nickname>
 *   docker compose exec web php /var/www/html/forum/make_admin.php <Nickname>
 *
 * Das htnBB hat keine Oberfläche dafür; vorher musste man die Datenbank per Hand ändern.
 **/
if(PHP_SAPI !== 'cli')
{
  http_response_code(404);
  exit;
}

define('IN_BB', 1);
chdir(__DIR__);
require 'core/config.php';
require 'core/common_functions.php';
require 'core/burningboard.inc.php';

$nick = $argv[1] ?? '';
if($nick === '')
{
  fwrite(STDERR, "Aufruf: php make_admin.php <Nickname>\n");
  exit(1);
}

db_connect();
$id = (int)db_get_first_row('SELECT id FROM users WHERE name = \'' . prepare_string_for_query($nick) . '\' LIMIT 1');
if($id == 0)
{
  fwrite(STDERR, "Benutzer '$nick' gibt es nicht (erst registrieren und aktivieren).\n");
  exit(1);
}

db_query('UPDATE users SET is_admin = 1 WHERE id = ' . $id);
if(!db_get_first_row('SELECT COUNT(*) FROM user_groups WHERE user_id = ' . $id . ' AND group_id = ' . ADMIN_GROUP))
{
  db_query('UPDATE user_groups SET is_main_group = 0 WHERE user_id = ' . $id);
  db_query('INSERT INTO user_groups SET user_id = ' . $id . ', group_id = ' . ADMIN_GROUP . ', is_main_group = 1');
}
echo "$nick ist jetzt Administrator.\n";
