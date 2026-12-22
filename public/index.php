<?php
declare(strict_types=1);

// Works in the repo layout (public/ beside app/) and on hosting where this file is required by a dispatcher.
$base = defined('BKT_ROOT') ? BKT_ROOT : dirname(__DIR__);
require $base . '/app/bootstrap.php';

set_exception_handler(function (Throwable $e) {
    storage_log('error.log', get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) { http_response_code(500); }
    echo view('site/error', ['code' => 500, 'title' => 'Something went wrong', 'msg' => 'Please try again in a moment.', 'seo' => ['title' => 'Error', 'robots' => 'noindex']], 'site');
});

$router = new Router();
require APP . '/routes.php';
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
