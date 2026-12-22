<?php
$seo = ($seo ?? []) + ['title' => p('name'), 'description' => p('description'), 'path' => parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', 'robots' => 'index, follow, max-image-preview:large', 'type' => 'website'];
$fullTitle = ($seo['title'] === p('name') || !empty($seo['raw_title'])) ? $seo['title'] : $seo['title'] . ' | ' . p('name');
$canonical = canon($seo['path']);
$ogImage = $seo['image'] ?? canon('/og-image.jpg');
$robots = p('staging') ? 'noindex, nofollow' : $seo['robots'];
$me = Auth::user();
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$cur = fn($p) => (str_starts_with($path, $p) ? ' aria-current="page"' : '');
?><!DOCTYPE html>
<html lang="en" class="no-js">
<head>
<meta charset="utf-8">
<script>document.documentElement.className='js'</script>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e($seo['description']) ?>">
<meta name="robots" content="<?= e($robots) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:site_name" content="<?= e(p('name')) ?>">
<meta property="og:type" content="<?= e($seo['type']) ?>">
<meta property="og:title" content="<?= e($seo['og_title'] ?? $fullTitle) ?>">
<meta property="og:description" content="<?= e($seo['description']) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<meta property="og:image:alt" content="<?= e($seo['og_title'] ?? $seo['title']) ?>">
<meta property="og:locale" content="en_US">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($seo['og_title'] ?? $fullTitle) ?>">
<meta name="twitter:description" content="<?= e($seo['description']) ?>">
<meta name="twitter:image" content="<?= e($ogImage) ?>">
<meta name="theme-color" content="#036E9A">
<?php if ($v = setting('gsc_verify')): ?><meta name="google-site-verification" content="<?= e($v) ?>">
<?php endif; if ($v = setting('bing_verify')): ?><meta name="msvalidate.01" content="<?= e($v) ?>">
<?php endif; ?>
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/icon-192.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="preload" href="/_bk/fonts/lexend-800.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/_bk/fonts/inter-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('css/bk.css') ?>">
<?php if (!empty($seo['prev'])): ?><link rel="prev" href="<?= e(canon($seo['prev'])) ?>"><?php endif; ?>
<?php if (!empty($seo['next'])): ?><link rel="next" href="<?= e(canon($seo['next'])) ?>"><?php endif; ?>
<?php
$ld = $seo['jsonld'] ?? [];
if (!empty($seo['crumbs'])) {
    $items = [];
    foreach (array_values($seo['crumbs']) as $i => [$name, $href]) { $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name] + ($href ? ['item' => canon($href)] : ['item' => $canonical]); }
    $ld[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
}
foreach ($ld as $block) { echo jsonld($block), "\n"; }
?>
<script defer src="/1door/a.js"></script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip" href="#main">Skip to content</a>
<div class="progress" aria-hidden="true"></div>
<?php if (p('staging')): ?><div class="banner"><b>Preview</b> · not yet public</div><?php endif; ?>
<header class="top">
  <div class="wrap top-in">
    <a href="/" aria-label="<?= e(p('name')) ?> home"><?= logo() ?></a>
    <div class="tm" id="site-menu">
    <nav class="nav" aria-label="Main">
      <a href="/bookkeepers"<?= $cur('/bookkeepers') ?>>Find a bookkeeper</a>
      <a href="/services"<?= $cur('/services') ?>>Services</a>
      <a href="/remote-bookkeepers"<?= $cur('/remote') ?>>Remote</a>
      <a href="/guides"<?= $cur('/guides') ?>>Guides</a>
      <a href="/for-bookkeepers"<?= $cur('/for-bookkeepers') ?>>For bookkeepers</a>
    </nav>
    <div class="top-cta">
      <?php if ($me): ?><a class="btn btn-ghost btn-sm" href="<?= $me['role'] === 'admin' ? '/admin' : '/account' ?>"><?= icon('user', 16) ?> My account</a>
      <?php else: ?><a class="btn btn-ghost btn-sm" href="/login">Log in</a><?php endif; ?>
      <a class="btn btn-green btn-sm" href="/get-quotes">Get free quotes</a>
    </div>
    </div>
    <button class="menu-btn" type="button" aria-label="Menu" aria-controls="site-menu" aria-expanded="false"><i></i><i></i><i></i></button>
  </div>
</header>
<main id="main">
<?php if ($f = flash()): ?><div class="wrap" style="padding-top:18px"><div class="alert <?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div></div><?php endif; ?>
<?= $content ?>
</main>
<footer class="foot">
  <div class="wrap">
    <div class="foot-grid">
      <div>
        <a href="/" aria-label="<?= e(p('name')) ?>"><?= logo(true) ?></a>
        <p style="margin-top:16px;max-width:320px">The directory of bookkeepers in every state and city. Compare local and remote bookkeepers and get free quotes. Bookkeepers list free.</p>
        <a class="btn btn-green btn-sm" href="/list-your-practice">List your practice free</a>
      </div>
      <div><h4>Top states</h4><ul>
        <?php foreach (['CA', 'TX', 'FL', 'NY', 'GA', 'NC', 'SC'] as $st): ?><li><a href="<?= Geo::stateUrl($st) ?>">Bookkeepers in <?= e(Geo::stateName($st)) ?></a></li><?php endforeach; ?>
      </ul></div>
      <div><h4>Services</h4><ul>
        <?php foreach (array_slice(p('services'), 0, 7, true) as $k => $s): ?><li><a href="/services/<?= e($k) ?>"><?= e($s[0]) ?></a></li><?php endforeach; ?>
      </ul></div>
      <div><h4>For bookkeepers</h4><ul>
        <li><a href="/list-your-practice">Add your free listing</a></li>
        <li><a href="/pricing">Featured &amp; Premium</a></li>
        <li><a href="/for-bookkeepers#websites">Bookkeeper websites</a></li>
        <li><a href="<?= e(p('sites.demo')) ?>" rel="noopener">See a demo website</a></li>
        <li><a href="/login">Bookkeeper log in</a></li>
      </ul></div>
      <div><h4>Company</h4><ul>
        <li><a href="/about">About</a></li>
        <li><a href="/guides">Guides</a></li>
        <li><a href="/contact">Contact</a></li>
        <li><a href="/privacy">Privacy</a></li>
        <li><a href="/terms">Terms</a></li>
      </ul></div>
    </div>
    <div class="foot-bottom">
      <span>© <?= date('Y') ?> <?= e(p('name')) ?>. Listings are provided by bookkeepers; we don't endorse any listed business.</span>
      <span class="credit geo">Place data <a href="https://www.geonames.org/" rel="noopener">GeoNames</a> (<a href="https://creativecommons.org/licenses/by/4.0/" rel="noopener license">CC BY 4.0</a>)</span>
      <a class="credit mv" href="<?= e(p('credit.url')) ?>" target="_blank" rel="noopener" aria-label="Built by <?= e(p('credit.name')) ?>"><span>Built by</span><img src="<?= asset('img/marcus-ventures-white-96.png') ?>" width="18" height="24" alt="" loading="lazy"><b>Marcus.Ventures</b></a>
    </div>
  </div>
</footer>
<script src="<?= asset('js/bk.js') ?>" defer></script>
</body>
</html>
