<?php
declare(strict_types=1);

/** Encrypts secrets (OAuth tokens, API keys saved in settings) with the app key. */
final class Crypto
{
    private static function key(): string
    {
        $k = (string)($GLOBALS['cfg']['app_key'] ?? '');
        if ($k === '') {
            $f = STORAGE . '/.app_key';
            if (!is_file($f)) { file_put_contents($f, bin2hex(random_bytes(32))); @chmod($f, 0600); }
            $k = trim((string)file_get_contents($f));
        }
        return hash('sha256', $k, true);
    }

    public static function encrypt(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key()));
    }

    public static function decrypt(?string $enc): ?string
    {
        if (!$enc) { return null; }
        $raw = base64_decode($enc, true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) { return null; }
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $out = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, self::key());
        return $out === false ? null : $out;
    }

    public static function token(int $bytes = 24): string { return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '='); }
}
