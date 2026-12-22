<section class="sec"><div class="narrow" style="max-width:500px">
  <h1 style="font-size:34px">Set up the admin account</h1>
  <p class="muted">Enter the one-time setup code, then choose your login. This page only works once.</p>
  <form class="form card" method="post" action="/setup"><?= csrf_field() ?>
    <?php if (!empty($error)): ?><div class="alert bad"><?= e($error) ?></div><?php endif; ?>
    <div class="field"><label for="s-code">Setup code</label><input id="s-code" name="code" required autocomplete="one-time-code"></div>
    <div class="field"><label for="s-name">Your name</label><input id="s-name" name="name" required autocomplete="name"></div>
    <div class="field"><label for="s-email">Email</label><input id="s-email" type="email" name="email" required autocomplete="username"></div>
    <div class="field"><label for="s-pass">Password <small>(10+ characters, letters and numbers)</small></label><input id="s-pass" type="password" name="password" required minlength="10" autocomplete="new-password"></div>
    <button class="btn btn-blue btn-block" type="submit">Create admin account</button>
  </form>
</div></section>
