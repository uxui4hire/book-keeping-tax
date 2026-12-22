<?php
declare(strict_types=1);

/** Authenticated SMTP submission (SSL 465 / STARTTLS 587 / plain for local testing). */
final class MkSmtp
{
    /** @param string[] $rcpts */
    public static function send(array $cfg, string $from, array $rcpts, string $raw): void
    {
        $host = (string)$cfg['host']; $port = (int)($cfg['port'] ?? 465); $secure = (string)($cfg['secure'] ?? 'ssl'); $verify = (bool)($cfg['verify'] ?? true);
        $ctx = stream_context_create(['ssl' => ['verify_peer' => $verify, 'verify_peer_name' => $verify, 'allow_self_signed' => !$verify, 'peer_name' => $host, 'SNI_enabled' => true]]);
        $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $err, 20, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) { throw new RuntimeException('Could not reach the outgoing mail server ' . $host . ':' . $port . ($err ? " ($err)" : '')); }
        stream_set_timeout($fp, 30);
        $read = function () use ($fp): string {
            $d = '';
            while (($l = fgets($fp, 1024)) !== false) { $d .= $l; if (strlen($l) < 4 || $l[3] === ' ') { break; } }
            return $d;
        };
        $cmd = function (?string $c, array $ok) use ($fp, $read): string {
            if ($c !== null) { fwrite($fp, $c . "\r\n"); }
            $r = $read();
            if (!in_array((int)substr($r, 0, 3), $ok, true)) {
                $safe = $c !== null && (str_starts_with($c, 'AUTH') || !preg_match('/^[A-Z]/', $c)) ? '(login)' : (string)$c;
                throw new RuntimeException('Mail server said: ' . trim($r) . ' [' . $safe . ']');
            }
            return $r;
        };
        try {
            $cmd(null, [220]);
            $ehlo = $cmd('EHLO ' . (gethostname() ?: 'localhost'), [250]);
            if ($secure === 'starttls') {
                $cmd('STARTTLS', [220]);
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { throw new RuntimeException('STARTTLS failed'); }
                $ehlo = $cmd('EHLO ' . (gethostname() ?: 'localhost'), [250]);
            }
            if (!empty($cfg['user'])) {
                if (stripos($ehlo, 'PLAIN') !== false) {
                    try { $cmd('AUTH PLAIN ' . base64_encode("\0" . $cfg['user'] . "\0" . $cfg['pass']), [235]); }
                    catch (RuntimeException) { throw new RuntimeException('The outgoing mail server rejected the email address or password.'); }
                } else {
                    $cmd('AUTH LOGIN', [334]);
                    $cmd(base64_encode((string)$cfg['user']), [334]);
                    try { $cmd(base64_encode((string)$cfg['pass']), [235]); }
                    catch (RuntimeException) { throw new RuntimeException('The outgoing mail server rejected the email address or password.'); }
                }
            }
            $cmd('MAIL FROM:<' . $from . '>', [250]);
            $ok = 0;
            foreach (array_unique($rcpts) as $r) {
                try { $cmd('RCPT TO:<' . $r . '>', [250, 251]); $ok++; }
                catch (RuntimeException $e) { if (count($rcpts) === 1) { throw $e; } }
            }
            if (!$ok) { throw new RuntimeException('No recipients were accepted.'); }
            $cmd('DATA', [354]);
            $data = preg_replace("/\r?\n/", "\r\n", $raw);
            $data = preg_replace('/^\./m', '..', (string)$data);
            $data .= "\r\n.\r\n"; $off = 0; $len = strlen($data);
            while ($off < $len) { $n = fwrite($fp, substr($data, $off, 65536)); if ($n === false || $n === 0) { throw new RuntimeException('Connection lost while sending'); } $off += $n; }
            $cmd(null, [250]);
            fwrite($fp, "QUIT\r\n");
        } finally {
            fclose($fp);
        }
    }
}
