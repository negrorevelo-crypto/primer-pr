<?php
/**
 * Panel de control. Todas las cifras salen de capturas reales; la muestra demo no cuenta aquí.
 * @var array $stats @var array $chartable @var int $chosen @var array $series @var array $markets @var array $captures
 * @var array $categories @var array $marketList @var int $demoCount
 */
$rankTypes = rank_types();
$week = fn (int $n) => $n > 0 ? '<span class="kpi-delta">' . icon('up') . e(tn('dash.this_week', $n)) . '</span>' : '<span class="kpi-note">' . e(t('dash.none_week')) . '</span>';
?>
<header class="page-head dash-head">
  <div class="dash-title">
    <span class="dash-mark" aria-hidden="true"><?php partial('brand-mark'); ?></span>
    <div>
      <h1><?= e(t('dash.title')) ?></h1>
      <p class="page-sub"><?= e(t('dash.sub')) ?></p>
    </div>
  </div>
</header>

<?php if ($stats['products'] === 0): ?>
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
      <?php if ($demoCount > 0): ?>
        <a class="btn-quiet" href="<?= e(url('radar', ['datos' => 'demo'])) ?>"><?= e(t('dash.see_demo')) ?></a>
      <?php else: ?>
        <form method="post" action="<?= e(url('demo')) ?>"><?= csrf_field() ?><button class="btn-quiet" type="submit"><?= e(t('radar.empty_demo_btn')) ?></button></form>
      <?php endif; ?>
    </div>
  </section>
<?php return; endif; ?>

<section class="kpis" aria-label="<?= e(t('dash.kpis_aria')) ?>">
  <a class="kpi kpi-blue" href="<?= e(url('radar')) ?>">
    <span class="kpi-icon"><?= icon('box') ?></span>
    <span class="kpi-body"><b class="kpi-value"><?= e(numero($stats['products'])) ?></b><span class="kpi-label"><?= e(t('dash.k_products')) ?></span><?= $week($stats['products_week']) ?></span>
  </a>
  <a class="kpi kpi-violet" href="<?= e(url('radar', ['orden' => 'reciente'])) ?>">
    <span class="kpi-icon"><?= icon('camera') ?></span>
    <span class="kpi-body"><b class="kpi-value"><?= e(numero($stats['captures'])) ?></b><span class="kpi-label"><?= e(t('dash.k_captures')) ?></span><?= $week($stats['captures_week']) ?></span>
  </a>
  <div class="kpi kpi-amber">
    <span class="kpi-icon"><?= icon('target') ?></span>
    <span class="kpi-body"><b class="kpi-value"><?= e(numero($stats['up'])) ?></b><span class="kpi-label"><?= e(t('dash.k_up')) ?></span>
      <span class="kpi-note" title="<?= e(t('dash.up_hint')) ?>"><?= e($stats['comparable'] > 0 ? tn('dash.up_of', $stats['comparable']) : t('dash.up_none')) ?></span></span>
  </div>
  <a class="kpi kpi-green" href="<?= e(url('radar', ['guardados' => '1'])) ?>">
    <span class="kpi-icon"><?= icon('saved') ?></span>
    <span class="kpi-body"><b class="kpi-value"><?= e(numero($stats['saved'])) ?></b><span class="kpi-label"><?= e(t('nav.saved')) ?></span>
      <span class="kpi-note"><?= e(t('dash.saved_note')) ?></span></span>
  </a>
</section>

<div class="dash-grid">
  <section class="card chart-card" aria-labelledby="chart-title">
    <div class="card-head">
      <div>
        <h2 id="chart-title"><?= e(t('dash.chart_title')) ?></h2>
        <?php if ($series): ?>
          <p class="card-sub"><?= e($rankTypes[$series['rank_type']] ?? $series['rank_type']) ?><?= $series['rank_category'] ? ' · ' . e($series['rank_category']) : '' ?></p>
        <?php endif; ?>
      </div>
      <?php if (count($chartable) > 1): ?>
        <form method="get" action="index.php" class="chart-pick">
          <input type="hidden" name="r" value="panel">
          <label class="sr-only" for="chart-product"><?= e(t('dash.chart_pick')) ?></label>
          <select id="chart-product" name="p" data-autosubmit>
            <?php foreach ($chartable as $id => $title): ?><option value="<?= (int) $id ?>"<?= $id === $chosen ? ' selected' : '' ?>><?= e(mb_strimwidth($title, 0, 60, '…')) ?></option><?php endforeach; ?>
          </select>
          <noscript><button class="btn-quiet" type="submit"><?= e(t('dash.chart_show')) ?></button></noscript>
        </form>
      <?php elseif ($chartable): ?>
        <p class="chart-product"><?= e(mb_strimwidth(reset($chartable), 0, 60, '…')) ?></p>
      <?php endif; ?>
    </div>
    <?php if ($series):
        $pts = $series['points'];
        $ranks = array_column($pts, 'rank');
        $scale = rank_scale(min($ranks), max($ranks));
        [$top, $bottom] = [$scale['top'], $scale['bottom']];
        $n = count($pts);
        $first = $pts[0]['rank']; $last = end($pts)['rank'];
    ?>
      <?php
        // Dos dibujos del mismo dato: ancho para computador y angosto para celular, para que el texto se lea en los dos.
        $draw = function (int $W, int $H, string $class, string $gid) use ($pts, $scale, $top, $bottom, $n, $first, $last) {
            $L = 56; $R = 14; $T = 14; $B = 30;
            $x = fn (int $i) => round($L + ($n === 1 ? ($W - $L - $R) / 2 : $i * ($W - $L - $R) / ($n - 1)), 1);
            $y = fn (int $rank) => round($T + ($rank - $top) * ($H - $T - $B) / max(1, $bottom - $top), 1);
            $line = [];
            foreach ($pts as $i => $pt) { $line[] = $x($i) . ',' . $y($pt['rank']); }
            $area = 'M' . $line[0] . ' L' . implode(' L', $line) . ' L' . $x($n - 1) . ',' . ($H - $B) . ' L' . $x(0) . ',' . ($H - $B) . ' Z';
            $every = max(1, (int) ceil($n / ($W < 500 ? 4 : 7)));
            ob_start(); ?>
            <svg class="chart-svg <?= $class ?>" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="<?= e(t('dash.chart_desc', ['from' => '#' . numero($first), 'to' => '#' . numero($last), 'n' => $n])) ?>">
              <defs><linearGradient id="<?= $gid ?>" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1f5fe0" stop-opacity=".2"/><stop offset="1" stop-color="#1f5fe0" stop-opacity="0"/></linearGradient></defs>
              <?php foreach ($scale['ticks'] as $tick): $ty = $y($tick); ?>
                <line class="chart-grid" x1="<?= $L ?>" x2="<?= $W - $R ?>" y1="<?= $ty ?>" y2="<?= $ty ?>"/>
                <text class="chart-axis" x="<?= $L - 10 ?>" y="<?= $ty + 4 ?>" text-anchor="end">#<?= e(numero($tick)) ?></text>
              <?php endforeach; ?>
              <path d="<?= $area ?>" fill="url(#<?= $gid ?>)"/>
              <polyline class="chart-line" points="<?= implode(' ', $line) ?>"/>
              <?php foreach ($pts as $i => $pt): ?>
                <circle class="chart-dot" cx="<?= $x($i) ?>" cy="<?= $y($pt['rank']) ?>" r="7"><title>#<?= e(numero($pt['rank'])) ?> · <?= e(fecha($pt['date'])) ?></title></circle>
                <?php if ($i % $every === 0 || $i === $n - 1): ?><text class="chart-axis" x="<?= $x($i) ?>" y="<?= $H - 8 ?>" text-anchor="<?= $n > 1 && $i === 0 ? 'start' : ($n > 1 && $i === $n - 1 ? 'end' : 'middle') ?>"><?= e(fecha_corta($pt['date'])) ?></text><?php endif; ?>
              <?php endforeach; ?>
            </svg>
            <?php return ob_get_clean();
        };
      ?>
      <figure class="chart">
        <?= $draw(640, 250, 'chart-wide', 'chart-fill-w') ?>
        <?= $draw(340, 230, 'chart-narrow', 'chart-fill-n') ?>
        <figcaption class="chart-caption">
          <?php $d = $first - $last; ?>
          <span class="rank-change <?= $d > 0 ? 'up' : ($d < 0 ? 'down' : 'same') ?>"><?= $d > 0 ? icon('up') : ($d < 0 ? icon('down') : '') ?><?= e($d > 0 ? t('dash.chart_up', ['n' => numero($d)]) : ($d < 0 ? t('dash.chart_down', ['n' => numero(-$d)]) : t('dash.chart_same'))) ?></span>
          <span class="muted"><?= e(t('dash.chart_note')) ?></span>
        </figcaption>
      </figure>
    <?php else: ?>
      <div class="card-empty">
        <p><?= e(t('dash.chart_empty')) ?></p>
        <a class="btn-quiet" href="<?= e(url('importar')) ?>"><?= icon('import') ?><span><?= e(t('nav.import')) ?></span></a>
      </div>
    <?php endif; ?>
  </section>

  <section class="card donut-card" aria-labelledby="donut-title">
    <div class="card-head"><h2 id="donut-title"><?= e(t('dash.markets_title')) ?></h2></div>
    <?php
      $total = array_sum(array_map(fn ($m) => (int) $m['n'], $markets));
      $slices = array_slice($markets, 0, 3);
      $rest = array_sum(array_map(fn ($m) => (int) $m['n'], array_slice($markets, 3)));
      if ($rest > 0) { $slices[] = ['marketplace' => '', 'n' => $rest]; }
      $names = marketplaces();
      $C = 2 * M_PI * 54; $offset = 0;
    ?>
    <div class="donut-wrap">
      <svg class="donut" viewBox="0 0 140 140" role="img" aria-labelledby="donut-desc">
        <desc id="donut-desc"><?= e(tn('dash.markets_desc', $total)) ?></desc>
        <circle cx="70" cy="70" r="54" class="donut-track"/>
        <?php foreach ($slices as $i => $s): $len = $C * (int) $s['n'] / $total; ?>
          <circle cx="70" cy="70" r="54" class="donut-slice slice-<?= $i ?>" stroke-dasharray="<?= round(max(0, $len - (count($slices) > 1 ? 2 : 0)), 2) ?> <?= round($C, 2) ?>" stroke-dashoffset="<?= round(-$offset, 2) ?>" transform="rotate(-90 70 70)"/>
        <?php $offset += $len; endforeach; ?>
        <text x="70" y="70" text-anchor="middle" class="donut-total"><?= e(numero($total)) ?></text>
        <text x="70" y="90" text-anchor="middle" class="donut-label"><?= e(tn('dash.products_word', $total)) ?></text>
      </svg>
      <ul class="legend">
        <?php foreach ($slices as $i => $s): ?>
          <li><span class="swatch slice-<?= $i ?>" aria-hidden="true"></span>
            <span class="legend-name"><?php if ($s['marketplace'] !== ''): ?><b><?= e($names[$s['marketplace']]['name'] ?? $s['marketplace']) ?></b><small><?= e($s['marketplace']) ?></small><?php else: ?><b><?= e(t('dash.others')) ?></b><?php endif; ?></span>
            <span class="legend-pct"><?= e(numero(100 * (int) $s['n'] / $total)) ?> %</span></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>
</div>

<section class="captures" aria-labelledby="captures-title">
  <div class="section-head">
    <h2 id="captures-title"><?= e(t('dash.latest_title')) ?></h2>
    <a class="see-all" href="<?= e(url('radar', ['orden' => 'reciente'])) ?>"><?= e(t('dash.see_all')) ?> <?= icon('arrow') ?></a>
  </div>
  <form method="get" action="index.php" class="toolbar">
    <input type="hidden" name="r" value="radar">
    <input type="hidden" name="orden" value="reciente">
    <label class="toolbar-search"><?= icon('search') ?><span class="sr-only"><?= e(t('radar.search')) ?></span><input type="search" name="q" placeholder="<?= e(t('dash.search_ph')) ?>"></label>
    <label class="toolbar-select"><span><?= e(t('common.market')) ?>:</span>
      <select name="mercado" data-autosubmit><option value=""><?= e(t('radar.all_m')) ?></option><?php foreach ($marketList as $m): ?><option value="<?= e($m) ?>"><?= e($m) ?></option><?php endforeach; ?></select></label>
    <label class="toolbar-select"><span><?= e(t('common.category')) ?>:</span>
      <select name="categoria" data-autosubmit><option value=""><?= e(t('radar.all_f')) ?></option><?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?= e($c) ?></option><?php endforeach; ?></select></label>
    <noscript><button class="btn-quiet" type="submit"><?= e(t('dash.search_btn')) ?></button></noscript>
    <a class="btn btn-capture" href="<?= e(url('importar')) ?>"><?= icon('plus') ?><span><?= e(t('dash.capture_btn')) ?></span></a>
  </form>
  <div class="table-wrap">
    <table class="table capture-table">
      <thead><tr>
        <th scope="col"><?= e(t('dash.col_product')) ?></th><th scope="col">ASIN · <?= e(t('common.market')) ?></th>
        <th scope="col" class="num"><?= e(t('label.price_seen')) ?></th><th scope="col" class="num"><?= e(t('common.rank')) ?></th>
        <th scope="col"><?= e(t('label.rating')) ?></th><th scope="col"><?= e(t('dash.col_captured')) ?></th><th scope="col"><?= e(t('dash.status')) ?></th>
      </tr></thead>
      <tbody>
      <?php foreach ($captures as $c): [$st, $stLabel] = capture_status($c); $price = price_text($c); ?>
        <tr>
          <td data-th="<?= e(t('dash.col_product')) ?>" class="td-product"><div class="cell-product">
            <?php if ($c['image_url']): ?><img src="<?= e($c['image_url']) ?>" alt="" width="44" height="44" loading="lazy" referrerpolicy="no-referrer"><?php else: ?><span class="thumb-empty" aria-hidden="true"><?= icon('box') ?></span><?php endif; ?>
            <span><a href="<?= e(url('producto', ['id' => $c['id']])) ?>"><?= $c['title'] ? e(mb_strimwidth($c['title'], 0, 70, '…')) : missing(t('label.no_title')) ?></a>
              <?php if ($c['category']): ?><small><?= e($c['category']) ?></small><?php endif; ?></span>
          </div></td>
          <td data-th="ASIN"><span class="asin-cell"><span class="asin"><code><?= e($c['asin']) ?></code><button type="button" class="btn-icon copy" data-copy="<?= e($c['asin']) ?>" data-copied="<?= e(t('dash.copied_asin')) ?>" aria-label="<?= e(t('dash.copy_asin', ['asin' => $c['asin']])) ?>"><?= icon('copy') ?></button></span><small><?= e($c['marketplace']) ?></small></span></td>
          <td data-th="<?= e(t('label.price_seen')) ?>" class="num"><?= $price ? e($price) : missing() ?></td>
          <td data-th="<?= e(t('common.rank')) ?>" class="num"><?= $c['rank_position'] ? '<b>#' . e(numero($c['rank_position'])) . '</b>' : missing() ?></td>
          <td data-th="<?= e(t('label.rating')) ?>"><span><?php if ($c['rating'] !== null): ?><span class="rating"><?= icon('star') ?><?= e(numero($c['rating'], 1)) ?></span><?php if ($c['review_count'] !== null): ?> <small class="muted">(<?= e(numero($c['review_count'])) ?>)</small><?php endif; ?><?php else: ?><?= missing() ?><?php endif; ?></span></td>
          <td data-th="<?= e(t('dash.col_captured')) ?>"><span class="cell-date"><?= e(fecha($c['observed_at'])) ?><small><?= e(t('dash.imported', ['date' => fecha($c['imported_at'])])) ?></small></span></td>
          <td data-th="<?= e(t('dash.status')) ?>"><span class="pill pill-<?= e($st) ?>"><?= e($stLabel) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
