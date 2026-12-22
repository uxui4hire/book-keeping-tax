<section class="sec"><div class="narrow" style="max-width:460px">
  <h1 style="font-size:34px">Choose a new password</h1>
  <form class="form card" method="post"><?= csrf_field() ?>
    <?php if (!empty($error)): ?><div class="alert bad"><?= e($error) ?></div><?php endif; ?>
    <div class="field"><label for="r-pass">New password <small>(10+ characters, letters and numbers)</small></label><input id="r-pass" type="password" name="password" required minlength="10" autocomplete="new-password"></div>
    <button class="btn btn-blue btn-block" type="submit">Save password</button>
  </form>
</div></section>
