<?php
// Erzeugt die 1000 Anti-Bot-Bilder (GD) neu.
// Aufruf per CLI: php new_images.php [server]
// oder per HTTP mit ?code=<HTN_CAPTCHA_CODE> (nur wenn die Umgebungsvariable gesetzt ist).
// Fehlende Bilder erzeugt ingame.php auch selbst, dieser Aufruf ist optional.

ignore_user_abort(false);
set_time_limit(1200);

define('IN_HTN', 1);
include 'gres.php';

if (PHP_SAPI === 'cli') {
    $server = (int)($argv[1] ?? 1);
} else {
    $secret_code = (string)getenv('HTN_CAPTCHA_CODE');
    if ($secret_code === '' || !hash_equals($secret_code, (string)($_GET['code'] ?? ''))) {
        http_response_code(403);
        exit;
    }
    $server = (int)($_GET['server'] ?? 1);
}
if ($server == 0) $server = 1;
db_select(dbname($server));
db_query('TRUNCATE TABLE verifyimgs');

for ($i = 1; $i <= 1000; $i++) {
    htn_captcha_make($server, $i);
}
echo "ok\n";
