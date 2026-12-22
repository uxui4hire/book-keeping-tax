<?php $tab = $tab ?? 'home'; $nl = Auth::listing(); $items = [['home', '/account', 'chart', 'Overview'], ['listing', '/account/listing', 'book', 'My listing'], ['leads', '/account/leads', 'quote', 'Leads & messages'], ['plan', '/account/plan', 'star', 'Plan & upgrades']];
if ($nl && plan_rank($nl['plan']) >= 3) { $items[] = ['website', '/account/website', 'globe', 'My website']; }
$items[] = ['password', '/account/password', 'lock', 'Password']; ?>
<nav class="dnav" aria-label="Account">
  <?php foreach ($items as [$nk, $nhref, $nic, $nlabel]): ?><a href="<?= $nhref ?>" class="<?= $tab === $nk ? 'on' : '' ?>"><?= icon($nic, 18) ?> <?= e($nlabel) ?></a><?php endforeach; ?>
  <?php if ($nl): ?><a href="<?= e(Listings::url($nl)) ?>"><?= icon('eye', 18) ?> View public listing</a><?php endif; ?>
  <form method="post" action="/logout" style="margin-top:8px"><?= csrf_field() ?><button class="btn btn-ghost btn-sm btn-block" type="submit">Log out</button></form>
</nav>
