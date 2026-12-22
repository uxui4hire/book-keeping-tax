<section class="sec"><div class="narrow" style="max-width:460px">
  <h1 style="font-size:34px">Reset your password</h1>
  <form class="form card" method="post" action="/forgot"><?= csrf_field() ?>
    <?php if (!empty($sent)): ?><div class="alert ok">If that email has an account, a reset link is on its way. It expires in one hour.</div><?php endif; ?>
    <div class="field"><label for="f-email">Email</label><input id="f-email" type="email" name="email" required autocomplete="username"></div>
    <button class="btn btn-blue btn-block" type="submit">Email me a reset link</button>
  </form>
</div></section>
