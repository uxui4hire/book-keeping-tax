<?php require_once APP . '/views/partials/ui.php'; $l = []; $full = false; ?>
<section class="ph"><div class="wrap">
  <?= ui_crumbs([['Home', '/'], ['For bookkeepers', '/for-bookkeepers'], ['List your practice', null]]) ?>
  <h1>List your bookkeeping practice free</h1>
  <p class="lede">Takes about three minutes. Your listing goes live as soon as you confirm your email.<?= !empty($planWanted) && $planWanted !== 'free' ? ' After that you can activate <b>' . e(plan($planWanted)['name']) . '</b> from your dashboard.' : '' ?></p>
</div></section>
<section class="sec" style="padding-top:36px"><div class="wrap layout">
  <form class="form card" method="post" action="/list-your-practice" novalidate>
    <?= csrf_field() . human_fields() ?>
    <input type="hidden" name="plan" value="<?= e($planWanted ?? 'free') ?>">
    <?php if (!empty($err)): ?><div class="alert bad">Please fix the highlighted fields.</div><?php endif; ?>
    <h3 style="margin:0">Your practice</h3>
    <?php require APP . '/views/partials/listing_form.php'; ?>
    <h3 style="margin:10px 0 0">Your login</h3>
    <div class="row2">
      <div class="field"><label for="u-email">Login email</label><input id="u-email" type="email" name="login_email" value="<?= old('login_email') ?>" required autocomplete="email"><?= !empty($err['login_email']) ? '<div class="err">' . e($err['login_email']) . '</div>' : '' ?></div>
      <div class="field"><label for="u-pass">Password <small>(10+ characters, letters and numbers)</small></label><input id="u-pass" type="password" name="password" required minlength="10" autocomplete="new-password"><?= !empty($err['password']) ? '<div class="err">' . e($err['password']) . '</div>' : '' ?></div>
    </div>
    <label class="checks" style="display:flex;gap:8px;font-size:14px"><input type="checkbox" name="agree" value="1" required<?= !empty($_POST['agree']) ? ' checked' : '' ?>> <span>I own or work for this business and agree to the <a href="/terms" target="_blank">terms</a>.</span></label>
    <?= !empty($err['agree']) ? '<div class="err">' . e($err['agree']) . '</div>' : '' ?>
    <button class="btn btn-green btn-lg" type="submit">Create my free listing <?= icon('arrow', 16) ?></button>
    <p class="muted small" style="margin:0">Already listed? <a href="/login">Log in</a> or find your business and click "Claim this listing."</p>
  </form>
  <aside class="side">
    <div class="card"><h3 style="font-size:17px">What you get free</h3><ul class="plan" style="border:0;padding:0;margin:0"><?php foreach (plan('free')['features'] as $f): ?><li><?= icon('check', 17) ?><span><?= e($f) ?></span></li><?php endforeach; ?></ul></div>
    <div class="card"><h3 style="font-size:17px">Want more visibility?</h3><p class="muted small">Featured from $<?= plan('featured')['price'] ?>/mo, Premium from $<?= plan('premium')['price'] ?>/mo with quote requests, and Premium + Website at $<?= plan('website')['price'] ?>/mo.</p><a class="link-arrow" href="/pricing">Compare plans <?= icon('arrow', 16) ?></a></div>
  </aside>
</div></section>
