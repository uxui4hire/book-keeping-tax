<?php require_once APP . '/views/partials/ui.php';
$rank = plan_rank($l['plan']);
$where = $l['service_area'] === 'nationwide' ? 'Remote · serves clients nationwide' : trim(($l['city'] ?? '') . ', ' . Geo::stateName($l['state']), ', ') . ($l['service_area'] === 'state' ? ' · serves all of ' . Geo::stateName($l['state']) : '');
$crumbs = [['Home', '/'], ['Find a bookkeeper', '/bookkeepers']];
if ($l['state']) { $crumbs[] = [Geo::stateName($l['state']), Geo::stateUrl($l['state'])]; }
if ($cityRow) { $crumbs[] = [$cityRow['name'], Geo::cityUrl($cityRow)]; }
$crumbs[] = [$l['name'], null];
?>
<section class="ph">
  <div class="wrap">
    <?= ui_crumbs($crumbs) ?>
    <div class="prof">
      <div><?= listing_logo($l, 96) ?></div>
      <div>
        <div class="badges" style="margin-bottom:8px"><?= badge_for($l) ?></div>
        <h1><?= e($l['name']) ?></h1>
        <div class="meta muted" style="display:flex;gap:16px;flex-wrap:wrap"><span><?= icon('pin', 16) ?> <?= e($where) ?></span><?php if ($l['founded']): ?><span><?= icon('clock', 16) ?> In business since <?= e($l['founded']) ?></span><?php endif; ?></div>
      </div>
    </div>
  </div>
</section>
<section class="sec" style="padding-top:36px">
  <div class="wrap layout">
    <div>
      <?php if ($l['short']): ?><p class="lede" style="max-width:none"><?= e($l['short']) ?></p><?php endif; ?>
      <?php if ($l['description'] && $rank >= 1): ?><div class="prose" style="margin-bottom:26px"><?= nl2br(e($l['description'])) ?></div>
      <?php elseif ($l['description']): ?><div class="prose" style="margin-bottom:26px"><p><?= e(mb_strimwidth($l['description'], 0, 320, '…')) ?></p></div><?php endif; ?>

      <h2 style="font-size:22px">Services</h2>
      <div class="chips" style="margin-bottom:26px"><?php foreach ($l['services_list'] as $s): ?><a class="chip" href="/services/<?= e($s) ?>"><?= e(service_name($s)) ?></a><?php endforeach; ?></div>

      <?php if ($l['certs_list'] && $rank >= 1): ?>
        <h2 style="font-size:22px">Certifications</h2>
        <div class="chips" style="margin-bottom:26px"><?php foreach ($l['certs_list'] as $c): ?><span class="chip"><?= icon('shield', 13) ?> <?= e($c) ?></span><?php endforeach; ?></div>
      <?php endif; ?>

      <?php if ($l['site_status'] === 'live' && $l['site_host'] && $rank >= 3): ?>
        <div class="card" style="margin-bottom:26px;display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap">
          <div><b>Client portal &amp; website</b><div class="muted small">Existing clients can sign in to share documents and approve statements.</div></div>
          <a class="btn btn-blue btn-sm" href="https://<?= e($l['site_host']) ?>" rel="noopener"><?= icon('lock', 16) ?> Visit <?= e($l['site_host']) ?></a>
        </div>
      <?php endif; ?>

      <h2 style="font-size:22px" id="message">Send <?= e($l['name']) ?> a message</h2>
      <form class="form card" method="post" action="<?= e(Listings::url($l)) ?>/message" style="margin-bottom:30px">
        <?= csrf_field() . human_fields() ?>
        <div class="row2"><div class="field"><label for="m-name">Your name</label><input id="m-name" name="name" required autocomplete="name"></div><div class="field"><label for="m-email">Email</label><input id="m-email" type="email" name="email" required autocomplete="email"></div></div>
        <div class="row2"><div class="field"><label for="m-phone">Phone <small>(optional)</small></label><input id="m-phone" type="tel" name="phone" autocomplete="tel"></div><div class="field"><label for="m-biz">Business name <small>(optional)</small></label><input id="m-biz" name="business" autocomplete="organization"></div></div>
        <div class="field"><label for="m-msg">How can they help?</label><textarea id="m-msg" name="message" required rows="4"></textarea></div>
        <button class="btn btn-blue" type="submit"><?= icon('mail', 16) ?> Send message</button>
      </form>

      <?php if ($others): ?>
        <h2 style="font-size:22px">Other bookkeepers near <?= e($cityRow['name'] ?? Geo::stateName($l['state'])) ?></h2>
        <div class="list"><?php foreach ($others as $o) { echo ui_card($o); } ?></div>
      <?php endif; ?>
    </div>
    <aside class="side">
      <div class="card">
        <div class="kv">
          <?php if ($l['phone']): ?><div><?= icon('phone', 18) ?><a href="/go/phone/<?= (int)$l['id'] ?>" rel="nofollow"><b><?= e(phone_fmt($l['phone'])) ?></b></a></div><?php endif; ?>
          <?php if ($l['website'] && $rank >= 1): ?><div><?= icon('globe', 18) ?><a href="/go/web/<?= (int)$l['id'] ?>" rel="noopener" target="_blank"><?= e(preg_replace('#^https?://(www\.)?#', '', rtrim($l['website'], '/'))) ?></a></div><?php endif; ?>
          <?php if ($l['address'] && $rank >= 1): ?><div><?= icon('building', 18) ?><span><?= e($l['address']) ?><br><?= e(trim(($l['city'] ?? '') . ', ' . ($l['state'] ?? '') . ' ' . ($l['zip'] ?? ''))) ?></span></div><?php endif; ?>
          <?php $hours = $l['hours_list']; if (is_string($hours) && $hours !== '' && $rank >= 1): ?><div><?= icon('clock', 18) ?><span><?= e($hours) ?></span></div><?php endif; ?>
          <?php if ($l['languages']): ?><div><?= icon('globe', 18) ?><span>Languages: <?= e($l['languages']) ?></span></div><?php endif; ?>
          <?php if ($l['service_area'] === 'local' && $l['radius']): ?><div><?= icon('pin', 18) ?><span>Serves about <?= (int)$l['radius'] ?> miles around <?= e($l['city']) ?></span></div><?php endif; ?>
        </div>
        <div style="display:grid;gap:8px;margin-top:18px">
          <?php if ($l['phone']): ?><a class="btn btn-blue btn-block" href="/go/phone/<?= (int)$l['id'] ?>" rel="nofollow"><?= icon('phone', 16) ?> Call now</a><?php endif; ?>
          <a class="btn btn-ghost btn-block" href="#message"><?= icon('mail', 16) ?> Send a message</a>
        </div>
        <?php if ($l['socials_list'] && $rank >= 2): ?><div class="chips" style="margin-top:14px"><?php foreach ($l['socials_list'] as $k => $u): ?><a class="chip" href="<?= e($u) ?>" rel="noopener nofollow" target="_blank"><?= e(ucfirst($k)) ?></a><?php endforeach; ?></div><?php endif; ?>
      </div>
      <?php if (!$l['claimed']): ?>
        <div class="card"><h3 style="font-size:17px">Is this your business?</h3><p class="muted small">Claim this free listing to update details, add your logo and get messages.</p><a class="btn btn-green btn-block" href="/claim/<?= e($l['slug']) ?>">Claim this listing</a></div>
      <?php endif; ?>
      <p class="muted small">Listing details are provided by the business. Last updated <?= e(date('M j, Y', strtotime($l['updated_at'] ?: $l['created_at']))) ?>. <a href="/contact?about=<?= e($l['slug']) ?>" rel="nofollow">Report a problem</a></p>
    </aside>
  </div>
</section>
