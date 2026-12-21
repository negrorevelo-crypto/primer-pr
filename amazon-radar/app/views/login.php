<section class="auth label">
  <header class="label-head"><span class="label-market"><?= e(t('auth.login')) ?></span></header>
  <form method="post" action="<?= e(url('entrar')) ?>" class="auth-form">
    <?= csrf_field() ?>
    <h1><?= e(t('auth.login_title')) ?></h1>
    <?php if ($error): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <label class="field"><span><?= e(t('auth.email')) ?></span><input type="email" name="email" autocomplete="email" required value="<?= e($email) ?>"></label>
    <label class="field"><span><?= e(t('auth.password')) ?></span><input type="password" name="password" autocomplete="current-password" required></label>
    <button class="btn btn-block" type="submit"><?= e(t('auth.login')) ?></button>
    <p class="muted small"><?= t_html('auth.have_code', ['link' => raw('<a href="' . e(url('registro')) . '">' . e(t('auth.create_yours')) . '</a>')]) ?></p>
  </form>
</section>
