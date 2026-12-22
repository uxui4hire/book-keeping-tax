<?php $atab = $atab ?? 'home'; $cnt = ['claims' => (int)DB::val("SELECT COUNT(*) FROM claims WHERE status='pending'"), 'payments' => (int)DB::val("SELECT COUNT(*) FROM payments WHERE status='pending'"), 'pending' => (int)DB::val("SELECT COUNT(*) FROM listings WHERE status='pending'"), 'sites' => (int)DB::val("SELECT COUNT(*) FROM listings WHERE site_status='pending_dns'")]; ?>
<nav class="dnav" aria-label="Admin">
  <?php foreach ([['home', '/admin', 'chart', 'Dashboard', 0], ['listings', '/admin/listings', 'book', 'Listings', $cnt['pending']], ['claims', '/admin/claims', 'shield', 'Claims', $cnt['claims']], ['payments', '/admin/payments', 'dollar', 'Payments', $cnt['payments']], ['sites', '/admin/sites', 'globe', 'Websites', $cnt['sites']], ['mail', '/admin/mail', 'mail', 'Email', MkCore::unread()], ['leads', '/admin/leads', 'quote', 'Leads', 0], ['import', '/admin/import', 'upload', 'CSV import', 0], ['settings', '/admin/settings', 'lock', 'Settings', 0]] as [$nk, $nh, $nic, $nlab, $nn]): ?>
    <a href="<?= e($nh) ?>" class="<?= $atab === $nk ? 'on' : '' ?>"><?= icon($nic, 18) ?> <?= e($nlab) ?><?php if ($nn): ?> <span>(<?= (int)$nn ?>)</span><?php endif; ?></a>
  <?php endforeach; ?>
  <a href="/1door/index.php"><?= icon('chart', 18) ?> 1door studio</a>
  <form method="post" action="/logout" style="margin-top:8px"><?= csrf_field() ?><button class="btn btn-ghost btn-sm btn-block" type="submit">Log out</button></form>
</nav>
