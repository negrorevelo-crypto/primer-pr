<?php
$tabs = ['enlaces' => 'Pegar enlaces', 'hoja' => 'Pegar filas de una hoja', 'csv' => 'Subir CSV', 'manual' => 'Uno a mano'];
$marketSelect = function (string $name, string $selected, bool $optional = false) {
    $html = '<select name="' . e($name) . '">' . ($optional ? '<option value="">Sacarlo del enlace</option>' : '');
    foreach (marketplaces() as $key => $m) {
        $html .= '<option value="' . e($key) . '"' . ($key === $selected ? ' selected' : '') . '>' . e($key . ' · ' . $m['name']) . '</option>';
    }
    return $html . '</select>';
};
?>
<header class="page-head">
  <div>
    <h1>Importar productos</h1>
    <p class="page-sub">Tú traes los datos que ves en Amazon; el radar los ordena. Nada se descarga de Amazon: el ASIN y el mercado se leen del propio enlace. Antes de guardar verás una vista previa.</p>
  </div>
  <a class="btn-quiet" href="<?= e(url('plantilla')) ?>"><?= icon('download') ?><span>Plantilla CSV</span></a>
</header>

<nav class="tabs" aria-label="Forma de importar">
  <?php foreach ($tabs as $k => $label): ?>
    <a href="<?= e(url('importar', ['modo' => $k])) ?>"<?= $mode === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($error): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif; ?>

<form method="post" action="<?= e(url('importar', ['modo' => $mode])) ?>" enctype="multipart/form-data" class="panel form-grid">
  <?= csrf_field() ?>
  <?php if ($mode === 'enlaces'): ?>
    <label class="field span-2"><span>Enlaces de Amazon o ASIN, uno por línea</span>
      <textarea name="enlaces" rows="8" required placeholder="https://www.amazon.com/dp/B0XXXXXXXX&#10;https://www.amazon.es/Producto/dp/B0YYYYYYYY/ref=…&#10;B0ZZZZZZZZ"><?= e(input('enlaces')) ?></textarea>
      <small>Sirven los enlaces largos de la ficha (con /dp/ o /gp/product/). Los cortos (amzn.to) no traen el ASIN: ábrelos y copia el largo.</small>
    </label>
    <label class="field"><span>Mercado para los ASIN sueltos</span><?= $marketSelect('mercado', $defaultMarket) ?></label>
    <label class="field"><span>Fecha en que los viste</span><input type="date" name="fecha_consulta" value="<?= e(input('fecha_consulta', date('Y-m-d'))) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
    <label class="field span-2"><span>¿Dónde los viste? (fuente)</span><input type="text" name="fuente" maxlength="160" value="<?= e(input('fuente')) ?>" placeholder="Ej. Más vendidos de Amazon, Cocina (consulta manual)"></label>
    <p class="hint span-2">En la vista previa podrás escribir el título, la categoría y el puesto de cada uno.</p>
  <?php elseif ($mode === 'hoja'): ?>
    <label class="field span-2"><span>Filas copiadas de Google Sheets o Excel, con el encabezado</span>
      <textarea name="filas" rows="10" required spellcheck="false" class="mono" placeholder="asin&#9;marketplace&#9;titulo&#9;puesto&#9;tipo_ranking&#9;fecha_consulta&#10;B0XXXXXXXX&#9;amazon.com&#9;…"><?= e((string) ($_POST['filas'] ?? '')) ?></textarea>
      <small>La primera fila debe tener los nombres de columna de la <a href="<?= e(url('plantilla')) ?>">plantilla</a> (al menos «asin» o «url»). Se aceptan tabulaciones, comas o punto y coma.</small>
    </label>
    <label class="field"><span>Mercado si una fila no lo trae</span><?= $marketSelect('mercado', $defaultMarket) ?></label>
    <label class="field"><span>Fuente si una fila no la trae</span><input type="text" name="fuente" maxlength="160" value="<?= e(input('fuente')) ?>" placeholder="Ej. Mi hoja de seguimiento"></label>
  <?php elseif ($mode === 'csv'): ?>
    <div class="field span-2"><span>Archivo CSV (máximo 2 MB y 500 filas)</span><span class="file-field"><input class="file-input" type="file" name="archivo" accept=".csv,.txt,.tsv,text/csv" required id="f-archivo"><label class="btn-quiet" for="f-archivo"><?= icon('import') ?><span>Elegir archivo CSV</span></label><span class="file-name" aria-live="polite">Ningún archivo elegido</span></span>
      <small>Descarga la <a href="<?= e(url('plantilla')) ?>">plantilla</a>, llénala y guárdala como «CSV UTF-8». Si un dato no lo tienes, deja la celda vacía: nunca se rellena solo.</small>
    </div>
    <label class="field"><span>Mercado si una fila no lo trae</span><?= $marketSelect('mercado', $defaultMarket) ?></label>
    <label class="field"><span>Fuente si una fila no la trae</span><input type="text" name="fuente" maxlength="160" value="<?= e(input('fuente')) ?>" placeholder="Ej. Exportación de mi hoja"></label>
  <?php else: ?>
    <label class="field span-2"><span>Enlace de la ficha o ASIN</span><input type="text" name="url" required value="<?= e(input('url')) ?>" placeholder="https://www.amazon.com/dp/B0XXXXXXXX o B0XXXXXXXX"></label>
    <label class="field"><span>Mercado (si pegaste solo el ASIN)</span><?= $marketSelect('mercado', $defaultMarket) ?></label>
    <label class="field"><span>Fecha en que lo viste</span><input type="date" name="fecha_consulta" value="<?= e(input('fecha_consulta', date('Y-m-d'))) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
    <label class="field span-2"><span>Título</span><input type="text" name="titulo" maxlength="400" value="<?= e(input('titulo')) ?>"></label>
    <label class="field"><span>Categoría del producto</span><input type="text" name="categoria" maxlength="160" value="<?= e(input('categoria')) ?>"></label>
    <label class="field"><span>Tipo de ranking</span><select name="tipo_ranking"><option value="">Sin ranking</option><?php foreach (rank_types() as $k => $l): ?><option value="<?= e($k) ?>"<?= input('tipo_ranking') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Lista o categoría del ranking</span><input type="text" name="categoria_ranking" maxlength="160" value="<?= e(input('categoria_ranking')) ?>" placeholder="Ej. Cocina"></label>
    <label class="field"><span>Puesto en esa lista</span><input type="number" name="puesto" min="1" inputmode="numeric" value="<?= e(input('puesto')) ?>"></label>
    <label class="field"><span>Precio que viste</span><input type="text" name="precio" inputmode="decimal" value="<?= e(input('precio')) ?>" placeholder="24,99"></label>
    <label class="field"><span>Moneda</span><input type="text" name="moneda" maxlength="3" value="<?= e(input('moneda')) ?>" placeholder="USD" autocapitalize="characters"></label>
    <label class="field"><span>Valoración (0 a 5)</span><input type="text" name="valoracion" inputmode="decimal" value="<?= e(input('valoracion')) ?>" placeholder="4,6"></label>
    <label class="field"><span>Número de valoraciones</span><input type="text" name="num_resenas" inputmode="numeric" value="<?= e(input('num_resenas')) ?>" placeholder="18342"></label>
    <label class="field span-2"><span>Indicador de compras que muestra Amazon (tal cual)</span><input type="text" name="compras_amazon" maxlength="80" value="<?= e(input('compras_amazon')) ?>" placeholder="Ej. Más de 1 mil comprados el mes pasado"></label>
    <label class="field span-2"><span>Enlace de imagen (opcional, https)</span><input type="url" name="imagen_url" maxlength="600" value="<?= e(input('imagen_url')) ?>"></label>
    <label class="field span-2"><span>¿Dónde lo viste? (fuente)</span><input type="text" name="fuente" maxlength="160" value="<?= e(input('fuente')) ?>" placeholder="Ej. Más vendidos de Amazon, Cocina (consulta manual)"></label>
    <label class="field span-2"><span>Notas</span><textarea name="notas" rows="2" maxlength="1000"><?= e(input('notas')) ?></textarea></label>
  <?php endif; ?>
  <div class="form-actions span-2"><button class="btn" type="submit">Ver vista previa</button></div>
</form>

<aside class="panel panel-quiet">
  <h2>Por qué la entrada es manual</h2>
  <p>Amazon prohíbe usar robots para extraer datos de sus páginas, su API para afiliados (Creators API) solo da acceso con ventas recientes y las herramientas de terceros son de pago. Por eso el radar no rastrea Amazon: tú copias lo que ves y queda guardado con la fuente y la fecha, para que nada se confunda con un dato inventado. Detalle en <em>docs/FUENTES.md</em>.</p>
</aside>
