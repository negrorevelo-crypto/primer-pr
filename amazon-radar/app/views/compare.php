<?php
$rankTypes = rank_types();
$sources = source_types();
$selectedIds = array_map(fn ($p) => (int) $p['id'], $selected);
$rows = [
    'Mercado' => fn ($p) => e($p['marketplace']),
    'Ranking' => fn ($p) => $p['rank_type'] ? e($rankTypes[$p['rank_type']]) . ($p['rank_category'] ? ' · ' . e($p['rank_category']) : '') : '<span class="missing">Sin dato</span>',
    'Puesto' => fn ($p) => $p['rank_position'] ? '<b class="cmp-rank">#' . e(numero($p['rank_position'])) . '</b>' : '<span class="missing">Sin dato</span>',
    'Precio visto' => fn ($p) => ($t = price_text($p)) ? e($t) : '<span class="missing">Sin dato</span>',
    'Valoración' => fn ($p) => $p['rating'] !== null ? e(numero($p['rating'], 1)) . ' de 5' : '<span class="missing">Sin dato</span>',
    'Valoraciones' => fn ($p) => $p['review_count'] !== null ? e(numero($p['review_count'])) : '<span class="missing">Sin dato</span>',
    'Indicador de Amazon' => fn ($p) => $p['bought_badge'] ? e($p['bought_badge']) : '<span class="missing">Sin dato</span>',
    'Ventas' => fn ($p) => '<span class="missing">No disponible</span>',
    'Categoría' => fn ($p) => or_missing($p['category']),
    'Fuente' => fn ($p) => e($p['source_name'] ?: ($sources[$p['source_type']] ?? '')),
    'Visto el' => fn ($p) => e(fecha($p['observed_at'])),
];
?>
<header class="page-head">
  <div>
    <h1>Comparar guardados</h1>
    <p class="page-sub">Hasta 4 productos lado a lado. Cada dato es de la fecha en que se vio: si las fechas son muy distintas, la comparación es menos justa.</p>
  </div>
</header>

<?php if (!$saved): ?>
  <section class="empty">
    <h2>No tienes productos guardados</h2>
    <p>Guarda productos desde el radar para compararlos aquí.</p>
    <p><a class="btn" href="<?= e(url('radar')) ?>">Ir al radar</a></p>
  </section>
<?php else: ?>
  <details class="filters"<?= count($saved) > 1 ? '' : ' open' ?>>
    <summary><?= icon('compare') ?><span>Elegir productos (<?= count($selected) ?> de <?= count($saved) ?>)</span></summary>
    <form method="get" action="index.php" class="pick-list" data-max="4">
      <input type="hidden" name="r" value="comparar">
      <?php foreach ($saved as $p): ?>
        <label class="pick"><input type="checkbox" name="ids[]" value="<?= (int) $p['id'] ?>"<?= in_array((int) $p['id'], $selectedIds, true) ? ' checked' : '' ?>>
          <span><?= e($p['title'] ?: $p['asin']) ?></span><?= (int) $p['is_demo'] ? ' <span class="tag-demo">DEMO</span>' : '' ?></label>
      <?php endforeach; ?>
      <div class="filters-actions"><button class="btn" type="submit">Comparar</button></div>
    </form>
  </details>
  <?php if ($mixed): ?><p class="notice notice-error" role="alert">Estás comparando datos reales con datos demo. Los demo son inventados: no saques conclusiones de esta tabla.</p><?php endif; ?>
  <div class="table-wrap">
    <table class="table compare-table">
      <thead><tr><th scope="col"><span class="sr-only">Dato</span></th>
        <?php foreach ($selected as $p): ?>
          <th scope="col"><a href="<?= e(url('producto', ['id' => $p['id']])) ?>"><?= e(mb_strimwidth($p['title'] ?: $p['asin'], 0, 70, '…')) ?></a><?= (int) $p['is_demo'] ? ' <span class="tag-demo">DEMO</span>' : '' ?><br><code><?= e($p['asin']) ?></code></th>
        <?php endforeach; ?>
      </tr></thead>
      <tbody>
        <?php foreach ($rows as $label => $fn): ?>
          <tr><th scope="row"><?= e($label) ?></th><?php foreach ($selected as $p): ?><td><?= $fn($p) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        <tr><th scope="row"><span class="sr-only">Acciones</span></th><?php foreach ($selected as $p): ?><td><a class="btn-quiet" href="<?= e(url('publicacion', ['producto' => $p['id']])) ?>"><?= icon('posts') ?><span>Publicar</span></a></td><?php endforeach; ?></tr>
      </tbody>
    </table>
  </div>
<?php endif; ?>
