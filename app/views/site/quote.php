<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="ph"><div class="wrap">
  <?= ui_crumbs([['Home', '/'], ['Get free quotes', null]]) ?>
  <h1><?= $sent ? 'Request sent. Thank you!' : 'Get free bookkeeping quotes' ?></h1>
  <p class="lede"><?= $sent ? 'Bookkeepers who serve your area will reach out, usually within one business day. We emailed you a copy of your request.' : 'One short form. We send it to bookkeepers who serve your area and specialize in what you need. Free and no obligation.' ?></p>
</div></section>
<section class="sec" style="padding-top:36px"><div class="wrap layout">
  <div>
    <?php if (!empty($errors)): ?><div class="alert bad"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
    <?php if ($sent): ?>
      <div class="card"><h3>While you wait</h3><p class="muted">Browse bookkeepers near you and call any that look like a fit.</p><a class="btn btn-blue" href="<?= e($backLink) ?>">Browse bookkeepers</a></div>
    <?php else: ?>
      <?= ui_quote($loc, $svc, 'Tell us what you need') ?>
    <?php endif; ?>
  </div>
  <aside class="side">
    <div class="card"><h3 style="font-size:17px">How it works</h3><ol class="muted small" style="padding-left:18px;margin:0"><li>Tell us your location and what you need.</li><li>We send it to up to 3 bookkeepers who serve your area.</li><li>Compare replies and pick the best fit.</li></ol></div>
    <div class="card"><h3 style="font-size:17px">Your privacy</h3><p class="muted small" style="margin:0">We only share your request with the bookkeepers we send it to. We never sell your information.</p></div>
  </aside>
</div></section>
