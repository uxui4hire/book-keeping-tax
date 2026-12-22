<?php /** @var array $sends @var ?array $view @var array $audiences @var array $templates @var array $failures @var bool $new @var string $mk */
$status = ['queued' => 'Queued', 'sending' => 'Sending', 'paused' => 'Paused', 'done' => 'Sent'];
?>
<div class="mk-page mk-split">
  <section class="mk-col">
    <div class="mk-ph"><h1>Bulk email</h1><a class="mk-btn" href="<?= $mk ?>/bulk?new=1">New bulk email</a></div>
    <p class="mk-mute">Send one branded email to a group, personalised for each person. Everyone gets an unsubscribe link, and people who unsubscribe are skipped automatically.</p>
    <?php if (!$sends): ?><div class="mk-empty mk-empty-s"><p>No bulk emails yet.</p></div><?php endif; ?>
    <ul class="mk-cards mk-cards-s">
      <?php foreach ($sends as $s): $pct = $s['total'] ? round(($s['sent'] + $s['failed']) / $s['total'] * 100) : 100; ?>
        <li class="<?= $view && (int)$view['id'] === (int)$s['id'] ? 'on' : '' ?>"><a href="<?= $mk ?>/bulk?id=<?= (int)$s['id'] ?>"><b><?= e($s['name']) ?></b>
          <span><?= e($audiences[$s['audience']][0] ?? $s['audience']) ?> · <?= (int)$s['sent'] ?>/<?= (int)$s['total'] ?> sent<?= (int)$s['failed'] ? ' · ' . (int)$s['failed'] . ' failed' : '' ?></span>
          <span class="mk-prog"><i style="width:<?= $pct ?>%"></i></span><time><?= e($status[$s['status']] ?? $s['status']) ?> · <?= e(relative_time((string)$s['created_at'])) ?></time></a></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="mk-col mk-col-w">
    <?php if ($view && !$new): $pct = $view['total'] ? round(($view['sent'] + $view['failed']) / $view['total'] * 100) : 100; ?>
      <div class="mk-bulkview" data-bulk="<?= (int)$view['id'] ?>" data-status="<?= e($view['status']) ?>">
        <h2 class="mk-h1"><?= e($view['name']) ?></h2>
        <p class="mk-mute">To <?= e($audiences[$view['audience']][0] ?? $view['audience']) ?> · subject “<?= e($view['subject']) ?>”</p>
        <div class="mk-bstats"><div><b data-b-sent><?= (int)$view['sent'] ?></b><span>sent</span></div><div><b data-b-total><?= (int)$view['total'] ?></b><span>recipients</span></div><div><b data-b-failed><?= (int)$view['failed'] ?></b><span>failed</span></div></div>
        <div class="mk-prog mk-prog-l"><i data-b-bar style="width:<?= $pct ?>%"></i></div>
        <p data-b-msg class="mk-mute"><?= $view['status'] === 'done' ? 'Finished ' . e(relative_time((string)$view['finished_at'])) . '.' : 'Sending in small batches so your mailbox stays in good standing. You can leave this page; sending continues on the next scheduled run.' ?></p>
        <?php if ($view['status'] !== 'done'): ?><div class="mk-cpf"><button class="mk-btn mk-btn-g" type="button" data-b-toggle><?= $view['status'] === 'paused' ? 'Resume' : 'Pause' ?></button></div><?php endif; ?>
        <?php if ($failures): ?><h3 class="mk-h2">Failed</h3><ul class="mk-fails"><?php foreach ($failures as $f): ?><li><b><?= e($f['email']) ?></b> <span class="mk-mute"><?= e($f['error']) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
        <h3 class="mk-h2">Message</h3>
        <div class="mk-pvf"><iframe class="mk-pvi" data-static-preview data-subject="<?= e($view['subject']) ?>" data-html="<?= e($view['body_html']) ?>" sandbox="allow-same-origin allow-popups" title="Preview"></iframe></div>
      </div>
    <?php else: ?>
      <form class="mk-form" data-bulkform method="post" action="<?= $mk ?>/bulk">
        <?= csrf_field() ?>
        <h2 class="mk-h1">New bulk email</h2>
        <div class="mk-row2">
          <label class="mk-lf">Send to
            <select name="audience" data-audience required><option value="">Choose a group…</option>
              <?php foreach ($audiences as $k => [$label, $n]): ?><option value="<?= e($k) ?>"><?= e($label) ?> (<?= (int)$n ?>)</option><?php endforeach; ?></select></label>
          <label class="mk-lf">From<select name="account_id"><?php foreach ($accounts as $ac): ?><option value="<?= (int)$ac['id'] ?>"<?= MkCore::ready($ac) ? '' : ' disabled' ?>><?= e($ac['address']) ?></option><?php endforeach; ?></select></label>
        </div>
        <label class="mk-lf">Subject<input name="subject" required placeholder="e.g. Your year-end checklist, {{first_name}}"></label>
        <label class="mk-lf">Internal name <small>(only you see this)</small><input name="name" placeholder="e.g. December newsletter"></label>
        <?php $edName = 'html'; $edValue = '<p>Hi {{first_name|there}},</p><p></p>'; $edOpts = ['min' => 240]; require __DIR__ . '/editor.php'; ?>
        <div class="mk-pvh"><h3 class="mk-h2">Preview</h3><div class="mk-seg"><button type="button" class="on" data-pv="desktop">Desktop</button><button type="button" data-pv="mobile">Mobile</button></div></div>
        <div class="mk-pvf" data-pv-wrap><iframe class="mk-pvi" data-pv-frame data-bulk-preview title="Email preview" sandbox="allow-same-origin allow-popups"></iframe></div>
        <div class="mk-cpf">
          <button class="mk-btn mk-btn-lg" type="submit" data-confirm-bulk>Send to group</button>
          <button class="mk-btn mk-btn-g" type="button" data-bulk-test>Send test to me</button>
          <span class="mk-mute" data-aud-n></span>
        </div>
      </form>
    <?php endif; ?>
  </section>
</div>
