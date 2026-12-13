<?php
define('IN_HTN', 1);
// Session-ID und Berechtigung (level >= 5) werden in gres.php geprüft
include_once(__DIR__ . '/gres.php');
include_once(__DIR__ . '/layout.php');

//Standart Menü Ausgeben
createlayout_top('Administration');
include_once(__DIR__ . '/content.php');
createlayout_bottom();
