<section class="page-narrow">
  <h1><?= e($title) ?></h1>
  <p class="lead"><?= e($message) ?></p>
  <?php if (!empty($detail)): ?><pre class="debug"><?= e($detail) ?></pre><?php endif; ?>
  <?php if (!empty($installLink)): ?><p><a class="btn" href="<?= e(url('instalar')) ?>"><?= e(t('err.go_install')) ?></a></p><?php endif; ?>
  <p><a href="<?= e(url('radar')) ?>"><?= e(t('common.back_radar')) ?></a></p>
</section>
