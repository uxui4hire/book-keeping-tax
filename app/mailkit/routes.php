<?php
declare(strict_types=1);
/** MailKit routes. Included by the host app's router file with $router in scope. */

/** @var Router $router */
$mk = MailHost::base(); // e.g. /admin/mail
$mkView = function (string $__view, array $data = []) use ($mk) {
    MailHost::requireAdmin();
    MkCore::boot();
    $data += ['mk' => $mk, 'accounts' => MkCore::accounts(), 'brand' => MailHost::brand()];
    $data['acct'] = $data['acct'] ?? (isset($_GET['a']) ? (int)$_GET['a'] : null);
    $data['counts'] = MkCore::counts($data['acct'] ?: null);
    extract($data, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/views/' . $__view . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/views/layout.php';
    exit;
};
$mkJson = function ($d, int $code = 200) { header('Content-Type: application/json'); header('Cache-Control: no-store'); http_response_code($code); echo json_encode($d); exit; };
$mkTry = function (callable $fn) use ($mkJson) {
    try { $fn(); } catch (InvalidArgumentException | RuntimeException $e) { $mkJson(['ok' => false, 'error' => $e->getMessage()], 422); }
    catch (Throwable $e) { if (function_exists('storage_log')) { storage_log('mail.log', 'ERR ' . $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine()); } $mkJson(['ok' => false, 'error' => 'Something went wrong. Please try again.'], 500); }
};

// static assets (css/js) bundled with the module
$router->get($mk . '/_/{file}', function (string $file) {
    $f = __DIR__ . '/assets/' . basename($file);
    if (!is_file($f)) { http_response_code(404); exit; }
    header('Content-Type: ' . (str_ends_with($f, '.css') ? 'text/css' : 'application/javascript') . '; charset=utf-8');
    header('Cache-Control: public, max-age=31536000, immutable');
    readfile($f); exit;
});

// ------------------------------------------------------------------ mailbox
$router->get($mk, function () use ($mkView) {
    MailHost::requireAdmin();
    MkCore::boot();
    if (!MkCore::accounts()) { redirect(MailHost::base() . '/settings?first=1'); }
    $box = (string)($_GET['f'] ?? 'inbox'); if (!isset(MkCore::ROLES[$box]) && $box !== 'unread') { $box = 'inbox'; }
    $acct = isset($_GET['a']) ? (int)$_GET['a'] : null;
    $q = trim((string)($_GET['q'] ?? '')); $page = max(1, (int)($_GET['p'] ?? 1));
    if ($box === 'drafts') {
        $rows = DB::all('SELECT * FROM mail_drafts' . ($acct ? ' WHERE account_id = ' . (int)$acct : '') . ' ORDER BY updated_at DESC LIMIT 200');
        $mkView('drafts', ['box' => $box, 'drafts' => $rows, 'q' => $q, 'acct' => $acct, 'title' => 'Drafts']);
    }
    $list = MkCore::list($acct, $box, $q, $page);
    $m = isset($_GET['m']) ? MkCore::message((int)$_GET['m']) : null;
    $mkView('inbox', ['box' => $box, 'list' => $list, 'q' => $q, 'page' => $page, 'acct' => $acct, 'm' => $m, 'title' => $q !== '' ? 'Search' : (MkCore::ROLES[$box] ?? 'Unread')]);
});

$router->get($mk . '/m/{id}', function (string $id) use ($mk) {
    MailHost::requireAdmin();
    $m = MkCore::message((int)$id);
    if (!$m) { http_response_code(404); echo '<div class="mk-empty">That message is no longer here.</div>'; exit; }
    if (!(int)$m['seen']) { try { MkCore::act([(int)$m['id']], 'read'); } catch (Throwable) {} $m['seen'] = 1; }
    $thread = MkCore::thread($m);
    $suggest = MkCore::suggestTemplates($m);
    $accounts = MkCore::accounts();
    $ai = MkCore::aiEnabled();
    require __DIR__ . '/views/reader.php';
    exit;
});

$router->get($mk . '/frame/{id}', function (string $id) use ($mk) {
    MailHost::requireAdmin();
    $m = MkCore::message((int)$id);
    if (!$m) { http_response_code(404); exit; }
    $img = !empty($_GET['img']);
    $r = MkCore::displayHtml($m, $img, $mk . '/att/' . (int)$m['id']);
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data: 'self'" . ($img ? ' https: http:' : '') . "; font-src data:" . ($img ? ' https:' : '') . "; base-uri 'none'; form-action 'none'");
    header('X-Frame-Options: SAMEORIGIN'); header('Cache-Control: private, max-age=300');
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><base target="_blank"><style>html,body{margin:0;padding:0}body{font:15px/1.55 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;color:#1f2326;word-wrap:break-word;overflow-wrap:anywhere}img{max-width:100%;height:auto}table{max-width:100%}blockquote{margin:0 0 0 .5em;padding-left:.9em;border-left:3px solid #e2e2e2;color:#555}pre{white-space:pre-wrap}a{color:#0b62a8}</style></head><body data-blocked="' . (int)$r['blocked'] . '">' . $r['html'] . '</body></html>';
    exit;
});

$router->get($mk . '/att/{id}/{idx}', function (string $id, string $idx) {
    MailHost::requireAdmin();
    $m = MkCore::message((int)$id);
    $raw = $m ? MkCore::raw($m) : null;
    $x = $raw ? MkMime::attachment($raw, (int)$idx) : null;
    if (!$x) { http_response_code(404); echo 'Attachment not found'; exit; }
    $inline = !empty($_GET['inline']) && str_starts_with($x['mime'], 'image/') && !str_contains($x['mime'], 'svg');
    $view = !empty($_GET['view']) && in_array($x['mime'], ['application/pdf', 'image/png', 'image/jpeg', 'image/gif', 'image/webp', 'text/plain'], true);
    header('Content-Type: ' . ($inline || $view ? $x['mime'] : 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; plugin-types application/pdf");
    header('Content-Disposition: ' . ($inline || $view ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($x['name']));
    header('Content-Length: ' . strlen($x['data']));
    echo $x['data']; exit;
});

$router->post($mk . '/action', function () use ($mkJson, $mkTry) {
    MailHost::requireAdmin();
    $mkTry(function () use ($mkJson) {
        $ids = array_map('intval', (array)($_POST['ids'] ?? []));
        $op = (string)($_POST['op'] ?? '');
        if (!in_array($op, ['read', 'unread', 'star', 'unstar', 'archive', 'trash', 'junk', 'inbox', 'delete'], true)) { throw new InvalidArgumentException('Unknown action'); }
        $n = MkCore::act($ids, $op);
        $mkJson(['ok' => true, 'n' => $n, 'counts' => MkCore::counts()]);
    });
});

$router->post($mk . '/sync', function () use ($mkJson, $mkTry) {
    MailHost::requireAdmin();
    $mkTry(function () use ($mkJson) {
        $acct = (int)($_POST['a'] ?? 0);
        $n = 0; $errors = [];
        foreach (MkCore::accounts() as $a) {
            if ($acct && (int)$a['id'] !== $acct) { continue; }
            $n += MkCore::sync($a, 18);
            $fresh = MkCore::account((int)$a['id']);
            if (!empty($fresh['last_error'])) { $errors[] = $a['address'] . ': ' . $fresh['last_error']; }
        }
        MkCore::bulkRun(null, 6, 8);
        $mkJson(['ok' => !$errors, 'new' => $n, 'errors' => $errors, 'counts' => MkCore::counts($acct ?: null)]);
    });
});

// ------------------------------------------------------------------ compose
$router->get($mk . '/compose', function () use ($mkView) {
    MailHost::requireAdmin();
    MkCore::boot();
    $accounts = MkCore::accounts();
    if (!$accounts) { redirect(MailHost::base() . '/settings?first=1'); }
    $d = ['account_id' => (int)(MkCore::defaultAccount()['id'] ?? 0), 'to' => '', 'cc' => '', 'bcc' => '', 'subject' => '', 'html' => '', 'reply_id' => 0, 'mode' => 'new', 'draft_id' => 0, 'branded' => 1, 'template_id' => 0];
    $orig = null;
    if (!empty($_GET['draft']) && ($dr = DB::one('SELECT * FROM mail_drafts WHERE id = ?', [(int)$_GET['draft']]))) {
        $d = ['account_id' => (int)$dr['account_id'], 'to' => $dr['to_s'], 'cc' => $dr['cc_s'], 'bcc' => $dr['bcc_s'], 'subject' => $dr['subject'], 'html' => $dr['body_html'], 'reply_id' => (int)$dr['reply_id'], 'mode' => $dr['mode'], 'draft_id' => (int)$dr['id'], 'branded' => (int)$dr['branded'], 'template_id' => 0];
        $orig = $d['reply_id'] ? MkCore::message($d['reply_id']) : null;
    } elseif (!empty($_GET['reply']) || !empty($_GET['fwd'])) {
        $orig = MkCore::message((int)($_GET['reply'] ?? $_GET['fwd']));
        if ($orig) {
            $d['account_id'] = (int)$orig['account_id']; $d['reply_id'] = (int)$orig['id'];
            $acc = MkCore::account((int)$orig['account_id']);
            $mine = strtolower((string)($acc['address'] ?? ''));
            $subj = (string)$orig['subject'];
            if (!empty($_GET['fwd'])) { $d['mode'] = 'forward'; $d['subject'] = preg_match('/^fwd?:/i', $subj) ? $subj : 'Fwd: ' . $subj; }
            else {
                $d['mode'] = !empty($_GET['all']) ? 'replyall' : 'reply';
                $d['subject'] = preg_match('/^re:/i', $subj) ? $subj : 'Re: ' . $subj;
                if ($orig['role'] === 'sent') { $to = json_decode((string)$orig['to_json'], true) ?: []; $d['to'] = implode(', ', array_map(fn($x) => MkMime::addr($x['name'], $x['email']), $to)); }
                else { $d['to'] = MkMime::addr((string)$orig['from_name'], (string)($orig['reply_to'] ?: $orig['from_email'])); }
                if ($d['mode'] === 'replyall') {
                    $all = array_merge(json_decode((string)$orig['to_json'], true) ?: [], json_decode((string)$orig['cc_json'], true) ?: []);
                    $cc = array_filter($all, fn($x) => strtolower($x['email']) !== $mine && !str_contains(strtolower($d['to']), strtolower($x['email'])));
                    $d['cc'] = implode(', ', array_map(fn($x) => MkMime::addr($x['name'], $x['email']), $cc));
                }
            }
        }
    }
    if (!empty($_GET['to'])) { $d['to'] = (string)$_GET['to']; }
    if (!empty($_GET['subject'])) { $d['subject'] = (string)$_GET['subject']; }
    if (!empty($_GET['tpl']) && ($t = DB::one('SELECT * FROM mail_templates WHERE id = ?', [(int)$_GET['tpl']]))) {
        $d['html'] = $t['body_html'] . $d['html']; $d['template_id'] = (int)$t['id'];
        if ($d['subject'] === '' && $t['subject']) { $d['subject'] = $t['subject']; }
    }
    if (isset($_GET['ai']) && $orig && !empty($_SESSION['mk_ai'][(int)$orig['id']][(int)$_GET['ai']])) { $d['html'] = $_SESSION['mk_ai'][(int)$orig['id']][(int)$_GET['ai']]['html']; }
    $mkView('compose', ['d' => $d, 'orig' => $orig, 'templates' => MkCore::templates(), 'title' => $d['mode'] === 'forward' ? 'Forward' : ($d['reply_id'] ? 'Reply' : 'New email')]);
});

$router->post($mk . '/send', function () use ($mkJson, $mkTry) {
    MailHost::requireAdmin();
    $mkTry(function () use ($mkJson) {
        if (!rate_limit('mk_send', 120, 3600)) { throw new RuntimeException('Sending limit reached for this hour.'); }
        $files = [];
        if (!empty($_FILES['files']['name']) && is_array($_FILES['files']['name'])) {
            foreach ($_FILES['files']['name'] as $i => $n) { $files[] = ['name' => $n, 'type' => $_FILES['files']['type'][$i], 'tmp_name' => $_FILES['files']['tmp_name'][$i], 'error' => $_FILES['files']['error'][$i]]; }
        }
        $in = $_POST; $in['files'] = $files; $in['branded'] = !empty($_POST['branded']); $in['fwd_atts'] = !empty($_POST['fwd_atts']);
        if (!empty($_POST['test'])) {
            $me = MailHost::me();
            $in['to'] = $me['email']; $in['cc'] = ''; $in['bcc'] = ''; $in['subject'] = '[Test] ' . ($in['subject'] ?? ''); $in['skip_sent_copy'] = 1; unset($in['draft_id']);
            MkCore::send($in);
            $mkJson(['ok' => true, 'message' => 'Test sent to ' . $me['email']]);
        }
        $id = MkCore::send($in);
        $mkJson(['ok' => true, 'id' => $id, 'message' => 'Sent', 'redirect' => MailHost::base() . '?f=sent&m=' . $id]);
    });
});

$router->post($mk . '/draft', function () use ($mkJson, $mkTry) {
    MailHost::requireAdmin();
    $mkTry(function () use ($mkJson) {
        if (!empty($_POST['discard'])) { DB::run('DELETE FROM mail_drafts WHERE id = ?', [(int)($_POST['draft_id'] ?? 0)]); $mkJson(['ok' => true]); }
        $mkJson(['ok' => true, 'draft_id' => MkCore::saveDraft($_POST), 'saved' => date('g:i A')]);
    });
});

$router->post($mk . '/preview', function () use ($mkJson) {
    MailHost::requireAdmin();
    MkCore::boot();
    $a = MkCore::account((int)($_POST['account_id'] ?? 0)) ?: MkCore::defaultAccount();
    $to = MkMime::addresses((string)($_POST['to'] ?? ''));
    $vars = MkCore::varsFor($to[0]['email'] ?? '', $to[0]['name'] ?? '');
    if (!empty($_POST['sample'])) { $vars = MailHost::sampleVars() + $vars; }
    $inner = MkCore::merge(MkHtml::composed((string)($_POST['html'] ?? '')), $vars);
    $subject = MkCore::merge((string)($_POST['subject'] ?? ''), $vars, false);
    $branded = !isset($_POST['branded']) || !empty($_POST['branded']);
    $sig = (string)($a['signature'] ?? '');
    $html = $branded ? MkCore::brandedHtml($subject, $inner, ['signature' => $sig, 'account' => $a, 'unsub_url' => !empty($_POST['bulk']) ? '#unsubscribe' : null, 'why' => 'contact']) : '<div style="font:15px/1.55 Arial,sans-serif;padding:16px">' . $inner . ($sig ? '<br>' . $sig : '') . '</div>';
    $mkJson(['ok' => true, 'html' => $html, 'subject' => $subject, 'snippet' => MkHtml::snippet(MkHtml::toText($inner), 120), 'from' => $a ? MkMime::addr((string)$a['name'], (string)$a['address']) : '']);
});

$router->get($mk . '/contacts', function () use ($mkJson) {
    MailHost::requireAdmin();
    MkCore::boot();
    $q = trim((string)($_GET['q'] ?? ''));
    if (mb_strlen($q) < 1) { $mkJson([]); }
    $out = MailHost::contacts($q, 8);
    $seen = array_column($out, 'email');
    foreach (DB::all("SELECT from_name name, from_email email, MAX(date) d FROM mail_messages WHERE (from_email LIKE ? OR from_name LIKE ?) AND role <> 'junk' GROUP BY from_email ORDER BY d DESC LIMIT 6", ["%$q%", "%$q%"]) as $r) {
        if (!in_array($r['email'], $seen, true)) { $out[] = ['name' => $r['name'], 'email' => $r['email'], 'label' => 'Recent']; $seen[] = $r['email']; }
    }
    $mkJson(array_slice($out, 0, 10));
});

$router->post($mk . '/suggest', function () use ($mkJson, $mkTry) {
    MailHost::requireAdmin();
    $mkTry(function () use ($mkJson) {
        $m = MkCore::message((int)($_POST['id'] ?? 0));
        if (!$m) { throw new InvalidArgumentException('Message not found'); }
        $r = MkCore::aiReplies($m, trim((string)($_POST['hint'] ?? '')));
        $_SESSION['mk_ai'][(int)$m['id']] = $r;
        $mkJson(['ok' => true, 'replies' => array_map(fn($x, $i) => ['label' => $x['label'], 'preview' => mb_substr(MkHtml::toText($x['html']), 0, 220), 'url' => MailHost::base() . '/compose?reply=' . (int)$m['id'] . '&ai=' . $i], $r, array_keys($r))]);
    });
});

$router->post($mk . '/ai', function () use ($mkJson, $mkTry) {
    MailHost::requireAdmin();
    $mkTry(function () use ($mkJson) {
        if (!rate_limit('mk_ai', 60, 3600)) { throw new RuntimeException('AI limit reached for this hour.'); }
        $op = (string)($_POST['op'] ?? 'polish');
        if ($op === 'write') { $mkJson(['ok' => true] + MkCore::aiWrite(trim((string)($_POST['instruction'] ?? '')), (string)($_POST['to'] ?? ''))); }
        $mkJson(['ok' => true, 'html' => MkCore::aiRewrite((string)($_POST['html'] ?? ''), $op)]);
    });
});

// ------------------------------------------------------------------ templates
$router->get($mk . '/templates', function () use ($mkView) {
    $edit = isset($_GET['id']) ? DB::one('SELECT * FROM mail_templates WHERE id = ?', [(int)$_GET['id']]) : null;
    $mkView('templates', ['templates' => MkCore::templates(), 'edit' => $edit, 'new' => isset($_GET['new']), 'title' => 'Templates']);
});
$router->post($mk . '/templates', function () {
    MailHost::requireAdmin();
    MkCore::boot();
    $id = (int)($_POST['id'] ?? 0);
    if (!empty($_POST['delete'])) { DB::run('DELETE FROM mail_templates WHERE id = ?', [$id]); flash('Template deleted.'); redirect(MailHost::base() . '/templates'); }
    $row = ['name' => trim((string)($_POST['name'] ?? '')) ?: 'Untitled', 'category' => trim((string)($_POST['category'] ?? '')) ?: 'General', 'keywords' => trim((string)($_POST['keywords'] ?? '')),
        'subject' => trim((string)($_POST['subject'] ?? '')), 'body_html' => MkHtml::composed((string)($_POST['html'] ?? ''))];
    if ($id) { DB::update('mail_templates', $id, $row); } else { $row['created_at'] = now(); $row['sort'] = 99; $id = DB::insert('mail_templates', $row); }
    flash('Template saved.');
    redirect(MailHost::base() . '/templates?id=' . $id);
});

// ------------------------------------------------------------------ bulk
$router->get($mk . '/bulk', function () use ($mkView) {
    $view = isset($_GET['id']) ? DB::one('SELECT * FROM mail_bulk WHERE id = ?', [(int)$_GET['id']]) : null;
    $mkView('bulk', ['sends' => DB::all('SELECT * FROM mail_bulk ORDER BY id DESC LIMIT 50'), 'view' => $view, 'audiences' => MailHost::audiences(), 'templates' => MkCore::templates(),
        'failures' => $view ? DB::all("SELECT email, error FROM mail_queue WHERE bulk_id = ? AND status = 'failed' LIMIT 50", [$view['id']]) : [], 'new' => isset($_GET['new']) || !$view, 'title' => 'Bulk email']);
});
$router->post($mk . '/bulk', function () use ($mkJson, $mkTry) {
    MailHost::requireAdmin();
    $mkTry(function () use ($mkJson) {
        if (!empty($_POST['count'])) { $mkJson(['ok' => true, 'n' => count(MailHost::audience((string)$_POST['audience']))]); }
        $id = MkCore::bulkCreate($_POST);
        $mkJson(['ok' => true, 'id' => $id, 'redirect' => MailHost::base() . '/bulk?id=' . $id]);
    });
});
$router->post($mk . '/bulk/{id}/run', function (string $id) use ($mkJson, $mkTry) {
    MailHost::requireAdmin();
    $mkTry(function () use ($mkJson, $id) {
        $act = (string)($_POST['do'] ?? 'run');
        if ($act === 'pause') { DB::run("UPDATE mail_bulk SET status = 'paused' WHERE id = ?", [(int)$id]); }
        elseif ($act === 'resume') { DB::run("UPDATE mail_bulk SET status = 'queued' WHERE id = ? AND status = 'paused'", [(int)$id]); }
        else { MkCore::bulkRun((int)$id, 8, 20); }
        $b = DB::one('SELECT * FROM mail_bulk WHERE id = ?', [(int)$id]);
        $mkJson(['ok' => true, 'status' => $b['status'], 'sent' => (int)$b['sent'], 'failed' => (int)$b['failed'], 'total' => (int)$b['total']]);
    });
});

// ------------------------------------------------------------------ settings
$router->get($mk . '/settings', function () use ($mkView) {
    $edit = isset($_GET['id']) ? MkCore::account((int)$_GET['id']) : null;
    if (!MailHost::canManage()) { $mkView('settings_limited', ['edit' => $edit ?: (MkCore::defaultAccount() ?: null), 'title' => 'Email settings']); }
    $mkView('settings', ['edit' => $edit, 'adding' => isset($_GET['add']) || isset($_GET['first']) || !MkCore::accounts(), 'test' => $_SESSION['mk_test'] ?? null, 'title' => 'Email settings']);
});
$router->post($mk . '/settings', function () {
    MailHost::requireAdmin();
    MkCore::boot();
    unset($_SESSION['mk_test']);
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['section'] ?? '') === 'signature') {
        if (!MkCore::account($id)) { abort(404); }
        DB::update('mail_accounts', $id, ['name' => mb_substr(trim((string)($_POST['name'] ?? '')), 0, 80) ?: MailHost::brand()['name'], 'signature' => MkHtml::composed((string)($_POST['signature'] ?? ''))]);
        flash('Signature saved.');
        redirect(MailHost::base() . '/settings?id=' . $id);
    }
    MailHost::requireManage();
    try {
        if (!empty($_POST['delete'])) { MkCore::deleteAccount($id); flash('Mailbox removed from this site (the mailbox itself is untouched).'); redirect(MailHost::base() . '/settings'); }
        if (($_POST['section'] ?? '') === 'ai') {
            if (!empty($_POST['clear_key'])) { set_setting('mk_ai_key', null); flash('Claude API key removed.'); }
            elseif (trim((string)($_POST['ai_key'] ?? '')) !== '') { set_setting('mk_ai_key', Crypto::encrypt(trim((string)$_POST['ai_key']))); flash('Claude API key saved.'); }
            if (!empty($_POST['ai_model'])) { set_setting('mk_ai_model', (string)$_POST['ai_model']); }
            redirect(MailHost::base() . '/settings#ai');
        }
        $id = MkCore::saveAccount($_POST, $id ?: null);
        $a = MkCore::account($id);
        if ($a && MkCore::ready($a)) {
            $t = MkCore::test($a);
            $_SESSION['mk_test'] = ['id' => $id] + $t;
            if ($t['ok']) { MkCore::sync($a, 15, 60); flash('Mailbox connected and synced.'); } else { flash('Saved, but the connection test failed. See details below.', 'bad'); }
        } else { flash('Saved. Add the mailbox password to connect it.'); }
        redirect(MailHost::base() . '/settings?id=' . $id);
    } catch (InvalidArgumentException $e) { flash($e->getMessage(), 'bad'); redirect(MailHost::base() . '/settings' . ($id ? '?id=' . $id : '?add=1')); }
});

// ------------------------------------------------------------------ public unsubscribe
$router->get('/email/unsubscribe', function () {
    $em = strtolower(trim((string)($_GET['e'] ?? ''))); $ok = $em !== '' && hash_equals(MkCore::unsubToken($em), (string)($_GET['t'] ?? ''));
    MailHost::publicPage('Unsubscribe', $ok
        ? '<h1>Unsubscribe</h1><p>Stop receiving group emails from ' . e(MailHost::brand()['name']) . ' at <strong>' . e($em) . '</strong>? You will still get replies to messages you send us.</p><form method="post">' . csrf_field() . '<input type="hidden" name="e" value="' . e($em) . '"><input type="hidden" name="t" value="' . e((string)$_GET['t']) . '"><button class="mk-pub-btn" type="submit">Unsubscribe</button></form>'
        : '<h1>Link expired</h1><p>This unsubscribe link is not valid. Reply to any of our emails and we will remove you.</p>');
});
$router->postToken('/email/unsubscribe', function () {
    $em = strtolower(trim((string)($_POST['e'] ?? ($_GET['e'] ?? '')))); $t = (string)($_POST['t'] ?? ($_GET['t'] ?? ''));
    if ($em !== '' && hash_equals(MkCore::unsubToken($em), $t)) { MkCore::unsubscribe($em); }
    MailHost::publicPage('Unsubscribed', '<h1>You are unsubscribed</h1><p>' . e($em) . ' will no longer receive group emails from ' . e(MailHost::brand()['name']) . '.</p>');
});
