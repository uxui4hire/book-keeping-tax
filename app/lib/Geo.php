<?php
declare(strict_types=1);

/** States, cities and ZIP lookups (data/geo.sqlite). */
final class Geo
{
    public static function states(): array
    {
        static $s = null;
        return $s ??= DB::all('SELECT code, name, slug FROM geo.states ORDER BY name');
    }

    public static function state(string $codeOrSlug): ?array
    {
        foreach (self::states() as $s) {
            if (strcasecmp($s['code'], $codeOrSlug) === 0 || $s['slug'] === strtolower($codeOrSlug)) { return $s; }
        }
        return null;
    }

    public static function stateName(?string $code): string { return $code ? (self::state($code)['name'] ?? $code) : ''; }

    public static function city(string $state, string $slug): ?array
    {
        return DB::one('SELECT * FROM geo.cities WHERE state = ? AND slug = ?', [$state, $slug]);
    }

    public static function cityById(?int $id): ?array { return $id ? DB::one('SELECT * FROM geo.cities WHERE id = ?', [$id]) : null; }

    /** Largest cities in a state (ZIP count is the size proxy). */
    public static function topCities(string $state, int $n = 24): array
    {
        return DB::all('SELECT * FROM geo.cities WHERE state = ? ORDER BY zips DESC, name LIMIT ' . (int)$n, [$state]);
    }

    public static function citiesAZ(string $state): array
    {
        return DB::all('SELECT id, name, slug, zips FROM geo.cities WHERE state = ? ORDER BY name', [$state]);
    }

    public static function nearby(array $city, int $n = 12, float $maxMiles = 60): array
    {
        $d = $maxMiles / 69;
        $rows = DB::all('SELECT *, miles(?, ?, lat, lon) AS dist FROM geo.cities WHERE lat BETWEEN ? AND ? AND lon BETWEEN ? AND ? AND id <> ? ORDER BY zips DESC LIMIT 400',
            [$city['lat'], $city['lon'], $city['lat'] - $d, $city['lat'] + $d, $city['lon'] - $d * 1.4, $city['lon'] + $d * 1.4, $city['id']]);
        $rows = array_filter($rows, fn($r) => $r['dist'] <= $maxMiles);
        usort($rows, fn($a, $b) => ($b['zips'] <=> $a['zips']) ?: ($a['dist'] <=> $b['dist']));
        $rows = array_slice($rows, 0, $n);
        usort($rows, fn($a, $b) => $a['dist'] <=> $b['dist']);
        return $rows;
    }

    public static function popular(int $n = 36): array
    {
        return DB::all('SELECT * FROM geo.cities ORDER BY zips DESC LIMIT ' . (int)$n);
    }

    public static function cityUrl(array $c): string
    {
        $s = self::state($c['state']);
        return '/bookkeepers/' . $s['slug'] . '/' . $c['slug'];
    }

    public static function stateUrl(string $code): string { return '/bookkeepers/' . (self::state($code)['slug'] ?? strtolower($code)); }

    /** City pages are indexed when they have a listing nearby or are a sizable city; small empty towns stay noindex until they do. */
    public static function indexable(array $city, int $listingCount): bool { return $listingCount > 0 || (int)$city['zips'] >= 3; }

    /**
     * Turn "Charleston, SC", "29401", "charleston sc" or "South Carolina" into a place.
     * @return array{type:string, city?:array, state?:array, lat?:float, lon?:float}|null
     */
    public static function resolve(string $q): ?array
    {
        $q = trim($q);
        if ($q === '') { return null; }
        if (preg_match('/^\d{5}$/', $q)) {
            $z = DB::one('SELECT * FROM geo.zips WHERE zip = ?', [$q]);
            if (!$z) { return null; }
            $c = DB::one('SELECT * FROM geo.cities WHERE state = ? AND name = ? COLLATE NOCASE', [$z['state'], $z['city']]);
            return ['type' => 'zip', 'zip' => $q, 'city' => $c, 'state' => self::state($z['state']), 'lat' => (float)$z['lat'], 'lon' => (float)$z['lon']];
        }
        if ($s = self::state($q) ?? self::stateByName($q)) { return ['type' => 'state', 'state' => $s]; }
        if (preg_match('/^(.+?)[,\s]+([A-Za-z]{2}|[A-Za-z ]{4,})$/', $q, $m) && ($s = self::state(trim($m[2])) ?? self::stateByName(trim($m[2])))) {
            $c = null;
            foreach (self::cityVariants($m[1]) as $v) {
                $c = DB::one('SELECT * FROM geo.cities WHERE state = ? AND (slug = ? OR name = ? COLLATE NOCASE)', [$s['code'], slugify($v), $v]);
                if ($c) { break; }
            }
            if ($c) { return ['type' => 'city', 'city' => $c, 'state' => $s, 'lat' => (float)$c['lat'], 'lon' => (float)$c['lon']]; }
        }
        $c = DB::one('SELECT * FROM geo.cities WHERE slug = ? ORDER BY zips DESC LIMIT 1', [slugify($q)]);
        return $c ? ['type' => 'city', 'city' => $c, 'state' => self::state($c['state']), 'lat' => (float)$c['lat'], 'lon' => (float)$c['lon']] : null;
    }

    /** Spellings to try for a typed city: "St Louis" → "Saint Louis", "Mt Juliet" → "Mount Juliet", "Ft Myers" → "Fort Myers". */
    public static function cityVariants(string $name): array
    {
        $n = trim((string)preg_replace('/^[A-Z]{2}\s*-\s*/', '', trim($name)));
        $n = (string)preg_replace('/\s+/', ' ', str_replace('.', '. ', $n));
        $n = trim((string)preg_replace('/\s+/', ' ', $n));
        $out = [$n];
        $rules = ['/^St\.? /i' => 'Saint ', '/^Ste\.? /i' => 'Sainte ', '/^Mt\.? /i' => 'Mount ', '/^Ft\.? /i' => 'Fort ', '/ Hts\.?$/i' => ' Heights',
            '/ Spgs\.?$/i' => ' Springs', '/ Brk$/i' => ' Brook', '/ Vlg$/i' => ' Village', '/ Twp$/i' => ' Township', '/^N\.? /i' => 'North ', '/^S\.? /i' => 'South ',
            '/^E\.? /i' => 'East ', '/^W\.? /i' => 'West ', '/ Bch$/i' => ' Beach', '/ Ctr$/i' => ' Center', '/ Jct$/i' => ' Junction', '/ Pk$/i' => ' Park'];
        $v = $n;
        foreach ($rules as $re => $rep) { $v = (string)preg_replace($re, $rep, $v); }
        if ($v !== $n) { $out[] = $v; }
        $mid = (string)preg_replace(['/ St\.? /i', '/ Mt\.? /i', '/ Boro$/i', '/ Borough$/i'], [' Saint ', ' Mount ', '', ''], $v);
        if ($mid !== $v) { $out[] = $mid; }
        $plain = (string)preg_replace('/^Saint /i', 'St ', $n);
        if ($plain !== $n) { $out[] = $plain; }
        if (preg_match('/^(.+?) (Township|Twp|Village|City)$/i', $v, $m)) { $out[] = $m[1]; }
        return array_values(array_unique(array_map('trim', $out)));
    }

    public static function stateByName(string $n): ?array
    {
        foreach (self::states() as $s) { if (strcasecmp($s['name'], trim($n)) === 0) { return $s; } }
        return null;
    }

    /** Autocomplete for "City, ST" and ZIPs. */
    public static function suggest(string $q, int $n = 8): array
    {
        $q = trim($q);
        if (strlen($q) < 2) { return []; }
        if (preg_match('/^\d{3,5}$/', $q)) {
            return array_map(fn($z) => ['label' => $z['zip'] . ' · ' . $z['city'] . ', ' . $z['state'], 'value' => $z['zip']],
                DB::all('SELECT * FROM geo.zips WHERE zip LIKE ? ORDER BY zip LIMIT ' . $n, [$q . '%']));
        }
        $out = [];
        foreach (self::states() as $s) {
            if (stripos($s['name'], $q) === 0) { $out[] = ['label' => $s['name'] . ' (all cities)', 'value' => $s['name']]; }
        }
        $parts = array_map('trim', explode(',', $q, 2));
        $st = isset($parts[1]) && $parts[1] !== '' ? (self::state($parts[1]) ?? self::stateByName($parts[1])) : null;
        $rows = DB::all('SELECT name, state, zips FROM geo.cities WHERE name LIKE ? ' . ($st ? 'AND state = ? ' : '') . 'ORDER BY zips DESC LIMIT ' . $n,
            $st ? [$parts[0] . '%', $st['code']] : [$parts[0] . '%']);
        foreach ($rows as $r) { $out[] = ['label' => $r['name'] . ', ' . $r['state'], 'value' => $r['name'] . ', ' . $r['state']]; }
        return array_slice($out, 0, $n);
    }
}
