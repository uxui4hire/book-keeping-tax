<?php
declare(strict_types=1);

/** Bookkeeper listings: lookups, ranking, create/update and stats. */
final class Listings
{
    public const ACTIVE = "status = 'active'";

    public static function find(string $slug): ?array { return self::hydrate(DB::one('SELECT * FROM listings WHERE slug = ?', [$slug])); }
    public static function get(int $id): ?array { return self::hydrate(DB::one('SELECT * FROM listings WHERE id = ?', [$id])); }

    public static function hydrate(?array $l): ?array
    {
        if (!$l) { return null; }
        $l['services_list'] = json_decode((string)$l['services'], true) ?: [];
        $l['certs_list'] = json_decode((string)$l['certs'], true) ?: [];
        $l['socials_list'] = json_decode((string)$l['socials'], true) ?: [];
        $l['hours_list'] = json_decode((string)$l['hours'], true) ?: [];
        if (!empty($l['plan_expires']) && $l['plan'] !== 'free' && strtotime($l['plan_expires']) < time()) { $l['plan'] = 'free'; }
        return $l;
    }

    public static function url(array $l): string { return '/bookkeeper/' . $l['slug']; }

    /** Paid tiers first, then verified, then by distance (if known), then a daily rotation so paid listings share the top spot fairly. */
    public static function rank(array $rows): array
    {
        $seed = (int)date('z');
        $rows = array_map([self::class, 'hydrate'], $rows);
        usort($rows, function ($a, $b) use ($seed) {
            return (plan_rank($b['plan']) <=> plan_rank($a['plan']))
                ?: ((int)$b['verified'] <=> (int)$a['verified'])
                ?: (($a['dist'] ?? 9999) <=> ($b['dist'] ?? 9999))
                ?: (crc32($a['slug'] . $seed) <=> crc32($b['slug'] . $seed));
        });
        return $rows;
    }

    /** Local listings that serve a point (their own radius), statewide ones in the state, and remote/nationwide ones. */
    public static function near(float $lat, float $lon, string $state, ?string $service = null, int $maxMiles = 60): array
    {
        $d = $maxMiles / 69;
        $svc = $service ? " AND services LIKE '%\"" . preg_replace('/[^a-z0-9-]/', '', $service) . "\"%'" : '';
        $local = DB::all("SELECT *, miles(?, ?, lat, lon) AS dist FROM listings WHERE " . self::ACTIVE . " AND service_area = 'local' AND lat BETWEEN ? AND ? AND lon BETWEEN ? AND ?$svc",
            [$lat, $lon, $lat - $d, $lat + $d, $lon - $d * 1.4, $lon + $d * 1.4]);
        $local = array_values(array_filter($local, fn($r) => $r['dist'] <= max((int)$r['radius'], 15) || $r['dist'] <= 25));
        $statewide = DB::all("SELECT *, miles(?, ?, lat, lon) AS dist FROM listings WHERE " . self::ACTIVE . " AND service_area = 'state' AND state = ?$svc", [$lat, $lon, $state]);
        return ['local' => self::rank(array_merge($local, $statewide)), 'remote' => self::remote($state, $service, 12)];
    }

    public static function inState(string $state, ?string $service = null, int $limit = 60): array
    {
        $svc = $service ? " AND services LIKE '%\"" . preg_replace('/[^a-z0-9-]/', '', $service) . "\"%'" : '';
        $rows = DB::all("SELECT * FROM listings WHERE " . self::ACTIVE . " AND state = ? AND service_area <> 'nationwide'$svc ORDER BY CASE plan WHEN 'website' THEN 0 WHEN 'premium' THEN 1 WHEN 'featured' THEN 2 ELSE 3 END, verified DESC, RANDOM() LIMIT " . ((int)$limit * 3), [$state]);
        return array_slice(self::rank($rows), 0, $limit);
    }

    public static function remote(?string $state = null, ?string $service = null, int $limit = 24): array
    {
        $svc = $service ? " AND services LIKE '%\"" . preg_replace('/[^a-z0-9-]/', '', $service) . "\"%'" : '';
        return array_slice(self::rank(DB::all("SELECT * FROM listings WHERE " . self::ACTIVE . " AND service_area = 'nationwide'$svc")), 0, $limit);
    }

    public static function featured(int $n = 8): array
    {
        $rows = self::rank(DB::all("SELECT * FROM listings WHERE " . self::ACTIVE . " AND plan IN ('featured','premium','website') AND (plan_expires IS NULL OR plan_expires > ?)", [now()]));
        return array_slice($rows, 0, $n);
    }

    public static function countsByState(): array
    {
        static $c = null;
        if ($c === null) {
            $c = [];
            foreach (DB::all("SELECT state, COUNT(*) n FROM listings WHERE " . self::ACTIVE . " AND state IS NOT NULL GROUP BY state") as $r) { $c[$r['state']] = (int)$r['n']; }
        }
        return $c;
    }

    public static function total(): int { return (int)DB::val('SELECT COUNT(*) FROM listings WHERE ' . self::ACTIVE); }

    public static function uniqueSlug(string $name, string $city = '', ?int $except = null): string
    {
        $base = slugify($name) ?: 'bookkeeper';
        foreach ([$base, $base . '-' . slugify($city), null] as $try) {
            if ($try === null) { break; }
            if ($try !== '-' && !DB::val('SELECT 1 FROM listings WHERE slug = ? AND id <> ?', [$try, $except ?? 0])) { return trim($try, '-'); }
        }
        $i = 2;
        while (DB::val('SELECT 1 FROM listings WHERE slug = ?', [$base . '-' . $i])) { $i++; }
        return $base . '-' . $i;
    }

    /** Validate and normalize listing fields from a form. Returns [data, errors]. */
    public static function fromForm(array $in, bool $full = true): array
    {
        $err = [];
        $d = [];
        $d['name'] = mb_substr(trim((string)($in['name'] ?? '')), 0, 120);
        if ($d['name'] === '') { $err['name'] = 'Business name is required.'; }
        $d['owner_name'] = mb_substr(trim((string)($in['owner_name'] ?? '')), 0, 120);
        $d['email'] = strtolower(trim((string)($in['email'] ?? '')));
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) { $err['email'] = 'Enter a valid email.'; }
        $d['phone'] = mb_substr(trim((string)($in['phone'] ?? '')), 0, 30);
        $web = trim((string)($in['website'] ?? ''));
        if ($web !== '' && !preg_match('#^https?://#i', $web)) { $web = 'https://' . $web; }
        if ($web !== '' && !filter_var($web, FILTER_VALIDATE_URL)) { $err['website'] = 'Enter a valid website address.'; }
        $d['website'] = $web;
        $d['service_area'] = in_array($in['service_area'] ?? '', ['local', 'state', 'nationwide'], true) ? $in['service_area'] : 'local';
        $d['radius'] = max(5, min(250, (int)($in['radius'] ?? 35)));
        $d['address'] = mb_substr(trim((string)($in['address'] ?? '')), 0, 160);
        $d['zip'] = preg_replace('/[^\d]/', '', (string)($in['zip'] ?? ''));
        $d['zip'] = $d['zip'] ? substr($d['zip'], 0, 5) : '';
        // Location: ZIP wins, else "City, ST"
        $place = null;
        if ($d['zip']) { $place = Geo::resolve($d['zip']); }
        if (!$place && trim((string)($in['city'] ?? '')) !== '') {
            $place = Geo::resolve(trim((string)$in['city']) . ', ' . trim((string)($in['state'] ?? '')));
        }
        if ($place && !empty($place['city'])) {
            $d['city_id'] = (int)$place['city']['id']; $d['city'] = $place['city']['name']; $d['state'] = $place['city']['state'];
            $d['lat'] = $place['lat'] ?? (float)$place['city']['lat']; $d['lon'] = $place['lon'] ?? (float)$place['city']['lon'];
        } elseif (($st = Geo::state((string)($in['state'] ?? '')))) {
            $d['state'] = $st['code']; $d['city'] = mb_substr(trim((string)($in['city'] ?? '')), 0, 80) ?: null; $d['city_id'] = null; $d['lat'] = null; $d['lon'] = null;
            if ($d['service_area'] === 'local') { $err['city'] = 'We couldn\'t find that city. Check the spelling or add your ZIP code.'; }
        } elseif ($d['service_area'] !== 'nationwide') {
            $err['city'] = 'Add your city and state (or ZIP code).';
        } else {
            $d['state'] = null; $d['city'] = null; $d['city_id'] = null; $d['lat'] = null; $d['lon'] = null;
        }
        $svc = array_values(array_intersect((array)($in['services'] ?? []), array_keys(p('services'))));
        if (!$svc) { $err['services'] = 'Pick at least one service.'; }
        $d['services'] = json_encode($svc);
        $d['short'] = mb_substr(trim((string)($in['short'] ?? '')), 0, 160);
        if ($full) {
            $d['description'] = mb_substr(trim((string)($in['description'] ?? '')), 0, 4000);
            $d['certs'] = json_encode(array_values(array_intersect((array)($in['certs'] ?? []), p('certifications'))));
            $soc = [];
            foreach (['facebook', 'instagram', 'linkedin', 'x', 'youtube', 'google'] as $k) {
                $v = trim((string)($in['social_' . $k] ?? ''));
                if ($v !== '' && filter_var(preg_match('#^https?://#', $v) ? $v : 'https://' . $v, FILTER_VALIDATE_URL)) { $soc[$k] = preg_match('#^https?://#', $v) ? $v : 'https://' . $v; }
            }
            $d['socials'] = json_encode($soc);
            $d['hours'] = json_encode(mb_substr(trim((string)($in['hours'] ?? '')), 0, 200));
            $d['founded'] = preg_match('/^(19|20)\d\d$/', (string)($in['founded'] ?? '')) ? $in['founded'] : null;
            $d['languages'] = mb_substr(trim((string)($in['languages'] ?? '')), 0, 120);
        }
        return [$d, $err];
    }

    public static function track(int $id, string $what): void
    {
        $col = ['view' => 'views', 'phone' => 'phone_clicks', 'web' => 'web_clicks', 'lead' => 'leads'][$what] ?? null;
        if (!$col) { return; }
        DB::run("UPDATE listings SET $col = $col + 1 WHERE id = ?", [$id]);
        $sc = ['view' => 'views', 'phone' => 'phone', 'web' => 'web', 'lead' => 'leads'][$what];
        DB::run("INSERT INTO stats(listing_id, day, $sc) VALUES(?, ?, 1) ON CONFLICT(listing_id, day) DO UPDATE SET $sc = $sc + 1", [$id, date('Y-m-d')]);
    }

    public static function setPlan(int $id, string $plan, int $months = 1): void
    {
        $l = DB::one('SELECT * FROM listings WHERE id = ?', [$id]);
        $start = ($l && $l['plan'] === $plan && $l['plan_expires'] && strtotime($l['plan_expires']) > time()) ? strtotime($l['plan_expires']) : time();
        DB::update('listings', $id, ['plan' => $plan, 'plan_expires' => $plan === 'free' ? null : date('Y-m-d H:i:s', strtotime('+' . $months . ' month', $start)), 'updated_at' => now()]);
    }

    public static function logoUpload(array $file): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int)$file['size'] > 4 * 1024 * 1024) { return null; }
        $raw = (string)file_get_contents((string)$file['tmp_name']);
        $info = @getimagesizefromstring($raw);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true) || $info[0] * $info[1] > 30_000_000) { return null; }
        $src = @imagecreatefromstring($raw);
        if (!$src) { return null; }
        $w = imagesx($src); $h = imagesy($src); $s = 400;
        $img = imagecreatetruecolor($s, $s);
        imagealphablending($img, false); imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 255, 255, 255, 127));
        $k = min($s / $w, $s / $h); $nw = (int)round($w * $k); $nh = (int)round($h * $k);
        imagealphablending($img, true);
        imagecopyresampled($img, $src, (int)(($s - $nw) / 2), (int)(($s - $nh) / 2), 0, 0, $nw, $nh, $w, $h);
        imagesavealpha($img, true);
        $name = bin2hex(random_bytes(10)) . '.png';
        imagepng($img, STORAGE . '/uploads/logos/' . $name, 6);
        imagedestroy($src); imagedestroy($img);
        return $name;
    }
}
