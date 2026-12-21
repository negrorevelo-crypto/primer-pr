<?php
$rankTypes = rank_types();
$sources = source_types();
$selectedIds = array_map(fn ($p) => (int) $p['id'], $selected);
$rows = [
    t('common.market') => fn ($p) => e($p['marketplace']),
    t('prod.ranking') => fn ($p) => $p['rank_type'] ? e($rankTypes[$p['rank_type']]) . ($p['rank_category'] ? ' · ' . e($p['rank_category']) : '') : missing(),
    t('common.rank') => fn ($p) => $p['rank_position'] ? '<b class="cmp-rank">#' . e(numero($p['rank_position'])) . '</b>' : missing(),
    t('label.price_seen') => fn ($p) => ($pt = price_text($p)) ? e($pt) : missing(),
    t('label.rating') => fn ($p) => $p['rating'] !== null ? e(t('label.rating_value', ['n' => numero($p['rating'], 1)])) : missing(),
    t('label.reviews') => fn ($p) => $p['review_count'] !== null ? e(numero($p['review_count'])) : missing(),
    t('cmp.badge') => fn ($p) => $p['bought_badge'] ? e($p['bought_badge']) : missing(),
    t('prod.sales') => fn ($p) => missing(t('common.not_available')),
    t('common.category') => fn ($p) => or_missing($p['category']),
    t('common.source') => fn ($p) => e($p['source_name'] ?: ($sources[$p['source_type']] ?? '')),
    t('cmp.observed_on') => fn ($p) => e(fecha($p['observed_at'])),
];
?>
<header class="page-head">
  <div>
    <h1><?= e(t('cmp.title')) ?></h1>
    <p class="page-sub"><?= e(t('cmp.sub')) ?></p>
  </div>
</header>

<?php if (!$saved): ?>
  <section class="empty">
    <h2><?= e(t('cmp.empty_title')) ?></h2>
    <p><?= e(t('cmp.empty_text')) ?></p>
    <p><a class="btn" href="<?= e(url('radar')) ?>"><?= e(t('cmp.go_radar')) ?></a></p>
  </section>
<?php else: ?>
  <details class="filters"<?= count($saved) > 1 ? '' : ' open' ?>>
    <summary><?= icon('compare') ?><span><?= e(t('cmp.pick', ['n' => count($selected), 'total' => count($saved)])) ?></span></summary>
    <form method="get" action="index.php" class="pick-list" data-max="4">
      <input type="hidden" name="r" value="comparar">
      <?php foreach ($saved as $p): ?>
        <label class="pick"><input type="checkbox" name="ids[]" value="<?= (int) $p['id'] ?>"<?= in_array((int) $p['id'], $selectedIds, true) ? ' checked' : '' ?>>
          <span><?= e($p['title'] ?: $p['asin']) ?></span><?= (int) $p['is_demo'] ? ' <span class="tag-demo">DEMO</span>' : '' ?></label>
      <?php endforeach; ?>
      <div class="filters-actions"><button class="btn" type="submit"><?= e(t('nav.compare')) ?></button></div>
    </form>
  </details>
  <?php if ($mixed): ?><p class="notice notice-error" role="alert"><?= e(t('cmp.mixed')) ?></p><?php endif; ?>
  <div class="table-wrap">
    <table class="table compare-table">
      <thead><tr><th scope="col"><span class="sr-only"><?= e(t('cmp.field')) ?></span></th>
        <?php foreach ($selected as $p): ?>
          <th scope="col"><a href="<?= e(url('producto', ['id' => $p['id']])) ?>"><?= e(mb_strimwidth($p['title'] ?: $p['asin'], 0, 70, '…')) ?></a><?= (int) $p['is_demo'] ? ' <span class="tag-demo">DEMO</span>' : '' ?><br><code><?= e($p['asin']) ?></code></th>
        <?php endforeach; ?>
      </tr></thead>
      <tbody>
        <?php foreach ($rows as $label => $fn): ?>
          <tr><th scope="row"><?= e($label) ?></th><?php foreach ($selected as $p): ?><td><?= $fn($p) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        <tr><th scope="row"><span class="sr-only"><?= e(t('common.actions')) ?></span></th><?php foreach ($selected as $p): ?><td><a class="btn-quiet" href="<?= e(url('publicacion', ['producto' => $p['id']])) ?>"><?= icon('posts') ?><span><?= e(t('label.post')) ?></span></a></td><?php endforeach; ?></tr>
      </tbody>
    </table>
  </div>
<?php endif; ?>
