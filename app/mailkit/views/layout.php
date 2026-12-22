<?php
/** @var string $content @var array $brand @var string $mk @var array $accounts @var array $counts */
$box = $box ?? '';
$acct = $acct ?? null;
$f = flash();
$qa = $acct ? '&a=' . (int)$acct : '';
$v = '?v=' . (int)@filemtime(__DIR__ . '/../assets/mail.js') . (int)@filemtime(__DIR__ . '/../assets/mail.css');
$page = basename(debug_backtrace()[0]['file'] ?? '');
?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e(($title ?? 'Email') . ' · ' . $brand['name']) ?></title>
<meta name="robots" content="noindex, nofollow"><meta name="theme-color" content="<?= e($brand['primary']) ?>">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<link rel="icon" href="/favicon.ico">
<?= $brand['font_css'] ?? '' ?>
<style>:root{--mk-p:<?= e($brand['primary']) ?>;--mk-p2:<?= e($brand['primary2'] ?? $brand['primary']) ?>;--mk-a:<?= e($brand['accent']) ?>;--mk-ink:<?= e($brand['ink'] ?? '#1d2327') ?>;--mk-paper:<?= e($brand['ui_paper'] ?? '#f6f7f9') ?>;--mk-font:<?= $brand['ui_font'] ?? 'system-ui,sans-serif' ?>;--mk-head:<?= $brand['head_font'] ?? 'inherit' ?>}</style>
<link rel="stylesheet" href="<?= $mk ?>/_/mail.css<?= $v ?>">
</head><body class="mk" data-base="<?= e($mk) ?>">
<header class="mk-top">
  <button class="mk-ib mk-menu" type="button" aria-label="Folders" data-toggle-side><svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
  <a class="mk-brand" href="<?= $mk ?>"><?php if (!empty($brand['logo_url'])): ?><img src="<?= e($brand['logo_url']) ?>" alt=""><?php endif; ?><span><?= e($brand['short'] ?? $brand['name']) ?> <b>Mail</b></span></a>
  <form class="mk-search" action="<?= $mk ?>" method="get" role="search">
    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    <input type="search" name="q" value="<?= e($q ?? '') ?>" placeholder="Search mail, people, clients…" aria-label="Search mail" autocomplete="off">
    <?php if ($acct): ?><input type="hidden" name="a" value="<?= (int)$acct ?>"><?php endif; ?>
  </form>
  <button class="mk-ib" type="button" data-sync title="Check for new mail" aria-label="Check for new mail"><svg viewBox="0 0 24 24"><path d="M20 11a8 8 0 0 0-14.3-4.9L4 8M4 4v4h4M4 13a8 8 0 0 0 14.3 4.9L20 16m0 4v-4h-4"/></svg></button>
  <a class="mk-back" href="<?= e(MailHost::adminUrl()) ?>"><svg viewBox="0 0 24 24"><path d="M15 6l-6 6 6 6"/></svg><span>Admin</span></a>
</header>
<div class="mk-shell">
  <aside class="mk-side" id="mkSide">
    <a class="mk-compose" href="<?= $mk ?>/compose<?= $acct ? '?a=' . (int)$acct : '' ?>"><svg viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16v4zM14 6l4 4"/></svg> Compose</a>
    <?php if (count($accounts) > 1): ?>
    <label class="mk-acct"><span class="sr">Mailbox</span><select onchange="location.href='<?= $mk ?>?f=<?= e($box ?: 'inbox') ?>'+(this.value?'&a='+this.value:'')">
      <option value="">All inboxes</option>
      <?php foreach ($accounts as $ac): ?><option value="<?= (int)$ac['id'] ?>"<?= (int)$acct === (int)$ac['id'] ? ' selected' : '' ?>><?= e($ac['address']) ?></option><?php endforeach; ?>
    </select></label>
    <?php endif; ?>
    <nav class="mk-folders" aria-label="Folders">
      <?php foreach (MkCore::ROLES as $role => $label):
        $n = $role === 'inbox' ? $counts['inbox'] : ($role === 'drafts' ? $counts['drafts'] : ($role === 'junk' ? $counts['junk'] : 0)); ?>
        <a href="<?= $mk ?>?f=<?= $role . $qa ?>" class="<?= $box === $role && empty($q) ? 'on' : '' ?>"><?= MailHost::icon($role) ?><span><?= e($label) ?></span><?php if ($n): ?><em><?= $n ?></em><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="mk-sep"></div>
    <nav class="mk-folders mk-tools" aria-label="Tools">
      <a href="<?= $mk ?>/bulk" class="<?= ($title ?? '') === 'Bulk email' ? 'on' : '' ?>"><?= MailHost::icon('bulk') ?><span>Bulk email</span></a>
      <a href="<?= $mk ?>/templates" class="<?= ($title ?? '') === 'Templates' ? 'on' : '' ?>"><?= MailHost::icon('templates') ?><span>Templates</span></a>
      <a href="<?= $mk ?>/settings" class="<?= ($title ?? '') === 'Email settings' ? 'on' : '' ?>"><?= MailHost::icon('settings') ?><span>Settings</span></a>
    </nav>
    <div class="mk-accts">
      <?php foreach ($accounts as $ac): $ok = MkCore::ready($ac) && empty($ac['last_error']); ?>
        <a href="<?= $mk ?>/settings?id=<?= (int)$ac['id'] ?>" title="<?= e($ac['last_error'] ?: ($ac['last_sync'] ? 'Synced ' . $ac['last_sync'] : 'Not synced yet')) ?>"><i class="<?= $ok ? 'ok' : (MkCore::ready($ac) ? 'bad' : 'wait') ?>"></i><?= e($ac['address']) ?></a>
      <?php endforeach; ?>
    </div>
  </aside>
  <div class="mk-scrim" data-toggle-side></div>
  <main class="mk-main" id="main">
    <?php if ($f): ?><div class="mk-flash <?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div><?php endif; ?>
    <?= $content ?>
  </main>
</div>
<div class="mk-toast" id="mkToast" role="status" aria-live="polite"></div>
<script src="<?= $mk ?>/_/mail.js<?= $v ?>" defer></script>
</body></html>
