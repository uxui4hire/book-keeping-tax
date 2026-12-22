<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');
define('STORAGE', ROOT . '/storage');
define('DATA', ROOT . '/data');

$GLOBALS['p'] = require ROOT . '/config/platform.php';
$local = ROOT . '/config/local.php';
$GLOBALS['cfg'] = array_merge(require ROOT . '/config/local.example.php', is_file($local) ? require $local : []);
if (!empty($GLOBALS['cfg']['staging'])) { $GLOBALS['p']['staging'] = true; }

require APP . '/lib/helpers.php';
date_default_timezone_set(cfg('timezone') ?: 'America/New_York');
foreach (['uploads/logos', 'logs', 'cache/og'] as $d) {
    if (!is_dir(STORAGE . "/$d")) { @mkdir(STORAGE . "/$d", 0750, true); }
}

spl_autoload_register(function (string $class): void {
    $f = APP . '/lib/' . $class . '.php';
    if (is_file($f)) { require $f; return; }
    if (str_starts_with($class, 'Mk') && is_file($f = APP . '/mailkit/lib/' . $class . '.php')) { require $f; }
});

if (PHP_SAPI !== 'cli') {
    $secure = is_https();
    session_name('bkt_session');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    header('Permissions-Policy: geolocation=(self), camera=(), microphone=()');
    if (p('staging')) { header('X-Robots-Tag: noindex, nofollow'); }
}

DB::migrate();
