<div class="wrap dash"><?php $atab = 'listings'; require __DIR__ . '/_nav.php'; ?>
<div>
  <div class="sec-head" style="margin-bottom:14px"><h1 style="font-size:32px;margin:0">Listings</h1><a class="btn btn-blue btn-sm" href="/admin/listings/new">Add listing</a></div>
  <form class="toolbar" method="get"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, email or city"><select name="status"><option value="">Any status</option><?php foreach (['active', 'pending', 'hidden'] as $s): ?><option<?= $status === $s ? ' selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select><select name="plan"><option value="">Any plan</option><?php foreach (p('plans') as $k => $pl): ?><option value="<?= $k ?>"<?= $plan === $k ? ' selected' : '' ?>><?= e($pl['name']) ?></option><?php endforeach; ?></select><button class="btn btn-ghost btn-sm">Filter</button></form>
  <div class="tw"><table class="t"><thead><tr><th>Listing</th><th>Location</th><th>Plan</th><th>Status</th><th>Source</th><th>Views</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): $r = Listings::hydrate($r); ?><tr>
    <td><b><a href="/admin/listings/<?= (int)$r['id'] ?>"><?= e($r['name']) ?></a></b><br><span class="muted small"><?= e($r['email']) ?></span></td>
    <td><?= e($r['service_area'] === 'nationwide' ? 'Nationwide' : trim(($r['city'] ?? '') . ', ' . ($r['state'] ?? ''), ', ')) ?></td>
    <td><span class="pill <?= plan_rank($r['plan']) ? 'g' : '' ?>"><?= e(plan($r['plan'])['name']) ?></span><?= $r['plan_expires'] && $r['plan'] !== 'free' ? '<br><span class="muted small">to ' . e(date('M j', strtotime($r['plan_expires']))) . '</span>' : '' ?></td>
    <td><span class="pill <?= $r['status'] === 'active' ? 'g' : ($r['status'] === 'pending' ? 'y' : 'r') ?>"><?= e($r['status']) ?></span><?= $r['verified'] ? ' ' . icon('shield', 14) : '' ?></td>
    <td class="small"><?= e($r['source']) ?><?= $r['claimed'] ? '' : '<br><span class="muted">unclaimed</span>' ?></td>
    <td><?= number_format((int)$r['views']) ?></td>
    <td><a href="<?= e(Listings::url($r)) ?>" target="_blank">View</a></td></tr><?php endforeach; ?>
  <?= $rows ? '' : '<tr><td colspan="7" class="muted">No listings match.</td></tr>' ?>
  </tbody></table></div>
  <p class="muted small"><?= number_format($total) ?> total<?= $total > count($rows) ? ' · showing ' . count($rows) : '' ?></p>
</div></div>
