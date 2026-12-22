<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="ph"><div class="wrap"><?= ui_crumbs([['Home', '/'], ['Guides', '/guides'], [$g['title'], null]]) ?><div class="eyebrow"><?= e($g['kicker']) ?></div><h1><?= e($g['title']) ?></h1><p class="lede"><?= e($g['description']) ?></p><p class="muted small">Updated <?= e(date('F j, Y', strtotime($g['updated']))) ?> · <?= (int)$g['minutes'] ?> min read</p></div></section>
<section class="sec" style="padding-top:36px"><div class="wrap layout">
  <article class="prose"><?= $g['body'] ?></article>
  <aside class="side"><?= ui_quote('', $g['service'] ?? '') ?><div class="card"><h3 style="font-size:17px">More guides</h3><ul style="padding-left:18px;margin:0"><?php foreach ($more as $s => $m): ?><li><a href="/guides/<?= e($s) ?>"><?= e($m['title']) ?></a></li><?php endforeach; ?></ul></div></aside>
</div></section>
