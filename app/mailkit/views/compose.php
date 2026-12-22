<?php
/** @var array $d @var ?array $orig @var array $accounts @var array $templates @var string $mk */
$origAtts = $orig ? array_values(array_filter(json_decode((string)$orig['atts'], true) ?: [], fn($x) => empty($x['inline']))) : [];
?>
<form class="mk-cp" data-compose method="post" action="<?= $mk ?>/send" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="reply_id" value="<?= (int)$d['reply_id'] ?>"><input type="hidden" name="mode" value="<?= e($d['mode']) ?>">
  <input type="hidden" name="draft_id" value="<?= (int)$d['draft_id'] ?>"><input type="hidden" name="template_id" value="<?= (int)$d['template_id'] ?>">
  <div class="mk-cpl">
    <div class="mk-cph">
      <h1><?= e($title) ?></h1>
      <span class="mk-mute" data-draft-status><?= $d['draft_id'] ? 'Draft' : '' ?></span>
      <a class="mk-ib" href="<?= $orig ? $mk . '?m=' . (int)$orig['id'] . '&f=' . e($orig['role']) : $mk ?>" title="Close" aria-label="Close"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg></a>
    </div>
    <div class="mk-fields">
      <label class="mk-f"><span>From</span>
        <select name="account_id"><?php foreach ($accounts as $ac): ?><option value="<?= (int)$ac['id'] ?>"<?= (int)$ac['id'] === (int)$d['account_id'] ? ' selected' : '' ?><?= MkCore::ready($ac) ? '' : ' disabled' ?>><?= e($ac['name'] . ' <' . $ac['address'] . '>') ?><?= MkCore::ready($ac) ? '' : ' (needs password)' ?></option><?php endforeach; ?></select></label>
      <label class="mk-f mk-f-to"><span>To</span><input name="to" value="<?= e($d['to']) ?>" autocomplete="off" data-ac placeholder="Name or email — clients and leads autocomplete" required>
        <button type="button" class="mk-link" data-show-cc <?= $d['cc'] || $d['bcc'] ? 'hidden' : '' ?>>Cc / Bcc</button></label>
      <label class="mk-f" data-cc <?= $d['cc'] || $d['bcc'] ? '' : 'hidden' ?>><span>Cc</span><input name="cc" value="<?= e($d['cc']) ?>" autocomplete="off" data-ac></label>
      <label class="mk-f" data-cc <?= $d['cc'] || $d['bcc'] ? '' : 'hidden' ?>><span>Bcc</span><input name="bcc" value="<?= e($d['bcc']) ?>" autocomplete="off" data-ac></label>
      <label class="mk-f"><span>Subject</span><input name="subject" value="<?= e($d['subject']) ?>" placeholder="Subject" maxlength="300"></label>
    </div>
    <?php $edName = 'html'; $edValue = $d['html']; $edOpts = ['min' => 260]; require __DIR__ . '/editor.php'; ?>
    <?php if ($orig && $d['mode'] !== 'new'): ?>
      <details class="mk-orig"><summary><?= $d['mode'] === 'forward' ? 'Forwarded message' : 'Quoted message' ?> from <?= e($orig['from_name'] ?: $orig['from_email']) ?> · <?= e(date('M j, g:i A', strtotime((string)$orig['date']))) ?></summary>
        <iframe class="mk-frame" sandbox="allow-same-origin allow-popups" src="<?= $mk ?>/frame/<?= (int)$orig['id'] ?>" title="Original message"></iframe></details>
      <label class="mk-check"><input type="checkbox" name="no_quote" value="1"> Don't include the original message</label>
      <?php if ($d['mode'] === 'forward' && $origAtts): ?><label class="mk-check"><input type="checkbox" name="fwd_atts" value="1" checked> Include <?= count($origAtts) ?> attachment<?= count($origAtts) > 1 ? 's' : '' ?> from the original (<?= e(implode(', ', array_column($origAtts, 'name'))) ?>)</label><?php endif; ?>
    <?php endif; ?>
    <div class="mk-drop" data-drop>
      <input type="file" name="files[]" multiple id="mkFiles" hidden>
      <label for="mkFiles" class="mk-link"><?= MailHost::icon('clip') ?> Attach files</label> <span class="mk-mute">or drop them here · up to 20 MB</span>
      <ul class="mk-files" data-files></ul>
    </div>
    <div class="mk-cpf">
      <button class="mk-btn mk-btn-lg" type="submit" data-send><?= MailHost::icon('send') ?> Send</button>
      <button class="mk-btn mk-btn-g" type="button" data-test title="Sends this email only to you">Send test to me</button>
      <button class="mk-btn mk-btn-g" type="button" data-save-draft>Save draft</button>
      <label class="mk-switch" title="Wrap the message in your branded email layout (logo, colours, footer)"><input type="checkbox" name="branded" value="1" <?= (int)$d['branded'] ? 'checked' : '' ?> data-branded><span></span> Branded layout</label>
      <button class="mk-link mk-danger" type="button" data-discard>Discard</button>
    </div>
  </div>
  <aside class="mk-pv" aria-label="Preview">
    <div class="mk-pvh"><h2>Preview</h2>
      <div class="mk-seg" role="tablist"><button type="button" class="on" data-pv="desktop">Desktop</button><button type="button" data-pv="mobile">Mobile</button></div></div>
    <div class="mk-inboxline"><span class="mk-av" style="--h:150"><?= e(strtoupper(mb_substr(MailHost::brand()['name'], 0, 1))) ?></span><div><b data-pv-from></b><span data-pv-subject></span><small data-pv-snip></small></div></div>
    <div class="mk-pvf" data-pv-wrap><iframe class="mk-pvi" data-pv-frame title="Email preview" sandbox="allow-same-origin allow-popups"></iframe></div>
    <p class="mk-mute mk-pvn">Personal fields like {{first_name}} are filled in for the first recipient.</p>
  </aside>
</form>
