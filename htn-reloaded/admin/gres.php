<?php
/*
 * Startet die Administration: lädt das Spiel (config.php, Datenbank,
 * Hilfsfunktionen) und prüft die Session-ID. Zugang haben nur Accounts
 * mit level >= 5, die gerade eingeloggt sind.
 *
 * Früher stand hier eine eigene Kopie aller Hilfsfunktionen aus HTN 2.0.
 */
if (!defined('IN_HTN'))
{
  die('Hacking attempt');
}
define('HTN_ADMIN', 1);

// Alle Pfade (data/...) beziehen sich auf das Spielverzeichnis
chdir(dirname(__DIR__));

// Admin-Layout zuerst, dann die Spiel-Funktionen (compat.php überspringt
// Funktionen, die es schon gibt, z.B. createlayout_top())
include_once __DIR__ . '/layout.php';
include_once dirname(__DIR__) . '/gres.php';

$sid = (string)($_GET['sid'] ?? ($_POST['sid'] ?? ''));
if (!preg_match('/^[0-9][a-z0-9]+$/i', $sid))
{
  header('HTTP/1.0 403 Forbidden');
  die('Ungültige Session-ID!');
}

$server = (int)$sid[0];
$dbc->db_select($dbc->dbname($server));
$DATADIR = 'data/_server' . $server;
$no_ranking_users = $no_ranking_users['server' . $server] ?? '';
$no_ranking_cluster = $no_ranking_cluster['server' . $server] ?? 0;

$usr = db_fetch_assoc(db_query('SELECT * FROM users WHERE sid=\'' . db_escape($sid) . '\' LIMIT 1'));
$get = new get();
$ip = $get->get_IP();
$ip = ($ip['proxy'] == '' ? $ip['ip'] : $ip['ip'] . ' over ' . $ip['proxy']);
if (!$usr || !htn_sk_check($server, $usr['id']) || (int)$usr['level'] < 5 || ($usr['sid_ip'] != $ip && $usr['sid_ip'] != 'noip')
  || $usr['login_time'] < time() - 5 * 3600 || $usr['sid_lastcall'] < time() - 3600)
{
  header('HTTP/1.0 403 Forbidden');
  die('Kein Zugriff! Bitte als Administrator neu einloggen.');
}
$usrid = $usr['id'];
$STYLESHEET = $usr['stylesheet'];
