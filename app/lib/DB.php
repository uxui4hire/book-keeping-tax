<?php
declare(strict_types=1);

/** SQLite data store. Geography (states, cities, ZIPs) is a separate read-only file attached as "geo". */
final class DB
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (!self::$pdo) {
            self::$pdo = new PDO('sqlite:' . (cfg('db_path') ?: STORAGE . '/platform.sqlite'), null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            self::$pdo->exec('PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL; PRAGMA busy_timeout = 4000;');
            self::$pdo->exec('ATTACH DATABASE ' . self::$pdo->quote(DATA . '/geo.sqlite') . ' AS geo');
            self::$pdo->sqliteCreateFunction('miles', fn($a, $b, $c, $d) => ($a === null || $c === null) ? null : miles((float)$a, (float)$b, (float)$c, (float)$d), 4);
        }
        return self::$pdo;
    }

    public static function run(string $sql, array $p = []): PDOStatement { $st = self::pdo()->prepare($sql); $st->execute($p); return $st; }
    public static function all(string $sql, array $p = []): array { return self::run($sql, $p)->fetchAll(); }
    public static function one(string $sql, array $p = []): ?array { $r = self::run($sql, $p)->fetch(); return $r ?: null; }
    public static function val(string $sql, array $p = []) { $r = self::run($sql, $p)->fetchColumn(); return $r === false ? null : $r; }

    public static function insert(string $table, array $row): int
    {
        $cols = array_keys($row);
        self::run('INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($row));
        return (int)self::pdo()->lastInsertId();
    }

    public static function update(string $table, int $id, array $row): void
    {
        if (!$row) { return; }
        $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($row)));
        self::run("UPDATE $table SET $set WHERE id = ?", [...array_values($row), $id]);
    }

    public static function migrate(): void
    {
        $pdo = self::pdo();
        if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() >= 1) { return; }
        $pdo->exec(<<<SQL
        CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT);
        CREATE TABLE IF NOT EXISTS rate (k TEXT, at INTEGER);
        CREATE INDEX IF NOT EXISTS rate_k ON rate(k, at);
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY, email TEXT UNIQUE NOT NULL, name TEXT, password TEXT, role TEXT DEFAULT 'owner',
            verified_at TEXT, token TEXT, token_expires TEXT, last_login TEXT, created_at TEXT);
        CREATE TABLE IF NOT EXISTS listings (
            id INTEGER PRIMARY KEY, slug TEXT UNIQUE NOT NULL, name TEXT NOT NULL, owner_name TEXT, email TEXT, phone TEXT, website TEXT,
            address TEXT, city_id INTEGER, city TEXT, state TEXT, zip TEXT, lat REAL, lon REAL,
            service_area TEXT DEFAULT 'local', radius INTEGER DEFAULT 35, services TEXT DEFAULT '[]', certs TEXT DEFAULT '[]',
            short TEXT, description TEXT, logo TEXT, hours TEXT, socials TEXT DEFAULT '{}', founded TEXT, languages TEXT,
            plan TEXT DEFAULT 'free', plan_expires TEXT, status TEXT DEFAULT 'pending', verified INTEGER DEFAULT 0, claimed INTEGER DEFAULT 0,
            source TEXT DEFAULT 'signup', user_id INTEGER, site_slug TEXT, site_host TEXT, site_status TEXT, site_config TEXT DEFAULT '{}',
            views INTEGER DEFAULT 0, phone_clicks INTEGER DEFAULT 0, web_clicks INTEGER DEFAULT 0, leads INTEGER DEFAULT 0,
            created_at TEXT, updated_at TEXT);
        CREATE INDEX IF NOT EXISTS l_state ON listings(state, status);
        CREATE INDEX IF NOT EXISTS l_city ON listings(city_id, status);
        CREATE INDEX IF NOT EXISTS l_geo ON listings(lat, lon);
        CREATE TABLE IF NOT EXISTS claims (id INTEGER PRIMARY KEY, listing_id INTEGER, user_id INTEGER, note TEXT, status TEXT DEFAULT 'pending', created_at TEXT);
        CREATE TABLE IF NOT EXISTS leads (
            id INTEGER PRIMARY KEY, kind TEXT DEFAULT 'quote', listing_id INTEGER, city_id INTEGER, state TEXT, name TEXT, email TEXT, phone TEXT,
            business TEXT, services TEXT, message TEXT, size TEXT, routed TEXT DEFAULT '[]', status TEXT DEFAULT 'new', ip TEXT, created_at TEXT);
        CREATE TABLE IF NOT EXISTS payments (
            id INTEGER PRIMARY KEY, listing_id INTEGER, plan TEXT, amount REAL, method TEXT, reference TEXT, note TEXT,
            status TEXT DEFAULT 'pending', months INTEGER DEFAULT 1, confirmed_at TEXT, created_at TEXT);
        CREATE TABLE IF NOT EXISTS stats (listing_id INTEGER, day TEXT, views INTEGER DEFAULT 0, phone INTEGER DEFAULT 0, web INTEGER DEFAULT 0, leads INTEGER DEFAULT 0, PRIMARY KEY(listing_id, day));
        CREATE TABLE IF NOT EXISTS activity (id INTEGER PRIMARY KEY, user_id INTEGER, action TEXT, detail TEXT, at TEXT);
        PRAGMA user_version = 1;
        SQL);
    }
}
