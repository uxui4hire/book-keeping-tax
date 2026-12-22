<?php
declare(strict_types=1);

/** Branded HTML email through SMTP (if configured) or PHP mail(). */
final class Mailer
{
    public static function send(string $to, string $subject, string $html, ?string $replyTo = null): bool
    {
        $from = cfg('mail_from') ?: 'noreply@' . p('domain');
        $body = self::wrap($subject, $html);
        $text = trim(html_entity_decode(strip_tags((string)preg_replace('/<br\s*\/?>|<\/p>|<\/h\d>|<\/li>|<\/tr>/i', "\n", $html)), ENT_QUOTES));
        $b = 'b' . bin2hex(random_bytes(8));
        $headers = [
            'From' => '=?UTF-8?B?' . base64_encode((string)(cfg('mail_from_name') ?: p('name'))) . '?= <' . $from . '>',
            'Reply-To' => $replyTo ?: p('email'),
            'MIME-Version' => '1.0',
            'Content-Type' => 'multipart/alternative; boundary="' . $b . '"',
        ];
        $mime = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
              . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($body)) . "--$b--";
        $subj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $ok = false;
        try {
            if (!getenv('MAIL_DISABLED')) {
                $h = '';
                foreach ($headers as $k => $v) { $h .= "$k: $v\r\n"; }
                $ok = @mail($to, $subj, $mime, rtrim($h), '-f' . $from);
            }
        } catch (Throwable $e) { storage_log('mail.log', 'ERROR ' . $to . ' ' . $e->getMessage()); }
        storage_log('mail.log', ($ok ? 'SENT ' : 'NOT SENT ') . $to . ' | ' . $subject);
        return $ok;
    }

    public static function notify(string $subject, string $html): void
    {
        $to = setting('notify_email') ?: cfg('notify_email');
        if ($to) { self::send($to, $subject, $html); }
    }

    public static function wrap(string $title, string $inner): string
    {
        $c = p('colors');
        return '<!DOCTYPE html><html><body style="margin:0;background:#eef4f8;font-family:Arial,Helvetica,sans-serif;color:#17303f">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef4f8;padding:28px 12px"><tr><td align="center">'
            . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-radius:14px;overflow:hidden">'
            . '<tr><td style="padding:22px 28px;border-bottom:4px solid ' . $c['green'] . '"><a href="' . e(p('site_url')) . '" style="text-decoration:none;font-size:22px;font-weight:800;color:' . $c['blue'] . '">Book-Keeping<span style="color:' . $c['green'] . '">.tax</span></a></td></tr>'
            . '<tr><td style="padding:28px;font-size:15px;line-height:1.6">' . $inner . '</td></tr>'
            . '<tr><td style="padding:16px 28px;background:' . $c['navy'] . ';font-size:12px;color:#b9cbd8">' . e(p('name')) . ' · The directory of bookkeepers · <a href="' . e(p('site_url')) . '" style="color:#b9cbd8">' . e(p('domain')) . '</a></td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    public static function button(string $href, string $label): string
    {
        return '<p style="margin:22px 0"><a href="' . e($href) . '" style="display:inline-block;background:' . p('colors.blue') . ';color:#fff;text-decoration:none;font-weight:700;padding:13px 22px;border-radius:10px">' . e($label) . ' &rarr;</a></p>';
    }
}
