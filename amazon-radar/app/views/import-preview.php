<?php
$counts = array_count_values(array_column($rows, 'status'));
$statusLabel = ['nuevo' => 'Nuevo', 'existente' => 'Ya está: se añade una captura', 'repetida' => 'Repetida en este lote', 'error' => 'Con errores'];
$rankTypes = rank_types();
?>
<header class="page-head">
  <div>
    <h1>Revisar antes de guardar</h1>
    <p class="page-sub">
      <?= (int) ($counts['nuevo'] ?? 0) ?> nuevos · <?= (int) ($counts['existente'] ?? 0) ?> ya en tu radar · <?= (int) ($counts['repetida'] ?? 0) ?> repetidos · <?= (int) ($counts['error'] ?? 0) ?> con errores.
      Los que tienen errores o están repetidos no se guardan.
    </p>
  </div>
</header>

<form method="post" action="<?= e(url('importar_confirmar')) ?>" class="preview">
  <?= csrf_field() ?>
  <input type="hidden" name="token" value="<?= e($token) ?>">
  <div class="table-wrap">
    <table class="table preview-table">
      <thead><tr><th scope="col">Guardar</th><th scope="col">Fila</th><th scope="col" class="col-status">Estado</th><th scope="col">Mercado · ASIN</th><th scope="col">Título</th><th scope="col">Categoría</th><th scope="col">Puesto</th><th scope="col">Datos</th><th scope="col">Visto</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $i => $r): $ok = in_array($r['status'], ['nuevo', 'existente'], true); ?>
        <tr class="st-<?= e($r['status']) ?>">
          <td data-th="Guardar"><?php if ($ok): ?><input type="checkbox" name="incluir[<?= $i ?>]" value="1" checked aria-label="Guardar la fila <?= (int) $r['_line'] ?>"><?php else: ?><span class="missing">No se guarda</span><?php endif; ?></td>
          <td data-th="Fila"><?= (int) $r['_line'] ?></td>
          <td data-th="Estado"><span class="badge badge-<?= e($r['status']) ?>"><?= e($statusLabel[$r['status']] ?? $r['status']) ?></span>
            <?php foreach ($r['errors'] as $msg): ?><p class="row-msg row-error"><?= e($msg) ?></p><?php endforeach; ?>
            <?php foreach ($r['warnings'] as $msg): ?><p class="row-msg"><?= e($msg) ?></p><?php endforeach; ?>
          </td>
          <td data-th="Mercado · ASIN" class="nowrap"><?= or_missing($r['marketplace']) ?><br><?= $r['asin'] ? '<code>' . e($r['asin']) . '</code>' : '<span class="missing">Sin ASIN</span>' ?></td>
          <?php if ($ok): ?>
            <td data-th="Título"><input class="cell-input" type="text" name="filas[<?= $i ?>][title]" maxlength="400" value="<?= e($r['title']) ?>" placeholder="Sin título" aria-label="Título fila <?= (int) $r['_line'] ?>"></td>
            <td data-th="Categoría"><input class="cell-input" type="text" name="filas[<?= $i ?>][category]" maxlength="160" value="<?= e($r['category']) ?>" placeholder="Sin dato" aria-label="Categoría fila <?= (int) $r['_line'] ?>"></td>
            <td data-th="Puesto"><input class="cell-input cell-num" type="number" min="1" inputmode="numeric" name="filas[<?= $i ?>][rank_position]" value="<?= e($r['rank_position']) ?>" placeholder="Sin dato" aria-label="Puesto fila <?= (int) $r['_line'] ?>"></td>
          <?php else: ?>
            <td data-th="Título"><?= or_missing($r['title']) ?></td><td data-th="Categoría"><?= or_missing($r['category']) ?></td><td data-th="Puesto"><?= $r['rank_position'] ? e($r['rank_position']) : '<span class="missing">Sin dato</span>' ?></td>
          <?php endif; ?>
          <td data-th="Datos" class="small">
            <?= $r['rank_type'] ? e($rankTypes[$r['rank_type']]) . ($r['rank_category'] ? ' · ' . e($r['rank_category']) : '') . '<br>' : '' ?>
            <?= $r['price_amount'] !== null ? 'Precio ' . e(numero($r['price_amount'], 2) . ' ' . $r['price_currency']) . '<br>' : '' ?>
            <?= $r['rating'] !== null ? 'Valoración ' . e(numero($r['rating'], 1)) . '<br>' : '' ?>
            <?= $r['review_count'] !== null ? e(numero($r['review_count'])) . ' valoraciones<br>' : '' ?>
            <span class="muted"><?= e($r['source_name']) ?></span>
          </td>
          <td data-th="Visto" class="nowrap"><?= e(fecha($r['observed_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="sticky-actions">
    <a class="btn-quiet" href="<?= e(url('importar', ['modo' => $mode])) ?>">Volver y corregir</a>
    <button class="btn" type="submit"<?= ($counts['nuevo'] ?? 0) + ($counts['existente'] ?? 0) === 0 ? ' disabled' : '' ?>>Guardar en el radar</button>
  </div>
</form>
