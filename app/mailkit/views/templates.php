<?php /** @var array $templates @var ?array $edit @var bool $new @var string $mk */
$cur = $edit ?: ($new ? ['id' => 0, 'name' => '', 'category' => '', 'keywords' => '', 'subject' => '', 'body_html' => ''] : null);
$cats = [];
foreach ($templates as $t) { $cats[$t['category']][] = $t; }
?>
<div class="mk-page mk-split">
  <section class="mk-col">
    <div class="mk-ph"><h1>Templates</h1><a class="mk-btn" href="<?= $mk ?>/templates?new=1">New template</a></div>
    <p class="mk-mute">Saved replies you can drop into any email. They're also suggested automatically when a message matches their keywords.</p>
    <?php foreach ($cats as $cat => $list): ?>
      <h2 class="mk-h2"><?= e($cat) ?></h2>
      <ul class="mk-cards mk-cards-s">
        <?php foreach ($list as $t): ?><li class="<?= $cur && (int)$cur['id'] === (int)$t['id'] ? 'on' : '' ?>"><a href="<?= $mk ?>/templates?id=<?= (int)$t['id'] ?>"><b><?= e($t['name']) ?></b><small><?= e(mb_substr(MkHtml::toText((string)$t['body_html']), 0, 110)) ?></small><?php if ((int)$t['uses']): ?><time>Used <?= (int)$t['uses'] ?>×</time><?php endif; ?></a></li><?php endforeach; ?>
      </ul>
    <?php endforeach; ?>
  </section>
  <section class="mk-col mk-col-w">
    <?php if ($cur): ?>
    <form method="post" action="<?= $mk ?>/templates" class="mk-form" data-tplform>
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$cur['id'] ?>">
      <div class="mk-row2">
        <label class="mk-lf">Name<input name="name" value="<?= e($cur['name']) ?>" required placeholder="e.g. Book a consultation"></label>
        <label class="mk-lf">Category<input name="category" value="<?= e($cur['category']) ?>" placeholder="e.g. Leads" list="mkCats"></label>
      </div>
      <datalist id="mkCats"><?php foreach (array_keys($cats) as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
      <label class="mk-lf">Subject <small>(used when starting a new email)</small><input name="subject" value="<?= e($cur['subject']) ?>"></label>
      <label class="mk-lf">Suggest when a message mentions <small>(comma separated)</small><input name="keywords" value="<?= e($cur['keywords']) ?>" placeholder="pricing, quote, how much"></label>
      <?php $edName = 'html'; $edValue = $cur['body_html']; $edOpts = ['templates' => false, 'min' => 220]; require __DIR__ . '/editor.php'; ?>
      <div class="mk-cpf"><button class="mk-btn" type="submit">Save template</button>
        <?php if ($cur['id']): ?><a class="mk-btn mk-btn-g" href="<?= $mk ?>/compose?tpl=<?= (int)$cur['id'] ?>">Use in new email</a><button class="mk-link mk-danger" type="submit" name="delete" value="1" data-confirm="Delete this template?">Delete</button><?php endif; ?></div>
    </form>
    <?php else: ?><div class="mk-empty"><?= MailHost::icon('templates', 34) ?><p>Choose a template to edit, or create a new one.</p></div><?php endif; ?>
  </section>
</div>
