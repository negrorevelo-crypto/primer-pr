<?php
$tabs = ['enlaces' => t('impv.tab_links'), 'hoja' => t('impv.tab_sheet'), 'csv' => t('impv.tab_csv'), 'manual' => t('impv.tab_manual')];
$marketSelect = function (string $name, string $selected, bool $optional = false) {
    $html = '<select name="' . e($name) . '">' . ($optional ? '<option value="">' . e(t('impv.market_from_link')) . '</option>' : '');
    foreach (marketplaces() as $key => $m) {
        $html .= '<option value="' . e($key) . '"' . ($key === $selected ? ' selected' : '') . '>' . e($key . ' · ' . $m['name']) . '</option>';
    }
    return $html . '</select>';
};
?>
<header class="page-head">
  <div>
    <h1><?= e(t('radar.import_btn')) ?></h1>
    <p class="page-sub"><?= e(t('impv.sub')) ?></p>
  </div>
  <a class="btn-quiet" href="<?= e(url('plantilla')) ?>"><?= icon('download') ?><span><?= e(t('impv.template')) ?></span></a>
</header>

<nav class="tabs" aria-label="<?= e(t('impv.tabs_aria')) ?>">
  <?php foreach ($tabs as $k => $label): ?>
    <a href="<?= e(url('importar', ['modo' => $k])) ?>"<?= $mode === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($error): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif; ?>

<form method="post" action="<?= e(url('importar', ['modo' => $mode])) ?>" enctype="multipart/form-data" class="panel form-grid">
  <?= csrf_field() ?>
  <?php if ($mode === 'enlaces'): ?>
    <label class="field span-2"><span><?= e(t('impv.links_label')) ?></span>
      <textarea name="enlaces" rows="8" required placeholder="https://www.amazon.com/dp/B0XXXXXXXX&#10;https://www.amazon.es/Producto/dp/B0YYYYYYYY/ref=…&#10;B0ZZZZZZZZ"><?= e(input('enlaces')) ?></textarea>
      <small><?= e(t('impv.links_help')) ?></small>
    </label>
    <label class="field"><span><?= e(t('impv.market_loose')) ?></span><?= $marketSelect('mercado', $defaultMarket) ?></label>
    <label class="field"><span><?= e(t('impv.date_seen_pl')) ?></span><input type="date" name="fecha_consulta" value="<?= e(input('fecha_consulta', date('Y-m-d'))) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
    <label class="field span-2"><span><?= e(t('impv.where_pl')) ?></span><input type="text" name="fuente" maxlength="160" value="<?= e(input('fuente')) ?>" placeholder="<?= e(t('impv.where_ph')) ?>"></label>
    <p class="hint span-2"><?= e(t('impv.links_hint')) ?></p>
  <?php elseif ($mode === 'hoja'): ?>
    <label class="field span-2"><span><?= e(t('impv.sheet_label')) ?></span>
      <textarea name="filas" rows="10" required spellcheck="false" class="mono" placeholder="<?= e(t('impv.sheet_ph')) ?>"><?= e((string) ($_POST['filas'] ?? '')) ?></textarea>
      <small><?= t_html('impv.sheet_help', ['template' => raw('<a href="' . e(url('plantilla')) . '">' . e(t('impv.template_word')) . '</a>')]) ?></small>
    </label>
    <label class="field"><span><?= e(t('impv.market_default')) ?></span><?= $marketSelect('mercado', $defaultMarket) ?></label>
    <label class="field"><span><?= e(t('impv.source_default')) ?></span><input type="text" name="fuente" maxlength="160" value="<?= e(input('fuente')) ?>" placeholder="<?= e(t('impv.source_sheet_ph')) ?>"></label>
  <?php elseif ($mode === 'csv'): ?>
    <div class="field span-2"><span><?= e(t('impv.csv_label')) ?></span><span class="file-field"><input class="file-input" type="file" name="archivo" accept=".csv,.txt,.tsv,text/csv" required id="f-archivo"><label class="btn-quiet" for="f-archivo"><?= icon('import') ?><span><?= e(t('impv.csv_choose')) ?></span></label><span class="file-name" aria-live="polite"><?= e(t('common.no_file')) ?></span></span>
      <small><?= t_html('impv.csv_help', ['template' => raw('<a href="' . e(url('plantilla')) . '">' . e(t('impv.template_word')) . '</a>')]) ?></small>
    </div>
    <label class="field"><span><?= e(t('impv.market_default')) ?></span><?= $marketSelect('mercado', $defaultMarket) ?></label>
    <label class="field"><span><?= e(t('impv.source_default')) ?></span><input type="text" name="fuente" maxlength="160" value="<?= e(input('fuente')) ?>" placeholder="<?= e(t('impv.source_csv_ph')) ?>"></label>
  <?php else: ?>
    <label class="field span-2"><span><?= e(t('impv.one_link')) ?></span><input type="text" name="url" required value="<?= e(input('url') ?: input('asin')) ?>" placeholder="<?= e(t('impv.one_link_ph')) ?>"></label>
    <label class="field"><span><?= e(t('impv.one_market')) ?></span><?= $marketSelect('mercado', $defaultMarket) ?></label>
    <label class="field"><span><?= e(t('impv.date_seen_one')) ?></span><input type="date" name="fecha_consulta" value="<?= e(input('fecha_consulta', date('Y-m-d'))) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
    <label class="field span-2"><span><?= e(t('col.titulo')) ?></span><input type="text" name="titulo" maxlength="400" value="<?= e(input('titulo')) ?>"></label>
    <label class="field"><span><?= e(t('col.categoria')) ?></span><input type="text" name="categoria" maxlength="160" value="<?= e(input('categoria')) ?>"></label>
    <label class="field"><span><?= e(t('col.tipo_ranking')) ?></span><select name="tipo_ranking"><option value=""><?= e(t('impv.no_ranking')) ?></option><?php foreach (rank_types() as $k => $l): ?><option value="<?= e($k) ?>"<?= input('tipo_ranking') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span><?= e(t('col.categoria_ranking')) ?></span><input type="text" name="categoria_ranking" maxlength="160" value="<?= e(input('categoria_ranking')) ?>" placeholder="<?= e(t('impv.list_ph')) ?>"></label>
    <label class="field"><span><?= e(t('col.puesto')) ?></span><input type="number" name="puesto" min="1" inputmode="numeric" value="<?= e(input('puesto')) ?>"></label>
    <label class="field"><span><?= e(t('impv.price_seen')) ?></span><input type="text" name="precio" inputmode="decimal" value="<?= e(input('precio')) ?>" placeholder="<?= e(numero(24.99, 2)) ?>"></label>
    <label class="field"><span><?= e(t('impv.currency')) ?></span><input type="text" name="moneda" maxlength="3" value="<?= e(input('moneda')) ?>" placeholder="USD" autocapitalize="characters"></label>
    <label class="field"><span><?= e(t('col.valoracion')) ?></span><input type="text" name="valoracion" inputmode="decimal" value="<?= e(input('valoracion')) ?>" placeholder="<?= e(numero(4.6, 1)) ?>"></label>
    <label class="field"><span><?= e(t('col.num_resenas')) ?></span><input type="text" name="num_resenas" inputmode="numeric" value="<?= e(input('num_resenas')) ?>" placeholder="18342"></label>
    <label class="field span-2"><span><?= e(t('impv.bought_label')) ?></span><input type="text" name="compras_amazon" maxlength="80" value="<?= e(input('compras_amazon')) ?>" placeholder="<?= e(t('impv.bought_ph')) ?>"></label>
    <label class="field span-2"><span><?= e(t('impv.image_label')) ?></span><input type="url" name="imagen_url" maxlength="600" value="<?= e(input('imagen_url')) ?>"></label>
    <label class="field span-2"><span><?= e(t('impv.where_one')) ?></span><input type="text" name="fuente" maxlength="160" value="<?= e(input('fuente')) ?>" placeholder="<?= e(t('impv.where_ph')) ?>"></label>
    <label class="field span-2"><span><?= e(t('col.notas')) ?></span><textarea name="notas" rows="2" maxlength="1000"><?= e(input('notas')) ?></textarea></label>
  <?php endif; ?>
  <div class="form-actions span-2"><button class="btn" type="submit"><?= e(t('impv.preview_btn')) ?></button></div>
</form>

<aside class="panel panel-quiet">
  <h2><?= e(t('impv.why_title')) ?></h2>
  <p><?= t('impv.why_text') ?></p>
</aside>
