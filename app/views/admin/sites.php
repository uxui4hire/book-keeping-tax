<div class="wrap dash"><?php $atab = 'sites'; require __DIR__ . '/_nav.php'; ?>
<div><h1 style="font-size:32px">Bookkeeper websites</h1>
<p class="muted">Premium + Website listings get their own site. After a bookkeeper creates theirs, add the subdomain in 20i (Manage Hosting → package → Subdomains, document root <code>public_html</code>), then mark it live. SSL is issued automatically.</p>
<?php if (!Sites::root()): ?><div class="alert bad">Website hosting isn't configured (ledgerline_root in config/local.php).</div><?php endif; ?>
<div class="tw"><table class="t"><thead><tr><th>Listing</th><th>Website</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><a href="/admin/listings/<?= (int)$r['id'] ?>"><?= e($r['name']) ?></a><br><span class="small muted"><?= e(plan($r['plan'])['name']) ?></span></td><td><?= $r['site_host'] ? '<a href="https://' . e($r['site_host']) . '" target="_blank" rel="noopener">' . e($r['site_host']) . '</a>' : '<span class="muted">Not created yet</span>' ?></td>
<td><span class="pill <?= $r['site_status'] === 'live' ? 'g' : 'y' ?>"><?= e($r['site_status'] ?: 'none') ?></span></td>
<td><?php if ($r['site_host'] && $r['site_status'] !== 'live'): ?><form method="post" action="/admin/sites/<?= (int)$r['id'] ?>/live"><?= csrf_field() ?><button class="btn btn-green btn-sm">Subdomain added · mark live</button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?= $rows ? '' : '<tr><td colspan="4" class="muted">No website listings yet.</td></tr>' ?></tbody></table></div></div></div>
