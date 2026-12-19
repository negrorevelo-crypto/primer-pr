<section class="auth label">
  <header class="label-head"><span class="label-market">Crear cuenta</span></header>
  <form method="post" action="<?= e(url('registro')) ?>" class="auth-form">
    <?= csrf_field() ?>
    <h1>Crear tu cuenta</h1>
    <p class="muted">El radar funciona por invitación. Escribe el código que te dieron.</p>
    <?php if ($error): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <label class="field"><span>Código de invitación</span><input type="text" name="codigo" required autocomplete="off" autocapitalize="characters" spellcheck="false" value="<?= e($code) ?>" placeholder="ABCD-EFGH-JKLM"></label>
    <label class="field"><span>Tu nombre</span><input type="text" name="name" maxlength="80" required autocomplete="name" value="<?= e($old['name']) ?>"></label>
    <label class="field"><span>Correo</span><input type="email" name="email" maxlength="190" required autocomplete="email" value="<?= e($old['email']) ?>"></label>
    <label class="field"><span>Contraseña (mínimo 10 caracteres)</span><input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
    <label class="field"><span>Repite la contraseña</span><input type="password" name="password2" minlength="10" required autocomplete="new-password"></label>
    <button class="btn btn-block" type="submit">Crear cuenta</button>
    <p class="muted small">¿Ya tienes cuenta? <a href="<?= e(url('entrar')) ?>">Entra</a>.</p>
  </form>
</section>
