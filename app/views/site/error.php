<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="sec"><div class="narrow center">
  <div class="eyebrow">Error <?= (int)$code ?></div><h1><?= e($title) ?></h1>
  <p class="lede"><?= e($msg ?: 'The page you were looking for isn\'t here. Try searching for a bookkeeper instead.') ?></p>
  <div style="margin:26px auto 0;max-width:880px;text-align:left"><?= ui_search('', '', false) ?></div>
  <p style="margin-top:24px"><a class="link-arrow" href="/">Back to home <?= icon('arrow', 16) ?></a></p>
</div></section>
