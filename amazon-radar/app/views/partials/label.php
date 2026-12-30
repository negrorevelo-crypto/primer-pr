<?php
/** Etiqueta de un producto en el radar. @var array $p */
$saved = !empty($p['saved_at']);
$demo = (int) $p['is_demo'] === 1;
$rankTypes = rank_types();
$price = price_text($p);
$back = $_SERVER['REQUEST_URI'] ?? '';
$back = 'index.php' . (str_contains($back, '?') ? substr($back, strpos($back, '?')) : '');
?>
<article class="label<?= $demo ? ' is-demo' : '' ?><?= $saved ? ' is-saved' : '' ?>" data-product="<?= (int) $p['id'] ?>">
  <header class="label-head">
    <span class="label-market"><?= e($p['marketplace']) ?><?php if ($demo): ?><span class="stamp" aria-label="<?= e(t('common.demo_aria')) ?>">DEMO</span><?php endif; ?></span>
    <?php if ($p['rank_position']): ?>
      <span class="label-rank" title="<?= e(t('label.rank_hint')) ?>"><small><?= e(t('common.rank')) ?></small><b>#<?= e(numero($p['rank_position'])) ?></b></span>
    <?php else: ?>
      <span class="label-rank is-empty"><small><?= e(t('common.rank')) ?></small><b><?= missing() ?></b></span>
    <?php endif; ?>
  </header>
  <p class="label-list">
    <?php if ($p['rank_type']): ?>
      <?= e($rankTypes[$p['rank_type']] ?? $p['rank_type']) ?><?= $p['rank_category'] ? ' · ' . e($p['rank_category']) : '' ?>
    <?php else: ?>
      <?= missing(t('label.no_rank')) ?>
    <?php endif; ?>
    <?php if (!empty($p['change'])): $c = $p['change']; $d = $c['from'] - $c['to']; ?>
      <span class="rank-change <?= $d > 0 ? 'up' : ($d < 0 ? 'down' : 'same') ?>" title="<?= e(t('label.change_hint', ['date' => fecha($c['since'])])) ?>">
        <?= $d > 0 ? icon('up') . e(t('label.up', ['n' => numero($d), 'date' => fecha($c['since'])])) : ($d < 0 ? icon('down') . e(t('label.down', ['n' => numero(-$d), 'date' => fecha($c['since'])])) : e(t('label.same', ['date' => fecha($c['since'])]))) ?>
      </span>
    <?php endif; ?>
  </p>
  <div class="label-body">
    <?php if ($p['image_url']): ?>
      <img class="label-img" src="<?= e($p['image_url']) ?>" alt="" loading="lazy" referrerpolicy="no-referrer" width="72" height="72">
    <?php endif; ?>
    <h3 class="label-title"><a href="<?= e(url('producto', ['id' => $p['id']])) ?>"><?= $p['title'] ? e($p['title']) : missing(t('label.no_title')) ?></a></h3>
  </div>
  <dl class="label-fields">
    <div><dt><?= e(t('label.price_seen')) ?></dt><dd><?= $price ? e($price) : missing() ?></dd></div>
    <div><dt><?= e(t('label.rating')) ?></dt><dd><?= $p['rating'] !== null ? e(t('label.rating_value', ['n' => numero($p['rating'], 1)])) : missing() ?></dd></div>
    <div><dt><?= e(t('label.reviews')) ?></dt><dd><?= $p['review_count'] !== null ? e(numero($p['review_count'])) : missing() ?></dd></div>
    <div><dt><?= e(t('common.category')) ?></dt><dd><?= or_missing($p['category']) ?></dd></div>
    <?php if ($p['bought_badge']): ?>
      <div class="wide"><dt><?= e(t('label.badge')) ?></dt><dd><?= e($p['bought_badge']) ?></dd></div>
    <?php endif; ?>
  </dl>
  <footer class="label-foot">
    <div class="label-code">
      <?= barcode_svg($p['asin']) ?>
      <span class="label-asin">ASIN <?= e($p['asin']) ?></span>
    </div>
    <p class="label-source">
      <span><?= e($p['source_name'] ?: (source_types()[$p['source_type']] ?? t('common.unnamed_source'))) ?></span>
      <span><?= e(t('label.observed_on', ['date' => fecha($p['observed_at'])])) ?><?= (int) $p['obs_count'] > 1 ? ' · ' . e(tn('label.captures', (int) $p['obs_count'])) : '' ?></span>
    </p>
    <div class="label-actions">
      <form method="post" action="<?= e(url('guardar')) ?>" class="save-form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
        <input type="hidden" name="volver" value="<?= e($back) ?>">
        <input type="hidden" name="accion" value="<?= $saved ? 'quitar' : 'guardar' ?>">
        <button type="submit" class="btn-save" aria-pressed="<?= $saved ? 'true' : 'false' ?>"><?= icon('saved') ?><span><?= e($saved ? t('label.saved') : t('common.save')) ?></span></button>
      </form>
      <a class="btn-quiet" href="<?= e(url('publicacion', ['producto' => $p['id']])) ?>"><?= icon('posts') ?><span><?= e(t('label.post')) ?></span></a>
      <?php if (!empty($p['link']['url'])): ?>
        <a class="btn-quiet" href="<?= e($p['link']['url']) ?>" target="_blank" rel="noopener noreferrer sponsored"><?= icon('external') ?><span>Amazon</span></a>
      <?php endif; ?>
    </div>
  </footer>
</article>
