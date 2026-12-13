<?php
// Alle Fehler anzeigen
//error_reporting (E_ALL);

if (!defined('DIRSEP')) define('DIRSEP', DIRECTORY_SEPARATOR);
$site_path = dirname(__FILE__) . DIRSEP . '..' . DIRSEP;
if (!defined('site_path')) define('site_path', $site_path);

// Klassen aus include/<klasse>.php automatisch laden
spl_autoload_register(function ($class_name) {
	$file = site_path . 'include' . DIRSEP . strtolower($class_name) . '.php';
	if (is_file($file)) {
		include_once $file;
	}
});
