<section class="auth label">
  <header class="label-head"><span class="label-market"><?= e($installed ? t('inst.update') : t('inst.install_tab')) ?></span></header>
  <div class="auth-form">
  <?php if ($installed): ?>
    <h1><?= e(t('inst.already')) ?></h1>
    <?php if (!empty($applied)): ?><p class="notice notice-ok"><?= e(t('inst.applied', ['list' => implode(', ', $applied)])) ?></p>
    <?php elseif (isset($applied)): ?><p class="notice notice-ok"><?= e(t('inst.none_pending')) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <p class="muted"><?= e(t('inst.update_text')) ?></p>
    <form method="post" action="<?= e(url('instalar')) ?>"><?= csrf_field() ?>
      <label class="field"><span><?= e(t('inst.token_long')) ?></span><input type="password" name="token" required autocomplete="off"></label>
      <button class="btn btn-block" type="submit"><?= e(t('inst.apply')) ?></button>
    </form>
    <hr class="auth-sep">
    <h2 id="recuperar"><?= e(t('rec.title')) ?></h2>
    <p class="muted"><?= e(t('rec.text')) ?></p>
    <?php if (!empty($recError)): ?><p class="notice notice-error" role="alert"><?= e($recError) ?></p><?php endif; ?>
    <form method="post" action="<?= e(url('instalar')) ?>#recuperar"><?= csrf_field() ?><input type="hidden" name="accion" value="recuperar">
      <label class="field"><span><?= e(t('inst.token_long')) ?></span><input type="password" name="token" required autocomplete="off"></label>
      <label class="field"><span><?= e(t('rec.new')) ?></span><input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
      <label class="field"><span><?= e(t('auth.password_repeat')) ?></span><input type="password" name="password2" minlength="10" required autocomplete="new-password"></label>
      <button class="btn-quiet btn-block" type="submit"><?= e(t('rec.btn')) ?></button>
    </form>
    <p class="small"><a href="<?= e(url('entrar')) ?>"><?= e(t('inst.go_login')) ?></a></p>
  <?php elseif (!empty($blocked)): ?>
    <h1><?= e(t('inst.missing_step')) ?></h1>
    <p class="notice notice-error" role="alert"><?= e($error) ?></p>
  <?php else: ?>
    <h1><?= e(t('inst.title')) ?></h1>
    <p class="muted"><?= t('inst.text') ?></p>
    <?php if (!empty($error)): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="<?= e(url('instalar')) ?>"><?= csrf_field() ?>
      <label class="field"><span><?= e(t('inst.token')) ?></span><input type="password" name="token" required autocomplete="off"></label>
      <label class="field"><span><?= e(t('auth.your_name')) ?></span><input type="text" name="name" maxlength="80" required value="<?= e($old['name'] ?? '') ?>"></label>
      <label class="field"><span><?= e(t('auth.email')) ?></span><input type="email" name="email" required value="<?= e($old['email'] ?? '') ?>"></label>
      <label class="field"><span><?= e(t('auth.password_min')) ?></span><input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
      <label class="field"><span><?= e(t('auth.password_repeat')) ?></span><input type="password" name="password2" minlength="10" required autocomplete="new-password"></label>
      <button class="btn btn-block" type="submit"><?= e(t('inst.install_btn')) ?></button>
    </form>
  <?php endif; ?>
  </div>
</section>
