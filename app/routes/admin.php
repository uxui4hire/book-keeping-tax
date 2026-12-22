<?php
declare(strict_types=1);

/** @var Router $router */

$aSeo = fn($t) => ['title' => $t . ' · Admin', 'robots' => 'noindex, nofollow'];

$router->get('/admin', function () use ($aSeo) {
    Auth::admin();
    $mrr = 0;
    foreach (DB::all("SELECT plan, COUNT(*) n FROM listings WHERE plan <> 'free' AND (plan_expires IS NULL OR plan_expires > ?) GROUP BY plan", [now()]) as $r) { $mrr += plan($r['plan'])['price'] * (int)$r['n']; }
    $k = ['listings' => Listings::total(), 'paid' => (int)DB::val("SELECT COUNT(*) FROM listings WHERE plan <> 'free' AND (plan_expires IS NULL OR plan_expires > ?)", [now()]), 'mrr' => $mrr,
        'leads30' => (int)DB::val('SELECT COUNT(*) FROM leads WHERE created_at >= ?', [date('Y-m-d', strtotime('-30 days'))]), 'indexable' => (int)DB::val('SELECT COUNT(*) FROM geo.cities WHERE zips >= 3')];
    render('admin/home', ['k' => $k, 'activity' => DB::all('SELECT * FROM activity ORDER BY id DESC LIMIT 12'), 'seo' => $aSeo('Dashboard')]);
});

$router->get('/admin/listings', function () use ($aSeo) {
    Auth::admin();
    $q = trim((string)($_GET['q'] ?? '')); $status = (string)($_GET['status'] ?? ''); $plan = (string)($_GET['plan'] ?? '');
    $w = ['1=1']; $a = [];
    if ($q !== '') { $w[] = '(name LIKE ? OR email LIKE ? OR city LIKE ?)'; array_push($a, "%$q%", "%$q%", "%$q%"); }
    if (in_array($status, ['active', 'pending', 'hidden'], true)) { $w[] = 'status = ?'; $a[] = $status; }
    if (p('plans.' . $plan)) { $w[] = 'plan = ?'; $a[] = $plan; }
    $where = implode(' AND ', $w);
    render('admin/listings', ['rows' => DB::all("SELECT * FROM listings WHERE $where ORDER BY id DESC LIMIT 300", $a), 'total' => (int)DB::val("SELECT COUNT(*) FROM listings WHERE $where", $a), 'q' => $q, 'status' => $status, 'plan' => $plan, 'seo' => $aSeo('Listings')]);
});

$router->get('/admin/listings/{id}', function (string $id) use ($aSeo) {
    Auth::admin();
    $l = $id === 'new' ? null : Listings::get((int)$id);
    if ($id !== 'new' && !$l) { abort(404); }
    render('admin/edit', ['l' => $l, 'seo' => $aSeo($l['name'] ?? 'New listing')]);
});

$router->post('/admin/listings/{id}', function (string $id) use ($aSeo) {
    Auth::admin();
    $l = $id === 'new' ? null : Listings::get((int)$id);
    [$d, $err] = Listings::fromForm($_POST, true);
    if ($err) { render('admin/edit', ['l' => $l ?? $_POST, 'err' => $err, 'seo' => $aSeo('Edit')]); }
    $d['status'] = in_array($_POST['status'] ?? '', ['active', 'pending', 'hidden'], true) ? $_POST['status'] : 'active';
    $d['plan'] = p('plans.' . ($_POST['plan'] ?? '')) ? $_POST['plan'] : 'free';
    $d['plan_expires'] = $d['plan'] !== 'free' && !empty($_POST['plan_expires']) ? date('Y-m-d 23:59:59', strtotime((string)$_POST['plan_expires'])) : ($d['plan'] === 'free' ? null : date('Y-m-d H:i:s', strtotime('+1 month')));
    $d['verified'] = !empty($_POST['verified']) ? 1 : 0;
    $d['claimed'] = !empty($_POST['claimed']) ? 1 : 0;
    if (!empty($_FILES['logo']['name']) && ($logo = Listings::logoUpload($_FILES['logo']))) { $d['logo'] = $logo; }
    if ($l) {
        if ($d['name'] !== $l['name']) { $d['slug'] = Listings::uniqueSlug($d['name'], (string)($d['city'] ?? ''), (int)$l['id']); }
        DB::update('listings', (int)$l['id'], $d + ['updated_at' => now()]);
        $lid = (int)$l['id'];
    } else {
        $lid = DB::insert('listings', $d + ['slug' => Listings::uniqueSlug($d['name'], (string)($d['city'] ?? '')), 'source' => 'admin', 'created_at' => now(), 'updated_at' => now()]);
    }
    Auth::log('admin.listing.save', $d['name']);
    $fresh = Listings::get($lid);
    if ($fresh['status'] === 'active') { Seo::indexNow([canon(Listings::url($fresh))]); }
    if ($fresh['site_slug'] && !Sites::isManaged($fresh) && plan_rank($fresh['plan']) >= 3) { Sites::provision($fresh, $fresh['site_slug']); }
    flash('Saved.');
    redirect('/admin/listings/' . $lid);
});

$router->post('/admin/listings/{id}/delete', function (string $id) {
    Auth::admin();
    $l = Listings::get((int)$id);
    if ($l) { DB::run('DELETE FROM listings WHERE id = ?', [(int)$id]); Auth::log('admin.listing.delete', $l['name']); }
    flash('Listing deleted.');
    redirect('/admin/listings');
});

$router->get('/admin/claims', function () use ($aSeo) {
    Auth::admin();
    render('admin/claims', ['rows' => DB::all('SELECT c.*, l.name lname, l.email lemail, l.slug, u.name uname, u.email uemail FROM claims c JOIN listings l ON l.id = c.listing_id JOIN users u ON u.id = c.user_id ORDER BY c.id DESC LIMIT 200'), 'seo' => $aSeo('Claims')]);
});
$router->post('/admin/claims/{id}', function (string $id) {
    Auth::admin();
    $c = DB::one('SELECT * FROM claims WHERE id = ?', [(int)$id]);
    if (!$c || $c['status'] !== 'pending') { redirect('/admin/claims'); }
    $u = DB::one('SELECT * FROM users WHERE id = ?', [$c['user_id']]);
    $l = Listings::get((int)$c['listing_id']);
    if (($_POST['do'] ?? '') === 'approve') {
        DB::update('claims', (int)$id, ['status' => 'approved']);
        DB::update('listings', (int)$l['id'], ['user_id' => (int)$u['id'], 'claimed' => 1, 'updated_at' => now()]);
        DB::run("UPDATE claims SET status = 'rejected' WHERE listing_id = ? AND status = 'pending'", [$l['id']]);
        Mailer::send($u['email'], 'Your claim was approved', '<p>You now manage <b>' . e($l['name']) . '</b> on ' . e(p('name')) . '. Add your logo, services and description so businesses choose you.</p>' . Mailer::button(canon('/account/listing'), 'Edit my listing'));
        Auth::log('admin.claim.approve', $l['name']);
    } else {
        DB::update('claims', (int)$id, ['status' => 'rejected']);
        Mailer::send($u['email'], 'About your claim', '<p>We couldn\'t verify your claim for <b>' . e($l['name']) . '</b>. Reply to this email with a business email address, website or phone we can call, and we\'ll take another look.</p>');
    }
    redirect('/admin/claims');
});

$router->get('/admin/payments', function () use ($aSeo) {
    Auth::admin();
    render('admin/payments', ['rows' => DB::all('SELECT p.*, l.name lname FROM payments p JOIN listings l ON l.id = p.listing_id ORDER BY p.id DESC LIMIT 300'), 'seo' => $aSeo('Payments')]);
});
$router->post('/admin/payments/{id}', function (string $id) {
    Auth::admin();
    $pm = DB::one('SELECT * FROM payments WHERE id = ?', [(int)$id]);
    if (!$pm || $pm['status'] !== 'pending') { redirect('/admin/payments'); }
    $l = Listings::get((int)$pm['listing_id']);
    if (($_POST['do'] ?? '') === 'confirm') {
        DB::update('payments', (int)$id, ['status' => 'confirmed', 'confirmed_at' => now()]);
        Listings::setPlan((int)$l['id'], $pm['plan'], (int)$pm['months']);
        $fresh = Listings::get((int)$l['id']);
        $msg = '<p>Your <b>' . e(plan($pm['plan'])['name']) . '</b> plan for ' . e($l['name']) . ' is active through ' . e(date('F j, Y', strtotime($fresh['plan_expires']))) . '.</p>';
        if (plan_rank($pm['plan']) >= 3 && !$fresh['site_slug']) { $msg .= '<p>Next step: create your website.</p>' . Mailer::button(canon('/account/website'), 'Create my website'); }
        else { $msg .= Mailer::button(canon('/account/listing'), 'Polish my listing'); }
        if ($l['email']) { Mailer::send($l['email'], plan($pm['plan'])['name'] . ' is live', $msg); }
        Seo::indexNow([canon(Listings::url($fresh))]);
        Auth::log('admin.payment.confirm', $l['name'] . ' ' . $pm['plan']);
    } else {
        DB::update('payments', (int)$id, ['status' => 'rejected']);
    }
    redirect('/admin/payments');
});

$router->get('/admin/leads', function () use ($aSeo) {
    Auth::admin();
    render('admin/leads', ['rows' => DB::all('SELECT ld.*, c.name cname FROM leads ld LEFT JOIN geo.cities c ON c.id = ld.city_id ORDER BY ld.id DESC LIMIT 300'), 'seo' => $aSeo('Leads')]);
});

$router->get('/admin/import', function () use ($aSeo) { Auth::admin(); render('admin/import', ['seo' => $aSeo('Import')]); });
$router->get('/admin/import/template', function () {
    Auth::admin();
    header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="bookkeepers-template.csv"');
    echo "name,owner_name,email,phone,website,address,city,state,zip,services,short,description,service_area,founded\n";
    echo "Example Bookkeeping LLC,Jane Example,jane@example.com,(555) 555-0100,example.com,,Columbia,SC,29201,\"Monthly bookkeeping; Payroll\",Monthly bookkeeping and payroll for local businesses,,local,2015\n";
    exit;
});
$router->post('/admin/import', function () use ($aSeo) {
    Auth::admin();
    if (empty($_POST['permission']) || empty($_FILES['csv']['tmp_name'])) { redirect('/admin/import'); }
    $res = Importer::csv((string)$_FILES['csv']['tmp_name'], in_array($_POST['status'] ?? '', ['active', 'hidden'], true) ? $_POST['status'] : 'hidden', (string)($_POST['default_service'] ?? 'monthly-bookkeeping'));
    Auth::log('admin.import', $res['added'] . ' added');
    render('admin/import', ['result' => $res, 'seo' => $aSeo('Import')]);
});

$router->get('/admin/settings', function () use ($aSeo) {
    Auth::admin();
    if (!setting('indexnow_key')) { set_setting('indexnow_key', bin2hex(random_bytes(16))); }
    render('admin/settings', ['seo' => $aSeo('Settings')]);
});
$router->post('/admin/settings', function () {
    Auth::admin();
    foreach (p('plans') as $k => $pl) {
        foreach (['square', 'paypal'] as $m) {
            $v = trim((string)($_POST['pay_' . $m . '_' . $k] ?? ''));
            set_setting('pay_' . $m . '_' . $k, ($v === '' || filter_var($v, FILTER_VALIDATE_URL)) && (str_starts_with($v, 'https://') || $v === '') ? $v : setting('pay_' . $m . '_' . $k));
        }
    }
    $n = trim((string)($_POST['notify_email'] ?? ''));
    if ($n === '' || filter_var($n, FILTER_VALIDATE_EMAIL)) { set_setting('notify_email', $n); }
    set_setting('auto_approve', !empty($_POST['auto_approve']) ? '1' : '0');
    set_setting('gsc_verify', preg_replace('/[^A-Za-z0-9_\-]/', '', (string)($_POST['gsc_verify'] ?? '')));
    set_setting('bing_verify', preg_replace('/[^A-Za-z0-9_\-]/', '', (string)($_POST['bing_verify'] ?? '')));
    Auth::log('admin.settings', '');
    flash('Settings saved.');
    redirect('/admin/settings');
});

$router->get('/admin/sites', function () use ($aSeo) {
    Auth::admin();
    render('admin/sites', ['rows' => DB::all("SELECT * FROM listings WHERE plan = 'website' OR site_slug IS NOT NULL ORDER BY id DESC"), 'seo' => $aSeo('Websites')]);
});
$router->post('/admin/sites/{id}/live', function (string $id) {
    Auth::admin();
    $l = Listings::get((int)$id);
    if ($l && $l['site_host']) {
        DB::update('listings', (int)$id, ['site_status' => 'live', 'updated_at' => now()]);
        if ($l['email']) { Mailer::send($l['email'], 'Your website is live', '<p><b>' . e($l['site_host']) . '</b> is live.</p>' . (Sites::setupCode($l) ? '<p>Open <b>https://' . e($l['site_host']) . '/setup</b> and enter setup code <b>' . e(Sites::setupCode($l)) . '</b> to create your owner login.</p>' : '') . Mailer::button('https://' . $l['site_host'], 'Open my website')); }
        Auth::log('admin.site.live', $l['site_host']);
    }
    redirect('/admin/sites');
});
