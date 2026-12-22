<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="ph"><div class="wrap"><?= ui_crumbs([['Home', '/'], [$l['name'], Listings::url($l)], ['Claim', null]]) ?><h1>Claim <?= e($l['name']) ?></h1><p class="lede">Verify that you own this business to manage the listing, add your logo and receive messages.</p></div></section>
<section class="sec" style="padding-top:36px"><div class="wrap layout">
  <form class="form card" method="post" action="/claim/<?= e($l['slug']) ?>"><?= csrf_field() . human_fields() ?>
    <?php if (!empty($error)): ?><div class="alert bad"><?= e($error) ?></div><?php endif; ?>
    <?php if (!$me): ?>
      <div class="row2"><div class="field"><label for="c-name">Your name</label><input id="c-name" name="name" required autocomplete="name" value="<?= old('name') ?>"></div><div class="field"><label for="c-email">Email</label><input id="c-email" type="email" name="email" required autocomplete="email" value="<?= old('email') ?>"></div></div>
      <div class="field"><label for="c-pass">Choose a password <small>(10+ characters)</small></label><input id="c-pass" type="password" name="password" required minlength="10" autocomplete="new-password"></div>
    <?php else: ?><p>Claiming as <b><?= e($me['email']) ?></b>.</p><?php endif; ?>
    <div class="field"><label for="c-note">How can we verify you? <small>(e.g. your role, a business email or phone we can call)</small></label><textarea id="c-note" name="note" rows="3" required></textarea></div>
    <p class="muted small" style="margin:0"><?= $l['email'] ? 'If you sign up with an email at the same domain as this listing, we can approve you instantly.' : 'Our team reviews claims within one business day.' ?></p>
    <button class="btn btn-green" type="submit">Submit claim</button>
  </form>
  <aside class="side"><div class="card"><?= ui_card($l) ?></div></aside>
</div></section>
