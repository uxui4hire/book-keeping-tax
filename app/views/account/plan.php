<?php require_once APP . '/views/partials/ui.php'; ?>
<div class="wrap dash"><?php $tab = 'plan'; require __DIR__ . '/_nav.php'; ?>
<div>
  <h1 style="font-size:32px">Plan &amp; upgrades</h1>
  <p class="muted">You're on <b><?= e(plan($l['plan'])['name']) ?></b><?= $l['plan'] !== 'free' && $l['plan_expires'] ? ', paid through ' . e(date('M j, Y', strtotime($l['plan_expires']))) : '' ?>.</p>
  <?= ui_plans($l['plan'], true) ?>
  <?php if ($payments): ?><h2 style="font-size:20px;margin-top:30px">Payment history</h2><div class="tw"><table class="t"><thead><tr><th>Date</th><th>Plan</th><th>Amount</th><th>Method</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($payments as $pm): ?><tr><td><?= e(date('M j, Y', strtotime($pm['created_at']))) ?></td><td><?= e(plan($pm['plan'])['name']) ?></td><td>$<?= number_format((float)$pm['amount'], 2) ?></td><td><?= e(ucfirst((string)$pm['method'])) ?></td><td><span class="pill <?= $pm['status'] === 'confirmed' ? 'g' : ($pm['status'] === 'rejected' ? 'r' : 'y') ?>"><?= e($pm['status']) ?></span></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</div></div>
