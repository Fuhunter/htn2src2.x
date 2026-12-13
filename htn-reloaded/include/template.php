<?php 
/***
* Template Klasse
* @version 1.1 
* @author Splasch
**/ 
class Template
{
   protected $template;  /* Template Inhalt */ 
   protected $templateDir;	// Der Ordner in dem sich die Template-Dateien befinden.
   
/**
* Klassen aufruf - Lade Template file von $path
* @param Str $path
*/
public function __construct($path = '')
{
 if (file_exists($path) == false)
  {
   throw new Exception ('Template File nicht gefunden path: `' . $path . '`');
  }
 if ($tpl = file_get_contents($path))
  {
    $this->templateDir=dirname($path)."/";
    $this->replace($tpl); 
  }
}

/**
* replace() - Ersetzt platzhalter für includierte Files und Kommentaren
* @param Str $str enthält der Template
* @return String
*/
protected function replace($str)
{// Includes ersetzen ( {include="..."} ), max. 10 Ebenen tief
 $pattern = '/\{include="([A-Za-z0-9_\-\/]+)"\}/sU';
 for ($depth = 0; $depth < 10 && preg_match($pattern, $str); $depth++)
 {
  $str = preg_replace_callback($pattern, function ($m) {
    if (strpos($m[1], '..') !== false) return '';
    $file = $this->templateDir . $m[1] . '.tpl';
    if (!is_file($file))
    {
      throw new Exception('Template File nicht gefunden path: `' . $file . '`');
    }
    return (string)file_get_contents($file);
  }, $str);
 }
 // Kommentare löschen
 $str = preg_replace('/\{\*.*\*\}/sU', '', $str);

 $this->template=$str;
}

/**
* __set() - Ersetze den Platzhalter mit dem Inhalt der Variable $replacement
* @param Str $placeholder
* @param Str $replacement
*/
public function __set($placeholder, $replacement)
{
 $this->template = str_replace('{$'.$placeholder.'}', (string)$replacement, $this->template);
 # Wenn Include im Template ist neu Parsen
 if (preg_match('/\{include="[^"]*"\}/sU', $this->template))
 {
  $this->replace($this->template);
 } //ende preg_match
} //ende Set

/**
* Ersetze Sprachkonstante Variablen ({L_NAME}) mit einem Text aus $lang
* @param array $lang
*/

function replaceLanguage($lang)
{
 $lang = is_array($lang) ? $lang : array();
 $this->template = preg_replace_callback('/\{L_([A-Za-z0-9_]+)\}/sU', function ($m) use ($lang) {
   return (string)($lang[strtolower($m[1])] ?? '');
 }, $this->template);
 $this->replace($this->template);
}


/**
* getTpl() - Gibt den Template Inhalt zurück
* @return String
*/
public function getTpl()
{
  return $this->template;
}

} // Klasse ende
?>
