<?php /** Email settings for people who use email but don't manage mailboxes. @var ?array $edit @var array $accounts @var string $mk */
$cur = $edit; $help = MailHost::supportUrl();
?>
<div class="mk-page mk-split">
  <section class="mk-col">
    <div class="mk-ph"><h1>Email settings</h1></div>
    <h2 class="mk-h2">Mailboxes</h2>
    <?php if (!$accounts): ?>
      <div class="mk-card"><p><b>Email isn't connected yet.</b></p><p class="mk-mute">Your site administrator connects mailboxes and keeps the server settings working. Once it's done, your inbox shows up here.</p>
        <?php if ($help): ?><a class="mk-btn" href="<?= e($help) ?>">Ask to connect a mailbox</a><?php endif; ?></div>
    <?php endif; ?>
    <ul class="mk-cards mk-cards-s">
      <?php foreach ($accounts as $ac): $ok = MkCore::ready($ac) && empty($ac['last_error']); ?>
        <li class="<?= $cur && (int)$cur['id'] === (int)$ac['id'] ? 'on' : '' ?>"><a href="<?= $mk ?>/settings?id=<?= (int)$ac['id'] ?>"><b><?= e($ac['address']) ?><?= (int)$ac['is_default'] ? ' <span class="mk-chip">Default</span>' : '' ?></b>
          <span class="mk-st <?= $ok ? 'ok' : (MkCore::ready($ac) ? 'bad' : 'wait') ?>"><?= !MkCore::ready($ac) ? 'Waiting for setup' : ($ac['last_error'] ? 'Connection problem — your administrator has been notified on their next visit' : ($ac['last_sync'] ? 'Synced ' . e(relative_time((string)$ac['last_sync'])) : 'Connected')) ?></span></a></li>
      <?php endforeach; ?>
    </ul>
    <p class="mk-mute">Mailbox passwords, server settings and AI replies are managed by your site administrator.<?php if ($help): ?> <a href="<?= e($help) ?>">Request a change</a>.<?php endif; ?></p>
  </section>
  <section class="mk-col mk-col-w">
    <?php if ($cur): ?>
    <form method="post" action="<?= $mk ?>/settings" class="mk-form" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$cur['id'] ?>"><input type="hidden" name="section" value="signature">
      <h2 class="mk-h1"><?= e($cur['address']) ?></h2>
      <label class="mk-lf">Display name <small>(what people see in their inbox)</small><input name="name" value="<?= e($cur['name']) ?>" placeholder="e.g. <?= e(MailHost::me()['name'] ?: 'Your name') ?>"></label>
      <h3 class="mk-h2">Signature</h3>
      <?php $edName = 'signature'; $edValue = (string)$cur['signature']; $edOpts = ['templates' => false, 'merge' => false, 'ai' => false, 'links' => true, 'min' => 90, 'placeholder' => 'Name, title, phone…']; require __DIR__ . '/editor.php'; ?>
      <div class="mk-cpf"><button class="mk-btn mk-btn-lg" type="submit">Save signature</button></div>
    </form>
    <?php else: ?><div class="mk-empty"><?= MailHost::icon('settings', 34) ?><p>Your mailbox will appear here once it's connected.</p></div><?php endif; ?>
  </section>
</div>
