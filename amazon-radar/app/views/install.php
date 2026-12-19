<section class="auth label">
  <header class="label-head"><span class="label-market"><?= $installed ? 'Actualizar' : 'Instalación' ?></span></header>
  <div class="auth-form">
  <?php if ($installed): ?>
    <h1>El radar ya está instalado</h1>
    <?php if (!empty($applied)): ?><p class="notice notice-ok">Migraciones aplicadas: <?= e(implode(', ', $applied)) ?>.</p>
    <?php elseif (isset($applied)): ?><p class="notice notice-ok">No había migraciones pendientes.</p><?php endif; ?>
    <?php if (!empty($error)): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <p class="muted">Si subiste una versión nueva con cambios en la base de datos, aplícalos aquí con la clave de instalación.</p>
    <form method="post" action="<?= e(url('instalar')) ?>"><?= csrf_field() ?>
      <label class="field"><span>Clave de instalación (setup_token)</span><input type="password" name="token" required autocomplete="off"></label>
      <button class="btn btn-block" type="submit">Aplicar migraciones pendientes</button>
    </form>
    <p class="small"><a href="<?= e(url('entrar')) ?>">Ir a entrar</a></p>
  <?php elseif (!empty($blocked)): ?>
    <h1>Falta un paso</h1>
    <p class="notice notice-error" role="alert"><?= e($error) ?></p>
  <?php else: ?>
    <h1>Instalar el radar</h1>
    <p class="muted">Crea las tablas y tu cuenta de administración. Necesitas la clave <code>setup_token</code> que pusiste en config/config.php.</p>
    <?php if (!empty($error)): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="<?= e(url('instalar')) ?>"><?= csrf_field() ?>
      <label class="field"><span>Clave de instalación</span><input type="password" name="token" required autocomplete="off"></label>
      <label class="field"><span>Tu nombre</span><input type="text" name="name" maxlength="80" required value="<?= e($old['name'] ?? '') ?>"></label>
      <label class="field"><span>Correo</span><input type="email" name="email" required value="<?= e($old['email'] ?? '') ?>"></label>
      <label class="field"><span>Contraseña (mínimo 10 caracteres)</span><input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
      <label class="field"><span>Repite la contraseña</span><input type="password" name="password2" minlength="10" required autocomplete="new-password"></label>
      <button class="btn btn-block" type="submit">Instalar</button>
    </form>
  <?php endif; ?>
  </div>
</section>
