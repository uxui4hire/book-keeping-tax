<?php
declare(strict_types=1);

/** Daily housekeeping: plan renewals and expiries, cleanup. Run via bin/cron.php or /cron?key=… */
final class Cron
{
    public static function run(): string
    {
        $out = [];
        // Queued CSV imports: files placed in storage/import/ by an admin (via the host's file manager) are imported once.
        $dir = STORAGE . '/import';
        foreach (is_dir($dir) ? (glob($dir . '/*.csv') ?: []) : [] as $f) {
            @set_time_limit(300);
            $res = Importer::csv($f, 'active', 'monthly-bookkeeping');
            @mkdir($dir . '/done', 0775, true);
            rename($f, $dir . '/done/' . date('Ymd-His') . '-' . basename($f));
            file_put_contents($dir . '/done/' . date('Ymd-His') . '-' . basename($f, '.csv') . '.result.json', json_encode($res, JSON_PRETTY_PRINT));
            Auth::log('admin.import', basename($f) . ': ' . $res['added'] . ' added, ' . $res['skipped'] . ' duplicates, ' . $res['bad'] . ' not matched');
            $out[] = 'import ' . basename($f) . ': ' . $res['added'] . ' added, ' . $res['skipped'] . ' skipped, ' . $res['bad'] . ' bad';
        }
        // Renewal reminders 5 days before a paid plan ends
        $soon = DB::all("SELECT * FROM listings WHERE plan <> 'free' AND plan_expires BETWEEN ? AND ? AND email <> ''", [date('Y-m-d 00:00:00', strtotime('+5 days')), date('Y-m-d 23:59:59', strtotime('+5 days'))]);
        foreach ($soon as $l) {
            Mailer::send($l['email'], 'Your ' . plan($l['plan'])['name'] . ' listing renews soon', '<p>Your ' . e(plan($l['plan'])['name']) . ' plan for <b>' . e($l['name']) . '</b> is paid through ' . e(date('F j', strtotime($l['plan_expires']))) . '.</p><p>Renew to keep your placement' . (plan_rank($l['plan']) >= 2 ? ', quote requests' : '') . (plan_rank($l['plan']) >= 3 ? ' and website' : '') . '.</p>' . Mailer::button(canon('/account/upgrade/' . $l['plan']), 'Renew now'));
        }
        $out[] = 'reminders: ' . count($soon);
        // Expired plans drop to free (websites keep running for a 14-day grace period, then pause)
        $expired = DB::all("SELECT * FROM listings WHERE plan <> 'free' AND plan_expires < ?", [now()]);
        foreach ($expired as $l) {
            DB::update('listings', (int)$l['id'], ['plan' => 'free', 'updated_at' => now()]);
            if ($l['email']) { Mailer::send($l['email'], 'Your listing is now on the free plan', '<p>Your ' . e(plan($l['plan'])['name']) . ' plan for <b>' . e($l['name']) . '</b> has ended, so your listing is now on the free plan. You can upgrade again any time.</p>' . Mailer::button(canon('/account/plan'), 'Upgrade again')); }
        }
        $out[] = 'expired: ' . count($expired);
        try { $m = MkCore::cron(); $out[] = 'mail: ' . $m['new'] . ' new, ' . $m['sent'] . ' bulk sent'; } catch (Throwable $e) { $out[] = 'mail: ' . $e->getMessage(); }
        DB::run('DELETE FROM rate WHERE at < ?', [time() - 86400]);
        foreach (glob(STORAGE . '/cache/og/*.jpg') ?: [] as $f) { if (filemtime($f) < time() - 30 * 86400) { @unlink($f); } }
        return implode("\n", $out) . "\n";
    }
}
