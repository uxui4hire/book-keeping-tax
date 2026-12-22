<div class="wrap dash"><?php $atab = 'settings'; require __DIR__ . '/_nav.php'; ?>
<div><h1 style="font-size:32px">Settings</h1>
<form class="form card" method="post" action="/admin/settings"><?= csrf_field() ?>
  <h3 style="margin:0">Payment links</h3>
  <p class="muted small" style="margin:0">Create a recurring payment link for each plan in Square (Payment links → Subscription) and/or PayPal (Subscriptions or a payment link), then paste them here.</p>
  <?php foreach (p('plans') as $k => $pl): if (!$pl['price']) continue; ?>
    <div class="row2"><div class="field"><label><?= e($pl['name']) ?> · Square link</label><input type="url" name="pay_square_<?= $k ?>" value="<?= e(setting('pay_square_' . $k)) ?>" placeholder="https://square.link/u/..."></div><div class="field"><label><?= e($pl['name']) ?> · PayPal link</label><input type="url" name="pay_paypal_<?= $k ?>" value="<?= e(setting('pay_paypal_' . $k)) ?>" placeholder="https://www.paypal.com/..."></div></div>
  <?php endforeach; ?>
  <h3 style="margin:14px 0 0">Notifications</h3>
  <div class="field"><label>Send new listings, claims, payments and leads to</label><input type="email" name="notify_email" value="<?= e(setting('notify_email') ?: cfg('notify_email')) ?>"></div>
  <label class="checks" style="display:flex;gap:8px"><input type="checkbox" name="auto_approve" value="1"<?= setting('auto_approve', '1') === '1' ? ' checked' : '' ?>> Publish new listings automatically once the owner confirms their email</label>
  <h3 style="margin:14px 0 0">Search engines</h3>
  <div class="row2"><div class="field"><label>Google Search Console verification code</label><input name="gsc_verify" value="<?= e(setting('gsc_verify')) ?>" placeholder="content value of the meta tag"></div><div class="field"><label>Bing Webmaster verification code</label><input name="bing_verify" value="<?= e(setting('bing_verify')) ?>"></div></div>
  <p class="muted small" style="margin:0">IndexNow key: <code><?= e(setting('indexnow_key')) ?></code> (served at /<?= e(setting('indexnow_key')) ?>.txt)</p>
  <button class="btn btn-blue" type="submit">Save settings</button>
</form></div></div>
