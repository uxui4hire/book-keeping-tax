<?php
/** @var array $list @var ?array $m @var string $box @var string $mk */
$rows = $list['rows'];
$multi = count($accounts) > 1;
$acctMap = array_column($accounts, 'address', 'id');
$fmt = function (string $d): string {
    $t = strtotime($d); if (!$t) { return ''; }
    if (date('Y-m-d', $t) === date('Y-m-d')) { return date('g:i A', $t); }
    if ($t > strtotime('-6 days')) { return date('D', $t); }
    return date($t > strtotime('-300 days') ? 'M j' : 'n/j/y', $t);
};
$qs = fn(array $x) => '?' . http_build_query(array_filter(['f' => $box, 'q' => $q ?: null, 'a' => $acct ?: null] + $x));
?>
<div class="mk-pane<?= $m ? ' has-msg' : '' ?>" id="mkPane">
  <section class="mk-list" aria-label="Messages">
    <div class="mk-lh">
      <label class="mk-cb"><input type="checkbox" data-all aria-label="Select all"><span></span></label>
      <h1><?= e($title) ?></h1>
      <span class="mk-n"><?= number_format($list['total']) ?></span>
      <div class="mk-bulkbar" data-bulkbar hidden>
        <?php if ($box !== 'archive'): ?><button type="button" data-op="archive" title="Archive"><?= MailHost::icon('archive') ?></button><?php endif; ?>
        <button type="button" data-op="read" title="Mark read"><?= MailHost::icon('read') ?></button>
        <button type="button" data-op="unread" title="Mark unread"><?= MailHost::icon('unread') ?></button>
        <?php if ($box === 'junk' || $box === 'trash' || $box === 'archive'): ?><button type="button" data-op="inbox" title="Move to Inbox"><?= MailHost::icon('inbox') ?></button><?php endif; ?>
        <?php if ($box !== 'junk'): ?><button type="button" data-op="junk" title="Spam"><?= MailHost::icon('junk') ?></button><?php endif; ?>
        <button type="button" data-op="<?= $box === 'trash' ? 'delete' : 'trash' ?>" title="<?= $box === 'trash' ? 'Delete forever' : 'Delete' ?>" <?= $box === 'trash' ? 'data-confirm="Delete these messages forever?"' : '' ?>><?= MailHost::icon('trash') ?></button>
      </div>
    </div>
    <?php if ($q): ?><div class="mk-qinfo">Results for <b><?= e($q) ?></b> in <?= e(MkCore::ROLES[$box] ?? 'mail') ?> · <a href="<?= $mk ?>?f=<?= e($box) ?>">Clear</a></div><?php endif; ?>
    <ul class="mk-items" data-list>
      <?php foreach ($rows as $r):
        $to = json_decode((string)$r['to_json'], true) ?: [];
        $who = $r['role'] === 'sent' ? 'To: ' . ($to ? ($to[0]['name'] ?: $to[0]['email']) . (count($to) > 1 ? ' +' . (count($to) - 1) : '') : '(no recipient)') : ($r['from_name'] ?: $r['from_email']);
        $init = strtoupper(mb_substr(preg_replace('/^To: /', '', $who) ?: '?', 0, 1));
        $hasAtt = (bool)array_filter(json_decode((string)$r['atts'], true) ?: [], fn($x) => empty($x['inline']));
        $on = $m && (int)$m['id'] === (int)$r['id']; ?>
      <li class="mk-it<?= (int)$r['seen'] ? '' : ' unread' ?><?= $on ? ' on' : '' ?>" data-id="<?= (int)$r['id'] ?>">
        <label class="mk-cb"><input type="checkbox" value="<?= (int)$r['id'] ?>" aria-label="Select"><span></span></label>
        <a class="mk-row" href="<?= $mk . $qs(['m' => (int)$r['id']]) ?>" data-open="<?= (int)$r['id'] ?>">
          <span class="mk-av" style="--h:<?= crc32((string)$r['from_email']) % 360 ?>"><?= e($init) ?></span>
          <span class="mk-who"><?= e($who) ?><?php if ((int)$r['n'] > 1): ?> <small><?= (int)$r['n'] ?></small><?php endif; ?></span>
          <time datetime="<?= e($r['date']) ?>"><?= e($fmt((string)$r['date'])) ?></time>
          <span class="mk-sub"><?php if ((int)$r['answered']): ?><i class="mk-replied" title="Replied">↩</i><?php endif; ?><?= e($r['subject'] ?: '(no subject)') ?></span>
          <span class="mk-snip"><?= e($r['snippet']) ?></span>
          <span class="mk-meta"><?php if ($r['link_label']): ?><span class="mk-chip"><?= MailHost::icon('link') ?><?= e($r['link_label']) ?></span><?php endif; ?><?php if ($multi && !$acct): ?><span class="mk-chip mk-chip-a"><?= e(strstr((string)($acctMap[$r['account_id']] ?? ''), '@', true)) ?></span><?php endif; ?><?php if ($hasAtt): ?><span class="mk-clip" title="Attachment"><?= MailHost::icon('clip') ?></span><?php endif; ?></span>
        </a>
        <button class="mk-star<?= (int)$r['flagged'] ? ' on' : '' ?>" type="button" data-star="<?= (int)$r['id'] ?>" aria-label="Star"><svg viewBox="0 0 24 24"><path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg></button>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php if (!$rows): ?>
      <div class="mk-empty">
        <?= MailHost::icon($box === 'inbox' ? 'inbox' : 'search', 34) ?>
        <?php if ($q): ?><p>No mail matches <b><?= e($q) ?></b>.</p><p class="mk-mute">Try a name, email address, client, or <code>from:</code>, <code>has:attachment</code>, <code>is:unread</code>.</p>
        <?php elseif ($box === 'inbox'): ?><p>You're all caught up.</p><p class="mk-mute">New mail appears here as it arrives. <button class="mk-link" type="button" data-sync>Check now</button></p>
        <?php else: ?><p>Nothing in <?= e(MkCore::ROLES[$box] ?? 'this folder') ?>.</p><?php endif; ?>
      </div>
    <?php endif; ?>
    <?php if ($list['total'] > $page * 50 || $page > 1): ?>
      <div class="mk-pager"><?php if ($page > 1): ?><a href="<?= $mk . $qs(['p' => $page - 1]) ?>">← Newer</a><?php endif; ?><span><?= ($page - 1) * 50 + 1 ?>–<?= min($list['total'], $page * 50) ?> of <?= number_format($list['total']) ?></span><?php if ($list['total'] > $page * 50): ?><a href="<?= $mk . $qs(['p' => $page + 1]) ?>">Older →</a><?php endif; ?></div>
    <?php endif; ?>
  </section>
  <section class="mk-read" id="mkRead" aria-live="polite">
    <?php if ($m): $thread = MkCore::thread($m); $suggest = MkCore::suggestTemplates($m); $ai = MkCore::aiEnabled(); if (!(int)$m['seen']) { try { MkCore::act([(int)$m['id']], 'read'); } catch (Throwable) {} } require __DIR__ . '/reader.php'; else: ?>
      <div class="mk-empty mk-empty-read"><?= MailHost::icon('mailopen', 44) ?><p>Select a message to read it.</p><p class="mk-mute">Tip: press <kbd>c</kbd> to compose, <kbd>/</kbd> to search.</p></div>
    <?php endif; ?>
  </section>
</div>
