<?php
$demo = $f['datos'] === 'demo';
$hasFilters = $f['q'] !== '' || $f['mercado'] !== '' || $f['categoria'] !== '' || $f['fuente'] !== '' || $f['ranking'] !== '' || $f['puesto_max'] !== '' || $f['valoracion_min'] !== '';
$base = array_filter(['guardados' => $f['guardados'] ? '1' : null, 'datos' => $demo ? 'demo' : null]);
$rankTypes = rank_types();
?>
<header class="page-head">
  <div>
    <h1><?= e($f['guardados'] ? t('nav.saved') : t('nav.products')) ?></h1>
    <p class="page-sub">
      <?= $demo ? t('radar.sub_demo') : e(tn('radar.sub_real', (int) $total)) ?>
    </p>
  </div>
  <a class="btn" href="<?= e(url('importar')) ?>"><?= icon('plus') ?><span><?= e(t('radar.import_btn')) ?></span></a>
</header>

<nav class="data-tabs" aria-label="<?= e(t('radar.tabs_aria')) ?>">
  <a href="<?= e(url('radar', array_filter(['guardados' => $f['guardados'] ? '1' : null]))) ?>"<?= !$demo ? ' aria-current="page"' : '' ?>><?= e(t('radar.tab_real')) ?> <span class="count"><?= e(numero($realCount)) ?></span></a>
  <a href="<?= e(url('radar', array_filter(['guardados' => $f['guardados'] ? '1' : null, 'datos' => 'demo']))) ?>"<?= $demo ? ' aria-current="page"' : '' ?> class="tab-demo"><?= e(t('radar.tab_demo')) ?> <span class="count"><?= e(numero($demoCount)) ?></span></a>
</nav>

<?php if (($demo ? $demoCount : $realCount) > 0): ?>
<details class="filters" open data-collapse-mobile="<?= $hasFilters ? '0' : '1' ?>">
  <summary><?= icon('filter') ?><span><?= e($hasFilters ? t('radar.filters_active') : t('radar.filters')) ?></span></summary>
  <form method="get" action="index.php" class="filters-form">
    <input type="hidden" name="r" value="radar">
    <?php foreach ($base as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
    <label class="field field-search"><span><?= e(t('radar.search')) ?></span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="<?= e(t('radar.search_ph')) ?>"></label>
    <label class="field"><span><?= e(t('common.market')) ?></span>
      <select name="mercado"><option value=""><?= e(t('radar.all_m')) ?></option>
        <?php foreach ($markets as $m): ?><option value="<?= e($m) ?>"<?= $f['mercado'] === $m ? ' selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
      </select></label>
    <label class="field"><span><?= e(t('common.category')) ?></span>
      <select name="categoria"><option value=""><?= e(t('radar.all_f')) ?></option>
        <?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"<?= $f['categoria'] === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
      </select></label>
    <label class="field"><span><?= e(t('radar.rank_type')) ?></span>
      <select name="ranking"><option value=""><?= e(t('radar.all_m')) ?></option>
        <?php foreach ($rankTypes as $k => $label): ?><option value="<?= e($k) ?>"<?= $f['ranking'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select></label>
    <label class="field"><span><?= e(t('common.source')) ?></span>
      <select name="fuente"><option value=""><?= e(t('radar.all_f')) ?></option>
        <?php foreach (source_types() as $k => $label): if ($k === 'demo') continue; ?><option value="<?= e($k) ?>"<?= $f['fuente'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select></label>
    <label class="field field-num"><span><?= e(t('radar.rank_max')) ?></span><input type="number" name="puesto_max" min="1" inputmode="numeric" value="<?= e($f['puesto_max']) ?>" placeholder="<?= e(t('radar.rank_max_ph')) ?>"></label>
    <label class="field field-num"><span><?= e(t('radar.rating_min')) ?></span>
      <select name="valoracion_min"><option value=""><?= e(t('radar.any')) ?></option>
        <?php foreach (['3', '3.5', '4', '4.5'] as $v): ?><option value="<?= e($v) ?>"<?= (string) $f['valoracion_min'] === $v ? ' selected' : '' ?>><?= e(numero($v, 1)) ?></option><?php endforeach; ?>
      </select></label>
    <label class="field"><span><?= e(t('radar.sort')) ?></span>
      <select name="orden">
        <?php foreach (['puesto' => t('common.rank'), 'reciente' => t('radar.sort_recent'), 'valoracion' => t('label.rating'), 'resenas' => t('radar.sort_reviews'), 'titulo' => t('radar.sort_title')] as $k => $label): ?><option value="<?= e($k) ?>"<?= $f['orden'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select></label>
    <div class="filters-actions">
      <button class="btn" type="submit"><?= e(t('radar.apply')) ?></button>
      <?php if ($hasFilters): ?><a class="btn-quiet" href="<?= e(url('radar', $base)) ?>"><?= e(t('radar.clear')) ?></a><?php endif; ?>
    </div>
    <?php if ($f['valoracion_min'] !== '' || $f['puesto_max'] !== ''): ?>
      <p class="filters-note"><?= e(t('radar.filter_note')) ?></p>
    <?php endif; ?>
  </form>
</details>
<?php endif; ?>

<?php if ($products): ?>
  <div class="labels">
    <?php foreach ($products as $p) { partial('label', ['p' => $p]); } ?>
  </div>
  <?php $pages = (int) ceil($total / $perPage); if ($pages > 1): ?>
    <nav class="pager" aria-label="<?= e(t('radar.pages')) ?>">
      <?php if ($page > 1): ?><a href="<?= e(url('radar', array_merge($_GET, ['r' => null, 'pagina' => $page - 1]))) ?>"><?= e(t('radar.prev')) ?></a><?php endif; ?>
      <span><?= e(t('radar.page_of', ['page' => $page, 'pages' => $pages])) ?></span>
      <?php if ($page < $pages): ?><a href="<?= e(url('radar', array_merge($_GET, ['r' => null, 'pagina' => $page + 1]))) ?>"><?= e(t('radar.next')) ?></a><?php endif; ?>
    </nav>
  <?php endif; ?>
  <?php if ($demo): ?>
    <form method="post" action="<?= e(url('demo')) ?>" class="demo-clear"><?= csrf_field() ?><input type="hidden" name="accion" value="borrar"><button class="btn-quiet" type="submit" data-confirm="<?= e(t('radar.demo_clear_confirm')) ?>"><?= icon('trash') ?><span><?= e(t('radar.demo_clear')) ?></span></button></form>
  <?php endif; ?>
<?php elseif ($hasFilters || $f['guardados'] && ($demo ? $demoCount : $realCount) > 0): ?>
  <section class="empty">
    <h2><?= e($f['guardados'] && !$hasFilters ? t('radar.empty_saved_title') : t('radar.empty_filter_title')) ?></h2>
    <p><?= e($f['guardados'] && !$hasFilters ? t('radar.empty_saved_text') : t('radar.empty_filter_text')) ?></p>
    <p><a class="btn" href="<?= e(url('radar', $demo ? ['datos' => 'demo'] : [])) ?>"><?= e(t('radar.see_all')) ?></a></p>
  </section>
<?php elseif ($demo): ?>
  <section class="empty">
    <h2><?= e(t('radar.empty_demo_title')) ?></h2>
    <p><?= e(t('radar.empty_demo_text')) ?></p>
    <form method="post" action="<?= e(url('demo')) ?>"><?= csrf_field() ?><button class="btn" type="submit"><?= e(t('radar.load_demo')) ?></button></form>
  </section>
<?php else: ?>
  <section class="empty empty-start">
    <h2><?= e(t('radar.empty_title')) ?></h2>
    <p><?= e(t('radar.empty_text')) ?></p>
    <ol class="steps">
      <li><?= t('radar.empty_step1') ?></li>
      <li><?= t('radar.empty_step2') ?></li>
      <li><?= t('radar.empty_step3') ?></li>
    </ol>
    <div class="empty-actions">
      <a class="btn" href="<?= e(url('importar')) ?>"><?= icon('import') ?><span><?= e(t('radar.empty_import')) ?></span></a>
      <form method="post" action="<?= e(url('demo')) ?>"><?= csrf_field() ?><button class="btn-quiet" type="submit"><?= e(t('radar.empty_demo_btn')) ?></button></form>
    </div>
  </section>
<?php endif; ?>
