<?php
// Listing fields shared by signup, the bookkeeper dashboard and admin. $l = values, $err = errors, $full = show paid-tier fields.
$v = fn($k, $d = '') => e($_POST[$k] ?? ($l[$k] ?? $d));
$svc = $_POST['services'] ?? ($l['services_list'] ?? []);
$certs = $_POST['certs'] ?? ($l['certs_list'] ?? []);
$area = $_POST['service_area'] ?? ($l['service_area'] ?? 'local');
$soc = $l['socials_list'] ?? [];
$errf = fn($k) => !empty($err[$k]) ? '<div class="err">' . e($err[$k]) . '</div>' : '';
?>
<div class="field"><label for="f-name">Business name</label><input id="f-name" name="name" value="<?= $v('name') ?>" required maxlength="120" autocomplete="organization"><?= $errf('name') ?></div>
<div class="row2">
  <div class="field"><label for="f-owner">Owner / lead bookkeeper</label><input id="f-owner" name="owner_name" value="<?= $v('owner_name') ?>" maxlength="120" autocomplete="name"></div>
  <div class="field"><label for="f-phone">Business phone</label><input id="f-phone" type="tel" name="phone" value="<?= $v('phone') ?>" maxlength="30" autocomplete="tel"></div>
</div>
<div class="row2">
  <div class="field"><label for="f-email">Email for messages and leads</label><input id="f-email" type="email" name="email" value="<?= $v('email') ?>" maxlength="160" autocomplete="email"><?= $errf('email') ?></div>
  <div class="field"><label for="f-web">Website <small>(shown on Featured and up)</small></label><input id="f-web" name="website" value="<?= $v('website') ?>" placeholder="yourbusiness.com" maxlength="200"><?= $errf('website') ?></div>
</div>
<div class="field">
  <span class="lbl">Where do you serve clients?</span>
  <div class="seg" role="radiogroup">
    <label><input type="radio" name="service_area" value="local"<?= $area === 'local' ? ' checked' : '' ?>><span>Around my city</span></label>
    <label><input type="radio" name="service_area" value="state"<?= $area === 'state' ? ' checked' : '' ?>><span>My whole state</span></label>
    <label><input type="radio" name="service_area" value="nationwide"<?= $area === 'nationwide' ? ' checked' : '' ?>><span>Nationwide (remote)</span></label>
  </div>
</div>
<div class="row3">
  <div class="field"><label for="f-city">City</label><input id="f-city" name="city" value="<?= $v('city') ?>" maxlength="80" autocomplete="address-level2"><?= $errf('city') ?></div>
  <div class="field"><label for="f-state">State</label><select id="f-state" name="state"><option value="">—</option><?php foreach (Geo::states() as $s): ?><option value="<?= e($s['code']) ?>"<?= ($_POST['state'] ?? ($l['state'] ?? '')) === $s['code'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="f-zip">ZIP</label><input id="f-zip" name="zip" value="<?= $v('zip') ?>" inputmode="numeric" maxlength="10" autocomplete="postal-code"></div>
</div>
<div class="row2" data-when="local"<?= $area !== 'local' ? ' hidden' : '' ?>>
  <div class="field"><label for="f-rad">How far do you travel? <small>(miles)</small></label><input id="f-rad" type="number" name="radius" min="5" max="250" value="<?= $v('radius', '35') ?>"></div>
  <div class="field"><label for="f-addr">Street address <small>(optional, shown on Featured and up)</small></label><input id="f-addr" name="address" value="<?= $v('address') ?>" maxlength="160" autocomplete="street-address"></div>
</div>
<div class="field">
  <span class="lbl">Services you offer</span>
  <div class="checks"><?php foreach (p('services') as $k => $s): ?><label><input type="checkbox" name="services[]" value="<?= e($k) ?>"<?= in_array($k, $svc, true) ? ' checked' : '' ?>> <?= e($s[0]) ?></label><?php endforeach; ?></div>
  <?= $errf('services') ?>
</div>
<div class="field"><label for="f-short">One-line summary <small>(up to 160 characters)</small></label><input id="f-short" name="short" value="<?= $v('short') ?>" maxlength="160" placeholder="e.g. QuickBooks-certified bookkeeping and payroll for contractors and restaurants"></div>
<?php if (!empty($full)): ?>
<div class="field"><label for="f-desc">About your practice</label><textarea id="f-desc" name="description" rows="6" maxlength="4000"><?= $v('description') ?></textarea></div>
<div class="field">
  <span class="lbl">Certifications</span>
  <div class="checks"><?php foreach (p('certifications') as $c): ?><label><input type="checkbox" name="certs[]" value="<?= e($c) ?>"<?= in_array($c, $certs, true) ? ' checked' : '' ?>> <?= e($c) ?></label><?php endforeach; ?></div>
</div>
<div class="row3">
  <div class="field"><label for="f-hours">Hours</label><input id="f-hours" name="hours" value="<?= e($_POST['hours'] ?? (is_string($l['hours_list'] ?? null) ? $l['hours_list'] : '')) ?>" placeholder="Mon–Fri, 9am–5pm" maxlength="200"></div>
  <div class="field"><label for="f-founded">Year founded</label><input id="f-founded" name="founded" value="<?= $v('founded') ?>" inputmode="numeric" maxlength="4"></div>
  <div class="field"><label for="f-lang">Languages</label><input id="f-lang" name="languages" value="<?= $v('languages') ?>" placeholder="English, Spanish" maxlength="120"></div>
</div>
<div class="row3">
  <?php foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'google' => 'Google Business Profile', 'youtube' => 'YouTube', 'x' => 'X (Twitter)'] as $k => $lab): ?>
  <div class="field"><label for="f-s-<?= $k ?>"><?= e($lab) ?></label><input id="f-s-<?= $k ?>" name="social_<?= $k ?>" value="<?= e($_POST['social_' . $k] ?? ($soc[$k] ?? '')) ?>" placeholder="https://"></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
