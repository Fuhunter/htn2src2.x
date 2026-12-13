<?php

class dbc
{
    public function dbname($srvid = -1)
    {
        global $database_prefix, $database_suffix, $enable_multi_server_support, $database_name;
        if ($enable_multi_server_support)
        {
            return $database_prefix . $srvid . $database_suffix;
        } else
        {
            return $database_name;
        }
    }

    public function db_select($name)
    {
        $r = db_select_db($name);
        if ($r == false)
        {
            error_log('HTN: cannot select database ' . $name . ': ' . db_error());
            die('Fehler beim Auswaehlen der DB!');
        }
        return $r;
    }

    public function db_query($q)
    {
        global $_query_cnt;

        $r = db_raw_query($q);
        $_query_cnt = (int)$_query_cnt + 1;
        if ($r === false)
        {
            error_log('HTN SQL error: ' . db_error() . ' in query: ' . $q);
            if (defined('HTN_DEBUG') && HTN_DEBUG)
                die('<tt>' . htmlspecialchars($q) . '</tt><br />caused an error:<br />' . htmlspecialchars(db_error()));
            die('Datenbankfehler! Bitte nochmal probieren.');
        }
        return $r;
    }

}
