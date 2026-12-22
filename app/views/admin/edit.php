<div class="wrap dash"><?php $atab = 'listings'; require __DIR__ . '/_nav.php'; ?>
<div>
  <h1 style="font-size:32px"><?= $l ? e($l['name']) : 'New listing' ?></h1>
  <?php if ($l && !empty($l['email'])): ?><div style="display:flex;gap:8px;flex-wrap:wrap;margin:-4px 0 16px"><a class="btn btn-blue btn-sm" href="/admin/mail/compose?to=<?= rawurlencode((string)$l['email']) ?>"><?= icon('mail', 15) ?> Email <?= e($l['owner_name'] ?: 'bookkeeper') ?></a><a class="btn btn-ghost btn-sm" href="/admin/mail?f=inbox&amp;q=<?= rawurlencode((string)$l['email']) ?>">Email history</a></div><?php endif; ?>
  <?php if (!empty($err)): ?><div class="alert bad"><?= e(implode(' ', $err)) ?></div><?php endif; ?>
  <form class="form card" method="post" action="/admin/listings/<?= $l ? (int)$l['id'] : 'new' ?>" enctype="multipart/form-data"><?= csrf_field() ?>
    <div class="row3">
      <div class="field"><label>Status</label><select name="status"><?php foreach (['active', 'pending', 'hidden'] as $s): ?><option<?= ($l['status'] ?? 'active') === $s ? ' selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Plan</label><select name="plan"><?php foreach (p('plans') as $k => $pl): ?><option value="<?= $k ?>"<?= ($l['plan'] ?? 'free') === $k ? ' selected' : '' ?>><?= e($pl['name']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Paid through</label><input type="date" name="plan_expires" value="<?= e($l && $l['plan_expires'] ? date('Y-m-d', strtotime($l['plan_expires'])) : '') ?>"></div>
    </div>
    <div class="row2"><label class="checks" style="display:flex;gap:8px"><input type="checkbox" name="verified" value="1"<?= !empty($l['verified']) ? ' checked' : '' ?>> Verified business</label><label class="checks" style="display:flex;gap:8px"><input type="checkbox" name="claimed" value="1"<?= !empty($l['claimed']) ? ' checked' : '' ?>> Claimed by owner</label></div>
    <?php $l = $l ?? []; $full = true; require APP . '/views/partials/listing_form.php'; ?>
    <div class="field"><label>Logo</label><input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></div>
    <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-blue" type="submit">Save</button><?php if (!empty($l['id'])): ?><a class="btn btn-ghost" href="<?= e(Listings::url($l)) ?>" target="_blank">View</a><?php endif; ?></div>
  </form>
  <?php if (!empty($l['id'])): ?>
    <form method="post" action="/admin/listings/<?= (int)$l['id'] ?>/delete" style="margin-top:14px"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit" data-confirm="Delete this listing permanently?" style="color:#9b2a17">Delete listing</button></form>
  <?php endif; ?>
</div></div>
