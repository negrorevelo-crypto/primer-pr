<?php
$counts = array_count_values(array_column($rows, 'status'));
$statusLabel = ['nuevo' => t('prev.st_new'), 'existente' => t('prev.st_existing'), 'repetida' => t('prev.st_repeated'), 'error' => t('prev.st_error')];
$rankTypes = rank_types();
?>
<header class="page-head">
  <div>
    <h1><?= e(t('prev.title')) ?></h1>
    <p class="page-sub">
      <?= e(t('prev.summary', ['new' => numero($counts['nuevo'] ?? 0), 'existing' => numero($counts['existente'] ?? 0), 'repeated' => numero($counts['repetida'] ?? 0), 'errors' => numero($counts['error'] ?? 0)])) ?>
      <?= e(t('prev.summary_note')) ?>
    </p>
  </div>
</header>

<form method="post" action="<?= e(url('importar_confirmar')) ?>" class="preview">
  <?= csrf_field() ?>
  <input type="hidden" name="token" value="<?= e($token) ?>">
  <div class="table-wrap">
    <table class="table preview-table">
      <thead><tr><th scope="col"><?= e(t('common.save')) ?></th><th scope="col"><?= e(t('prev.row')) ?></th><th scope="col" class="col-status"><?= e(t('common.status')) ?></th><th scope="col"><?= e(t('prev.market_asin')) ?></th><th scope="col"><?= e(t('radar.sort_title')) ?></th><th scope="col"><?= e(t('common.category')) ?></th><th scope="col"><?= e(t('common.rank')) ?></th><th scope="col"><?= e(t('prev.data')) ?></th><th scope="col"><?= e(t('common.observed')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $i => $r): $ok = in_array($r['status'], ['nuevo', 'existente'], true); $line = (int) $r['_line']; ?>
        <tr class="st-<?= e($r['status']) ?>">
          <td data-th="<?= e(t('common.save')) ?>"><?php if ($ok): ?><input type="checkbox" name="incluir[<?= $i ?>]" value="1" checked aria-label="<?= e(t('prev.save_row', ['n' => $line])) ?>"><?php else: ?><?= missing(t('prev.not_saved')) ?><?php endif; ?></td>
          <td data-th="<?= e(t('prev.row')) ?>"><?= $line ?></td>
          <td data-th="<?= e(t('common.status')) ?>"><span class="badge badge-<?= e($r['status']) ?>"><?= e($statusLabel[$r['status']] ?? $r['status']) ?></span>
            <?php foreach ($r['errors'] as $msg): ?><p class="row-msg row-error"><?= e($msg) ?></p><?php endforeach; ?>
            <?php foreach ($r['warnings'] as $msg): ?><p class="row-msg"><?= e($msg) ?></p><?php endforeach; ?>
          </td>
          <td data-th="<?= e(t('prev.market_asin')) ?>" class="nowrap"><?= or_missing($r['marketplace']) ?><br><?= $r['asin'] ? '<code>' . e($r['asin']) . '</code>' : missing(t('prev.no_asin')) ?></td>
          <?php if ($ok): ?>
            <td data-th="<?= e(t('radar.sort_title')) ?>"><input class="cell-input" type="text" name="filas[<?= $i ?>][title]" maxlength="400" value="<?= e($r['title']) ?>" placeholder="<?= e(t('prev.no_title')) ?>" aria-label="<?= e(t('prev.title_row', ['n' => $line])) ?>"></td>
            <td data-th="<?= e(t('common.category')) ?>"><input class="cell-input" type="text" name="filas[<?= $i ?>][category]" maxlength="160" value="<?= e($r['category']) ?>" placeholder="<?= e(t('common.no_data')) ?>" aria-label="<?= e(t('prev.category_row', ['n' => $line])) ?>"></td>
            <td data-th="<?= e(t('common.rank')) ?>"><input class="cell-input cell-num" type="number" min="1" inputmode="numeric" name="filas[<?= $i ?>][rank_position]" value="<?= e($r['rank_position']) ?>" placeholder="<?= e(t('common.no_data')) ?>" aria-label="<?= e(t('prev.rank_row', ['n' => $line])) ?>"></td>
          <?php else: ?>
            <td data-th="<?= e(t('radar.sort_title')) ?>"><?= or_missing($r['title']) ?></td><td data-th="<?= e(t('common.category')) ?>"><?= or_missing($r['category']) ?></td><td data-th="<?= e(t('common.rank')) ?>"><?= $r['rank_position'] ? e(numero($r['rank_position'])) : missing() ?></td>
          <?php endif; ?>
          <td data-th="<?= e(t('prev.data')) ?>" class="small">
            <?= $r['rank_type'] ? e($rankTypes[$r['rank_type']]) . ($r['rank_category'] ? ' · ' . e($r['rank_category']) : '') . '<br>' : '' ?>
            <?= $r['price_amount'] !== null ? e(t('prev.price', ['value' => numero($r['price_amount'], 2) . ' ' . $r['price_currency']])) . '<br>' : '' ?>
            <?= $r['rating'] !== null ? e(t('prev.rating', ['value' => numero($r['rating'], 1)])) . '<br>' : '' ?>
            <?= $r['review_count'] !== null ? e(tn('prev.reviews', (int) $r['review_count'])) . '<br>' : '' ?>
            <span class="muted"><?= e($r['source_name']) ?></span>
          </td>
          <td data-th="<?= e(t('common.observed')) ?>" class="nowrap"><?= e(fecha($r['observed_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="sticky-actions">
    <a class="btn-quiet" href="<?= e(url('importar', ['modo' => $mode])) ?>"><?= e(t('prev.back_fix')) ?></a>
    <button class="btn" type="submit"<?= ($counts['nuevo'] ?? 0) + ($counts['existente'] ?? 0) === 0 ? ' disabled' : '' ?>><?= e(t('prev.save_btn')) ?></button>
  </div>
</form>
