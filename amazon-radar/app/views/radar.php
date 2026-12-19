<?php
$demo = $f['datos'] === 'demo';
$hasFilters = $f['q'] !== '' || $f['mercado'] !== '' || $f['categoria'] !== '' || $f['fuente'] !== '' || $f['ranking'] !== '' || $f['puesto_max'] !== '' || $f['valoracion_min'] !== '';
$base = array_filter(['guardados' => $f['guardados'] ? '1' : null, 'datos' => $demo ? 'demo' : null]);
$rankTypes = rank_types();
?>
<header class="page-head">
  <div>
    <h1><?= $f['guardados'] ? 'Guardados' : 'Radar' ?></h1>
    <p class="page-sub">
      <?php if ($demo): ?>
        Estás viendo la <strong>muestra demo</strong>: datos inventados para probar la interfaz. No se mezclan con tus datos reales.
      <?php else: ?>
        <?= e(numero($total)) ?> producto<?= $total === 1 ? '' : 's' ?> con su fuente y fecha. El puesto es una posición relativa en una lista de Amazon, no unidades vendidas.
      <?php endif; ?>
    </p>
  </div>
  <a class="btn" href="<?= e(url('importar')) ?>"><?= icon('plus') ?><span>Importar productos</span></a>
</header>

<nav class="data-tabs" aria-label="Tipo de datos">
  <a href="<?= e(url('radar', array_filter(['guardados' => $f['guardados'] ? '1' : null]))) ?>"<?= !$demo ? ' aria-current="page"' : '' ?>>Datos reales <span class="count"><?= e(numero($realCount)) ?></span></a>
  <a href="<?= e(url('radar', array_filter(['guardados' => $f['guardados'] ? '1' : null, 'datos' => 'demo']))) ?>"<?= $demo ? ' aria-current="page"' : '' ?> class="tab-demo">Muestra demo <span class="count"><?= e(numero($demoCount)) ?></span></a>
</nav>

<?php if (($demo ? $demoCount : $realCount) > 0): ?>
<details class="filters" open data-collapse-mobile="<?= $hasFilters ? '0' : '1' ?>">
  <summary><?= icon('filter') ?><span>Filtros<?= $hasFilters ? ' activos' : '' ?></span></summary>
  <form method="get" action="index.php" class="filters-form">
    <input type="hidden" name="r" value="radar">
    <?php foreach ($base as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
    <label class="field field-search"><span>Buscar</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Título, ASIN o categoría"></label>
    <label class="field"><span>Mercado</span>
      <select name="mercado"><option value="">Todos</option>
        <?php foreach ($markets as $m): ?><option value="<?= e($m) ?>"<?= $f['mercado'] === $m ? ' selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
      </select></label>
    <label class="field"><span>Categoría</span>
      <select name="categoria"><option value="">Todas</option>
        <?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"<?= $f['categoria'] === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
      </select></label>
    <label class="field"><span>Tipo de ranking</span>
      <select name="ranking"><option value="">Todos</option>
        <?php foreach ($rankTypes as $k => $label): ?><option value="<?= e($k) ?>"<?= $f['ranking'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select></label>
    <label class="field"><span>Fuente</span>
      <select name="fuente"><option value="">Todas</option>
        <?php foreach (source_types() as $k => $label): if ($k === 'demo') continue; ?><option value="<?= e($k) ?>"<?= $f['fuente'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select></label>
    <label class="field field-num"><span>Puesto hasta</span><input type="number" name="puesto_max" min="1" inputmode="numeric" value="<?= e($f['puesto_max']) ?>" placeholder="Ej. 20"></label>
    <label class="field field-num"><span>Valoración desde</span>
      <select name="valoracion_min"><option value="">Cualquiera</option>
        <?php foreach (['3', '3.5', '4', '4.5'] as $v): ?><option value="<?= e($v) ?>"<?= (string) $f['valoracion_min'] === $v ? ' selected' : '' ?>><?= e(str_replace('.', ',', $v)) ?></option><?php endforeach; ?>
      </select></label>
    <label class="field"><span>Ordenar por</span>
      <select name="orden">
        <?php foreach (['puesto' => 'Puesto', 'reciente' => 'Visto más reciente', 'valoracion' => 'Valoración', 'resenas' => 'Número de valoraciones', 'titulo' => 'Título'] as $k => $label): ?><option value="<?= e($k) ?>"<?= $f['orden'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select></label>
    <div class="filters-actions">
      <button class="btn" type="submit">Aplicar</button>
      <?php if ($hasFilters): ?><a class="btn-quiet" href="<?= e(url('radar', $base)) ?>">Quitar filtros</a><?php endif; ?>
    </div>
    <?php if ($f['valoracion_min'] !== '' || $f['puesto_max'] !== ''): ?>
      <p class="filters-note">Los productos sin ese dato no aparecen con este filtro.</p>
    <?php endif; ?>
  </form>
</details>
<?php endif; ?>

<?php if ($products): ?>
  <div class="labels">
    <?php foreach ($products as $p) { partial('label', ['p' => $p]); } ?>
  </div>
  <?php $pages = (int) ceil($total / $perPage); if ($pages > 1): ?>
    <nav class="pager" aria-label="Páginas">
      <?php if ($page > 1): ?><a href="<?= e(url('radar', array_merge($_GET, ['r' => null, 'pagina' => $page - 1]))) ?>">Anterior</a><?php endif; ?>
      <span>Página <?= $page ?> de <?= $pages ?></span>
      <?php if ($page < $pages): ?><a href="<?= e(url('radar', array_merge($_GET, ['r' => null, 'pagina' => $page + 1]))) ?>">Siguiente</a><?php endif; ?>
    </nav>
  <?php endif; ?>
  <?php if ($demo): ?>
    <form method="post" action="<?= e(url('demo')) ?>" class="demo-clear"><?= csrf_field() ?><input type="hidden" name="accion" value="borrar"><button class="btn-quiet" type="submit" data-confirm="¿Borrar toda la muestra demo? Tus datos reales no se tocan."><?= icon('trash') ?><span>Borrar la muestra demo</span></button></form>
  <?php endif; ?>
<?php elseif ($hasFilters || $f['guardados'] && ($demo ? $demoCount : $realCount) > 0): ?>
  <section class="empty">
    <h2><?= $f['guardados'] && !$hasFilters ? 'Todavía no guardas productos' : 'Ningún producto cumple estos filtros' ?></h2>
    <p><?= $f['guardados'] && !$hasFilters ? 'En el radar, toca «Guardar» en las etiquetas que te interesen. Aquí quedan juntas para compararlas y prepararles publicaciones.' : 'Prueba con menos filtros. Recuerda que los productos sin puesto o sin valoración no aparecen cuando filtras por esos datos.' ?></p>
    <p><a class="btn" href="<?= e(url('radar', $demo ? ['datos' => 'demo'] : [])) ?>">Ver todo el radar</a></p>
  </section>
<?php elseif ($demo): ?>
  <section class="empty">
    <h2>La muestra demo está vacía</h2>
    <p>Carga cinco productos inventados para ver cómo se ve el radar. Llevan el sello DEMO, no tienen enlace a Amazon y no se mezclan con tus datos.</p>
    <form method="post" action="<?= e(url('demo')) ?>"><?= csrf_field() ?><button class="btn" type="submit">Cargar muestra demo</button></form>
  </section>
<?php else: ?>
  <section class="empty empty-start">
    <h2>Tu radar está vacío</h2>
    <p>No hay una fuente gratuita y permitida que traiga los productos de Amazon solos, así que tú eliges qué entra: lo ves en Amazon y lo pasas aquí en segundos. Cada dato queda con su fuente y su fecha.</p>
    <ol class="steps">
      <li><strong>Pega enlaces.</strong> Copia el enlace de cada producto que te llame la atención en la lista de Más vendidos. El radar saca el ASIN y el mercado del enlace, sin visitar la página.</li>
      <li><strong>O pega filas de tu hoja.</strong> Si anotas puesto, precio y valoración en Google Sheets o Excel, copia las filas con el encabezado de la plantilla.</li>
      <li><strong>Guarda y prepara.</strong> Guarda los que te sirvan, compáralos y crea el borrador de la publicación.</li>
    </ol>
    <div class="empty-actions">
      <a class="btn" href="<?= e(url('importar')) ?>"><?= icon('import') ?><span>Importar mis primeros productos</span></a>
      <form method="post" action="<?= e(url('demo')) ?>"><?= csrf_field() ?><button class="btn-quiet" type="submit">Ver con la muestra demo</button></form>
    </div>
  </section>
<?php endif; ?>
