<section class="sec"><div class="narrow" style="max-width:460px">
  <h1 style="font-size:34px">Log in</h1>
  <p class="muted">Manage your listing, leads and upgrades.</p>
  <form class="form card" method="post" action="/login"><?= csrf_field() ?>
    <?php if (!empty($error)): ?><div class="alert bad"><?= e($error) ?></div><?php endif; ?>
    <div class="field"><label for="l-email">Email</label><input id="l-email" type="email" name="email" required autocomplete="username" value="<?= old('email') ?>"></div>
    <div class="field"><label for="l-pass">Password</label><input id="l-pass" type="password" name="password" required autocomplete="current-password"></div>
    <button class="btn btn-blue btn-block" type="submit">Log in</button>
    <p class="small muted" style="margin:0;display:flex;justify-content:space-between"><a href="/forgot">Forgot password?</a><a href="/list-your-practice">Create a free listing</a></p>
  </form>
</div></section>
