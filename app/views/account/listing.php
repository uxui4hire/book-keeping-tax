<div class="wrap dash"><?php $tab = 'listing'; require __DIR__ . '/_nav.php'; ?>
<div>
  <h1 style="font-size:32px">My listing</h1>
  <?php if (!empty($err)): ?><div class="alert bad">Please fix the highlighted fields.</div><?php endif; ?>
  <form class="form card" method="post" action="/account/listing" enctype="multipart/form-data"><?= csrf_field() ?>
    <?php $full = true; require APP . '/views/partials/listing_form.php'; ?>
    <div class="field"><label for="f-logo">Logo <small>(PNG or JPG, square works best; shown on Featured and up)</small></label>
      <div style="display:flex;gap:14px;align-items:center"><?= listing_logo(['plan' => 'featured'] + $l, 64) ?><input id="f-logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp"></div></div>
    <?php if (plan_rank($l['plan']) < 1): ?><p class="muted small">Logo, website link, full description, hours and certifications appear on your public listing once you upgrade to Featured or higher. You can fill them in now.</p><?php endif; ?>
    <button class="btn btn-blue" type="submit">Save listing</button>
  </form>
</div></div>
