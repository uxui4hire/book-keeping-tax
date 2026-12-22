<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="ph"><div class="wrap center">
  <?= ui_crumbs([['Home', '/'], ['For bookkeepers', '/for-bookkeepers'], ['Pricing', null]]) ?>
  <h1>Listing plans for bookkeepers</h1>
  <p class="lede">List free. Upgrade for more visibility, quote requests and your own website. Month to month, cancel any time.</p>
</div></section>
<section class="sec" style="padding-top:44px"><div class="wrap"><?= ui_plans() ?></div></section>
