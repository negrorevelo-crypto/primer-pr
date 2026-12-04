<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/views.php';

$slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($_GET['slug'] ?? ''))) ?? '';
$p = $slug !== '' ? project_by_slug($slug) : null;
$home = url();

if (!$p) {
    http_response_code(404);
    page_head(['title' => 'Proyecto no encontrado | Revelco S.A.S.', 'description' => 'El proyecto que busca no existe o ya no está publicado.', 'path' => 'proyectos']);
    echo '<body>';
    site_header($home);
    echo '<main id="main" class="section notfound"><div class="wrap"><h1>Proyecto no encontrado</h1><p class="lead">El proyecto que busca no existe o ya no está publicado.</p><a class="btn btn-red" href="' . h($home . '#proyectos') . '">Ver proyectos ' . icon('arrow') . '</a></div></main>';
    site_footer($home);
    exit;
}

$galRefs = array_values(array_filter($p['galeria'] ?? [], fn($g) => img($g) !== ''));
$gal = array_map('img', $galRefs);
$coverRef = (string) (($p['cabecera'] ?? '') ?: ($p['portada'] ?? '') ?: ($galRefs[0] ?? ''));
$cover = img($coverRef);
$desc = mb_substr(trim(preg_replace('/\s+/', ' ', (string) ($p['descripcion'] ?? ''))), 0, 155);

page_head([
    'title' => $p['nombre'] . ' | Proyectos Revelco S.A.S.',
    'description' => $desc !== '' ? $desc : ($p['tipo'] ?? 'Proyecto') . ' en ' . ($p['ubicacion'] ?? 'el Meta') . ' ejecutado por Revelco S.A.S.',
    'path' => 'proyectos/' . $p['slug'],
    'image' => $cover ? ltrim(substr(img($coverRef, 1400), strlen(base())), '/') : null,
    'jsonld' => [
        '@context' => 'https://schema.org',
        '@type' => 'CreativeWork',
        'name' => $p['nombre'],
        'description' => $p['descripcion'] ?? '',
        'locationCreated' => ['@type' => 'Place', 'name' => $p['ubicacion'] ?? ''],
        'creator' => ['@type' => 'Organization', 'name' => 'Revelco S.A.S.', 'url' => abs_url()],
    ],
]);
?>
<body>
<?php site_header($home); ?>
<main id="main">
  <section class="phero<?= $cover ? ' has-photo' : '' ?>">
    <div class="hero-media" aria-hidden="true"><?php if ($cover): ?><?= pic($coverRef, '(max-width: 640px) 620px, 100vw', '', '', true) ?><?php else: ?><?= plant_drawing('linework hero-lines') ?><?php endif; ?></div>
    <div class="hero-wedge" aria-hidden="true"></div>
    <div class="wrap phero-in">
      <nav class="crumbs" aria-label="Ruta"><a href="<?= h($home) ?>">Inicio</a><span aria-hidden="true">/</span><a href="<?= h($home . '#proyectos') ?>">Proyectos</a></nav>
      <h1><?= h($p['nombre']) ?></h1>
      <p class="proj-loc"><?= icon('pin') ?><?= h($p['ubicacion'] ?? '') ?></p>
    </div>
  </section>

  <section class="section">
    <div class="wrap pdetail">
      <div class="pdesc">
        <h2>Descripción del proyecto</h2>
        <p class="lead"><?= nl2br(h($p['descripcion'] ?? '')) ?></p>
      </div>
      <dl class="pfacts">
        <div><dt>Tipo de proyecto</dt><dd><?= h($p['tipo'] ?? '—') ?></dd></div>
        <div><dt>Ubicación</dt><dd><?= h($p['ubicacion'] ?? '—') ?></dd></div>
        <div><dt>Estado</dt><dd><?= h($p['estado'] ?? 'Ejecutado') ?></dd></div>
<?php if (!empty($p['cliente'])): ?><div><dt>Cliente</dt><dd><?= h($p['cliente']) ?></dd></div><?php endif; ?>
<?php if (!empty($p['anio'])): ?><div><dt>Año</dt><dd><?= h($p['anio']) ?></dd></div><?php endif; ?>
      </dl>
    </div>
<?php if (!empty($p['poligono'])): ?>
    <div class="wrap">
      <h2 class="gal-title">Ubicación</h2>
      <?= geo_map([['name' => $p['nombre'], 'points' => $p['poligono'], 'kind' => 'proyecto']], 'Mapa satelital con el polígono de ' . $p['nombre']) ?>
    </div>
<?php endif; ?>
<?php if ($gal): ?>
    <div class="wrap">
      <h2 class="gal-title">Galería</h2>
      <div class="gallery" data-gallery>
<?php foreach ($galRefs as $i => $g): ?>
        <a class="gitem" href="<?= h(img_large($g)) ?>" data-index="<?= $i ?>"><?= pic($g, '(max-width: 640px) calc(50vw - 26px), (max-width: 1100px) calc(33vw - 30px), 300px', $p['nombre'] . ', foto ' . ($i + 1)) ?></a>
<?php endforeach; ?>
      </div>
    </div>
<?php endif; ?>
    <div class="wrap pcta">
      <a class="btn btn-line" href="<?= h($home . '#proyectos') ?>"><?= icon('left') ?> Todos los proyectos</a>
      <a class="btn btn-red" href="<?= h($home . '#contacto') ?>">Solicitar información <?= icon('arrow') ?></a>
    </div>
  </section>
</main>
<dialog class="lightbox" aria-label="Galería del proyecto">
  <img alt="">
  <button class="lb-x" type="button" data-close aria-label="Cerrar"><?= icon('close') ?></button>
  <button class="lb-prev" type="button" aria-label="Foto anterior"><?= icon('left') ?></button>
  <button class="lb-next" type="button" aria-label="Foto siguiente"><?= icon('right') ?></button>
  <p class="lb-count" aria-live="polite"></p>
</dialog>
<?php site_footer($home); ?>
