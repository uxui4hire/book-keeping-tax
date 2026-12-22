<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="ph"><div class="wrap">
  <?= ui_crumbs([['Home', '/'], ['Services', null]]) ?>
  <h1>Bookkeeping services</h1>
  <p class="lede">From monthly books to payroll, catch-up cleanups and fractional CFO help. Pick a service to compare bookkeepers who specialize in it.</p>
</div></section>
<section class="sec"><div class="wrap"><?= ui_services() ?></div></section>
<section class="sec sec-sky"><div class="wrap"><div class="cta-band"><div><h2>Not sure what you need?</h2><p>Describe your situation and bookkeepers near you will recommend the right service and send a quote.</p></div><a class="btn btn-green btn-lg" href="/get-quotes">Get free quotes</a></div></div></section>
