<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="ph"><div class="wrap">
  <?= ui_crumbs([['Home', '/'], ['Services', '/services'], [$name, null]]) ?>
  <h1><?= e($name) ?> bookkeepers</h1>
  <p class="lede"><?= e($intro) ?></p>
  <div style="margin-top:22px;max-width:880px"><?= ui_search($key, '', false) ?></div>
</div></section>
<section class="sec" style="padding-top:40px"><div class="wrap layout">
  <div>
    <?php if ($listings): ?><h2 style="font-size:24px">Bookkeepers offering <?= e(strtolower($name)) ?></h2><div class="list" style="margin-bottom:34px"><?php foreach ($listings as $l) { echo ui_card($l); } ?></div>
    <?php else: ?><div class="empty" style="margin-bottom:34px"><h3>Be the first <?= e(strtolower($name)) ?> specialist listed</h3><p class="muted">Bookkeepers can list free and appear here instantly.</p><a class="btn btn-green" href="/list-your-practice">List your practice free</a></div><?php endif; ?>
    <h2 style="font-size:22px"><?= e($name) ?> by state</h2>
    <div class="states" style="margin-bottom:30px"><?php foreach (Geo::states() as $s): ?><a href="/bookkeepers/<?= e($s['slug']) ?>?service=<?= e($key) ?>" rel="nofollow"><span><?= e($s['name']) ?></span></a><?php endforeach; ?></div>
    <h2 style="font-size:22px">Related services</h2>
    <?= ui_services(array_slice(array_values(array_diff(array_keys(p('services')), [$key])), 0, 6)) ?>
  </div>
  <aside class="side"><?= ui_quote('', $key, 'Get ' . strtolower($name) . ' quotes') ?></aside>
</div></section>
