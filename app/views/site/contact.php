<?php require_once APP . '/views/partials/ui.php'; ?>
<section class="ph"><div class="wrap"><?= ui_crumbs([['Home', '/'], ['Contact', null]]) ?><h1>Contact us</h1><p class="lede">Questions about a listing, your account or partnering with us? Send a note and we'll reply within one business day.</p></div></section>
<section class="sec" style="padding-top:36px"><div class="wrap layout">
  <form class="form card" method="post" action="/contact"><?= csrf_field() . human_fields() ?>
    <?php if (!empty($sent)): ?><div class="alert ok">Thanks! Your message is on its way.</div><?php endif; ?>
    <?php if (!empty($error)): ?><div class="alert bad"><?= e($error) ?></div><?php endif; ?>
    <input type="hidden" name="about" value="<?= e($_GET['about'] ?? '') ?>">
    <div class="row2"><div class="field"><label for="c-name">Name</label><input id="c-name" name="name" required autocomplete="name"></div><div class="field"><label for="c-email">Email</label><input id="c-email" type="email" name="email" required autocomplete="email"></div></div>
    <div class="field"><label for="c-topic">Topic</label><select id="c-topic" name="topic"><option>General question</option><option>My listing</option><option<?= !empty($_GET['about']) ? ' selected' : '' ?>>Report a listing</option><option>Billing</option><option>Partnerships</option></select></div>
    <div class="field"><label for="c-msg">Message</label><textarea id="c-msg" name="message" required rows="6"></textarea></div>
    <button class="btn btn-blue" type="submit">Send message</button>
  </form>
  <aside class="side"><div class="card"><h3 style="font-size:17px">Looking for a bookkeeper?</h3><p class="muted small">Skip the inbox and get quotes directly from bookkeepers near you.</p><a class="btn btn-green btn-block" href="/get-quotes">Get free quotes</a></div></aside>
</div></section>
