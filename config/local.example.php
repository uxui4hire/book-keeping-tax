<?php
// Copy to config/local.php and fill in. local.php is git-ignored.
return [
    'app_key' => '',            // random 64 hex chars: php -r "echo bin2hex(random_bytes(32));"
    'setup_token' => '',        // one-time code to create the first admin at /setup
    'timezone' => 'America/New_York',
    'mail_from' => 'noreply@book-keeping.tax',
    'mail_from_name' => 'Book-Keeping.tax',
    'notify_email' => '',       // where new listings, claims, payments and quote requests are sent
    'smtp_host' => '', 'smtp_port' => 587, 'smtp_secure' => 'tls', 'smtp_user' => '', 'smtp_pass' => '',
    'cron_key' => '',
    // Ledgerline (bookkeeper websites) install that this platform provisions sites into.
    'ledgerline_root' => '',    // e.g. /home/sites/.../  (folder that holds app/, config/, tenants/)
    'platform_key' => '',       // shared secret with Ledgerline for the QuickBooks OAuth relay
    'staging' => false,
];
