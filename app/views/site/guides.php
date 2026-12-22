<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="ph"><div class="wrap"><?= ui_crumbs([['Home', '/'], ['Guides', null]]) ?><h1>Bookkeeping guides</h1><p class="lede">Plain-English answers for business owners hiring a bookkeeper, and for bookkeepers growing a practice.</p></div></section>
<section class="sec" style="padding-top:40px"><div class="wrap"><div class="grid g3">
<?php foreach ($guides as $slug => $g): ?><a class="svc rv" href="/guides/<?= e($slug) ?>" style="flex-direction:column"><span class="eyebrow" style="margin:0"><?= e($g['kicker']) ?></span><b style="font-size:19px"><?= e($g['title']) ?></b><span><?= e($g['description']) ?></span></a><?php endforeach; ?>
</div></div></section>
