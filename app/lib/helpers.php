<?php
declare(strict_types=1);

function p(?string $key = null, $default = null)
{
    $cur = $GLOBALS['p'];
    if ($key === null) { return $cur; }
    foreach (explode('.', $key) as $k) {
        if (!is_array($cur) || !array_key_exists($k, $cur)) { return $default; }
        $cur = $cur[$k];
    }
    return $cur;
}

function cfg(string $key, $default = null)
{
    $v = $GLOBALS['cfg'][$key] ?? null;
    return ($v === null || $v === '') ? $default : $v;
}

function setting(string $key, $default = null)
{
    if (!isset($GLOBALS['__settings'])) {
        $GLOBALS['__settings'] = [];
        try { foreach (DB::all('SELECT key, value FROM settings') as $r) { $GLOBALS['__settings'][$r['key']] = $r['value']; } } catch (Throwable $e) {}
    }
    $v = $GLOBALS['__settings'][$key] ?? null;
    return ($v === null || $v === '') ? $default : $v;
}

function set_setting(string $key, ?string $value): void
{
    DB::run('INSERT INTO settings(key, value) VALUES(?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value', [$key, $value]);
    $GLOBALS['__settings'][$key] = $value;
}

function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/** Absolute URL on the host being served (works on previews). */
function url(string $path = '/'): string
{
    $base = rtrim((string)p('site_url'), '/');
    if (PHP_SAPI !== 'cli' && !empty($_SERVER['HTTP_HOST'])) { $base = (is_https() ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']; }
    return $base . '/' . ltrim($path, '/');
}

/** Canonical URL: always the production domain. */
function canon(string $path = '/'): string { return rtrim((string)p('site_url'), '/') . '/' . ltrim($path, '/'); }

function asset(string $path): string
{
    $f = public_dir() . '/_bk/' . ltrim($path, '/');
    $v = is_file($f) ? substr((string)filemtime($f), -6) : '1';
    return '/_bk/' . ltrim($path, '/') . '?v=' . $v;
}

function public_dir(): string
{
    static $d = null;
    if ($d === null) {
        foreach ([dirname((string)($_SERVER['SCRIPT_FILENAME'] ?? '')), ROOT . '/public', dirname(ROOT) . '/public_html'] as $c) {
            if ($c && is_dir($c . '/_bk')) { $d = $c; break; }
        }
        $d ??= ROOT . '/public';
    }
    return $d;
}

function redirect(string $to, int $code = 302): never { header('Location: ' . $to, true, $code); exit; }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(20)); }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) { http_response_code(419); exit('Your session expired. Please go back, refresh and try again.'); }
}

function flash(?string $msg = null, string $type = 'ok')
{
    if ($msg !== null) { $_SESSION['flash'] = ['msg' => $msg, 'type' => $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

function old(string $k, string $d = ''): string { return e($_POST[$k] ?? $d); }
function now(): string { return date('Y-m-d H:i:s'); }
function client_ip(): string { return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'); }

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function rate_limit(string $bucket, int $max, int $seconds): bool
{
    $k = $bucket . ':' . client_ip();
    $t = time();
    DB::run('DELETE FROM rate WHERE at < ?', [$t - 86400]);
    $n = (int)DB::val('SELECT COUNT(*) FROM rate WHERE k = ? AND at > ?', [$k, $t - $seconds]);
    if ($n >= $max) { return false; }
    DB::run('INSERT INTO rate(k, at) VALUES(?, ?)', [$k, $t]);
    return true;
}

/** Spam check for public forms: honeypot + minimum fill time. */
function human_check(): bool
{
    if (!empty($_POST['website_url'])) { return false; }
    $t = (int)($_POST['_t'] ?? 0);
    return $t === 0 || (time() - $t) >= 3;
}
function human_fields(): string { return '<div class="hp" aria-hidden="true"><label>Leave empty<input name="website_url" tabindex="-1" autocomplete="off"></label></div><input type="hidden" name="_t" value="' . time() . '">'; }

function slugify(string $s): string { return trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s)), '-'); }

function storage_log(string $file, string $line): void { @file_put_contents(STORAGE . '/logs/' . $file, '[' . now() . '] ' . $line . "\n", FILE_APPEND); }

function view(string $__name, array $__vars = [], ?string $__layout = 'site'): string
{
    extract($__vars, EXTR_SKIP);
    ob_start();
    require APP . '/views/' . $__name . '.php';
    $content = ob_get_clean();
    if ($__layout === null) { return $content; }
    ob_start();
    require APP . '/views/layouts/' . $__layout . '.php';
    return ob_get_clean();
}

function render(string $name, array $vars = [], ?string $layout = 'site', int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    echo view($name, $vars, $layout);
    exit;
}

function abort(int $code, string $msg = ''): never
{
    $titles = [404 => 'Page not found', 403 => 'Not allowed', 410 => 'Gone', 500 => 'Something went wrong'];
    render('site/error', ['code' => $code, 'title' => $titles[$code] ?? 'Error', 'msg' => $msg, 'seo' => ['title' => $titles[$code] ?? 'Error', 'robots' => 'noindex']], 'site', $code);
}

function plan(string $key): array { return p('plans.' . $key) ?? p('plans.free'); }
function plan_rank(?string $key): int { return (int)(p('plans.' . ($key ?: 'free') . '.rank') ?? 0); }
function service_name(string $k): string { return p('services.' . $k . '.0') ?? ucwords(str_replace('-', ' ', $k)); }

function plural(int $n, string $one, ?string $many = null): string { return number_format($n) . ' ' . ($n === 1 ? $one : ($many ?? $one . 's')); }

function relative_time(?string $dt): string
{
    if (!$dt) { return ''; }
    $d = time() - strtotime($dt);
    if ($d < 60) { return 'just now'; }
    if ($d < 3600) { return floor($d / 60) . ' min ago'; }
    if ($d < 86400) { return floor($d / 3600) . ' h ago'; }
    if ($d < 86400 * 30) { return floor($d / 86400) . ' d ago'; }
    return date('M j, Y', strtotime($dt));
}

function phone_fmt(?string $p): string
{
    $d = preg_replace('/\D/', '', (string)$p);
    if (strlen($d) === 11 && $d[0] === '1') { $d = substr($d, 1); }
    return strlen($d) === 10 ? sprintf('(%s) %s-%s', substr($d, 0, 3), substr($d, 3, 3), substr($d, 6)) : (string)$p;
}
function phone_href(?string $p): string { $d = preg_replace('/\D/', '', (string)$p); return 'tel:+' . (strlen($d) === 10 ? '1' . $d : $d); }

function icon(string $n, int $s = 20): string
{
    $i = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'pin' => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'star' => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
        'shield' => '<path d="M12 3 4 6v6c0 5 3.4 8.3 8 9 4.6-.7 8-4 8-9V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'book' => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'laptop' => '<rect x="4" y="5" width="16" height="11" rx="1.5"/><path d="M2 19h20"/>',
        'quote' => '<path d="M4 5h16v11H9l-5 4z"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'target' => '<circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2.2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'building' => '<rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M10 21v-4h4v4"/>',
        'spark' => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M18 6l-2.5 2.5M8.5 15.5 6 18"/>',
        'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'upload' => '<path d="M12 16V4M6 10l6-6 6 6M4 20h16"/>',
        'dollar' => '<path d="M12 2v20M17 6H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
    ][$n] ?? '';
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $i . '</svg>';
}

function logo(bool $light = false): string
{
    static $svg = null;
    $svg ??= (string)@file_get_contents(public_dir() . '/_bk/img/mark.svg');
    return '<span class="logo' . ($light ? ' logo-light' : '') . '"><span class="logo-mark">' . $svg . '</span><span class="logo-word">Book-Keeping<span class="tld">.tax</span></span></span>';
}

function badge_for(array $l): string
{
    $out = '';
    if (plan_rank($l['plan'] ?? 'free') >= 2) { $out .= '<span class="badge b-premium">' . icon('star', 13) . ' Premium</span>'; }
    elseif (($l['plan'] ?? '') === 'featured') { $out .= '<span class="badge b-featured">' . icon('star', 13) . ' Featured</span>'; }
    if (!empty($l['verified'])) { $out .= '<span class="badge b-verified">' . icon('shield', 13) . ' Verified</span>'; }
    if (($l['service_area'] ?? '') === 'nationwide') { $out .= '<span class="badge b-remote">' . icon('laptop', 13) . ' Remote</span>'; }
    return $out;
}

function initials(string $name): string
{
    $w = preg_split('/\s+/', trim((string)preg_replace('/[^A-Za-z0-9 ]/', '', $name)));
    return strtoupper(substr($w[0] ?? 'B', 0, 1) . substr($w[1] ?? '', 0, 1));
}

function listing_logo(array $l, int $size = 56): string
{
    if (!empty($l['logo']) && plan_rank($l['plan']) >= 1) {
        return '<img class="lg-img" src="/media/logo/' . e($l['logo']) . '" alt="' . e($l['name']) . ' logo" width="' . $size . '" height="' . $size . '" loading="lazy">';
    }
    $h = crc32($l['name']) % 4;
    return '<span class="lg-mono m' . $h . '" style="width:' . $size . 'px;height:' . $size . 'px">' . e(initials($l['name'])) . '</span>';
}

function miles(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $r = 3958.8; $dl = deg2rad($lat2 - $lat1); $dn = deg2rad($lon2 - $lon1);
    $a = sin($dl / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dn / 2) ** 2;
    return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function jsonld(array $data): string
{
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';
}
