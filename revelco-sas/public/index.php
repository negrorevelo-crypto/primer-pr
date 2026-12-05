<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/views.php';

$c = content();
$e = $c['empresa'] ?? [];
$k = $c['contacto'] ?? [];
$servicios = $c['servicios'] ?? [];
$mat = $c['materiales'] ?? [];
$proyectos = published_projects();
$im = $c['imagenes'] ?? [];
$hero = img($im['hero'] ?? '');
$empresaImg = img($im['empresa'] ?? '');
$empresaFoto = img($im['empresa_foto'] ?? '');
$matImg = img($im['materiales'] ?? '');
/* Tamaños de presentación de cada espacio (CSS: wrap 1280 px, márgenes 20–48 px) */
$S_FULL = '100vw';
/* La portada cubre todo el alto en pantallas angostas: la foto (≈2:1) se recorta a los lados y necesita ~2× el alto de pantalla */
$S_HERO = '(max-width: 960px) 200vh, 100vw';
$S_QUICK = '(max-width: 640px) calc(100vw - 40px), (max-width: 960px) calc(50vw - 44px), 395px';
$S_SVC = '(max-width: 640px) calc(100vw - 40px), (max-width: 960px) 38vw, (max-width: 1100px) 44vw, 270px';
$S_PROJ = '(max-width: 640px) calc(100vw - 40px), (max-width: 1100px) 45vw, 395px';
$S_CAP = '(max-width: 960px) calc(100vw - 48px), 500px';
$csrf = csrf_token();

$jsonld = [
    '@context' => 'https://schema.org',
    '@type' => 'GeneralContractor',
    'name' => $e['nombre'] ?? 'Revelco S.A.S.',
    'url' => abs_url(),
    'logo' => abs_url('favicon.svg'),
    'image' => abs_url($c['imagenes']['og'] ?? 'assets/img/og-revelco.jpg'),
    'description' => 'Construcción e infraestructura, ingeniería y obras civiles, y materiales pétreos (gravas y arenas) en Villavicencio, Meta.',
    'address' => array_filter([
        '@type' => 'PostalAddress',
        'streetAddress' => $e['direccion'] ?? '',
        'addressLocality' => $e['ciudad'] ?? 'Villavicencio',
        'addressRegion' => $e['region'] ?? 'Meta',
        'addressCountry' => 'CO',
    ]),
    'areaServed' => ['Villavicencio', 'Meta', 'Colombia'],
    'knowsAbout' => ['Construcción', 'Obras civiles', 'Ingeniería civil', 'Infraestructura', 'Materiales pétreos', 'Gravas y arenas'],
];
if (!empty($k['telefono'])) $jsonld['telephone'] = $k['telefono'];
if (!empty($k['correo'])) $jsonld['email'] = $k['correo'];
if (!empty($e['nit'])) $jsonld['taxID'] = $e['nit'];

page_head([
    'title' => 'Revelco S.A.S. | Construcción, obras civiles y materiales pétreos en Villavicencio, Meta',
    'description' => 'Revelco S.A.S.: construcción e infraestructura, ingeniería y obras civiles, gestión de proyectos y materiales pétreos (gravas y arenas) en Villavicencio y el Meta, Colombia.',
    'path' => '',
    'jsonld' => $jsonld,
]);
?>
<body>
<?php site_header(''); ?>
<main id="main">

  <!-- Inicio -->
  <section class="hero<?= $hero ? ' has-photo' : '' ?>" id="inicio" aria-labelledby="hero-title">
    <div class="hero-media" aria-hidden="true">
<?php if ($hero): ?>
      <?= pic($im['hero'] ?? '', $S_HERO, '', '', true) ?>
<?php else: ?>
      <?= plant_drawing('linework hero-lines') ?>
<?php endif; ?>
    </div>
    <div class="hero-wedge" aria-hidden="true"></div>
    <div class="wrap hero-in">
      <h1 id="hero-title">Construcción e infraestructura</h1>
      <p class="hero-lede">Ingeniería, obras civiles y soluciones integrales para el desarrollo.</p>
      <div class="actions">
        <a class="btn btn-red" href="#contacto">Solicitar información <?= icon('arrow') ?></a>
        <a class="btn btn-ghost" href="#proyectos">Conocer nuestros proyectos</a>
      </div>
    </div>
    <div class="wrap">
      <ul class="lines-strip" aria-label="Líneas de negocio">
<?php foreach ($servicios as $s): ?>
        <li><a href="#servicio-<?= h($s['id']) ?>"><?= icon($s['icono'] ?? 'layers') ?><span><?= h($s['titulo']) ?></span></a></li>
<?php endforeach; ?>
      </ul>
    </div>
  </section>

  <!-- Accesos -->
  <section class="quick" aria-label="Accesos rápidos">
    <div class="wrap quick-in">
      <a class="qcard reveal" href="#empresa">
        <div class="qmedia"><?php if ($empresaImg): ?><?= pic($im['empresa'] ?? '', $S_QUICK, 'Club house del condominio Santa Teresita') ?><?php else: ?><?= icon('building', 'ico qico') ?><?php endif; ?></div>
        <div class="qbody"><h2>Experiencia y respaldo</h2><p>Una empresa del Meta que integra construcción, ingeniería y producción de materiales.</p><span class="qgo"><?= icon('arrow') ?></span></div>
      </a>
      <a class="qcard reveal" href="#proyectos">
        <div class="qmedia"><?php $qp = $im['quick_proyectos'] ?? ''; if (img($qp)): ?><?= pic($qp, $S_QUICK, 'Piscina y terraza del condominio Santa Teresita') ?><?php else: ?><?= icon('road', 'ico qico') ?><?php endif; ?></div>
        <div class="qbody"><h2>Nuestros proyectos</h2><p>Obras ejecutadas y en desarrollo, con ubicación, alcance y galería.</p><span class="qgo"><?= icon('arrow') ?></span></div>
      </a>
      <a class="qcard qcard-red reveal" href="#contacto">
        <div class="qbody"><?= icon('mail', 'ico qico-red') ?><h2>Solicitar información</h2><p>Cuéntenos su proyecto y nuestro equipo lo asesorará.</p><span class="qgo"><?= icon('arrow') ?></span></div>
      </a>
    </div>
  </section>

  <!-- Empresa -->
  <section class="section empresa" id="empresa" aria-labelledby="empresa-title">
    <div class="wrap">
      <div class="split">
        <div class="reveal">
          <h2 class="h2-bar" id="empresa-title">Quiénes somos</h2>
          <p class="lead"><?= h($e['quienes_somos'] ?? '') ?></p>
<?php if (!empty($e['trayectoria'])): ?>
          <h3>Nuestra trayectoria</h3>
          <p><?= nl2br(h($e['trayectoria'])) ?></p>
<?php endif; ?>
<?php if (!empty($e['filosofia'])): ?>
          <h3>Filosofía empresarial</h3>
          <p><?= nl2br(h($e['filosofia'])) ?></p>
<?php endif; ?>
<?php if (!empty($e['mision']) || !empty($e['vision'])): ?>
          <div class="mv">
<?php if (!empty($e['mision'])): ?><div><h3>Misión</h3><p><?= nl2br(h($e['mision'])) ?></p></div><?php endif; ?>
<?php if (!empty($e['vision'])): ?><div><h3>Visión</h3><p><?= nl2br(h($e['vision'])) ?></p></div><?php endif; ?>
          </div>
<?php endif; ?>
        </div>
        <div class="capacity reveal">
<?php if ($empresaFoto): ?>
          <?= pic($im['empresa_foto'] ?? '', $S_CAP, 'Operación y obras de Revelco', 'cap-photo') ?>
<?php endif; ?>
          <div class="cap-box">
            <h3>Capacidad técnica y operativa</h3>
            <ul class="checks">
<?php foreach ($e['capacidad'] ?? [] as $item): ?>
              <li><?= icon('check') ?><span><?= h($item) ?></span></li>
<?php endforeach; ?>
            </ul>
          </div>
        </div>
      </div>
      <h3 class="values-title reveal">Nuestros valores</h3>
      <ol class="values">
<?php foreach ($e['valores'] ?? [] as $v): ?>
        <li class="reveal"><h4><?= h($v['titulo']) ?></h4><?php if (!empty($v['texto'])): ?><p><?= h($v['texto']) ?></p><?php endif; ?></li>
<?php endforeach; ?>
      </ol>
    </div>
  </section>

  <!-- Servicios -->
  <section class="section servicios" id="servicios" aria-labelledby="servicios-title">
    <div class="wrap">
      <div class="sec-head reveal">
        <h2 id="servicios-title">Servicios</h2>
        <p>Cuatro líneas de negocio que pueden contratarse por separado o integrarse en un mismo proyecto.</p>
      </div>
      <div class="svc-grid">
<?php foreach ($servicios as $i => $s): $simg = img($s['imagen'] ?? ''); ?>
        <article class="svc reveal" id="servicio-<?= h($s['id']) ?>">
          <div class="svc-media<?= $simg ? '' : ' is-drawn' ?>">
<?php if ($simg): ?>
            <?= pic($s['imagen'] ?? '', cover_sizes($s['imagen'] ?? '', [['(max-width: 640px)', 600, 175], ['(max-width: 960px)', 330, 300], ['(max-width: 1100px)', 500, 220], ['', 280, 360]]), $s['imagen_alt'] ?? $s['titulo'], '', false, (string) ($s['imagen_foco'] ?? '')) ?>
<?php else: ?>
            <?= icon($s['icono'] ?? 'layers', 'ico svc-ico') ?>
<?php endif; ?>
            <span class="svc-n" aria-hidden="true"></span>
          </div>
          <div class="svc-body">
            <h3><?= h($s['titulo']) ?></h3>
            <p><?= h($s['resumen']) ?></p>
            <ul class="checks checks-sm">
<?php foreach (array_slice($s['beneficios'] ?? [], 0, 3) as $b): ?>
              <li><?= icon('check') ?><span><?= h($b) ?></span></li>
<?php endforeach; ?>
            </ul>
            <button class="link-btn" type="button" data-dialog="dlg-<?= h($s['id']) ?>">Ampliar información <?= icon('arrow') ?></button>
          </div>
        </article>
        <dialog class="dlg" id="dlg-<?= h($s['id']) ?>" aria-labelledby="dlg-<?= h($s['id']) ?>-t">
          <div class="dlg-in">
            <button class="dlg-x" type="button" data-close aria-label="Cerrar"><?= icon('close') ?></button>
            <h3 id="dlg-<?= h($s['id']) ?>-t"><?= h($s['titulo']) ?></h3>
            <p><?= nl2br(h($s['descripcion'])) ?></p>
            <h4>Beneficios</h4>
            <ul class="checks">
<?php foreach ($s['beneficios'] ?? [] as $b): ?>
              <li><?= icon('check') ?><span><?= h($b) ?></span></li>
<?php endforeach; ?>
            </ul>
            <a class="btn btn-red" href="#contacto" data-close data-servicio="<?= h($s['titulo']) ?>">Solicitar información <?= icon('arrow') ?></a>
          </div>
        </dialog>
<?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Proyectos -->
  <section class="section proyectos" id="proyectos" aria-labelledby="proyectos-title">
    <div class="wrap">
      <div class="sec-head reveal">
        <h2 id="proyectos-title">Proyectos</h2>
        <p>Obras ejecutadas y en desarrollo en Villavicencio y el Meta.</p>
      </div>
<?php if ($proyectos): ?>
      <div class="proj-grid">
<?php foreach ($proyectos as $p): $pimg = img($p['portada'] ?? ($p['galeria'][0] ?? '')); ?>
        <a class="proj reveal" href="<?= h(url('proyectos/' . $p['slug'])) ?>">
          <div class="proj-media"><?php if ($pimg): ?><?= pic($p['portada'] ?? ($p['galeria'][0] ?? ''), $S_PROJ, $p['nombre']) ?><?php else: ?><?= icon('image', 'ico') ?><?php endif; ?>
            <span class="tag<?= ($p['estado'] ?? '') === 'En desarrollo' ? ' tag-live' : '' ?>"><?= h($p['estado'] ?? 'Ejecutado') ?></span></div>
          <div class="proj-body">
            <h3><?= h($p['nombre']) ?></h3>
            <p class="proj-loc"><?= icon('pin') ?><?= h($p['ubicacion'] ?? '') ?><?= !empty($p['tipo']) ? '<span class="sep" aria-hidden="true">·</span>' . h($p['tipo']) : '' ?></p>
          </div>
        </a>
<?php endforeach; ?>
      </div>
<?php else: ?>
      <div class="empty reveal">
        <?= plant_drawing('linework empty-lines') ?>
        <div class="empty-in">
          <h3>Estamos documentando nuestras obras</h3>
          <p>Muy pronto publicaremos aquí los proyectos ejecutados y en desarrollo, con su ubicación, alcance y galería fotográfica. Si necesita referencias de obra, solicítelas a nuestro equipo.</p>
          <a class="btn btn-red" href="#contacto">Solicitar referencias <?= icon('arrow') ?></a>
        </div>
      </div>
<?php endif; ?>
    </div>
  </section>

  <!-- Materiales -->
  <section class="section materiales" id="materiales" aria-labelledby="materiales-title">
    <div class="mat-media">
<?php if ($matImg): ?>
      <?= pic($im['materiales'] ?? '', $S_FULL, 'Maquinaria cargando material en el río Salinas, título minero ICQ-081511') ?>
<?php if (!empty($c['imagenes']['materiales_pie'])): ?>
      <p class="mat-cap"><?= h($c['imagenes']['materiales_pie']) ?></p>
<?php endif; ?>
<?php else: ?>
      <?= stockpile_drawing('linework mat-lines') ?>
<?php endif; ?>
    </div>
    <div class="wrap mat-in">
      <div class="mat-copy reveal">
        <h2 class="h2-bar" id="materiales-title">Materiales para construcción</h2>
        <p class="lead"><?= h($mat['presentacion'] ?? '') ?></p>
        <ul class="mat-list">
<?php foreach ($mat['items'] ?? [] as $m): ?>
          <li><h3><?= h($m['nombre']) ?></h3><p><?= h($m['descripcion'] ?? '') ?></p><?php if (!empty($m['usos'])): ?><p class="usos"><strong>Aplicaciones:</strong> <?= h($m['usos']) ?></p><?php endif; ?></li>
<?php endforeach; ?>
        </ul>
<?php if (!empty($mat['aplicaciones'])): ?>
        <h3 class="apps-title">Aplicaciones</h3>
        <ul class="apps">
<?php foreach ($mat['aplicaciones'] as $a): ?>
          <li><?= h($a) ?></li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
      </div>
      <form class="form form-dark reveal" action="<?= h(url('api/contacto.php')) ?>" method="post" novalidate>
        <h3>Solicitar cotización de materiales</h3>
        <input type="hidden" name="tipo" value="cotizacion">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <div class="two">
          <label class="field"><span>Nombre</span><input name="nombre" autocomplete="name" required maxlength="120"></label>
          <label class="field"><span>Teléfono</span><input name="telefono" type="tel" autocomplete="tel" required maxlength="40"></label>
          <label class="field"><span>Correo electrónico</span><input name="correo" type="email" autocomplete="email" required maxlength="160"></label>
          <label class="field"><span>Material</span>
            <select name="servicio" required>
              <option value="">Elija un material</option>
<?php foreach ($mat['items'] ?? [] as $m): ?>
              <option><?= h($m['nombre']) ?></option>
<?php endforeach; ?>
              <option>Otro / varios</option>
            </select>
          </label>
          <label class="field"><span>Cantidad aproximada (m³)</span><input name="cantidad" inputmode="decimal" maxlength="40"></label>
          <label class="field"><span>Lugar de entrega</span><input name="lugar" maxlength="160" placeholder="Municipio u obra"></label>
        </div>
        <label class="field"><span>Detalles</span><textarea name="mensaje" rows="3" maxlength="3000" placeholder="Fecha estimada, frecuencia de despacho u otros requisitos"></textarea></label>
        <label class="hp" aria-hidden="true">Sitio web<input name="website" tabindex="-1" autocomplete="off"></label>
        <div class="form-end"><button class="btn btn-red" type="submit">Enviar solicitud <?= icon('arrow') ?></button><p class="status" role="status" aria-live="polite"></p></div>
      </form>
    </div>
<?php $t = $mat['titulo'] ?? []; if (!empty($t['expediente'])): ?>
    <div class="wrap titulo reveal">
      <div class="titulo-data">
        <h3>Título minero <?= h($t['expediente']) ?></h3>
        <dl class="tfacts">
<?php foreach (['modalidad' => 'Modalidad', 'minerales' => 'Minerales', 'area' => 'Área', 'ubicacion' => 'Ubicación', 'etapa' => 'Etapa', 'vigencia' => 'Vigencia'] as $k2 => $l2): if (!empty($t[$k2])): ?>
          <div><dt><?= h($l2) ?></dt><dd><?= h($t[$k2]) ?></dd></div>
<?php endif; endforeach; ?>
        </dl>
<?php if (!empty($t['nota'])): ?><p class="tnote"><?= h($t['nota']) ?></p><?php endif; ?>
      </div>
      <?= geo_map([['name' => 'Título minero ' . $t['expediente'], 'points' => $t['poligono'] ?? [], 'kind' => 'titulo']], 'Mapa satelital del polígono del título minero ' . $t['expediente'] . ' sobre el río Salinas') ?>
    </div>
<?php endif; ?>
  </section>

  <!-- Contacto -->
  <section class="section contacto" id="contacto" aria-labelledby="contacto-title">
    <div class="wrap contact-in">
      <div class="contact-copy reveal">
        <h2 class="h2-bar" id="contacto-title">Contacto</h2>
        <p class="lead">Cuéntenos su proyecto. Nuestro equipo revisará su solicitud y se comunicará con usted.</p>
        <p class="loc"><?= icon('pin') ?><span><?= h(trim(($e['direccion'] ? $e['direccion'] . ', ' : '') . ($e['ciudad'] ?? '') . ', ' . ($e['region'] ?? '') . ', ' . ($e['pais'] ?? ''), ', ')) ?></span></p>
<?php if (!empty($k['horario'])): ?>
        <p class="loc"><?= icon('clock') ?><span><?= h($k['horario']) ?></span></p>
<?php endif; ?>
<?php $links = contact_links(); if ($links): ?>
        <div class="clinks"><?= $links ?></div>
<?php endif; ?>
      </div>
      <form class="form reveal" id="form-contacto" action="<?= h(url('api/contacto.php')) ?>" method="post" novalidate>
        <input type="hidden" name="tipo" value="contacto">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <div class="two">
          <label class="field"><span>Nombre</span><input name="nombre" autocomplete="name" required maxlength="120"></label>
          <label class="field"><span>Empresa <em>(opcional)</em></span><input name="empresa" autocomplete="organization" maxlength="160"></label>
          <label class="field"><span>Correo electrónico</span><input name="correo" type="email" autocomplete="email" required maxlength="160"></label>
          <label class="field"><span>Teléfono</span><input name="telefono" type="tel" autocomplete="tel" required maxlength="40"></label>
        </div>
        <label class="field"><span>Tipo de servicio</span>
          <select name="servicio" required>
            <option value="">Elija un servicio</option>
<?php foreach ($servicios as $s): ?>
            <option><?= h($s['titulo']) ?></option>
<?php endforeach; ?>
            <option>Otro</option>
          </select>
        </label>
        <label class="field"><span>Mensaje</span><textarea name="mensaje" rows="5" required maxlength="4000" placeholder="Ubicación, alcance y plazos del proyecto"></textarea></label>
        <label class="hp" aria-hidden="true">Sitio web<input name="website" tabindex="-1" autocomplete="off"></label>
        <div class="form-end"><button class="btn btn-red" type="submit">Enviar mensaje <?= icon('arrow') ?></button><p class="status" role="status" aria-live="polite"></p></div>
      </form>
    </div>
  </section>
</main>
<?php site_footer(''); ?>
