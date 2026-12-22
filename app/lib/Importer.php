<?php
declare(strict_types=1);

/** CSV import of bookkeeper listings (unclaimed). */
final class Importer
{
    public static function csv(string $path, string $status, string $defaultService): array
    {
        $res = ['added' => 0, 'skipped' => 0, 'bad' => 0, 'errors' => []];
        $fh = fopen($path, 'r');
        if (!$fh) { return $res; }
        $head = fgetcsv($fh, 0, ',', '"', '\\');
        if (!$head) { return $res; }
        $head = array_map(fn($h) => strtolower(trim((string)preg_replace('/^\xEF\xBB\xBF/', '', (string)$h))), $head);
        $byName = [];
        foreach (p('services') as $k => $s) { $byName[strtolower($s[0])] = $k; $byName[$k] = $k; }
        $line = 1;
        while (($row = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            $line++;
            if (count(array_filter($row, fn($v) => trim((string)$v) !== '')) === 0) { continue; }
            $r = [];
            foreach ($head as $i => $h) { $r[$h] = trim((string)($row[$i] ?? '')); }
            $svc = [];
            foreach (preg_split('/[;,|]/', $r['services'] ?? '') as $s) {
                $s = strtolower(trim($s));
                if ($s !== '' && isset($byName[$s])) { $svc[] = $byName[$s]; }
                elseif ($s !== '') { foreach ($byName as $n => $k) { if (str_contains($n, $s) || str_contains($s, $n)) { $svc[] = $k; break; } } }
            }
            $r['services'] = array_values(array_unique($svc ?: [$defaultService]));
            $r['service_area'] = in_array($r['service_area'] ?? '', ['local', 'state', 'nationwide'], true) ? $r['service_area'] : 'local';
            [$d, $err] = Listings::fromForm($r, true);
            if ($err) { $res['bad']++; if (count($res['errors']) < 10) { $res['errors'][] = 'Row ' . $line . ': ' . implode(' ', $err); } continue; }
            if (DB::val('SELECT 1 FROM listings WHERE name = ? COLLATE NOCASE AND COALESCE(city, \'\') = ? COLLATE NOCASE', [$d['name'], (string)($d['city'] ?? '')])) { $res['skipped']++; continue; }
            DB::insert('listings', $d + ['slug' => Listings::uniqueSlug($d['name'], (string)($d['city'] ?? '')), 'status' => $status, 'source' => 'import', 'claimed' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $res['added']++;
        }
        fclose($fh);
        return $res;
    }
}
