<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="ph">
  <div class="wrap">
    <?= ui_crumbs([['Home', '/'], ['Find a bookkeeper', '/bookkeepers'], [$state['name'], Geo::stateUrl($state['code'])], [$city['name'], null]]) ?>
    <h1>Bookkeepers in <?= e($city['name']) ?>, <?= e($state['code']) ?></h1>
    <p class="lede"><?= e($intro) ?></p>
    <div class="stat">
      <div><b><?= number_format($total) ?></b><span>serving <?= e($city['name']) ?></span></div>
      <div><b><?= count($remote) ?></b><span>remote options</span></div>
      <div><b>Free</b><span>quotes, no obligation</span></div>
    </div>
  </div>
</section>

<section class="sec" style="padding-top:40px">
  <div class="wrap layout">
    <div>
      <div class="chips" style="margin-bottom:18px">
        <a class="chip<?= !$svc ? ' on' : '' ?>" href="<?= e(Geo::cityUrl($city)) ?>">All services</a>
        <?php foreach (['monthly-bookkeeping', 'catch-up-bookkeeping', 'payroll', 'quickbooks', 'tax-preparation', 'cfo-advisory'] as $k): ?><a class="chip<?= $svc === $k ? ' on' : '' ?>" href="<?= e(Geo::cityUrl($city)) ?>?service=<?= e($k) ?>" rel="nofollow"><?= e(service_name($k)) ?></a><?php endforeach; ?>
      </div>
      <?php if ($local): ?>
        <h2 style="font-size:24px"><?= $svc ? e(service_name($svc)) . ' in ' : 'Bookkeepers serving ' ?><?= e($city['name']) ?></h2>
        <?php if ($pages > 1): ?><p class="muted small" style="margin:-6px 0 14px">Showing <?= ($page - 1) * $per + 1 ?>–<?= min($total, $page * $per) ?> of <?= number_format($total) ?>, closest first</p><?php endif; ?>
        <div class="list" style="margin-bottom:<?= $pages > 1 ? 18 : 34 ?>px"><?php foreach ($local as $l) { echo ui_card($l); } ?></div>
        <?php if ($pages > 1): $qs = fn(int $pg) => e(Geo::cityUrl($city)) . '?' . e(http_build_query(array_filter(['service' => $svc ?: null, 'p' => $pg > 1 ? $pg : null]))); ?>
          <nav class="pager" aria-label="More bookkeepers">
            <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" rel="prev" href="<?= rtrim($qs($page - 1), '?') ?>">← Closer</a><?php endif; ?>
            <span class="muted small">Page <?= $page ?> of <?= $pages ?></span>
            <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" rel="next" href="<?= $qs($page + 1) ?>">More bookkeepers →</a><?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php else: ?>
        <div class="empty" style="margin-bottom:34px">
          <h3>Be the first bookkeeper listed in <?= e($city['name']) ?></h3>
          <p class="muted">Businesses here are searching for help. Bookkeepers can list free in a few minutes.</p>
          <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap"><a class="btn btn-green" href="/list-your-practice">List your practice free</a><a class="btn btn-ghost" href="#quote">Get quotes instead</a></div>
        </div>
      <?php endif; ?>

      <?php if ($remote): ?>
        <h2 style="font-size:24px">Remote bookkeepers for <?= e($city['name']) ?> businesses</h2>
        <p class="muted">These bookkeepers work online with clients anywhere in the U.S.</p>
        <div class="list" style="margin-bottom:34px"><?php foreach ($remote as $l) { echo ui_card($l); } ?></div>
      <?php endif; ?>

      <?php if ($nearby): ?>
        <h2 style="font-size:22px">Bookkeepers near <?= e($city['name']) ?></h2>
        <div class="cities" style="margin-bottom:34px"><?php foreach ($nearby as $c): ?><a href="<?= e(Geo::cityUrl($c)) ?>"><?= e($c['name']) ?>, <?= e($c['state']) ?> <small><?= round((float)$c['dist']) ?> mi</small></a><?php endforeach; ?></div>
      <?php endif; ?>

      <div class="prose" style="margin-bottom:30px">
        <h2>Hiring a bookkeeper in <?= e($city['name']) ?></h2>
        <p>The right bookkeeper keeps your <?= e($city['name']) ?> business organized month after month. Before you hire, ask:</p>
        <ul>
          <li><strong>What's included each month?</strong> Reconciliations, reports, bill pay, invoicing and payroll are often priced separately.</li>
          <li><strong>Which software do you use?</strong> Most work in QuickBooks Online or Xero; make sure they're comfortable with yours.</li>
          <li><strong>How will we share documents?</strong> A secure portal beats emailing bank statements.</li>
          <li><strong>When are books closed?</strong> Good bookkeepers close the prior month within the first couple of weeks.</li>
          <li><strong>Can you help at tax time?</strong> Ask whether they prepare returns or hand your CPA a tax-ready package.</li>
        </ul>
      </div>

      <h2 style="font-size:24px">Bookkeeping in <?= e($city['name']) ?>: FAQ</h2>
      <?= ui_faq($faqs) ?>
    </div>
    <aside class="side">
      <?= ui_quote($city['name'] . ', ' . $state['code'], $svc ?? '', 'Get free quotes in ' . $city['name']) ?>
      <div class="card"><h3 style="font-size:17px">Bookkeeper in <?= e($city['name']) ?>?</h3><p class="muted small">Add your free listing and get found by local businesses. Premium listings receive quote requests from this area.</p><a class="btn btn-blue btn-block" href="/list-your-practice">List your practice free</a></div>
    </aside>
  </div>
</section>
