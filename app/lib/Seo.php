<?php
declare(strict_types=1);

/** Sitemaps, llms.txt and IndexNow pings. */
final class Seo
{
    private static function xml(array $urls): never
    {
        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as [$loc, $mod]) { echo '<url><loc>' . e(canon($loc)) . '</loc>' . ($mod ? '<lastmod>' . e(date('Y-m-d', strtotime($mod))) . '</lastmod>' : '') . "</url>\n"; }
        echo '</urlset>';
        exit;
    }

    public static function sitemapIndex(): never
    {
        header('Content-Type: application/xml; charset=utf-8');
        $last = (string)(DB::val('SELECT MAX(updated_at) FROM listings') ?: date('Y-m-d'));
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (['pages', 'states', 'cities', 'listings'] as $n) { echo '<sitemap><loc>' . e(canon('/sitemaps/' . $n . '.xml')) . '</loc><lastmod>' . date('Y-m-d', strtotime($last)) . "</lastmod></sitemap>\n"; }
        echo '</sitemapindex>';
        exit;
    }

    public static function sitemap(string $name): never
    {
        $today = date('Y-m-d');
        switch ($name) {
            case 'pages':
                $u = [['/', $today], ['/bookkeepers', $today], ['/services', null], ['/remote-bookkeepers', $today], ['/guides', null], ['/get-quotes', null], ['/for-bookkeepers', null], ['/pricing', null], ['/list-your-practice', null], ['/about', null], ['/contact', null], ['/privacy', null], ['/terms', null]];
                foreach (array_keys(p('services')) as $k) { $u[] = ['/services/' . $k, null]; }
                foreach (Guides::all() as $slug => $g) { $u[] = ['/guides/' . $slug, $g['updated']]; }
                self::xml($u);
            case 'states':
                self::xml(array_map(fn($s) => ['/bookkeepers/' . $s['slug'], null], Geo::states()));
            case 'cities':
                $with = array_column(DB::all("SELECT DISTINCT city_id FROM listings WHERE status = 'active' AND city_id IS NOT NULL"), 'city_id');
                $rows = DB::all('SELECT c.id, c.slug, s.slug AS sslug FROM geo.cities c JOIN geo.states s ON s.code = c.state WHERE c.zips >= 3' . ($with ? ' OR c.id IN (' . implode(',', array_map('intval', $with)) . ')' : '') . ' ORDER BY c.zips DESC');
                self::xml(array_map(fn($c) => ['/bookkeepers/' . $c['sslug'] . '/' . $c['slug'], null], $rows));
            case 'listings':
                self::xml(array_map(fn($l) => ['/bookkeeper/' . $l['slug'], $l['updated_at']], DB::all("SELECT slug, updated_at FROM listings WHERE status = 'active' ORDER BY id")));
        }
        abort(404);
    }

    public static function llms(): never
    {
        header('Content-Type: text/plain; charset=utf-8');
        $n = Listings::total();
        echo "# " . p('name') . "\n\n> " . p('description') . "\n\n";
        echo "Book-Keeping.tax is a U.S. directory of bookkeepers. Pages are organized by state (/bookkeepers/{state}) and city (/bookkeepers/{state}/{city}), with " . number_format($n) . " active listings. Each listing (/bookkeeper/{slug}) shows services, service area, certifications and contact options. Businesses can request free quotes at /get-quotes.\n\n";
        echo "## Key pages\n- [Find a bookkeeper by state](" . canon('/bookkeepers') . ")\n- [Remote bookkeepers](" . canon('/remote-bookkeepers') . ")\n- [Bookkeeping services](" . canon('/services') . ")\n- [Get free quotes](" . canon('/get-quotes') . ")\n- [For bookkeepers: list free](" . canon('/for-bookkeepers') . ")\n\n## Guides\n";
        foreach (Guides::all() as $slug => $g) { echo "- [" . $g['title'] . "](" . canon('/guides/' . $slug) . "): " . $g['description'] . "\n"; }
        echo "\n## Services\n";
        foreach (p('services') as $k => $s) { echo "- [" . $s[0] . "](" . canon('/services/' . $k) . "): " . $s[1] . "\n"; }
        exit;
    }

    /** Tell Bing/Yandex (IndexNow) about new or changed URLs. Best effort; never blocks the request for long. */
    public static function indexNow(array $urls): void
    {
        if (p('staging') || !$urls || !function_exists('curl_init')) { return; }
        $key = setting('indexnow_key');
        if (!$key) { $key = bin2hex(random_bytes(16)); set_setting('indexnow_key', $key); }
        $ch = curl_init('https://api.indexnow.org/indexnow');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3, CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['host' => p('domain'), 'key' => $key, 'keyLocation' => canon('/' . $key . '.txt'), 'urlList' => array_values($urls)])]);
        @curl_exec($ch);
        storage_log('indexnow.log', curl_getinfo($ch, CURLINFO_HTTP_CODE) . ' ' . implode(' ', $urls));
        curl_close($ch);
    }
}
