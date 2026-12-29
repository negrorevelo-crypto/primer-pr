<?php
$statuses = post_statuses();
$channels = channels();
$err = fn ($k) => !empty($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : '';
$when = !empty($post['scheduled_at']) ? date('Y-m-d\TH:i', strtotime($post['scheduled_at'])) : '';
?>
<p class="crumbs"><a href="<?= e(url('publicaciones')) ?>"><?= e(t('nav.posts')) ?></a> / <?= e($post['id'] ? t('posts.edit') : t('posts.new_short')) ?></p>
<header class="page-head"><div><h1><?= $post['id'] ? e($post['title']) : e(t('posts.new')) ?></h1></div></header>
<?php if ($errors): ?><p class="notice notice-error" role="alert"><?= e(t('form.check_fields')) ?></p><?php endif; ?>

<div class="post-grid">
  <form method="post" action="<?= e(url('publicacion', $post['id'] ? ['id' => $post['id']] : [])) ?>" enctype="multipart/form-data" class="panel form-grid" id="post-form">
    <?= csrf_field() ?>
    <label class="field span-2"><span><?= e(t('posts.f_title')) ?></span><input type="text" name="title" maxlength="160" required value="<?= e($post['title']) ?>"><?= $err('title') ?></label>
    <label class="field span-2"><span><?= e(t('common.product')) ?></span>
      <select name="product_id"><option value=""><?= e(t('posts.no_product')) ?></option>
        <?php foreach ($products as $pr): ?><option value="<?= (int) $pr['id'] ?>"<?= (int) $post['product_id'] === (int) $pr['id'] ? ' selected' : '' ?>><?= e(mb_strimwidth($pr['title'] ?: $pr['asin'], 0, 80, '…')) ?> (<?= e($pr['marketplace']) ?>)<?= $pr['saved_at'] ? ' · ' . e(mb_strtolower(t('label.saved'))) : '' ?><?= (int) $pr['is_demo'] ? ' · DEMO' : '' ?></option><?php endforeach; ?>
      </select><?= $err('product_id') ?></label>
    <label class="field span-2"><span><?= e(t('posts.f_body')) ?></span><textarea name="body" rows="9" maxlength="5000" data-count="body-count"><?= e($post['body']) ?></textarea><small><?= t_html('posts.f_body_help', ['count' => raw('<span id="body-count">' . mb_strlen((string) $post['body']) . '</span>'), 'max' => numero(5000)]) ?></small></label>
    <label class="field"><span><?= e(t('common.channel')) ?></span><select name="channel"><?php foreach ($channels as $k => $l): ?><option value="<?= e($k) ?>"<?= $post['channel'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $err('channel') ?></label>
    <label class="field"><span><?= e(t('posts.f_when')) ?></span><input type="datetime-local" name="scheduled_at" value="<?= e($when) ?>"><?= $err('scheduled_at') ?></label>
    <label class="field"><span><?= e(t('common.status')) ?></span><select name="status"><?php foreach ($statuses as $k => $l): ?><option value="<?= e($k) ?>"<?= $post['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span><?= e(t('posts.f_video')) ?></span><input type="url" name="video_url" maxlength="600" value="<?= e($post['video_url']) ?>" placeholder="https://…"><?= $err('video_url') ?></label>
    <div class="field span-2"><span><?= e(t('posts.f_images', ['max' => UPLOAD_MAX_PER_POST])) ?></span><span class="file-field"><input class="file-input" type="file" name="imagenes[]" accept="image/jpeg,image/png,image/webp" multiple id="f-imagenes"><label class="btn-quiet" for="f-imagenes"><?= icon('import') ?><span><?= e(t('posts.f_images_choose')) ?></span></label><span class="file-name" aria-live="polite"><?= e(t('common.no_file')) ?></span></span><?= $err('imagenes') ?></div>
    <label class="field span-2"><span><?= e(t('posts.f_published')) ?></span><input type="url" name="published_url" maxlength="600" value="<?= e($post['published_url']) ?>" placeholder="https://www.instagram.com/p/…"><?= $err('published_url') ?></label>
    <label class="check span-2"><input type="checkbox" name="show_on_profile" value="1"<?= (int) $post['show_on_profile'] ? ' checked' : '' ?>><span><?= e(t('posts.f_show', ['status' => t('status.publicado')])) ?></span></label><?= $err('show_on_profile') ?>
    <div class="form-actions span-2">
      <button class="btn" type="submit" name="accion" value="guardar"><?= e(t('common.save')) ?></button>
      <?php if ($post['id']): ?><button class="btn-danger" type="submit" name="accion" value="borrar" formnovalidate data-confirm="<?= e(t('posts.delete_confirm')) ?>"><?= icon('trash') ?><span><?= e(t('common.delete')) ?></span></button><?php endif; ?>
    </div>
  </form>

  <aside class="post-side">
    <?php if ($linked): ?>
      <section class="panel">
        <h2><?= e(t('common.product')) ?></h2>
        <p><a href="<?= e(url('producto', ['id' => $linked['id']])) ?>"><?= e($linked['title'] ?: $linked['asin']) ?></a></p>
        <?php if ((int) $linked['is_demo']): ?>
          <p><span class="tag-demo">DEMO</span> <?= e(t('posts.demo_warning')) ?></p>
        <?php elseif ($link['kind'] === 'sin_afiliado'): ?>
          <p><span class="badge badge-pending"><?= e(t('aff.pending')) ?></span> <?= e(t('posts.pending_text')) ?></p>
          <p class="linkline"><button type="button" class="btn-quiet copy" data-copy="<?= e($link['url']) ?>"><?= e(t('common.copy_link')) ?></button></p>
        <?php else: ?>
          <p><?= e($link['kind'] === 'propio' ? t('posts.link_ready_own') : t('posts.link_ready_tag')) ?></p>
          <p class="linkline"><button type="button" class="btn-quiet copy" data-copy="<?= e($link['url']) ?>"><?= e(t('common.copy_link')) ?></button></p>
        <?php endif; ?>
      </section>
    <?php endif; ?>
    <?php if ($media): ?>
      <section class="panel">
        <h2><?= e(t('posts.images_title')) ?></h2>
        <ul class="media-grid">
          <?php foreach ($media as $m): ?>
            <li><img src="<?= e(media_url($m['path'])) ?>" alt="" loading="lazy">
              <form method="post" action="<?= e(url('publicacion', ['id' => $post['id']])) ?>"><?= csrf_field() ?><input type="hidden" name="accion" value="quitar_imagen"><input type="hidden" name="media" value="<?= (int) $m['id'] ?>"><button class="btn-icon" type="submit" aria-label="<?= e(t('posts.remove_image')) ?>"><?= icon('close') ?></button></form></li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>
    <section class="panel panel-quiet">
      <h2><?= e(t('posts.before_title')) ?></h2>
      <ul class="plain-list small">
        <li><?= e(t('posts.before_1')) ?></li>
        <li><?= e(t('posts.before_2')) ?></li>
        <li><?= e(t('posts.before_3')) ?></li>
      </ul>
    </section>
  </aside>
</div>
