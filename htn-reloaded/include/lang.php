<?php

class lang
{
    public function includeLang($SelLanguage, $filename, $ext = '.lng')
    {
        global $lang;

        // Nur bekannte Sprachen und Dateinamen ohne ".." zulassen
        if (!preg_match('/^[a-z]{2}$/', (string)$SelLanguage))
            $SelLanguage = 'de';
        if (!preg_match('~^[a-z0-9_]+(/[a-z0-9_]+)*$~i', (string)$filename))
            return false;
        $file = site_path . 'lang/' . $SelLanguage . '/' . $filename . $ext;
        if (!is_file($file))
            return false;
        include ($file);
        return true;
    }
}
?>
