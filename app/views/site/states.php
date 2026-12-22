<?php require_once APP . '/views/partials/ui.php'; $counts = Listings::countsByState(); ?>
<section class="ph">
  <div class="wrap">
    <?= ui_crumbs([['Home', '/'], ['Find a bookkeeper', null]]) ?>
    <h1>Find a bookkeeper by state</h1>
    <p class="lede">Choose your state to browse bookkeepers city by city, or search by city or ZIP code.</p>
    <div style="margin-top:22px;max-width:880px"><?= ui_search('', '', false) ?></div>
  </div>
</section>
<section class="sec">
  <div class="wrap">
    <div class="states">
      <?php foreach (Geo::states() as $s): ?><a href="/bookkeepers/<?= e($s['slug']) ?>"><span><?= e($s['name']) ?></span><small><?= !empty($counts[$s['code']]) ? plural($counts[$s['code']], 'listing') : e($s['code']) ?></small></a><?php endforeach; ?>
    </div>
  </div>
</section>
<section class="sec sec-sky">
  <div class="wrap">
    <div class="sec-head"><div><div class="eyebrow">Largest cities</div><h2>Popular places to find a bookkeeper</h2></div></div>
    <div class="cities"><?php foreach ($popular as $c): ?><a href="<?= e(Geo::cityUrl($c)) ?>"><?= e($c['name']) ?>, <?= e($c['state']) ?></a><?php endforeach; ?></div>
  </div>
</section>
