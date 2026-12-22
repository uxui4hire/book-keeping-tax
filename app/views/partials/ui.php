<?php
// Shared UI pieces. Included once by views that need them.


function ui_card(array $l, array $o = []): string
{
    $rank = plan_rank($l['plan']);
    $where = $l['service_area'] === 'nationwide' ? 'Remote · serves clients nationwide'
        : trim(($l['city'] ?? '') . ', ' . ($l['state'] ?? ''), ', ') . ($l['service_area'] === 'state' ? ' · statewide' : '');
    $dist = isset($l['dist']) && $l['dist'] !== null && $l['service_area'] === 'local' ? ' · ' . ($l['dist'] < 1 ? 'nearby' : round((float)$l['dist']) . ' mi away') : '';
    $svcs = array_slice($l['services_list'], 0, 4);
    $h = '<article class="lc tier-' . $rank . ' rv"' . (!empty($o['itemprop']) ? ' itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem"' : '') . '>';
    $h .= '<div>' . listing_logo($l, 60) . '</div><div>';
    $h .= '<div class="badges" style="margin-bottom:6px">' . badge_for($l) . '</div>';
    $h .= '<h3><a href="' . e(Listings::url($l)) . '">' . e($l['name']) . '</a></h3>';
    $h .= '<div class="meta"><span>' . icon('pin', 15) . e($where . $dist) . '</span>' . ($l['founded'] ? '<span>' . icon('clock', 15) . 'Since ' . e($l['founded']) . '</span>' : '') . '</div>';
    if ($l['short']) { $h .= '<p>' . e($l['short']) . '</p>'; }
    if ($svcs) { $h .= '<div class="chips">' . implode('', array_map(fn($s) => '<span class="chip">' . e(service_name($s)) . '</span>', $svcs)) . (count($l['services_list']) > 4 ? '<span class="chip">+' . (count($l['services_list']) - 4) . ' more</span>' : '') . '</div>'; }
    $h .= '</div><div class="acts">';
    if ($l['phone']) { $h .= '<a class="btn btn-blue btn-sm" href="/go/phone/' . (int)$l['id'] . '" rel="nofollow">' . icon('phone', 16) . ' Call</a>'; }
    if ($rank >= 1 && $l['website']) { $h .= '<a class="btn btn-ghost btn-sm" href="/go/web/' . (int)$l['id'] . '" rel="nofollow noopener" target="_blank">' . icon('globe', 16) . ' Website</a>'; }
    $h .= '<a class="btn btn-ghost btn-sm" href="' . e(Listings::url($l)) . '">View profile</a>';
    return $h . '</div></article>';
}

function ui_search(string $svc = '', string $loc = '', bool $big = true): string
{
    $h = '<form class="search" action="/search" method="get" role="search">';
    $h .= '<div class="f">' . icon('book', 20) . '<label for="s-svc">Service</label><select id="s-svc" name="service"><option value="">Any service</option>';
    foreach (p('services') as $k => $s) { $h .= '<option value="' . e($k) . '"' . ($k === $svc ? ' selected' : '') . '>' . e($s[0]) . '</option>'; }
    $h .= '</select></div>';
    $h .= '<div class="f">' . icon('pin', 20) . '<label for="s-loc">Location</label><input id="s-loc" name="loc" type="text" data-ac placeholder="City, state or ZIP" value="' . e($loc) . '" required autocomplete="off" enterkeyhint="search"><button class="locate" type="button" data-geo aria-label="Use my location" title="Use my location">' . icon('target', 18) . '</button></div>';
    $h .= '<button class="btn btn-blue' . ($big ? ' btn-lg' : '') . '" type="submit">' . icon('search', 18) . ' Search</button></form>';
    return $h;
}

function ui_crumbs(array $c): string
{
    $out = [];
    foreach ($c as [$name, $href]) { $out[] = $href ? '<a href="' . e($href) . '">' . e($name) . '</a>' : '<span aria-current="page" style="margin:0;opacity:1">' . e($name) . '</span>'; }
    return '<nav class="crumbs" aria-label="Breadcrumb">' . implode('<span>/</span>', $out) . '</nav>';
}

function ui_faq(array $faqs): string
{
    $h = '<div class="faq">';
    foreach ($faqs as [$q, $a]) { $h .= '<details><summary>' . e($q) . '</summary><div>' . $a . '</div></details>'; }
    return $h . '</div>';
}

function faq_ld(array $faqs): array
{
    return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f[1])]], $faqs)];
}

function ui_quote(string $loc = '', string $svc = '', string $title = 'Get free quotes'): string
{
    $h = '<div class="card" id="quote"><h3 style="margin-bottom:4px">' . e($title) . '</h3><p class="muted small" style="margin-bottom:14px">Tell us what you need. We\'ll send it to bookkeepers who serve your area. Free, no obligation.</p>';
    $h .= '<form class="form" method="post" action="/get-quotes">' . csrf_field() . human_fields();
    $h .= '<div class="field"><label for="q-loc">Your city or ZIP</label><input id="q-loc" name="loc" data-ac value="' . e($loc) . '" required placeholder="City, ST or ZIP"></div>';
    $h .= '<div class="field"><label for="q-svc">What do you need?</label><select id="q-svc" name="services[]">';
    foreach (p('services') as $k => $s) { $h .= '<option value="' . e($k) . '"' . ($k === ($svc ?: 'monthly-bookkeeping') ? ' selected' : '') . '>' . e($s[0]) . '</option>'; }
    $h .= '</select></div><div class="row2"><div class="field"><label for="q-name">Name</label><input id="q-name" name="name" required autocomplete="name"></div>';
    $h .= '<div class="field"><label for="q-email">Email</label><input id="q-email" type="email" name="email" required autocomplete="email"></div></div>';
    $h .= '<div class="row2"><div class="field"><label for="q-phone">Phone <small>(optional)</small></label><input id="q-phone" type="tel" name="phone" autocomplete="tel"></div>';
    $h .= '<div class="field"><label for="q-size">Business size</label><select id="q-size" name="size"><option>Just me</option><option>2–5 people</option><option>6–20 people</option><option>21–50 people</option><option>50+ people</option></select></div></div>';
    $h .= '<div class="field"><label for="q-msg">Anything else? <small>(optional)</small></label><textarea id="q-msg" name="message" rows="3" placeholder="e.g. 6 months behind, use QuickBooks Online, need payroll for 4 employees"></textarea></div>';
    $h .= '<button class="btn btn-green btn-block" type="submit">Send my request ' . icon('arrow', 16) . '</button></form></div>';
    return $h;
}

function ui_services(?array $only = null, string $base = '/services/'): string
{
    $icons = ['monthly-bookkeeping' => 'book', 'catch-up-bookkeeping' => 'clock', 'payroll' => 'user', 'accounts-payable-receivable' => 'dollar', 'quickbooks' => 'chart', 'xero' => 'chart', 'tax-preparation' => 'shield',
        'sales-tax' => 'dollar', 'financial-statements' => 'chart', 'cfo-advisory' => 'spark', 'loan-ready-financials' => 'building', 'nonprofit' => 'star', 'construction' => 'building', 'restaurant' => 'star', 'real-estate' => 'building', 'ecommerce' => 'globe', 'medical-dental' => 'shield'];
    $h = '<div class="grid g3">';
    foreach (p('services') as $k => [$n, $d]) {
        if ($only && !in_array($k, $only, true)) { continue; }
        $h .= '<a class="svc rv" href="' . e($base . $k) . '"><span class="dot">' . icon($icons[$k] ?? 'book', 20) . '</span><span><b>' . e($n) . '</b><span>' . e($d) . '</span></span></a>';
    }
    return $h . '</div>';
}

function ui_plans(?string $current = null, bool $forUpgrade = false): string
{
    $h = '<div class="plans">';
    foreach (p('plans') as $k => $pl) {
        $h .= '<div class="plan' . (!empty($pl['popular']) ? ' pop' : '') . ' rv">' . (!empty($pl['popular']) ? '<span class="tag">Most popular</span>' : '');
        $h .= '<h3>' . e($pl['name']) . '</h3><p class="muted small" style="margin:0">' . e($pl['blurb']) . '</p>';
        $h .= '<div class="price">' . ($pl['price'] ? '$' . $pl['price'] . '<small>/month</small>' : 'Free') . '</div><ul>';
        foreach ($pl['features'] as $f) { $h .= '<li>' . icon('check', 17) . '<span>' . e($f) . '</span></li>'; }
        $h .= '</ul>';
        if ($forUpgrade) {
            $h .= $current === $k ? '<span class="btn btn-ghost btn-block" aria-disabled="true">Current plan</span>'
                : ($pl['price'] ? '<a class="btn ' . (!empty($pl['popular']) ? 'btn-green' : 'btn-blue') . ' btn-block" href="/account/upgrade/' . $k . '">Choose ' . e($pl['name']) . '</a>' : '');
        } else {
            $h .= '<a class="btn ' . (!empty($pl['popular']) ? 'btn-green' : ($pl['price'] ? 'btn-blue' : 'btn-ghost')) . ' btn-block" href="/list-your-practice' . ($pl['price'] ? '?plan=' . $k : '') . '">' . ($pl['price'] ? 'Start with ' . e($pl['name']) : 'List free') . '</a>';
        }
        $h .= '</div>';
    }
    return $h . '</div>';
}
