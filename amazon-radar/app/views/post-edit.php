<?php
$statuses = post_statuses();
$channels = channels();
$err = fn ($k) => !empty($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : '';
$when = !empty($post['scheduled_at']) ? date('Y-m-d\TH:i', strtotime($post['scheduled_at'])) : '';
?>
<p class="crumbs"><a href="<?= e(url('publicaciones')) ?>">Publicaciones</a> / <?= $post['id'] ? 'Editar' : 'Nueva' ?></p>
<header class="page-head"><div><h1><?= $post['id'] ? e($post['title']) : 'Nueva publicación' ?></h1></div></header>
<?php if ($errors): ?><p class="notice notice-error" role="alert">Revisa los campos marcados.</p><?php endif; ?>

<div class="post-grid">
  <form method="post" action="<?= e(url('publicacion', $post['id'] ? ['id' => $post['id']] : [])) ?>" enctype="multipart/form-data" class="panel form-grid" id="post-form">
    <?= csrf_field() ?>
    <label class="field span-2"><span>Nombre interno</span><input type="text" name="title" maxlength="160" required value="<?= e($post['title']) ?>"><?= $err('title') ?></label>
    <label class="field span-2"><span>Producto</span>
      <select name="product_id"><option value="">Sin producto</option>
        <?php foreach ($products as $pr): ?><option value="<?= (int) $pr['id'] ?>"<?= (int) $post['product_id'] === (int) $pr['id'] ? ' selected' : '' ?>><?= e(mb_strimwidth($pr['title'] ?: $pr['asin'], 0, 80, '…')) ?> (<?= e($pr['marketplace']) ?>)<?= $pr['saved_at'] ? ' · guardado' : '' ?><?= (int) $pr['is_demo'] ? ' · DEMO' : '' ?></option><?php endforeach; ?>
      </select><?= $err('product_id') ?></label>
    <label class="field span-2"><span>Texto de la publicación</span><textarea name="body" rows="9" maxlength="5000" data-count="body-count"><?= e($post['body']) ?></textarea><small><span id="body-count"><?= mb_strlen((string) $post['body']) ?></span> de 5000 caracteres. Si llevas enlace de afiliado, incluye la aclaración de que ganas comisión.</small></label>
    <label class="field"><span>Canal</span><select name="channel"><?php foreach ($channels as $k => $l): ?><option value="<?= e($k) ?>"<?= $post['channel'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $err('channel') ?></label>
    <label class="field"><span>Fecha y hora previstas</span><input type="datetime-local" name="scheduled_at" value="<?= e($when) ?>"><?= $err('scheduled_at') ?></label>
    <label class="field"><span>Estado</span><select name="status"><?php foreach ($statuses as $k => $l): ?><option value="<?= e($k) ?>"<?= $post['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Enlace del video (opcional)</span><input type="url" name="video_url" maxlength="600" value="<?= e($post['video_url']) ?>" placeholder="https://…"><?= $err('video_url') ?></label>
    <div class="field span-2"><span>Imágenes (JPG, PNG o WebP, hasta 5 MB cada una, máximo <?= UPLOAD_MAX_PER_POST ?>)</span><span class="file-field"><input class="file-input" type="file" name="imagenes[]" accept="image/jpeg,image/png,image/webp" multiple id="f-imagenes"><label class="btn-quiet" for="f-imagenes"><?= icon('import') ?><span>Elegir imágenes</span></label><span class="file-name" aria-live="polite">Ningún archivo elegido</span></span><?= $err('imagenes') ?></div>
    <label class="field span-2"><span>Enlace de la publicación ya hecha (opcional)</span><input type="url" name="published_url" maxlength="600" value="<?= e($post['published_url']) ?>" placeholder="https://www.instagram.com/p/…"><?= $err('published_url') ?></label>
    <label class="check span-2"><input type="checkbox" name="show_on_profile" value="1"<?= (int) $post['show_on_profile'] ? ' checked' : '' ?>><span>Mostrar en mi perfil público (solo si está «Publicado» y el producto no es demo)</span></label><?= $err('show_on_profile') ?>
    <div class="form-actions span-2">
      <button class="btn" type="submit" name="accion" value="guardar">Guardar</button>
      <?php if ($post['id']): ?><button class="btn-danger" type="submit" name="accion" value="borrar" formnovalidate data-confirm="¿Borrar esta publicación y sus imágenes?"><?= icon('trash') ?><span>Borrar</span></button><?php endif; ?>
    </div>
  </form>

  <aside class="post-side">
    <?php if ($linked): ?>
      <section class="panel">
        <h2>Producto</h2>
        <p><a href="<?= e(url('producto', ['id' => $linked['id']])) ?>"><?= e($linked['title'] ?: $linked['asin']) ?></a></p>
        <?php if ((int) $linked['is_demo']): ?>
          <p><span class="tag-demo">DEMO</span> Producto inventado: no lo publiques.</p>
        <?php elseif ($link['kind'] === 'sin_afiliado'): ?>
          <p><span class="badge badge-pending">Afiliación pendiente</span> Puedes preparar todo; el enlace aún no genera comisión.</p>
          <p class="linkline"><button type="button" class="btn-quiet copy" data-copy="<?= e($link['url']) ?>">Copiar enlace</button></p>
        <?php else: ?>
          <p>Enlace de afiliado listo (<?= $link['kind'] === 'propio' ? 'el que guardaste' : 'con tu identificador' ?>).</p>
          <p class="linkline"><button type="button" class="btn-quiet copy" data-copy="<?= e($link['url']) ?>">Copiar enlace</button></p>
        <?php endif; ?>
      </section>
    <?php endif; ?>
    <?php if ($media): ?>
      <section class="panel">
        <h2>Imágenes</h2>
        <ul class="media-grid">
          <?php foreach ($media as $m): ?>
            <li><img src="<?= e(media_url($m['path'])) ?>" alt="" loading="lazy">
              <form method="post" action="<?= e(url('publicacion', ['id' => $post['id']])) ?>"><?= csrf_field() ?><input type="hidden" name="accion" value="quitar_imagen"><input type="hidden" name="media" value="<?= (int) $m['id'] ?>"><button class="btn-icon" type="submit" aria-label="Quitar imagen"><?= icon('close') ?></button></form></li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>
    <section class="panel panel-quiet">
      <h2>Antes de publicar</h2>
      <ul class="plain-list small">
        <li>No pongas precios ni estrellas en el texto: cambian y Amazon solo permite mostrarlos con datos actualizados de su API.</li>
        <li>Si el enlace genera comisión, dilo claro (por ejemplo: «Como afiliado de Amazon, gano comisión por compras que cumplen los requisitos»).</li>
        <li>Usa tus propias fotos o videos del producto.</li>
      </ul>
    </section>
  </aside>
</div>
