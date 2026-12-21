<?php $err = fn ($k) => !empty($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : ''; ?>
<header class="page-head">
  <div>
    <h1><?= e(t('nav.profile')) ?></h1>
    <p class="page-sub"><?= e(t('prof.stats', ['products' => numero($stats['products']), 'saved' => numero($stats['saved']), 'public' => numero($publicCount)])) ?></p>
  </div>
  <?php if ((int) $user['public_enabled']): ?><a class="btn-quiet" href="<?= e(public_profile_url($user['slug'], locale(), false)) ?>" target="_blank" rel="noopener"><?= icon('external') ?><span><?= e(t('prof.view_public')) ?></span></a><?php endif; ?>
</header>
<?php if ($errors): ?><p class="notice notice-error" role="alert"><?= e(t('form.check_fields')) ?></p><?php endif; ?>
<form method="post" action="<?= e(url('mi_perfil')) ?>" enctype="multipart/form-data" class="panel form-grid">
  <?= csrf_field() ?>
  <div class="avatar-row span-2">
    <?php if ($user['avatar_path']): ?><img class="avatar" src="<?= e(media_url($user['avatar_path'])) ?>" alt="<?= e(t('prof.photo_alt')) ?>" width="88" height="88"><?php else: ?><span class="avatar avatar-empty" aria-hidden="true"><?= e(mb_substr($user['display_name'], 0, 1)) ?></span><?php endif; ?>
    <div class="field"><span><?= e(t('prof.photo')) ?></span><span class="file-field"><input class="file-input" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" id="f-avatar"><label class="btn-quiet" for="f-avatar"><?= icon('import') ?><span><?= e(t('prof.photo_choose')) ?></span></label><span class="file-name" aria-live="polite"><?= e(t('common.no_file')) ?></span></span><?= $err('avatar') ?></div>
    <?php if ($user['avatar_path']): ?><label class="check"><input type="checkbox" name="quitar_avatar" value="1"><span><?= e(t('prof.photo_remove')) ?></span></label><?php endif; ?>
  </div>
  <label class="field"><span><?= e(t('prof.name')) ?></span><input type="text" name="display_name" maxlength="80" required value="<?= e($user['display_name']) ?>"><?= $err('display_name') ?></label>
  <label class="field"><span><?= e(t('prof.slug')) ?></span><input type="text" name="slug" maxlength="40" value="<?= e($user['slug']) ?>" pattern="[a-zA-Z0-9\-]{3,40}"><small><?= e(public_profile_url($user['slug'], default_locale(), true)) ?></small><?= $err('slug') ?></label>
  <label class="field span-2"><span><?= e(t('prof.bio')) ?></span><textarea name="bio" rows="4" maxlength="600"><?= e($user['bio']) ?></textarea><small><?= e(t('prof.bio_help')) ?></small></label>
  <label class="check span-2"><input type="checkbox" name="public_enabled" value="1"<?= (int) $user['public_enabled'] ? ' checked' : '' ?>><span><?= e(t('prof.public', ['published' => t('status.publicado')])) ?></span></label>
  <div class="span-2 lang-links">
    <p class="hint"><?= e(t('prof.lang_links')) ?></p>
    <ul class="plain-list small">
      <?php foreach (available_locales() as $code => $name): ?>
        <li lang="<?= e($code) ?>"><b><?= e($name) ?>:</b> <span class="linkline"><?= e(public_profile_url($user['slug'], $code, true)) ?></span> <button type="button" class="btn-quiet copy" data-copy="<?= e(public_profile_url($user['slug'], $code, true)) ?>"><?= e(t('common.copy_link')) ?></button></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <div class="form-actions span-2"><button class="btn" type="submit" name="accion" value="perfil"><?= e(t('prof.save')) ?></button></div>
</form>

<form method="post" action="<?= e(url('mi_perfil')) ?>" class="panel form-grid">
  <h2 class="span-2"><?= e(t('prof.pw_title')) ?></h2>
  <?= csrf_field() ?>
  <label class="field span-2"><span><?= e(t('prof.pw_current')) ?></span><input type="password" name="actual" autocomplete="current-password" required><?= $err('actual') ?></label>
  <label class="field"><span><?= e(t('prof.pw_new')) ?></span><input type="password" name="nueva" autocomplete="new-password" minlength="10" required><?= $err('nueva') ?></label>
  <label class="field"><span><?= e(t('prof.pw_repeat')) ?></span><input type="password" name="nueva2" autocomplete="new-password" minlength="10" required><?= $err('nueva2') ?></label>
  <div class="form-actions span-2"><button class="btn" type="submit" name="accion" value="clave"><?= e(t('prof.pw_title')) ?></button></div>
</form>
