<section class="auth label">
  <header class="label-head"><span class="label-market">Entrar</span></header>
  <form method="post" action="<?= e(url('entrar')) ?>" class="auth-form">
    <?= csrf_field() ?>
    <h1>Entrar al radar</h1>
    <?php if ($error): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <label class="field"><span>Correo</span><input type="email" name="email" autocomplete="email" required value="<?= e($email) ?>"></label>
    <label class="field"><span>Contraseña</span><input type="password" name="password" autocomplete="current-password" required></label>
    <button class="btn btn-block" type="submit">Entrar</button>
    <p class="muted small">¿Tienes un código de invitación? <a href="<?= e(url('registro')) ?>">Crea tu cuenta</a>.</p>
  </form>
</section>
