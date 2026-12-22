<?php
declare(strict_types=1);

/** Defaults shared by every host app. The app's MailHost extends this and fills in brand, contacts, records, audiences. */
abstract class MkHostBase
{
    public static function base(): string { return '/admin/mail'; }
    /** Who may connect mailboxes, change server settings and the AI key. Hosts with an admin/tech split override these. */
    public static function canManage(): bool { return true; }
    public static function requireManage(): void { static::requireAdmin(); }
    /** Where someone without manage rights asks for help (null hides the link). */
    public static function supportUrl(): ?string { return null; }
    public static function adminUrl(): string { return '/admin'; }

    /** 20i (StackMail) mailbox servers. */
    public static function serverDefaults(): array
    {
        return ['imap_host' => 'imap.stackmail.com', 'imap_port' => 993, 'imap_secure' => 'ssl', 'smtp_host' => 'smtp.stackmail.com', 'smtp_port' => 465, 'smtp_secure' => 'ssl'];
    }

    public static function aiKey(): ?string
    {
        $k = setting('mk_ai_key');
        if ($k) { $d = Crypto::decrypt((string)$k); if ($d) { return $d; } }
        return cfg('anthropic_key') ?: null;
    }
    public static function aiModel(): string { return (string)(setting('mk_ai_model') ?: cfg('ai_model_fast') ?: 'claude-haiku-5-5'); }
    public static function secret(): string { return (string)cfg('app_key'); }

    public static function sampleVars(): array
    {
        return ['first_name' => 'Alex', 'name' => 'Alex Morgan', 'business' => 'Morgan Plumbing Co.', 'email' => 'alex@example.com'];
    }

    public static function mergeFields(): array
    {
        return ['first_name' => 'First name', 'name' => 'Full name', 'business' => 'Business name', 'email' => 'Email address', 'my_name' => 'Your name', 'company' => 'Your company'];
    }

    public static function audienceWhy(string $key): string { return 'contact'; }

    public static function publicPage(string $title, string $body): never
    {
        $b = static::brand();
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . e($title . ' · ' . $b['name']) . '</title>'
            . ($b['font_css'] ?? '') . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:' . e($b['paper'] ?? '#f6f7f9') . ';font:16px/1.6 ' . ($b['ui_font'] ?? 'system-ui,sans-serif') . ';color:' . e($b['ink'] ?? '#1d2327') . '}'
            . '.c{max-width:460px;margin:24px;background:#fff;padding:34px;border-radius:24px 0 24px 0;box-shadow:0 30px 60px -40px rgba(0,0,0,.4);border-top:4px solid ' . e($b['accent']) . '}h1{font:700 24px ' . ($b['head_font'] ?? 'inherit') . ';margin:0 0 10px}'
            . '.mk-pub-btn{background:' . e($b['primary']) . ';color:#fff;border:0;font:700 15px inherit;padding:13px 22px;border-radius:12px 0 12px 0;cursor:pointer}a{color:' . e($b['primary']) . '}.f{margin-top:22px;font-size:13px;color:#7b838a}</style></head><body><main class="c">'
            . $body . '<p class="f"><a href="' . e(static::publicUrl('/')) . '">' . e($b['name']) . '</a></p></main></body></html>';
        exit;
    }

    public static function icon(string $n, int $s = 18): string
    {
        static $p = [
            'inbox' => '<path d="M4 13h4l2 3h4l2-3h4M5 5h14l1 8v6H4v-6z"/>',
            'starred' => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
            'sent' => '<path d="M21 3 10 14M21 3l-7 18-4-7-7-4z"/>', 'send' => '<path d="M21 3 10 14M21 3l-7 18-4-7-7-4z"/>',
            'drafts' => '<path d="M14 3H6v18h12V7zM14 3v4h4M9 13h6M9 17h4"/>',
            'archive' => '<path d="M4 7h16v13H4zM3 4h18v3H3zM10 11h4"/>',
            'junk' => '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/>',
            'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
            'bulk' => '<path d="M3 8l9 6 9-6M3 8v10h18V8M3 8l9-5 9 5"/>',
            'templates' => '<path d="M4 4h16v6H4zM4 14h7v6H4zM15 14h5v6h-5z"/>',
            'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 15.1V15a2 2 0 1 1 0-4h.1A1.7 1.7 0 0 0 4.6 9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 9 4.6V4.5a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 19.4 9H19.5a2 2 0 1 1 0 4h-.1z"/>',
            'read' => '<path d="M3 9l9 6 9-6M3 9l9-6 9 6v11H3z"/>', 'unread' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
            'mailopen' => '<path d="M3 9l9 6 9-6M3 9l9-6 9 6v11H3z"/>',
            'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
            'clip' => '<path d="m21 11-8.5 8.5a5 5 0 0 1-7-7L14 4a3.5 3.5 0 0 1 5 5l-8.5 8.5a2 2 0 0 1-3-3L15 7"/>',
            'reply' => '<path d="M10 9V5l-7 7 7 7v-4c5 0 8 1.5 11 5-1-6-4-10-11-11z"/>',
            'replyall' => '<path d="M7 9V5l-5 7 5 7v-4M13 9V5l-7 7 7 7v-4c4 0 7 1.5 9 5-1-6-3.5-10-9-11z"/>',
            'forward' => '<path d="M14 9V5l7 7-7 7v-4c-5 0-8 1.5-11 5 1-6 4-10 11-11z"/>',
            'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5L5 20"/>',
            'spark' => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>',
            'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
            'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        ];
        return '<svg viewBox="0 0 24 24" width="' . $s . '" height="' . $s . '" aria-hidden="true">' . ($p[$n] ?? $p['mail']) . '</svg>';
    }
}
