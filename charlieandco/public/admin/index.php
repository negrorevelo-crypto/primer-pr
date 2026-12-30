<?php
declare(strict_types=1);

/*
 * Charlie & Co. · administración de la tienda.
 * Productos de precio fijo y piezas por peso, categorías, temporada de Navidad y pedidos.
 * Acceso: usuario y clave. La clave inicial viene de ../config-admin.php (solo en el servidor);
 * al entrar por primera vez se pide cambiarla y la nueva queda guardada en la base de datos.
 */

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, private');

session_name('charlie_admin');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);

require_once dirname(__DIR__) . '/catalogo-lib.php';

const RAIZ = __DIR__ . '/..';
const IMAGENES_NAVIDAD = 'Images/productos-navidad/RESPONSIVE/768';

function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf()) . '">';
}

function aviso(string $texto, string $tipo = 'ok'): void
{
    $_SESSION['aviso'] = [$tipo, $texto];
}

function ir(string $vista = 'productos', array $extra = []): void
{
    $ancla = isset($extra['#']) ? '#' . $extra['#'] : '';
    unset($extra['#']);
    header('Location: ?' . http_build_query(['ver' => $vista] + $extra) . $ancla, true, 303);
    exit;
}

function numero_post(string $clave): ?float
{
    $valor = str_replace([' ', '$'], '', (string)($_POST[$clave] ?? ''));
    if ($valor === '') {
        return null;
    }
    // Acepta 1.250 (miles con punto) y 12,5 (decimales con coma).
    if (preg_match('/^\d{1,3}(\.\d{3})+$/', $valor)) {
        $valor = str_replace('.', '', $valor);
    }
    $valor = str_replace(',', '.', $valor);
    return is_numeric($valor) ? (float)$valor : null;
}

function texto_post(string $clave, int $max): string
{
    $valor = trim(preg_replace('/\s+/u', ' ', (string)($_POST[$clave] ?? '')) ?? '');
    return mb_substr($valor, 0, $max, 'UTF-8');
}

/** Como texto_post, pero respeta los saltos de línea (una línea por grupo de ingredientes). */
function texto_lineas_post(string $clave, int $max): string
{
    $lineas = preg_split('/\R/u', (string)($_POST[$clave] ?? '')) ?: [];
    $lineas = array_filter(array_map(static fn($l) => trim(preg_replace('/[ \t]+/u', ' ', $l) ?? ''), $lineas), static fn($l) => $l !== '');
    return mb_substr(implode("\n", $lineas), 0, $max, 'UTF-8');
}

/** Datos listos para cargar un producto nuevo desde «Piezas por peso» (?ver=piezas&plantilla=...). */
const PLANTILLAS_PIEZAS = [
    'queso' => [
        'nombre' => 'Queso de cabeza artesanal',
        'precio_gramo' => 500,
        'orden' => 4,
        'imagen' => '/' . IMAGENES_NAVIDAD . '/queso-cabeza-artesanal-charlie-co.webp',
        'descripcion' => 'Para la mesa de Navidad. Queso de cabeza artesanal de cerdo criollo criado en pastoreo, curado con especias y finas hierbas; el precio depende del peso de cada paquete.',
        'ingredientes' => "Proteína: cabeza de cerdo de raza criolla (casco de mula), criado en pastoreo (no estabulado).\nCurado: especias naturales (pimienta en grano, nuez moscada y semillas de comino), finas hierbas (tomillo, laurel, romero y orégano), sal marina y azúcar morena.",
    ],
];

/** Lista de pesos escrita a mano: «305, 369» o uno por línea; acepta «1.250» y «1250 g». */
function leer_pesos(string $texto): array
{
    $pesos = [];
    foreach (preg_split('/[\n,;]+/', $texto) as $parte) {
        $parte = strtolower(trim($parte));
        if ($parte === '') {
            continue;
        }
        $parte = preg_replace('/\s*(g|gr|grs|gramos)\.?$/', '', $parte);
        $parte = str_replace([' ', '.'], '', $parte);
        if (!ctype_digit($parte) || (int)$parte < 1 || (int)$parte > 50000) {
            throw new RuntimeException('Revisa los pesos: escribe solo números en gramos, por ejemplo 305 o 1.250.');
        }
        $pesos[] = (int)$parte;
    }
    if (!$pesos) {
        throw new RuntimeException('Escribe al menos un peso en gramos.');
    }
    if (count($pesos) > 60) {
        throw new RuntimeException('Agrega máximo 60 piezas a la vez.');
    }
    return $pesos;
}

/** Guarda la foto subida como WebP liviano (máximo 1200 px) en /uploads. */
function guardar_imagen(string $campo): ?string
{
    if (!isset($_FILES[$campo]) || $_FILES[$campo]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $archivo = $_FILES[$campo];
    if ($archivo['error'] !== UPLOAD_ERR_OK || $archivo['size'] < 1 || $archivo['size'] > 12 * 1024 * 1024 || !is_uploaded_file($archivo['tmp_name'])) {
        throw new RuntimeException('La foto debe pesar menos de 12 MB.');
    }
    $info = @getimagesize($archivo['tmp_name']);
    $tipos = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!is_array($info) || !isset($tipos[$info[2]])) {
        throw new RuntimeException('Usa una foto JPG, PNG o WebP.');
    }
    $directorio = RAIZ . '/uploads';
    if (!is_dir($directorio) || !is_writable($directorio)) {
        throw new RuntimeException('La carpeta uploads no permite guardar fotos.');
    }
    $nombre = 'producto_' . bin2hex(random_bytes(12)) . '.webp';
    $origen = function_exists('imagewebp') ? @$tipos[$info[2]]($archivo['tmp_name']) : false;
    if ($origen === false) {
        // Sin GD: se guarda la foto tal como llegó.
        $extension = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]];
        $nombre = 'producto_' . bin2hex(random_bytes(12)) . '.' . $extension;
        if (!move_uploaded_file($archivo['tmp_name'], $directorio . '/' . $nombre)) {
            throw new RuntimeException('No fue posible guardar la foto.');
        }
        return '/uploads/' . $nombre;
    }
    [$ancho, $alto] = [imagesx($origen), imagesy($origen)];
    $escala = min(1, 1200 / max($ancho, $alto));
    $nuevoAncho = max(1, (int)round($ancho * $escala));
    $nuevoAlto = max(1, (int)round($alto * $escala));
    $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
    imagealphablending($lienzo, false);
    imagesavealpha($lienzo, true);
    imagefill($lienzo, 0, 0, imagecolorallocatealpha($lienzo, 255, 255, 255, 127));
    imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);
    $ok = imagewebp($lienzo, $directorio . '/' . $nombre, 82);
    imagedestroy($origen);
    imagedestroy($lienzo);
    if (!$ok) {
        throw new RuntimeException('No fue posible guardar la foto.');
    }
    return '/uploads/' . $nombre;
}

/** Fotos ya disponibles en el sitio para escoger sin volver a subirlas. */
function imagenes_disponibles(): array
{
    $lista = [];
    foreach (glob(RAIZ . '/' . IMAGENES_NAVIDAD . '/*.webp') ?: [] as $ruta) {
        $lista['/' . IMAGENES_NAVIDAD . '/' . basename($ruta)] = 'Navidad · ' . str_replace(['-charlie-co', '-'], ['', ' '], basename($ruta, '.webp'));
    }
    $subidas = glob(RAIZ . '/uploads/producto_*.{webp,png,jpg,jpeg}', GLOB_BRACE) ?: [];
    usort($subidas, static fn($a, $b) => filemtime($b) <=> filemtime($a));
    foreach (array_slice($subidas, 0, 40) as $ruta) {
        $lista['/uploads/' . basename($ruta)] = 'Subida · ' . date('d/m/Y', (int)filemtime($ruta)) . ' · ' . substr(basename($ruta), 9, 8);
    }
    return $lista;
}

function imagen_elegida(?string $actual): string
{
    $subida = guardar_imagen('foto');
    if ($subida !== null) {
        return $subida;
    }
    $elegida = (string)($_POST['imagen_existente'] ?? '');
    if ($elegida !== '' && array_key_exists($elegida, imagenes_disponibles())) {
        return $elegida;
    }
    return (string)$actual;
}

function url_imagen(?string $ruta): string
{
    $ruta = (string)$ruta;
    if ($ruta === '' || preg_match('#^(https?:)?//#i', $ruta)) {
        return '../Images/logo300.png';
    }
    return '..' . (str_starts_with($ruta, '/') ? '' : '/') . $ruta;
}

function categorias(PDO $pdo): array
{
    $lista = CH_CATEGORIAS_BASE;
    foreach ($pdo->query("SELECT DISTINCT categoria FROM productos WHERE categoria IS NOT NULL AND categoria <> ''") as $fila) {
        $lista[] = (string)$fila['categoria'];
    }
    return array_values(array_unique($lista));
}

function categoria_post(): string
{
    $nueva = texto_post('categoria_nueva', 60);
    return $nueva !== '' ? $nueva : texto_post('categoria', 60);
}

/* ---------- Acceso ---------- */

function credenciales(PDO $pdo): array
{
    $ajustes = ch_ajustes($pdo);
    if (!empty($ajustes['admin_clave_hash']) && !empty($ajustes['admin_usuario'])) {
        return ['usuario' => $ajustes['admin_usuario'], 'hash' => $ajustes['admin_clave_hash'], 'inicial' => false];
    }
    $archivo = RAIZ . '/config-admin.php';
    $config = is_file($archivo) ? require $archivo : [];
    if (!is_array($config) || empty($config['usuario']) || empty($config['clave_hash'])) {
        return [];
    }
    return ['usuario' => (string)$config['usuario'], 'hash' => (string)$config['clave_hash'], 'inicial' => true];
}

function ip_cliente(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'desconocida'), 0, 45);
}

function bloqueado(PDO $pdo): bool
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS admin_intentos (ip VARCHAR(45) NOT NULL PRIMARY KEY, intentos INT NOT NULL DEFAULT 0, ultimo DATETIME NOT NULL) DEFAULT CHARSET=utf8mb4');
    $fila = $pdo->prepare('SELECT intentos, ultimo FROM admin_intentos WHERE ip = ?');
    $fila->execute([ip_cliente()]);
    $dato = $fila->fetch();
    return $dato && (int)$dato['intentos'] >= 6 && strtotime((string)$dato['ultimo']) > time() - 15 * 60;
}

function registrar_intento(PDO $pdo, bool $exito): void
{
    if ($exito) {
        $pdo->prepare('DELETE FROM admin_intentos WHERE ip = ?')->execute([ip_cliente()]);
        return;
    }
    $pdo->prepare('INSERT INTO admin_intentos (ip, intentos, ultimo) VALUES (?, 1, NOW()) ON DUPLICATE KEY UPDATE intentos = IF(ultimo < NOW() - INTERVAL 15 MINUTE, 1, intentos + 1), ultimo = NOW()')->execute([ip_cliente()]);
}

try {
    $pdo = ch_db();
} catch (Throwable $e) {
    error_log('Administración: ' . $e->getMessage());
    http_response_code(500);
    exit('No fue posible conectar con la base de datos. Inténtalo de nuevo en unos minutos.');
}

$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);
$vista = (string)($_GET['ver'] ?? 'productos');
$metodoPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($metodoPost && !hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) {
    aviso('La página llevaba mucho tiempo abierta. Inténtalo de nuevo.', 'error');
    ir($vista);
}

if ($vista === 'salir') {
    $_SESSION = [];
    session_regenerate_id(true);
    ir('entrar');
}

$credenciales = credenciales($pdo);
$autenticado = !empty($_SESSION['admin']) && !empty($credenciales) && hash_equals((string)$_SESSION['admin'], hash('sha256', $credenciales['hash']));

if (!$autenticado) {
    $error = '';
    if ($metodoPost && ($_POST['accion'] ?? '') === 'entrar') {
        if (bloqueado($pdo)) {
            $error = 'Demasiados intentos. Espera 15 minutos e inténtalo de nuevo.';
        } elseif ($credenciales && hash_equals(mb_strtolower($credenciales['usuario']), mb_strtolower(texto_post('usuario', 60))) && password_verify((string)($_POST['clave'] ?? ''), $credenciales['hash'])) {
            registrar_intento($pdo, true);
            session_regenerate_id(true);
            $_SESSION['admin'] = hash('sha256', $credenciales['hash']);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            ir($credenciales['inicial'] ? 'clave' : 'productos');
        } else {
            registrar_intento($pdo, false);
            usleep(700000);
            $error = $credenciales ? 'El usuario o la clave no coinciden.' : 'Falta el archivo de acceso (config-admin.php) en el servidor.';
        }
    }
    pagina_inicio('Entrar');
    ?>
    <main class="entrar">
      <form method="post" class="tarjeta" action="?ver=entrar">
        <img src="../Images/charliandcologosmall.png" alt="" width="64" height="64">
        <h1>Administración</h1>
        <p class="suave">Charlie &amp; Co.</p>
        <?php if ($error): ?><p class="aviso error" role="alert"><?= h($error) ?></p><?php endif; ?>
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="entrar">
        <label>Usuario<input name="usuario" autocomplete="username" required maxlength="60" autofocus></label>
        <label>Clave<input name="clave" type="password" autocomplete="current-password" required maxlength="200"></label>
        <button class="boton">Entrar</button>
      </form>
    </main>
    <?php
    pagina_fin();
    exit;
}

/* ---------- Acciones ---------- */

if ($metodoPost) {
    $accion = (string)($_POST['accion'] ?? '');
    $ajustes = ch_ajustes($pdo);
    $redondeo = (int)$ajustes['redondeo'];
    try {
        switch ($accion) {
            case 'cambiar_clave':
                $usuario = texto_post('usuario', 60);
                $clave = (string)($_POST['clave'] ?? '');
                if ($usuario === '' || mb_strlen($clave) < 10 || $clave !== (string)($_POST['clave2'] ?? '')) {
                    throw new RuntimeException('Escribe un usuario y una clave de al menos 10 caracteres, igual en los dos campos.');
                }
                $hash = password_hash($clave, PASSWORD_DEFAULT);
                ch_guardar_ajuste($pdo, 'admin_usuario', $usuario);
                ch_guardar_ajuste($pdo, 'admin_clave_hash', $hash);
                $_SESSION['admin'] = hash('sha256', $hash);
                aviso('Listo. Desde ahora entras con tu nueva clave.');
                ir('productos');

            case 'guardar':
                $id = (int)($_POST['id'] ?? 0);
                $actual = null;
                if ($id > 0) {
                    $consulta = $pdo->prepare('SELECT * FROM productos WHERE id = ?');
                    $consulta->execute([$id]);
                    $actual = $consulta->fetch() ?: null;
                    if (!$actual) {
                        throw new RuntimeException('Ese producto ya no existe.');
                    }
                }
                $nombre = texto_post('nombre', 100);
                if ($nombre === '') {
                    throw new RuntimeException('Escribe el nombre del producto.');
                }
                $tipo = ($_POST['tipo_precio'] ?? 'fijo') === 'peso' ? 'peso' : 'fijo';
                $precioGramo = null;
                $peso = null;
                if ($tipo === 'peso') {
                    $precioGramo = numero_post('precio_gramo');
                    $peso = (int)round((float)numero_post('peso_gramos'));
                    if ($precioGramo === null || $precioGramo <= 0 || $peso < 1) {
                        throw new RuntimeException('Para un producto por peso escribe el precio por gramo y el peso en gramos.');
                    }
                    $precio = ch_precio_pieza($precioGramo, $peso, $redondeo);
                } else {
                    $precio = numero_post('precio');
                    if ($precio === null || $precio < 0) {
                        throw new RuntimeException('Escribe el precio del producto (0 si aún no lo tiene).');
                    }
                }
                $datos = [
                    $nombre, $precio, imagen_elegida($actual['imagen'] ?? ''), categoria_post(), texto_post('descripcion', 400), texto_lineas_post('ingredientes', 1000),
                    $tipo, $precioGramo, $peso, isset($_POST['activo']) ? 1 : 0, isset($_POST['vendido']) ? 1 : 0, (int)($_POST['orden'] ?? 0),
                ];
                if ($actual) {
                    $pdo->prepare('UPDATE productos SET nombre=?, precio=?, imagen=?, categoria=?, descripcion=?, ingredientes=?, tipo_precio=?, precio_gramo=?, peso_gramos=?, activo=?, vendido=?, orden=? WHERE id=?')->execute([...$datos, $id]);
                    // En los productos por peso, foto, categoría, descripción e ingredientes valen para todas las piezas del mismo nombre.
                    $hermanas = 0;
                    if ($tipo === 'peso' && ($actual['tipo_precio'] ?? '') === 'peso') {
                        $grupo = $pdo->prepare("UPDATE productos SET nombre=?, imagen=?, categoria=?, descripcion=?, ingredientes=? WHERE tipo_precio='peso' AND nombre=? AND id<>?");
                        $grupo->execute([$nombre, $datos[2], $datos[3], $datos[4], $datos[5], $actual['nombre'], $id]);
                        $hermanas = $grupo->rowCount();
                    }
                    aviso($hermanas > 0 ? 'Producto actualizado, también en sus otras ' . $hermanas . ' piezas.' : 'Producto actualizado.');
                } else {
                    $pdo->prepare('INSERT INTO productos (nombre, precio, imagen, categoria, descripcion, ingredientes, tipo_precio, precio_gramo, peso_gramos, activo, vendido, orden) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')->execute($datos);
                    aviso('Producto creado.');
                }
                ir('productos');

            case 'piezas':
                $nombre = texto_post('nombre', 100);
                $precioGramo = numero_post('precio_gramo');
                $pesos = leer_pesos((string)($_POST['pesos'] ?? ''));
                if ($nombre === '' || $precioGramo === null || $precioGramo <= 0) {
                    throw new RuntimeException('Escribe el nombre y el precio por gramo.');
                }
                $imagen = imagen_elegida('');
                $insertar = $pdo->prepare("INSERT INTO productos (nombre, precio, imagen, categoria, descripcion, ingredientes, tipo_precio, precio_gramo, peso_gramos, activo, vendido, orden) VALUES (?,?,?,?,?,?,'peso',?,?,?,0,?)");
                foreach ($pesos as $peso) {
                    $insertar->execute([$nombre, ch_precio_pieza($precioGramo, $peso, $redondeo), $imagen, categoria_post(), texto_post('descripcion', 400), texto_lineas_post('ingredientes', 1000) ?: null, $precioGramo, $peso, isset($_POST['activo']) ? 1 : 0, (int)($_POST['orden'] ?? 0)]);
                }
                aviso(count($pesos) === 1 ? 'Se agregó 1 pieza.' : 'Se agregaron ' . count($pesos) . ' piezas.');
                ir('productos');

            case 'precio_grupo':
                $nombre = texto_post('nombre', 100);
                $precioGramo = numero_post('precio_gramo');
                if ($nombre === '' || $precioGramo === null || $precioGramo <= 0) {
                    throw new RuntimeException('Escribe un precio por gramo válido.');
                }
                $piezas = $pdo->prepare("SELECT id, peso_gramos FROM productos WHERE tipo_precio = 'peso' AND nombre = ? AND vendido = 0");
                $piezas->execute([$nombre]);
                $actualizar = $pdo->prepare('UPDATE productos SET precio_gramo = ?, precio = ? WHERE id = ?');
                $total = 0;
                foreach ($piezas as $pieza) {
                    $actualizar->execute([$precioGramo, ch_precio_pieza($precioGramo, (int)$pieza['peso_gramos'], $redondeo), $pieza['id']]);
                    $total++;
                }
                aviso("Nuevo precio aplicado a $total piezas disponibles de $nombre.");
                ir('productos');

            case 'estado':
                $id = (int)($_POST['id'] ?? 0);
                $campo = ($_POST['campo'] ?? '') === 'vendido' ? 'vendido' : 'activo';
                $valor = ($_POST['valor'] ?? '') === '1' ? 1 : 0;
                $pdo->prepare("UPDATE productos SET $campo = ? WHERE id = ?")->execute([$valor, $id]);
                aviso($campo === 'vendido' ? ($valor ? 'Pieza marcada como vendida.' : 'La pieza volvió a la tienda.') : ($valor ? 'El producto se ve en la tienda.' : 'El producto quedó oculto.'));
                ir('productos');

            case 'pedido_estado':
                $id = (int)($_POST['id'] ?? 0);
                $estado = (string)($_POST['estado'] ?? '');
                if (!isset(CH_ESTADOS[$estado])) {
                    throw new RuntimeException('Elige un estado válido.');
                }
                if (!ch_cambiar_estado($pdo, $id, $estado, texto_post('nota_cliente', 300))) {
                    throw new RuntimeException('Ese pedido ya no existe.');
                }
                aviso(ch_codigo_pedido($id) . ': ' . CH_ESTADOS[$estado] . '. Ahora toca «Avisar por WhatsApp» para contarle al cliente.');
                header('Location: ?' . http_build_query(['ver' => 'pedidos', 'filtro' => (string)($_POST['filtro'] ?? 'pendientes')]) . '#p' . $id, true, 303);
                exit;

            case 'avisar':
                // Abre WhatsApp (en otra pestaña) con el mensaje del estado ya escrito y anota que se avisó.
                $q = $pdo->prepare('SELECT * FROM pedidos WHERE id = ?');
                $q->execute([(int)($_POST['id'] ?? 0)]);
                $pedido = $q->fetch();
                if (!$pedido) {
                    throw new RuntimeException('Ese pedido ya no existe.');
                }
                $pdo->prepare('UPDATE pedidos SET avisado_estado = estado WHERE id = ?')->execute([(int)$pedido['id']]);
                header('Location: ' . ch_enlace_aviso($pedido), true, 303);
                exit;

            case 'eliminar':
                $pdo->prepare('DELETE FROM productos WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
                aviso('Producto eliminado.');
                ir('productos');

            case 'ajustes':
                $hasta = (string)($_POST['navidad_hasta'] ?? '');
                if ($hasta !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
                    throw new RuntimeException('Revisa la fecha.');
                }
                $nuevoRedondeo = in_array((string)($_POST['redondeo'] ?? ''), ['0', '100', '1000'], true) ? (string)$_POST['redondeo'] : '100';
                ch_guardar_ajuste($pdo, 'navidad_hasta', $hasta);
                ch_guardar_ajuste($pdo, 'redondeo', $nuevoRedondeo);
                foreach (['categoria_navidad', 'categoria_fuera_temporada'] as $clave) {
                    $valor = texto_post($clave, 60);
                    if ($valor !== '') {
                        ch_guardar_ajuste($pdo, $clave, $valor);
                    }
                }
                if ($nuevoRedondeo !== (string)$redondeo) {
                    $piezas = $pdo->query("SELECT id, precio_gramo, peso_gramos FROM productos WHERE tipo_precio = 'peso' AND vendido = 0")->fetchAll();
                    $actualizar = $pdo->prepare('UPDATE productos SET precio = ? WHERE id = ?');
                    foreach ($piezas as $pieza) {
                        $actualizar->execute([ch_precio_pieza((float)$pieza['precio_gramo'], (int)$pieza['peso_gramos'], (int)$nuevoRedondeo), $pieza['id']]);
                    }
                }
                aviso('Ajustes guardados.');
                ir('ajustes');

            case 'aviso_whatsapp':
                $numero = preg_replace('/\D/', '', (string)($_POST['aviso_numero'] ?? '')) ?? '';
                if ($numero !== '' && (strlen($numero) < 10 || strlen($numero) > 13)) {
                    throw new RuntimeException('Escribe tu celular completo, por ejemplo 316 831 8098.');
                }
                ch_guardar_ajuste($pdo, 'aviso_numero', $numero);
                $clave = trim((string)($_POST['aviso_clave'] ?? ''));
                if ($clave !== '') {
                    ch_guardar_ajuste($pdo, 'aviso_clave', substr(preg_replace('/[^A-Za-z0-9_-]/', '', $clave) ?? '', 0, 40));
                }
                ch_guardar_ajuste($pdo, 'aviso_activo', isset($_POST['aviso_activo']) ? '1' : '0');
                if (isset($_POST['probar'])) {
                    [$ok, $detalle] = ch_aviso_whatsapp(ch_ajustes($pdo), "Prueba de Charlie & Co.: así te llegará el aviso de cada pedido nuevo.\nVer: " . ch_url_sitio() . '/admin/?ver=pedidos');
                    aviso($ok ? 'Guardado. Te mandamos un mensaje de prueba: revisa tu WhatsApp (puede tardar un par de minutos).' : 'Guardado, pero la prueba no salió. ' . $detalle, $ok ? 'ok' : 'error');
                } else {
                    aviso('Aviso por WhatsApp guardado.');
                }
                ir('ajustes', ['#' => 'aviso']);

            case 'aviso_telegram':
                $token = trim((string)($_POST['telegram_token'] ?? ''));
                $guardado = ch_ajustes($pdo);
                if ($token !== '') {
                    if (!preg_match('/^\d{5,15}:[A-Za-z0-9_-]{30,60}$/', $token)) {
                        throw new RuntimeException('Ese no parece un token de Telegram. Debe verse así: 123456789:AAH… (cópialo completo desde @BotFather).');
                    }
                    if ($token !== ($guardado['telegram_token'] ?? '')) {
                        ch_guardar_ajuste($pdo, 'telegram_token', $token);
                        ch_guardar_ajuste($pdo, 'telegram_chat', '');
                        ch_guardar_ajuste($pdo, 'telegram_nombre', '');
                    }
                }
                ch_guardar_ajuste($pdo, 'telegram_activo', isset($_POST['telegram_activo']) ? '1' : '0');
                if (isset($_POST['quitar'])) {
                    foreach (['telegram_token', 'telegram_chat', 'telegram_nombre', 'telegram_activo'] as $clave) {
                        ch_guardar_ajuste($pdo, $clave, '');
                    }
                    aviso('Se desconectó Telegram.');
                    ir('ajustes', ['#' => 'aviso']);
                }
                $ajustesTg = ch_ajustes($pdo);
                if (($ajustesTg['telegram_token'] ?? '') === '') {
                    throw new RuntimeException('Pega el token de tu bot (te lo da @BotFather).');
                }
                if (isset($_POST['probar'])) {
                    if (($ajustesTg['telegram_chat'] ?? '') === '') {
                        [$chat, $nombre] = ch_telegram_buscar_chat($ajustesTg['telegram_token']);
                        if ($chat === null) {
                            throw new RuntimeException(str_starts_with($nombre, 'El token') ? $nombre : 'Token guardado, pero falta un paso: ' . $nombre);
                        }
                        ch_guardar_ajuste($pdo, 'telegram_chat', $chat);
                        ch_guardar_ajuste($pdo, 'telegram_nombre', $nombre);
                        $ajustesTg = ch_ajustes($pdo);
                    }
                    [$ok, $detalle] = ch_aviso_telegram($ajustesTg, "Prueba de Charlie & Co.: así te llegará el aviso de cada pedido nuevo.", ch_url_sitio() . '/admin/?ver=pedidos');
                    aviso($ok ? 'Conectado. Te mandamos un mensaje de prueba a Telegram.' . (($ajustesTg['telegram_activo'] ?? '') === '1' ? '' : ' Marca «Avisarme por Telegram» para que lleguen los pedidos.') : 'No salió la prueba. ' . $detalle, $ok ? 'ok' : 'error');
                } else {
                    aviso('Aviso por Telegram guardado.');
                }
                ir('ajustes', ['#' => 'aviso']);

            case 'cargar_navidad':
                $existe = $pdo->prepare('SELECT COUNT(*) FROM productos WHERE categoria = ?');
                $existe->execute([$ajustes['categoria_navidad']]);
                if ((int)$existe->fetchColumn() > 0) {
                    throw new RuntimeException('Los productos de Navidad ya están cargados.');
                }
                $cat = $ajustes['categoria_navidad'];
                $img = static fn(string $nombre): string => '/' . IMAGENES_NAVIDAD . '/' . $nombre . '-charlie-co.webp';
                $insertar = $pdo->prepare("INSERT INTO productos (nombre, precio, imagen, categoria, descripcion, tipo_precio, precio_gramo, peso_gramos, activo, vendido, orden) VALUES (?,?,?,?,?,?,?,?,?,0,?)");
                $insertar->execute(['Set de regalo', 0, $img('set-mermeladas'), $cat, 'Mermeladas + Charlie Churry. Mora, fresa y maracuyá con Charlie Churry, en caja de regalo con moño, listos para regalar.', 'fijo', null, null, 0, 1]);
                foreach ([305, 369, 332, 384] as $peso) {
                    $insertar->execute(['Costilla ahumada', ch_precio_pieza(100, $peso, $redondeo), $img('costilla-ahumada'), $cat, 'Una cena navideña con carácter. Costilla ahumada empacada al vacío; el precio depende del peso de cada paquete.', 'peso', 100, $peso, 1, 3]);
                }
                foreach ([120, 135, 110, 123] as $peso) {
                    $insertar->execute(['Jamón Sellano ahumado', ch_precio_pieza(90, $peso, $redondeo), $img('jamon-sellano-gourmet'), $cat, 'Para compartir en Navidad. Jamón Sellano curado en salmuera y frío, empacado al vacío; el precio depende del peso de cada paquete.', 'peso', 90, $peso, 1, 2]);
                }
                aviso('Productos de Navidad cargados: 4 costillas, 4 jamones y el set de regalo (oculto hasta que le pongas precio).');
                ir('productos');
        }
    } catch (RuntimeException $e) {
        aviso($e->getMessage(), 'error');
        $volver = in_array($accion, ['guardar'], true) && !empty($_POST['id']) ? ['id' => (int)$_POST['id']] : [];
        if (in_array($accion, ['aviso_whatsapp', 'aviso_telegram'], true)) {
            $volver = ['#' => 'aviso'];
        }
        ir(match ($accion) { 'pedido_estado', 'avisar' => 'pedidos', 'piezas' => 'piezas', 'guardar' => (empty($_POST['id']) ? 'nuevo' : 'editar'), 'ajustes', 'aviso_whatsapp', 'aviso_telegram' => 'ajustes', 'cambiar_clave' => 'clave', default => 'productos' }, $volver);
    } catch (Throwable $e) {
        error_log('Administración: ' . $e->getMessage());
        aviso('No fue posible guardar los cambios. Inténtalo de nuevo.', 'error');
        ir('productos');
    }
}

/* ---------- Vistas ---------- */

$ajustes = ch_ajustes($pdo);
$navidadActiva = ch_es_navidad($ajustes);

function pagina_inicio(string $titulo): void
{
    ?><!doctype html>
<html lang="es-CO">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= h($titulo) ?> · Administración Charlie &amp; Co.</title>
  <link rel="icon" href="../Images/favicon.png" type="image/png">
  <link rel="stylesheet" href="admin.css?v=20261218c">
</head>
<body>
<?php
}

function pagina_fin(): void
{
    echo '<script src="admin.js?v=20261218" defer></script></body></html>';
}

function menu(string $vista): void
{
    $items = ['productos' => 'Productos', 'pedidos' => 'Pedidos', 'ajustes' => 'Temporada y ajustes'];
    ?>
    <header class="barra">
      <a class="marca" href="?ver=productos"><img src="../Images/charliandcologosmall.png" alt="" width="36" height="36"><span>Charlie <em>&amp;</em> Co.</span></a>
      <nav aria-label="Administración">
        <?php foreach ($items as $clave => $texto): ?>
          <a href="?ver=<?= h($clave) ?>"<?= $vista === $clave || ($clave === 'productos' && in_array($vista, ['nuevo', 'piezas', 'editar'], true)) ? ' aria-current="page"' : '' ?>><?= h($texto) ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="barra-fin"><a href="../" target="_blank" rel="noopener">Ver tienda</a><a href="?ver=salir">Salir</a></div>
    </header>
    <?php
}

function selector_categoria(PDO $pdo, string $actual): void
{
    ?>
    <div class="dos">
      <label>Categoría
        <select name="categoria">
          <?php foreach (categorias($pdo) as $categoria): ?>
            <option<?= $categoria === $actual ? ' selected' : '' ?>><?= h($categoria) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>O crea una nueva <span class="suave">(opcional)</span><input name="categoria_nueva" maxlength="60" placeholder="Ej. Ancheta"></label>
    </div>
    <?php
}

function campo_ingredientes(string $valor): void
{
    ?>
    <label>Ingredientes <span class="suave">(opcional; se ven en la tienda al tocar «Ingredientes»)</span><textarea name="ingredientes" maxlength="1000" rows="4" placeholder="Proteína: …&#10;Curado: …"><?= h($valor) ?></textarea></label>
    <p class="ayuda">Una línea por grupo. Lo que va antes de los dos puntos sale en negrita. Si lo dejas vacío, la tienda usa los ingredientes de siempre (mermeladas, salsas y caldos).</p>
    <?php
}

function selector_imagen(?string $actual): void
{
    ?>
    <fieldset class="foto">
      <legend>Foto</legend>
      <div class="foto-fila">
        <img src="<?= h(url_imagen($actual)) ?>" alt="" width="96" height="96" data-vista-foto>
        <div>
          <label>Subir una foto nueva <span class="suave">(JPG, PNG o WebP; se aligera sola)</span><input type="file" name="foto" accept="image/jpeg,image/png,image/webp" data-subir-foto></label>
          <label>O usa una que ya está en el sitio
            <select name="imagen_existente" data-elegir-foto>
              <option value="">— Dejar la actual —</option>
              <?php foreach (imagenes_disponibles() as $ruta => $texto): ?>
                <option value="<?= h($ruta) ?>" data-url="<?= h(url_imagen($ruta)) ?>"<?= $ruta === $actual ? ' selected' : '' ?>><?= h($texto) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
      </div>
    </fieldset>
    <?php
}

$tituloVista = ['productos' => 'Productos', 'nuevo' => 'Nuevo producto', 'piezas' => 'Piezas por peso', 'editar' => 'Editar producto', 'pedidos' => 'Pedidos', 'ajustes' => 'Temporada y ajustes', 'clave' => 'Tu clave'][$vista] ?? 'Productos';
pagina_inicio($tituloVista);
menu($vista);
echo '<main class="contenido">';
if ($aviso) {
    echo '<p class="aviso ' . h($aviso[0]) . '" role="' . ($aviso[0] === 'error' ? 'alert' : 'status') . '">' . h($aviso[1]) . '</p>';
}
if ($credenciales['inicial'] && $vista !== 'clave') {
    echo '<p class="aviso error">Estás entrando con la clave inicial. <a href="?ver=clave">Cámbiala ahora</a>.</p>';
}

if ($vista === 'clave'):
    ?>
    <h1>Tu usuario y tu clave</h1>
    <p class="suave">Elige una clave que solo tú sepas, de al menos 10 caracteres. Guárdala en un lugar seguro.</p>
    <form method="post" class="tarjeta formulario estrecho">
      <?= campo_csrf() ?><input type="hidden" name="accion" value="cambiar_clave">
      <label>Usuario<input name="usuario" value="<?= h($credenciales['usuario']) ?>" autocomplete="username" required maxlength="60"></label>
      <label>Clave nueva<input name="clave" type="password" autocomplete="new-password" required minlength="10" maxlength="200"></label>
      <label>Repite la clave nueva<input name="clave2" type="password" autocomplete="new-password" required minlength="10" maxlength="200"></label>
      <button class="boton">Guardar clave</button>
    </form>
    <?php

elseif ($vista === 'nuevo' || $vista === 'editar'):
    $p = ['id' => 0, 'nombre' => '', 'precio' => '', 'imagen' => '', 'categoria' => 'Otros', 'descripcion' => '', 'ingredientes' => '', 'tipo_precio' => 'fijo', 'precio_gramo' => '', 'peso_gramos' => '', 'activo' => 1, 'vendido' => 0, 'orden' => 0];
    if ($vista === 'editar') {
        $consulta = $pdo->prepare('SELECT * FROM productos WHERE id = ?');
        $consulta->execute([(int)($_GET['id'] ?? 0)]);
        $p = $consulta->fetch() ?: null;
        if (!$p) {
            echo '<p class="aviso error">Ese producto ya no existe.</p><p><a href="?ver=productos">Volver a productos</a></p></main>';
            pagina_fin();
            exit;
        }
    }
    $porPeso = $p['tipo_precio'] === 'peso';
    ?>
    <p class="migas"><a href="?ver=productos">Productos</a> / <?= $vista === 'nuevo' ? 'Nuevo' : h($p['nombre']) ?></p>
    <h1><?= $vista === 'nuevo' ? 'Nuevo producto' : 'Editar producto' ?></h1>
    <form method="post" enctype="multipart/form-data" class="tarjeta formulario" data-calculo data-redondeo="<?= h($ajustes['redondeo']) ?>">
      <?= campo_csrf() ?><input type="hidden" name="accion" value="guardar"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
      <label>Nombre<input name="nombre" value="<?= h($p['nombre']) ?>" required maxlength="100" placeholder="Ej. Mermelada de mora 250cc"></label>
      <p class="ayuda">En los productos de precio fijo, si el nombre termina en el tamaño (250cc, 1Lt) la tienda los agrupa y muestra los tamaños para escoger.</p>
      <?php selector_categoria($pdo, (string)$p['categoria']); ?>
      <label>Descripción corta <span class="suave">(opcional)</span><textarea name="descripcion" maxlength="400" rows="2"><?= h($p['descripcion']) ?></textarea></label>
      <?php campo_ingredientes((string)($p['ingredientes'] ?? '')); ?>
      <?php if ($porPeso): ?><p class="ayuda">Foto, categoría, descripción e ingredientes se cambian también en las demás piezas de «<?= h($p['nombre']) ?>».</p><?php endif; ?>
      <fieldset class="tipo">
        <legend>¿Cómo se cobra?</legend>
        <label class="opcion"><input type="radio" name="tipo_precio" value="fijo"<?= $porPeso ? '' : ' checked' ?> data-tipo> Precio fijo</label>
        <label class="opcion"><input type="radio" name="tipo_precio" value="peso"<?= $porPeso ? ' checked' : '' ?> data-tipo> Por peso (pieza única)</label>
      </fieldset>
      <div data-solo="fijo"><label>Precio<input name="precio" inputmode="decimal" value="<?= $porPeso ? '' : h((string)(float)$p['precio']) ?>" placeholder="Ej. 25000"></label></div>
      <div class="tres" data-solo="peso">
        <label>Precio por gramo<input name="precio_gramo" inputmode="decimal" value="<?= h($p['precio_gramo'] === null ? '' : (string)(float)$p['precio_gramo']) ?>" placeholder="Ej. 100" data-precio-gramo></label>
        <label>Peso de la pieza (g)<input name="peso_gramos" inputmode="numeric" value="<?= h((string)$p['peso_gramos']) ?>" placeholder="Ej. 305" data-peso></label>
        <p class="resultado">Precio final<strong data-resultado>—</strong></p>
      </div>
      <?php selector_imagen($p['imagen']); ?>
      <div class="dos">
        <label>Orden en la tienda <span class="suave">(menor sale primero)</span><input name="orden" type="number" value="<?= (int)$p['orden'] ?>" min="-999" max="999"></label>
        <div class="checks">
          <label class="opcion"><input type="checkbox" name="activo" value="1"<?= (int)$p['activo'] ? ' checked' : '' ?>> Visible en la tienda</label>
          <label class="opcion" data-solo="peso"><input type="checkbox" name="vendido" value="1"<?= (int)$p['vendido'] ? ' checked' : '' ?>> Ya se vendió</label>
        </div>
      </div>
      <div class="acciones"><button class="boton">Guardar</button><a class="boton boton-claro" href="?ver=productos">Cancelar</a></div>
    </form>
    <?php

elseif ($vista === 'piezas'):
    $plantilla = PLANTILLAS_PIEZAS[(string)($_GET['plantilla'] ?? '')] ?? ['nombre' => '', 'precio_gramo' => '', 'orden' => 0, 'imagen' => '', 'descripcion' => '', 'ingredientes' => ''];
    ?>
    <p class="migas"><a href="?ver=productos">Productos</a> / Piezas por peso</p>
    <h1>Agregar piezas por peso</h1>
    <p class="suave">Para jamones, costillas, quesos y todo lo que se vende por peso. Cada peso es una pieza única: cuando alguien la compra, sale sola de la tienda.</p>
    <form method="post" enctype="multipart/form-data" class="tarjeta formulario" data-calculo data-redondeo="<?= h($ajustes['redondeo']) ?>">
      <?= campo_csrf() ?><input type="hidden" name="accion" value="piezas">
      <label>Nombre del producto<input name="nombre" required maxlength="100" placeholder="Ej. Costilla ahumada" list="nombres-peso" value="<?= h($plantilla['nombre']) ?>"></label>
      <datalist id="nombres-peso"><?php foreach ($pdo->query("SELECT DISTINCT nombre FROM productos WHERE tipo_precio = 'peso'") as $fila): ?><option value="<?= h($fila['nombre']) ?>"></option><?php endforeach; ?></datalist>
      <?php selector_categoria($pdo, (string)$ajustes['categoria_navidad']); ?>
      <label>Descripción corta <span class="suave">(opcional)</span><textarea name="descripcion" maxlength="400" rows="2"><?= h($plantilla['descripcion']) ?></textarea></label>
      <?php campo_ingredientes($plantilla['ingredientes']); ?>
      <label>Precio por gramo<input name="precio_gramo" inputmode="decimal" required placeholder="Ej. 100" data-precio-gramo value="<?= h((string)$plantilla['precio_gramo']) ?>"></label>
      <label>Pesos en gramos <span class="suave">(uno por línea o separados por comas)</span><textarea name="pesos" rows="5" required placeholder="305&#10;369&#10;332&#10;384" data-pesos></textarea></label>
      <div class="vista-previa" data-vista-previa hidden><p class="suave">Así quedarán los precios:</p><table><thead><tr><th>Peso</th><th>Precio</th></tr></thead><tbody></tbody></table></div>
      <?php selector_imagen($plantilla['imagen']); ?>
      <div class="dos">
        <label>Orden en la tienda<input name="orden" type="number" value="<?= (int)$plantilla['orden'] ?>" min="-999" max="999"></label>
        <div class="checks"><label class="opcion"><input type="checkbox" name="activo" value="1" checked> Visible en la tienda</label></div>
      </div>
      <div class="acciones"><button class="boton">Agregar piezas</button><a class="boton boton-claro" href="?ver=productos">Cancelar</a></div>
    </form>
    <?php

elseif ($vista === 'pedidos'):
    $filtros = [
        'pendientes' => ['Pendientes', "estado NOT IN ('entregado', 'cancelado')"],
        'entregados' => ['Entregados', "estado = 'entregado'"],
        'cancelados' => ['Cancelados', "estado = 'cancelado'"],
        'todos' => ['Todos', '1 = 1'],
    ];
    $filtro = isset($filtros[$_GET['filtro'] ?? '']) ? (string)$_GET['filtro'] : 'pendientes';
    $conteo = [];
    foreach ($filtros as $clave => [, $condicion]) {
        $conteo[$clave] = (int)$pdo->query("SELECT COUNT(*) FROM pedidos WHERE $condicion")->fetchColumn();
    }
    $pedidos = $pdo->query('SELECT * FROM pedidos WHERE ' . $filtros[$filtro][1] . ' ORDER BY fecha DESC, id DESC LIMIT 200')->fetchAll();
    ?>
    <div class="cabeza"><h1>Pedidos</h1><a class="enlace" href="../pedido/" target="_blank" rel="noopener">Ver la página «Consulta tu pedido»</a></div>
    <p class="suave">Cambia el estado de cada pedido y luego toca «Avisar por WhatsApp»: se abre el chat del cliente con el mensaje ya escrito, solo le das enviar. El cliente también puede ver cómo va en la página «Consulta tu pedido» con su número y su WhatsApp.</p>
    <nav class="filtros" aria-label="Filtrar pedidos">
      <?php foreach ($filtros as $clave => [$texto]): ?>
        <a href="?ver=pedidos&amp;filtro=<?= h($clave) ?>"<?= $clave === $filtro ? ' aria-current="page"' : '' ?>><?= h($texto) ?> <span><?= $conteo[$clave] ?></span></a>
      <?php endforeach; ?>
    </nav>
    <?php if (!$pedidos): ?><p class="tarjeta"><?= $filtro === 'pendientes' ? 'No hay pedidos pendientes. ¡Todo al día!' : 'No hay pedidos aquí.' ?></p><?php endif; ?>
    <div class="pedidos">
      <?php foreach ($pedidos as $pedido):
          $id = (int)$pedido['id'];
          $estado = isset(CH_ESTADOS[$pedido['estado'] ?? '']) ? (string)$pedido['estado'] : 'recibido';
          $pedido['estado'] = $estado;
          $avisado = ($pedido['avisado_estado'] ?? '') === $estado;
          $numero = ch_telefono_whatsapp((string)$pedido['telefono']); ?>
        <article class="tarjeta pedido estado-<?= h($estado) ?>" id="p<?= $id ?>">
          <header>
            <div><span class="codigo"><?= h(ch_codigo_pedido($id)) ?></span> <strong><?= h($pedido['nombre']) ?></strong></div>
            <time><?= h(date('d/m/Y g:i a', strtotime((string)$pedido['fecha']))) ?></time>
          </header>
          <p class="detalle"><?= nl2br(h($pedido['detalle'])) ?></p>
          <p class="pedido-total"><span class="total"><?= h(ch_formato_pesos((float)$pedido['total'])) ?></span><?php if ($numero): ?> <a class="enlace" href="https://wa.me/<?= h($numero) ?>" target="_blank" rel="noopener">Chat · <?= h($pedido['telefono']) ?></a><?php endif; ?></p>
          <form method="post" class="cambio-estado">
            <?= campo_csrf() ?><input type="hidden" name="accion" value="pedido_estado"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="filtro" value="<?= h($filtro) ?>">
            <label>Estado
              <select name="estado">
                <?php foreach (CH_ESTADOS as $clave => $texto): ?><option value="<?= h($clave) ?>"<?= $clave === $estado ? ' selected' : '' ?>><?= h($texto) ?></option><?php endforeach; ?>
              </select>
            </label>
            <label>Nota para el cliente <span class="suave">(opcional; sale en el mensaje y en su página)</span>
              <input name="nota_cliente" maxlength="300" value="<?= h($pedido['nota_cliente'] ?? '') ?>" placeholder="Ej. Llega hoy entre 2 y 4 p. m. Envío: $8.000">
            </label>
            <button class="boton boton-chico boton-claro">Guardar estado</button>
          </form>
          <footer>
            <span class="estado-pedido"><?= h(CH_ESTADOS[$estado]) ?><?= $avisado ? ' · <span class="avisado">cliente avisado ✓</span>' : '' ?></span>
            <?php if ($numero): ?>
              <form method="post" target="_blank" data-avisar>
                <?= campo_csrf() ?><input type="hidden" name="accion" value="avisar"><input type="hidden" name="id" value="<?= $id ?>">
                <button class="boton boton-chico<?= $avisado ? ' boton-claro' : ' boton-whatsapp' ?>"><?= $avisado ? 'Avisar otra vez' : 'Avisar por WhatsApp' ?></button>
              </form>
            <?php endif; ?>
          </footer>
          <details class="mensaje"><summary>Ver el mensaje que se enviará</summary><p><?= nl2br(h(ch_mensaje_estado($pedido))) ?></p></details>
        </article>
      <?php endforeach; ?>
    </div>
    <?php

elseif ($vista === 'ajustes'):
    ?>
    <h1>Temporada y ajustes</h1>
    <form method="post" class="tarjeta formulario estrecho">
      <?= campo_csrf() ?><input type="hidden" name="accion" value="ajustes">
      <h2>Navidad</h2>
      <p class="suave">Hasta esta fecha la tienda muestra la portada de Navidad y la categoría «<?= h($ajustes['categoria_navidad']) ?>». Después vuelve la portada de siempre y esos productos siguen a la venta con el otro nombre.</p>
      <p class="estado-temporada <?= $navidadActiva ? 'si' : 'no' ?>"><?= $navidadActiva ? 'La Navidad se está mostrando ahora.' : 'La Navidad no se está mostrando.' ?></p>
      <label>Mostrar Navidad hasta el<input type="date" name="navidad_hasta" value="<?= h($ajustes['navidad_hasta']) ?>"></label>
      <div class="dos">
        <label>Nombre de la categoría en Navidad<input name="categoria_navidad" maxlength="60" value="<?= h($ajustes['categoria_navidad']) ?>"></label>
        <label>Nombre después de Navidad<input name="categoria_fuera_temporada" maxlength="60" value="<?= h($ajustes['categoria_fuera_temporada']) ?>"></label>
      </div>
      <h2>Productos por peso</h2>
      <label>Redondeo del precio
        <select name="redondeo">
          <?php foreach (['0' => 'Exacto (sin redondear)', '100' => 'A la centena más cercana ($12.150 → $12.200)', '1000' => 'Al mil más cercano ($12.150 → $12.000)'] as $valor => $texto): ?>
            <option value="<?= h($valor) ?>"<?= (string)$ajustes['redondeo'] === $valor ? ' selected' : '' ?>><?= h($texto) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <p class="ayuda">Si lo cambias, se recalculan los precios de todas las piezas que no se han vendido.</p>
      <div class="acciones"><button class="boton">Guardar ajustes</button><a class="boton boton-claro" href="?ver=clave">Cambiar mi clave</a></div>
    </form>

    <section class="tarjeta formulario estrecho" id="aviso">
      <h2>Aviso de pedidos nuevos</h2>
      <p class="suave">Cada vez que entra un pedido en la tienda te llega un mensaje con el número del pedido, lo que pidieron y el enlace para abrirlo aquí. Puedes recibirlo por Telegram, por WhatsApp o por los dos.</p>
      <?php $tgListo = ch_telegram_listo($ajustes); $waListo = ch_whatsapp_listo($ajustes); ?>
      <p class="estado-temporada <?= $tgListo || $waListo ? 'si' : 'no' ?>"><?= $tgListo && $waListo ? 'Encendido por Telegram y WhatsApp.' : ($tgListo ? 'Encendido por Telegram.' : ($waListo ? 'Encendido por WhatsApp.' : 'El aviso está apagado.')) ?></p>

      <form method="post" class="canal">
        <?= campo_csrf() ?><input type="hidden" name="accion" value="aviso_telegram">
        <h3>Telegram <span class="suave">· gratis, recomendado</span></h3>
        <?php $tgConectado = ($ajustes['telegram_chat'] ?? '') !== ''; ?>
        <?php if ($tgConectado): ?>
          <p class="conectado">Conectado<?= ($ajustes['telegram_nombre'] ?? '') !== '' ? ' con ' . h($ajustes['telegram_nombre']) : '' ?>.</p>
        <?php endif; ?>
        <details class="pasos-callmebot"<?= ($ajustes['telegram_token'] ?? '') === '' ? ' open' : '' ?>>
          <summary>Cómo crear tu bot (se hace una sola vez)</summary>
          <ol>
            <li>En Telegram busca <strong>@BotFather</strong> (tiene la palomita azul) y mándale <strong>/newbot</strong>.</li>
            <li>Te pide un nombre (por ejemplo <em>Pedidos Charlie</em>) y luego un usuario que termine en <em>bot</em> (por ejemplo <em>pedidos_charlie_bot</em>).</li>
            <li>Te responde con un <strong>token</strong> largo, parecido a <em>123456789:AAH…</em>. Cópialo y pégalo abajo.</li>
            <li>Toca el enlace <em>t.me/…</em> de tu bot nuevo y dale <strong>Iniciar</strong>.</li>
            <li>Vuelve aquí y toca <strong>Conectar y enviar prueba</strong>.</li>
          </ol>
        </details>
        <label>Token del bot<input name="telegram_token" maxlength="80" autocomplete="off" spellcheck="false" placeholder="<?= ($ajustes['telegram_token'] ?? '') !== '' ? 'Guardado (pega uno nuevo solo si cambia)' : '123456789:AAH…' ?>"></label>
        <label class="opcion"><input type="checkbox" name="telegram_activo" value="1"<?= ($ajustes['telegram_activo'] ?? '') === '1' || ($ajustes['telegram_token'] ?? '') === '' ? ' checked' : '' ?>> Avisarme por Telegram</label>
        <div class="acciones">
          <button class="boton" name="probar" value="1"><?= $tgConectado ? 'Enviar prueba' : 'Conectar y enviar prueba' ?></button>
          <button class="boton boton-claro">Solo guardar</button>
          <?php if (($ajustes['telegram_token'] ?? '') !== ''): ?><button class="enlace" name="quitar" value="1">Desconectar</button><?php endif; ?>
        </div>
      </form>

      <form method="post" class="canal">
        <?= campo_csrf() ?><input type="hidden" name="accion" value="aviso_whatsapp">
        <h3>WhatsApp <span class="suave">· con CallMeBot</span></h3>
        <p class="ayuda">CallMeBot es gratis, pero a veces no recibe números nuevos («the bot is currently full»). Si te pasa, usa Telegram y vuelve a intentar aquí en unos días.</p>
        <details class="pasos-callmebot"<?= ($ajustes['aviso_clave'] ?? '') === '' ? '' : '' ?>>
          <summary>Cómo sacar la clave</summary>
          <ol>
            <li>Abre <a href="https://www.callmebot.com/blog/free-api-whatsapp-messages/" target="_blank" rel="noopener">la página de CallMeBot para WhatsApp</a> y guarda en tus contactos el número que aparece ahí.</li>
            <li>Desde tu WhatsApp mándale a ese contacto este mensaje: <strong>I allow callmebot to send me messages</strong></li>
            <li>Te responde con tu clave (<em>apikey</em>), un número de unas 6 o 7 cifras. Escríbela abajo.</li>
          </ol>
        </details>
        <div class="dos">
          <label>Tu celular<input name="aviso_numero" inputmode="tel" maxlength="20" value="<?= h($ajustes['aviso_numero'] ?? '') ?>" placeholder="316 831 8098"></label>
          <label>Clave de CallMeBot<input name="aviso_clave" maxlength="40" autocomplete="off" placeholder="<?= ($ajustes['aviso_clave'] ?? '') !== '' ? 'Guardada (escribe solo si cambia)' : 'Ej. 1234567' ?>"></label>
        </div>
        <label class="opcion"><input type="checkbox" name="aviso_activo" value="1"<?= ($ajustes['aviso_activo'] ?? '') === '1' ? ' checked' : '' ?>> Avisarme por WhatsApp</label>
        <div class="acciones"><button class="boton" name="probar" value="1">Guardar y enviar prueba</button><button class="boton boton-claro">Solo guardar</button></div>
      </form>
    </section>
    <?php

else:
    $productos = $pdo->query('SELECT * FROM productos ORDER BY orden ASC, nombre ASC, peso_gramos ASC')->fetchAll();
    $porCategoria = [];
    foreach ($productos as $p) {
        $porCategoria[(string)($p['categoria'] ?: 'Sin categoría')][] = $p;
    }
    $ordenCategorias = array_flip(categorias($pdo));
    uksort($porCategoria, static fn($a, $b) => ($ordenCategorias[$a] ?? 99) <=> ($ordenCategorias[$b] ?? 99) ?: strcmp($a, $b));
    $hayNavidad = isset($porCategoria[$ajustes['categoria_navidad']]);
    ?>
    <div class="cabeza">
      <h1>Productos</h1>
      <div class="acciones"><a class="boton" href="?ver=nuevo">+ Producto de precio fijo</a><a class="boton boton-claro" href="?ver=piezas">+ Piezas por peso</a></div>
    </div>
    <?php if (!$hayNavidad): ?>
      <form method="post" class="tarjeta destacado">
        <?= campo_csrf() ?><input type="hidden" name="accion" value="cargar_navidad">
        <div><h2>Productos de Navidad</h2><p>Carga en un clic las 4 costillas ahumadas ($100 el gramo), los 4 jamones ($90 el gramo) y el set de regalo, con sus fotos. Después puedes cambiar lo que quieras.</p></div>
        <button class="boton">Cargar productos de Navidad</button>
      </form>
    <?php endif; ?>
    <?php
    $hayQueso = (bool)array_filter($productos, static fn($p) => stripos((string)$p['nombre'], 'queso de cabeza') !== false);
    if ($hayNavidad && !$hayQueso): ?>
      <div class="tarjeta destacado">
        <div><h2>Nuevo: queso de cabeza</h2><p>Ya está listo con foto, descripción, ingredientes y precio de $500 el gramo. Solo falta escribir el peso de cada paquete.</p></div>
        <a class="boton" href="?ver=piezas&amp;plantilla=queso">Agregar queso de cabeza</a>
      </div>
    <?php endif; ?>
    <?php if (!$productos): ?><p class="tarjeta">Aún no hay productos.</p><?php endif; ?>
    <?php foreach ($porCategoria as $categoria => $lista):
        $grupos = [];
        foreach ($lista as $p) {
            $grupos[$p['tipo_precio'] === 'peso' ? 'peso:' . $p['nombre'] : 'fijo:' . $p['id']][] = $p;
        } ?>
      <section class="categoria">
        <h2><?= h($categoria) ?><?php if ($categoria === $ajustes['categoria_navidad']): ?> <span class="etiqueta"><?= $navidadActiva ? 'Navidad activa' : 'se ve como «' . h($ajustes['categoria_fuera_temporada']) . '»' ?></span><?php endif; ?></h2>
        <div class="lista">
        <?php foreach ($grupos as $clave => $items):
            $primero = $items[0];
            if (str_starts_with($clave, 'peso:')):
                $disponibles = count(array_filter($items, static fn($i) => !(int)$i['vendido'])); ?>
            <article class="tarjeta grupo">
              <img src="<?= h(url_imagen($primero['imagen'])) ?>" alt="" width="72" height="72" loading="lazy">
              <div class="grupo-cuerpo">
                <h3><?= h($primero['nombre']) ?></h3>
                <p class="suave">Por peso · <?= $disponibles ?> de <?= count($items) ?> piezas disponibles</p>
                <form method="post" class="en-linea">
                  <?= campo_csrf() ?><input type="hidden" name="accion" value="precio_grupo"><input type="hidden" name="nombre" value="<?= h($primero['nombre']) ?>">
                  <label>Precio por gramo <input name="precio_gramo" inputmode="decimal" value="<?= h((string)(float)$primero['precio_gramo']) ?>" size="6"></label>
                  <button class="boton boton-chico boton-claro">Aplicar a las disponibles</button>
                </form>
                <ul class="piezas">
                  <?php foreach ($items as $pieza): ?>
                    <li class="<?= (int)$pieza['vendido'] ? 'vendida' : ((int)$pieza['activo'] ? '' : 'oculta') ?>">
                      <span class="peso"><?= h(ch_formato_gramos((int)$pieza['peso_gramos'])) ?></span>
                      <span class="precio"><?= h(ch_formato_pesos((float)$pieza['precio'])) ?></span>
                      <span class="estado"><?= (int)$pieza['vendido'] ? 'Vendida' : ((int)$pieza['activo'] ? 'En la tienda' : 'Oculta') ?></span>
                      <span class="botones">
                        <form method="post"><?= campo_csrf() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int)$pieza['id'] ?>"><input type="hidden" name="campo" value="vendido"><input type="hidden" name="valor" value="<?= (int)$pieza['vendido'] ? '0' : '1' ?>"><button class="enlace"><?= (int)$pieza['vendido'] ? 'Volver a la tienda' : 'Marcar vendida' ?></button></form>
                        <a class="enlace" href="?ver=editar&amp;id=<?= (int)$pieza['id'] ?>">Editar</a>
                        <form method="post" data-confirmar="¿Eliminar la pieza de <?= h(ch_formato_gramos((int)$pieza['peso_gramos'])) ?>?"><?= campo_csrf() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int)$pieza['id'] ?>"><button class="enlace peligro">Eliminar</button></form>
                      </span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            </article>
            <?php else:
                $sinPrecio = (float)$primero['precio'] <= 0; ?>
            <article class="tarjeta producto<?= (int)$primero['activo'] ? '' : ' oculto' ?>">
              <img src="<?= h(url_imagen($primero['imagen'])) ?>" alt="" width="72" height="72" loading="lazy">
              <div class="grupo-cuerpo">
                <h3><?= h($primero['nombre']) ?></h3>
                <p class="suave"><?= $sinPrecio ? '<b class="falta">Sin precio: no se muestra en la tienda</b>' : h(ch_formato_pesos((float)$primero['precio'])) ?> · <?= (int)$primero['activo'] ? 'Visible' : 'Oculto' ?></p>
              </div>
              <div class="botones">
                <a class="boton boton-chico" href="?ver=editar&amp;id=<?= (int)$primero['id'] ?>">Editar</a>
                <form method="post"><?= campo_csrf() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int)$primero['id'] ?>"><input type="hidden" name="campo" value="activo"><input type="hidden" name="valor" value="<?= (int)$primero['activo'] ? '0' : '1' ?>"><button class="boton boton-chico boton-claro"><?= (int)$primero['activo'] ? 'Ocultar' : 'Mostrar' ?></button></form>
                <form method="post" data-confirmar="¿Eliminar «<?= h($primero['nombre']) ?>»? Esto no se puede deshacer."><?= campo_csrf() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int)$primero['id'] ?>"><button class="enlace peligro">Eliminar</button></form>
              </div>
            </article>
            <?php endif;
        endforeach; ?>
        </div>
      </section>
    <?php endforeach;
endif;

echo '</main>';
pagina_fin();
