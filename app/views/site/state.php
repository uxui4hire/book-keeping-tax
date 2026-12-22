<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="ph">
  <div class="wrap">
    <?= ui_crumbs([['Home', '/'], ['Find a bookkeeper', '/bookkeepers'], [$state['name'], null]]) ?>
    <h1>Bookkeepers in <?= e($state['name']) ?></h1>
    <p class="lede"><?= e($intro) ?></p>
    <div style="margin-top:22px;max-width:880px"><?= ui_search($svc ?? '', '', false) ?></div>
  </div>
</section>

<section class="sec" style="padding-top:44px">
  <div class="wrap layout">
    <div>
      <?php if ($svc): ?><div class="alert info">Showing <?= e(service_name($svc)) ?> bookkeepers. <a href="<?= e(Geo::stateUrl($state['code'])) ?>">Show all</a></div><?php endif; ?>
      <h2 style="font-size:26px"><?= $listings ? 'Bookkeepers serving ' . e($state['name']) : 'Be the first bookkeeper listed in ' . e($state['name']) ?></h2>
      <?php if ($listings): ?>
        <?php if (($count ?? 0) > count($listings)): ?><p class="muted small" style="margin:-6px 0 14px">Showing <?= count($listings) ?> of <?= number_format((int)$count) ?>. Pick a city below to see everyone near you.</p><?php endif; ?>
        <div class="list" style="margin-bottom:34px"><?php foreach ($listings as $l) { echo ui_card($l); } ?></div>
      <?php else: ?>
        <div class="empty" style="margin-bottom:34px"><h3>No local listings yet</h3><p class="muted">Bookkeepers in <?= e($state['name']) ?> can list free in minutes.</p><a class="btn btn-green" href="/list-your-practice">List your practice free</a></div>
      <?php endif; ?>

      <?php if ($remote): ?>
        <h2 style="font-size:24px">Remote bookkeepers serving <?= e($state['name']) ?></h2>
        <div class="list" style="margin-bottom:34px"><?php foreach ($remote as $l) { echo ui_card($l); } ?></div>
      <?php endif; ?>

      <h2 style="font-size:24px" id="cities">Find a bookkeeper by city in <?= e($state['name']) ?></h2>
      <h3 style="font-size:17px;margin-top:18px">Largest cities</h3>
      <div class="cities" style="margin-bottom:24px"><?php foreach ($top as $c): ?><a href="<?= e(Geo::cityUrl($c)) ?>"><?= e($c['name']) ?></a><?php endforeach; ?></div>
      <h3 style="font-size:17px">All <?= e($state['name']) ?> cities and towns <small class="muted">(<?= number_format(count($all)) ?>)</small></h3>
      <div class="az"><?php foreach (array_keys($byLetter) as $L): ?><a href="#l-<?= e($L) ?>"><?= e($L) ?></a><?php endforeach; ?></div>
      <?php foreach ($byLetter as $L => $cs): ?>
        <h4 id="l-<?= e($L) ?>" style="margin:16px 0 6px;color:var(--blue)"><?= e($L) ?></h4>
        <div class="cities"><?php foreach ($cs as $c): ?><a href="/bookkeepers/<?= e($state['slug']) ?>/<?= e($c['slug']) ?>"<?= (int)$c['zips'] < 3 && empty($withListings[$c['id']]) ? ' rel="nofollow"' : '' ?>><?= e($c['name']) ?></a><?php endforeach; ?></div>
      <?php endforeach; ?>

      <h2 style="font-size:24px;margin-top:40px">Questions about bookkeepers in <?= e($state['name']) ?></h2>
      <?= ui_faq($faqs) ?>
    </div>
    <aside class="side">
      <?= ui_quote('', $svc ?? '', 'Get free quotes in ' . $state['name']) ?>
      <div class="card"><h3 style="font-size:17px">Browse by service</h3><div class="chips"><?php foreach (p('services') as $k => $s): ?><a class="chip<?= ($svc ?? '') === $k ? ' on' : '' ?>" href="<?= e(Geo::stateUrl($state['code'])) ?>?service=<?= e($k) ?>" rel="nofollow"><?= e($s[0]) ?></a><?php endforeach; ?></div></div>
      <div class="card"><h3 style="font-size:17px">Are you a bookkeeper in <?= e($state['name']) ?>?</h3><p class="muted small">Get found by businesses searching here. Listing is free.</p><a class="btn btn-blue btn-block" href="/list-your-practice">List your practice free</a></div>
    </aside>
  </div>
</section>
