<?php $err = fn ($k) => !empty($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : ''; ?>
<header class="page-head">
  <div>
    <h1>Mi perfil</h1>
    <p class="page-sub"><?= (int) $stats['products'] ?> productos reales en tu radar · <?= (int) $stats['saved'] ?> guardados · <?= (int) $publicCount ?> recomendaciones en tu página pública.</p>
  </div>
  <?php if ((int) $user['public_enabled']): ?><a class="btn-quiet" href="<?= e(url('perfil', ['u' => $user['slug']])) ?>" target="_blank" rel="noopener"><?= icon('external') ?><span>Ver página pública</span></a><?php endif; ?>
</header>
<?php if ($errors): ?><p class="notice notice-error" role="alert">Revisa los campos marcados.</p><?php endif; ?>
<form method="post" action="<?= e(url('mi_perfil')) ?>" enctype="multipart/form-data" class="panel form-grid">
  <?= csrf_field() ?>
  <div class="avatar-row span-2">
    <?php if ($user['avatar_path']): ?><img class="avatar" src="<?= e(media_url($user['avatar_path'])) ?>" alt="Tu foto actual" width="88" height="88"><?php else: ?><span class="avatar avatar-empty" aria-hidden="true"><?= e(mb_substr($user['display_name'], 0, 1)) ?></span><?php endif; ?>
    <div class="field"><span>Foto o logo (JPG, PNG o WebP, hasta 5 MB)</span><span class="file-field"><input class="file-input" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" id="f-avatar"><label class="btn-quiet" for="f-avatar"><?= icon('import') ?><span>Elegir foto</span></label><span class="file-name" aria-live="polite">Ningún archivo elegido</span></span><?= $err('avatar') ?></div>
    <?php if ($user['avatar_path']): ?><label class="check"><input type="checkbox" name="quitar_avatar" value="1"><span>Quitar la foto</span></label><?php endif; ?>
  </div>
  <label class="field"><span>Nombre que se muestra</span><input type="text" name="display_name" maxlength="80" required value="<?= e($user['display_name']) ?>"><?= $err('display_name') ?></label>
  <label class="field"><span>Dirección de tu página</span><input type="text" name="slug" maxlength="40" value="<?= e($user['slug']) ?>" pattern="[a-zA-Z0-9\-]{3,40}"><small><?= e(rtrim((string) cfg('base_url', ''), '/')) ?>/index.php?r=perfil&amp;u=<?= e($user['slug']) ?></small><?= $err('slug') ?></label>
  <label class="field span-2"><span>Descripción</span><textarea name="bio" rows="4" maxlength="600"><?= e($user['bio']) ?></textarea><small>Cuenta qué recomiendas y para quién. Máximo 600 caracteres.</small></label>
  <label class="check span-2"><input type="checkbox" name="public_enabled" value="1"<?= (int) $user['public_enabled'] ? ' checked' : '' ?>><span>Hacer pública mi página de recomendaciones (solo muestra publicaciones marcadas «Publicado» y «Mostrar en mi perfil»)</span></label>
  <div class="form-actions span-2"><button class="btn" type="submit" name="accion" value="perfil">Guardar perfil</button></div>
</form>

<form method="post" action="<?= e(url('mi_perfil')) ?>" class="panel form-grid">
  <h2 class="span-2">Cambiar contraseña</h2>
  <?= csrf_field() ?>
  <label class="field span-2"><span>Contraseña actual</span><input type="password" name="actual" autocomplete="current-password" required><?= $err('actual') ?></label>
  <label class="field"><span>Nueva (mínimo 10 caracteres)</span><input type="password" name="nueva" autocomplete="new-password" minlength="10" required><?= $err('nueva') ?></label>
  <label class="field"><span>Repite la nueva</span><input type="password" name="nueva2" autocomplete="new-password" minlength="10" required><?= $err('nueva2') ?></label>
  <div class="form-actions span-2"><button class="btn" type="submit" name="accion" value="clave">Cambiar contraseña</button></div>
</form>
