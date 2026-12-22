<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="hero" style="background-image:none">
  <div class="wrap"><div class="hero-in" style="max-width:760px">
    <div class="eyebrow">For bookkeepers</div>
    <h1>Get found by businesses that <span class="u">need you.</span></h1>
    <p class="lede">Businesses search Book-Keeping.tax by city, state and service. List your practice free, then upgrade for top placement, quote requests and your own branded website with a client portal and QuickBooks automations.</p>
    <div style="display:flex;gap:10px;flex-wrap:wrap"><a class="btn btn-green btn-lg" href="/list-your-practice">List your practice free</a><a class="btn btn-ghost btn-lg" href="#plans">Compare plans</a></div>
    <div class="trust"><span><?= icon('check', 16) ?> Free forever listing</span><span><?= icon('check', 16) ?> Live in minutes</span><span><?= icon('check', 16) ?> Cancel upgrades any time</span></div>
  </div></div>
</section>
<section class="sec" id="plans"><div class="wrap">
  <div class="center" style="margin-bottom:34px"><div class="eyebrow">Plans</div><h2>Start free. Upgrade when you're ready.</h2><p class="lede">Every plan is month to month.</p></div>
  <?= ui_plans() ?>
</div></section>
<section class="sec sec-sky" id="websites"><div class="wrap">
  <div class="grid g2" style="align-items:center;gap:40px">
    <div>
      <div class="eyebrow">Premium + Website</div>
      <h2>Your own bookkeeping website and client portal</h2>
      <p class="lede">A fast, search-friendly website at <b>yourname.book-keeping.tax</b> (or your own domain) built on the same platform that powers this directory.</p>
      <ul class="plan" style="border:0;padding:0;background:none"><li><?= icon('check', 17) ?><span>Branded site with your logo, colors, services and pricing</span></li><li><?= icon('check', 17) ?><span>Secure client portal: document requests, uploads and e-signed statements</span></li><li><?= icon('check', 17) ?><span>QuickBooks Online connection, auto-categorizing and books-health audits</span></li><li><?= icon('check', 17) ?><span>Spots recurring payments and schedules them in QuickBooks with your approval</span></li><li><?= icon('check', 17) ?><span>Monthly statements, invoices and lender packages in a click</span></li><li><?= icon('check', 17) ?><span>Free website checkup that turns visitors into leads</span></li></ul>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px"><a class="btn btn-blue" href="<?= e(p('sites.demo')) ?>" rel="noopener">See a live demo site <?= icon('arrow', 16) ?></a><a class="btn btn-ghost" href="/list-your-practice?plan=website">Get started</a></div>
    </div>
    <div class="card" style="padding:0;overflow:hidden"><img src="/_bk/img/demo-site.webp" alt="Example bookkeeper website built on Book-Keeping.tax" width="1200" height="760" loading="lazy" style="display:block;width:100%;height:auto" onerror="this.parentNode.hidden=true"></div>
  </div>
</div></section>
<section class="sec"><div class="narrow"><div class="center" style="margin-bottom:26px"><h2>Questions from bookkeepers</h2></div>
<?= ui_faq([
  ['Is the free listing really free?', '<p>Yes. Your free listing stays up as long as your details are accurate. Upgrades are optional and month to month.</p>'],
  ['How do quote requests work?', '<p>When a business asks for quotes in your area, we send it to up to three Premium bookkeepers who serve that location and offer the service they need. You reply to them directly.</p>'],
  ['How do I pay for an upgrade?', '<p>Pick a plan in your dashboard and pay by card through Square or PayPal. Your upgrade goes live as soon as payment is confirmed.</p>'],
  ['Can I use my own domain for my website?', '<p>Yes. Your site starts at yourname.book-keeping.tax and we can point your own domain to it at no extra cost.</p>'],
  ['I already have a listing. How do I claim it?', '<p>Open your listing and click "Claim this listing." We\'ll verify you own the business and hand you the keys.</p>'],
]) ?></div></section>
