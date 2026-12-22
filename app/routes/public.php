<?php
declare(strict_types=1);

/** @var Router $router */
require_once APP . "/views/partials/ui.php";

function ld_org(): array
{
    return ['@context' => 'https://schema.org', '@type' => 'Organization', '@id' => canon('/#org'), 'name' => p('name'), 'url' => canon('/'), 'logo' => canon('/logo-512.png'),
        'description' => p('description'), 'email' => p('email')];
}

function ld_listing(array $l): array
{
    $rank = plan_rank($l['plan']);
    $d = ['@context' => 'https://schema.org', '@type' => 'AccountingService', '@id' => canon(Listings::url($l)) . '#business', 'name' => $l['name'], 'url' => canon(Listings::url($l)),
        'description' => $l['short'] ?: mb_substr((string)$l['description'], 0, 300)];
    if ($l['phone']) { $d['telephone'] = $l['phone']; }
    if ($l['city'] && $l['state']) {
        $d['address'] = array_filter(['@type' => 'PostalAddress', 'streetAddress' => $rank >= 1 ? ($l['address'] ?: null) : null, 'addressLocality' => $l['city'], 'addressRegion' => $l['state'], 'postalCode' => $rank >= 1 ? ($l['zip'] ?: null) : null, 'addressCountry' => 'US']);
    }
    if ($l['lat'] && $l['service_area'] === 'local') { $d['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => round((float)$l['lat'], 3), 'longitude' => round((float)$l['lon'], 3)]; }
    $d['areaServed'] = $l['service_area'] === 'nationwide' ? ['@type' => 'Country', 'name' => 'United States'] : ($l['service_area'] === 'state' ? ['@type' => 'State', 'name' => Geo::stateName($l['state'])] : ['@type' => 'City', 'name' => $l['city'] . ', ' . $l['state']]);
    if (!empty($l['logo']) && $rank >= 1) { $d['logo'] = canon('/media/logo/' . $l['logo']); $d['image'] = $d['logo']; }
    $same = array_values($rank >= 2 ? $l['socials_list'] : []);
    if ($rank >= 1 && $l['website']) { $same[] = $l['website']; }
    if ($same) { $d['sameAs'] = $same; }
    if ($l['founded']) { $d['foundingDate'] = $l['founded']; }
    $d['knowsAbout'] = array_map('service_name', $l['services_list']);
    $d['hasOfferCatalog'] = ['@type' => 'OfferCatalog', 'name' => 'Bookkeeping services', 'itemListElement' => array_map(fn($s) => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => service_name($s)]], $l['services_list'])];
    return $d;
}

function ld_itemlist(array $rows, string $name): array
{
    $items = [];
    foreach (array_values($rows) as $i => $l) { $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => canon(Listings::url($l)), 'name' => $l['name']]; }
    return ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $name, 'numberOfItems' => count($items), 'itemListElement' => $items];
}

function og_signed(string $t, string $s = ''): string
{
    $k = substr(hash_hmac('sha256', $t . '|' . $s, (string)cfg('app_key', 'k')), 0, 12);
    return canon('/og/' . $k . '?t=' . rawurlencode($t) . ($s !== '' ? '&s=' . rawurlencode($s) : ''));
}

function is_bot(): bool { return (bool)preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor/i', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')); }

function home_faqs(): array
{
    return [
        ['How do I find a good bookkeeper near me?', '<p>Search by city, state or ZIP code to see bookkeepers who serve your area, compare their services and certifications, and call or message them directly. Or request free quotes and we\'ll send your request to bookkeepers who cover your location.</p>'],
        ['Is Book-Keeping.tax free for businesses?', '<p>Yes. Searching, contacting bookkeepers and requesting quotes are always free for businesses.</p>'],
        ['What\'s the difference between a bookkeeper and an accountant?', '<p>Bookkeepers record and reconcile your day-to-day finances and produce monthly reports. Accountants and CPAs analyze those numbers, prepare taxes and advise on strategy. Many small businesses use a bookkeeper all year and a tax professional at tax time. <a href="/guides/bookkeeper-vs-accountant">Read the full guide</a>.</p>'],
        ['Can I hire a bookkeeper in another state?', '<p>Yes. Remote bookkeepers work through cloud software like QuickBooks Online and Xero and secure portals, and serve clients nationwide. Browse <a href="/remote-bookkeepers">remote bookkeepers</a>.</p>'],
        ['How are listings ranked?', '<p>Within each area, Premium and Featured listings appear first, followed by verified and free listings. Paid placement never hides free listings; every bookkeeper who serves your area is shown.</p>'],
    ];
}

// ---------------------------------------------------------------- pages

$router->get('/', function () {
    render('site/home', [
        'featured' => Listings::featured(6), 'popular' => Geo::popular(36), 'cityCount' => (int)DB::val('SELECT COUNT(*) FROM geo.cities'), 'faqs' => home_faqs(),
        'seo' => ['title' => 'Find a Bookkeeper Near You | Book-Keeping.tax', 'raw_title' => true, 'path' => '/', 'preload_hero' => true,
            'description' => 'Find and compare bookkeepers in every U.S. state and city. Local and remote bookkeepers for monthly books, payroll, catch-up and tax-ready financials. Free quotes.',
            'jsonld' => [ld_org(), ['@context' => 'https://schema.org', '@type' => 'WebSite', '@id' => canon('/#site'), 'url' => canon('/'), 'name' => p('name'), 'publisher' => ['@id' => canon('/#org')],
                'potentialAction' => ['@type' => 'SearchAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => canon('/search') . '?loc={search_term_string}'], 'query-input' => 'required name=search_term_string']], faq_ld(home_faqs())]],
    ]);
});

$router->get('/bookkeepers', function () {
    render('site/states', ['popular' => Geo::popular(60), 'seo' => ['title' => 'Find a Bookkeeper by State', 'path' => '/bookkeepers',
        'description' => 'Browse bookkeepers in all 50 states and Washington, D.C. Choose your state and city to compare local and remote bookkeepers and get free quotes.',
        'crumbs' => [['Home', '/'], ['Find a bookkeeper', null]]]]);
});

$router->get('/bookkeepers/{state}', function (string $stateSlug) {
    $state = Geo::state($stateSlug);
    if (!$state) { abort(404); }
    if ($stateSlug !== $state['slug']) { redirect(Geo::stateUrl($state['code']), 301); }
    $svc = isset($_GET['service']) && p('services.' . $_GET['service']) ? (string)$_GET['service'] : '';
    $listings = Listings::inState($state['code'], $svc ?: null, 60);
    $remote = Listings::remote($state['code'], $svc ?: null, 8);
    $all = Geo::citiesAZ($state['code']);
    $byLetter = [];
    foreach ($all as $c) { $byLetter[strtoupper($c['name'][0])][] = $c; }
    $withListings = array_flip(array_column(DB::all("SELECT DISTINCT city_id FROM listings WHERE status = 'active' AND state = ?", [$state['code']]), 'city_id'));
    $faqs = Content::stateFaqs($state);
    $count = (int)DB::val("SELECT COUNT(*) FROM listings WHERE status = 'active' AND state = ? AND service_area <> 'nationwide'" . ($svc ? " AND services LIKE ?" : ''), $svc ? [$state['code'], '%"' . $svc . '"%'] : [$state['code']]);
    render('site/state', [
        'state' => $state, 'svc' => $svc, 'listings' => $listings, 'count' => $count, 'remote' => $remote, 'top' => Geo::topCities($state['code'], 24), 'all' => $all, 'byLetter' => $byLetter, 'withListings' => $withListings,
        'faqs' => $faqs, 'intro' => Content::stateIntro($state, $count, count($all), count($remote)),
        'seo' => ['title' => 'Bookkeepers in ' . $state['name'] . ($count ? ' (' . $count . ' listed)' : '') . ' · Compare & Get Quotes', 'path' => Geo::stateUrl($state['code']),
            'description' => 'Find bookkeepers in ' . $state['name'] . '. Compare local and remote bookkeepers by city for monthly bookkeeping, payroll, catch-up and tax prep, and get free quotes.',
            'robots' => $svc ? 'noindex, follow' : 'index, follow, max-image-preview:large', 'image' => og_signed('Bookkeepers in ' . $state['name'], $count ? plural($count, 'bookkeeper') . ' · free quotes' : 'Compare local & remote bookkeepers · free quotes'),
            'crumbs' => [['Home', '/'], ['Find a bookkeeper', '/bookkeepers'], [$state['name'], null]],
            'jsonld' => array_values(array_filter([$listings ? ld_itemlist(array_slice($listings, 0, 30), 'Bookkeepers in ' . $state['name']) : null, faq_ld($faqs)]))],
    ]);
});

$router->get('/bookkeepers/{state}/{city}', function (string $stateSlug, string $citySlug) {
    $state = Geo::state($stateSlug);
    if (!$state) { abort(404); }
    $city = Geo::city($state['code'], $citySlug);
    if (!$city) { abort(404, 'We couldn\'t find that city in ' . $state['name'] . '.'); }
    $svc = isset($_GET['service']) && p('services.' . $_GET['service']) ? (string)$_GET['service'] : '';
    $near = Listings::near((float)$city['lat'], (float)$city['lon'], $state['code'], $svc ?: null);
    $nearby = Geo::nearby($city, 14);
    $faqs = Content::cityFaqs($city, $state['name'], $state['code']);
    $n = count($near['local']);
    $per = 24; $pages = max(1, (int)ceil($n / $per)); $page = min($pages, max(1, (int)($_GET['p'] ?? 1)));
    $title = 'Bookkeepers in ' . $city['name'] . ', ' . $state['code'];
    render('site/city', [
        'state' => $state, 'city' => $city, 'svc' => $svc, 'local' => array_slice($near['local'], ($page - 1) * $per, $per), 'total' => $n, 'page' => $page, 'pages' => $pages, 'per' => $per,
        'remote' => array_slice($near['remote'], 0, 6), 'nearby' => $nearby, 'faqs' => $faqs,
        'intro' => Content::cityIntro($city, $state['name'], $n, count($near['remote']), $nearby),
        'seo' => ['title' => $title . ($n ? ' · ' . plural($n, 'Bookkeeper') . ' Near You' : ' · Compare & Get Free Quotes') . ($page > 1 ? ' (page ' . $page . ')' : ''), 'path' => Geo::cityUrl($city) . ($page > 1 ? '?p=' . $page : ''),
            'description' => 'Compare bookkeepers in ' . $city['name'] . ', ' . $state['name'] . ' for monthly bookkeeping, payroll, catch-up and tax-ready financials. ' . ($n ? 'See ' . plural($n, 'local bookkeeper') . ' and get free quotes.' : 'Get free quotes from bookkeepers who serve ' . $city['name'] . '.'),
            'robots' => ($svc || $page > 1 || !Geo::indexable($city, $n)) ? 'noindex, follow' : 'index, follow, max-image-preview:large',
            'image' => og_signed($title, $n ? plural($n, 'bookkeeper') . ' near you · free quotes' : 'Local & remote bookkeepers · free quotes'),
            'crumbs' => [['Home', '/'], ['Find a bookkeeper', '/bookkeepers'], [$state['name'], Geo::stateUrl($state['code'])], [$city['name'], null]],
            'jsonld' => array_values(array_filter([$near['local'] ? ld_itemlist(array_slice($near['local'], 0, 30), $title) : null, faq_ld($faqs)]))],
    ]);
});

$router->get('/bookkeeper/{slug}', function (string $slug) {
    $l = Listings::find($slug);
    if (!$l || $l['status'] === 'hidden') { abort(404); }
    $me = Auth::user();
    if ($l['status'] === 'pending' && !($me && ((int)$me['id'] === (int)$l['user_id'] || $me['role'] === 'admin'))) { abort(404); }
    if (!is_bot() && empty($_SESSION['seen'][$l['id']])) { $_SESSION['seen'][$l['id']] = 1; Listings::track((int)$l['id'], 'view'); }
    $cityRow = Geo::cityById($l['city_id'] ? (int)$l['city_id'] : null);
    $others = [];
    if (plan_rank($l['plan']) < 2) {
        $pool = $l['lat'] ? Listings::near((float)$l['lat'], (float)$l['lon'], (string)$l['state'])['local'] : ($l['state'] ? Listings::inState($l['state']) : Listings::remote());
        $others = array_slice(array_values(array_filter($pool, fn($o) => (int)$o['id'] !== (int)$l['id'])), 0, 3);
    }
    $loc = $l['service_area'] === 'nationwide' ? 'Remote bookkeeper' : trim(($l['city'] ?? '') . ', ' . ($l['state'] ?? ''), ', ');
    render('site/listing', ['l' => $l, 'cityRow' => $cityRow, 'others' => $others,
        'seo' => ['title' => $l['name'] . ' · ' . ($loc ?: 'Bookkeeper'), 'path' => Listings::url($l), 'type' => 'profile',
            'description' => mb_substr(($l['short'] ?: $l['name'] . ' offers ' . strtolower(implode(', ', array_map('service_name', array_slice($l['services_list'], 0, 4))))) . ($loc ? ' · ' . $loc : '') . '. Call, message or request a quote on ' . p('name') . '.', 0, 300),
            'robots' => $l['status'] === 'active' ? 'index, follow, max-image-preview:large' : 'noindex', 'image' => og_signed($l['name'], ($loc ?: 'Bookkeeper') . ' · on Book-Keeping.tax'),
            'crumbs' => array_values(array_filter([['Home', '/'], ['Find a bookkeeper', '/bookkeepers'], $l['state'] ? [Geo::stateName($l['state']), Geo::stateUrl($l['state'])] : null, $cityRow ? [$cityRow['name'], Geo::cityUrl($cityRow)] : null, [$l['name'], null]])),
            'jsonld' => [ld_listing($l)]],
    ]);
});

$router->post('/bookkeeper/{slug}/message', function (string $slug) {
    $l = Listings::find($slug);
    if (!$l || $l['status'] !== 'active') { abort(404); }
    if (!human_check() || !rate_limit('msg', 6, 3600)) { flash('Please wait a bit before sending another message.', 'bad'); redirect(Listings::url($l) . '#message'); }
    [$d, $err] = Leads::fromForm($_POST);
    if ($err || trim((string)$_POST['message']) === '') { flash($err ? implode(' ', $err) : 'Please write a message.', 'bad'); redirect(Listings::url($l) . '#message'); }
    Leads::message($d, $l);
    flash('Message sent to ' . $l['name'] . '. They\'ll reply by email' . ($d['phone'] ? ' or phone' : '') . '.');
    redirect(Listings::url($l));
});

$router->get('/go/{kind}/{id}', function (string $kind, string $id) {
    $l = Listings::get((int)$id);
    if (!$l || $l['status'] !== 'active') { abort(404); }
    if ($kind === 'phone' && $l['phone']) { if (!is_bot()) { Listings::track((int)$l['id'], 'phone'); } header('X-Robots-Tag: noindex'); redirect(phone_href($l['phone'])); }
    if ($kind === 'web' && $l['website'] && plan_rank($l['plan']) >= 1) {
        if (!is_bot()) { Listings::track((int)$l['id'], 'web'); }
        $u = $l['website'] . (str_contains($l['website'], '?') ? '&' : '?') . 'utm_source=book-keeping.tax&utm_medium=directory';
        header('X-Robots-Tag: noindex');
        redirect($u);
    }
    abort(404);
});

$router->get('/services', function () {
    render('site/services', ['seo' => ['title' => 'Bookkeeping Services', 'path' => '/services', 'description' => 'Explore bookkeeping services from monthly books and payroll to catch-up cleanups, QuickBooks help, tax prep and fractional CFO advisory. Compare specialists near you.',
        'crumbs' => [['Home', '/'], ['Services', null]]]]);
});

$router->get('/services/{key}', function (string $key) {
    $s = p('services.' . $key);
    if (!$s) { abort(404); }
    $listings = Listings::rank(DB::all("SELECT * FROM listings WHERE status = 'active' AND services LIKE ? LIMIT 200", ['%"' . $key . '"%']));
    $listings = array_slice($listings, 0, 20);
    render('site/service', ['key' => $key, 'name' => $s[0], 'intro' => Content::serviceIntro($key), 'listings' => $listings,
        'seo' => ['title' => $s[0] . ' Bookkeepers · Compare & Get Quotes', 'path' => '/services/' . $key, 'description' => mb_substr(Content::serviceIntro($key), 0, 155),
            'image' => og_signed($s[0], 'Compare specialists · free quotes'), 'crumbs' => [['Home', '/'], ['Services', '/services'], [$s[0], null]],
            'jsonld' => [['@context' => 'https://schema.org', '@type' => 'Service', 'serviceType' => $s[0], 'description' => $s[1], 'provider' => ['@id' => canon('/#org')], 'areaServed' => ['@type' => 'Country', 'name' => 'United States']]]]]);
});

$router->get('/remote-bookkeepers', function () {
    $rows = Listings::remote(null, null, 60);
    render('site/remote', ['listings' => $rows, 'seo' => ['title' => 'Remote & Virtual Bookkeepers (Nationwide)', 'path' => '/remote-bookkeepers',
        'description' => 'Compare remote and virtual bookkeepers who serve businesses in every state. Cloud bookkeeping, payroll and QuickBooks experts. Get free quotes.',
        'image' => og_signed('Remote & virtual bookkeepers', 'Serving businesses in every state'), 'crumbs' => [['Home', '/'], ['Remote bookkeepers', null]],
        'jsonld' => $rows ? [ld_itemlist($rows, 'Remote bookkeepers')] : []]]);
});

$router->get('/search', function () {
    $svc = isset($_GET['service']) && p('services.' . $_GET['service']) ? (string)$_GET['service'] : '';
    $loc = mb_substr(trim((string)($_GET['loc'] ?? '')), 0, 80);
    $q = $svc ? '?service=' . $svc : '';
    if (isset($_GET['lat'], $_GET['lon']) && is_numeric($_GET['lat']) && is_numeric($_GET['lon'])) {
        $lat = (float)$_GET['lat']; $lon = (float)$_GET['lon'];
        $c = DB::one('SELECT *, miles(?, ?, lat, lon) d FROM geo.cities WHERE lat BETWEEN ? AND ? AND lon BETWEEN ? AND ? ORDER BY d LIMIT 1', [$lat, $lon, $lat - .5, $lat + .5, $lon - .7, $lon + .7]);
        if ($c) { redirect(Geo::cityUrl($c) . $q); }
    }
    $place = Geo::resolve($loc);
    if ($place && $place['type'] === 'state') { redirect(Geo::stateUrl($place['state']['code']) . $q); }
    if ($place && $place['type'] === 'city') { redirect(Geo::cityUrl($place['city']) . $q); }
    $local = []; $remote = Listings::remote(null, $svc ?: null, 6); $msg = '';
    if ($place) {
        $near = Listings::near($place['lat'], $place['lon'], $place['state']['code'], $svc ?: null);
        $local = $near['local'];
    } elseif ($loc !== '') {
        $msg = 'We couldn\'t find "' . $loc . '". Try a city and state (like "Austin, TX") or a 5-digit ZIP code.';
    }
    $heading = $place ? 'Bookkeepers near ' . $loc . ($place['city'] ? ' (' . $place['city']['name'] . ', ' . $place['city']['state'] . ')' : '') : 'Search bookkeepers';
    render('site/search', ['svc' => $svc, 'loc' => $loc, 'place' => $place, 'local' => $local, 'remote' => $remote, 'msg' => $msg, 'heading' => $heading,
        'cityLink' => $place && $place['city'] ? Geo::cityUrl($place['city']) : null,
        'seo' => ['title' => $heading, 'robots' => 'noindex, follow', 'path' => '/search']]);
});

$quoteSeo = ['title' => 'Get Free Bookkeeping Quotes', 'path' => '/get-quotes', 'description' => 'Tell us what you need and we\'ll send your request to bookkeepers who serve your area. Free, fast and no obligation.',
    'crumbs' => [['Home', '/'], ['Get free quotes', null]]];
$router->get('/get-quotes', function () use ($quoteSeo) {
    render('site/quote', ['sent' => !empty($_GET['sent']), 'loc' => (string)($_GET['loc'] ?? ''), 'svc' => (string)($_GET['service'] ?? ''), 'backLink' => (string)($_SESSION['quote_back'] ?? '/bookkeepers'), 'seo' => $quoteSeo + ['robots' => !empty($_GET['sent']) ? 'noindex' : 'index, follow']]);
});
$router->post('/get-quotes', function () use ($quoteSeo) {
    if (!human_check()) { redirect('/get-quotes?sent=1'); }
    if (!rate_limit('quote', 5, 3600)) { render('site/quote', ['sent' => false, 'errors' => ['You\'ve sent several requests. Please try again later.'], 'loc' => '', 'svc' => '', 'seo' => $quoteSeo]); }
    [$d, $err] = Leads::fromForm($_POST);
    $loc = mb_substr(trim((string)($_POST['loc'] ?? '')), 0, 80);
    $place = Geo::resolve($loc);
    if (!$place) { $err['loc'] = 'Please enter your city and state or a ZIP code.'; }
    if ($place && $place['type'] === 'state') { $place['lat'] = null; }
    if ($err) { render('site/quote', ['sent' => false, 'errors' => array_values($err), 'loc' => $loc, 'svc' => (string)(($_POST['services'] ?? [''])[0] ?? ''), 'seo' => $quoteSeo]); }
    if ($place && empty($place['lat'])) { unset($place['lat']); }
    Leads::quote($d, $place);
    $_SESSION['quote_back'] = $place && !empty($place['city']) ? Geo::cityUrl($place['city']) : ($place ? Geo::stateUrl($place['state']['code']) : '/bookkeepers');
    redirect('/get-quotes?sent=1');
});

$router->get('/for-bookkeepers', function () {
    render('site/for_bookkeepers', ['seo' => ['title' => 'List Your Bookkeeping Practice Free · Get More Clients', 'path' => '/for-bookkeepers',
        'description' => 'Get found by businesses searching for a bookkeeper. Free listing, Featured and Premium placement, quote requests and your own branded website with client portal.',
        'image' => og_signed('Get found by businesses that need you', 'Free listing · Featured · Premium · Websites'), 'crumbs' => [['Home', '/'], ['For bookkeepers', null]]]]);
});
$router->get('/pricing', function () {
    $offers = [];
    foreach (p('plans') as $k => $pl) { $offers[] = ['@type' => 'Offer', 'name' => $pl['name'], 'price' => $pl['price'], 'priceCurrency' => 'USD', 'description' => $pl['blurb']]; }
    render('site/pricing', ['seo' => ['title' => 'Pricing for Bookkeepers', 'path' => '/pricing', 'description' => 'Free listing for every bookkeeper. Featured $' . plan('featured')['price'] . '/mo, Premium $' . plan('premium')['price'] . '/mo, Premium + Website $' . plan('website')['price'] . '/mo. Month to month.',
        'crumbs' => [['Home', '/'], ['For bookkeepers', '/for-bookkeepers'], ['Pricing', null]],
        'jsonld' => [['@context' => 'https://schema.org', '@type' => 'Product', 'name' => p('name') . ' listing', 'brand' => ['@type' => 'Brand', 'name' => p('name')], 'offers' => $offers]]]]);
});

$router->get('/guides', function () {
    render('site/guides', ['guides' => Guides::all(), 'seo' => ['title' => 'Bookkeeping Guides for Small Businesses', 'path' => '/guides', 'description' => 'Plain-English guides on hiring a bookkeeper: costs, what bookkeepers do, bookkeeper vs. accountant, catch-up bookkeeping and more.', 'crumbs' => [['Home', '/'], ['Guides', null]]]]);
});
$router->get('/guides/{slug}', function (string $slug) {
    $all = Guides::all();
    $g = $all[$slug] ?? null;
    if (!$g) { abort(404); }
    $more = array_slice(array_diff_key($all, [$slug => 1]), 0, 5, true);
    render('site/guide', ['g' => $g, 'more' => $more, 'seo' => ['title' => $g['title'], 'path' => '/guides/' . $slug, 'description' => $g['description'], 'type' => 'article',
        'image' => og_signed($g['title'], 'Guide · Book-Keeping.tax'), 'crumbs' => [['Home', '/'], ['Guides', '/guides'], [$g['title'], null]],
        'jsonld' => [['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $g['title'], 'description' => $g['description'], 'dateModified' => $g['updated'], 'datePublished' => $g['updated'],
            'author' => ['@type' => 'Organization', 'name' => p('name'), 'url' => canon('/')], 'publisher' => ['@id' => canon('/#org')], 'mainEntityOfPage' => canon('/guides/' . $slug), 'image' => og_signed($g['title'], 'Guide · Book-Keeping.tax')]]]]);
});

$static = [
    'about' => ['About Book-Keeping.tax', 'The directory built only for bookkeeping.', '<p>Book-Keeping.tax helps small businesses find the right bookkeeper and helps bookkeepers get found. We cover every state and every city in the U.S., with local and remote bookkeepers side by side.</p><p>For businesses, searching and requesting quotes is always free. For bookkeepers, a basic listing is free forever, with optional upgrades for more visibility, quote requests and a branded website with a client portal built on our platform.</p><h2>How listings work</h2><p>Bookkeepers create and manage their own listings. We verify claims of ownership and may mark listings as verified when we confirm business details. Paid placement determines order within an area but never hides free listings.</p><h2>Built by bookkeeping people</h2><p>The platform behind Book-Keeping.tax also powers bookkeeper websites, client portals and QuickBooks automations. See a <a href="' . e(p('sites.demo')) . '">live example</a>.</p>'],
    'privacy' => ['Privacy policy', 'Last updated December 14, 2026.', '<p>We collect what you give us (for example, your name, email and message when you request quotes or contact a bookkeeper) and basic technical data needed to run the site securely (such as IP address for spam prevention).</p><h2>How we use it</h2><ul><li>Quote requests are shared only with the bookkeepers we route them to (up to three) and our team.</li><li>Messages to a listing are sent to that bookkeeper.</li><li>Bookkeeper account data is used to run your listing and dashboard.</li></ul><p>We do not sell personal information. We use essential cookies to keep you signed in and to protect forms; we do not use advertising trackers.</p><h2>Your choices</h2><p>Bookkeepers can edit or remove their listing at any time. Anyone can ask us to delete their data by <a href="/contact">contacting us</a>.</p>'],
    'terms' => ['Terms of use', 'Last updated December 14, 2026.', '<p>Book-Keeping.tax is a directory. Listings are created by businesses, and we don\'t endorse, guarantee or employ any listed bookkeeper. Do your own diligence before hiring.</p><h2>For bookkeepers</h2><ul><li>You must own or be authorized to represent the business you list.</li><li>Information must be accurate and not misleading. Don\'t claim credentials you don\'t hold.</li><li>Paid plans are month to month and renew when you pay; downgrades take effect at the end of the paid period.</li><li>We may edit, hide or remove listings that break these terms.</li></ul><h2>For businesses</h2><p>Requesting quotes is free. You agree that we may share your request with bookkeepers who serve your area.</p><h2>Liability</h2><p>The service is provided as is. To the extent permitted by law, we are not liable for the services provided by listed businesses.</p>'],
];
foreach ($static as $slug => [$title, $lede, $body]) {
    $router->get('/' . $slug, function () use ($slug, $title, $lede, $body) {
        render('site/page', ['title' => $title, 'lede' => $lede, 'body' => $body, 'seo' => ['title' => $title, 'path' => '/' . $slug, 'description' => strip_tags($lede . ' ' . mb_substr(strip_tags($body), 0, 120)), 'crumbs' => [['Home', '/'], [$title, null]]]]);
    });
}

$router->get('/contact', function () { render('site/contact', ['seo' => ['title' => 'Contact', 'path' => '/contact', 'description' => 'Contact the Book-Keeping.tax team about listings, accounts or partnerships.']]); });
$router->post('/contact', function () {
    $seo = ['title' => 'Contact', 'path' => '/contact', 'robots' => 'noindex'];
    if (!human_check() || !rate_limit('contact', 5, 3600)) { render('site/contact', ['sent' => true, 'seo' => $seo]); }
    $email = trim((string)($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || trim((string)($_POST['message'] ?? '')) === '') { render('site/contact', ['error' => 'Please add your email and a message.', 'seo' => $seo]); }
    Mailer::notify('Contact: ' . mb_substr((string)$_POST['topic'], 0, 40) . ' from ' . mb_substr((string)$_POST['name'], 0, 60),
        '<p><b>' . e($_POST['name']) . '</b> &lt;' . e($email) . '&gt;</p><p>Topic: ' . e($_POST['topic']) . ($_POST['about'] ? ' · Listing: ' . e($_POST['about']) : '') . '</p><p>' . nl2br(e(mb_substr((string)$_POST['message'], 0, 4000))) . '</p>');
    render('site/contact', ['sent' => true, 'seo' => $seo]);
});

// ---------------------------------------------------------------- listing signup, verification, claims

$router->get('/list-your-practice', function () {
    $plan = isset($_GET['plan']) && p('plans.' . $_GET['plan']) ? (string)$_GET['plan'] : 'free';
    render('site/list', ['planWanted' => $plan, 'seo' => ['title' => 'List Your Bookkeeping Practice Free', 'path' => '/list-your-practice',
        'description' => 'Add your bookkeeping practice to Book-Keeping.tax for free. Get found by local businesses in your city and state. Live in minutes.', 'crumbs' => [['Home', '/'], ['For bookkeepers', '/for-bookkeepers'], ['List your practice', null]]]]);
});

$router->post('/list-your-practice', function () {
    $seo = ['title' => 'List Your Bookkeeping Practice Free', 'path' => '/list-your-practice', 'robots' => 'noindex'];
    if (!human_check()) { redirect('/'); }
    if (!rate_limit('signup', 5, 3600)) { flash('Too many signups from your network. Please try again later.', 'bad'); redirect('/list-your-practice'); }
    [$d, $err] = Listings::fromForm($_POST, false);
    $login = strtolower(trim((string)($_POST['login_email'] ?? '')));
    if (!filter_var($login, FILTER_VALIDATE_EMAIL)) { $err['login_email'] = 'Enter a valid email.'; }
    elseif (DB::val('SELECT 1 FROM users WHERE email = ? COLLATE NOCASE', [$login])) { $err['login_email'] = 'That email already has an account. Log in instead.'; }
    if ($e = Auth::strong((string)($_POST['password'] ?? ''))) { $err['password'] = $e; }
    if (empty($_POST['agree'])) { $err['agree'] = 'Please confirm you represent this business.'; }
    if ($err) { render('site/list', ['err' => $err, 'planWanted' => (string)($_POST['plan'] ?? 'free'), 'seo' => $seo]); }
    $token = Crypto::token(24);
    $uid = DB::insert('users', ['email' => $login, 'name' => $d['owner_name'] ?: $d['name'], 'password' => password_hash((string)$_POST['password'], PASSWORD_DEFAULT), 'role' => 'owner', 'token' => hash('sha256', $token), 'token_expires' => date('Y-m-d H:i:s', time() + 7 * 86400), 'created_at' => now()]);
    if (!$d['email']) { $d['email'] = $login; }
    $id = DB::insert('listings', $d + ['slug' => Listings::uniqueSlug($d['name'], (string)($d['city'] ?? '')), 'status' => 'pending', 'source' => 'signup', 'claimed' => 1, 'user_id' => $uid, 'created_at' => now(), 'updated_at' => now()]);
    Auth::login(DB::one('SELECT * FROM users WHERE id = ?', [$uid]));
    Auth::log('signup', $d['name']);
    Mailer::send($login, 'Confirm your email to publish your listing', '<p>Welcome to ' . e(p('name')) . '!</p><p>Confirm your email to publish <b>' . e($d['name']) . '</b>.</p>' . Mailer::button(canon('/verify/' . $token), 'Confirm and publish') . '<p class="muted">This link expires in 7 days.</p>');
    Mailer::notify('New listing: ' . $d['name'], '<p>' . e($d['name']) . ' · ' . e(trim(($d['city'] ?? '') . ', ' . ($d['state'] ?? ''), ', ')) . ' · ' . e($login) . '</p>' . Mailer::button(canon('/admin/listings/' . $id), 'Review'));
    $plan = (string)($_POST['plan'] ?? 'free');
    render('auth/notice', ['title' => 'Check your email', 'icon' => 'mail', 'text' => 'We sent a confirmation link to <b>' . e($login) . '</b>. Click it to publish your listing.' . ($plan !== 'free' && p('plans.' . $plan) ? ' Then activate <b>' . e(plan($plan)['name']) . '</b> from your dashboard.' : ''),
        'cta' => ['Go to my dashboard', $plan !== 'free' && p('plans.' . $plan) ? '/account/upgrade/' . $plan : '/account'], 'seo' => $seo]);
});

$router->get('/verify/{token}', function (string $token) {
    $u = DB::one('SELECT * FROM users WHERE token = ? AND token_expires > ?', [hash('sha256', $token), now()]);
    if (!$u) { render('auth/notice', ['title' => 'That link has expired', 'icon' => 'clock', 'text' => 'Log in and we\'ll send a fresh confirmation link.', 'cta' => ['Log in', '/login'], 'seo' => ['title' => 'Link expired', 'robots' => 'noindex']]); }
    DB::run('UPDATE users SET verified_at = ?, token = NULL, token_expires = NULL WHERE id = ?', [now(), $u['id']]);
    $auto = setting('auto_approve', '1') === '1';
    foreach (DB::all("SELECT * FROM listings WHERE user_id = ? AND status = 'pending'", [$u['id']]) as $l) {
        if ($auto) { DB::update('listings', (int)$l['id'], ['status' => 'active', 'updated_at' => now()]); Seo::indexNow([canon(Listings::url($l))]); }
    }
    Auth::login($u);
    flash($auto ? 'Email confirmed. Your listing is live!' : 'Email confirmed. Your listing will go live after a quick review.');
    redirect('/account');
});

$router->get('/claim/{slug}', function (string $slug) {
    $l = Listings::find($slug);
    if (!$l || $l['claimed'] || $l['status'] === 'hidden') { abort(404); }
    render('site/claim', ['l' => $l, 'me' => Auth::user(), 'seo' => ['title' => 'Claim ' . $l['name'], 'robots' => 'noindex', 'path' => '/claim/' . $slug]]);
});
$router->post('/claim/{slug}', function (string $slug) {
    $l = Listings::find($slug);
    if (!$l || $l['claimed']) { abort(404); }
    $seo = ['title' => 'Claim ' . $l['name'], 'robots' => 'noindex'];
    if (!human_check() || !rate_limit('claim', 5, 3600)) { redirect(Listings::url($l)); }
    $me = Auth::user();
    if (!$me) {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { render('site/claim', ['l' => $l, 'me' => null, 'error' => 'Enter a valid email.', 'seo' => $seo]); }
        if (DB::val('SELECT 1 FROM users WHERE email = ? COLLATE NOCASE', [$email])) { render('site/claim', ['l' => $l, 'me' => null, 'error' => 'That email already has an account. Log in first, then claim.', 'seo' => $seo]); }
        if ($e = Auth::strong((string)($_POST['password'] ?? ''))) { render('site/claim', ['l' => $l, 'me' => null, 'error' => $e, 'seo' => $seo]); }
        $token = Crypto::token(24);
        $uid = DB::insert('users', ['email' => $email, 'name' => mb_substr(trim((string)$_POST['name']), 0, 100), 'password' => password_hash((string)$_POST['password'], PASSWORD_DEFAULT), 'role' => 'owner', 'token' => hash('sha256', $token), 'token_expires' => date('Y-m-d H:i:s', time() + 7 * 86400), 'created_at' => now()]);
        $me = DB::one('SELECT * FROM users WHERE id = ?', [$uid]);
        Auth::login($me);
        Mailer::send($email, 'Confirm your email', '<p>Confirm your email to finish claiming <b>' . e($l['name']) . '</b>.</p>' . Mailer::button(canon('/verify/' . $token), 'Confirm email'));
    }
    $cid = DB::insert('claims', ['listing_id' => (int)$l['id'], 'user_id' => (int)$me['id'], 'note' => mb_substr(trim((string)($_POST['note'] ?? '')), 0, 1000), 'created_at' => now()]);
    Auth::log('claim', $l['name']);
    Mailer::notify('Claim request: ' . $l['name'], '<p>' . e($me['email']) . ' wants to claim ' . e($l['name']) . ' (' . e($l['email']) . ').</p><p>' . nl2br(e($_POST['note'] ?? '')) . '</p>' . Mailer::button(canon('/admin/claims'), 'Review claims'));
    render('auth/notice', ['title' => 'Claim received', 'icon' => 'shield', 'text' => 'We\'ll verify your claim for <b>' . e($l['name']) . '</b> within one business day and email you when it\'s approved.', 'cta' => ['Go to my dashboard', '/account'], 'seo' => $seo]);
});

// ---------------------------------------------------------------- auth

$router->get('/login', function () { if (Auth::user()) { redirect('/account'); } render('auth/login', ['seo' => ['title' => 'Log in', 'robots' => 'noindex', 'path' => '/login']]); });
$router->post('/login', function () {
    if (!rate_limit('login', 8, 900)) { render('auth/login', ['error' => 'Too many attempts. Try again in 15 minutes.', 'seo' => ['title' => 'Log in', 'robots' => 'noindex']]); }
    $u = Auth::attempt((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''));
    if (!$u) { render('auth/login', ['error' => 'That email and password don\'t match.', 'seo' => ['title' => 'Log in', 'robots' => 'noindex']]); }
    $to = $_SESSION['after_login'] ?? ($u['role'] === 'admin' ? '/admin' : '/account');
    unset($_SESSION['after_login']);
    redirect(str_starts_with($to, '/') && !str_starts_with($to, '//') ? $to : '/account');
});
$router->post('/logout', function () { Auth::logout(); redirect('/'); });

$router->get('/forgot', function () { render('auth/forgot', ['seo' => ['title' => 'Reset password', 'robots' => 'noindex']]); });
$router->post('/forgot', function () {
    if (rate_limit('forgot', 5, 3600)) {
        $u = DB::one('SELECT * FROM users WHERE email = ? COLLATE NOCASE', [trim((string)($_POST['email'] ?? ''))]);
        if ($u) {
            $t = Crypto::token(24);
            DB::update('users', (int)$u['id'], ['token' => hash('sha256', $t), 'token_expires' => date('Y-m-d H:i:s', time() + 3600)]);
            Mailer::send($u['email'], 'Reset your password', '<p>Use this link to choose a new password. It expires in one hour.</p>' . Mailer::button(canon('/reset/' . $t), 'Choose a new password') . '<p>If you didn\'t ask for this, ignore this email.</p>');
        }
    }
    render('auth/forgot', ['sent' => true, 'seo' => ['title' => 'Reset password', 'robots' => 'noindex']]);
});
$router->get('/reset/{t}', function (string $t) {
    if (!DB::val('SELECT 1 FROM users WHERE token = ? AND token_expires > ?', [hash('sha256', $t), now()])) { render('auth/notice', ['title' => 'That link has expired', 'icon' => 'clock', 'text' => 'Request a new reset link.', 'cta' => ['Reset password', '/forgot'], 'seo' => ['title' => 'Expired', 'robots' => 'noindex']]); }
    render('auth/reset', ['seo' => ['title' => 'New password', 'robots' => 'noindex']]);
});
$router->post('/reset/{t}', function (string $t) {
    $u = DB::one('SELECT * FROM users WHERE token = ? AND token_expires > ?', [hash('sha256', $t), now()]);
    if (!$u) { redirect('/forgot'); }
    if ($e = Auth::strong((string)($_POST['password'] ?? ''))) { render('auth/reset', ['error' => $e, 'seo' => ['title' => 'New password', 'robots' => 'noindex']]); }
    DB::update('users', (int)$u['id'], ['password' => password_hash((string)$_POST['password'], PASSWORD_DEFAULT), 'token' => null, 'token_expires' => null, 'verified_at' => $u['verified_at'] ?: now()]);
    Auth::login($u);
    flash('Password updated.');
    redirect('/account');
});

$router->get('/setup', function () {
    if (DB::val("SELECT 1 FROM users WHERE role = 'admin'")) { redirect('/login'); }
    render('auth/setup', ['seo' => ['title' => 'Setup', 'robots' => 'noindex']]);
});
$router->post('/setup', function () {
    if (DB::val("SELECT 1 FROM users WHERE role = 'admin'")) { redirect('/login'); }
    $seo = ['title' => 'Setup', 'robots' => 'noindex'];
    if (!rate_limit('setup', 6, 3600)) { render('auth/setup', ['error' => 'Too many attempts.', 'seo' => $seo]); }
    if (!cfg('setup_token') || !hash_equals((string)cfg('setup_token'), trim((string)($_POST['code'] ?? '')))) { render('auth/setup', ['error' => 'That setup code isn\'t right.', 'seo' => $seo]); }
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { render('auth/setup', ['error' => 'Enter a valid email.', 'seo' => $seo]); }
    if ($e = Auth::strong((string)($_POST['password'] ?? ''))) { render('auth/setup', ['error' => $e, 'seo' => $seo]); }
    $existing = DB::one('SELECT * FROM users WHERE email = ? COLLATE NOCASE', [$email]);
    if ($existing) { DB::update('users', (int)$existing['id'], ['role' => 'admin', 'password' => password_hash((string)$_POST['password'], PASSWORD_DEFAULT), 'verified_at' => now()]); $uid = (int)$existing['id']; }
    else { $uid = DB::insert('users', ['email' => $email, 'name' => mb_substr(trim((string)$_POST['name']), 0, 100), 'password' => password_hash((string)$_POST['password'], PASSWORD_DEFAULT), 'role' => 'admin', 'verified_at' => now(), 'created_at' => now()]); }
    if (!setting('notify_email')) { set_setting('notify_email', $email); }
    Auth::login(DB::one('SELECT * FROM users WHERE id = ?', [$uid]));
    redirect('/admin');
});

// ---------------------------------------------------------------- APIs, media, SEO files

$router->get('/api/places', function () { header('Cache-Control: public, max-age=86400'); json_out(Geo::suggest((string)($_GET['q'] ?? ''))); });

$router->get('/og/{sig}', function (string $sig) {
    $t = (string)($_GET['t'] ?? ''); $s = (string)($_GET['s'] ?? '');
    if (!hash_equals(substr(hash_hmac('sha256', $t . '|' . $s, (string)cfg('app_key', 'k')), 0, 12), $sig)) { abort(404); }
    OgImage::serve($t, $s);
});

$router->get('/media/logo/{file}', function (string $file) {
    $f = STORAGE . '/uploads/logos/' . basename($file);
    if (!preg_match('/^[a-f0-9]{20}\.png$/', $file) || !is_file($f)) { abort(404); }
    header('Content-Type: image/png'); header('Cache-Control: public, max-age=2592000'); header('Content-Length: ' . filesize($f));
    readfile($f); exit;
});

foreach (['favicon.ico' => 'image/x-icon', 'favicon.svg' => 'image/svg+xml', 'favicon-32.png' => 'image/png', 'apple-touch-icon.png' => 'image/png', 'icon-192.png' => 'image/png', 'icon-512.png' => 'image/png', 'logo-512.png' => 'image/png', 'og-image.jpg' => 'image/jpeg', 'og-square.jpg' => 'image/jpeg'] as $file => $type) {
    $router->get('/' . $file, function () use ($file, $type) {
        $f = ROOT . '/brand/' . $file;
        if (!is_file($f)) { abort(404); }
        header('Content-Type: ' . $type); header('Cache-Control: public, max-age=604800'); header('Content-Length: ' . filesize($f));
        readfile($f); exit;
    });
}

$router->get('/site.webmanifest', function () {
    header('Content-Type: application/manifest+json');
    echo json_encode(['name' => p('name'), 'short_name' => 'Book-Keeping', 'start_url' => '/', 'display' => 'standalone', 'background_color' => '#ffffff', 'theme_color' => '#036E9A',
        'icons' => [['src' => '/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'], ['src' => '/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable']]], JSON_UNESCAPED_SLASHES);
    exit;
});

$router->get('/robots.txt', function () {
    header('Content-Type: text/plain');
    if (p('staging')) { echo "User-agent: *\nDisallow: /\n"; exit; }
    echo "User-agent: *\nAllow: /\nDisallow: /account\nDisallow: /admin\nDisallow: /go/\nDisallow: /search\nDisallow: /claim/\nDisallow: /api/\nDisallow: /*?service=\n\nSitemap: " . canon('/sitemap.xml') . "\n";
    exit;
});

$router->get('/sitemap.xml', function () { Seo::sitemapIndex(); });
$router->get('/sitemaps/{name}', function (string $name) { Seo::sitemap(preg_replace('/\.xml$/', '', $name)); });
$router->get('/llms.txt', function () { Seo::llms(); });

$router->get('/oauth/quickbooks', function () {
    // Relay for bookkeeper websites: Intuit allows a fixed list of redirect URIs, so every site uses this one and we hand the code back to the right site.
    $state = (string)($_GET['state'] ?? '');
    [$payload, $mac] = array_pad(explode('.', $state, 2), 2, '');
    $key = (string)cfg('platform_key');
    $data = json_decode((string)base64_decode(strtr($payload, '-_', '+/')), true);
    if (!$key || !$mac || !hash_equals(hash_hmac('sha256', $payload, $key), $mac) || !is_array($data) || empty($data['h'])) { abort(403, 'This QuickBooks sign-in link is invalid or expired.'); }
    $host = strtolower((string)$data['h']);
    if (!preg_match('/^[a-z0-9.-]+$/', $host) || !Sites::knownHost($host) || (int)($data['t'] ?? 0) < time() - 3600) { abort(403, 'Unknown website.'); }
    $q = http_build_query(array_filter(['code' => $_GET['code'] ?? null, 'state' => $state, 'realmId' => $_GET['realmId'] ?? null, 'error' => $_GET['error'] ?? null]));
    redirect('https://' . $host . '/admin/quickbooks/callback?' . $q);
});

$router->get('/cron', function () {
    if (!cfg('cron_key') || !hash_equals((string)cfg('cron_key'), (string)($_GET['key'] ?? ''))) { abort(404); }
    header('Content-Type: text/plain');
    echo Cron::run();
    exit;
});

$router->get('/{key}.txt', function (string $key) {
    if ($key !== setting('indexnow_key')) { abort(404); }
    header('Content-Type: text/plain'); echo $key; exit;
});
