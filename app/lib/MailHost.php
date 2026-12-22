<?php
declare(strict_types=1);

/** Book-Keeping.tax adapter for MailKit: brand, listings/bookkeepers/leads as contacts, audiences, templates. */
final class MailHost extends MkHostBase
{
    public static function requireAdmin(): void { Auth::admin(); }
    public static function me(): array { $u = Auth::user() ?? []; return ['name' => (string)($u['name'] ?? 'Book-Keeping.tax'), 'email' => (string)($u['email'] ?? '')]; }
    public static function publicUrl(string $path): string { return canon($path); }

    public static function brand(): array
    {
        static $b = null;
        if ($b !== null) { return $b; }
        $c = p('colors');
        $logo = canon('/icon-192.png'); // directory's own icon (/apple-touch-icon.png is a shared static file on this host)
        $font = "'Helvetica Neue',Helvetica,Arial,sans-serif";
        $f = '/_bk/fonts/';
        $b = [
            'name' => (string)p('name'), 'short' => 'Book-Keeping.tax',
            'primary' => $c['blue'], 'primary2' => $c['blue_dk'], 'accent' => $c['green'], 'ink' => $c['navy'],
            'paper' => '#eef5fa', 'ui_paper' => $c['sky'], 'muted' => '#5b7184',
            'logo_url' => $logo, 'header_bg' => '#ffffff',
            'email_header' => '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td style="padding-right:10px"><img src="' . e($logo) . '" width="44" height="44" alt="" style="display:block;border:0"></td>'
                . '<td style="font:800 22px/1 ' . $font . ';color:' . e($c['blue']) . ';letter-spacing:-.3px">Book-Keeping<span style="color:' . e($c['green']) . '">.tax</span></td></tr></table>',
            'email_font' => $font,
            'ui_font' => 'Inter,system-ui,-apple-system,"Segoe UI",Arial,sans-serif', 'head_font' => 'Lexend,Inter,system-ui,sans-serif',
            'font_css' => '<style>@font-face{font-family:Lexend;font-weight:700;font-display:swap;src:url(' . $f . 'lexend-700.woff2) format("woff2")}@font-face{font-family:Inter;font-weight:400;font-display:swap;src:url(' . $f . 'inter-400.woff2) format("woff2")}@font-face{font-family:Inter;font-weight:600;font-display:swap;src:url(' . $f . 'inter-600.woff2) format("woff2")}@font-face{font-family:Inter;font-weight:700;font-display:swap;src:url(' . $f . 'inter-700.woff2) format("woff2")}</style>',
            'address' => '', 'phone' => '', 'email' => (string)p('email'), 'domain' => (string)p('domain'),
            'footer_links' => [['Find a bookkeeper', canon('/bookkeepers')], ['For bookkeepers', canon('/for-bookkeepers')], ['Log in', canon('/login')]],
            'powered' => 'Built by <a href="' . e((string)p('credit.url')) . '" style="color:#a2a6aa">' . e((string)p('credit.name')) . '</a>',
        ];
        return $b;
    }

    public static function contacts(string $q, int $limit): array
    {
        $like = '%' . $q . '%'; $out = [];
        foreach (DB::all("SELECT id, name, owner_name, email, plan, city, state FROM listings WHERE email LIKE '%@%' AND (email LIKE ? OR name LIKE ? OR owner_name LIKE ?) ORDER BY claimed DESC, name LIMIT $limit", [$like, $like, $like]) as $l) {
            $out[] = ['name' => $l['owner_name'] ?: $l['name'], 'email' => strtolower($l['email']), 'label' => 'Listing · ' . $l['name'] . ($l['plan'] !== 'free' ? ' · ' . plan($l['plan'])['name'] : '')];
        }
        foreach (DB::all("SELECT name, email FROM users WHERE email LIKE ? OR name LIKE ? LIMIT 5", [$like, $like]) as $u) {
            $out[] = ['name' => (string)$u['name'], 'email' => strtolower($u['email']), 'label' => 'Account'];
        }
        foreach (DB::all("SELECT name, email, business FROM leads WHERE email LIKE '%@%' AND (email LIKE ? OR name LIKE ? OR business LIKE ?) ORDER BY id DESC LIMIT $limit", [$like, $like, $like]) as $l) {
            $out[] = ['name' => (string)$l['name'], 'email' => strtolower($l['email']), 'label' => 'Quote request' . ($l['business'] ? ' · ' . $l['business'] : '')];
        }
        $seen = []; $res = [];
        foreach ($out as $o) { if (!isset($seen[$o['email']])) { $seen[$o['email']] = 1; $res[] = $o; } }
        return array_slice($res, 0, $limit);
    }

    public static function record(string $email): ?array
    {
        $email = strtolower(trim($email));
        if ($email === '') { return null; }
        $l = DB::one('SELECT id, name FROM listings WHERE lower(email) = ? ORDER BY claimed DESC LIMIT 1', [$email])
            ?: DB::one('SELECT l.id, l.name FROM users u JOIN listings l ON l.user_id = u.id WHERE lower(u.email) = ? LIMIT 1', [$email]);
        if ($l) { return ['type' => 'listing', 'id' => (int)$l['id'], 'label' => $l['name'], 'url' => '/admin/listings/' . (int)$l['id']]; }
        $q = DB::one('SELECT id, name, business FROM leads WHERE lower(email) = ? ORDER BY id DESC LIMIT 1', [$email]);
        if ($q) { return ['type' => 'quote request', 'id' => (int)$q['id'], 'label' => $q['business'] ?: $q['name'], 'url' => '/admin/leads']; }
        return null;
    }

    public static function vars(string $email, string $name = ''): array
    {
        $email = strtolower($email);
        $l = $email ? (DB::one('SELECT * FROM listings WHERE lower(email) = ? ORDER BY claimed DESC LIMIT 1', [$email]) ?: DB::one('SELECT l.* FROM users u JOIN listings l ON l.user_id = u.id WHERE lower(u.email) = ? LIMIT 1', [$email])) : null;
        if ($l) {
            return ['name' => $l['owner_name'] ?: $name, 'business' => $l['name'], 'listing_url' => canon(Listings::url($l)), 'claim_url' => canon('/claim/' . $l['slug']),
                'plan' => plan($l['plan'])['name'], 'city' => trim($l['city'] . ', ' . $l['state'], ', ')];
        }
        $q = $email ? DB::one('SELECT * FROM leads WHERE lower(email) = ? ORDER BY id DESC LIMIT 1', [$email]) : null;
        if ($q) { return ['name' => $q['name'] ?: $name, 'business' => (string)$q['business']]; }
        return ['name' => $name];
    }

    public static function globalVars(): array
    {
        $me = self::me();
        return ['my_name' => $me['name'], 'my_first_name' => explode(' ', $me['name'])[0], 'company' => (string)p('name'), 'website_url' => canon('/'),
            'signup_url' => canon('/list-your-practice'), 'pricing_url' => canon('/pricing'), 'dashboard_url' => canon('/account'), 'quotes_url' => canon('/get-quotes')];
    }

    public static function sampleVars(): array { return parent::sampleVars() + ['business' => 'Lowcountry Ledger Pros', 'listing_url' => canon('/bookkeepers'), 'plan' => 'Free', 'city' => 'Charleston, SC']; }

    public static function mergeFields(): array
    {
        return parent::mergeFields() + ['listing_url' => 'Their listing page', 'claim_url' => 'Claim-listing link', 'plan' => 'Their plan', 'city' => 'Their city', 'dashboard_url' => 'Bookkeeper dashboard link', 'pricing_url' => 'Pricing page'];
    }

    public static function quickLinks(): array
    {
        return [['List your practice free', canon('/list-your-practice')], ['See plans & pricing', canon('/pricing')], ['Log in to your dashboard', canon('/login')],
            ['Get free quotes', canon('/get-quotes')], ['Find a bookkeeper', canon('/bookkeepers')], ['Bookkeeper websites', canon('/for-bookkeepers#websites')]];
    }

    public static function audiences(): array
    {
        $n = fn(string $w) => (int)DB::val("SELECT COUNT(*) FROM listings WHERE email LIKE '%@%' AND $w");
        return [
            'listings_active' => ['All active listings', $n("status = 'active'")],
            'listings_free' => ['Free listings (upgrade prospects)', $n("status = 'active' AND plan = 'free'")],
            'listings_paid' => ['Paid listings (Featured, Premium, Website)', $n("plan <> 'free'")],
            'listings_premium' => ['Premium + Website', $n("plan IN ('premium','website')")],
            'listings_unclaimed' => ['Unclaimed listings (invite to claim)', $n("claimed = 0")],
            'listings_pending' => ['Pending review', $n("status = 'pending'")],
        ];
    }

    public static function audience(string $key): array
    {
        $w = match ($key) {
            'listings_active' => "status = 'active'", 'listings_free' => "status = 'active' AND plan = 'free'", 'listings_paid' => "plan <> 'free'",
            'listings_premium' => "plan IN ('premium','website')", 'listings_unclaimed' => 'claimed = 0', 'listings_pending' => "status = 'pending'", default => '0',
        };
        return array_map(fn($l) => ['email' => $l['email'], 'name' => (string)($l['owner_name'] ?: ''), 'vars' => ['business' => $l['name'], 'listing_url' => canon(Listings::url($l)), 'claim_url' => canon('/claim/' . $l['slug']),
            'plan' => plan($l['plan'])['name'], 'city' => trim($l['city'] . ', ' . $l['state'], ', ')]], DB::all("SELECT * FROM listings WHERE email LIKE '%@%' AND $w"));
    }

    public static function audienceWhy(string $key): string { return 'listed bookkeeper'; }

    public static function aiContext(string $email): array
    {
        $r = $email ? self::record($email) : null; $contact = '';
        if ($r && $r['type'] === 'listing') {
            $l = DB::one('SELECT * FROM listings WHERE id = ?', [$r['id']]);
            $contact = 'Bookkeeper with a listing: ' . $l['name'] . ' (' . trim($l['city'] . ', ' . $l['state'], ', ') . '), plan ' . plan($l['plan'])['name'] . ', ' . ($l['claimed'] ? 'claimed' : 'not yet claimed') . ', status ' . $l['status'] . '. Listing URL ' . canon(Listings::url($l)) . '.';
        } elseif ($r) { $contact = 'A business owner who requested bookkeeper quotes (' . $r['label'] . ').'; }
        $plans = [];
        foreach ((array)p('plans') as $k => $pl) { $plans[] = $pl['name'] . ($pl['price'] ? ' $' . $pl['price'] . '/mo' : ' (free)'); }
        return ['business' => 'Book-Keeping.tax, a nationwide directory of bookkeepers', 'about' => (string)p('description') . ' Plans for bookkeepers: ' . implode(', ', $plans) . '. Premium + Website includes a branded website with client portal at name.book-keeping.tax.',
            'sender' => self::me()['name'] . ' from the Book-Keeping.tax team', 'contact' => $contact];
    }

    public static function suggestedAddress(): string
    {
        $a = 'info@' . (string)p('domain');
        return in_array($a, array_column(MkCore::accounts(), 'address'), true) ? '' : $a;
    }

    public static function defaultSignature(): string { return '<p><strong>The Book-Keeping.tax team</strong><br><a href="' . e(canon('/')) . '">book-keeping.tax</a> · Find your bookkeeper.</p>'; }

    public static function templatesSeed(): array
    {
        return [
            ['name' => 'Welcome to Book-Keeping.tax', 'category' => 'Bookkeepers', 'keywords' => 'signed up, new listing, welcome, account, registered', 'subject' => 'Welcome to Book-Keeping.tax, {{first_name}}',
                'body' => '<p>Hi {{first_name|there}},</p><p>Welcome to Book-Keeping.tax! Your listing for <strong>{{business}}</strong> is live, so businesses searching for a bookkeeper can find you.</p><p>A few quick wins: add your services, software and certifications, and upload your logo so your profile stands out.</p><p><a class="mk-btn" href="{{dashboard_url}}">Finish your profile</a></p><p>Thanks,</p>'],
            ['name' => 'Claim your free listing', 'category' => 'Outreach', 'keywords' => 'claim, is this my business, my listing, found my business', 'subject' => '{{business}} is listed on Book-Keeping.tax',
                'body' => '<p>Hi {{first_name|there}},</p><p><strong>{{business}}</strong> already has a free listing on Book-Keeping.tax, the directory businesses use to find bookkeepers in {{city|their area}}.</p><p>Claim it to update your details, add your services and receive messages from businesses looking for help.</p><p><a class="mk-btn" href="{{claim_url}}">Claim your listing</a></p><p>Thanks,</p>'],
            ['name' => 'Upgrade for more clients', 'category' => 'Sales', 'keywords' => 'upgrade, featured, premium, more clients, visibility, leads, top of', 'subject' => 'Get more clients from Book-Keeping.tax',
                'body' => '<p>Hi {{first_name|there}},</p><p>Thanks for listing {{business}} on Book-Keeping.tax. If you want more of the businesses searching in {{city|your area}}, here is what the paid plans add:</p><ul><li><strong>Featured</strong> places you above free listings, with your logo and website link.</li><li><strong>Premium</strong> adds top placement and quote requests from businesses near you.</li><li><strong>Premium + Website</strong> adds your own branded website with a client portal.</li></ul><p><a class="mk-btn" href="{{pricing_url}}">Compare plans</a></p><p>Thanks,</p>'],
            ['name' => 'Payment received', 'category' => 'Billing', 'keywords' => 'paid, payment, sent payment, receipt, invoice', 'subject' => 'Payment received, your plan is active',
                'body' => '<p>Hi {{first_name|there}},</p><p>Thanks, we received your payment. Your <strong>{{plan}}</strong> plan for {{business}} is now active.</p><p><a class="mk-btn" href="{{listing_url}}">See your listing</a></p><p>Thanks,</p>'],
            ['name' => 'Your website is ready', 'category' => 'Websites', 'keywords' => 'website, site, domain, subdomain, portal', 'subject' => 'Your bookkeeping website is ready',
                'body' => '<p>Hi {{first_name|there}},</p><p>Your new website for <strong>{{business}}</strong> is live. To finish setup, open your site\'s setup page and create your owner login with the setup code shown in your dashboard.</p><p><a class="mk-btn" href="{{dashboard_url}}">Open your dashboard</a></p><p>Thanks,</p>'],
            ['name' => 'Listing updated', 'category' => 'Support', 'keywords' => 'update, change, edit, hours, phone, address, wrong, incorrect', 'subject' => 'Your listing has been updated',
                'body' => '<p>Hi {{first_name|there}},</p><p>Thanks for letting us know. We\'ve updated the listing for {{business}}. You can review it here:</p><p><a class="mk-btn" href="{{listing_url}}">View your listing</a></p><p>You can also make changes yourself any time from your dashboard.</p><p>Thanks,</p>'],
            ['name' => 'Help finding a bookkeeper', 'category' => 'Businesses', 'keywords' => 'need a bookkeeper, looking for, recommend, find, quote, quotes', 'subject' => 'Finding the right bookkeeper',
                'body' => '<p>Hi {{first_name|there}},</p><p>Thanks for reaching out. The quickest way to hear from bookkeepers near you is a free quote request: describe what you need once and up to three bookkeepers reply.</p><p><a class="mk-btn" href="{{quotes_url}}">Get free quotes</a></p><p>Thanks,</p>'],
            ['name' => 'Remove my listing', 'category' => 'Support', 'keywords' => 'remove, delete, take down, unsubscribe, opt out, closed', 'subject' => 'Your listing removal request',
                'body' => '<p>Hi {{first_name|there}},</p><p>We\'ve received your request about the listing for {{business}}. It has been hidden from the directory and will no longer appear in search results.</p><p>If this was a mistake, just reply and we\'ll restore it.</p><p>Thanks,</p>'],
        ];
    }
}
