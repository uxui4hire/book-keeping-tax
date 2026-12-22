<div class="wrap dash"><?php $tab = 'leads'; require __DIR__ . '/_nav.php'; ?>
<div>
  <h1 style="font-size:32px">Leads &amp; messages</h1>
  <?php if (!$leads): ?><div class="empty"><h3>No messages yet</h3><p class="muted">Messages from your profile and quote requests (Premium) appear here and in your inbox.</p></div>
  <?php else: ?><div class="tw"><table class="t"><thead><tr><th>When</th><th>Type</th><th>From</th><th>Needs</th><th>Message</th></tr></thead><tbody>
    <?php foreach ($leads as $r): ?><tr><td><?= e(relative_time($r['created_at'])) ?></td><td><span class="pill <?= $r['kind'] === 'quote' ? 'g' : '' ?>"><?= $r['kind'] === 'quote' ? 'Quote request' : 'Message' ?></span></td>
      <td><b><?= e($r['name']) ?></b><br><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?= $r['phone'] ? '<br>' . e($r['phone']) : '' ?><?= $r['business'] ? '<br><span class="muted">' . e($r['business']) . '</span>' : '' ?></td>
      <td><?= e(implode(', ', array_map('service_name', json_decode((string)$r['services'], true) ?: []))) ?></td><td><?= nl2br(e(mb_strimwidth((string)$r['message'], 0, 400, '…'))) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</div></div>
