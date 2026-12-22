<div class="wrap dash"><?php $atab = 'import'; require __DIR__ . '/_nav.php'; ?>
<div><h1 style="font-size:32px">CSV import</h1>
<p class="muted">Import bookkeepers you have permission to list (for example, your own contacts or a licensed list). Imported listings are marked unclaimed; owners can claim them. Duplicates (same name and city) are skipped.</p>
<?php if (!empty($result)): ?><div class="alert ok">Imported <?= (int)$result['added'] ?>, skipped <?= (int)$result['skipped'] ?> duplicates, <?= (int)$result['bad'] ?> rows had problems.<?= $result['errors'] ? ' First problems: ' . e(implode(' · ', array_slice($result['errors'], 0, 5))) : '' ?></div><?php endif; ?>
<form class="form card" method="post" action="/admin/import" enctype="multipart/form-data"><?= csrf_field() ?>
  <div class="field"><label>CSV file</label><input type="file" name="csv" accept=".csv,text/csv" required></div>
  <div class="row2"><div class="field"><label>Status for imported listings</label><select name="status"><option value="active">Active (public)</option><option value="hidden">Hidden (review first)</option></select></div><div class="field"><label>Default services if blank</label><select name="default_service"><?php foreach (p('services') as $k => $s): ?><option value="<?= $k ?>"><?= e($s[0]) ?></option><?php endforeach; ?></select></div></div>
  <label class="checks" style="display:flex;gap:8px"><input type="checkbox" name="permission" value="1" required> I have the right to publish these business listings.</label>
  <button class="btn btn-blue" type="submit">Import</button>
</form>
<div class="card" style="margin-top:18px"><h3 style="font-size:17px">Columns</h3><p class="small muted">Header row required. Recognized columns (any order): <code>name</code> (required), <code>owner_name</code>, <code>email</code>, <code>phone</code>, <code>website</code>, <code>address</code>, <code>city</code>, <code>state</code>, <code>zip</code>, <code>services</code> (comma or semicolon separated names or keys), <code>short</code>, <code>description</code>, <code>service_area</code> (local/state/nationwide), <code>founded</code>.</p><a class="btn btn-ghost btn-sm" href="/admin/import/template">Download template</a></div>
</div></div>
