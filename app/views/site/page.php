<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="ph"><div class="wrap"><?= ui_crumbs([['Home', '/'], [$title, null]]) ?><h1><?= e($title) ?></h1><?php if (!empty($lede)): ?><p class="lede"><?= e($lede) ?></p><?php endif; ?></div></section>
<section class="sec" style="padding-top:36px"><div class="narrow prose"><?= $body ?></div></section>
