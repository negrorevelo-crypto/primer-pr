<?php
$demo = (int) $p['is_demo'] === 1;
$rankTypes = rank_types();
$sources = source_types();
$statuses = post_statuses();
?>
<p class="crumbs"><a href="<?= e(url('radar', $demo ? ['datos' => 'demo'] : [])) ?>">Radar</a> / <?= e($p['asin']) ?></p>
<header class="page-head">
  <div>
    <h1 class="product-title"><?= $p['title'] ? e($p['title']) : 'Producto sin título' ?></h1>
    <p class="page-sub"><?= e($p['marketplace']) ?> · <?= e(marketplace_name($p['marketplace'])) ?> · ASIN <code><?= e($p['asin']) ?></code><?= $demo ? ' · <strong class="tag-demo">Dato de demostración</strong>' : '' ?></p>
  </div>
  <div class="head-actions">
    <form method="post" action="<?= e(url('guardar')) ?>" class="save-form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="volver" value="<?= e(url('producto', ['id' => $p['id']])) ?>">
      <input type="hidden" name="accion" value="<?= $p['saved_at'] ? 'quitar' : 'guardar' ?>">
      <button type="submit" class="btn-save" aria-pressed="<?= $p['saved_at'] ? 'true' : 'false' ?>"><?= icon('saved') ?><span><?= $p['saved_at'] ? 'Guardado' : 'Guardar' ?></span></button>
    </form>
    <a class="btn" href="<?= e(url('publicacion', ['producto' => $p['id']])) ?>"><?= icon('posts') ?><span>Crear publicación</span></a>
  </div>
</header>

<div class="product-grid">
  <section class="label label-detail<?= $demo ? ' is-demo' : '' ?>">
    <header class="label-head">
      <span class="label-market"><?= e($p['marketplace']) ?><?php if ($demo): ?><span class="stamp">DEMO</span><?php endif; ?></span>
      <span class="label-rank"><small>Puesto</small><b><?= $p['rank_position'] ? '#' . e(numero($p['rank_position'])) : '<span class="missing">Sin dato</span>' ?></b></span>
    </header>
    <p class="label-list"><?= $p['rank_type'] ? e($rankTypes[$p['rank_type']]) . ($p['rank_category'] ? ' · ' . e($p['rank_category']) : '') : '<span class="missing">Sin ranking registrado</span>' ?></p>
    <?php if ($p['image_url']): ?><img class="detail-img" src="<?= e($p['image_url']) ?>" alt="" referrerpolicy="no-referrer"><?php endif; ?>
    <dl class="label-fields">
      <div><dt>Precio visto</dt><dd><?= ($t = price_text($p)) ? e($t) : '<span class="missing">Sin dato</span>' ?></dd></div>
      <div><dt>Valoración</dt><dd><?= $p['rating'] !== null ? e(numero($p['rating'], 1)) . ' de 5' : '<span class="missing">Sin dato</span>' ?></dd></div>
      <div><dt>Valoraciones</dt><dd><?= $p['review_count'] !== null ? e(numero($p['review_count'])) : '<span class="missing">Sin dato</span>' ?></dd></div>
      <div><dt>Categoría</dt><dd><?= or_missing($p['category']) ?></dd></div>
      <div class="wide"><dt>Ventas</dt><dd><span class="missing">No disponible: Amazon no publica unidades vendidas y el radar no las estima.</span></dd></div>
      <?php if ($p['bought_badge']): ?><div class="wide"><dt>Indicador que muestra Amazon (aproximado, copiado tal cual)</dt><dd><?= e($p['bought_badge']) ?></dd></div><?php endif; ?>
    </dl>
    <footer class="label-foot">
      <div class="label-code"><?= barcode_svg($p['asin']) ?><span class="label-asin">ASIN <?= e($p['asin']) ?></span></div>
      <p class="label-source"><span><?= e($p['source_name'] ?: ($sources[$p['source_type']] ?? '')) ?></span><span>Visto el <?= e(fecha($p['observed_at'], true)) ?> · importado el <?= e(fecha($p['imported_at'])) ?></span></p>
    </footer>
  </section>

  <div class="product-side">
    <section class="panel">
      <h2>Enlace a Amazon</h2>
      <?php if ($demo): ?>
        <p>Los productos demo no tienen enlace: su ASIN es inventado.</p>
      <?php elseif ($link['kind'] === 'propio'): ?>
        <p>Usa tu enlace de afiliado guardado, tal cual lo copiaste.</p>
        <p class="linkline"><a href="<?= e($link['url']) ?>" target="_blank" rel="noopener noreferrer sponsored"><?= e($link['url']) ?></a></p>
      <?php elseif ($link['kind'] === 'etiqueta'): ?>
        <p>Ficha con tu identificador de afiliado de <?= e($p['marketplace']) ?>.</p>
        <p class="linkline"><a href="<?= e($link['url']) ?>" target="_blank" rel="noopener noreferrer sponsored"><?= e($link['url']) ?></a></p>
      <?php else: ?>
        <p><span class="badge badge-pending">Afiliación pendiente</span> Este enlace no genera comisión. Puedes seguir preparando contenido; cuando tengas tu identificador, agrégalo en <a href="<?= e(url('afiliacion')) ?>">Afiliación</a>.</p>
        <p class="linkline"><a href="<?= e($link['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($link['url']) ?></a></p>
      <?php endif; ?>
    </section>

    <section class="panel">
      <h2>Publicaciones de este producto</h2>
      <?php if ($posts): ?>
        <ul class="plain-list">
          <?php foreach ($posts as $post): ?><li><a href="<?= e(url('publicacion', ['id' => $post['id']])) ?>"><?= e($post['title']) ?></a> <span class="badge badge-<?= e($post['status']) ?>"><?= e($statuses[$post['status']]) ?></span></li><?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="muted">Todavía ninguna.</p>
      <?php endif; ?>
    </section>
  </div>
</div>

<section class="panel">
  <h2>Capturas</h2>
  <p class="muted">Cada captura es lo que se vio en una fecha. El cambio de puesto solo se calcula entre capturas reales del mismo tipo de ranking.<?= $change ? '' : ' Este producto todavía no tiene dos capturas comparables.' ?></p>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th scope="col">Visto</th><th scope="col">Ranking</th><th scope="col">Puesto</th><th scope="col">Precio</th><th scope="col">Valoración</th><th scope="col">Valoraciones</th><th scope="col">Fuente</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
      <tbody>
      <?php foreach ($observations as $o): ?>
        <tr>
          <td data-th="Visto" class="nowrap"><?= e(fecha($o['observed_at'], true)) ?></td>
          <td data-th="Ranking"><?= $o['rank_type'] ? e($rankTypes[$o['rank_type']]) . ($o['rank_category'] ? ' · ' . e($o['rank_category']) : '') : '<span class="missing">Sin dato</span>' ?></td>
          <td data-th="Puesto" class="num"><?= $o['rank_position'] ? '#' . e(numero($o['rank_position'])) : '<span class="missing">Sin dato</span>' ?></td>
          <td data-th="Precio" class="num"><?= ($t = price_text($o)) ? e($t) : '<span class="missing">Sin dato</span>' ?></td>
          <td data-th="Valoración" class="num"><?= $o['rating'] !== null ? e(numero($o['rating'], 1)) : '<span class="missing">Sin dato</span>' ?></td>
          <td data-th="Valoraciones" class="num"><?= $o['review_count'] !== null ? e(numero($o['review_count'])) : '<span class="missing">Sin dato</span>' ?></td>
          <td data-th="Fuente"><?php $typeLabel = $sources[$o['source_type']] ?? ''; $name = $o['source_name'] ?: $typeLabel; ?><?= e($name) ?><br><span class="muted small"><?= $name !== $typeLabel ? e($typeLabel) . ' · ' : '' ?>importado <?= e(fecha($o['imported_at'])) ?></span></td>
          <td data-th="">
            <form method="post" action="<?= e(url('producto', ['id' => $p['id']])) ?>"><?= csrf_field() ?><input type="hidden" name="accion" value="borrar_captura"><input type="hidden" name="obs" value="<?= (int) $o['id'] ?>"><button class="btn-icon" type="submit" data-confirm="¿Borrar esta captura?" aria-label="Borrar la captura del <?= e(fecha($o['observed_at'])) ?>"><?= icon('trash') ?></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p><a class="btn-quiet" href="<?= e(url('importar', ['modo' => 'manual', 'url' => product_url($p['marketplace'], $p['asin'])])) ?>"><?= icon('plus') ?><span>Añadir una captura nueva</span></a></p>
</section>

<form method="post" action="<?= e(url('producto', ['id' => $p['id']])) ?>" class="panel form-grid">
  <h2 class="span-2">Editar datos del producto</h2>
  <?= csrf_field() ?>
  <label class="field span-2"><span>Título</span><input type="text" name="title" maxlength="400" value="<?= e($p['title']) ?>"></label>
  <label class="field"><span>Categoría</span><input type="text" name="category" maxlength="160" value="<?= e($p['category']) ?>"></label>
  <label class="field"><span>Enlace de imagen (https)</span><input type="url" name="image_url" maxlength="600" value="<?= e($p['image_url']) ?>"><?php if (!empty($errors['image_url'])): ?><small class="field-error"><?= e($errors['image_url']) ?></small><?php endif; ?></label>
  <label class="field span-2"><span>Tu enlace de afiliado para este producto (opcional)</span><input type="url" name="affiliate_url" maxlength="600" value="<?= e($p['affiliate_url']) ?>" placeholder="Pégalo tal cual de SiteStripe, por ejemplo https://amzn.to/…" <?= $demo ? 'disabled' : '' ?>>
    <small>Se usa sin cambiarle nada. Si lo dejas vacío y tienes un identificador para <?= e($p['marketplace']) ?>, el radar arma el enlace con ?tag=.</small>
    <?php if (!empty($errors['affiliate_url'])): ?><small class="field-error"><?= e($errors['affiliate_url']) ?></small><?php endif; ?></label>
  <label class="field span-2"><span>Notas</span><textarea name="notes" rows="3" maxlength="2000"><?= e($p['notes']) ?></textarea></label>
  <div class="form-actions span-2">
    <button class="btn" type="submit" name="accion" value="editar">Guardar cambios</button>
    <button class="btn-danger" type="submit" name="accion" value="borrar" formnovalidate data-confirm="¿Borrar este producto y todas sus capturas? Las publicaciones quedan sin producto asociado."><?= icon('trash') ?><span>Borrar producto</span></button>
  </div>
</form>
