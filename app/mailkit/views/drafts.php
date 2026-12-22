<?php /** @var array $drafts @var string $mk */ ?>
<div class="mk-page">
  <div class="mk-ph"><h1>Drafts</h1><a class="mk-btn" href="<?= $mk ?>/compose">New email</a></div>
  <?php if (!$drafts): ?><div class="mk-empty"><?= MailHost::icon('drafts', 34) ?><p>No drafts.</p><p class="mk-mute">Emails you start are saved here automatically.</p></div><?php endif; ?>
  <ul class="mk-cards">
    <?php foreach ($drafts as $dr): ?>
      <li><a href="<?= $mk ?>/compose?draft=<?= (int)$dr['id'] ?>"><b><?= e($dr['subject'] ?: '(no subject)') ?></b><span>To: <?= e($dr['to_s'] ?: '—') ?></span><small><?= e(mb_substr(MkHtml::toText((string)$dr['body_html']), 0, 140)) ?></small><time><?= e(relative_time((string)$dr['updated_at'])) ?></time></a></li>
    <?php endforeach; ?>
  </ul>
</div>
