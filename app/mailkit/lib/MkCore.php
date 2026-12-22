<?php
declare(strict_types=1);

/**
 * MailKit core: mailbox accounts, IMAP sync, sending (branded), threads, drafts, templates,
 * reply suggestions (templates + Claude), bulk sends with unsubscribe.
 * The host app supplies a MailHost class (brand, contacts, records, audiences, AI key...).
 */
final class MkCore
{
    public const VERSION = 1;
    public const ROLES = ['inbox' => 'Inbox', 'starred' => 'Starred', 'sent' => 'Sent', 'drafts' => 'Drafts', 'archive' => 'Archive', 'junk' => 'Spam', 'trash' => 'Trash'];
    private static bool $ready = false;

    // ------------------------------------------------------------------ schema

    public static function boot(): void
    {
        if (self::$ready) { return; }
        self::$ready = true;
        if ((int)setting('mk_schema', 0) >= self::VERSION) { return; }
        $pdo = DB::pdo();
        $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS mail_accounts (id INTEGER PRIMARY KEY, address TEXT UNIQUE, name TEXT, signature TEXT, username TEXT, secret TEXT,
  imap_host TEXT, imap_port INTEGER, imap_secure TEXT, smtp_host TEXT, smtp_port INTEGER, smtp_secure TEXT, verify_tls INTEGER DEFAULT 1,
  is_default INTEGER DEFAULT 0, folders TEXT, last_sync TEXT, last_error TEXT, created_at TEXT);
CREATE TABLE IF NOT EXISTS mail_messages (id INTEGER PRIMARY KEY, account_id INTEGER, folder TEXT, role TEXT, uid INTEGER, uidvalidity INTEGER,
  message_id TEXT, in_reply_to TEXT, refs TEXT, thread_key TEXT, from_name TEXT, from_email TEXT, to_json TEXT, cc_json TEXT, reply_to TEXT,
  subject TEXT, snippet TEXT, body_text TEXT, body_html TEXT, atts TEXT, date TEXT, seen INTEGER DEFAULT 0, flagged INTEGER DEFAULT 0, answered INTEGER DEFAULT 0,
  size INTEGER, raw_path TEXT, link_type TEXT, link_id INTEGER, link_label TEXT, link_url TEXT, created_at TEXT);
CREATE INDEX IF NOT EXISTS mm_folder ON mail_messages(account_id, role, date);
CREATE INDEX IF NOT EXISTS mm_uid ON mail_messages(account_id, folder, uid);
CREATE INDEX IF NOT EXISTS mm_thread ON mail_messages(thread_key);
CREATE INDEX IF NOT EXISTS mm_msgid ON mail_messages(message_id);
CREATE INDEX IF NOT EXISTS mm_from ON mail_messages(from_email);
CREATE TABLE IF NOT EXISTS mail_drafts (id INTEGER PRIMARY KEY, account_id INTEGER, to_s TEXT, cc_s TEXT, bcc_s TEXT, subject TEXT, body_html TEXT,
  reply_id INTEGER, mode TEXT, branded INTEGER DEFAULT 1, updated_at TEXT);
CREATE TABLE IF NOT EXISTS mail_templates (id INTEGER PRIMARY KEY, name TEXT, category TEXT, keywords TEXT, subject TEXT, body_html TEXT, uses INTEGER DEFAULT 0, sort INTEGER DEFAULT 0, created_at TEXT);
CREATE TABLE IF NOT EXISTS mail_bulk (id INTEGER PRIMARY KEY, account_id INTEGER, name TEXT, audience TEXT, subject TEXT, body_html TEXT, status TEXT,
  total INTEGER DEFAULT 0, sent INTEGER DEFAULT 0, failed INTEGER DEFAULT 0, created_at TEXT, started_at TEXT, finished_at TEXT);
CREATE TABLE IF NOT EXISTS mail_queue (id INTEGER PRIMARY KEY, bulk_id INTEGER, email TEXT, name TEXT, vars TEXT, status TEXT DEFAULT 'queued', error TEXT, sent_at TEXT);
CREATE INDEX IF NOT EXISTS mq_bulk ON mail_queue(bulk_id, status);
CREATE TABLE IF NOT EXISTS mail_unsub (email TEXT PRIMARY KEY, created_at TEXT);
SQL);
        if (!(int)DB::val('SELECT COUNT(*) FROM mail_templates')) {
            foreach (MailHost::templatesSeed() as $i => $t) {
                DB::insert('mail_templates', ['name' => $t['name'], 'category' => $t['category'] ?? 'General', 'keywords' => $t['keywords'] ?? '', 'subject' => $t['subject'] ?? '', 'body_html' => $t['body'], 'sort' => $i, 'created_at' => now()]);
            }
        }
        set_setting('mk_schema', (string)self::VERSION);
    }

    // ------------------------------------------------------------------ accounts

    public static function accounts(): array { self::boot(); return DB::all('SELECT * FROM mail_accounts ORDER BY is_default DESC, id'); }
    public static function account(int $id): ?array { self::boot(); return DB::one('SELECT * FROM mail_accounts WHERE id = ?', [$id]); }
    public static function defaultAccount(): ?array { return self::accounts()[0] ?? null; }
    public static function ready(array $a): bool { return !empty($a['secret']); }

    public static function saveAccount(array $in, ?int $id = null): int
    {
        self::boot();
        $address = strtolower(trim((string)($in['address'] ?? '')));
        if (!filter_var($address, FILTER_VALIDATE_EMAIL)) { throw new InvalidArgumentException('Enter a valid email address.'); }
        $d = MailHost::serverDefaults();
        $row = [
            'address' => $address,
            'name' => trim((string)($in['name'] ?? '')) ?: MailHost::brand()['name'],
            'signature' => MkHtml::composed((string)($in['signature'] ?? '')),
            'username' => trim((string)($in['username'] ?? '')) ?: $address,
            'imap_host' => trim((string)($in['imap_host'] ?? '')) ?: $d['imap_host'], 'imap_port' => (int)($in['imap_port'] ?? 0) ?: $d['imap_port'], 'imap_secure' => (string)($in['imap_secure'] ?? '') ?: $d['imap_secure'],
            'smtp_host' => trim((string)($in['smtp_host'] ?? '')) ?: $d['smtp_host'], 'smtp_port' => (int)($in['smtp_port'] ?? 0) ?: $d['smtp_port'], 'smtp_secure' => (string)($in['smtp_secure'] ?? '') ?: $d['smtp_secure'],
            'verify_tls' => isset($in['verify_tls']) ? (int)(bool)$in['verify_tls'] : 1,
        ];
        if (isset($in['password']) && $in['password'] !== '') { $row['secret'] = Crypto::encrypt((string)$in['password']); }
        if ($id) { DB::update('mail_accounts', $id, $row); }
        else {
            if (DB::one('SELECT id FROM mail_accounts WHERE address = ?', [$address])) { throw new InvalidArgumentException('That mailbox is already connected.'); }
            $row['created_at'] = now(); $row['is_default'] = (int)DB::val('SELECT COUNT(*) FROM mail_accounts') === 0 ? 1 : 0;
            $id = DB::insert('mail_accounts', $row);
        }
        if (!empty($in['is_default'])) { DB::run('UPDATE mail_accounts SET is_default = (id = ?)', [$id]); }
        return $id;
    }

    public static function deleteAccount(int $id): void
    {
        DB::run('DELETE FROM mail_messages WHERE account_id = ?', [$id]);
        DB::run('DELETE FROM mail_accounts WHERE id = ?', [$id]);
        self::rrmdir(self::dir() . '/' . $id);
    }

    public static function imap(array $a): MkImap
    {
        if (!self::ready($a)) { throw new RuntimeException('Add the mailbox password for ' . $a['address'] . ' in Email settings.'); }
        $c = new MkImap((string)$a['imap_host'], (int)$a['imap_port'], (string)$a['imap_secure'], (bool)$a['verify_tls']);
        $c->connect();
        $c->login((string)$a['username'], (string)Crypto::decrypt($a['secret']));
        return $c;
    }

    public static function smtpCfg(array $a): array
    {
        return ['host' => $a['smtp_host'], 'port' => (int)$a['smtp_port'], 'secure' => $a['smtp_secure'], 'verify' => (bool)$a['verify_tls'], 'user' => $a['username'], 'pass' => (string)Crypto::decrypt($a['secret'])];
    }

    /** @return array{ok:bool, imap:string, smtp:string} */
    public static function test(array $a): array
    {
        $res = ['ok' => true, 'imap' => 'Connected', 'smtp' => 'Connected'];
        try { $c = self::imap($a); $f = $c->folders(); $c->logout(); $res['imap'] = 'Connected · ' . count($f) . ' folders'; }
        catch (Throwable $e) { $res['ok'] = false; $res['imap'] = $e->getMessage(); }
        try {
            $cfg = self::smtpCfg($a);
            $ctx = stream_context_create(['ssl' => ['verify_peer' => $cfg['verify'], 'verify_peer_name' => $cfg['verify'], 'allow_self_signed' => !$cfg['verify']]]);
            $fp = @stream_socket_client(($cfg['secure'] === 'ssl' ? 'ssl://' : 'tcp://') . $cfg['host'] . ':' . $cfg['port'], $no, $err, 15, STREAM_CLIENT_CONNECT, $ctx);
            if (!$fp) { throw new RuntimeException('Could not reach ' . $cfg['host'] . ':' . $cfg['port']); }
            $g = (string)fgets($fp, 512); fwrite($fp, "QUIT\r\n"); fclose($fp);
            if (!str_starts_with($g, '220')) { throw new RuntimeException('Unexpected reply: ' . trim($g)); }
        } catch (Throwable $e) { $res['ok'] = false; $res['smtp'] = $e->getMessage(); }
        return $res;
    }

    // ------------------------------------------------------------------ sync

    /** Sync one account. Returns number of new messages. */
    public static function sync(array $a, int $budget = 20, int $firstBatch = 120): int
    {
        self::boot();
        if (!self::ready($a)) { return 0; }
        $t0 = microtime(true); $new = 0;
        try {
            $c = self::imap($a);
            $folders = $c->folders();
            $state = json_decode((string)$a['folders'], true) ?: [];
            $byRole = [];
            foreach ($folders as $f) { if ($f['role'] && !isset($byRole[$f['role']])) { $byRole[$f['role']] = $f['name']; } }
            $state['_roles'] = $byRole; $state['_delim'] = $c->delim;
            foreach (['inbox', 'sent', 'archive', 'junk', 'trash'] as $role) {
                if (!isset($byRole[$role]) || microtime(true) - $t0 > $budget) { continue; }
                $name = $byRole[$role];
                $info = $c->select($name);
                $st = $state[$name] ?? ['uv' => 0, 'last' => 0];
                if ((int)$st['uv'] !== $info['uidvalidity']) {
                    DB::run('DELETE FROM mail_messages WHERE account_id = ? AND folder = ? AND uid IS NOT NULL', [$a['id'], $name]);
                    $st = ['uv' => $info['uidvalidity'], 'last' => 0];
                }
                if ($info['exists'] > 0) {
                    $uids = array_values(array_filter($c->search('UID ' . ((int)$st['last'] + 1) . ':*'), fn($u) => $u > (int)$st['last']));
                    if ((int)$st['last'] === 0 && count($uids) > $firstBatch) { $uids = array_slice($uids, -$firstBatch); }
                    foreach (array_chunk($uids, 10) as $chunk) {
                        foreach ($c->fetch($chunk, true) as $m) {
                            if ($m['raw'] === null) { continue; }
                            if (self::store($a, $name, $role, $info['uidvalidity'], $m)) { $new++; }
                            $st['last'] = max((int)$st['last'], $m['uid']);
                        }
                        $state[$name] = $st;
                        if (microtime(true) - $t0 > $budget) { break; }
                    }
                    // refresh flags + detect removals for recent local copies
                    $local = DB::all('SELECT id, uid, seen, flagged, answered FROM mail_messages WHERE account_id = ? AND folder = ? AND uid IS NOT NULL ORDER BY uid DESC LIMIT 300', [$a['id'], $name]);
                    if ($local) {
                        $remote = $c->fetch(array_column($local, 'uid'), false);
                        foreach ($local as $l) {
                            $r = $remote[(int)$l['uid']] ?? null;
                            if (!$r) { DB::run('DELETE FROM mail_messages WHERE id = ?', [$l['id']]); continue; }
                            $seen = (int)in_array('\\seen', $r['flags'], true); $fl = (int)in_array('\\flagged', $r['flags'], true); $an = (int)in_array('\\answered', $r['flags'], true);
                            if ($seen !== (int)$l['seen'] || $fl !== (int)$l['flagged'] || $an !== (int)$l['answered']) { DB::run('UPDATE mail_messages SET seen = ?, flagged = ?, answered = ? WHERE id = ?', [$seen, $fl, $an, $l['id']]); }
                        }
                    }
                } else {
                    DB::run('DELETE FROM mail_messages WHERE account_id = ? AND folder = ? AND uid IS NOT NULL', [$a['id'], $name]);
                }
                $state[$name] = $st;
            }
            $c->logout();
            DB::run('UPDATE mail_accounts SET folders = ?, last_sync = ?, last_error = NULL WHERE id = ?', [json_encode($state), now(), $a['id']]);
        } catch (Throwable $e) {
            DB::run('UPDATE mail_accounts SET last_error = ?, last_sync = ? WHERE id = ?', [mb_substr($e->getMessage(), 0, 300), now(), $a['id']]);
            if (function_exists('storage_log')) { storage_log('mail.log', 'SYNC ' . $a['address'] . ' ' . $e->getMessage()); }
        }
        return $new;
    }

    public static function syncAll(int $budget = 25): int
    {
        $n = 0; $t0 = time();
        foreach (self::accounts() as $a) { if (time() - $t0 < $budget) { $n += self::sync($a, max(5, $budget - (time() - $t0))); } }
        return $n;
    }

    /** Store a fetched message. Returns true when it is new. */
    private static function store(array $a, string $folder, string $role, int $uv, array $m): bool
    {
        $p = MkMime::parse($m['raw']);
        $mid = $p['message_id'] ?: ('local-' . sha1($m['raw']));
        // a copy we created ourselves (sent / moved) waiting for its UID
        $pending = DB::one('SELECT id FROM mail_messages WHERE account_id = ? AND folder = ? AND message_id = ? AND uid IS NULL', [$a['id'], $folder, $mid]);
        $flags = $m['flags'];
        if ($pending) {
            $path = self::saveRaw((int)$a['id'], $m['raw']);
            DB::run('UPDATE mail_messages SET uid = ?, uidvalidity = ?, raw_path = ?, seen = ?, flagged = ? WHERE id = ?', [$m['uid'], $uv, $path, (int)in_array('\\seen', $flags, true), (int)in_array('\\flagged', $flags, true), $pending['id']]);
            return false;
        }
        if (DB::one('SELECT id FROM mail_messages WHERE account_id = ? AND folder = ? AND uid = ? AND uidvalidity = ?', [$a['id'], $folder, $m['uid'], $uv])) { return false; }
        $refs = $p['references']; if ($p['in_reply_to'] && !in_array($p['in_reply_to'], $refs, true)) { $refs[] = $p['in_reply_to']; }
        $thread = null;
        if ($refs) {
            $ph = implode(',', array_fill(0, count($refs), '?'));
            $thread = DB::val("SELECT thread_key FROM mail_messages WHERE message_id IN ($ph) LIMIT 1", $refs);
        }
        if (!$thread) { $thread = DB::val('SELECT thread_key FROM mail_messages WHERE refs LIKE ? LIMIT 1', ['%' . $mid . '%']); }
        $thread = $thread ?: ($refs[0] ?? $mid);
        $from = $p['from'][0] ?? ['name' => '', 'email' => ''];
        $other = $role === 'sent' ? ($p['to'][0]['email'] ?? '') : $from['email'];
        $link = $other ? MailHost::record($other) : null;
        $date = $p['date'] ?: (strtotime($m['date']) ? date('Y-m-d H:i:s', strtotime($m['date'])) : now());
        $text = $p['text'] !== '' ? $p['text'] : MkHtml::toText($p['html']);
        DB::insert('mail_messages', [
            'account_id' => $a['id'], 'folder' => $folder, 'role' => $role, 'uid' => $m['uid'], 'uidvalidity' => $uv,
            'message_id' => $mid, 'in_reply_to' => $p['in_reply_to'], 'refs' => implode(' ', $refs), 'thread_key' => $thread,
            'from_name' => mb_substr($from['name'], 0, 160), 'from_email' => $from['email'], 'to_json' => json_encode($p['to']), 'cc_json' => json_encode($p['cc']),
            'reply_to' => $p['reply_to'][0]['email'] ?? null,
            'subject' => mb_substr($p['subject'], 0, 400), 'snippet' => MkHtml::snippet($text), 'body_text' => mb_substr($text, 0, 200000), 'body_html' => mb_substr($p['html'], 0, 1500000),
            'atts' => json_encode(array_map(fn($x) => ['idx' => $x['idx'], 'name' => $x['name'], 'mime' => $x['mime'], 'size' => $x['size'], 'cid' => $x['cid'], 'inline' => $x['inline']], $p['attachments'])),
            'date' => $date, 'seen' => (int)in_array('\\seen', $flags, true) || $role === 'sent', 'flagged' => (int)in_array('\\flagged', $flags, true), 'answered' => (int)in_array('\\answered', $flags, true),
            'size' => $m['size'], 'raw_path' => self::saveRaw((int)$a['id'], $m['raw']),
            'link_type' => $link['type'] ?? null, 'link_id' => $link['id'] ?? null, 'link_label' => $link['label'] ?? null, 'link_url' => $link['url'] ?? null, 'created_at' => now(),
        ]);
        return true;
    }

    public static function dir(): string { $d = STORAGE . '/mail'; if (!is_dir($d)) { @mkdir($d, 0775, true); @file_put_contents($d . '/.htaccess', "Require all denied\n"); } return $d; }

    private static function saveRaw(int $acct, string $raw): string
    {
        $d = self::dir() . '/' . $acct . '/' . date('Ym');
        if (!is_dir($d)) { @mkdir($d, 0775, true); }
        $name = date('Ym') . '/' . bin2hex(random_bytes(10)) . '.eml.gz';
        file_put_contents(self::dir() . '/' . $acct . '/' . $name, gzencode($raw, 6));
        return $name;
    }

    public static function raw(array $m): ?string
    {
        if (!$m['raw_path']) { return null; }
        $f = self::dir() . '/' . (int)$m['account_id'] . '/' . basename(dirname((string)$m['raw_path'])) . '/' . basename((string)$m['raw_path']);
        return is_file($f) ? (string)gzdecode((string)file_get_contents($f)) : null;
    }

    // ------------------------------------------------------------------ reading

    public static function message(int $id): ?array { self::boot(); return DB::one('SELECT * FROM mail_messages WHERE id = ?', [$id]); }

    public static function thread(array $m): array
    {
        return DB::all('SELECT * FROM mail_messages WHERE thread_key = ? AND account_id = ? AND role NOT IN (\'trash\', \'junk\') OR id = ? ORDER BY date, id', [$m['thread_key'], $m['account_id'], $m['id']]);
    }

    /** @return array{rows:array, total:int} */
    public static function list(?int $acct, string $box, string $q = '', int $page = 1, int $per = 50): array
    {
        self::boot();
        $w = []; $a = [];
        if ($acct) { $w[] = 'account_id = ?'; $a[] = $acct; }
        if ($box === 'starred') { $w[] = 'flagged = 1'; $w[] = "role NOT IN ('trash','junk')"; }
        elseif ($box === 'unread') { $w[] = 'seen = 0'; $w[] = "role = 'inbox'"; }
        else { $w[] = 'role = ?'; $a[] = $box; }
        if ($q !== '') {
            foreach (preg_split('/\s+/', trim($q)) as $term) {
                if (preg_match('/^(from|to):(.+)$/i', $term, $mm)) { $w[] = strtolower($mm[1]) === 'from' ? 'from_email LIKE ?' : 'to_json LIKE ?'; $a[] = '%' . $mm[2] . '%'; continue; }
                if (strtolower($term) === 'has:attachment') { $w[] = "atts <> '[]'"; continue; }
                if (strtolower($term) === 'is:unread') { $w[] = 'seen = 0'; continue; }
                $w[] = '(subject LIKE ? OR from_name LIKE ? OR from_email LIKE ? OR to_json LIKE ? OR body_text LIKE ? OR link_label LIKE ?)';
                array_push($a, "%$term%", "%$term%", "%$term%", "%$term%", "%$term%", "%$term%");
            }
        }
        $where = implode(' AND ', $w);
        $total = (int)DB::val("SELECT COUNT(*) FROM mail_messages WHERE $where", $a);
        $rows = DB::all("SELECT m.id, m.account_id, m.role, m.folder, m.thread_key, m.from_name, m.from_email, m.to_json, m.subject, m.snippet, m.date, m.seen, m.flagged, m.answered, m.atts, m.link_type, m.link_label, m.link_url,
            (SELECT COUNT(*) FROM mail_messages t WHERE t.thread_key = m.thread_key AND t.account_id = m.account_id AND t.role NOT IN ('trash','junk')) AS n
            FROM mail_messages m WHERE $where ORDER BY date DESC, id DESC LIMIT " . (int)$per . ' OFFSET ' . (int)(($page - 1) * $per), $a);
        return ['rows' => $rows, 'total' => $total];
    }

    public static function counts(?int $acct = null): array
    {
        self::boot();
        $w = $acct ? ' AND account_id = ' . (int)$acct : '';
        return [
            'inbox' => (int)DB::val("SELECT COUNT(*) FROM mail_messages WHERE role = 'inbox' AND seen = 0$w"),
            'junk' => (int)DB::val("SELECT COUNT(*) FROM mail_messages WHERE role = 'junk' AND seen = 0$w"),
            'drafts' => (int)DB::val('SELECT COUNT(*) FROM mail_drafts' . ($acct ? ' WHERE account_id = ' . (int)$acct : '')),
        ];
    }

    public static function unread(): int
    {
        try { self::boot(); return (int)DB::val("SELECT COUNT(*) FROM mail_messages WHERE role = 'inbox' AND seen = 0"); } catch (Throwable) { return 0; }
    }

    /** Cleaned HTML for an iframe. */
    public static function displayHtml(array $m, bool $images, string $attBase): array
    {
        $cid = [];
        foreach (json_decode((string)$m['atts'], true) ?: [] as $at) { if (!empty($at['cid'])) { $cid[$at['cid']] = $attBase . '/' . (int)$at['idx'] . '?inline=1'; } }
        if (trim((string)$m['body_html']) !== '') { return MkHtml::clean((string)$m['body_html'], $images, $cid); }
        return ['html' => MkHtml::fromText((string)$m['body_text']), 'blocked' => 0];
    }

    // ------------------------------------------------------------------ actions

    public static function act(array $ids, string $op): int
    {
        self::boot();
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) { return 0; }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $rows = DB::all("SELECT * FROM mail_messages WHERE id IN ($ph)", $ids);
        $byAcct = [];
        foreach ($rows as $r) { $byAcct[(int)$r['account_id']][] = $r; }
        $done = 0;
        foreach ($byAcct as $aid => $msgs) {
            $a = self::account($aid);
            if (!$a) { continue; }
            $state = json_decode((string)$a['folders'], true) ?: [];
            $roles = $state['_roles'] ?? [];
            $c = null;
            try { $c = self::imap($a); } catch (Throwable $e) { $c = null; }
            $byFolder = [];
            foreach ($msgs as $m) { $byFolder[(string)$m['folder']][] = $m; }
            foreach ($byFolder as $folder => $list) {
                $uids = array_values(array_filter(array_map(fn($x) => (int)$x['uid'], $list)));
                $lids = array_column($list, 'id');
                $lph = implode(',', array_fill(0, count($lids), '?'));
                if ($c && $uids) { $c->select($folder); }
                switch ($op) {
                    case 'read': case 'unread':
                        if ($c && $uids) { $c->store($uids, $op === 'read' ? '+' : '-', ['\\Seen']); }
                        DB::run("UPDATE mail_messages SET seen = ? WHERE id IN ($lph)", array_merge([$op === 'read' ? 1 : 0], $lids)); break;
                    case 'star': case 'unstar':
                        if ($c && $uids) { $c->store($uids, $op === 'star' ? '+' : '-', ['\\Flagged']); }
                        DB::run("UPDATE mail_messages SET flagged = ? WHERE id IN ($lph)", array_merge([$op === 'star' ? 1 : 0], $lids)); break;
                    case 'archive': case 'trash': case 'junk': case 'inbox':
                        $role = $op;
                        $target = $roles[$role] ?? null;
                        if (!$target && $c) { $target = $role === 'archive' ? 'Archive' : ($role === 'junk' ? 'Junk' : ($role === 'trash' ? 'Trash' : 'INBOX')); $c->create($target); $roles[$role] = $target; $state['_roles'] = $roles; DB::run('UPDATE mail_accounts SET folders = ? WHERE id = ?', [json_encode($state), $aid]); }
                        if ($target === $folder) { break; }
                        if ($c && $uids && $target) { $c->move($uids, $target); }
                        DB::run("UPDATE mail_messages SET folder = ?, role = ?, uid = NULL, uidvalidity = 0 WHERE id IN ($lph)", array_merge([(string)$target, $role], $lids)); break;
                    case 'delete':
                        if ($c && $uids) { $c->expungeUids($uids); }
                        DB::run("DELETE FROM mail_messages WHERE id IN ($lph)", $lids); break;
                }
                $done += count($list);
            }
            $c?->logout();
        }
        return $done;
    }

    // ------------------------------------------------------------------ sending

    /**
     * @param array $in account_id, to, cc, bcc (strings), subject, html, branded, reply_id, mode, files ($_FILES-like list), fwd_atts (bool)
     * @return int local message id
     */
    public static function send(array $in): int
    {
        self::boot();
        $a = self::account((int)($in['account_id'] ?? 0)) ?: self::defaultAccount();
        if (!$a) { throw new RuntimeException('Connect a mailbox in Email settings first.'); }
        $to = MkMime::addresses((string)($in['to'] ?? '')); $cc = MkMime::addresses((string)($in['cc'] ?? '')); $bcc = MkMime::addresses((string)($in['bcc'] ?? ''));
        if (!$to && !$cc && !$bcc) { throw new InvalidArgumentException('Add at least one recipient.'); }
        $subject = trim((string)($in['subject'] ?? '')) ?: '(no subject)';
        $inner = MkHtml::composed((string)($in['html'] ?? ''));
        $orig = !empty($in['reply_id']) ? self::message((int)$in['reply_id']) : null;
        $mode = (string)($in['mode'] ?? 'new');

        // quoted original for replies / forwards
        if ($orig && in_array($mode, ['reply', 'replyall', 'forward'], true) && empty($in['no_quote'])) {
            $when = date('D, M j, Y \a\t g:i A', strtotime((string)$orig['date']));
            $who = trim($orig['from_name'] . ' <' . $orig['from_email'] . '>');
            $origHtml = self::displayHtml($orig, true, '')['html'];
            $head = $mode === 'forward'
                ? '<p style="color:#666;margin:18px 0 6px">---------- Forwarded message ----------<br>From: ' . e($who) . '<br>Date: ' . e($when) . '<br>Subject: ' . e($orig['subject']) . '</p>'
                : '<p style="color:#666;margin:18px 0 6px">On ' . e($when) . ', ' . e($who) . ' wrote:</p>';
            $inner .= $head . '<blockquote style="margin:0 0 0 .6em;padding-left:.9em;border-left:3px solid #ddd;color:#555">' . $origHtml . '</blockquote>';
        }
        $branded = !isset($in['branded']) || (bool)$in['branded'];
        $sig = (string)$a['signature'];
        $vars = self::varsFor($to[0]['email'] ?? '', $to[0]['name'] ?? '');
        $inner = self::merge($inner, $vars); $subject = self::merge($subject, $vars, false);
        $html = $branded ? self::brandedHtml($subject, $inner, ['signature' => $sig, 'account' => $a]) : '<div style="font-family:Arial,sans-serif;font-size:15px;line-height:1.55">' . $inner . ($sig ? '<br>' . $sig : '') . '</div>';
        $text = MkHtml::toText($inner . ($sig ? "<br>--<br>" . $sig : ''));

        $atts = [];
        foreach ($in['files'] ?? [] as $f) {
            if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$f['tmp_name']) && empty($f['_local'])) { continue; }
            $atts[] = ['name' => mb_substr(basename((string)$f['name']), 0, 150), 'mime' => (string)($f['type'] ?: 'application/octet-stream'), 'data' => (string)file_get_contents((string)$f['tmp_name'])];
        }
        if ($orig && $mode === 'forward' && !empty($in['fwd_atts'])) {
            $raw = self::raw($orig);
            foreach (json_decode((string)$orig['atts'], true) ?: [] as $at) {
                if (!empty($at['inline']) || !$raw) { continue; }
                $x = MkMime::attachment($raw, (int)$at['idx']);
                if ($x) { $atts[] = ['name' => $x['name'], 'mime' => $x['mime'], 'data' => $x['data']]; }
            }
        }
        $size = array_sum(array_map(fn($x) => strlen($x['data']), $atts));
        if ($size > 20 * 1024 * 1024) { throw new InvalidArgumentException('Attachments are over 20 MB. Send large files as a link instead.'); }

        $domain = substr(strrchr((string)$a['address'], '@'), 1) ?: 'localhost';
        $mid = bin2hex(random_bytes(10)) . '.' . time() . '@' . $domain;
        $refs = [];
        if ($orig && $mode !== 'forward') { $refs = array_values(array_filter(array_merge(preg_split('/\s+/', (string)$orig['refs']) ?: [], [$orig['message_id']]))); }
        $raw = MkMime::build([
            'from' => [(string)$a['name'], (string)$a['address']], 'to' => array_map(fn($x) => [$x['name'], $x['email']], $to), 'cc' => array_map(fn($x) => [$x['name'], $x['email']], $cc),
            'subject' => $subject, 'html' => $html, 'text' => $text, 'attachments' => $atts, 'message_id' => $mid,
            'in_reply_to' => $orig && $mode !== 'forward' ? $orig['message_id'] : null, 'references' => $refs,
            'headers' => array_merge(['X-Mailer' => 'MailKit'], $in['headers'] ?? []),
        ]);
        $rcpts = array_merge(array_column($to, 'email'), array_column($cc, 'email'), array_column($bcc, 'email'));
        MkSmtp::send(self::smtpCfg($a), (string)$a['address'], $rcpts, $raw);

        // keep a copy in Sent (server + local), mark the original answered
        $state = json_decode((string)$a['folders'], true) ?: [];
        $sentFolder = $state['_roles']['sent'] ?? 'Sent';
        if (empty($in['skip_sent_copy'])) {
            try {
                $c = self::imap($a);
                if (empty($state['_roles']['sent'])) { $c->create($sentFolder); }
                $c->append($sentFolder, $raw, ['\\Seen']);
                if ($orig && $orig['uid'] && $mode !== 'forward') { $c->select((string)$orig['folder']); $c->store([(int)$orig['uid']], '+', ['\\Answered']); }
                $c->logout();
            } catch (Throwable $e) { if (function_exists('storage_log')) { storage_log('mail.log', 'APPEND ' . $e->getMessage()); } }
        }
        if ($orig && $mode !== 'forward') { DB::run('UPDATE mail_messages SET answered = 1 WHERE id = ?', [$orig['id']]); }
        $first = $to[0]['email'] ?? ($cc[0]['email'] ?? ($bcc[0]['email'] ?? ''));
        $link = $first ? MailHost::record($first) : null;
        $id = DB::insert('mail_messages', [
            'account_id' => $a['id'], 'folder' => $sentFolder, 'role' => 'sent', 'uid' => null, 'uidvalidity' => 0, 'message_id' => $mid,
            'in_reply_to' => $orig['message_id'] ?? null, 'refs' => implode(' ', $refs), 'thread_key' => $orig && $mode !== 'forward' ? $orig['thread_key'] : $mid,
            'from_name' => $a['name'], 'from_email' => $a['address'], 'to_json' => json_encode($to), 'cc_json' => json_encode($cc),
            'subject' => $subject, 'snippet' => MkHtml::snippet($text), 'body_text' => $text, 'body_html' => $inner . ($sig ? '<br>' . $sig : ''),
            'atts' => json_encode(array_map(fn($x, $i) => ['idx' => $i, 'name' => $x['name'], 'mime' => $x['mime'], 'size' => strlen($x['data']), 'cid' => '', 'inline' => false], $atts, array_keys($atts))),
            'date' => now(), 'seen' => 1, 'size' => strlen($raw), 'raw_path' => self::saveRaw((int)$a['id'], $raw),
            'link_type' => $link['type'] ?? null, 'link_id' => $link['id'] ?? null, 'link_label' => $link['label'] ?? null, 'link_url' => $link['url'] ?? null, 'created_at' => now(),
        ]);
        if (!empty($in['template_id'])) { DB::run('UPDATE mail_templates SET uses = uses + 1 WHERE id = ?', [(int)$in['template_id']]); }
        if (!empty($in['draft_id'])) { DB::run('DELETE FROM mail_drafts WHERE id = ?', [(int)$in['draft_id']]); }
        if (function_exists('storage_log')) { storage_log('mail.log', 'SENT ' . implode(',', $rcpts) . ' | ' . $subject); }
        return $id;
    }

    // ------------------------------------------------------------------ branded template

    public static function brandedHtml(string $subject, string $inner, array $o = []): string
    {
        $b = MailHost::brand();
        $p = $b['primary']; $acc = $b['accent']; $ink = $b['ink'] ?? '#1d2327'; $paper = $b['paper'] ?? '#f6f4ef'; $muted = $b['muted'] ?? '#6b7176';
        $font = $b['email_font'] ?? "'Helvetica Neue',Arial,sans-serif";
        $pre = e(mb_substr(MkHtml::snippet(MkHtml::toText($inner), 110), 0, 110));
        $sig = !empty($o['signature']) ? '<div style="margin-top:22px;padding-top:16px;border-top:1px solid #ececec;color:' . $muted . ';font-size:14px">' . $o['signature'] . '</div>' : '';
        $contact = array_filter([$b['address'] ?? '', $b['phone'] ?? '', $o['account']['address'] ?? ($b['email'] ?? ''), $b['domain'] ?? '']);
        $links = '';
        foreach ($b['footer_links'] ?? [] as [$label, $href]) { $links .= '<a href="' . e($href) . '" style="color:' . $p . ';text-decoration:none;margin:0 8px">' . e($label) . '</a>'; }
        $unsub = !empty($o['unsub_url']) ? '<p style="margin:12px 0 0;font-size:12px;color:#8a8f93">You are receiving this because you are a ' . e($o['why'] ?? 'contact') . ' of ' . e($b['name']) . '. <a href="' . e($o['unsub_url']) . '" style="color:#8a8f93">Unsubscribe</a></p>' : '';
        $powered = !empty($b['powered']) ? '<p style="margin:10px 0 0;font-size:11.5px;color:#a2a6aa">' . $b['powered'] . '</p>' : '';
        $logo = !empty($b['email_header']) ? $b['email_header'] : (!empty($b['logo_url']) ? '<img src="' . e($b['logo_url']) . '" alt="' . e($b['name']) . '" height="' . (int)($b['logo_h'] ?? 44) . '" style="display:block;height:' . (int)($b['logo_h'] ?? 44) . 'px;width:auto;border:0;max-width:260px">' : '<span style="font:700 20px ' . $font . ';color:#fff">' . e($b['name']) . '</span>');
        $headBg = $b['header_bg'] ?? '#ffffff';
        $inner = self::inlineButtons($inner, $p);
        if (!empty($o['signature'])) { $sig = self::inlineButtons($sig, $p); }
        return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light only"><title>' . e($subject) . '</title>'
            . '<style>body{margin:0;padding:0;background:' . $paper . '}a{color:' . $p . '}p{margin:0 0 14px}ul,ol{margin:0 0 14px;padding-left:22px}li{margin:4px 0}h1,h2,h3{color:' . $ink . ';margin:0 0 12px;line-height:1.25}blockquote{margin:0 0 14px}img{max-width:100%}'
            . '.mk-btn{display:inline-block;background:' . $p . ';color:#ffffff!important;text-decoration:none;font-weight:700;padding:13px 22px;border-radius:12px 0 12px 0}'
            . '@media (max-width:620px){.mk-card{padding:24px 20px!important}.mk-wrap{padding:0 10px!important}}</style></head>'
            . '<body style="margin:0;padding:0;background:' . $paper . ';"><span style="display:none!important;visibility:hidden;opacity:0;height:0;width:0;overflow:hidden;mso-hide:all">' . $pre . '&#8203;&zwnj;&nbsp;&#8203;&zwnj;&nbsp;</span>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:' . $paper . '"><tr><td align="center" class="mk-wrap" style="padding:26px 16px">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px">'
            . '<tr><td style="background:' . $headBg . ';padding:20px 28px;border-radius:22px 0 0 0;border-bottom:4px solid ' . $acc . '">' . $logo . '</td></tr>'
            . '<tr><td class="mk-card" style="background:#ffffff;padding:32px 34px 30px;border-radius:0 0 22px 0;font:16px/1.6 ' . $font . ';color:' . $ink . '">' . $inner . $sig . '</td></tr>'
            . '<tr><td style="padding:22px 18px 6px;text-align:center;font:13px/1.6 ' . $font . ';color:' . $muted . '">'
            . '<p style="margin:0 0 4px;font-weight:700;color:' . $ink . '">' . e($b['name']) . '</p>'
            . ($contact ? '<p style="margin:0">' . implode(' &nbsp;·&nbsp; ', array_map('e', $contact)) . '</p>' : '')
            . ($links ? '<p style="margin:10px 0 0">' . $links . '</p>' : '') . $unsub . $powered
            . '</td></tr></table></td></tr></table></body></html>';
    }

    /** Email clients ignore classes: give every .mk-btn link its button styles inline. */
    public static function inlineButtons(string $html, string $color): string
    {
        return (string)preg_replace_callback('/<a\b([^>]*\bclass="[^"]*\bmk-btn\b[^"]*"[^>]*)>/i', function ($m) use ($color) {
            $attrs = preg_replace('/\sstyle="[^"]*"/i', '', $m[1]);
            return '<a' . $attrs . ' style="display:inline-block;background:' . $color . ';color:#ffffff;text-decoration:none;font-weight:700;padding:13px 22px;border-radius:12px 0 12px 0;mso-padding-alt:0">';
        }, $html);
    }

    // ------------------------------------------------------------------ merge fields

    public static function varsFor(string $email, string $name = ''): array
    {
        $v = MailHost::vars($email, $name);
        $full = trim((string)($v['name'] ?? $name));
        $v += ['name' => $full, 'first_name' => $full !== '' ? explode(' ', $full)[0] : '', 'email' => $email];
        return $v + MailHost::globalVars();
    }

    public static function merge(string $s, array $vars, bool $html = true): string
    {
        // links run through the sanitiser come back URL-encoded: %7B%7Bbooking_url%7D%7D
        $s = (string)preg_replace_callback('/%7B%7B(.*?)%7D%7D/i', fn($m) => '{{' . rawurldecode($m[1]) . '}}', $s);
        return (string)preg_replace_callback('/\{\{\s*([a-z_]+)\s*(?:\|([^}]*))?\}\}/i', function ($m) use ($vars, $html) {
            $v = (string)($vars[strtolower($m[1])] ?? '');
            if ($v === '') { $v = (string)($m[2] ?? ''); }
            return $html && !str_ends_with(strtolower($m[1]), '_url') ? e($v) : $v;
        }, $s);
    }

    // ------------------------------------------------------------------ drafts

    public static function saveDraft(array $in): int
    {
        self::boot();
        $row = ['account_id' => (int)($in['account_id'] ?? 0), 'to_s' => (string)($in['to'] ?? ''), 'cc_s' => (string)($in['cc'] ?? ''), 'bcc_s' => (string)($in['bcc'] ?? ''),
            'subject' => (string)($in['subject'] ?? ''), 'body_html' => MkHtml::composed((string)($in['html'] ?? '')), 'reply_id' => (int)($in['reply_id'] ?? 0) ?: null,
            'mode' => (string)($in['mode'] ?? 'new'), 'branded' => isset($in['branded']) ? (int)(bool)$in['branded'] : 1, 'updated_at' => now()];
        $id = (int)($in['draft_id'] ?? 0);
        if ($id && DB::one('SELECT id FROM mail_drafts WHERE id = ?', [$id])) { DB::update('mail_drafts', $id, $row); return $id; }
        return DB::insert('mail_drafts', $row);
    }

    // ------------------------------------------------------------------ suggestions

    public static function templates(): array { self::boot(); return DB::all('SELECT * FROM mail_templates ORDER BY sort, name'); }

    /** Rank templates for an incoming message by keyword overlap. */
    public static function suggestTemplates(array $m, int $n = 3): array
    {
        $text = strtolower($m['subject'] . ' ' . $m['body_text']);
        $scored = [];
        foreach (self::templates() as $t) {
            $score = 0;
            foreach (array_filter(array_map('trim', explode(',', strtolower((string)$t['keywords'])))) as $k) { if ($k !== '' && str_contains($text, $k)) { $score += 3; } }
            foreach (preg_split('/\W+/', strtolower($t['name'] . ' ' . $t['category'])) as $w) { if (strlen($w) > 3 && str_contains($text, $w)) { $score++; } }
            $score += min(2, (int)$t['uses'] / 5);
            if ($score > 0) { $scored[] = [$score, $t]; }
        }
        usort($scored, fn($x, $y) => $y[0] <=> $x[0]);
        $out = array_map(fn($x) => $x[1], array_slice($scored, 0, $n));
        if (!$out) { $out = array_slice(self::templates(), 0, min($n, 2)); }
        return $out;
    }

    public static function aiEnabled(): bool { return (bool)MailHost::aiKey(); }

    /** Three AI reply drafts for a message: [['label','html']] */
    public static function aiReplies(array $m, string $hint = ''): array
    {
        $thread = array_slice(self::thread($m), -6);
        $convo = '';
        foreach ($thread as $t) { $convo .= "--- " . ($t['role'] === 'sent' ? 'Us' : ($t['from_name'] ?: $t['from_email'])) . ' (' . $t['date'] . ")\nSubject: " . $t['subject'] . "\n" . mb_substr(self::stripQuoted((string)$t['body_text']), 0, 3500) . "\n"; }
        $who = $m['from_name'] ?: $m['from_email'];
        $ctx = MailHost::aiContext($m['from_email']);
        $system = "You draft email replies for {$ctx['business']}. {$ctx['about']}\nWrite as {$ctx['sender']}. Warm, clear, professional, plain language, no jargon, no emojis. "
            . "Never invent prices, dates, deadlines or facts that are not in the thread or the context; if something is unknown, ask or offer a call. Keep each reply under 140 words. "
            . "Do not include a signature or sign-off name (it is added automatically); end with a short closing line like 'Thanks,' only if natural. "
            . "Return JSON only: {\"replies\":[{\"label\":\"2-4 word label\",\"body\":\"reply as simple HTML using <p>, <ul>, <li>, <strong>, <a>\"}]} with exactly 3 different approaches (e.g. quick answer, detailed answer, suggest a call).";
        $prompt = "Context about the sender: " . ($ctx['contact'] ?: 'unknown contact') . "\nUseful links: " . json_encode(MailHost::quickLinks()) . "\n\nConversation (newest last):\n$convo\n\nWrite 3 reply options to $who." . ($hint ? "\nOwner's note: $hint" : '');
        $r = self::claude($system, $prompt, 1400);
        $j = self::jsonFrom($r);
        $out = [];
        foreach ($j['replies'] ?? [] as $x) { if (!empty($x['body'])) { $out[] = ['label' => mb_substr((string)($x['label'] ?? 'Reply'), 0, 40), 'html' => MkHtml::composed((string)$x['body'])]; } }
        return $out;
    }

    /** Rewrite the composer text: polish | shorter | friendlier | formal | fix */
    public static function aiRewrite(string $html, string $style): string
    {
        $styles = ['polish' => 'Polish the wording so it reads clearly and professionally.', 'shorter' => 'Make it about half as long while keeping every fact.', 'friendlier' => 'Make it warmer and friendlier.', 'formal' => 'Make it more formal.', 'fix' => 'Fix spelling and grammar only; change nothing else.'];
        $ctx = MailHost::aiContext('');
        $system = "You edit emails for {$ctx['business']}. " . ($styles[$style] ?? $styles['polish']) . " Keep links, names, numbers, dates and {{merge_fields}} exactly. Return JSON only: {\"body\":\"simple HTML using <p>, <ul>, <li>, <strong>, <a>\"}.";
        $j = self::jsonFrom(self::claude($system, MkHtml::composed($html), 1400));
        return isset($j['body']) ? MkHtml::composed((string)$j['body']) : $html;
    }

    /** Write a new email from a short instruction. */
    public static function aiWrite(string $instruction, string $to = ''): array
    {
        $ctx = MailHost::aiContext($to);
        $system = "You write emails for {$ctx['business']}. {$ctx['about']}\nWrite as {$ctx['sender']}. Clear, warm, professional. Never invent prices or facts not given. No signature. Return JSON only: {\"subject\":\"...\",\"body\":\"simple HTML\"}.";
        $j = self::jsonFrom(self::claude($system, "Recipient: " . ($ctx['contact'] ?: $to ?: 'unknown') . "\nUseful links: " . json_encode(MailHost::quickLinks()) . "\nInstruction: $instruction", 1400));
        return ['subject' => (string)($j['subject'] ?? ''), 'html' => MkHtml::composed((string)($j['body'] ?? ''))];
    }

    private static function claude(string $system, string $prompt, int $max): string
    {
        $key = MailHost::aiKey();
        if (!$key) { throw new RuntimeException('Add a Claude API key in Email settings to use AI drafts.'); }
        $payload = json_encode(['model' => MailHost::aiModel(), 'max_tokens' => $max, 'system' => $system, 'messages' => [['role' => 'user', 'content' => $prompt]]]);
        $ch = curl_init('https://api.anthropic.com/v1/messages');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => ['content-type: application/json', 'x-api-key: ' . $key, 'anthropic-version: 2023-06-01']]);
        $body = (string)curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        if ($code !== 200) {
            if (function_exists('storage_log')) { storage_log('mail.log', 'AI HTTP ' . $code . ' ' . mb_substr($body, 0, 300)); }
            throw new RuntimeException($code === 401 ? 'The Claude API key was not accepted. Check it in Email settings.' : 'AI drafting is unavailable right now (HTTP ' . $code . ').');
        }
        $j = json_decode($body, true); $t = '';
        foreach ($j['content'] ?? [] as $b) { if (($b['type'] ?? '') === 'text') { $t .= $b['text']; } }
        return $t;
    }

    private static function jsonFrom(string $t): array
    {
        $t = trim($t);
        if (preg_match('/\{.*\}/s', $t, $m)) { $t = $m[0]; }
        return json_decode($t, true) ?: [];
    }

    public static function stripQuoted(string $text): string
    {
        $lines = explode("\n", $text); $out = [];
        foreach ($lines as $l) {
            if (preg_match('/^On .+wrote:\s*$/', trim($l)) || str_starts_with(trim($l), '---------- Forwarded') || str_starts_with(trim($l), '-----Original Message')) { break; }
            if (!str_starts_with(ltrim($l), '>')) { $out[] = $l; }
        }
        return trim(implode("\n", $out));
    }

    // ------------------------------------------------------------------ bulk

    public static function unsubToken(string $email): string { return substr(hash_hmac('sha256', strtolower($email), MailHost::secret() . '|unsub'), 0, 24); }
    public static function unsubUrl(string $email): string { return MailHost::publicUrl('/email/unsubscribe?e=' . rawurlencode($email) . '&t=' . self::unsubToken($email)); }
    public static function isUnsub(string $email): bool { return (bool)DB::one('SELECT email FROM mail_unsub WHERE email = ?', [strtolower($email)]); }
    public static function unsubscribe(string $email): void { self::boot(); DB::run('INSERT OR IGNORE INTO mail_unsub (email, created_at) VALUES (?, ?)', [strtolower($email), now()]); }

    public static function bulkCreate(array $in): int
    {
        self::boot();
        $a = self::account((int)($in['account_id'] ?? 0)) ?: self::defaultAccount();
        if (!$a) { throw new RuntimeException('Connect a mailbox first.'); }
        $aud = (string)($in['audience'] ?? '');
        $rows = MailHost::audience($aud);
        $subject = trim((string)($in['subject'] ?? ''));
        if ($subject === '') { throw new InvalidArgumentException('Add a subject.'); }
        $id = DB::insert('mail_bulk', ['account_id' => $a['id'], 'name' => trim((string)($in['name'] ?? '')) ?: $subject, 'audience' => $aud, 'subject' => $subject,
            'body_html' => MkHtml::composed((string)($in['html'] ?? '')), 'status' => 'queued', 'created_at' => now()]);
        $seen = []; $n = 0;
        foreach ($rows as $r) {
            $em = strtolower(trim((string)$r['email']));
            if (!filter_var($em, FILTER_VALIDATE_EMAIL) || isset($seen[$em]) || self::isUnsub($em)) { continue; }
            $seen[$em] = 1; $n++;
            DB::insert('mail_queue', ['bulk_id' => $id, 'email' => $em, 'name' => (string)($r['name'] ?? ''), 'vars' => json_encode($r['vars'] ?? [])]);
        }
        DB::run('UPDATE mail_bulk SET total = ? WHERE id = ?', [$n, $id]);
        return $id;
    }

    /** Send up to $max queued messages for one bulk send (or any). */
    public static function bulkRun(?int $bulkId = null, int $max = 12, int $budget = 25): array
    {
        self::boot();
        $t0 = time(); $sent = 0; $fail = 0;
        $w = $bulkId ? 'AND q.bulk_id = ' . (int)$bulkId : '';
        $rows = DB::all("SELECT q.*, b.account_id, b.subject, b.body_html, b.audience FROM mail_queue q JOIN mail_bulk b ON b.id = q.bulk_id WHERE q.status = 'queued' AND b.status IN ('queued','sending') $w ORDER BY q.id LIMIT " . (int)$max);
        foreach ($rows as $r) {
            if (time() - $t0 > $budget) { break; }
            DB::run("UPDATE mail_bulk SET status = 'sending', started_at = COALESCE(started_at, ?) WHERE id = ?", [now(), $r['bulk_id']]);
            if (self::isUnsub($r['email'])) { DB::run("UPDATE mail_queue SET status = 'skipped' WHERE id = ?", [$r['id']]); continue; }
            try {
                $a = self::account((int)$r['account_id']);
                $vars = (json_decode((string)$r['vars'], true) ?: []) + self::varsFor($r['email'], (string)$r['name']);
                $unsub = self::unsubUrl($r['email']);
                $vars['unsubscribe_url'] = $unsub;
                $subject = self::merge((string)$r['subject'], $vars, false);
                $inner = self::merge((string)$r['body_html'], $vars);
                $html = self::brandedHtml($subject, $inner, ['signature' => $a['signature'] ?? '', 'account' => $a, 'unsub_url' => $unsub, 'why' => MailHost::audienceWhy((string)$r['audience'])]);
                $domain = substr(strrchr((string)$a['address'], '@'), 1);
                $raw = MkMime::build(['from' => [(string)$a['name'], (string)$a['address']], 'to' => [[(string)$r['name'], (string)$r['email']]], 'subject' => $subject,
                    'html' => $html, 'text' => MkHtml::toText($inner) . "\n\nUnsubscribe: $unsub", 'attachments' => [], 'message_id' => bin2hex(random_bytes(10)) . '@' . $domain,
                    'headers' => ['List-Unsubscribe' => '<' . $unsub . '>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click', 'Precedence' => 'bulk', 'X-Mailer' => 'MailKit']]);
                MkSmtp::send(self::smtpCfg($a), (string)$a['address'], [(string)$r['email']], $raw);
                DB::run("UPDATE mail_queue SET status = 'sent', sent_at = ? WHERE id = ?", [now(), $r['id']]);
                DB::run('UPDATE mail_bulk SET sent = sent + 1 WHERE id = ?', [$r['bulk_id']]);
                $sent++;
            } catch (Throwable $e) {
                DB::run("UPDATE mail_queue SET status = 'failed', error = ? WHERE id = ?", [mb_substr($e->getMessage(), 0, 250), $r['id']]);
                DB::run('UPDATE mail_bulk SET failed = failed + 1 WHERE id = ?', [$r['bulk_id']]);
                $fail++;
            }
        }
        foreach (DB::all("SELECT id FROM mail_bulk WHERE status IN ('queued','sending')") as $b) {
            if (!(int)DB::val("SELECT COUNT(*) FROM mail_queue WHERE bulk_id = ? AND status = 'queued'", [$b['id']])) { DB::run("UPDATE mail_bulk SET status = 'done', finished_at = ? WHERE id = ?", [now(), $b['id']]); }
        }
        return ['sent' => $sent, 'failed' => $fail];
    }

    /** Called from the app's cron. */
    public static function cron(): array
    {
        self::boot();
        $new = self::syncAll(40);
        $b = self::bulkRun(null, 40, 40);
        return ['new' => $new] + $b;
    }

    private static function rrmdir(string $d): void
    {
        if (!is_dir($d)) { return; }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
        @rmdir($d);
    }
}
