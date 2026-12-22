<div class="wrap dash"><?php $atab = 'home'; require __DIR__ . '/_nav.php'; ?>
<div>
  <h1 style="font-size:32px">Dashboard</h1>
  <div class="kpis">
    <div class="kpi"><b><?= number_format($k['listings']) ?></b><span>Active listings</span></div>
    <div class="kpi"><b><?= number_format($k['paid']) ?></b><span>Paid listings</span></div>
    <div class="kpi"><b>$<?= number_format($k['mrr']) ?></b><span>Monthly recurring</span></div>
    <div class="kpi"><b><?= number_format($k['leads30']) ?></b><span>Leads (30 days)</span></div>
  </div>
  <div class="grid g2">
    <div class="card"><h3>Needs attention</h3><ul class="plan" style="border:0;padding:0;margin:0">
      <li><?= icon('book', 17) ?><a href="/admin/listings?status=pending"><?= plural($cnt['pending'], 'listing') ?> pending</a></li>
      <li><?= icon('shield', 17) ?><a href="/admin/claims"><?= plural($cnt['claims'], 'claim') ?> to review</a></li>
      <li><?= icon('dollar', 17) ?><a href="/admin/payments"><?= plural($cnt['payments'], 'payment') ?> to confirm</a></li>
      <li><?= icon('globe', 17) ?><a href="/admin/sites"><?= plural($cnt['sites'], 'website') ?> waiting for a subdomain</a></li></ul></div>
    <div class="card"><h3>Recent activity</h3><?php foreach ($activity as $a): ?><div class="small" style="padding:5px 0;border-bottom:1px solid #eef3f7"><b><?= e($a['action']) ?></b> <span class="muted"><?= e(mb_strimwidth((string)$a['detail'], 0, 80, '…')) ?> · <?= e(relative_time($a['at'])) ?></span></div><?php endforeach; ?><?= $activity ? '' : '<p class="muted">Nothing yet.</p>' ?></div>
  </div>
  <div class="card" style="margin-top:18px"><h3>Search engines</h3><p class="muted small">Sitemap: <a href="/sitemap.xml" target="_blank"><?= e(canon('/sitemap.xml')) ?></a> · <?= number_format($k['indexable']) ?> indexable city pages · New listings are pinged to Bing/IndexNow automatically. Add Google Search Console verification in <a href="/admin/settings">Settings</a>.</p></div>
</div></div>
