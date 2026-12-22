<?php
declare(strict_types=1);

/** Quote requests and direct messages. Area quote requests go to Premium listings that serve the area. */
final class Leads
{
    public static function fromForm(array $in): array
    {
        $err = [];
        $d = [
            'name' => mb_substr(trim((string)($in['name'] ?? '')), 0, 100),
            'email' => strtolower(trim((string)($in['email'] ?? ''))),
            'phone' => mb_substr(trim((string)($in['phone'] ?? '')), 0, 30),
            'business' => mb_substr(trim((string)($in['business'] ?? '')), 0, 120),
            'message' => mb_substr(trim((string)($in['message'] ?? '')), 0, 3000),
            'size' => mb_substr(trim((string)($in['size'] ?? '')), 0, 40),
            'services' => json_encode(array_values(array_intersect((array)($in['services'] ?? []), array_keys(p('services'))))),
        ];
        if ($d['name'] === '') { $err['name'] = 'Please add your name.'; }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) { $err['email'] = 'Please add a valid email.'; }
        return [$d, $err];
    }

    /** Area quote request: route to up to 3 Premium/Website listings that serve the place (and the admin). */
    public static function quote(array $d, ?array $place): int
    {
        $routed = [];
        $state = $place['state']['code'] ?? null;
        if ($place && isset($place['lat'])) {
            $svc = (json_decode($d['services'], true) ?: [null])[0];
            $near = Listings::near((float)$place['lat'], (float)$place['lon'], (string)$state, $svc);
            $pool = array_merge($near['local'], $near['remote']);
            foreach ($pool as $l) {
                if (plan_rank($l['plan']) >= 2 && $l['email'] && count($routed) < 3) { $routed[] = (int)$l['id']; }
            }
        }
        $id = DB::insert('leads', $d + ['kind' => 'quote', 'city_id' => $place['city']['id'] ?? null, 'state' => $state, 'routed' => json_encode($routed), 'ip' => client_ip(), 'created_at' => now()]);
        $where = $place ? (($place['city']['name'] ?? '') ? $place['city']['name'] . ', ' . $state : ($place['state']['name'] ?? '')) : 'not given';
        $summary = self::summary($d, $where);
        foreach ($routed as $lid) {
            $l = Listings::get($lid);
            Listings::track($lid, 'lead');
            Mailer::send($l['email'], 'New quote request near ' . $where, '<p>A business near you asked for bookkeeping quotes on ' . e(p('name')) . '.</p>' . $summary
                . '<p>Reply directly to this email to reach them. Please respond within one business day.</p>', $d['email']);
        }
        Mailer::notify('Quote request: ' . $where . ' (' . count($routed) . ' bookkeepers notified)', $summary);
        Mailer::send($d['email'], 'We got your request', '<p>Hi ' . e(explode(' ', $d['name'])[0]) . ',</p><p>Thanks for asking for bookkeeping quotes in ' . e($where) . '. '
            . (count($routed) ? 'We\'ve sent your request to ' . count($routed) . ' bookkeeper' . (count($routed) > 1 ? 's' : '') . ' who serve your area. Expect replies by email or phone, usually within one business day.' : 'Our team will match you with bookkeepers who serve your area and follow up shortly.') . '</p>'
            . Mailer::button(canon($place && !empty($place['city']) ? Geo::cityUrl($place['city']) : '/bookkeepers'), 'Browse bookkeepers near you'));
        return $id;
    }

    /** Direct message to one listing. */
    public static function message(array $d, array $l): int
    {
        $id = DB::insert('leads', $d + ['kind' => 'message', 'listing_id' => (int)$l['id'], 'state' => $l['state'], 'city_id' => $l['city_id'], 'routed' => json_encode([(int)$l['id']]), 'ip' => client_ip(), 'created_at' => now()]);
        Listings::track((int)$l['id'], 'lead');
        $summary = self::summary($d, trim(($l['city'] ?? '') . ', ' . ($l['state'] ?? ''), ', '));
        if ($l['email']) {
            Mailer::send($l['email'], 'New message from ' . $d['name'] . ' via ' . p('name'), '<p>You have a new message from your ' . e(p('name')) . ' profile.</p>' . $summary . '<p>Reply directly to this email to respond.</p>'
                . (!$l['claimed'] ? Mailer::button(canon('/claim/' . $l['slug']), 'Claim your free listing') : ''), $d['email']);
        }
        Mailer::notify('Message for ' . $l['name'], $summary);
        return $id;
    }

    public static function summary(array $d, string $where): string
    {
        $svc = array_map('service_name', json_decode($d['services'] ?? '[]', true) ?: []);
        $rows = ['Name' => $d['name'], 'Email' => $d['email'], 'Phone' => $d['phone'] ?? '', 'Business' => $d['business'] ?? '', 'Location' => $where, 'Size' => $d['size'] ?? '', 'Needs' => implode(', ', $svc), 'Message' => $d['message'] ?? ''];
        $h = '<table cellpadding="6" style="border-collapse:collapse;font-size:14px">';
        foreach ($rows as $k => $v) { if ($v !== '') { $h .= '<tr><td style="color:#667;vertical-align:top">' . $k . '</td><td>' . nl2br(e($v)) . '</td></tr>'; } }
        return $h . '</table>';
    }
}
