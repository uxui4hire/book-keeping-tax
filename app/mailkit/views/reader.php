<?php
/** @var array $m @var array $thread @var array $suggest @var bool $ai @var string $mk */
$fmtFull = fn(string $d) => date('M j, Y, g:i A', strtotime($d) ?: time());
$last = end($thread) ?: $m;
$sz = function (int $b): string { return $b > 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, round($b / 1024)) . ' KB'; };
$addrList = function (?string $json): string {
    $l = json_decode((string)$json, true) ?: [];
    return implode(', ', array_map(fn($x) => $x['name'] ? $x['name'] . ' <' . $x['email'] . '>' : $x['email'], $l));
};
?>
<article class="mk-thread" data-msg="<?= (int)$m['id'] ?>">
  <header class="mk-th">
    <button class="mk-ib mk-backlist" type="button" data-backlist aria-label="Back to list"><svg viewBox="0 0 24 24"><path d="M15 6l-6 6 6 6"/></svg></button>
    <div class="mk-tools" role="toolbar" aria-label="Message actions">
      <?php if ($m['role'] !== 'archive'): ?><button type="button" data-act="archive" title="Archive"><?= MailHost::icon('archive') ?></button><?php else: ?><button type="button" data-act="inbox" title="Move to Inbox"><?= MailHost::icon('inbox') ?></button><?php endif; ?>
      <?php if ($m['role'] !== 'junk'): ?><button type="button" data-act="junk" title="Report spam"><?= MailHost::icon('junk') ?></button><?php else: ?><button type="button" data-act="inbox" title="Not spam"><?= MailHost::icon('inbox') ?></button><?php endif; ?>
      <button type="button" data-act="<?= $m['role'] === 'trash' ? 'delete' : 'trash' ?>" title="<?= $m['role'] === 'trash' ? 'Delete forever' : 'Delete' ?>"<?= $m['role'] === 'trash' ? ' data-confirm="Delete this message forever?"' : '' ?>><?= MailHost::icon('trash') ?></button>
      <button type="button" data-act="unread" title="Mark unread"><?= MailHost::icon('unread') ?></button>
      <button type="button" data-act="<?= (int)$m['flagged'] ? 'unstar' : 'star' ?>" title="Star" class="<?= (int)$m['flagged'] ? 'on' : '' ?>"><svg viewBox="0 0 24 24"><path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg></button>
    </div>
  </header>
  <h1 class="mk-subj"><?= e($m['subject'] ?: '(no subject)') ?></h1>
  <div class="mk-chips">
    <?php if ($m['link_label']): ?><a class="mk-chip mk-chip-l" href="<?= e($m['link_url']) ?>"><?= MailHost::icon('link') ?><?= e(ucfirst((string)$m['link_type'])) ?>: <?= e($m['link_label']) ?></a>
    <?php elseif ($m['role'] !== 'sent'): ?><span class="mk-chip mk-chip-n" title="This sender isn't a client, lead or listing yet">New contact</span><?php endif; ?>
    <span class="mk-chip"><?= e(MkCore::ROLES[$m['role']] ?? $m['folder']) ?></span>
    <?php if (count($thread) > 1): ?><span class="mk-chip"><?= count($thread) ?> messages</span><?php endif; ?>
  </div>

  <?php foreach ($thread as $i => $t):
    $open = $i >= count($thread) - 2 || (int)$t['id'] === (int)$m['id'] || !(int)$t['seen'];
    $atts = array_values(array_filter(json_decode((string)$t['atts'], true) ?: [], fn($x) => empty($x['inline'])));
    $who = $t['from_name'] ?: $t['from_email']; ?>
  <section class="mk-msg<?= $open ? ' open' : '' ?>" data-mid="<?= (int)$t['id'] ?>">
    <button class="mk-mh" type="button" data-expand>
      <span class="mk-av" style="--h:<?= crc32((string)$t['from_email']) % 360 ?>"><?= e(strtoupper(mb_substr($who ?: '?', 0, 1))) ?></span>
      <span class="mk-mfrom"><b><?= e($who) ?></b> <span class="mk-mute">&lt;<?= e($t['from_email']) ?>&gt;</span>
        <span class="mk-mto">to <?= e($addrList($t['to_json']) ?: '—') ?><?php if ($cc = $addrList($t['cc_json'])): ?> · cc <?= e($cc) ?><?php endif; ?></span>
        <span class="mk-msnip"><?= e($t['snippet']) ?></span></span>
      <time datetime="<?= e($t['date']) ?>"><?= e($fmtFull((string)$t['date'])) ?></time>
    </button>
    <div class="mk-mb">
      <div class="mk-imgbar" hidden><?= MailHost::icon('image') ?> Images are hidden to protect your privacy. <button type="button" class="mk-link" data-images="<?= (int)$t['id'] ?>">Show images</button></div>
      <iframe class="mk-frame" title="Message from <?= e($who) ?>" sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox" loading="lazy" data-src="<?= $mk ?>/frame/<?= (int)$t['id'] ?>" <?= $open ? 'src="' . $mk . '/frame/' . (int)$t['id'] . '"' : '' ?>></iframe>
      <?php if ($atts): ?>
      <div class="mk-atts">
        <?php foreach ($atts as $at): $isImg = str_starts_with((string)$at['mime'], 'image/'); $viewable = $isImg || $at['mime'] === 'application/pdf'; ?>
          <div class="mk-att">
            <?php if ($isImg): ?><img src="<?= $mk ?>/att/<?= (int)$t['id'] ?>/<?= (int)$at['idx'] ?>?inline=1" alt="" loading="lazy"><?php else: ?><span class="mk-ext"><?= e(strtoupper(pathinfo((string)$at['name'], PATHINFO_EXTENSION) ?: 'file')) ?></span><?php endif; ?>
            <span class="mk-an" title="<?= e($at['name']) ?>"><?= e($at['name']) ?><small><?= $sz((int)$at['size']) ?></small></span>
            <span class="mk-aa"><?php if ($viewable): ?><a href="<?= $mk ?>/att/<?= (int)$t['id'] ?>/<?= (int)$at['idx'] ?>?view=1" target="_blank" rel="noopener">Open</a><?php endif; ?><a href="<?= $mk ?>/att/<?= (int)$t['id'] ?>/<?= (int)$at['idx'] ?>" download>Download</a></span>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
  <?php endforeach; ?>

  <footer class="mk-replybox">
    <div class="mk-rbtns">
      <a class="mk-btn" href="<?= $mk ?>/compose?reply=<?= (int)$last['id'] ?>"><?= MailHost::icon('reply') ?> Reply</a>
      <?php $all = array_merge(json_decode((string)$last['to_json'], true) ?: [], json_decode((string)$last['cc_json'], true) ?: []); if (count($all) > 1): ?>
        <a class="mk-btn mk-btn-g" href="<?= $mk ?>/compose?reply=<?= (int)$last['id'] ?>&amp;all=1"><?= MailHost::icon('replyall') ?> Reply all</a><?php endif; ?>
      <a class="mk-btn mk-btn-g" href="<?= $mk ?>/compose?fwd=<?= (int)$last['id'] ?>"><?= MailHost::icon('forward') ?> Forward</a>
    </div>
    <?php if ($m['role'] !== 'sent'): ?>
    <div class="mk-sugg">
      <h2>Suggested replies</h2>
      <div class="mk-schips">
        <?php foreach ($suggest as $s): ?><a class="mk-sc" href="<?= $mk ?>/compose?reply=<?= (int)$last['id'] ?>&amp;tpl=<?= (int)$s['id'] ?>"><b><?= e($s['name']) ?></b><span><?= e(mb_substr(MkHtml::toText((string)$s['body_html']), 0, 90)) ?>…</span></a><?php endforeach; ?>
      </div>
      <div class="mk-ai" data-ai-box data-id="<?= (int)$last['id'] ?>">
        <?php if ($ai): ?>
          <div class="mk-aiq"><input type="text" placeholder="Optional: tell the AI what to say (e.g. offer Tuesday at 2pm)" data-ai-hint aria-label="Instructions for the AI"><button class="mk-btn mk-btn-ai" type="button" data-ai-go><?= MailHost::icon('spark') ?> Draft 3 replies</button></div>
          <div class="mk-schips" data-ai-out></div>
        <?php else: ?>
          <p class="mk-mute"><?= MailHost::icon('spark') ?> <?php if (MailHost::canManage()): ?>Add a Claude API key in <a href="<?= $mk ?>/settings#ai">Email settings</a> to get AI-drafted replies written from this conversation.<?php else: ?>AI-drafted replies aren't switched on yet.<?php endif; ?></p>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </footer>
</article>
