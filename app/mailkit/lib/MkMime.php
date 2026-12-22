<?php
declare(strict_types=1);

/** RFC 5322 / MIME parsing and building. */
final class MkMime
{
    // ------------------------------------------------------------------ parsing

    /**
     * @return array{headers:array, subject:string, from:array, to:array, cc:array, reply_to:array, date:?string,
     *   message_id:string, in_reply_to:string, references:array, text:string, html:string, attachments:array}
     */
    public static function parse(string $raw): array
    {
        [$h, $body] = self::split($raw);
        $headers = self::headers($h);
        $msg = [
            'headers' => $headers,
            'subject' => self::decodeHeader(self::h($headers, 'subject')),
            'from' => self::addresses(self::h($headers, 'from')),
            'to' => self::addresses(self::h($headers, 'to')),
            'cc' => self::addresses(self::h($headers, 'cc')),
            'reply_to' => self::addresses(self::h($headers, 'reply-to')),
            'date' => self::date(self::h($headers, 'date')),
            'message_id' => self::msgid(self::h($headers, 'message-id')),
            'in_reply_to' => self::msgid(self::h($headers, 'in-reply-to')),
            'references' => self::msgids(self::h($headers, 'references')),
            'list_unsubscribe' => self::h($headers, 'list-unsubscribe'),
            'text' => '', 'html' => '', 'attachments' => [],
        ];
        $idx = 0;
        self::walk($headers, $body, $msg, $idx, '');
        if ($msg['text'] === '' && $msg['html'] !== '') { $msg['text'] = MkHtml::toText($msg['html']); }
        return $msg;
    }

    private static function walk(array $headers, string $body, array &$msg, int &$idx, string $path): void
    {
        [$type, $params] = self::ctype(self::h($headers, 'content-type') ?: 'text/plain; charset=us-ascii');
        $enc = strtolower(trim(self::h($headers, 'content-transfer-encoding')));
        [$disp, $dparams] = self::ctype(self::h($headers, 'content-disposition'));
        $filename = self::filename($dparams) ?: self::filename($params);
        if (str_starts_with($type, 'multipart/')) {
            $b = $params['boundary'] ?? '';
            if ($b === '') { return; }
            $parts = self::parts($body, $b);
            $alt = $type === 'multipart/alternative';
            foreach ($parts as $k => $p) {
                [$ph, $pb] = self::split($p);
                self::walk(self::headers($ph), $pb, $msg, $idx, $path . ($path === '' ? '' : '.') . ($k + 1));
            }
            return;
        }
        if ($type === 'message/rfc822' && $disp !== 'attachment') {
            $inner = self::parse(self::decodeBody($body, $enc));
            $msg['attachments'][] = ['idx' => $idx++, 'name' => ($inner['subject'] ?: 'message') . '.eml', 'mime' => 'message/rfc822', 'size' => strlen($body), 'cid' => '', 'inline' => false];
            return;
        }
        $isText = ($type === 'text/plain' || $type === 'text/html') && $disp !== 'attachment' && $filename === '';
        if ($isText) {
            $content = self::charset(self::decodeBody($body, $enc), $params['charset'] ?? '');
            if ($type === 'text/html' && $msg['html'] === '') { $msg['html'] = $content; }
            elseif ($type === 'text/plain' && $msg['text'] === '') { $msg['text'] = $content; }
            elseif ($type === 'text/plain' && $msg['html'] === '' ) { $msg['text'] .= "\n\n" . $content; }
            return;
        }
        $cid = trim(self::h($headers, 'content-id'), " <>\t");
        $data = self::decodeBody($body, $enc);
        $msg['attachments'][] = [
            'idx' => $idx++, 'name' => $filename ?: ($cid ? 'image-' . $idx . '.' . self::ext($type) : 'attachment-' . $idx . '.' . self::ext($type)),
            'mime' => $type, 'size' => strlen($data), 'cid' => $cid, 'inline' => $cid !== '' && $disp !== 'attachment',
        ];
    }

    /** Return the decoded bytes of attachment $want (as numbered by parse()). */
    public static function attachment(string $raw, int $want): ?array
    {
        $found = null; $idx = 0;
        $walker = function (array $headers, string $body) use (&$walker, &$found, &$idx, $want) {
            if ($found) { return; }
            [$type, $params] = self::ctype(self::h($headers, 'content-type') ?: 'text/plain');
            $enc = strtolower(trim(self::h($headers, 'content-transfer-encoding')));
            [$disp, $dparams] = self::ctype(self::h($headers, 'content-disposition'));
            $filename = self::filename($dparams) ?: self::filename($params);
            if (str_starts_with($type, 'multipart/')) {
                foreach (self::parts($body, $params['boundary'] ?? '') as $p) { [$ph, $pb] = self::split($p); $walker(self::headers($ph), $pb); }
                return;
            }
            if ($type === 'message/rfc822' && $disp !== 'attachment') {
                if ($idx++ === $want) { $found = ['name' => 'message.eml', 'mime' => 'message/rfc822', 'data' => self::decodeBody($body, $enc)]; }
                return;
            }
            if (($type === 'text/plain' || $type === 'text/html') && $disp !== 'attachment' && $filename === '') { return; }
            $cid = trim(self::h($headers, 'content-id'), " <>\t");
            if ($idx++ === $want) {
                $found = ['name' => $filename ?: 'attachment.' . self::ext($type), 'mime' => $type, 'cid' => $cid, 'data' => self::decodeBody($body, $enc)];
            }
        };
        [$h, $b] = self::split($raw);
        $walker(self::headers($h), $b);
        return $found;
    }

    public static function split(string $raw): array
    {
        $raw = ltrim($raw, "\r\n");
        $p = strpos($raw, "\r\n\r\n"); $q = strpos($raw, "\n\n");
        if ($p !== false && ($q === false || $p <= $q + 1)) { return [substr($raw, 0, $p), (string)substr($raw, $p + 4)]; }
        if ($q !== false) { return [substr($raw, 0, $q), (string)substr($raw, $q + 2)]; }
        return [$raw, ''];
    }

    public static function headers(string $block): array
    {
        $out = [];
        $block = preg_replace("/\r?\n[ \t]+/", ' ', $block);
        foreach (preg_split("/\r?\n/", (string)$block) as $line) {
            $p = strpos($line, ':');
            if ($p === false) { continue; }
            $out[strtolower(trim(substr($line, 0, $p)))][] = trim(substr($line, $p + 1));
        }
        return $out;
    }

    public static function h(array $headers, string $name): string { return (string)($headers[$name][0] ?? ''); }

    private static function parts(string $body, string $boundary): array
    {
        if ($boundary === '') { return []; }
        $parts = preg_split('/\r?\n?--' . preg_quote($boundary, '/') . '(?:--)?[ \t]*\r?\n?/', "\n" . $body);
        if (!$parts) { return []; }
        array_shift($parts); // preamble
        $out = [];
        foreach ($parts as $p) { if (trim($p) !== '') { $out[] = $p; } }
        // drop epilogue that follows the closing boundary
        if (preg_match('/--' . preg_quote($boundary, '/') . '--/', $body) && count($out) > 0) {
            $close = strpos($body, '--' . $boundary . '--');
            $epi = trim(substr($body, $close + strlen($boundary) + 4));
            if ($epi !== '' && trim(end($out)) === $epi) { array_pop($out); }
        }
        return $out;
    }

    public static function ctype(string $v): array
    {
        if ($v === '') { return ['', []]; }
        $segs = self::splitParams($v);
        $type = strtolower(trim((string)array_shift($segs)));
        $params = []; $cont = [];
        foreach ($segs as $s) {
            $p = strpos($s, '=');
            if ($p === false) { continue; }
            $k = strtolower(trim(substr($s, 0, $p))); $val = trim(substr($s, $p + 1));
            if (strlen($val) > 1 && $val[0] === '"' && str_ends_with($val, '"')) { $val = stripcslashes(substr($val, 1, -1)); }
            if (preg_match('/^(.+)\*(\d+)\*?$/', $k, $m)) { $cont[$m[1]][(int)$m[2]] = [$val, str_ends_with($k, '*')]; continue; }
            if (str_ends_with($k, '*')) { $params[substr($k, 0, -1)] = self::rfc2231($val); continue; }
            $params[$k] = $val;
        }
        foreach ($cont as $k => $pieces) {
            ksort($pieces); $joined = ''; $enc = false;
            foreach ($pieces as [$val, $isEnc]) { $joined .= $val; $enc = $enc || $isEnc; }
            $params[$k] = $enc ? self::rfc2231($joined) : $joined;
        }
        return [$type, $params];
    }

    private static function splitParams(string $v): array
    {
        $out = []; $cur = ''; $inq = false;
        for ($i = 0, $n = strlen($v); $i < $n; $i++) {
            $c = $v[$i];
            if ($c === '"' && ($i === 0 || $v[$i - 1] !== '\\')) { $inq = !$inq; }
            if ($c === ';' && !$inq) { $out[] = $cur; $cur = ''; continue; }
            $cur .= $c;
        }
        $out[] = $cur;
        return $out;
    }

    private static function rfc2231(string $v): string
    {
        if (preg_match("/^([^']*)'[^']*'(.*)$/", $v, $m)) { return self::charset(rawurldecode($m[2]), $m[1] ?: 'utf-8'); }
        return rawurldecode($v);
    }

    private static function filename(array $params): string
    {
        $f = $params['filename'] ?? $params['name'] ?? '';
        $f = self::decodeHeader($f);
        $f = trim(str_replace(['/', '\\', "\0"], '-', $f));
        return mb_substr($f, 0, 180);
    }

    public static function decodeBody(string $body, string $enc): string
    {
        return match ($enc) {
            'base64' => (string)base64_decode(preg_replace('/[^A-Za-z0-9+\/=]/', '', $body)),
            'quoted-printable' => quoted_printable_decode(preg_replace("/=\r?\n/", '', $body)),
            default => $body,
        };
    }

    public static function charset(string $s, string $cs): string
    {
        $cs = strtolower(trim($cs, " \"'"));
        if ($cs === '' || $cs === 'us-ascii' || $cs === 'ascii') { $cs = 'utf-8'; }
        if ($cs === 'utf-8' || $cs === 'utf8') { return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'Windows-1252'); }
        $map = ['iso-8859-1' => 'Windows-1252', 'latin1' => 'Windows-1252', 'cp1252' => 'Windows-1252', 'ks_c_5601-1987' => 'EUC-KR', 'gb2312' => 'GB18030', 'gbk' => 'GB18030'];
        $cs = $map[$cs] ?? $cs;
        $r = @mb_convert_encoding($s, 'UTF-8', $cs);
        if ($r === false || $r === '') { $r = @iconv($cs, 'UTF-8//IGNORE', $s); }
        return $r === false ? mb_convert_encoding($s, 'UTF-8', 'Windows-1252') : $r;
    }

    public static function decodeHeader(string $v): string
    {
        if ($v === '' || !str_contains($v, '=?')) { return self::charset($v, 'utf-8'); }
        $v = preg_replace('/\?=\s+=\?/', '?==?', $v);
        return (string)preg_replace_callback('/=\?([^?]+)\?([bBqQ])\?([^?]*)\?=/', function ($m) {
            $data = strtoupper($m[2]) === 'B' ? (string)base64_decode($m[3]) : quoted_printable_decode(str_replace('_', ' ', $m[3]));
            return self::charset($data, preg_replace('/\*.*$/', '', $m[1]));
        }, $v);
    }

    /** @return array<int, array{name:string, email:string}> */
    public static function addresses(string $v): array
    {
        $v = self::decodeHeader($v);
        $out = []; $cur = ''; $inq = false; $ang = 0;
        for ($i = 0, $n = strlen($v); $i < $n; $i++) {
            $c = $v[$i];
            if ($c === '"') { $inq = !$inq; }
            if (!$inq && $c === '<') { $ang++; } if (!$inq && $c === '>') { $ang--; }
            if (($c === ',' || $c === ';') && !$inq && $ang <= 0) { $out[] = $cur; $cur = ''; continue; }
            $cur .= $c;
        }
        $out[] = $cur;
        $res = [];
        foreach ($out as $a) {
            $a = trim($a);
            if ($a === '') { continue; }
            if (preg_match('/^(.*)<([^>]+)>\s*$/s', $a, $m)) { $name = trim(trim($m[1]), '" '); $email = trim($m[2]); }
            else { $name = ''; $email = trim($a, '<> '); }
            $email = strtolower($email);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { continue; }
            $res[] = ['name' => str_replace('\\"', '"', $name), 'email' => $email];
        }
        return $res;
    }

    private static function date(string $v): ?string
    {
        if ($v === '') { return null; }
        $v = preg_replace('/\s*\(.*\)\s*$/', '', $v);
        $t = strtotime((string)$v);
        return $t ? date('Y-m-d H:i:s', $t) : null;
    }

    private static function msgid(string $v): string { return preg_match('/<([^>]+)>/', $v, $m) ? $m[1] : trim($v, " <>"); }
    private static function msgids(string $v): array { preg_match_all('/<([^>]+)>/', $v, $m); return $m[1]; }

    public static function ext(string $mime): string
    {
        return ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp', 'application/pdf' => 'pdf', 'text/csv' => 'csv', 'text/calendar' => 'ics',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx', 'application/zip' => 'zip'][$mime] ?? 'bin';
    }

    // ------------------------------------------------------------------ building

    public static function encodeHeader(string $v): string
    {
        if (!preg_match('/[^\x20-\x7e]/', $v)) { return $v; }
        $out = []; $chunk = '';
        foreach (mb_str_split($v) as $ch) {
            if (strlen(base64_encode($chunk . $ch)) > 60) { $out[] = '=?UTF-8?B?' . base64_encode($chunk) . '?='; $chunk = ''; }
            $chunk .= $ch;
        }
        if ($chunk !== '') { $out[] = '=?UTF-8?B?' . base64_encode($chunk) . '?='; }
        return implode("\r\n ", $out);
    }

    public static function addr(string $name, string $email): string
    {
        if ($name === '') { return $email; }
        $enc = preg_match('/[^\x20-\x7e]/', $name) ? self::encodeHeader($name) : '"' . str_replace('"', '', $name) . '"';
        return $enc . ' <' . $email . '>';
    }

    /**
     * @param array $m ['from'=>[name,email], 'to'=>[[name,email]], 'cc'=>[], 'subject', 'html', 'text', 'attachments'=>[['name','mime','data','cid'?]],
     *                 'message_id', 'in_reply_to', 'references'=>[], 'headers'=>[]]
     */
    public static function build(array $m): string
    {
        $eol = "\r\n";
        $h = [];
        $h[] = 'Date: ' . date('r');
        $h[] = 'From: ' . self::addr($m['from'][0], $m['from'][1]);
        if (!empty($m['to'])) { $h[] = 'To: ' . implode(', ', array_map(fn($a) => self::addr($a[0], $a[1]), $m['to'])); }
        if (!empty($m['cc'])) { $h[] = 'Cc: ' . implode(', ', array_map(fn($a) => self::addr($a[0], $a[1]), $m['cc'])); }
        if (!empty($m['reply_to'])) { $h[] = 'Reply-To: ' . $m['reply_to']; }
        $h[] = 'Subject: ' . self::encodeHeader((string)$m['subject']);
        $h[] = 'Message-ID: <' . $m['message_id'] . '>';
        if (!empty($m['in_reply_to'])) { $h[] = 'In-Reply-To: <' . $m['in_reply_to'] . '>'; }
        if (!empty($m['references'])) { $h[] = 'References: ' . implode(' ', array_map(fn($r) => '<' . $r . '>', $m['references'])); }
        foreach ($m['headers'] ?? [] as $k => $v) { $h[] = $k . ': ' . $v; }
        $h[] = 'MIME-Version: 1.0';

        $alt = 'alt_' . bin2hex(random_bytes(8));
        $altBody = '--' . $alt . $eol . 'Content-Type: text/plain; charset=UTF-8' . $eol . 'Content-Transfer-Encoding: quoted-printable' . $eol . $eol
            . quoted_printable_encode(str_replace("\n", "\r\n", str_replace("\r\n", "\n", (string)$m['text']))) . $eol
            . '--' . $alt . $eol . 'Content-Type: text/html; charset=UTF-8' . $eol . 'Content-Transfer-Encoding: quoted-printable' . $eol . $eol
            . quoted_printable_encode((string)$m['html']) . $eol . '--' . $alt . '--' . $eol;

        $inline = array_values(array_filter($m['attachments'] ?? [], fn($a) => !empty($a['cid'])));
        $files = array_values(array_filter($m['attachments'] ?? [], fn($a) => empty($a['cid'])));
        $part = function (array $a) use ($eol): string {
            $name = (string)$a['name'];
            $fn = preg_match('/[^\x20-\x7e]/', $name) ? "filename*=UTF-8''" . rawurlencode($name) : 'filename="' . str_replace('"', '', $name) . '"';
            return 'Content-Type: ' . ($a['mime'] ?: 'application/octet-stream') . '; name="' . str_replace('"', '', self::encodeHeader($name)) . '"' . $eol
                . 'Content-Transfer-Encoding: base64' . $eol
                . 'Content-Disposition: ' . (!empty($a['cid']) ? 'inline' : 'attachment') . '; ' . $fn . $eol
                . (!empty($a['cid']) ? 'Content-ID: <' . $a['cid'] . '>' . $eol : '') . $eol
                . rtrim(chunk_split(base64_encode((string)$a['data']), 76, $eol)) . $eol;
        };

        $body = 'Content-Type: multipart/alternative; boundary="' . $alt . '"' . $eol . $eol . $altBody;
        if ($inline) {
            $rel = 'rel_' . bin2hex(random_bytes(8));
            $b = '--' . $rel . $eol . $body;
            foreach ($inline as $a) { $b .= '--' . $rel . $eol . $part($a); }
            $body = 'Content-Type: multipart/related; boundary="' . $rel . '"' . $eol . $eol . $b . '--' . $rel . '--' . $eol;
        }
        if ($files) {
            $mix = 'mix_' . bin2hex(random_bytes(8));
            $b = '--' . $mix . $eol . $body;
            foreach ($files as $a) { $b .= '--' . $mix . $eol . $part($a); }
            $body = 'Content-Type: multipart/mixed; boundary="' . $mix . '"' . $eol . $eol . $b . '--' . $mix . '--' . $eol;
        }
        return implode($eol, $h) . $eol . $body;
    }
}
