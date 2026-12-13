<?php
/*
 * compat.php - automatisch erzeugt (siehe README)
 *
 * HTN-Reloaded hat die Funktionen aus HTN 2.0/2.1 in Klassen verschoben
 * (include/*.php), viele Seiten rufen sie aber noch als globale Funktionen
 * auf (z.B. db_query(), getuser(), createlayout_top()). Diese Datei stellt
 * für jede Methode eine gleichnamige globale Funktion bereit. Funktionen,
 * die schon existieren (z.B. aus admin/layout.php), werden übersprungen.
 *
 * Neu erzeugen: siehe README (tools/genshim.php)
 */

if (!defined('IN_HTN')) {
  die('Hacking attempt');
}

/** Gemeinsame Instanz einer Hilfsklasse. */
if (!function_exists('htn_obj')) {
function htn_obj($class)
{
  static $objs = array();
  if (!isset($objs[$class])) $objs[$class] = new $class();
  return $objs[$class];
}
}

if (!function_exists('dbname')) {
function dbname($srvid = -1)
{
  return htn_obj('dbc')->dbname($srvid);
}
}

if (!function_exists('db_select')) {
function db_select($name)
{
  return htn_obj('dbc')->db_select($name);
}
}

if (!function_exists('db_query')) {
function db_query($q)
{
  return htn_obj('dbc')->db_query($q);
}
}

if (!function_exists('zeile')) {
function zeile($var)
{
  return htn_obj('gres')->zeile($var);
}
}

if (!function_exists('gFormatText')) {
function gFormatText(&$s)
{
  return htn_obj('gres')->gFormatText($s);
}
}

if (!function_exists('is_noranKINGuser')) {
function is_noranKINGuser($ix)
{
  return htn_obj('gres')->is_noranKINGuser($ix);
}
}

if (!function_exists('rem_esc_chars')) {
function rem_esc_chars($s)
{
  return htn_obj('gres')->rem_esc_chars($s);
}
}

if (!function_exists('random_string')) {
function random_string($chars = 6)
{
  return htn_obj('gres')->random_string($chars);
}
}

if (!function_exists('randomchar')) {
function randomchar()
{
  return htn_obj('gres')->randomchar();
}
}

if (!function_exists('no_')) {
function no_($code = -1)
{
  return htn_obj('gres')->no_($code);
}
}

if (!function_exists('NiceTime')) {
function NiceTime($ts = 0)
{
  return htn_obj('gres')->NiceTime($ts);
}
}

if (!function_exists('NiceTime_GetStr')) {
function NiceTime_GetStr($ts, $default)
{
  return htn_obj('gres')->NiceTime_GetStr($ts, $default);
}
}

if (!function_exists('NiceTime2')) {
function NiceTime2($ts = 0, $seconds = false, $zw = ' ', $end = '')
{
  return htn_obj('gres')->NiceTime2($ts, $seconds, $zw, $end);
}
}

if (!function_exists('NiceTime3')) {
function NiceTime3($ts = 0, $zw = ' um ')
{
  return htn_obj('gres')->NiceTime3($ts, $zw);
}
}

if (!function_exists('NiceTime4')) {
function NiceTime4($ts = 0, $zw = ' um ')
{
  return htn_obj('gres')->NiceTime4($ts, $zw);
}
}

if (!function_exists('calc_time')) {
function calc_time($start, $end = 0, $precision = 4)
{
  return htn_obj('gres')->calc_time($start, $end, $precision);
}
}

if (!function_exists('joinex')) {
function joinex($a, $trenn, $unique = true, $rtrim = false)
{
  return htn_obj('gres')->joinex($a, $trenn, $unique, $rtrim);
}
}

if (!function_exists('SubnetFromIP')) {
function SubnetFromIP($ip)
{
  return htn_obj('gres')->SubnetFromIP($ip);
}
}

if (!function_exists('simple_message')) {
function simple_message($msg, $type = 'warning')
{
  return htn_obj('gres')->simple_message($msg, $type);
}
}

if (!function_exists('xpoint')) {
function xpoint($v)
{
  return htn_obj('gres')->xpoint($v);
}
}

if (!function_exists('addpc')) {
function addpc($country, $usrid, $byid = true)
{
  return htn_obj('gres')->addpc($country, $usrid, $byid);
}
}

if (!function_exists('cleardir')) {
function cleardir($verz)
{
  return htn_obj('gres')->cleardir($verz);
}
}

if (!function_exists('delete_account')) {
function delete_account($usrid)
{
  return htn_obj('gres')->delete_account($usrid);
}
}

if (!function_exists('deletecluster')) {
function deletecluster($cid, $silent = false)
{
  return htn_obj('gres')->deletecluster($cid, $silent);
}
}

if (!function_exists('rem_e_callback')) {
function rem_e_callback($s)
{
  return htn_obj('gres')->rem_e_callback($s);
}
}

if (!function_exists('rem_emptys')) {
function rem_emptys(&$a)
{
  return htn_obj('gres')->rem_emptys($a);
}
}

if (!function_exists('dereferurl')) {
function dereferurl($url)
{
  return htn_obj('gres')->dereferurl($url);
}
}

if (!function_exists('processupgrades')) {
function processupgrades(&$pc, $savepc = true)
{
  return htn_obj('gres')->processupgrades($pc, $savepc);
}
}

if (!function_exists('itemmaxval')) {
function itemmaxval($id)
{
  return htn_obj('gres')->itemmaxval($id);
}
}

if (!function_exists('itemnextlevel')) {
function itemnextlevel($id, $curlevel)
{
  return htn_obj('gres')->itemnextlevel($id, $curlevel);
}
}

if (!function_exists('formatitemlevel')) {
function formatitemlevel($id, $val)
{
  return htn_obj('gres')->formatitemlevel($id, $val);
}
}

if (!function_exists('calc_mph')) {
function calc_mph($level, $factor)
{
  return htn_obj('gres')->calc_mph($level, $factor);
}
}

if (!function_exists('isavailb')) {
function isavailb($id, $pc)
{
  return htn_obj('gres')->isavailb($id, $pc);
}
}

if (!function_exists('isavailh')) {
function isavailh($id, $pc)
{
  return htn_obj('gres')->isavailh($id, $pc);
}
}

if (!function_exists('safeentities')) {
function safeentities($text)
{
  return htn_obj('gres')->safeentities($text);
}
}

if (!function_exists('numfmt')) {
function numfmt($num, $precision = 1)
{
  return htn_obj('gres')->numfmt($num, $precision);
}
}

if (!function_exists('human2int')) {
function human2int($input)
{
  return htn_obj('gres')->human2int($input);
}
}

if (!function_exists('get_file')) {
function get_file($filename)
{
  return htn_obj('get')->get_file($filename);
}
}

if (!function_exists('put_file')) {
function put_file($filename, $strContent)
{
  return htn_obj('get')->put_file($filename, $strContent);
}
}

if (!function_exists('get_filecount')) {
function get_filecount($verz)
{
  return htn_obj('get')->get_filecount($verz);
}
}

if (!function_exists('get_Cluster')) {
function get_Cluster($val, $by = 'id')
{
  return htn_obj('get')->get_Cluster($val, $by);
}
}

if (!function_exists('get_news')) {
function get_news()
{
  return htn_obj('get')->get_news();
}
}

if (!function_exists('get_pwd')) {
function get_pwd($id)
{
  return htn_obj('get')->get_pwd($id);
}
}

if (!function_exists('get_User')) {
function get_User($val, $by = 'id')
{
  return htn_obj('get')->get_User($val, $by);
}
}

if (!function_exists('get_lang')) {
function get_lang($id)
{
  return htn_obj('get')->get_lang($id);
}
}

if (!function_exists('get_PC')) {
function get_PC($id, $by = 'id')
{
  return htn_obj('get')->get_PC($id, $by);
}
}

if (!function_exists('get_Country')) {
function get_Country($type, $val)
{
  return htn_obj('get')->get_Country($type, $val);
}
}

if (!function_exists('get_PCPoints')) {
function get_PCPoints($pc, $mode = 'byid')
{
  return htn_obj('get')->get_PCPoints($pc, $mode);
}
}

if (!function_exists('get_IP')) {
function get_IP()
{
  return htn_obj('get')->get_IP();
}
}

if (!function_exists('get_nextramlevel')) {
function get_nextramlevel($stage)
{
  return htn_obj('get')->get_nextramlevel($stage);
}
}

if (!function_exists('get_nextcpulevel')) {
function get_nextcpulevel($stage)
{
  return htn_obj('get')->get_nextcpulevel($stage);
}
}

if (!function_exists('get_lastcpulevel')) {
function get_lastcpulevel($stage)
{
  return htn_obj('get')->get_lastcpulevel($stage);
}
}

if (!function_exists('get_TableInfo')) {
function get_TableInfo($table, $db = '')
{
  return htn_obj('get')->get_TableInfo($table, $db);
}
}

if (!function_exists('get_OnlineUserCnt')) {
function get_OnlineUserCnt($server)
{
  return htn_obj('get')->get_OnlineUserCnt($server);
}
}

if (!function_exists('get_gdph')) {
function get_gdph($_pc = '')
{
  return htn_obj('get')->get_gdph($_pc);
}
}

if (!function_exists('get_maxbb')) {
function get_maxbb($_pc = '')
{
  return htn_obj('get')->get_maxbb($_pc);
}
}

if (!function_exists('get_maxmailsforuser')) {
function get_maxmailsforuser($box, $bigacc = 'no')
{
  return htn_obj('get')->get_maxmailsforuser($box, $bigacc);
}
}

if (!function_exists('get_maxmails')) {
function get_maxmails($box)
{
  return htn_obj('get')->get_maxmails($box);
}
}

if (!function_exists('get_iteminfo')) {
function get_iteminfo($key, $stage)
{
  return htn_obj('get')->get_iteminfo($key, $stage);
}
}

if (!function_exists('get_checkedmail_str')) {
function get_checkedmail_str($boxid, $prefix = 'c')
{
  return htn_obj('get')->get_checkedmail_str($boxid, $prefix);
}
}

if (!function_exists('badsession')) {
function badsession($s)
{
  return htn_obj('ingame')->badsession($s);
}
}

if (!function_exists('SetUserVal')) {
function SetUserVal($name, $val, $usr = -1)
{
  return htn_obj('ingame')->SetUserVal($name, $val, $usr);
}
}

if (!function_exists('SaveUserData')) {
function SaveUserData()
{
  return htn_obj('ingame')->SaveUserData();
}
}

if (!function_exists('SaveUser')) {
function SaveUser($usrid, $usr)
{
  return htn_obj('ingame')->SaveUser($usrid, $usr);
}
}

if (!function_exists('SaveCluster')) {
function SaveCluster($id, $dat)
{
  return htn_obj('ingame')->SaveCluster($id, $dat);
}
}

if (!function_exists('SavePC')) {
function SavePC($pcid, $pc)
{
  return htn_obj('ingame')->SavePC($pcid, $pc);
}
}

if (!function_exists('cscodetostring')) {
function cscodetostring($code)
{
  return htn_obj('ingame')->cscodetostring($code);
}
}

if (!function_exists('duration_faktor')) {
function duration_faktor($cpu, $ram)
{
  return htn_obj('ingame')->duration_faktor($cpu, $ram);
}
}

if (!function_exists('IDToName')) {
function IDToName($id)
{
  return htn_obj('ingame')->IDToName($id);
}
}

if (!function_exists('AddSysMsg')) {
function AddSysMsg($user, $msg, $save = true)
{
  return htn_obj('ingame')->AddSysMsg($user, $msg, $save);
}
}

if (!function_exists('isattackallowed')) {
function isattackallowed(&$ret, &$ret2)
{
  return htn_obj('ingame')->isattackallowed($ret, $ret2);
}
}

if (!function_exists('write_pc_list')) {
function write_pc_list($usrid)
{
  return htn_obj('ingame')->write_pc_list($usrid);
}
}

if (!function_exists('tIsAvail')) {
function tIsAvail($key, $_pc = -1)
{
  return htn_obj('ingame')->tIsAvail($key, $_pc);
}
}

if (!function_exists('is_pc_attackable')) {
function is_pc_attackable($pcdat)
{
  return htn_obj('ingame')->is_pc_attackable($pcdat);
}
}

if (!function_exists('menu_entry')) {
function menu_entry($url, $text, $help = '', $em = '', $emclass = '', $selftags = false, $inatag = '')
{
  return htn_obj('layout')->menu_entry($url, $text, $help, $em, $emclass, $selftags, $inatag);
}
}

if (!function_exists('basicheader')) {
function basicheader($title)
{
  return htn_obj('layout')->basicheader($title);
}
}

if (!function_exists('basicfooter')) {
function basicfooter()
{
  return htn_obj('layout')->basicfooter();
}
}

if (!function_exists('createlayout_top')) {
function createlayout_top($title = 'HackTheNet', $nomenu = false)
{
  return htn_obj('layout')->createlayout_top($title, $nomenu);
}
}

if (!function_exists('createlayout_bottom')) {
function createlayout_bottom()
{
  return htn_obj('layout')->createlayout_bottom();
}
}

if (!function_exists('showdoc')) {
function showdoc($te, $fn)
{
  return htn_obj('layout')->showdoc($te, $fn);
}
}

if (!function_exists('infobox')) {
function infobox($titel, $class, $text, $param = 'class')
{
  return htn_obj('game')->infobox($titel, $class, $text, $param);
}
}

if (!function_exists('showinfo')) {
function showinfo($id, $txt, $val = -1)
{
  return htn_obj('game')->showinfo($id, $txt, $val);
}
}

if (!function_exists('br')) {
function br()
{
  return htn_obj('game')->br();
}
}

if (!function_exists('mmitem')) {
function mmitem($name, $id, $av, $f)
{
  return htn_obj('game')->mmitem($name, $id, $av, $f);
}
}

if (!function_exists('updredir')) {
function updredir($x = '')
{
  return htn_obj('game')->updredir($x);
}
}

if (!function_exists('buildinfo')) {
function buildinfo($id)
{
  return htn_obj('game')->buildinfo($id);
}
}

if (!function_exists('mail_format_text')) {
function mail_format_text($str, $xnl2br = true)
{
  return htn_obj('mail')->mail_format_text($str, $xnl2br);
}
}

if (!function_exists('newmailcount')) {
function newmailcount($save = true)
{
  return htn_obj('mail')->newmailcount($save);
}
}

if (!function_exists('maillist')) {
function maillist($boxid)
{
  return htn_obj('mail')->maillist($boxid);
}
}

if (!function_exists('newmailform')) {
function newmailform($recip = '', $subject = '', $text = '', $xnl2br = true)
{
  return htn_obj('mail')->newmailform($recip, $subject, $text, $xnl2br);
}
}

if (!function_exists('transmit2_mail_list')) {
function transmit2_mail_list($box)
{
  return htn_obj('mail')->transmit2_mail_list($box);
}
}

if (!function_exists('transmit3_addbox')) {
function transmit3_addbox($box)
{
  return htn_obj('mail')->transmit3_addbox($box);
}
}

if (!function_exists('check_email')) {
function check_email($email)
{
  return htn_obj('mail')->check_email($email);
}
}

if (!function_exists('savemycluster')) {
function savemycluster()
{
  return htn_obj('cluster')->savemycluster();
}
}

if (!function_exists('nocluster')) {
function nocluster()
{
  return htn_obj('cluster')->nocluster();
}
}

if (!function_exists('stat_list_item')) {
function stat_list_item($id, $c)
{
  return htn_obj('cluster')->stat_list_item($id, $c);
}
}

if (!function_exists('xpcinfo')) {
function xpcinfo($item, $ix_usrid, $ix_pcid)
{
  return htn_obj('cluster')->xpcinfo($item, $ix_usrid, $ix_pcid);
}
}

if (!function_exists('battle_table')) {
function battle_table($dir)
{
  return htn_obj('cluster')->battle_table($dir);
}
}

if (!function_exists('cvCodeToString')) {
function cvCodeToString($code)
{
  return htn_obj('cluster')->cvCodeToString($code);
}
}

if (!function_exists('conventlist')) {
function conventlist($cid)
{
  return htn_obj('cluster')->conventlist($cid);
}
}

if (!function_exists('ext_conventlist')) {
function ext_conventlist()
{
  return htn_obj('cluster')->ext_conventlist();
}
}

if (!function_exists('listboard')) {
function listboard($boxid)
{
  return htn_obj('cboard')->listboard($boxid);
}
}

if (!function_exists('show_beitrag')) {
function show_beitrag($data)
{
  return htn_obj('cboard')->show_beitrag($data);
}
}

if (!function_exists('LoadSmilies')) {
function LoadSmilies()
{
  return htn_obj('cboard')->LoadSmilies();
}
}

if (!function_exists('formatText')) {
function formatText($s)
{
  return htn_obj('cboard')->formatText($s);
}
}

if (!function_exists('showform')) {
function showform($action = 'addthread')
{
  return htn_obj('cboard')->showform($action);
}
}

if (!function_exists('list_items')) {
function list_items($g)
{
  return htn_obj('abook')->list_items($g);
}
}

if (!function_exists('admin_list')) {
function admin_list($ix)
{
  return htn_obj('abook')->admin_list($ix);
}
}

if (!function_exists('checknick')) {
function checknick($nick)
{
  return htn_obj('pub')->checknick($nick);
}
}

if (!function_exists('stats')) {
function stats($server)
{
  return htn_obj('pub')->stats($server);
}
}

if (!function_exists('generateMnemonicPassword')) {
function generateMnemonicPassword()
{
  return htn_obj('pub')->generateMnemonicPassword();
}
}

if (!function_exists('server_update_points')) {
function server_update_points($server)
{
  return htn_obj('points')->server_update_points($server);
}
}

if (!function_exists('getfile')) {
function getfile($filename)
{
  return htn_obj('get')->get_file($filename);
}
}

if (!function_exists('getfilecount')) {
function getfilecount($verz)
{
  return htn_obj('get')->get_filecount($verz);
}
}

if (!function_exists('getCluster')) {
function getCluster($val, $by = 'id')
{
  return htn_obj('get')->get_Cluster($val, $by);
}
}

if (!function_exists('getnews')) {
function getnews()
{
  return htn_obj('get')->get_news();
}
}

if (!function_exists('getpwd')) {
function getpwd($id)
{
  return htn_obj('get')->get_pwd($id);
}
}

if (!function_exists('getUser')) {
function getUser($val, $by = 'id')
{
  return htn_obj('get')->get_User($val, $by);
}
}

if (!function_exists('getlang')) {
function getlang($id)
{
  return htn_obj('get')->get_lang($id);
}
}

if (!function_exists('getPC')) {
function getPC($id, $by = 'id')
{
  return htn_obj('get')->get_PC($id, $by);
}
}

if (!function_exists('getCountry')) {
function getCountry($type, $val)
{
  return htn_obj('get')->get_Country($type, $val);
}
}

if (!function_exists('getPCPoints')) {
function getPCPoints($pc, $mode = 'byid')
{
  return htn_obj('get')->get_PCPoints($pc, $mode);
}
}

if (!function_exists('getIP')) {
function getIP()
{
  return htn_obj('get')->get_IP();
}
}

if (!function_exists('getnextramlevel')) {
function getnextramlevel($stage)
{
  return htn_obj('get')->get_nextramlevel($stage);
}
}

if (!function_exists('getnextcpulevel')) {
function getnextcpulevel($stage)
{
  return htn_obj('get')->get_nextcpulevel($stage);
}
}

if (!function_exists('getlastcpulevel')) {
function getlastcpulevel($stage)
{
  return htn_obj('get')->get_lastcpulevel($stage);
}
}

if (!function_exists('getTableInfo')) {
function getTableInfo($table, $db = '')
{
  return htn_obj('get')->get_TableInfo($table, $db);
}
}

if (!function_exists('getOnlineUserCnt')) {
function getOnlineUserCnt($server)
{
  return htn_obj('get')->get_OnlineUserCnt($server);
}
}

if (!function_exists('getgdph')) {
function getgdph($_pc = '')
{
  return htn_obj('get')->get_gdph($_pc);
}
}

if (!function_exists('getmaxbb')) {
function getmaxbb($_pc = '')
{
  return htn_obj('get')->get_maxbb($_pc);
}
}

if (!function_exists('getmaxmailsforuser')) {
function getmaxmailsforuser($box, $bigacc = 'no')
{
  return htn_obj('get')->get_maxmailsforuser($box, $bigacc);
}
}

if (!function_exists('getmaxmails')) {
function getmaxmails($box)
{
  return htn_obj('get')->get_maxmails($box);
}
}

if (!function_exists('getiteminfo')) {
function getiteminfo($key, $stage)
{
  return htn_obj('get')->get_iteminfo($key, $stage);
}
}

if (!function_exists('getcheckedmail_str')) {
function getcheckedmail_str($boxid, $prefix = 'c')
{
  return htn_obj('get')->get_checkedmail_str($boxid, $prefix);
}
}

if (!function_exists('file_get')) {
function file_get($filename)
{
  return htn_obj('get')->get_file($filename);
}
}

if (!function_exists('file_put')) {
function file_put($filename, $strContent)
{
  return htn_obj('get')->put_file($filename, $strContent);
}
}
