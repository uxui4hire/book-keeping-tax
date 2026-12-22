<?php
declare(strict_types=1);

/**
 * Minimal IMAP4rev1 client over plain sockets (no php-imap extension needed).
 * Supports LOGIN, LIST, SELECT/EXAMINE, UID SEARCH/FETCH/STORE/MOVE/COPY/EXPUNGE, APPEND, CREATE, IDLE-free polling.
 */
final class MkImap
{
    /** @var resource|null */
    private $fp = null;
    private int $tag = 0;
    private string $buf = '';
    public array $caps = [];
    public string $delim = '/';

    public function __construct(private string $host, private int $port = 993, private string $secure = 'ssl', private bool $verify = true, private int $timeout = 25) {}

    public function connect(): void
    {
        $ctx = stream_context_create(['ssl' => ['verify_peer' => $this->verify, 'verify_peer_name' => $this->verify, 'allow_self_signed' => !$this->verify, 'SNI_enabled' => true, 'peer_name' => $this->host]]);
        $scheme = $this->secure === 'ssl' ? 'ssl://' : 'tcp://';
        $fp = @stream_socket_client($scheme . $this->host . ':' . $this->port, $errno, $err, $this->timeout, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) { throw new RuntimeException('Could not reach the mail server ' . $this->host . ':' . $this->port . ($err ? " ($err)" : '')); }
        stream_set_timeout($fp, $this->timeout);
        $this->fp = $fp;
        $greet = $this->line();
        if (!str_starts_with($greet, '* OK') && !str_starts_with($greet, '* PREAUTH')) { throw new RuntimeException('Unexpected greeting: ' . trim($greet)); }
        if ($this->secure === 'starttls') {
            $this->cmd('STARTTLS');
            if (!stream_socket_enable_crypto($this->fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { throw new RuntimeException('STARTTLS failed'); }
        }
    }

    public function login(string $user, string $pass): void
    {
        try { $this->cmd('LOGIN ' . self::q($user) . ' ' . self::q($pass)); }
        catch (RuntimeException $e) { throw new RuntimeException('The mail server rejected the email address or password.'); }
        $r = $this->cmd('CAPABILITY');
        foreach ($r['untagged'] as $u) { if (stripos($u[0], 'CAPABILITY') === 0) { $this->caps = array_map('strtoupper', preg_split('/\s+/', trim(substr($u[0], 10)))); } }
    }

    public function has(string $cap): bool { return in_array(strtoupper($cap), $this->caps, true); }

    public function logout(): void
    {
        if ($this->fp) { try { $this->cmd('LOGOUT'); } catch (Throwable) {} @fclose($this->fp); $this->fp = null; }
    }

    public function __destruct() { if ($this->fp) { @fclose($this->fp); } }

    /** @return array<int, array{name:string, flags:array, role:?string}> */
    public function folders(): array
    {
        $out = [];
        $r = $this->cmd('LIST "" "*"');
        foreach ($r['untagged'] as [$text, $lits]) {
            if (stripos($text, 'LIST ') !== 0) { continue; }
            $p = self::parse(substr($text, 5), $lits);
            $flags = array_map('strtolower', (array)($p[0] ?? []));
            if (isset($p[1]) && is_string($p[1]) && $p[1] !== '') { $this->delim = $p[1]; }
            $name = (string)($p[2] ?? '');
            if ($name === '' || in_array('\\noselect', $flags, true)) { continue; }
            $role = null;
            foreach (['\\sent' => 'sent', '\\trash' => 'trash', '\\drafts' => 'drafts', '\\junk' => 'junk', '\\archive' => 'archive'] as $f => $ro) { if (in_array($f, $flags, true)) { $role = $ro; } }
            if (strtoupper($name) === 'INBOX') { $role = 'inbox'; }
            if (!$role) {
                $leaf = strtolower((string)preg_replace('/^.*[.\/]/', '', $name));
                $role = match (true) {
                    in_array($leaf, ['sent', 'sent items', 'sent messages', 'sent mail'], true) => 'sent',
                    in_array($leaf, ['trash', 'deleted', 'deleted items', 'deleted messages', 'bin'], true) => 'trash',
                    in_array($leaf, ['drafts', 'draft'], true) => 'drafts',
                    in_array($leaf, ['junk', 'spam', 'junk e-mail', 'junk email'], true) => 'junk',
                    in_array($leaf, ['archive', 'archives', 'all mail'], true) => 'archive',
                    default => null,
                };
            }
            $out[] = ['name' => $name, 'flags' => $flags, 'role' => $role];
        }
        return $out;
    }

    /** @return array{exists:int, uidvalidity:int, uidnext:int} */
    public function select(string $folder, bool $readonly = false): array
    {
        $r = $this->cmd(($readonly ? 'EXAMINE ' : 'SELECT ') . self::q($folder));
        $info = ['exists' => 0, 'uidvalidity' => 0, 'uidnext' => 0];
        foreach ($r['untagged'] as [$t]) {
            if (preg_match('/^(\d+) EXISTS/i', $t, $m)) { $info['exists'] = (int)$m[1]; }
            if (preg_match('/UIDVALIDITY (\d+)/i', $t, $m)) { $info['uidvalidity'] = (int)$m[1]; }
            if (preg_match('/UIDNEXT (\d+)/i', $t, $m)) { $info['uidnext'] = (int)$m[1]; }
        }
        return $info;
    }

    public function create(string $folder): void { try { $this->cmd('CREATE ' . self::q($folder)); } catch (RuntimeException) {} }

    /** @return int[] */
    public function search(string $criteria): array
    {
        $r = $this->cmd('UID SEARCH ' . $criteria);
        $ids = [];
        foreach ($r['untagged'] as [$t]) { if (stripos($t, 'SEARCH') === 0) { foreach (preg_split('/\s+/', trim(substr($t, 6))) as $n) { if ($n !== '' && ctype_digit($n)) { $ids[] = (int)$n; } } } }
        sort($ids);
        return $ids;
    }

    /**
     * @param int[] $uids
     * @return array<int, array{uid:int, flags:array, date:string, size:int, raw:?string}>
     */
    public function fetch(array $uids, bool $withBody = true): array
    {
        if (!$uids) { return []; }
        $items = 'UID FLAGS INTERNALDATE RFC822.SIZE' . ($withBody ? ' BODY.PEEK[]' : '');
        $r = $this->cmd('UID FETCH ' . self::set($uids) . ' (' . $items . ')');
        $out = [];
        foreach ($r['untagged'] as [$text, $lits]) {
            if (!preg_match('/^\d+ FETCH (.*)$/is', $text, $m)) { continue; }
            $p = self::parse($m[1], $lits);
            $list = $p[0] ?? [];
            $row = ['uid' => 0, 'flags' => [], 'date' => '', 'size' => 0, 'raw' => null];
            for ($i = 0; $i + 1 < count($list); $i += 2) {
                $k = strtoupper((string)$list[$i]); $v = $list[$i + 1];
                if ($k === 'UID') { $row['uid'] = (int)$v; }
                elseif ($k === 'FLAGS') { $row['flags'] = array_map('strtolower', (array)$v); }
                elseif ($k === 'INTERNALDATE') { $row['date'] = (string)$v; }
                elseif ($k === 'RFC822.SIZE') { $row['size'] = (int)$v; }
                elseif (str_starts_with($k, 'BODY[')) { $row['raw'] = is_string($v) ? $v : null; }
            }
            if ($row['uid']) { $out[$row['uid']] = $row; }
        }
        ksort($out);
        return $out;
    }

    public function store(array $uids, string $op, array $flags): void
    {
        if (!$uids) { return; }
        $this->cmd('UID STORE ' . self::set($uids) . ' ' . $op . 'FLAGS.SILENT (' . implode(' ', $flags) . ')');
    }

    public function move(array $uids, string $to): void
    {
        if (!$uids) { return; }
        if ($this->has('MOVE')) { $this->cmd('UID MOVE ' . self::set($uids) . ' ' . self::q($to)); return; }
        $this->cmd('UID COPY ' . self::set($uids) . ' ' . self::q($to));
        $this->store($uids, '+', ['\\Deleted']);
        $this->cmd($this->has('UIDPLUS') ? 'UID EXPUNGE ' . self::set($uids) : 'EXPUNGE');
    }

    public function expungeUids(array $uids): void
    {
        if (!$uids) { return; }
        $this->store($uids, '+', ['\\Deleted']);
        $this->cmd($this->has('UIDPLUS') ? 'UID EXPUNGE ' . self::set($uids) : 'EXPUNGE');
    }

    public function append(string $folder, string $raw, array $flags = ['\\Seen']): void
    {
        $raw = preg_replace("/\r?\n/", "\r\n", $raw);
        $tag = $this->nextTag();
        $this->write($tag . ' APPEND ' . self::q($folder) . ' (' . implode(' ', $flags) . ') {' . strlen($raw) . "}\r\n");
        $l = $this->line();
        if (!str_starts_with($l, '+')) { throw new RuntimeException('APPEND refused: ' . trim($l)); }
        $this->write($raw . "\r\n");
        $this->readUntil($tag);
    }

    // ------------------------------------------------------------------ protocol plumbing

    /** @return array{untagged: array<int, array{0:string,1:array}>, status:string} */
    public function cmd(string $command): array
    {
        $tag = $this->nextTag();
        $this->write($tag . ' ' . $command . "\r\n");
        return $this->readUntil($tag);
    }

    private function nextTag(): string { return 'A' . str_pad((string)(++$this->tag), 4, '0', STR_PAD_LEFT); }

    private function write(string $s): void
    {
        if (!$this->fp) { throw new RuntimeException('Not connected'); }
        $len = strlen($s); $off = 0;
        while ($off < $len) {
            $n = fwrite($this->fp, substr($s, $off, 65536));
            if ($n === false || $n === 0) { throw new RuntimeException('Connection to the mail server was lost'); }
            $off += $n;
        }
    }

    private function line(): string
    {
        while (($p = strpos($this->buf, "\r\n")) === false) { $this->fill(); }
        $l = substr($this->buf, 0, $p + 2); $this->buf = (string)substr($this->buf, $p + 2);
        return $l;
    }

    private function bytes(int $n): string
    {
        while (strlen($this->buf) < $n) { $this->fill(); }
        $b = substr($this->buf, 0, $n); $this->buf = (string)substr($this->buf, $n);
        return $b;
    }

    private function fill(): void
    {
        $d = fread($this->fp, 65536);
        if ($d === false || ($d === '' && (feof($this->fp) || (stream_get_meta_data($this->fp)['timed_out'] ?? false)))) { throw new RuntimeException('The mail server stopped responding'); }
        $this->buf .= $d;
    }

    private function readUntil(string $tag): array
    {
        $untagged = []; $cur = null;
        while (true) {
            $l = $this->line();
            $lits = [];
            $text = rtrim($l, "\r\n");
            // literals: line ends with {n}
            while (preg_match('/\{(\d+)\}$/', $text, $m)) {
                $lits[] = $this->bytes((int)$m[1]);
                $text .= "\x00" . rtrim($this->line(), "\r\n");
            }
            if (str_starts_with($text, '* ')) { $untagged[] = [substr($text, 2), $lits]; continue; }
            if (str_starts_with($text, '+')) { continue; }
            if (str_starts_with($text, $tag . ' ')) {
                $st = substr($text, strlen($tag) + 1);
                if (stripos($st, 'OK') !== 0) { throw new RuntimeException('IMAP: ' . $st); }
                return ['untagged' => $untagged, 'status' => $st];
            }
        }
    }

    /** Parse an IMAP data string (with \x00-separated literal markers) into nested arrays. */
    public static function parse(string $s, array $lits): array
    {
        $i = 0; $li = 0; $n = strlen($s);
        $stack = [[]];
        while ($i < $n) {
            $c = $s[$i];
            if ($c === ' ' || $c === "\x00") { $i++; continue; }
            if ($c === '(') { $stack[] = []; $i++; continue; }
            if ($c === ')') { $top = array_pop($stack); $stack[count($stack) - 1][] = $top; $i++; continue; }
            if ($c === '"') {
                $i++; $v = '';
                while ($i < $n && $s[$i] !== '"') { if ($s[$i] === '\\' && $i + 1 < $n) { $i++; } $v .= $s[$i]; $i++; }
                $i++; $stack[count($stack) - 1][] = $v; continue;
            }
            if ($c === '{' && preg_match('/\G\{(\d+)\}/', $s, $m, 0, $i)) {
                $i += strlen($m[0]);
                $stack[count($stack) - 1][] = $lits[$li++] ?? '';
                continue;
            }
            $v = '';
            while ($i < $n && !in_array($s[$i], [' ', '(', ')', "\x00"], true)) {
                if ($s[$i] === '[') { $j = strpos($s, ']', $i); $j = $j === false ? $n - 1 : $j; $v .= substr($s, $i, $j - $i + 1); $i = $j + 1; continue; }
                $v .= $s[$i]; $i++;
            }
            $stack[count($stack) - 1][] = strtoupper($v) === 'NIL' ? null : $v;
        }
        return $stack[0];
    }

    public static function q(string $s): string { return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $s) . '"'; }

    /** Compact a list of UIDs into an IMAP sequence set (1:5,7,9:12). */
    public static function set(array $uids): string
    {
        $uids = array_values(array_unique(array_map('intval', $uids))); sort($uids);
        $parts = []; $start = $prev = null;
        foreach ($uids as $u) {
            if ($start === null) { $start = $prev = $u; continue; }
            if ($u === $prev + 1) { $prev = $u; continue; }
            $parts[] = $start === $prev ? (string)$start : "$start:$prev"; $start = $prev = $u;
        }
        if ($start !== null) { $parts[] = $start === $prev ? (string)$start : "$start:$prev"; }
        return implode(',', $parts);
    }
}
