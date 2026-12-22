<section class="sec"><div class="narrow center" style="max-width:600px">
  <div style="color:var(--green-dk)"><?= icon($icon ?? 'mail', 46) ?></div>
  <h1 style="font-size:34px;margin-top:12px"><?= e($title) ?></h1>
  <p class="lede"><?= $text ?></p>
  <?php if (!empty($cta)): ?><a class="btn btn-blue" href="<?= e($cta[1]) ?>"><?= e($cta[0]) ?></a><?php endif; ?>
</div></section>
