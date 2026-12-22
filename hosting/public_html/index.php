<?php
declare(strict_types=1);
/**
 * Front door for the Book-Keeping.tax hosting package.
 *   book-keeping.tax            → the directory (../platform)
 *   everything else             → bookkeeper websites (Ledgerline: Johnson + tenant sites)
 * On the 20i preview address, visit /?__platform=1 to preview the directory (and /?__platform=0 to switch back).
 */
$host = strtolower((string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
if (str_starts_with($host, 'www.')) {
    header('Location: https://' . substr($host, 4) . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}
$isPreview = str_ends_with($host, '.stackstaging.com');
if ($isPreview && isset($_GET['__platform'])) {
    setcookie('bkt_preview', $_GET['__platform'] === '1' ? '1' : '0', ['path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    header('Location: /', true, 302);
    exit;
}
if ($host === 'book-keeping.tax' || ($isPreview && ($_COOKIE['bkt_preview'] ?? '') === '1')) {
    define('BKT_ROOT', dirname(__DIR__) . '/platform');
    require BKT_ROOT . '/public/index.php';
    return;
}
require __DIR__ . '/ledgerline.php';
