<div class="wrap dash"><?php $tab = 'home'; require __DIR__ . '/_nav.php'; ?>
<div>
  <h1 style="font-size:32px">Hi<?= $me['name'] ? ', ' . e(explode(' ', $me['name'])[0]) : '' ?></h1>
  <?php if (!$l): ?>
    <div class="empty"><h3>You don't have a listing yet</h3><a class="btn btn-green" href="/list-your-practice">Create your free listing</a></div>
  <?php else: ?>
    <?php if ($l['status'] === 'pending'): ?><div class="alert info"><?= $me['verified_at'] ? 'Your listing is waiting for a quick review and will go live shortly.' : 'Confirm your email to publish your listing. Check your inbox for the link.' ?> <?php if (!$me['verified_at']): ?><form method="post" action="/account/resend" style="display:inline"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Resend email</button></form><?php endif; ?></div><?php endif; ?>
    <?php if (!empty($pendingPay)): ?><div class="alert info">We received your <?= e(plan($pendingPay['plan'])['name']) ?> payment note and are confirming it now. You'll get an email when it's live.</div><?php endif; ?>
    <div class="kpis">
      <div class="kpi"><b><?= number_format($s['views']) ?></b><span>Profile views (30 days)</span></div>
      <div class="kpi"><b><?= number_format($s['phone']) ?></b><span>Call clicks</span></div>
      <div class="kpi"><b><?= number_format($s['web']) ?></b><span>Website clicks</span></div>
      <div class="kpi"><b><?= number_format($s['leads']) ?></b><span>Leads &amp; messages</span></div>
    </div>
    <div class="grid g2">
      <div class="card"><div class="eyebrow">Your plan</div><h3><?= e(plan($l['plan'])['name']) ?></h3>
        <p class="muted small"><?= $l['plan'] === 'free' ? 'Upgrade to show your logo and website, rank above free listings and receive quote requests.' : 'Renews ' . e(date('M j, Y', strtotime((string)$l['plan_expires']))) . '.' ?></p>
        <a class="btn <?= $l['plan'] === 'free' ? 'btn-green' : 'btn-ghost' ?> btn-sm" href="/account/plan"><?= $l['plan'] === 'free' ? 'See upgrades' : 'Manage plan' ?></a></div>
      <div class="card"><div class="eyebrow">Listing checklist</div>
        <?php $todo = ['Add a one-line summary' => (bool)$l['short'], 'Pick your services' => (bool)$l['services_list'], 'Add your phone' => (bool)$l['phone'], 'Write an about section' => (bool)$l['description'], 'Upload your logo' => (bool)$l['logo']]; ?>
        <ul class="plan" style="border:0;padding:0;margin:0"><?php foreach ($todo as $t => $done): ?><li style="<?= $done ? 'opacity:.55' : '' ?>"><?= icon($done ? 'check' : 'arrow', 17) ?><span><?= e($t) ?></span></li><?php endforeach; ?></ul>
        <a class="btn btn-blue btn-sm" href="/account/listing" style="margin-top:12px">Edit listing</a></div>
    </div>
    <?php if ($l['plan'] !== 'premium' && $l['plan'] !== 'website' && $missed): ?>
      <div class="alert info" style="margin-top:18px"><?= plural($missed, 'business') ?> near you asked for quotes in the last 30 days. Premium listings receive these requests. <a href="/account/plan">Upgrade to Premium</a></div>
    <?php endif; ?>
  <?php endif; ?>
</div></div>
