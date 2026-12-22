<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="ph"><div class="wrap">
  <?= ui_crumbs([['Home', '/'], ['Remote bookkeepers', null]]) ?>
  <h1>Remote &amp; virtual bookkeepers</h1>
  <p class="lede">These bookkeepers work online with businesses in every state, using cloud software like QuickBooks Online and Xero and secure document portals. Distance doesn't matter; fit and responsiveness do.</p>
</div></section>
<section class="sec" style="padding-top:40px"><div class="wrap layout">
  <div>
    <?php if ($listings): ?><div class="list"><?php foreach ($listings as $l) { echo ui_card($l); } ?></div>
    <?php else: ?><div class="empty"><h3>Remote bookkeepers are joining now</h3><p class="muted">Work with clients nationwide? List your practice free.</p><a class="btn btn-green" href="/list-your-practice">List your practice free</a></div><?php endif; ?>
    <div class="prose" style="margin-top:34px"><h2>Is a remote bookkeeper right for you?</h2>
      <p>If your bank, payroll and accounting software are online (most are), a remote bookkeeper can do everything a local one can. You'll upload documents to a secure portal, meet by video when needed and get reports by email.</p>
      <p>Choose local if you want in-person meetings, have a lot of paper records or need someone familiar with very local requirements. Either way, ask about specialty, software, turnaround time and pricing.</p></div>
  </div>
  <aside class="side"><?= ui_quote('', '', 'Get quotes from remote bookkeepers') ?></aside>
</div></section>
