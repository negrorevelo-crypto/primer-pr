<?php
declare(strict_types=1);

/** Piezas de vista compartidas: <head>, encabezado, pie, iconos e ilustraciones. */

const RV_MARK = '<svg viewBox="216 216 830 830" aria-hidden="true" class="mark"><circle cx="448" cy="448" r="195" fill="#7E7E7E"/><circle cx="835" cy="433" r="205" fill="#7E7E7E"/><circle cx="428" cy="830" r="205" fill="#7E7E7E"/><path d="M625.3 451.4A163 163 0 1 1 804.0 629.8A188 188 0 0 0 625.0 808.7A163 163 0 1 1 445.7 630.2A188 188 0 0 0 625.3 451.4Z" fill="#FA0000"/><circle cx="819" cy="821" r="196" fill="#7E7E7E"/><circle cx="450" cy="452" r="169" fill="#000000"/><circle cx="815" cy="821" r="169" fill="#000000"/></svg>';

function icon(string $name, string $class = 'ico'): string
{
    $p = [
        'helmet' => '<path d="M4 17h16M5 17v-2a7 7 0 0 1 14 0v2"/><path d="M10 8V5.5h4V8"/><path d="M3 17h18v2H3z"/>',
        'road' => '<path d="M8 3 4 21M16 3l4 18M12 4v3M12 10v4M12 17v3"/>',
        'stones' => '<path d="m3 19 5.5-9 3.5 5 2-3 7 7z"/><path d="m8.5 10 2-3.5 2 3"/>',
        'layers' => '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'left' => '<path d="m15 6-6 6 6 6"/>',
        'right' => '<path d="m9 6 6 6-6 6"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'phone' => '<path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="1.5"/><path d="m3.5 6 8.5 7 8.5-7"/>',
        'whatsapp' => '<path d="M4 20l1.3-4A8 8 0 1 1 8 18.8z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 .8a4 4 0 0 1-2-2l.8-1-1-2z"/>',
        'pin' => '<path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0 1 13 0c0 5-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="1.5"/><circle cx="8.5" cy="9.5" r="1.6"/><path d="m3.5 18 5.5-5.5 4 4 2.5-2.5 5 5"/>',
        'building' => '<path d="M4 21V5l8-2v18M12 8l8 2v11M3 21h18M7.5 8v.01M7.5 12v.01M7.5 16v.01M16 13v.01M16 17v.01"/>',
        'truck' => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
    ];
    return '<svg class="' . h($class) . '" viewBox="0 0 24 24" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}

/** Ilustración técnica de una planta de agregados: se usa mientras no haya fotografía real. */
function plant_drawing(string $class = 'linework'): string
{
    return '<svg class="' . h($class) . '" viewBox="0 0 1200 600" preserveAspectRatio="xMidYMax slice" aria-hidden="true">'
        . '<g class="lw-far"><path d="M0 410 140 330 230 372 380 270 520 352 640 300 760 360 900 280 1040 350 1200 300"/></g>'
        . '<g class="lw-main">'
        // tolva y estructura
        . '<path d="M660 300h150l-25 60h-100z"/><path d="M690 360v130M780 360v130M690 420h90M690 420l90 70M780 420l-90 70"/>'
        // banda transportadora en celosía
        . '<path d="M780 380 1100 170M800 400 1120 190M780 380l20 20M1100 170l20 20"/>'
        . '<path d="M830 347l20 20M880 314l20 20M930 281l20 20M980 248l20 20M1030 215l20 20"/>'
        . '<path d="M830 347l40 0M880 314l40 0M930 281l40 0M980 248l40 0"/>'
        . '<path d="M900 300v190M1000 236v254M1080 184v306"/>'
        // pilas de material
        . '<path d="M940 490 1060 400 1180 490"/><path d="M380 490 500 395 640 490"/>'
        . '<path d="M410 470h200M440 450h140M470 430h80"/>'
        // terreno
        . '<path d="M0 490h1200"/><path d="M0 520h1200" class="lw-thin"/>'
        // cargador
        . '<path d="M160 470h150v-40h-40l-20-40h-50v80"/><path d="M200 390v-30h30"/><path d="M310 450l60-10 20 30h-60"/>'
        . '<circle cx="190" cy="485" r="22"/><circle cx="290" cy="485" r="22"/>'
        . '</g>'
        // cotas
        . '<g class="lw-dim"><path d="M660 270h150M660 262v16M810 262v16"/><path d="M1140 170v320M1132 170h16M1132 490h16"/></g>'
        . '</svg>';
}

/** Segunda ilustración: pilas de material, zaranda y corte del terreno (sección Materiales). */
function stockpile_drawing(string $class = 'linework'): string
{
    return '<svg class="' . h($class) . '" viewBox="0 0 1200 400" preserveAspectRatio="xMidYMax slice" aria-hidden="true">'
        . '<g class="lw-far"><path d="M0 250 180 190 320 230 470 170 640 220 800 160 980 215 1200 175"/></g>'
        . '<g class="lw-main">'
        . '<path d="M60 330 200 230 340 330"/><path d="M110 300h180M150 272h100"/>'
        . '<path d="M300 330 470 200 640 330"/><path d="M350 300h240M400 262h140M440 232h60"/>'
        // zaranda (criba) inclinada sobre patas
        . '<path d="M720 200 940 250M720 216 940 266M720 200v16M940 250v16"/><path d="M760 222v108M900 258v72M760 280h140"/>'
        . '<path d="M745 205l10 15M790 215l10 15M835 225l10 15M880 236l10 15"/>'
        // pila bajo la zaranda y pila final
        . '<path d="M930 330 1010 268 1090 330"/><path d="M1060 330 1130 280 1200 330"/>'
        . '<path d="M0 330h1200"/>'
        . '</g>'
        // corte del terreno con estratos
        . '<g class="lw-strata"><path d="M0 352h1200M0 374h1200M0 394h1200"/><path d="M80 352l-12 22M260 352l-12 22M440 352l-12 22M620 352l-12 22M800 352l-12 22M980 352l-12 22M1160 352l-12 22"/><path d="M170 374l-10 20M350 374l-10 20M530 374l-10 20M710 374l-10 20M890 374l-10 20M1070 374l-10 20"/></g>'
        . '<g class="lw-dim"><path d="M300 175h340M300 167v16M640 167v16"/></g>'
        . '</svg>';
}

/** Mapa satelital con uno o más polígonos; Leaflet se carga solo cuando el mapa entra en pantalla. */
function geo_map(array $shapes, string $label): string
{
    $shapes = array_values(array_filter($shapes, fn($x) => !empty($x['points']) && count($x['points']) >= 3));
    if (!$shapes) return '';
    return '<div class="map" role="img" aria-label="' . h($label) . '" data-map="' . h(json_encode($shapes, JSON_UNESCAPED_UNICODE)) . '"><p class="map-wait">Cargando mapa…</p></div>';
}

function page_head(array $meta): void
{
    $c = content();
    $title = $meta['title'];
    $desc = $meta['description'];
    $canonical = abs_url($meta['path'] ?? '');
    $og = abs_url($meta['image'] ?? ($c['imagenes']['og'] ?? 'assets/img/og-revelco.jpg'));
    ?>
<!doctype html>
<html lang="es-CO">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= h($title) ?></title>
  <meta name="description" content="<?= h($desc) ?>">
  <link rel="canonical" href="<?= h($canonical) ?>">
  <meta name="theme-color" content="#1c1f23">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="es_CO">
  <meta property="og:site_name" content="Revelco S.A.S.">
  <meta property="og:title" content="<?= h($title) ?>">
  <meta property="og:description" content="<?= h($desc) ?>">
  <meta property="og:url" content="<?= h($canonical) ?>">
  <meta property="og:image" content="<?= h($og) ?>">
  <meta name="twitter:card" content="summary_large_image">
<?php if (cfg('GSC_VERIFICATION')): ?>
  <meta name="google-site-verification" content="<?= h(cfg('GSC_VERIFICATION')) ?>">
<?php endif; ?>
  <link rel="icon" href="<?= h(url('favicon.svg')) ?>" type="image/svg+xml">
  <link rel="apple-touch-icon" href="<?= h(url('assets/img/brand/apple-touch-icon.png')) ?>">
  <link rel="preload" href="<?= h(url('assets/fonts/montserrat-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?= h(url('assets/fonts/roboto-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= h(url('assets/css/site.css')) ?>?v=<?= RV_VERSION ?>">
<?php if (!empty($meta['jsonld'])): ?>
  <script type="application/ld+json"><?= json_encode($meta['jsonld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endif; ?>
<?php if ($ga = cfg('GA_MEASUREMENT_ID')): ?>
  <script async src="https://www.googletagmanager.com/gtag/js?id=<?= h($ga) ?>"></script>
  <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',<?= json_encode($ga) ?>);</script>
<?php endif; ?>
  <script>document.documentElement.classList.add('js');</script>
</head>
<?php
}

function site_header(string $home = ''): void
{
    $links = [['empresa', 'Empresa'], ['servicios', 'Servicios'], ['proyectos', 'Proyectos'], ['materiales', 'Materiales'], ['contacto', 'Contacto']];
    ?>
<a class="skip" href="#main">Saltar al contenido</a>
<header class="top">
  <div class="wrap top-in">
    <a class="logo" href="<?= h(url()) ?>" aria-label="Revelco, inicio"><?= RV_MARK ?><span>Revelco</span></a>
    <nav class="nav" id="nav" aria-label="Principal">
      <a href="<?= h(url()) ?>#inicio">Inicio</a>
<?php foreach ($links as [$id, $label]): ?>
      <a href="<?= h($home . '#' . $id) ?>"><?= h($label) ?></a>
<?php endforeach; ?>
      <a class="btn btn-red nav-cta" href="<?= h($home . '#contacto') ?>">Solicitar información</a>
    </nav>
    <a class="btn btn-red btn-sm top-cta" href="<?= h($home . '#contacto') ?>">Solicitar información</a>
    <button class="menu-btn" type="button" aria-expanded="false" aria-controls="nav" aria-label="Abrir menú"><?= icon('menu') ?></button>
  </div>
</header>
<?php
}

function contact_links(string $context = ''): string
{
    $c = content()['contacto'] ?? [];
    $out = '';
    if (!empty($c['whatsapp'])) {
        $out .= '<a class="clink" href="' . h(wa_link($c['whatsapp'], 'Hola Revelco, quisiera información' . ($context ? ' sobre ' . $context : '') . '.')) . '" target="_blank" rel="noopener">' . icon('whatsapp') . '<span>WhatsApp</span></a>';
    }
    if (!empty($c['telefono'])) {
        $out .= '<a class="clink" href="' . h(tel_link($c['telefono'])) . '">' . icon('phone') . '<span>' . h($c['telefono']) . '</span></a>';
    }
    if (!empty($c['correo'])) {
        $out .= '<a class="clink" href="mailto:' . h($c['correo']) . '">' . icon('mail') . '<span>' . h($c['correo']) . '</span></a>';
    }
    return $out;
}

function site_footer(string $home = ''): void
{
    $c = content();
    $e = $c['empresa'] ?? [];
    $k = $c['contacto'] ?? [];
    ?>
<footer class="foot">
  <div class="wrap foot-in">
    <div class="foot-brand">
      <a class="logo logo-light" href="<?= h(url()) ?>" aria-label="Revelco, inicio"><?= RV_MARK ?><span>Revelco</span></a>
      <p>Construcción, obras civiles y materiales pétreos en <?= h($e['ciudad'] ?? 'Villavicencio') ?>, <?= h($e['region'] ?? 'Meta') ?>.</p>
    </div>
    <nav class="foot-nav" aria-label="Pie de página">
      <a href="<?= h($home . '#empresa') ?>">Empresa</a>
      <a href="<?= h($home . '#servicios') ?>">Servicios</a>
      <a href="<?= h($home . '#proyectos') ?>">Proyectos</a>
      <a href="<?= h($home . '#materiales') ?>">Materiales</a>
      <a href="<?= h($home . '#contacto') ?>">Contacto</a>
    </nav>
    <div class="foot-contact">
      <p class="foot-loc"><?= icon('pin') ?><span><?= h(trim(($e['direccion'] ? $e['direccion'] . ', ' : '') . ($e['ciudad'] ?? '') . ', ' . ($e['region'] ?? '') . ', ' . ($e['pais'] ?? ''), ', ')) ?></span></p>
<?php if (!empty($k['horario'])): ?>
      <p class="foot-loc"><?= icon('clock') ?><span><?= h($k['horario']) ?></span></p>
<?php endif; ?>
      <div class="foot-links"><?= contact_links() ?></div>
    </div>
  </div>
  <div class="wrap foot-legal">
    <span>© <?= date('Y') ?> <?= h($e['nombre'] ?? 'Revelco S.A.S.') ?><?= !empty($e['nit']) ? ' · NIT ' . h($e['nit']) : '' ?></span>
    <span>Sitio desarrollado por <a href="https://digital.revelco.com.co/" target="_blank" rel="noopener">Revelco Digital</a></span>
  </div>
</footer>
<script src="<?= h(url('assets/js/site.js')) ?>?v=<?= RV_VERSION ?>" defer></script>
</body>
</html>
<?php
}
