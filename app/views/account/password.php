<div class="wrap dash"><?php $tab = 'password'; require __DIR__ . '/_nav.php'; ?>
<div><h1 style="font-size:32px">Password</h1>
<form class="form card" method="post" action="/account/password" style="max-width:480px"><?= csrf_field() ?>
  <?php if (!empty($error)): ?><div class="alert bad"><?= e($error) ?></div><?php endif; ?>
  <div class="field"><label for="p-cur">Current password</label><input id="p-cur" type="password" name="current" required autocomplete="current-password"></div>
  <div class="field"><label for="p-new">New password</label><input id="p-new" type="password" name="password" required minlength="10" autocomplete="new-password"></div>
  <button class="btn btn-blue" type="submit">Change password</button>
</form></div></div>
