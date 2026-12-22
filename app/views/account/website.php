<div class="wrap dash"><?php $tab = 'website'; require __DIR__ . '/_nav.php'; $c = Sites::config($l); ?>
<div>
  <h1 style="font-size:32px">My website</h1>
  <?php if (Sites::isManaged($l)): ?>
    <div class="card"><p>Your website <a href="https://<?= e($l['site_host']) ?>" rel="noopener"><?= e($l['site_host']) ?></a> is managed by our team. Contact us for changes.</p></div>
  <?php else: ?>
  <?php if ($l['site_slug']): ?>
    <div class="card" style="margin-bottom:18px">
      <div class="eyebrow">Status: <?= $l['site_status'] === 'live' ? 'Live' : 'Being connected' ?></div>
      <h3><a href="https://<?= e($l['site_host']) ?>" rel="noopener"><?= e($l['site_host']) ?></a></h3>
      <?php if ($l['site_status'] !== 'live'): ?><p class="muted small">We're connecting your web address. This usually takes less than a day; we'll email you when it's live.</p><?php endif; ?>
      <?php if ($code): ?><p>First time? Open <b>https://<?= e($l['site_host']) ?>/setup</b> and enter setup code <code style="font-size:16px;background:var(--sky);padding:3px 8px;border-radius:6px"><?= e($code) ?></code> to create your owner login. The code stops working once your account exists.</p><?php endif; ?>
    </div>
  <?php endif; ?>
  <form class="form card" method="post" action="/account/website"><?= csrf_field() ?>
    <?php if (!empty($error)): ?><div class="alert bad"><?= e($error) ?></div><?php endif; ?>
    <div class="field"><label for="w-slug">Web address</label><div style="display:flex;align-items:center;gap:8px"><input id="w-slug" name="slug" value="<?= e($_POST['slug'] ?? ($l['site_slug'] ?: Sites::suggest($l))) ?>" <?= $l['site_slug'] ? 'readonly' : '' ?> pattern="[a-z][a-z0-9-]{1,30}[a-z0-9]" style="max-width:260px"><b><?= e(p('sites.suffix')) ?></b></div><?php if ($l['site_slug']): ?><small class="muted">Want to change it or use your own domain? Contact us.</small><?php endif; ?></div>
    <div class="field"><label for="w-tag">Headline</label><input id="w-tag" name="tagline" value="<?= e($c['tagline']) ?>" maxlength="90"></div>
    <div class="row2"><div class="field"><label for="w-title">Your title</label><input id="w-title" name="owner_title" value="<?= e($c['owner_title']) ?>" maxlength="60"></div><div class="field"><label for="w-years">Years of experience</label><input id="w-years" name="years" value="<?= e($c['years']) ?>" maxlength="10"></div></div>
    <div class="field"><label for="w-bio">About you</label><textarea id="w-bio" name="owner_bio" rows="4" maxlength="800"><?= e($c['owner_bio']) ?></textarea></div>
    <div class="row2"><div class="field"><label for="w-hours">Hours</label><input id="w-hours" name="hours" value="<?= e($c['hours']) ?>" maxlength="60"></div>
      <div class="field"><span class="lbl">Brand colors</span><div style="display:flex;gap:10px"><input type="color" name="primary" value="<?= e($c['primary']) ?>" aria-label="Main color" style="width:64px;height:44px;padding:2px"><input type="color" name="accent" value="<?= e($c['accent']) ?>" aria-label="Accent color" style="width:64px;height:44px;padding:2px"></div></div></div>
    <span class="lbl">Your monthly plans</span>
    <?php for ($i = 1; $i <= 3; $i++): ?><div class="row2"><div class="field"><input name="plan<?= $i ?>_name" value="<?= e($c['plan' . $i . '_name']) ?>" aria-label="Plan <?= $i ?> name" maxlength="30"></div><div class="field"><input type="number" name="plan<?= $i ?>_price" value="<?= (int)$c['plan' . $i . '_price'] ?>" aria-label="Plan <?= $i ?> starting price" min="0" max="99999"></div></div><?php endfor; ?>
    <p class="muted small" style="margin:0">Your logo, phone, email, services and location come from your listing.</p>
    <button class="btn btn-blue" type="submit"><?= $l['site_slug'] ? 'Update my website' : 'Create my website' ?></button>
  </form>
  <?php endif; ?>
</div></div>
