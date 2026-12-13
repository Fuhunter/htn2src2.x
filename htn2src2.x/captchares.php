<?php
/*
 * captchares.php - Sicherheitscode-Bilder ("Anti-Bot-Bildchen")
 *
 * Früher mussten die Bilder mit new_images.php vorab als PNG-Dateien
 * erzeugt werden. Jetzt wird nur der Code in der Tabelle verifyimgs
 * gespeichert und das Bild bei Bedarf mit GD gezeichnet.
 *
 * Der Dateiname endet auf "res.php" und ist per .htaccess gesperrt.
 */

if (!defined('IN_HTN')) {
  die('Hacking attempt');
}

/** Liefert den Code zu Bild Nr. $ix und legt ihn bei Bedarf an. */
function htn_captcha_code($ix)
{
  $ix = (int)$ix;
  $r = db_query('SELECT `chars` FROM `verifyimgs` WHERE `id`=' . $ix . ' LIMIT 1');
  if (db_num_rows($r) > 0) return (string)db_result($r, 0, 'chars');
  $chars = htn_captcha_random_chars();
  db_query('REPLACE INTO `verifyimgs` SET `id`=' . $ix . ', `chars`=\'' . db_escape($chars) . '\'');
  return $chars;
}

/** Drei zufällige Zeichen (Groß-/Kleinbuchstaben, Ziffern) wie im Original. */
function htn_captcha_random_chars()
{
  $chars = '';
  for ($i = 0; $i < 3; $i++) {
    switch (random_int(0, 2)) {
      case 0: $chars .= chr(random_int(65, 90)); break;
      case 1: $chars .= (string)random_int(0, 9); break;
      default: $chars .= chr(random_int(97, 122)); break;
    }
  }
  return $chars;
}

/** Zeichnet den Code als PNG (100x50) und gibt die Bilddaten zurück. */
function htn_captcha_png($chars)
{
  $fonts = array();
  foreach (array('data/atommicclock.gdf', 'data/backlash.gdf') as $f) {
    $font = @imageloadfont($f);
    if ($font !== false) $fonts[] = $font;
  }
  if (count($fonts) == 0) $fonts[] = 5; # eingebaute GD-Schrift

  $img = imagecreate(100, 50);
  $clr_ix = mt_rand(0, 1);
  if ($clr_ix == 1) imagecolorallocate($img, mt_rand(0, 255), mt_rand(0, 100), 0);
  else imagecolorallocate($img, mt_rand(0, 255), 255, mt_rand(0, 255));

  $xpos = array(mt_rand(1, 10), mt_rand(35, 40), mt_rand(60, 70));
  for ($i = 0; $i < strlen($chars) && $i < 3; $i++) {
    $char = $chars[$i];
    # Ziffern nur mit der ersten Schrift, wie in new_images.php
    $font = ctype_digit($char) ? $fonts[0] : $fonts[mt_rand(0, count($fonts) - 1)];
    if ($clr_ix == 0) $fg = imagecolorallocate($img, mt_rand(0, 255), mt_rand(0, 100), 0);
    else $fg = imagecolorallocate($img, mt_rand(0, 255), 255, mt_rand(0, 255));
    $y = mt_rand(1, max(1, 50 - imagefontheight($font)));
    imagestring($img, $font, $xpos[$i], $y, $char, $fg);
  }

  ob_start();
  imagepng($img);
  return ob_get_clean();
}
