<?php
declare(strict_types=1);

/** @var Router $router */

$acctSeo = fn($t) => ['title' => $t, 'robots' => 'noindex, nofollow'];

$router->get('/account', function () use ($acctSeo) {
    $me = Auth::require();
    if ($me['role'] === 'admin' && !Auth::listing()) { redirect('/admin'); }
    $l = Auth::listing();
    $l = $l ? Listings::hydrate($l) : null;
    $s = ['views' => 0, 'phone' => 0, 'web' => 0, 'leads' => 0];
    $missed = 0;
    if ($l) {
        $s = DB::one('SELECT COALESCE(SUM(views),0) views, COALESCE(SUM(phone),0) phone, COALESCE(SUM(web),0) web, COALESCE(SUM(leads),0) leads FROM stats WHERE listing_id = ? AND day >= ?', [$l['id'], date('Y-m-d', strtotime('-30 days'))]) ?: $s;
        if ($l['state']) { $missed = (int)DB::val("SELECT COUNT(*) FROM leads WHERE kind = 'quote' AND state = ? AND created_at >= ?", [$l['state'], date('Y-m-d', strtotime('-30 days'))]); }
    }
    $pendingPay = $l ? DB::one("SELECT * FROM payments WHERE listing_id = ? AND status = 'pending' ORDER BY id DESC", [$l['id']]) : null;
    render('account/home', ['me' => $me, 'l' => $l, 's' => array_map('intval', $s), 'missed' => $missed, 'pendingPay' => $pendingPay, 'seo' => $acctSeo('My account')]);
});

$router->post('/account/resend', function () {
    $me = Auth::require();
    if (!$me['verified_at'] && rate_limit('resend', 3, 3600)) {
        $t = Crypto::token(24);
        DB::update('users', (int)$me['id'], ['token' => hash('sha256', $t), 'token_expires' => date('Y-m-d H:i:s', time() + 7 * 86400)]);
        Mailer::send($me['email'], 'Confirm your email to publish your listing', '<p>Confirm your email to publish your listing.</p>' . Mailer::button(canon('/verify/' . $t), 'Confirm and publish'));
    }
    flash('We sent a new confirmation link.');
    redirect('/account');
});

$router->get('/account/listing', function () use ($acctSeo) {
    Auth::require();
    $l = Auth::listing();
    if (!$l) { redirect('/list-your-practice'); }
    render('account/listing', ['me' => Auth::user(), 'l' => Listings::hydrate($l), 'seo' => $acctSeo('My listing')]);
});

$router->post('/account/listing', function () use ($acctSeo) {
    Auth::require();
    $l = Listings::hydrate(Auth::listing());
    if (!$l) { redirect('/list-your-practice'); }
    [$d, $err] = Listings::fromForm($_POST, true);
    if ($err) { render('account/listing', ['me' => Auth::user(), 'l' => $l, 'err' => $err, 'seo' => $acctSeo('My listing')]); }
    $logoErr = false;
    if (!empty($_FILES['logo']['name'])) {
        $logo = Listings::logoUpload($_FILES['logo']);
        if ($logo) { $d['logo'] = $logo; } else { $logoErr = true; }
    }
    if ($d['name'] !== $l['name']) { $d['slug'] = Listings::uniqueSlug($d['name'], (string)($d['city'] ?? ''), (int)$l['id']); }
    DB::update('listings', (int)$l['id'], $d + ['updated_at' => now()]);
    Auth::log('listing.update', $d['name']);
    $fresh = Listings::get((int)$l['id']);
    if ($fresh['site_slug'] && !Sites::isManaged($fresh) && plan_rank($fresh['plan']) >= 3) { Sites::provision($fresh, $fresh['site_slug']); }
    if ($fresh['status'] === 'active') { Seo::indexNow([canon(Listings::url($fresh))]); }
    $logoErr ? flash('Listing saved, but that logo couldn\'t be used. Upload a PNG or JPG under 4 MB.', 'bad') : flash('Listing saved.');
    redirect('/account/listing');
});

$router->get('/account/leads', function () use ($acctSeo) {
    Auth::require();
    $l = Auth::listing();
    $rows = $l ? DB::all("SELECT * FROM leads WHERE listing_id = ? OR routed LIKE ? ORDER BY id DESC LIMIT 200", [$l['id'], '%' . (int)$l['id'] . '%']) : [];
    $rows = array_values(array_filter($rows, fn($r) => (int)$r['listing_id'] === (int)$l['id'] || in_array((int)$l['id'], json_decode((string)$r['routed'], true) ?: [], true)));
    render('account/leads', ['leads' => $rows, 'seo' => $acctSeo('Leads')]);
});

$router->get('/account/plan', function () use ($acctSeo) {
    Auth::require();
    $l = Auth::listing();
    if (!$l) { redirect('/list-your-practice'); }
    render('account/plan', ['l' => Listings::hydrate($l), 'payments' => DB::all('SELECT * FROM payments WHERE listing_id = ? ORDER BY id DESC', [$l['id']]), 'seo' => $acctSeo('Plan')]);
});

$router->get('/account/upgrade/{plan}', function (string $key) use ($acctSeo) {
    Auth::require();
    $l = Auth::listing();
    $pl = p('plans.' . $key);
    if (!$l) { redirect('/list-your-practice'); }
    if (!$pl || !$pl['price']) { redirect('/account/plan'); }
    render('account/upgrade', ['l' => $l, 'key' => $key, 'pl' => $pl, 'square' => setting('pay_square_' . $key), 'paypal' => setting('pay_paypal_' . $key), 'seo' => $acctSeo('Upgrade')]);
});

$router->post('/account/upgrade/{plan}', function (string $key) {
    $me = Auth::require();
    $l = Auth::listing();
    $pl = p('plans.' . $key);
    if (!$l || !$pl || !$pl['price']) { redirect('/account/plan'); }
    $months = in_array((int)($_POST['months'] ?? 1), [1, 3, 12], true) ? (int)$_POST['months'] : 1;
    $method = in_array($_POST['method'] ?? '', ['square', 'paypal', 'invoice'], true) ? $_POST['method'] : 'invoice';
    $id = DB::insert('payments', ['listing_id' => (int)$l['id'], 'plan' => $key, 'amount' => $pl['price'] * $months, 'months' => $months, 'method' => $method, 'reference' => mb_substr(trim((string)($_POST['reference'] ?? '')), 0, 120), 'created_at' => now()]);
    Auth::log('payment.submitted', $l['name'] . ' ' . $key);
    Mailer::notify(($method === 'invoice' ? 'Invoice requested' : 'Payment to confirm') . ': ' . $l['name'] . ' · ' . $pl['name'] . ' × ' . $months,
        '<p>' . e($l['name']) . ' (' . e($me['email']) . ') ' . ($method === 'invoice' ? 'asked for an invoice' : 'says they paid via ' . e($method)) . ' for <b>' . e($pl['name']) . '</b> × ' . $months . ' month(s) = $' . number_format($pl['price'] * $months, 2) . '.</p><p>Reference: ' . e($_POST['reference'] ?? '') . '</p>' . Mailer::button(canon('/admin/payments'), 'Confirm payment'));
    flash($method === 'invoice' ? 'Thanks! We\'ll email your invoice shortly and activate ' . $pl['name'] . ' as soon as it\'s paid.' : 'Thanks! We\'re confirming your payment and will activate ' . $pl['name'] . ' shortly.');
    redirect('/account');
});

$router->get('/account/website', function () use ($acctSeo) {
    Auth::require();
    $l = Auth::listing();
    if (!$l) { redirect('/list-your-practice'); }
    $l = Listings::hydrate($l);
    if (plan_rank($l['plan']) < 3) { redirect('/account/upgrade/website'); }
    render('account/website', ['l' => $l, 'code' => Sites::setupCode($l), 'seo' => $acctSeo('My website')]);
});

$router->post('/account/website', function () use ($acctSeo) {
    Auth::require();
    $l = Listings::hydrate(Auth::listing());
    if (!$l || plan_rank($l['plan']) < 3 || Sites::isManaged($l)) { redirect('/account'); }
    $c = Sites::config($l);
    foreach (['tagline' => 90, 'owner_title' => 60, 'owner_bio' => 800, 'years' => 10, 'hours' => 60, 'plan1_name' => 30, 'plan2_name' => 30, 'plan3_name' => 30] as $k => $max) { $c[$k] = mb_substr(trim((string)($_POST[$k] ?? $c[$k])), 0, $max); }
    foreach (['plan1_price', 'plan2_price', 'plan3_price'] as $k) { $c[$k] = max(0, min(99999, (int)($_POST[$k] ?? $c[$k]))); }
    foreach (['primary', 'accent'] as $k) { if (preg_match('/^#[0-9a-f]{6}$/i', (string)($_POST[$k] ?? ''))) { $c[$k] = strtolower($_POST[$k]); } }
    DB::update('listings', (int)$l['id'], ['site_config' => json_encode($c)]);
    $l = Listings::get((int)$l['id']);
    $slug = $l['site_slug'] ?: strtolower(trim((string)($_POST['slug'] ?? '')));
    $err = Sites::provision($l, $slug);
    if ($err) { render('account/website', ['l' => $l, 'code' => Sites::setupCode($l), 'error' => $err, 'seo' => $acctSeo('My website')]); }
    if (!$l['site_slug']) {
        Auth::log('website.created', $slug);
        Mailer::notify('New bookkeeper website: ' . Sites::host($slug), '<p>' . e($l['name']) . ' created <b>' . e(Sites::host($slug)) . '</b>. Add the subdomain in 20i (document root public_html), then mark it live.</p>' . Mailer::button(canon('/admin/sites'), 'Open websites'));
    }
    flash($l['site_slug'] ? 'Website updated.' : 'Your website is being set up. We\'ll email you when it\'s live.');
    redirect('/account/website');
});

$router->get('/account/password', function () use ($acctSeo) { Auth::require(); render('account/password', ['seo' => $acctSeo('Password')]); });
$router->post('/account/password', function () use ($acctSeo) {
    $me = Auth::require();
    if (!password_verify((string)($_POST['current'] ?? ''), (string)$me['password'])) { render('account/password', ['error' => 'Your current password is incorrect.', 'seo' => $acctSeo('Password')]); }
    if ($e = Auth::strong((string)($_POST['password'] ?? ''))) { render('account/password', ['error' => $e, 'seo' => $acctSeo('Password')]); }
    DB::update('users', (int)$me['id'], ['password' => password_hash((string)$_POST['password'], PASSWORD_DEFAULT)]);
    flash('Password changed.');
    redirect('/account');
});
