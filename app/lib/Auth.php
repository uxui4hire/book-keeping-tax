<?php
declare(strict_types=1);

final class Auth
{
    public static function user(): ?array
    {
        static $u = false;
        if ($u === false) {
            $u = !empty($_SESSION['uid']) ? DB::one('SELECT * FROM users WHERE id = ?', [(int)$_SESSION['uid']]) : null;
        }
        return $u;
    }

    public static function attempt(string $email, string $pass): ?array
    {
        $u = DB::one('SELECT * FROM users WHERE email = ? COLLATE NOCASE', [trim($email)]);
        if (!$u || !$u['password'] || !password_verify($pass, $u['password'])) { return null; }
        if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) { DB::update('users', (int)$u['id'], ['password' => password_hash($pass, PASSWORD_DEFAULT)]); }
        self::login($u);
        return $u;
    }

    public static function login(array $u): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        DB::update('users', (int)$u['id'], ['last_login' => now()]);
    }

    public static function logout(): void { $_SESSION = []; session_regenerate_id(true); }

    public static function require(): array
    {
        $u = self::user();
        if (!$u) { $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '/account'; redirect('/login'); }
        return $u;
    }

    public static function admin(): array
    {
        $u = self::require();
        if ($u['role'] !== 'admin') { abort(403); }
        return $u;
    }

    public static function strong(string $p): ?string
    {
        if (strlen($p) < 10) { return 'Use at least 10 characters for your password.'; }
        if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) { return 'Use letters and numbers in your password.'; }
        return null;
    }

    /** The listing a signed-in bookkeeper manages (first one). */
    public static function listing(): ?array
    {
        $u = self::user();
        return $u ? DB::one('SELECT * FROM listings WHERE user_id = ? ORDER BY id LIMIT 1', [(int)$u['id']]) : null;
    }

    public static function log(string $action, string $detail = ''): void
    {
        DB::insert('activity', ['user_id' => self::user()['id'] ?? null, 'action' => $action, 'detail' => mb_substr($detail, 0, 500), 'at' => now()]);
    }
}
