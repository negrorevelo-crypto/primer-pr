<?php
declare(strict_types=1);

/*
 * Charlie & Co. · catálogo compartido por la tienda, los pedidos y el administrador.
 * La conexión ($conexion, PDO MySQL) viene de conexion.php, que vive solo en el servidor.
 * La primera vez que corre agrega a la tabla «productos» las columnas nuevas y crea «ajustes».
 * Si más adelante se suma una columna (como «ingredientes», 8-dic-2026), se agrega sola en la siguiente visita.
 */

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

const CH_CATEGORIAS_BASE = ['Navideño Gourmet', 'Mermeladas', 'Charlie Churry', 'Salsas', 'Caldos', 'Zumos', 'Gourmet', 'Otros'];
const CH_AJUSTES_INICIALES = [
    'redondeo' => '100',                 // 0 = exacto, 100 = a la centena, 1000 = al mil
    'navidad_hasta' => '2027-01-06',     // último día en que se ve la decoración de Navidad
    'categoria_navidad' => 'Navideño Gourmet',
    'categoria_fuera_temporada' => 'Gourmet',
];

function ch_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    require __DIR__ . '/conexion.php';
    if (!isset($conexion) || !$conexion instanceof PDO) {
        throw new RuntimeException('No hay conexión a la base de datos.');
    }
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo = $conexion;
    ch_asegurar_esquema($pdo);
    return $pdo;
}

function ch_asegurar_esquema(PDO $pdo): void
{
    $columnas = [];
    foreach ($pdo->query('SHOW COLUMNS FROM productos') as $fila) {
        $columnas[strtolower((string)$fila['Field'])] = true;
    }
    $nuevas = [
        'categoria' => "ALTER TABLE productos ADD COLUMN categoria VARCHAR(60) NULL",
        'descripcion' => "ALTER TABLE productos ADD COLUMN descripcion VARCHAR(400) NULL",
        'ingredientes' => "ALTER TABLE productos ADD COLUMN ingredientes VARCHAR(1000) NULL",
        'tipo_precio' => "ALTER TABLE productos ADD COLUMN tipo_precio VARCHAR(10) NOT NULL DEFAULT 'fijo'",
        'precio_gramo' => "ALTER TABLE productos ADD COLUMN precio_gramo DECIMAL(10,2) NULL",
        'peso_gramos' => "ALTER TABLE productos ADD COLUMN peso_gramos INT NULL",
        'activo' => "ALTER TABLE productos ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1",
        'vendido' => "ALTER TABLE productos ADD COLUMN vendido TINYINT(1) NOT NULL DEFAULT 0",
        'orden' => "ALTER TABLE productos ADD COLUMN orden INT NOT NULL DEFAULT 0",
    ];
    foreach ($nuevas as $nombre => $sql) {
        if (!isset($columnas[$nombre])) {
            $pdo->exec($sql);
        }
    }
    if (!isset($columnas['categoria'])) {
        // Primera vez: los productos que ya existían reciben la categoría que la tienda deducía de su nombre.
        $reglas = [
            'Mermeladas' => ['%mermelada%'],
            'Charlie Churry' => ['%churry%', '%chimichurri%'],
            'Caldos' => ['%caldo%'],
            'Salsas' => ['%salsa%', '%mignon%', '%bbq%'],
            'Zumos' => ['%limon%', '%limón%', '%zumo%'],
        ];
        $asignar = $pdo->prepare("UPDATE productos SET categoria = ? WHERE (categoria IS NULL OR categoria = '') AND LOWER(nombre) LIKE ?");
        foreach ($reglas as $categoria => $patrones) {
            foreach ($patrones as $patron) {
                $asignar->execute([$categoria, $patron]);
            }
        }
        $pdo->exec("UPDATE productos SET categoria = 'Otros' WHERE categoria IS NULL OR categoria = ''");
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS ajustes (clave VARCHAR(60) NOT NULL PRIMARY KEY, valor VARCHAR(255) NOT NULL) DEFAULT CHARSET=utf8mb4');
    $insertar = $pdo->prepare('INSERT IGNORE INTO ajustes (clave, valor) VALUES (?, ?)');
    foreach (CH_AJUSTES_INICIALES as $clave => $valor) {
        $insertar->execute([$clave, $valor]);
    }
    ch_asegurar_pedidos($pdo);
}

/* ---------- Pedidos: número, estado e historial (etapa 1 de WhatsApp, 18-dic-2026) ---------- */

/** Estados del pedido, en el orden en que avanza. «cancelado» queda por fuera de la línea. */
const CH_ESTADOS = [
    'recibido' => 'Recibido',
    'confirmado' => 'Confirmado',
    'preparacion' => 'En preparación',
    'en_camino' => 'En camino',
    'entregado' => 'Entregado',
    'cancelado' => 'Cancelado',
];
const CH_ESQUEMA_PEDIDOS = '1';

/** Agrega a «pedidos» las columnas de estado y crea las tablas de historial y de consultas. Corre una sola vez. */
function ch_asegurar_pedidos(PDO $pdo): void
{
    $hecho = $pdo->query("SELECT valor FROM ajustes WHERE clave = 'esquema_pedidos'")->fetchColumn();
    if ($hecho === CH_ESQUEMA_PEDIDOS) {
        return;
    }
    $columnas = [];
    foreach ($pdo->query('SHOW COLUMNS FROM pedidos') as $fila) {
        $columnas[strtolower((string)$fila['Field'])] = true;
    }
    if (!isset($columnas['id'])) {
        $pdo->exec('ALTER TABLE pedidos ADD COLUMN id INT NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST');
    }
    $nuevas = [
        'estado' => "ALTER TABLE pedidos ADD COLUMN estado VARCHAR(20) NOT NULL DEFAULT 'recibido'",
        'estado_fecha' => 'ALTER TABLE pedidos ADD COLUMN estado_fecha DATETIME NULL',
        'nota_cliente' => 'ALTER TABLE pedidos ADD COLUMN nota_cliente VARCHAR(300) NULL',
        'avisado_estado' => 'ALTER TABLE pedidos ADD COLUMN avisado_estado VARCHAR(20) NULL',
    ];
    foreach ($nuevas as $nombre => $sql) {
        if (!isset($columnas[$nombre])) {
            $pdo->exec($sql);
        }
    }
    if (!isset($columnas['estado'])) {
        // Los pedidos de hace más de 5 días se dan por entregados, para que no llenen la lista de pendientes.
        // Los más recientes quedan «Recibido» y se ponen al día desde el admin.
        $pdo->exec("UPDATE pedidos SET estado = 'entregado', avisado_estado = 'entregado' WHERE fecha < NOW() - INTERVAL 5 DAY");
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS pedido_historial (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, pedido_id INT NOT NULL, estado VARCHAR(20) NOT NULL, fecha DATETIME NOT NULL, INDEX (pedido_id)) DEFAULT CHARSET=utf8mb4');
    $pdo->exec('CREATE TABLE IF NOT EXISTS consulta_intentos (ip VARCHAR(45) NOT NULL PRIMARY KEY, intentos INT NOT NULL DEFAULT 0, ultimo DATETIME NOT NULL) DEFAULT CHARSET=utf8mb4');
    ch_guardar_ajuste($pdo, 'esquema_pedidos', CH_ESQUEMA_PEDIDOS);
}

/** Número que ve el cliente: CH-0042. */
function ch_codigo_pedido(int $id): string
{
    return 'CH-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
}

/** Acepta «CH-0042», «ch42» o «42» y devuelve 42 (o 0 si no es un número de pedido). */
function ch_id_desde_codigo(string $codigo): int
{
    return preg_match('/^\s*(?:ch)?\s*-?\s*0*(\d{1,9})\s*$/i', $codigo, $m) ? (int)$m[1] : 0;
}

/** Últimos 10 dígitos del teléfono (quita el 57 y los signos), para comparar dos números escritos distinto. */
function ch_telefono_clave(string $telefono): string
{
    $digitos = preg_replace('/\D/', '', $telefono) ?? '';
    return substr($digitos, -10);
}

/** Número listo para wa.me: los celulares de 10 dígitos reciben el 57 de Colombia. */
function ch_telefono_whatsapp(string $telefono): string
{
    $digitos = preg_replace('/\D/', '', $telefono) ?? '';
    return strlen($digitos) === 10 ? '57' . $digitos : $digitos;
}

/** Dirección del sitio (https://charlieandco.revelco.com.co) a partir de la visita actual. */
function ch_url_sitio(): string
{
    $host = preg_replace('/[^a-z0-9.:-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'charlieandco.revelco.com.co'));
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || str_starts_with($host, 'charlieandco.');
    return ($https ? 'https://' : 'http://') . $host;
}

function ch_url_consulta(int $id): string
{
    return ch_url_sitio() . '/pedido/?c=' . ch_codigo_pedido($id);
}

/** Cambia el estado de un pedido y lo anota en el historial (si de verdad cambió). */
function ch_cambiar_estado(PDO $pdo, int $id, string $estado, ?string $nota = null): bool
{
    if (!isset(CH_ESTADOS[$estado])) {
        throw new InvalidArgumentException('Estado desconocido.');
    }
    $actual = $pdo->prepare('SELECT estado FROM pedidos WHERE id = ?');
    $actual->execute([$id]);
    $antes = $actual->fetchColumn();
    if ($antes === false) {
        return false;
    }
    if ($nota !== null) {
        $pdo->prepare('UPDATE pedidos SET nota_cliente = ? WHERE id = ?')->execute([$nota === '' ? null : $nota, $id]);
    }
    if ($antes !== $estado) {
        $pdo->prepare('UPDATE pedidos SET estado = ?, estado_fecha = NOW() WHERE id = ?')->execute([$estado, $id]);
        $pdo->prepare('INSERT INTO pedido_historial (pedido_id, estado, fecha) VALUES (?, ?, NOW())')->execute([$id, $estado]);
    }
    return true;
}

/** Zona de entrega que quedó escrita en el detalle del pedido. */
function ch_zona_pedido(string $detalle): string
{
    return preg_match('/Zona de entrega:\s*(.+)/u', $detalle, $m) ? trim($m[1]) : '';
}

/** Solo la lista de productos del detalle (sin dirección ni indicaciones). */
function ch_productos_pedido(string $detalle): array
{
    $productos = explode("\n\n", $detalle, 2)[0];
    return array_values(array_filter(array_map('trim', explode(', ', $productos)), static fn(string $l): bool => $l !== ''));
}

/** Mensaje de WhatsApp que Charlie & Co. le manda al cliente según el estado de su pedido. */
function ch_mensaje_estado(array $pedido): string
{
    $id = (int)$pedido['id'];
    $codigo = ch_codigo_pedido($id);
    $nombre = trim(explode(' ', trim((string)$pedido['nombre']))[0] ?? '');
    $saludo = $nombre !== '' ? "Hola, $nombre." : 'Hola.';
    $zona = ch_zona_pedido((string)$pedido['detalle']);
    $total = ch_formato_pesos((float)$pedido['total']);
    $texto = match ((string)$pedido['estado']) {
        'confirmado' => "$saludo Tu pedido $codigo de Charlie & Co. quedó confirmado. Productos: $total, más el envío que acordamos. Te avisamos cuando salga.",
        'preparacion' => "$saludo Ya estamos preparando tu pedido $codigo. Te avisamos cuando vaya en camino.",
        'en_camino' => "$saludo Tu pedido $codigo va en camino" . ($zona !== '' ? " a $zona" : '') . '.',
        'entregado' => "$saludo Tu pedido $codigo fue entregado. ¡Gracias por comprar en Charlie & Co.! Cuéntanos qué tal te pareció.",
        'cancelado' => "$saludo Tu pedido $codigo quedó cancelado. Si es un error o quieres volver a pedir, escríbenos por aquí.",
        default => "$saludo Recibimos tu pedido $codigo en Charlie & Co. En un momento te confirmamos el valor del envío y la hora de entrega.",
    };
    $nota = trim((string)($pedido['nota_cliente'] ?? ''));
    if ($nota !== '') {
        $texto .= "\n\n$nota";
    }
    if (!in_array($pedido['estado'], ['entregado', 'cancelado'], true)) {
        $texto .= "\n\nPuedes ver cómo va tu pedido aquí: " . ch_url_consulta($id);
    }
    return $texto;
}

/** Enlace de WhatsApp con el mensaje del estado ya escrito para ese cliente. */
function ch_enlace_aviso(array $pedido): string
{
    return 'https://wa.me/' . ch_telefono_whatsapp((string)$pedido['telefono']) . '?text=' . rawurlencode(ch_mensaje_estado($pedido));
}

function ch_ajustes(PDO $pdo): array
{
    $ajustes = CH_AJUSTES_INICIALES;
    foreach ($pdo->query('SELECT clave, valor FROM ajustes') as $fila) {
        $ajustes[(string)$fila['clave']] = (string)$fila['valor'];
    }
    return $ajustes;
}

function ch_guardar_ajuste(PDO $pdo, string $clave, string $valor): void
{
    $pdo->prepare('INSERT INTO ajustes (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)')->execute([$clave, $valor]);
}

/** Precio de una pieza vendida por peso: precio por gramo × gramos, con el redondeo elegido (al valor más cercano). */
function ch_precio_pieza(float $precioGramo, int $gramos, int $redondeo): float
{
    $bruto = $precioGramo * $gramos;
    if ($redondeo > 0) {
        return (float)(round($bruto / $redondeo) * $redondeo);
    }
    return round($bruto, 2);
}

function ch_hoy(): string
{
    $zona = new DateTimeZone('America/Bogota');
    return (new DateTimeImmutable('now', $zona))->format('Y-m-d');
}

/** ¿Se está mostrando la decoración de Navidad hoy? */
function ch_es_navidad(array $ajustes): bool
{
    $hasta = (string)($ajustes['navidad_hasta'] ?? '');
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta) === 1 && ch_hoy() <= $hasta;
}

/** Nombre de la categoría tal como lo ve el cliente: la de Navidad cambia de nombre al terminar la temporada. */
function ch_categoria_visible(?string $categoria, array $ajustes, bool $navidad): string
{
    $categoria = trim((string)$categoria);
    if ($categoria !== '' && !$navidad && $categoria === ($ajustes['categoria_navidad'] ?? '')) {
        return (string)($ajustes['categoria_fuera_temporada'] ?? 'Gourmet');
    }
    return $categoria;
}

function ch_formato_pesos(float $valor): string
{
    $decimales = fmod($valor, 1.0) === 0.0 ? 0 : 2;
    return '$' . number_format($valor, $decimales, ',', '.');
}

function ch_formato_gramos(int $gramos): string
{
    return number_format($gramos, 0, ',', '.') . ' g';
}

/* ---------- Aviso de pedido nuevo al dueño: Telegram y WhatsApp (18-dic-2026) ---------- */
/*
 * Dos canales, cada uno se enciende aparte desde Admin → Temporada y ajustes:
 *  - Telegram: un bot propio creado con @BotFather (token) y el chat del dueño (se detecta solo con getUpdates).
 *  - WhatsApp: CallMeBot (gratis, solo a tu propio número; a veces no tiene cupo para registrar números nuevos).
 * Claves y números se guardan en «ajustes», nunca en el código. Si un aviso falla, el pedido igual queda guardado.
 */
const CH_CALLMEBOT_URL = 'https://api.callmebot.com/whatsapp.php';
const CH_TELEGRAM_API = 'https://api.telegram.org';

/** GET con límite de tiempo corto. Devuelve [código HTTP, cuerpo]. */
function ch_http_get(string $url): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8, CURLOPT_USERAGENT => 'CharlieCo-Pedidos/1.0']);
        $cuerpo = (string)curl_exec($ch);
        $codigo = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($cuerpo === '' && curl_errno($ch)) {
            $cuerpo = curl_error($ch);
        }
        curl_close($ch);
        return [$codigo, $cuerpo];
    }
    $contexto = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true, 'header' => "User-Agent: CharlieCo-Pedidos/1.0\r\n"]]);
    $cuerpo = (string)@file_get_contents($url, false, $contexto);
    $codigo = isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m) ? (int)$m[1] : 0;
    return [$codigo, $cuerpo];
}

function ch_whatsapp_listo(array $ajustes): bool
{
    return ($ajustes['aviso_activo'] ?? '') === '1' && ($ajustes['aviso_numero'] ?? '') !== '' && ($ajustes['aviso_clave'] ?? '') !== '';
}

function ch_telegram_listo(array $ajustes): bool
{
    return ($ajustes['telegram_activo'] ?? '') === '1' && ($ajustes['telegram_token'] ?? '') !== '' && ($ajustes['telegram_chat'] ?? '') !== '';
}

function ch_aviso_configurado(array $ajustes): bool
{
    return ch_whatsapp_listo($ajustes) || ch_telegram_listo($ajustes);
}

/** WhatsApp por CallMeBot. Devuelve [ok, detalle]. */
function ch_aviso_whatsapp(array $ajustes, string $texto): array
{
    $numero = ch_telefono_whatsapp((string)($ajustes['aviso_numero'] ?? ''));
    $clave = (string)($ajustes['aviso_clave'] ?? '');
    if ($numero === '' || $clave === '') {
        return [false, 'Falta el número o la clave de CallMeBot.'];
    }
    [$codigo, $cuerpo] = ch_http_get(CH_CALLMEBOT_URL . '?' . http_build_query(['phone' => '+' . $numero, 'text' => $texto, 'apikey' => $clave], '', '&', PHP_QUERY_RFC3986));
    $limpia = trim(preg_replace('/\s+/', ' ', strip_tags($cuerpo)) ?? '');
    $ok = $codigo >= 200 && $codigo < 300 && stripos($limpia, 'error') === false && stripos($limpia, 'invalid') === false;
    if (!$ok) {
        error_log('Aviso por WhatsApp (CallMeBot) falló (HTTP ' . $codigo . '): ' . substr($limpia, 0, 200));
    }
    return [$ok, $ok ? 'WhatsApp enviado.' : 'CallMeBot respondió: ' . ($limpia !== '' ? substr($limpia, 0, 160) : 'sin respuesta (HTTP ' . $codigo . ')')];
}

/** Llama un método del bot de Telegram. Devuelve la respuesta decodificada (o ['ok' => false, 'description' => …]). */
function ch_telegram(string $token, string $metodo, array $datos = []): array
{
    [$codigo, $cuerpo] = ch_http_get(CH_TELEGRAM_API . '/bot' . preg_replace('/[^0-9A-Za-z:_-]/', '', $token) . '/' . $metodo . ($datos ? '?' . http_build_query($datos, '', '&', PHP_QUERY_RFC3986) : ''));
    $json = json_decode($cuerpo, true);
    if (!is_array($json)) {
        return ['ok' => false, 'description' => $codigo ? 'respuesta rara (HTTP ' . $codigo . ')' : 'no se pudo conectar (' . substr($cuerpo, 0, 80) . ')'];
    }
    return $json;
}

/** Busca el chat de la última persona que le escribió al bot. Devuelve [chat_id, nombre] o [null, motivo]. */
function ch_telegram_buscar_chat(string $token): array
{
    $r = ch_telegram($token, 'getUpdates', ['limit' => 20]);
    if (empty($r['ok'])) {
        $motivo = (string)($r['description'] ?? '');
        return [null, stripos($motivo, 'unauthorized') !== false || stripos($motivo, 'not found') !== false ? 'El token no es válido. Cópialo otra vez desde @BotFather.' : 'Telegram respondió: ' . $motivo];
    }
    foreach (array_reverse($r['result'] ?? []) as $u) {
        $chat = $u['message']['chat'] ?? $u['my_chat_member']['chat'] ?? null;
        if (is_array($chat) && isset($chat['id'])) {
            return [(string)$chat['id'], trim((string)($chat['first_name'] ?? $chat['title'] ?? ''))];
        }
    }
    return [null, 'Tu bot todavía no tiene mensajes. Ábrelo en Telegram, toca «Iniciar» (o escríbele «hola») y vuelve a intentar.'];
}

/** Telegram. Si el enlace es https, agrega el botón «Abrir pedido». Devuelve [ok, detalle]. */
function ch_aviso_telegram(array $ajustes, string $texto, string $enlace = ''): array
{
    $token = (string)($ajustes['telegram_token'] ?? '');
    $chat = (string)($ajustes['telegram_chat'] ?? '');
    if ($token === '' || $chat === '') {
        return [false, 'Falta conectar el bot de Telegram.'];
    }
    $datos = ['chat_id' => $chat, 'text' => $texto, 'disable_web_page_preview' => 'true'];
    if (str_starts_with($enlace, 'https://')) {
        $datos['reply_markup'] = json_encode(['inline_keyboard' => [[['text' => 'Abrir pedido', 'url' => $enlace]]]]);
    }
    $r = ch_telegram($token, 'sendMessage', $datos);
    if (empty($r['ok'])) {
        error_log('Aviso por Telegram falló: ' . substr((string)($r['description'] ?? ''), 0, 200));
        return [false, 'Telegram respondió: ' . (string)($r['description'] ?? 'error desconocido')];
    }
    return [true, 'Telegram enviado.'];
}

/** Manda el aviso por cada canal encendido. Devuelve [algún ok, detalles]. */
function ch_avisar_dueno(array $ajustes, string $texto, string $enlace = ''): array
{
    $ok = false;
    $detalles = [];
    if (ch_telegram_listo($ajustes)) {
        [$bien, $detalles[]] = ch_aviso_telegram($ajustes, $texto, $enlace);
        $ok = $ok || $bien;
    }
    if (ch_whatsapp_listo($ajustes)) {
        [$bien, $detalles[]] = ch_aviso_whatsapp($ajustes, $texto);
        $ok = $ok || $bien;
    }
    return [$ok, $detalles ? implode(' ', $detalles) : 'No hay ningún aviso encendido.'];
}

function ch_enlace_pedido_admin(int $id): string
{
    return ch_url_sitio() . '/admin/?ver=pedidos#p' . $id;
}

/** Texto corto del aviso de pedido nuevo, con el enlace al admin. */
function ch_texto_pedido_nuevo(int $id, string $nombre, string $zona, array $lineas, float $total): string
{
    $texto = 'Nuevo pedido ' . ch_codigo_pedido($id) . " en Charlie & Co.\n";
    $texto .= $nombre . ($zona !== '' ? ' · ' . $zona : '') . "\n";
    foreach (array_slice($lineas, 0, 6) as $linea) {
        $texto .= '- ' . $linea . "\n";
    }
    if (count($lineas) > 6) {
        $texto .= '- y ' . (count($lineas) - 6) . " más\n";
    }
    $texto .= 'Productos: ' . ch_formato_pesos($total) . "\n";
    $texto .= 'Ver: ' . ch_enlace_pedido_admin($id);
    return $texto;
}
