<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="ph"><div class="wrap">
  <?= ui_crumbs([['Home', '/'], ['Search', null]]) ?>
  <h1><?= e($heading) ?></h1>
  <div style="margin-top:18px;max-width:880px"><?= ui_search($svc, $loc, false) ?></div>
</div></section>
<section class="sec" style="padding-top:36px"><div class="wrap layout">
  <div>
    <?php if ($msg): ?><div class="alert info"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($local): ?><div class="list" style="margin-bottom:30px"><?php foreach ($local as $l) { echo ui_card($l); } ?></div>
    <?php elseif ($place): ?><div class="empty" style="margin-bottom:30px"><h3>No local bookkeepers listed here yet</h3><p class="muted">Request quotes and we'll find bookkeepers who serve your area, or browse remote bookkeepers below.</p><a class="btn btn-green" href="#quote">Get free quotes</a></div><?php endif; ?>
    <?php if ($remote): ?><h2 style="font-size:22px">Remote bookkeepers</h2><div class="list"><?php foreach ($remote as $l) { echo ui_card($l); } ?></div><?php endif; ?>
    <?php if ($cityLink): ?><p style="margin-top:24px"><a class="link-arrow" href="<?= e($cityLink) ?>">See everything for <?= e($place['city']['name']) ?>, <?= e($place['city']['state']) ?> <?= icon('arrow', 16) ?></a></p><?php endif; ?>
  </div>
  <aside class="side"><?= ui_quote($loc, $svc) ?></aside>
</div></section>
