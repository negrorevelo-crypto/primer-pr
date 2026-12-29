<?php
$rankTypes = rank_types();
?>
<p class="crumbs"><a href="<?= e(url('radar')) ?>"><?= e(t('nav.products')) ?></a> / <a href="<?= e(url('producto', ['id' => $p['id']])) ?>"><?= $p['title'] ? e($p['title']) : e($p['asin']) ?></a></p>
<header class="page-head">
  <div>
    <h1><?= e(t('cap.title')) ?></h1>
    <p class="page-sub"><?= e($p['marketplace']) ?> · ASIN <code><?= e($p['asin']) ?></code></p>
  </div>
</header>

<?php if ($errors): ?>
  <div class="notice notice-error" role="alert"><ul class="plain-list"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" action="<?= e(url('captura', ['id' => $p['id'], 'obs' => $obs['id']])) ?>" class="panel form-grid">
  <?= csrf_field() ?>
  <p class="span-2 muted"><?= e(t('cap.intro')) ?></p>
  <label class="field"><span><?= e(t('impv.date_seen_one')) ?></span><input type="date" name="fecha_consulta" required value="<?= e($v['fecha_consulta']) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
  <label class="field"><span><?= e(t('impv.where_one')) ?></span><input type="text" name="fuente" maxlength="160" value="<?= e($v['fuente']) ?>" placeholder="<?= e(t('impv.where_ph')) ?>"></label>
  <label class="field"><span><?= e(t('impv.price_seen')) ?></span><input type="text" name="precio" inputmode="decimal" value="<?= e($v['precio']) ?>" placeholder="<?= e(numero(24.99, 2)) ?>"></label>
  <label class="field"><span><?= e(t('impv.currency')) ?></span><input type="text" name="moneda" maxlength="3" value="<?= e($v['moneda']) ?>" placeholder="<?= e(marketplaces()[$p['marketplace']]['currency'] ?? 'USD') ?>" autocapitalize="characters"></label>
  <label class="field"><span><?= e(t('col.tipo_ranking')) ?></span><select name="tipo_ranking"><option value=""><?= e(t('impv.no_ranking')) ?></option><?php foreach ($rankTypes as $k => $l): ?><option value="<?= e($k) ?>"<?= $v['tipo_ranking'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
  <label class="field"><span><?= e(t('col.categoria_ranking')) ?></span><input type="text" name="categoria_ranking" maxlength="160" value="<?= e($v['categoria_ranking']) ?>" placeholder="<?= e(t('impv.list_ph')) ?>"></label>
  <label class="field"><span><?= e(t('col.puesto')) ?></span><input type="number" name="puesto" min="1" inputmode="numeric" value="<?= e($v['puesto']) ?>"></label>
  <label class="field"><span><?= e(t('col.valoracion')) ?></span><input type="text" name="valoracion" inputmode="decimal" value="<?= e($v['valoracion']) ?>" placeholder="<?= e(numero(4.6, 1)) ?>"></label>
  <label class="field"><span><?= e(t('col.num_resenas')) ?></span><input type="text" name="num_resenas" inputmode="numeric" value="<?= e($v['num_resenas']) ?>" placeholder="18342"></label>
  <label class="field"><span><?= e(t('impv.bought_label')) ?></span><input type="text" name="compras_amazon" maxlength="80" value="<?= e($v['compras_amazon']) ?>" placeholder="<?= e(t('impv.bought_ph')) ?>"></label>
  <div class="form-actions span-2">
    <button class="btn" type="submit"><?= e(t('cap.save')) ?></button>
    <a class="btn-quiet" href="<?= e(url('producto', ['id' => $p['id']])) ?>"><?= e(t('cap.back')) ?></a>
  </div>
</form>
