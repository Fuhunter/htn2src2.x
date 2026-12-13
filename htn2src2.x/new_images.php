<?php
/*
 * Erzeugt neue Sicherheitscodes für die Session-Bestätigung.
 * Die Bilder selbst zeichnet verify.php bei Bedarf (siehe captchares.php),
 * daher werden hier nur die 1000 Codes in der Tabelle verifyimgs erneuert.
 *
 * Nur auf der Kommandozeile im Spielverzeichnis aufrufbar:
 *   php new_images.php [server]
 */

if (PHP_SAPI !== 'cli') exit;

define('IN_HTN',1);
include_once 'gres.php';
include_once 'captchares.php';

$server = (int)($argv[1] ?? 1);
if($server == 0) $server = 1;
db_select(dbname($server));
db_query('TRUNCATE TABLE verifyimgs');

for($i=1; $i<=1000; $i++)
{
  db_query('INSERT INTO verifyimgs SET id=' . $i . ', chars=\''. db_escape(htn_captcha_random_chars()) . '\'');
}
echo "ok\n";
