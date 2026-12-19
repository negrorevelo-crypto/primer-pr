<?php
$statuses = post_statuses();
$channels = channels();
?>
<header class="page-head">
  <div>
    <h1>Publicaciones</h1>
    <p class="page-sub">Prepara aquí el texto, las imágenes y la fecha. El radar no publica en redes ni en Amazon: tú copias y publicas, y luego lo marcas como publicado.</p>
  </div>
  <a class="btn" href="<?= e(url('publicacion')) ?>"><?= icon('plus') ?><span>Nueva publicación</span></a>
</header>
<nav class="tabs" aria-label="Estado">
  <a href="<?= e(url('publicaciones')) ?>"<?= $status === '' ? ' aria-current="page"' : '' ?>>Todas <span class="count"><?= array_sum(array_map('intval', $counts)) ?></span></a>
  <?php foreach ($statuses as $k => $label): ?>
    <a href="<?= e(url('publicaciones', ['estado' => $k])) ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?> <span class="count"><?= (int) ($counts[$k] ?? 0) ?></span></a>
  <?php endforeach; ?>
</nav>
<?php if ($posts): ?>
  <div class="table-wrap">
    <table class="table posts-table">
      <thead><tr><th scope="col">Publicación</th><th scope="col">Canal</th><th scope="col">Fecha</th><th scope="col">Estado</th><th scope="col">Producto</th></tr></thead>
      <tbody>
        <?php foreach ($posts as $post): ?>
          <tr>
            <td data-th="Publicación"><a href="<?= e(url('publicacion', ['id' => $post['id']])) ?>"><strong><?= e($post['title']) ?></strong></a><?= (int) $post['media_count'] ? '<br><span class="muted small">' . (int) $post['media_count'] . ' imagen' . ((int) $post['media_count'] === 1 ? '' : 'es') . '</span>' : '' ?></td>
            <td data-th="Canal"><?= e($channels[$post['channel']] ?? $post['channel']) ?></td>
            <td data-th="Fecha" class="nowrap"><?= $post['scheduled_at'] ? e(fecha($post['scheduled_at'], true)) : '<span class="missing">Sin fecha</span>' ?></td>
            <td data-th="Estado"><span class="badge badge-<?= e($post['status']) ?>"><?= e($statuses[$post['status']] ?? $post['status']) ?></span><?= (int) $post['show_on_profile'] ? '<br><span class="muted small">En el perfil público</span>' : '' ?></td>
            <td data-th="Producto"><?= $post['product_title'] || $post['asin'] ? e(mb_strimwidth($post['product_title'] ?: $post['asin'], 0, 60, '…')) . ((int) $post['product_is_demo'] ? ' <span class="tag-demo">DEMO</span>' : '') : '<span class="missing">Sin producto</span>' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php else: ?>
  <section class="empty">
    <h2><?= $status === '' ? 'Todavía no hay publicaciones' : 'Nada en «' . e($statuses[$status] ?? '') . '»' ?></h2>
    <p>Desde una etiqueta del radar, toca «Publicar» para empezar un borrador ya unido al producto.</p>
    <p><a class="btn" href="<?= e(url('radar', ['guardados' => '1'])) ?>">Ver mis guardados</a></p>
  </section>
<?php endif; ?>
