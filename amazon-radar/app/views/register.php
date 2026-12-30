<section class="auth label">
  <header class="label-head"><span class="label-market"><?= e(t('auth.register')) ?></span></header>
  <form method="post" action="<?= e(url('registro')) ?>" class="auth-form">
    <?= csrf_field() ?>
    <h1><?= e(t('auth.register_title')) ?></h1>
    <p class="muted"><?= e(t('auth.register_sub')) ?></p>
    <?php if ($error): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <label class="field"><span><?= e(t('auth.code')) ?></span><input type="text" name="codigo" required autocomplete="off" autocapitalize="characters" spellcheck="false" value="<?= e($code) ?>" placeholder="ABCD-EFGH-JKLM"></label>
    <label class="field"><span><?= e(t('auth.your_name')) ?></span><input type="text" name="name" maxlength="80" required autocomplete="name" value="<?= e($old['name']) ?>"></label>
    <label class="field"><span><?= e(t('auth.email')) ?></span><input type="email" name="email" maxlength="190" required autocomplete="email" value="<?= e($old['email']) ?>"></label>
    <label class="field"><span><?= e(t('auth.password_min')) ?></span><input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
    <label class="field"><span><?= e(t('auth.password_repeat')) ?></span><input type="password" name="password2" minlength="10" required autocomplete="new-password"></label>
    <button class="btn btn-block" type="submit"><?= e(t('auth.register')) ?></button>
    <p class="muted small"><?= t_html('auth.have_account', ['link' => raw('<a href="' . e(url('entrar')) . '">' . e(t('auth.login_link')) . '</a>')]) ?></p>
  </form>
</section>
