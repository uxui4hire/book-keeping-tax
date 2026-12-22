<div class="wrap dash"><?php $tab = 'plan'; require __DIR__ . '/_nav.php'; ?>
<div>
  <h1 style="font-size:32px">Upgrade to <?= e($pl['name']) ?></h1>
  <p class="lede">$<?= (int)$pl['price'] ?>/month for <b><?= e($l['name']) ?></b>. Month to month; cancel any time.</p>
  <div class="grid g2">
    <div class="card">
      <h3>1. Pay securely</h3>
      <p class="muted small">Please include <b><?= e($l['name']) ?></b> in the payment note so we can match it.</p>
      <div style="display:grid;gap:10px">
        <?php if ($square): ?><a class="btn btn-blue btn-block" href="<?= e($square) ?>" target="_blank" rel="noopener"><?= icon('lock', 16) ?> Pay with card (Square)</a><?php endif; ?>
        <?php if ($paypal): ?><a class="btn btn-ghost btn-block" href="<?= e($paypal) ?>" target="_blank" rel="noopener">Pay with PayPal</a><?php endif; ?>
        <?php if (!$square && !$paypal): ?><div class="alert info" style="margin:0">Online payment links are being set up. Submit the form and we'll email you an invoice today.</div><?php endif; ?>
      </div>
    </div>
    <form class="card form" method="post" action="/account/upgrade/<?= e($key) ?>"><?= csrf_field() ?>
      <h3 style="margin:0">2. Tell us you've paid</h3>
      <div class="field"><label for="u-m">How did you pay?</label><select id="u-m" name="method"><?php if ($square): ?><option value="square">Square (card)</option><?php endif; ?><?php if ($paypal): ?><option value="paypal">PayPal</option><?php endif; ?><option value="invoice"><?= ($square || $paypal) ? 'Other / send me an invoice' : 'Send me an invoice' ?></option></select></div>
      <div class="field"><label for="u-r">Receipt or transaction number <small>(optional)</small></label><input id="u-r" name="reference" maxlength="120"></div>
      <div class="field"><label for="u-mo">Months</label><select id="u-mo" name="months"><option value="1">1 month · $<?= (int)$pl['price'] ?></option><option value="3">3 months · $<?= (int)$pl['price'] * 3 ?></option><option value="12">12 months · $<?= (int)$pl['price'] * 12 ?></option></select></div>
      <button class="btn btn-green" type="submit">Activate <?= e($pl['name']) ?></button>
      <p class="muted small" style="margin:0">We confirm payments within one business day, usually much faster.</p>
    </form>
  </div>
</div></div>
