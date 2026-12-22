<?php
/** Shared rich text editor. Vars: $edName, $edValue, $edOpts (array), $templates (optional) */
$edOpts = ($edOpts ?? []) + ['templates' => true, 'merge' => true, 'ai' => true, 'links' => true, 'min' => 220, 'placeholder' => 'Write your message…'];
$ql = MailHost::quickLinks();
$mf = MailHost::mergeFields();
$tpls = $edOpts['templates'] ? ($templates ?? MkCore::templates()) : [];
?>
<div class="mk-ed" data-editor>
  <div class="mk-tb" role="toolbar" aria-label="Formatting">
    <button type="button" data-cmd="bold" title="Bold (Ctrl+B)"><b>B</b></button>
    <button type="button" data-cmd="italic" title="Italic (Ctrl+I)"><i>I</i></button>
    <button type="button" data-cmd="underline" title="Underline (Ctrl+U)"><u>U</u></button>
    <span class="mk-tbs"></span>
    <button type="button" data-cmd="insertUnorderedList" title="Bulleted list"><svg viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1.2"/><circle cx="4.5" cy="12" r="1.2"/><circle cx="4.5" cy="18" r="1.2"/></svg></button>
    <button type="button" data-cmd="insertOrderedList" title="Numbered list"><svg viewBox="0 0 24 24"><path d="M10 6h10M10 12h10M10 18h10M4 5h1v3M4 11.5h1.6L4 14h2M4 17h2v2H4"/></svg></button>
    <button type="button" data-cmd="formatBlock" data-val="h3" title="Heading"><b>H</b></button>
    <span class="mk-tbs"></span>
    <button type="button" data-link title="Insert link"><svg viewBox="0 0 24 24"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg></button>
    <button type="button" data-button title="Insert a button"><svg viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="10" rx="4"/><path d="M8 12h8"/></svg></button>
    <?php if ($edOpts['links'] && $ql): ?>
    <div class="mk-dd"><button type="button" data-dd title="Quick links">Links ▾</button>
      <div class="mk-ddm" hidden><?php foreach ($ql as [$label, $href]): ?><button type="button" data-ql="<?= e($href) ?>" data-ql-label="<?= e($label) ?>"><?= e($label) ?><small><?= e(preg_replace('#^https?://#', '', $href)) ?></small></button><?php endforeach; ?>
        <p class="mk-ddn">Inserts a button. Hold Shift for a text link.</p></div></div>
    <?php endif; ?>
    <?php if ($edOpts['merge'] && $mf): ?>
    <div class="mk-dd"><button type="button" data-dd title="Personalize">{ } ▾</button>
      <div class="mk-ddm" hidden><?php foreach ($mf as $k => $label): ?><button type="button" data-merge="<?= e($k) ?>"><?= e($label) ?><small>{{<?= e($k) ?>}}</small></button><?php endforeach; ?></div></div>
    <?php endif; ?>
    <?php if ($tpls): ?>
    <div class="mk-dd"><button type="button" data-dd title="Insert a template">Templates ▾</button>
      <div class="mk-ddm mk-ddm-w" hidden><?php foreach ($tpls as $t): ?><button type="button" data-tpl="<?= (int)$t['id'] ?>" data-tpl-subject="<?= e($t['subject']) ?>"><?= e($t['name']) ?><small><?= e($t['category']) ?></small></button><?php endforeach; ?>
        <a class="mk-ddn" href="<?= MailHost::base() ?>/templates">Manage templates →</a></div>
      <script type="application/json" data-tpl-bodies><?= json_encode(array_column(array_map(fn($t) => ['id' => $t['id'], 'b' => $t['body_html']], $tpls), 'b', 'id'), JSON_HEX_TAG | JSON_HEX_AMP) ?></script></div>
    <?php endif; ?>
    <?php if ($edOpts['ai']): ?>
    <div class="mk-dd mk-dd-r"><button type="button" data-dd class="mk-aib" title="AI writing tools"><?= MailHost::icon('spark') ?> AI ▾</button>
      <div class="mk-ddm" hidden>
        <button type="button" data-ai-op="write">Write it for me…<small>Describe the email in a sentence</small></button>
        <button type="button" data-ai-op="polish">Polish<small>Clearer, more professional</small></button>
        <button type="button" data-ai-op="shorter">Make shorter</button>
        <button type="button" data-ai-op="friendlier">Make friendlier</button>
        <button type="button" data-ai-op="formal">Make more formal</button>
        <button type="button" data-ai-op="fix">Fix spelling &amp; grammar</button>
        <?php if (!MkCore::aiEnabled()): ?><p class="mk-ddn"><?php if (MailHost::canManage()): ?>Needs a Claude API key in <a href="<?= MailHost::base() ?>/settings#ai">settings</a>.<?php else: ?>AI writing isn't switched on yet<?php if (MailHost::supportUrl()): ?> — <a href="<?= e(MailHost::supportUrl()) ?>">ask your site administrator</a><?php endif; ?>.<?php endif; ?></p><?php endif; ?>
      </div></div>
    <?php endif; ?>
  </div>
  <div class="mk-area" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Message" data-ph="<?= e($edOpts['placeholder']) ?>" style="min-height:<?= (int)$edOpts['min'] ?>px"><?= $edValue ?></div>
  <textarea name="<?= e($edName) ?>" hidden><?= e($edValue) ?></textarea>
</div>
