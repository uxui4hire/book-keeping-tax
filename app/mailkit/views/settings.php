<?php /** @var ?array $edit @var bool $adding @var ?array $test @var array $accounts @var string $mk */
$d = MailHost::serverDefaults();
$cur = $edit ?: ($adding ? ['id' => 0, 'address' => MailHost::suggestedAddress(), 'name' => MailHost::brand()['name'], 'signature' => MailHost::defaultSignature(), 'username' => '', 'secret' => '',
    'imap_host' => $d['imap_host'], 'imap_port' => $d['imap_port'], 'imap_secure' => $d['imap_secure'], 'smtp_host' => $d['smtp_host'], 'smtp_port' => $d['smtp_port'], 'smtp_secure' => $d['smtp_secure'], 'verify_tls' => 1, 'is_default' => 0, 'last_error' => null, 'last_sync' => null] : null);
$hasKey = (bool)MailHost::aiKey();
?>
<div class="mk-page mk-split">
  <section class="mk-col">
    <div class="mk-ph"><h1>Email settings</h1><a class="mk-btn" href="<?= $mk ?>/settings?add=1">Connect mailbox</a></div>
    <h2 class="mk-h2">Mailboxes</h2>
    <?php if (!$accounts): ?><p class="mk-mute">Connect your mailbox to send and receive from this dashboard.</p><?php endif; ?>
    <ul class="mk-cards mk-cards-s">
      <?php foreach ($accounts as $ac): $ok = MkCore::ready($ac) && empty($ac['last_error']); ?>
        <li class="<?= $cur && (int)$cur['id'] === (int)$ac['id'] ? 'on' : '' ?>"><a href="<?= $mk ?>/settings?id=<?= (int)$ac['id'] ?>"><b><?= e($ac['address']) ?><?= (int)$ac['is_default'] ? ' <span class="mk-chip">Default</span>' : '' ?></b>
          <span class="mk-st <?= $ok ? 'ok' : (MkCore::ready($ac) ? 'bad' : 'wait') ?>"><?= !MkCore::ready($ac) ? 'Needs password' : ($ac['last_error'] ? 'Problem: ' . e($ac['last_error']) : ($ac['last_sync'] ? 'Synced ' . e(relative_time((string)$ac['last_sync'])) : 'Connected')) ?></span></a></li>
      <?php endforeach; ?>
    </ul>
    <h2 class="mk-h2" id="ai">AI replies</h2>
    <form method="post" action="<?= $mk ?>/settings" class="mk-form mk-card">
      <?= csrf_field() ?><input type="hidden" name="section" value="ai">
      <p class="mk-mute">AI drafting uses your own Claude API key (from <a href="https://console.anthropic.com/settings/keys" target="_blank" rel="noopener">console.anthropic.com</a>). Each draft costs a fraction of a cent. The key is stored encrypted.</p>
      <label class="mk-lf">Claude API key <?= $hasKey ? '<span class="mk-chip mk-chip-ok">Saved</span>' : '' ?><input type="password" name="ai_key" autocomplete="off" placeholder="<?= $hasKey ? 'Saved — paste a new key to replace it' : 'sk-ant-…' ?>"></label>
      <label class="mk-lf">Model<select name="ai_model"><?php foreach (['claude-haiku-5-5' => 'Fast (Haiku)', 'claude-sonnet-5-5' => 'Best writing (Sonnet)'] as $k => $l): ?><option value="<?= e($k) ?>"<?= MailHost::aiModel() === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
      <div class="mk-cpf"><button class="mk-btn" type="submit">Save</button><?php if ($hasKey): ?><button class="mk-link mk-danger" type="submit" name="clear_key" value="1">Remove key</button><?php endif; ?></div>
    </form>
  </section>
  <section class="mk-col mk-col-w">
    <?php if ($cur): ?>
    <form method="post" action="<?= $mk ?>/settings" class="mk-form" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$cur['id'] ?>">
      <h2 class="mk-h1"><?= $cur['id'] ? e($cur['address']) : 'Connect a mailbox' ?></h2>
      <?php if ($test && (int)$test['id'] === (int)$cur['id']): ?>
        <div class="mk-test <?= $test['ok'] ? 'ok' : 'bad' ?>"><b><?= $test['ok'] ? 'Connection works' : 'Connection problem' ?></b><span>Incoming (IMAP): <?= e($test['imap']) ?></span><span>Outgoing (SMTP): <?= e($test['smtp']) ?></span></div>
      <?php elseif (!empty($cur['last_error'])): ?><div class="mk-test bad"><b>Last sync failed</b><span><?= e($cur['last_error']) ?></span></div><?php endif; ?>
      <?php if (!$cur['id']): ?><p class="mk-mute">Use the mailbox address and password from your email host. For mailboxes hosted at 20i the server settings below are already filled in.</p><?php endif; ?>
      <div class="mk-row2">
        <label class="mk-lf">Email address<input type="email" name="address" value="<?= e($cur['address']) ?>" required></label>
        <label class="mk-lf">Display name<input name="name" value="<?= e($cur['name']) ?>" placeholder="e.g. <?= e(MailHost::me()['name'] ?: 'Your name') ?>"></label>
      </div>
      <label class="mk-lf">Mailbox password <?= MkCore::ready($cur) ? '<span class="mk-chip mk-chip-ok">Saved</span>' : '' ?>
        <input type="password" name="password" autocomplete="new-password" placeholder="<?= MkCore::ready($cur) ? 'Saved — type a new one to change it' : 'The password you set for this mailbox' ?>"></label>
      <h3 class="mk-h2">Signature</h3>
      <?php $edName = 'signature'; $edValue = (string)$cur['signature']; $edOpts = ['templates' => false, 'merge' => false, 'ai' => false, 'links' => true, 'min' => 90, 'placeholder' => 'Name, title, phone…']; require __DIR__ . '/editor.php'; ?>
      <label class="mk-check"><input type="checkbox" name="is_default" value="1" <?= (int)$cur['is_default'] ? 'checked' : '' ?>> Use as the default “From” address</label>
      <details class="mk-adv"><summary>Server settings</summary>
        <div class="mk-row3"><label class="mk-lf">Incoming (IMAP) server<input name="imap_host" value="<?= e($cur['imap_host']) ?>"></label><label class="mk-lf">Port<input name="imap_port" value="<?= (int)$cur['imap_port'] ?>" inputmode="numeric"></label>
          <label class="mk-lf">Security<select name="imap_secure"><?php foreach (['ssl' => 'SSL/TLS', 'starttls' => 'STARTTLS', 'none' => 'None'] as $k => $l): ?><option value="<?= $k ?>"<?= $cur['imap_secure'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label></div>
        <div class="mk-row3"><label class="mk-lf">Outgoing (SMTP) server<input name="smtp_host" value="<?= e($cur['smtp_host']) ?>"></label><label class="mk-lf">Port<input name="smtp_port" value="<?= (int)$cur['smtp_port'] ?>" inputmode="numeric"></label>
          <label class="mk-lf">Security<select name="smtp_secure"><?php foreach (['ssl' => 'SSL/TLS', 'starttls' => 'STARTTLS', 'none' => 'None'] as $k => $l): ?><option value="<?= $k ?>"<?= $cur['smtp_secure'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label></div>
        <label class="mk-lf">Login user name <small>(usually the email address)</small><input name="username" value="<?= e($cur['username']) ?>"></label>
        <input type="hidden" name="verify_tls" value="<?= (int)$cur['verify_tls'] ?>">
      </details>
      <div class="mk-cpf"><button class="mk-btn mk-btn-lg" type="submit"><?= $cur['id'] ? 'Save &amp; test' : 'Connect mailbox' ?></button>
        <?php if ($cur['id']): ?><button class="mk-link mk-danger" type="submit" name="delete" value="1" data-confirm="Disconnect this mailbox from the dashboard? Mail stays on the server.">Disconnect</button><?php endif; ?></div>
    </form>
    <?php else: ?><div class="mk-empty"><?= MailHost::icon('settings', 34) ?><p>Choose a mailbox to edit.</p></div><?php endif; ?>
  </section>
</div>
