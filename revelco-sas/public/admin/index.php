<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/bootstrap.php';
require dirname(__DIR__, 2) . '/app/views.php';

/**
 * Administrador de contenidos de Revelco S.A.S.
 * Edita content/sitio.json (con copia de seguridad en cada guardado) y guarda fotos en public/uploads.
 */

header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
start_session('rvsasadm');

$configured = cfg('ADMIN_USER') !== '' && cfg('ADMIN_PASSWORD_HASH') !== '';
$logged = !empty($_SESSION['admin']) && ($_SESSION['admin_t'] ?? 0) > time() - 3600;
if ($logged) $_SESSION['admin_t'] = time();

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function go(string $q = ''): void { header('Location: ' . url('admin/') . ($q !== '' ? '?' . $q : '')); exit; }
function post(string $k, int $max = 5000): string { return mb_substr(trim(str_replace("\0", '', (string) ($_POST[$k] ?? ''))), 0, $max); }
function lines(string $k): array { return array_values(array_filter(array_map('trim', preg_split('/\R/', post($k, 20000)) ?: []), 'strlen')); }
function upload_field(string $field): ?array
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    return $_FILES[$field];
}

/* ---------- Acceso ---------- */
$act = $_POST['act'] ?? '';
if ($act === 'login') {
    $_SESSION['tries'] = array_values(array_filter($_SESSION['tries'] ?? [], fn($t) => $t > time() - 900));
    if (count($_SESSION['tries']) >= 5) {
        flash('err', 'Demasiados intentos. Espere 15 minutos.');
    } elseif (!csrf_ok($_POST['csrf'] ?? null)) {
        flash('err', 'La sesión expiró. Intente de nuevo.');
    } elseif ($configured && hash_equals((string) cfg('ADMIN_USER'), post('usuario', 80)) && password_verify((string) ($_POST['clave'] ?? ''), (string) cfg('ADMIN_PASSWORD_HASH'))) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['admin_t'] = time();
        $_SESSION['tries'] = [];
        go();
    } else {
        $_SESSION['tries'][] = time();
        flash('err', 'Usuario o contraseña incorrectos.');
    }
    go();
}
if ($act === 'logout' && csrf_ok($_POST['csrf'] ?? null)) {
    $_SESSION = [];
    session_destroy();
    header('Location: ' . url('admin/'));
    exit;
}

/* ---------- Guardado ---------- */
if ($logged && $act !== '') {
    if (!csrf_ok($_POST['csrf'] ?? null)) { flash('err', 'La sesión expiró. Vuelva a intentarlo.'); go(); }
    $c = content();
    $back = 's=' . preg_replace('/[^a-z]/', '', (string) ($_POST['s'] ?? 'empresa'));
    try {
        switch ($act) {
            case 'empresa':
                foreach (['nombre', 'nit', 'direccion', 'ciudad', 'region', 'pais', 'quienes_somos', 'trayectoria', 'filosofia', 'mision', 'vision'] as $f) $c['empresa'][$f] = post($f);
                $c['empresa']['capacidad'] = lines('capacidad');
                $vals = [];
                foreach ((array) ($_POST['valor_t'] ?? []) as $i => $t) {
                    $t = mb_substr(trim((string) $t), 0, 60);
                    if ($t !== '') $vals[] = ['titulo' => $t, 'texto' => mb_substr(trim((string) ($_POST['valor_d'][$i] ?? '')), 0, 240)];
                }
                $c['empresa']['valores'] = $vals;
                break;
            case 'contacto':
                foreach (['telefono', 'whatsapp', 'correo', 'horario'] as $f) $c['contacto'][$f] = post($f, 160);
                if ($c['contacto']['correo'] !== '' && !filter_var($c['contacto']['correo'], FILTER_VALIDATE_EMAIL)) throw new RuntimeException('El correo no es válido.');
                break;
            case 'imagen':
                $slot = (string) ($_POST['slot'] ?? '');
                if (!in_array($slot, ['hero', 'empresa', 'quick_proyectos', 'empresa_foto', 'materiales', 'og'], true)) throw new RuntimeException('Imagen no válida.');
                if (!empty($_POST['quitar'])) {
                    delete_upload($c['imagenes'][$slot] ?? '');
                    $c['imagenes'][$slot] = $slot === 'og' ? 'assets/img/og-revelco.jpg' : '';
                } elseif ($f = upload_field('archivo')) {
                    $new = store_image($f, $slot);
                    delete_upload($c['imagenes'][$slot] ?? '');
                    $c['imagenes'][$slot] = $new;
                } else {
                    throw new RuntimeException('Elija una imagen.');
                }
                break;
            case 'servicio':
                $id = (string) ($_POST['id'] ?? '');
                foreach ($c['servicios'] as &$s) {
                    if ($s['id'] !== $id) continue;
                    $s['titulo'] = post('titulo', 120);
                    $s['resumen'] = post('resumen', 300);
                    $s['descripcion'] = post('descripcion');
                    $s['beneficios'] = lines('beneficios');
                    if (!empty($_POST['quitar_imagen'])) { delete_upload($s['imagen'] ?? ''); $s['imagen'] = ''; }
                    if ($f = upload_field('imagen')) { $new = store_image($f, 'servicio-' . $id); delete_upload($s['imagen'] ?? ''); $s['imagen'] = $new; }
                }
                unset($s);
                break;
            case 'materiales':
                $c['materiales']['presentacion'] = post('presentacion');
                $c['materiales']['aplicaciones'] = lines('aplicaciones');
                $items = [];
                foreach ((array) ($_POST['m_nombre'] ?? []) as $i => $n) {
                    $n = mb_substr(trim((string) $n), 0, 80);
                    if ($n !== '') $items[] = ['nombre' => $n, 'descripcion' => mb_substr(trim((string) ($_POST['m_desc'][$i] ?? '')), 0, 400), 'usos' => mb_substr(trim((string) ($_POST['m_usos'][$i] ?? '')), 0, 300)];
                }
                $c['materiales']['items'] = $items;
                $t = $c['materiales']['titulo'] ?? [];
                foreach (['expediente', 'modalidad', 'minerales', 'area', 'ubicacion', 'etapa', 'vigencia', 'nota'] as $f) $t[$f] = post('t_' . $f, 300);
                if (!empty($_POST['t_quitar_mapa'])) $t['poligono'] = [];
                if ($f = upload_field('t_kml')) $t['poligono'] = parse_kml_polygon((string) file_get_contents($f['tmp_name']));
                $c['materiales']['titulo'] = $t;
                break;
            case 'proyecto':
                $id = (string) ($_POST['id'] ?? '');
                $nombre = post('nombre', 160);
                if ($nombre === '') throw new RuntimeException('El proyecto necesita un nombre.');
                $idx = null;
                foreach ($c['proyectos'] as $i => $p) if (($p['id'] ?? '') === $id) $idx = $i;
                $p = $idx !== null ? $c['proyectos'][$idx] : ['id' => bin2hex(random_bytes(6)), 'galeria' => [], 'portada' => ''];
                $slug = slugify(post('slug', 120) ?: $nombre);
                foreach ($c['proyectos'] as $i => $o) if ($i !== $idx && ($o['slug'] ?? '') === $slug) $slug .= '-' . substr($p['id'], 0, 4);
                $p = array_merge($p, [
                    'nombre' => $nombre, 'slug' => $slug, 'ubicacion' => post('ubicacion', 160), 'tipo' => post('tipo', 120),
                    'estado' => in_array(post('estado'), ['Ejecutado', 'En desarrollo'], true) ? post('estado') : 'Ejecutado',
                    'cliente' => post('cliente', 160), 'anio' => post('anio', 20), 'descripcion' => post('descripcion', 6000),
                    'publicado' => !empty($_POST['publicado']),
                ]);
                foreach ((array) ($_POST['quitar_foto'] ?? []) as $q) {
                    $q = (string) $q;
                    if (in_array($q, $p['galeria'], true)) { delete_upload($q); $p['galeria'] = array_values(array_diff($p['galeria'], [$q])); if ($p['portada'] === $q) $p['portada'] = ''; }
                }
                if (!empty($_FILES['fotos']['name'][0])) {
                    foreach ($_FILES['fotos']['name'] as $i => $n) {
                        if (count($p['galeria']) >= 30) break;
                        $one = ['name' => $n, 'type' => $_FILES['fotos']['type'][$i], 'tmp_name' => $_FILES['fotos']['tmp_name'][$i], 'error' => $_FILES['fotos']['error'][$i], 'size' => $_FILES['fotos']['size'][$i]];
                        if ($one['error'] === UPLOAD_ERR_OK) $p['galeria'][] = store_image($one, $slug);
                    }
                }
                if (!empty($_POST['quitar_mapa'])) $p['poligono'] = [];
                if ($f = upload_field('kml')) $p['poligono'] = parse_kml_polygon((string) file_get_contents($f['tmp_name']));
                $portada = (string) ($_POST['portada'] ?? '');
                if ($portada !== '' && in_array($portada, $p['galeria'], true)) $p['portada'] = $portada;
                if ($p['portada'] === '' && $p['galeria']) $p['portada'] = $p['galeria'][0];
                if ($idx === null) $c['proyectos'][] = $p; else $c['proyectos'][$idx] = $p;
                $back = 's=proyectos&id=' . $p['id'];
                break;
            case 'borrar_proyecto':
                $id = (string) ($_POST['id'] ?? '');
                foreach ($c['proyectos'] as $i => $p) {
                    if (($p['id'] ?? '') !== $id) continue;
                    foreach ($p['galeria'] ?? [] as $g) delete_upload($g);
                    array_splice($c['proyectos'], $i, 1);
                    break;
                }
                $back = 's=proyectos';
                break;
            default:
                throw new RuntimeException('Acción desconocida.');
        }
        if (!save_content($c)) throw new RuntimeException('No se pudo guardar. Revise los permisos de escritura de la carpeta content/.');
        flash('ok', 'Cambios guardados.');
    } catch (RuntimeException $ex) {
        flash('err', $ex->getMessage());
    }
    go($back);
}

/* ---------- Exportar solicitudes ---------- */
$reqFile = RV_STORAGE . '/solicitudes.jsonl';
$requests = [];
if ($logged && is_file($reqFile)) {
    foreach (array_reverse(file($reqFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []) as $l) {
        $r = json_decode($l, true);
        if ($r) $requests[] = $r;
    }
}
if ($logged && ($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="solicitudes-revelco-' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Fecha', 'Referencia', 'Tipo', 'Nombre', 'Empresa', 'Correo', 'Teléfono', 'Servicio/Material', 'Cantidad', 'Lugar', 'Mensaje']);
    foreach ($requests as $r) fputcsv($o, [$r['fecha'] ?? '', $r['ref'] ?? '', $r['tipo'] ?? '', $r['nombre'] ?? '', $r['empresa'] ?? '', $r['correo'] ?? '', $r['telefono'] ?? '', $r['servicio'] ?? '', $r['cantidad'] ?? '', $r['lugar'] ?? '', $r['mensaje'] ?? '']);
    exit;
}

/* ---------- Vista ---------- */
$c = content();
$s = preg_replace('/[^a-z]/', '', (string) ($_GET['s'] ?? 'empresa'));
$csrf = csrf_token();
$flashes = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
$tabs = ['empresa' => 'Empresa', 'contacto' => 'Contacto', 'imagenes' => 'Imágenes', 'servicios' => 'Servicios', 'proyectos' => 'Proyectos', 'materiales' => 'Materiales', 'solicitudes' => 'Solicitudes'];
$hidden = '<input type="hidden" name="csrf" value="' . h($csrf) . '"><input type="hidden" name="s" value="' . h($s) . '">';
function thumb(string $path): string { $u = img($path); return $u ? '<img class="thumb" src="' . h($u) . '" alt="">' : '<span class="thumb thumb-empty">Sin foto</span>'; }
?>
<!doctype html>
<html lang="es-CO">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Administrador · Revelco S.A.S.</title>
  <link rel="icon" href="<?= h(url('favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= h(url('assets/css/admin.css')) ?>?v=<?= RV_VERSION ?>">
</head>
<body>
<?php if (!$logged): ?>
  <main class="login">
    <div class="login-box">
      <div class="brand"><?= RV_MARK ?><span>Revelco</span></div>
      <h1>Administrador de contenidos</h1>
<?php foreach ($flashes as [$t, $m]): ?><p class="flash flash-<?= h($t) ?>"><?= h($m) ?></p><?php endforeach; ?>
<?php if (!$configured): ?>
      <p class="flash flash-err">Falta configurar el acceso. Copie <code>config/revelco-sas-secrets.example.php</code> como <code>revelco-sas-secrets.php</code> y complete <code>ADMIN_USER</code> y <code>ADMIN_PASSWORD_HASH</code>.</p>
<?php else: ?>
      <form method="post" action="<?= h(url('admin/')) ?>">
        <input type="hidden" name="act" value="login"><input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <label>Usuario<input name="usuario" autocomplete="username" required></label>
        <label>Contraseña<input name="clave" type="password" autocomplete="current-password" required></label>
        <button class="btn" type="submit">Entrar</button>
      </form>
<?php endif; ?>
    </div>
  </main>
<?php else: ?>
  <header class="bar">
    <div class="brand"><?= RV_MARK ?><span>Revelco</span><small>Administrador</small></div>
    <nav class="tabs" aria-label="Secciones">
<?php foreach ($tabs as $k => $l): ?>
      <a href="?s=<?= $k ?>"<?= $s === $k ? ' aria-current="page"' : '' ?>><?= h($l) ?><?= $k === 'solicitudes' && $requests ? ' <b>' . count($requests) . '</b>' : '' ?></a>
<?php endforeach; ?>
    </nav>
    <div class="bar-end">
      <a href="<?= h(url()) ?>" target="_blank" rel="noopener">Ver sitio ↗</a>
      <form method="post" action="<?= h(url('admin/')) ?>"><input type="hidden" name="act" value="logout"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><button class="link" type="submit">Salir</button></form>
    </div>
  </header>
  <main class="main">
<?php foreach ($flashes as [$t, $m]): ?><p class="flash flash-<?= h($t) ?>" role="status"><?= h($m) ?></p><?php endforeach; ?>

<?php if ($s === 'empresa'): $e = $c['empresa']; ?>
    <h1>Empresa</h1>
    <p class="hint">Los campos vacíos no se muestran en el sitio. Publique misión, visión y trayectoria solo con información verificada.</p>
    <form method="post" class="card"><?= $hidden ?><input type="hidden" name="act" value="empresa">
      <div class="grid3">
        <label>Razón social<input name="nombre" value="<?= h($e['nombre'] ?? '') ?>"></label>
        <label>NIT<input name="nit" value="<?= h($e['nit'] ?? '') ?>"></label>
        <label>Dirección<input name="direccion" value="<?= h($e['direccion'] ?? '') ?>"></label>
        <label>Ciudad<input name="ciudad" value="<?= h($e['ciudad'] ?? '') ?>"></label>
        <label>Departamento<input name="region" value="<?= h($e['region'] ?? '') ?>"></label>
        <label>País<input name="pais" value="<?= h($e['pais'] ?? '') ?>"></label>
      </div>
      <label>Quiénes somos<textarea name="quienes_somos" rows="4"><?= h($e['quienes_somos'] ?? '') ?></textarea></label>
      <label>Nuestra trayectoria<textarea name="trayectoria" rows="3"><?= h($e['trayectoria'] ?? '') ?></textarea></label>
      <label>Filosofía empresarial<textarea name="filosofia" rows="3"><?= h($e['filosofia'] ?? '') ?></textarea></label>
      <div class="grid2">
        <label>Misión<textarea name="mision" rows="4"><?= h($e['mision'] ?? '') ?></textarea></label>
        <label>Visión<textarea name="vision" rows="4"><?= h($e['vision'] ?? '') ?></textarea></label>
      </div>
      <label>Capacidad técnica y operativa <small>(una por línea)</small><textarea name="capacidad" rows="4"><?= h(implode("\n", $e['capacidad'] ?? [])) ?></textarea></label>
      <fieldset><legend>Valores</legend>
<?php $vals = $e['valores'] ?? []; $vals[] = ['titulo' => '', 'texto' => '']; foreach ($vals as $v): ?>
        <div class="row2"><input name="valor_t[]" value="<?= h($v['titulo']) ?>" placeholder="Valor" aria-label="Valor"><input name="valor_d[]" value="<?= h($v['texto']) ?>" placeholder="Descripción corta" aria-label="Descripción del valor"></div>
<?php endforeach; ?>
        <p class="hint">Deje el nombre vacío para quitar un valor. La última fila sirve para agregar uno nuevo.</p>
      </fieldset>
      <button class="btn" type="submit">Guardar empresa</button>
    </form>

<?php elseif ($s === 'contacto'): $k = $c['contacto']; ?>
    <h1>Contacto</h1>
    <p class="hint">Los botones de WhatsApp, teléfono y correo aparecen en el sitio solo cuando el dato está completo.</p>
    <form method="post" class="card"><?= $hidden ?><input type="hidden" name="act" value="contacto">
      <div class="grid2">
        <label>Teléfono<input name="telefono" value="<?= h($k['telefono'] ?? '') ?>" placeholder="+57 300 000 0000"></label>
        <label>WhatsApp<input name="whatsapp" value="<?= h($k['whatsapp'] ?? '') ?>" placeholder="+57 300 000 0000"></label>
        <label>Correo público<input name="correo" type="email" value="<?= h($k['correo'] ?? '') ?>" placeholder="contacto@revelco.com.co"></label>
        <label>Horario de atención<input name="horario" value="<?= h($k['horario'] ?? '') ?>" placeholder="Lunes a viernes, 7:00 a. m. – 5:00 p. m."></label>
      </div>
      <button class="btn" type="submit">Guardar contacto</button>
    </form>

<?php elseif ($s === 'imagenes'): $slots = ['hero' => ['Portada', 'Panorámica horizontal de obra o planta, mínimo 2000 px de ancho.'], 'empresa' => ['Tarjeta «Experiencia y respaldo»', 'Horizontal. No repita una foto usada en otra sección.'], 'quick_proyectos' => ['Tarjeta «Nuestros proyectos»', 'Horizontal. No repita una foto usada en otra sección.'], 'empresa_foto' => ['Foto de la sección Empresa (opcional)', 'Equipo, maquinaria propia u oficina. Horizontal 4:3.'], 'materiales' => ['Materiales', 'Planta, frente de explotación o pilas de material. Muy horizontal.'], 'og' => ['Redes sociales', 'Imagen que aparece al compartir el enlace. 1200 × 630 px.']]; ?>
    <h1>Imágenes generales</h1>
    <p class="hint">Use fotografías reales de Revelco. Se convierten a WebP y se reducen a 2000 px automáticamente. Mientras no haya foto, el sitio muestra una ilustración técnica.</p>
    <div class="cards">
<?php foreach ($slots as $slot => [$label, $tip]): ?>
      <form method="post" enctype="multipart/form-data" class="card imgcard"><?= $hidden ?><input type="hidden" name="act" value="imagen"><input type="hidden" name="slot" value="<?= $slot ?>">
        <h2><?= h($label) ?></h2><?= thumb($c['imagenes'][$slot] ?? '') ?><p class="hint"><?= h($tip) ?></p>
        <input type="file" name="archivo" accept="image/jpeg,image/png,image/webp" aria-label="Archivo de <?= h($label) ?>">
        <div class="btns"><button class="btn" type="submit">Subir</button><?php if (!empty($c['imagenes'][$slot]) && strpos($c['imagenes'][$slot], 'uploads/') === 0): ?><button class="btn btn-quiet" type="submit" name="quitar" value="1">Quitar</button><?php endif; ?></div>
      </form>
<?php endforeach; ?>
    </div>

<?php elseif ($s === 'servicios'): ?>
    <h1>Servicios</h1>
    <div class="cards">
<?php foreach ($c['servicios'] as $sv): ?>
      <form method="post" enctype="multipart/form-data" class="card"><?= $hidden ?><input type="hidden" name="act" value="servicio"><input type="hidden" name="id" value="<?= h($sv['id']) ?>">
        <div class="svc-head"><?= thumb($sv['imagen'] ?? '') ?><label>Título<input name="titulo" value="<?= h($sv['titulo']) ?>" required></label></div>
        <label>Resumen (tarjeta)<textarea name="resumen" rows="2"><?= h($sv['resumen']) ?></textarea></label>
        <label>Descripción (ventana «Ampliar información»)<textarea name="descripcion" rows="4"><?= h($sv['descripcion']) ?></textarea></label>
        <label>Beneficios <small>(uno por línea)</small><textarea name="beneficios" rows="3"><?= h(implode("\n", $sv['beneficios'] ?? [])) ?></textarea></label>
        <label>Fotografía<input type="file" name="imagen" accept="image/jpeg,image/png,image/webp"></label>
<?php if (!empty($sv['imagen'])): ?><label class="check"><input type="checkbox" name="quitar_imagen" value="1"> Quitar la foto actual</label><?php endif; ?>
        <button class="btn" type="submit">Guardar servicio</button>
      </form>
<?php endforeach; ?>
    </div>

<?php elseif ($s === 'materiales'): $m = $c['materiales']; ?>
    <h1>Materiales</h1>
    <p class="hint">Liste solo los materiales que Revelco produce o comercializa realmente.</p>
    <form method="post" enctype="multipart/form-data" class="card"><?= $hidden ?><input type="hidden" name="act" value="materiales">
      <label>Presentación<textarea name="presentacion" rows="3"><?= h($m['presentacion'] ?? '') ?></textarea></label>
      <fieldset><legend>Materiales</legend>
<?php $items = $m['items'] ?? []; $items[] = ['nombre' => '', 'descripcion' => '', 'usos' => '']; foreach ($items as $it): ?>
        <div class="row3"><input name="m_nombre[]" value="<?= h($it['nombre']) ?>" placeholder="Material" aria-label="Material"><input name="m_desc[]" value="<?= h($it['descripcion'] ?? '') ?>" placeholder="Descripción" aria-label="Descripción"><input name="m_usos[]" value="<?= h($it['usos'] ?? '') ?>" placeholder="Aplicaciones" aria-label="Aplicaciones"></div>
<?php endforeach; ?>
        <p class="hint">Deje el nombre vacío para quitar un material. La última fila sirve para agregar uno nuevo.</p>
      </fieldset>
      <label>Aplicaciones generales <small>(una por línea)</small><textarea name="aplicaciones" rows="4"><?= h(implode("\n", $m['aplicaciones'] ?? [])) ?></textarea></label>
<?php $t = $m['titulo'] ?? []; ?>
      <fieldset><legend>Título minero</legend>
        <p class="hint">Publique solo datos que consten en el certificado del Registro Minero Nacional o en actos de la ANM. Deje el expediente vacío para ocultar el bloque.</p>
        <div class="grid2">
<?php foreach (['expediente' => 'Expediente', 'modalidad' => 'Modalidad', 'minerales' => 'Minerales', 'area' => 'Área', 'ubicacion' => 'Ubicación', 'etapa' => 'Etapa', 'vigencia' => 'Vigencia'] as $k2 => $l2): ?>
          <label><?= $l2 ?><input name="t_<?= $k2 ?>" value="<?= h($t[$k2] ?? '') ?>"></label>
<?php endforeach; ?>
        </div>
        <label>Nota<input name="t_nota" value="<?= h($t['nota'] ?? '') ?>"></label>
        <label>Polígono del título <small>(archivo KML de Google Earth)<?= !empty($t['poligono']) ? ' · cargado: ' . count($t['poligono']) . ' vértices' : '' ?></small><input type="file" name="t_kml" accept=".kml,application/vnd.google-earth.kml+xml"></label>
<?php if (!empty($t['poligono'])): ?><label class="check"><input type="checkbox" name="t_quitar_mapa" value="1"> Quitar el mapa</label><?php endif; ?>
      </fieldset>
      <button class="btn" type="submit">Guardar materiales</button>
    </form>

<?php elseif ($s === 'proyectos'):
    $editId = (string) ($_GET['id'] ?? '');
    $edit = null;
    foreach ($c['proyectos'] as $p) if (($p['id'] ?? '') === $editId) $edit = $p;
    $isNew = $editId === 'nuevo';
?>
    <h1>Proyectos</h1>
<?php if ($edit || $isNew): $p = $edit ?? ['id' => '', 'nombre' => '', 'slug' => '', 'ubicacion' => '', 'tipo' => '', 'estado' => 'Ejecutado', 'cliente' => '', 'anio' => '', 'descripcion' => '', 'publicado' => false, 'galeria' => [], 'portada' => '']; ?>
    <p><a href="?s=proyectos">← Todos los proyectos</a></p>
    <form method="post" enctype="multipart/form-data" class="card"><?= $hidden ?><input type="hidden" name="act" value="proyecto"><input type="hidden" name="id" value="<?= h($p['id']) ?>">
      <div class="grid2">
        <label>Nombre del proyecto<input name="nombre" value="<?= h($p['nombre']) ?>" required></label>
        <label>Dirección web <small>(se genera del nombre)</small><input name="slug" value="<?= h($p['slug']) ?>" placeholder="ej. via-puerto-lopez"></label>
        <label>Ubicación<input name="ubicacion" value="<?= h($p['ubicacion']) ?>" placeholder="Municipio, Meta"></label>
        <label>Tipo de proyecto<input name="tipo" value="<?= h($p['tipo']) ?>" placeholder="Obra civil, vía, edificación…" list="tipos"></label>
        <label>Estado<select name="estado"><?php foreach (['Ejecutado', 'En desarrollo'] as $st): ?><option<?= $p['estado'] === $st ? ' selected' : '' ?>><?= $st ?></option><?php endforeach; ?></select></label>
        <label>Cliente <small>(opcional)</small><input name="cliente" value="<?= h($p['cliente'] ?? '') ?>"></label>
        <label>Año <small>(opcional)</small><input name="anio" value="<?= h($p['anio'] ?? '') ?>"></label>
      </div>
      <datalist id="tipos"><?php foreach ($c['servicios'] as $sv): ?><option value="<?= h($sv['titulo']) ?>"><?php endforeach; ?></datalist>
      <label>Descripción<textarea name="descripcion" rows="6"><?= h($p['descripcion']) ?></textarea></label>
      <fieldset><legend>Galería <small>(hasta 30 fotos)</small></legend>
<?php if ($p['galeria']): ?>
        <div class="gal">
<?php foreach ($p['galeria'] as $g): ?>
          <figure><?= thumb($g) ?><label class="check"><input type="radio" name="portada" value="<?= h($g) ?>"<?= $p['portada'] === $g ? ' checked' : '' ?>> Portada</label><label class="check"><input type="checkbox" name="quitar_foto[]" value="<?= h($g) ?>"> Quitar</label></figure>
<?php endforeach; ?>
        </div>
<?php endif; ?>
        <label>Agregar fotos<input type="file" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple></label>
      </fieldset>
      <label>Ubicación en el mapa <small>(archivo KML de Google Earth)<?= !empty($p['poligono']) ? ' · cargado: ' . count($p['poligono']) . ' vértices' : '' ?></small><input type="file" name="kml" accept=".kml,application/vnd.google-earth.kml+xml"></label>
<?php if (!empty($p['poligono'])): ?><label class="check"><input type="checkbox" name="quitar_mapa" value="1"> Quitar el mapa</label><?php endif; ?>
      <label class="check"><input type="checkbox" name="publicado" value="1"<?= !empty($p['publicado']) ? ' checked' : '' ?>> Publicado en el sitio</label>
      <div class="btns"><button class="btn" type="submit">Guardar proyecto</button><?php if (!empty($p['publicado']) && $p['slug']): ?><a href="<?= h(url('proyectos/' . $p['slug'])) ?>" target="_blank" rel="noopener">Ver en el sitio ↗</a><?php endif; ?></div>
    </form>
<?php if ($edit): ?>
    <form method="post" class="danger" onsubmit="return confirm('¿Eliminar este proyecto y sus fotos? No se puede deshacer.');"><?= $hidden ?><input type="hidden" name="act" value="borrar_proyecto"><input type="hidden" name="id" value="<?= h($p['id']) ?>"><button class="btn btn-danger" type="submit">Eliminar proyecto</button></form>
<?php endif; ?>
<?php else: ?>
    <p><a class="btn" href="?s=proyectos&amp;id=nuevo">+ Nuevo proyecto</a></p>
<?php if (!$c['proyectos']): ?>
    <p class="empty">Aún no hay proyectos. Mientras tanto, el sitio muestra el mensaje «Estamos documentando nuestras obras».</p>
<?php else: ?>
    <table class="table"><thead><tr><th>Foto</th><th>Proyecto</th><th>Ubicación</th><th>Estado</th><th>Sitio</th></tr></thead><tbody>
<?php foreach ($c['proyectos'] as $p): ?>
      <tr><td><?= thumb($p['portada'] ?? '') ?></td><td><a href="?s=proyectos&amp;id=<?= h($p['id']) ?>"><?= h($p['nombre']) ?></a><br><small><?= h($p['tipo'] ?? '') ?></small></td><td><?= h($p['ubicacion'] ?? '') ?></td><td><?= h($p['estado'] ?? '') ?></td><td><?= !empty($p['publicado']) ? 'Publicado' : 'Borrador' ?></td></tr>
<?php endforeach; ?>
    </tbody></table>
<?php endif; ?>
<?php endif; ?>

<?php elseif ($s === 'solicitudes'): ?>
    <h1>Solicitudes recibidas</h1>
<?php if (!$requests): ?>
    <p class="empty">Todavía no hay solicitudes. Aquí aparecerán los mensajes de contacto y las cotizaciones de materiales.</p>
<?php else: ?>
    <p><a class="btn" href="?s=solicitudes&amp;export=csv">Descargar CSV</a></p>
    <table class="table"><thead><tr><th>Fecha</th><th>Tipo</th><th>Persona</th><th>Servicio / material</th><th>Mensaje</th></tr></thead><tbody>
<?php foreach (array_slice($requests, 0, 300) as $r): ?>
      <tr><td><?= h(date('Y-m-d H:i', strtotime((string) ($r['fecha'] ?? 'now')))) ?><br><small><?= h($r['ref'] ?? '') ?></small></td><td><?= ($r['tipo'] ?? '') === 'cotizacion' ? 'Cotización' : 'Contacto' ?></td><td><?= h($r['nombre'] ?? '') ?><?= !empty($r['empresa']) ? '<br><small>' . h($r['empresa']) . '</small>' : '' ?><br><a href="mailto:<?= h($r['correo'] ?? '') ?>"><?= h($r['correo'] ?? '') ?></a><br><a href="<?= h(tel_link((string) ($r['telefono'] ?? ''))) ?>"><?= h($r['telefono'] ?? '') ?></a></td><td><?= h($r['servicio'] ?? '') ?><?= !empty($r['cantidad']) ? '<br><small>' . h($r['cantidad']) . ' m³</small>' : '' ?><?= !empty($r['lugar']) ? '<br><small>' . h($r['lugar']) . '</small>' : '' ?></td><td class="msg"><?= nl2br(h($r['mensaje'] ?? '')) ?></td></tr>
<?php endforeach; ?>
    </tbody></table>
<?php endif; ?>
<?php endif; ?>
  </main>
<?php endif; ?>
</body>
</html>
