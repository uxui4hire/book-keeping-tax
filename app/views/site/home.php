<?php require_once APP . '/views/partials/ui.php';
$counts = Listings::countsByState(); ?>
<section class="hero">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <p class="eyebrow">Bookkeepers in all 50 states</p>
      <h1><span class="ln">Find your</span> <span class="ln"><span class="total">bookkeeper.</span></span></h1>
      <p class="lede">Compare bookkeepers near you for monthly books, payroll, catch-up cleanups and tax-ready financials. Free for businesses.</p>
      <?= ui_search() ?>
      <ul class="trust">
        <li><?= icon('pin', 16) ?> <span><b><?= number_format($cityCount) ?></b> cities covered</span></li>
        <li><?= icon('laptop', 16) ?> Local &amp; remote</li>
        <li><?= icon('check', 16) ?> Free quotes, no obligation</li>
      </ul>
    </div>
    <div class="hero-art" aria-hidden="false"><?php include APP . '/views/partials/hero_scene.php'; ?></div>
  </div>
</section>

<?php if ($featured): ?>
<section class="sec">
  <div class="wrap">
    <div class="sec-head"><div><div class="eyebrow">Featured bookkeepers</div><h2>Bookkeepers ready to help</h2></div><a class="link-arrow" href="/bookkeepers">Browse all <?= icon('arrow', 16) ?></a></div>
    <div class="list"><?php foreach ($featured as $l) { echo ui_card($l); } ?></div>
  </div>
</section>
<?php endif; ?>

<section class="sec sec-sky">
  <div class="wrap">
    <div class="sec-head"><div><div class="eyebrow">Browse by state</div><h2>Bookkeepers in every state</h2></div><a class="link-arrow" href="/remote-bookkeepers">Prefer remote? <?= icon('arrow', 16) ?></a></div>
    <div class="states">
      <?php foreach (Geo::states() as $s): ?>
        <a href="/bookkeepers/<?= e($s['slug']) ?>"><span><?= e($s['name']) ?></span><small><?= !empty($counts[$s['code']]) ? plural($counts[$s['code']], 'listing') : e($s['code']) ?></small></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap">
    <div class="sec-head"><div><h2>What do you need help with?</h2></div><a class="link-arrow" href="/services">All services <?= icon('arrow', 16) ?></a></div>
    <?= ui_services(['monthly-bookkeeping', 'catch-up-bookkeeping', 'payroll', 'quickbooks', 'tax-preparation', 'cfo-advisory']) ?>
  </div>
</section>

<section class="sec sec-sky">
  <div class="wrap">
    <div class="center" style="margin-bottom:34px"><div class="eyebrow">How it works</div><h2>Three steps to the right bookkeeper</h2></div>
    <div class="steps">
      <div class="step"><h3>Search your city</h3><p class="muted">Enter your city or ZIP to see bookkeepers who serve your area, plus remote bookkeepers who work with clients anywhere.</p></div>
      <div class="step"><h3>Compare profiles</h3><p class="muted">See services, software, certifications and how long they've been in business. Call or message them directly.</p></div>
      <div class="step"><h3>Get free quotes</h3><p class="muted">Not sure who to call? Send one request and bookkeepers in your area reply with a quote. No cost, no obligation.</p></div>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap">
    <div class="sec-head"><div><div class="eyebrow">Popular cities</div><h2>Find bookkeepers near you</h2></div></div>
    <div class="cities">
      <?php foreach ($popular as $c): ?><a href="<?= e(Geo::cityUrl($c)) ?>"><?= e($c['name']) ?>, <?= e($c['state']) ?></a><?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec" style="padding-top:0">
  <div class="wrap">
    <div class="cta-band">
      <div><h2>Are you a bookkeeper?</h2><p>List your practice free in minutes. Upgrade for top placement, quote requests and your own branded website with a client portal.</p></div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;position:relative;z-index:1"><a class="btn btn-green btn-lg" href="/list-your-practice">List your practice free</a><a class="btn btn-ghost btn-lg" href="/for-bookkeepers">See plans</a></div>
    </div>
  </div>
</section>

<section class="sec sec-sky">
  <div class="narrow">
    <div class="center" style="margin-bottom:26px"><h2>Questions businesses ask before hiring</h2></div>
    <?= ui_faq($faqs) ?>
  </div>
</section>
