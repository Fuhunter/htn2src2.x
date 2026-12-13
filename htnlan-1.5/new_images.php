<?php
// Erzeugt die Anti-Bot-Bilder (Captchas) für den Login.
// Wird von install.php und newround.php eingebunden.
if(!defined('IN_HTN')) die('Hacking attempt');
include_once 'config.php';
include_once 'dbres.php';

if(!htn_db_open()) die('Datenbankzugriff gescheitert!');
db_raw_query('TRUNCATE TABLE verify_imgs;');

$verz='verifyimgs';

$h=@opendir($verz);
  while($fn=@readdir($h)) {
    if(@is_file($verz.'/'.$fn) && substr($fn,0,1)!='.' && substr($fn,-4)=='.png') {
      @unlink($verz.'/'.$fn);
    }
  }
@closedir($h);

if(!function_exists('randomx')) {
function RandomX($chars=6,$cs=true) { //------------------------ RandomX --------------------------
$alphabet='123456789abcdefghijklmnopqrstuvwxyz'.($cs ? 'ABCDEFGHIJKLMNOPQRSTUVWXYZ' : '');
$s='';
for($i=0;$i<$chars;$i++) $s.=$alphabet[random_int(0,strlen($alphabet)-1)];
return $s;
}
}

#header('content-type: image/png');

$fonts=array();
$fonts[0]=@imageloadfont('data/almosnow.gdf');
$fonts[1]=@imageloadfont('data/atommicclock.gdf');
foreach($fonts as $fi=>$fnt) if($fnt===false) $fonts[$fi]=5; # eingebaute GD-Schrift als Ersatz
#$fonts[1]=imageloadfont('data/borringlesson.gdf');
#$fonts[2]=imageloadfont('data/caveman.gdf');
#$fonts[2]=imageloadfont('data/crass.gdf');
#$fonts[1]=imageloadfont('data/ennobled.gdf');

$chars='';

function print_char($x)
{
  global $hImg, $fonts, $chars, $clr_ix;
  
  switch(mt_rand(0,2))
  {
  case 0:
    $char=chr(mt_rand(65, 90));
    $hFont=mt_rand(0,count($fonts)-1);
    break;
  case 1:
    $char=mt_rand(0, 9);
    $hFont=0;
    break;
  case 2:
    $char=chr(mt_rand(97, 122));
    $hFont=mt_rand(0,count($fonts)-1);
    break;
  }
  
  $chars.=$char;
  
  if($clr_ix == 0)
  {
    $forecolor=imagecolorallocate($hImg, mt_rand(0,255), mt_rand(0,100), 0);
  }
  else
  {
    $forecolor=imagecolorallocate($hImg, mt_rand(0,255), 255, mt_rand(0,255));
  }
  
  $hFont=$fonts[$hFont];
  $y=mt_rand(min(1, 50-imagefontheight($hFont)), max(1, 50-imagefontheight($hFont)));
  
  imagestring($hImg, $hFont, $x, $y, $char, $forecolor);
}
  

for($i=0; $i<1000; $i++)
{
  
  $hImg=imagecreate(100, 50);
  
  $clr_ix=mt_rand(0,1);
  if($clr_ix == 1)
  {
    $bgcolor=imagecolorallocate($hImg, mt_rand(0,255), mt_rand(0,100), 0);
  }
  else
  {
    $bgcolor=imagecolorallocate($hImg, mt_rand(0,255), 255, mt_rand(0,255));
  }
  
  ImageFill($hImg, 0, 0, $bgcolor);
  
  //int imagestring ( int im, int font, int x, int y, string s, int col)

imageline ($hImg, mt_rand(-100, 1), mt_rand(-50,100), mt_rand(100,200), mt_rand(-50, 100), 1);
imageline ($hImg, mt_rand(-100, 1), mt_rand(-50, 100), mt_rand(100,200), mt_rand(-50, 100), 2);
imageline ($hImg, mt_rand(-100, 1), mt_rand(-50, 100), mt_rand(100,200), mt_rand(-50, 100), 3);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 10, 10, 2);
#imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 20, 20, 2);
#imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 30, 30, 2);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 2);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 3);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 1);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 2);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 3);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 1);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 2);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 3);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 1);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 2);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 3);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 1);

imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 2);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 3);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 1);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 2);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 3);
imageellipse($hImg, mt_rand(1, 100), mt_rand(1, 50), 1, 1, 1);

  
  $chars='';
  print_char(mt_rand(1, 10));
  print_char(mt_rand(35, 40));
  print_char(mt_rand(60, 70));
  
  $key=randomx(6);
  
  db_raw_query('INSERT INTO verify_imgs (`key`, `chars`) VALUES(\''.db_escape($key).'\', \''.db_escape($chars).'\');');
  
  imagepng($hImg, 'verifyimgs/'.$key.'.png');
}
echo '<p>Anti-Bot Bilder wurden erstellt</p>';

?>
