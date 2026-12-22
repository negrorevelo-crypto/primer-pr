<?php
$demo = (int) $p['is_demo'] === 1;
$rankTypes = rank_types();
$sources = source_types();
$statuses = post_statuses();
?>
<p class="crumbs"><a href="<?= e(url('radar', $demo ? ['datos' => 'demo'] : [])) ?>"><?= e(t('nav.products')) ?></a> / <?= e($p['asin']) ?></p>
<header class="page-head">
  <div>
    <h1 class="product-title"><?= $p['title'] ? e($p['title']) : e(t('prod.no_title')) ?></h1>
    <p class="page-sub"><?= e($p['marketplace']) ?> · <?= e(marketplace_name($p['marketplace'])) ?> · ASIN <code><?= e($p['asin']) ?></code><?= $demo ? ' · <strong class="tag-demo">' . e(t('common.demo_aria')) . '</strong>' : '' ?></p>
  </div>
  <div class="head-actions">
    <form method="post" action="<?= e(url('guardar')) ?>" class="save-form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="volver" value="<?= e(url('producto', ['id' => $p['id']])) ?>">
      <input type="hidden" name="accion" value="<?= $p['saved_at'] ? 'quitar' : 'guardar' ?>">
      <button type="submit" class="btn-save" aria-pressed="<?= $p['saved_at'] ? 'true' : 'false' ?>"><?= icon('saved') ?><span><?= e($p['saved_at'] ? t('label.saved') : t('common.save')) ?></span></button>
    </form>
    <a class="btn" href="<?= e(url('publicacion', ['producto' => $p['id']])) ?>"><?= icon('posts') ?><span><?= e(t('prod.create_post')) ?></span></a>
  </div>
</header>

<div class="product-grid">
  <section class="label label-detail<?= $demo ? ' is-demo' : '' ?>">
    <header class="label-head">
      <span class="label-market"><?= e($p['marketplace']) ?><?php if ($demo): ?><span class="stamp">DEMO</span><?php endif; ?></span>
      <span class="label-rank"><small><?= e(t('common.rank')) ?></small><b><?= $p['rank_position'] ? '#' . e(numero($p['rank_position'])) : missing() ?></b></span>
    </header>
    <p class="label-list"><?= $p['rank_type'] ? e($rankTypes[$p['rank_type']]) . ($p['rank_category'] ? ' · ' . e($p['rank_category']) : '') : missing(t('label.no_rank')) ?></p>
    <?php if ($p['image_url']): ?><img class="detail-img" src="<?= e($p['image_url']) ?>" alt="" referrerpolicy="no-referrer"><?php endif; ?>
    <dl class="label-fields">
      <div><dt><?= e(t('label.price_seen')) ?></dt><dd><?= ($pt = price_text($p)) ? e($pt) : missing() ?></dd></div>
      <div><dt><?= e(t('label.rating')) ?></dt><dd><?= $p['rating'] !== null ? e(t('label.rating_value', ['n' => numero($p['rating'], 1)])) : missing() ?></dd></div>
      <div><dt><?= e(t('label.reviews')) ?></dt><dd><?= $p['review_count'] !== null ? e(numero($p['review_count'])) : missing() ?></dd></div>
      <div><dt><?= e(t('common.category')) ?></dt><dd><?= or_missing($p['category']) ?></dd></div>
      <div class="wide"><dt><?= e(t('prod.sales')) ?></dt><dd><?= missing(t('prod.sales_na')) ?></dd></div>
      <?php if ($p['bought_badge']): ?><div class="wide"><dt><?= e(t('prod.badge_long')) ?></dt><dd><?= e($p['bought_badge']) ?></dd></div><?php endif; ?>
    </dl>
    <footer class="label-foot">
      <div class="label-code"><?= barcode_svg($p['asin']) ?><span class="label-asin">ASIN <?= e($p['asin']) ?></span></div>
      <?php if (!empty($p['obs_id'])): ?><p class="label-fix"><a href="<?= e(url('captura', ['id' => $p['id'], 'obs' => $p['obs_id']])) ?>"><?= icon('edit') ?><span><?= e(t('cap.fix_latest')) ?></span></a></p><?php endif; ?>
      <p class="label-source"><span><?= e($p['source_name'] ?: ($sources[$p['source_type']] ?? '')) ?></span><span><?= e(t('prod.observed_imported', ['date' => fecha($p['observed_at'], true), 'imported' => fecha($p['imported_at'])])) ?></span></p>
    </footer>
  </section>

  <div class="product-side">
    <section class="panel">
      <h2><?= e(t('prod.link_title')) ?></h2>
      <?php if ($demo): ?>
        <p><?= e(t('prod.link_demo')) ?></p>
      <?php elseif ($link['kind'] === 'propio'): ?>
        <p><?= e(t('prod.link_own')) ?></p>
        <p class="linkline"><a href="<?= e($link['url']) ?>" target="_blank" rel="noopener noreferrer sponsored"><?= e($link['url']) ?></a></p>
      <?php elseif ($link['kind'] === 'etiqueta'): ?>
        <p><?= e(t('prod.link_tag', ['market' => $p['marketplace']])) ?></p>
        <p class="linkline"><a href="<?= e($link['url']) ?>" target="_blank" rel="noopener noreferrer sponsored"><?= e($link['url']) ?></a></p>
      <?php else: ?>
        <p><span class="badge badge-pending"><?= e(t('aff.pending')) ?></span> <?= t_html('prod.link_none', ['affiliate' => raw('<a href="' . e(url('afiliacion')) . '">' . e(t('nav.affiliate')) . '</a>')]) ?></p>
        <p class="linkline"><a href="<?= e($link['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($link['url']) ?></a></p>
      <?php endif; ?>
    </section>

    <section class="panel">
      <h2><?= e(t('prod.posts_title')) ?></h2>
      <?php if ($posts): ?>
        <ul class="plain-list">
          <?php foreach ($posts as $post): ?><li><a href="<?= e(url('publicacion', ['id' => $post['id']])) ?>"><?= e($post['title']) ?></a> <span class="badge badge-<?= e($post['status']) ?>"><?= e($statuses[$post['status']]) ?></span></li><?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="muted"><?= e(t('prod.posts_none')) ?></p>
      <?php endif; ?>
    </section>
  </div>
</div>

<section class="panel">
  <h2><?= e(t('prod.captures')) ?></h2>
  <p class="muted"><?= e(t('prod.captures_note')) ?><?= $change ? '' : ' ' . e(t('prod.captures_none')) ?></p>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th scope="col"><?= e(t('common.observed')) ?></th><th scope="col"><?= e(t('prod.ranking')) ?></th><th scope="col"><?= e(t('common.rank')) ?></th><th scope="col"><?= e(t('prod.price')) ?></th><th scope="col"><?= e(t('label.rating')) ?></th><th scope="col"><?= e(t('label.reviews')) ?></th><th scope="col"><?= e(t('common.source')) ?></th><th scope="col"><span class="sr-only"><?= e(t('common.actions')) ?></span></th></tr></thead>
      <tbody>
      <?php foreach ($observations as $o): ?>
        <tr>
          <td data-th="<?= e(t('common.observed')) ?>" class="nowrap"><?= e(fecha($o['observed_at'], true)) ?></td>
          <td data-th="<?= e(t('prod.ranking')) ?>"><?= $o['rank_type'] ? e($rankTypes[$o['rank_type']]) . ($o['rank_category'] ? ' · ' . e($o['rank_category']) : '') : missing() ?></td>
          <td data-th="<?= e(t('common.rank')) ?>" class="num"><?= $o['rank_position'] ? '#' . e(numero($o['rank_position'])) : missing() ?></td>
          <td data-th="<?= e(t('prod.price')) ?>" class="num"><?= ($pt = price_text($o)) ? e($pt) : missing() ?></td>
          <td data-th="<?= e(t('label.rating')) ?>" class="num"><?= $o['rating'] !== null ? e(numero($o['rating'], 1)) : missing() ?></td>
          <td data-th="<?= e(t('label.reviews')) ?>" class="num"><?= $o['review_count'] !== null ? e(numero($o['review_count'])) : missing() ?></td>
          <td data-th="<?= e(t('common.source')) ?>"><?php $typeLabel = $sources[$o['source_type']] ?? ''; $name = $o['source_name'] ?: $typeLabel; ?><?= e($name) ?><br><span class="muted small"><?= $name !== $typeLabel ? e($typeLabel) . ' · ' : '' ?><?= e(t('prod.imported', ['date' => fecha($o['imported_at'])])) ?></span></td>
          <td data-th="">
            <span class="row-actions"><a class="btn-icon" href="<?= e(url('captura', ['id' => $p['id'], 'obs' => $o['id']])) ?>" aria-label="<?= e(t('cap.fix', ['date' => fecha($o['observed_at'])])) ?>" title="<?= e(t('cap.fix', ['date' => fecha($o['observed_at'])])) ?>"><?= icon('edit') ?></a>
            <form method="post" action="<?= e(url('producto', ['id' => $p['id']])) ?>"><?= csrf_field() ?><input type="hidden" name="accion" value="borrar_captura"><input type="hidden" name="obs" value="<?= (int) $o['id'] ?>"><button class="btn-icon" type="submit" data-confirm="<?= e(t('prod.capture_delete_confirm')) ?>" aria-label="<?= e(t('prod.capture_delete', ['date' => fecha($o['observed_at'])])) ?>"><?= icon('trash') ?></button></form></span>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p><a class="btn-quiet" href="<?= e(url('importar', ['modo' => 'manual', 'asin' => $p['asin'], 'mercado' => $p['marketplace']])) ?>"><?= icon('plus') ?><span><?= e(t('prod.add_capture')) ?></span></a></p>
</section>

<form method="post" action="<?= e(url('producto', ['id' => $p['id']])) ?>" class="panel form-grid">
  <h2 class="span-2"><?= e(t('prod.edit_title')) ?></h2>
  <?= csrf_field() ?>
  <label class="field span-2"><span><?= e(t('col.titulo')) ?></span><input type="text" name="title" maxlength="400" value="<?= e($p['title']) ?>"></label>
  <label class="field"><span><?= e(t('common.category')) ?></span><input type="text" name="category" maxlength="160" value="<?= e($p['category']) ?>"></label>
  <label class="field"><span><?= e(t('prod.image_https')) ?></span><input type="url" name="image_url" maxlength="600" value="<?= e($p['image_url']) ?>"><?php if (!empty($errors['image_url'])): ?><small class="field-error"><?= e($errors['image_url']) ?></small><?php endif; ?></label>
  <label class="field span-2"><span><?= e(t('prod.aff_url')) ?></span><input type="url" name="affiliate_url" maxlength="600" value="<?= e($p['affiliate_url']) ?>" placeholder="<?= e(t('prod.aff_url_ph')) ?>" <?= $demo ? 'disabled' : '' ?>>
    <small><?= e(t('prod.aff_url_help', ['market' => $p['marketplace']])) ?></small>
    <?php if (!empty($errors['affiliate_url'])): ?><small class="field-error"><?= e($errors['affiliate_url']) ?></small><?php endif; ?></label>
  <label class="field span-2"><span><?= e(t('col.notas')) ?></span><textarea name="notes" rows="3" maxlength="2000"><?= e($p['notes']) ?></textarea></label>
  <div class="form-actions span-2">
    <button class="btn" type="submit" name="accion" value="editar"><?= e(t('prod.save_changes')) ?></button>
    <button class="btn-danger" type="submit" name="accion" value="borrar" formnovalidate data-confirm="<?= e(t('prod.delete_confirm')) ?>"><?= icon('trash') ?><span><?= e(t('prod.delete')) ?></span></button>
  </div>
</form>
