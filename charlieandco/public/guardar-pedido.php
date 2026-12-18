<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function responderPedido(int $status, array $data, bool $json): void
{
    http_response_code($status);
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    $titulo = $status >= 400 ? 'No se pudo registrar el pedido' : 'Pedido registrado';
    $mensaje = isset($data['message']) ? (string)$data['message'] : '';
    $escapedTitle = htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8');
    $escapedMessage = htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $escapedTitle . ' | Charlie &amp; Co.</title><body style="margin:0;padding:40px 20px;background:#f8f5ef;color:#292824;font:16px Arial,sans-serif"><main style="max-width:560px;margin:10vh auto;padding:32px;background:#fff;border:1px solid #ddd"><h1>' . $escapedTitle . '</h1><p>' . $escapedMessage . '</p><p><a href="index.html">Volver a Charlie &amp; Co.</a></p></main></body></html>';
    exit;
}

function valorTexto($value, int $maxLength): string
{
    if (!is_string($value)) {
        return '';
    }
    $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength, 'UTF-8');
    }
    return substr($value, 0, $maxLength);
}

function precioFormateado(int $centavos): string
{
    $decimales = $centavos % 100 === 0 ? 0 : 2;
    return '$' . number_format($centavos / 100, $decimales, ',', '.');
}

$esJson = isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderPedido(405, ['success' => false, 'message' => 'Envía el formulario para registrar tu pedido.'], $esJson);
}

$tokenRecibido = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $tokenRecibido)) {
    responderPedido(403, ['success' => false, 'message' => 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.'], $esJson);
}

$hostActual = isset($_SERVER['HTTP_HOST']) ? strtolower((string)$_SERVER['HTTP_HOST']) : '';
$origen = isset($_SERVER['HTTP_ORIGIN']) ? parse_url((string)$_SERVER['HTTP_ORIGIN'], PHP_URL_HOST) : null;
if (is_string($origen) && $hostActual !== '' && strtolower($origen) !== strtolower(explode(':', $hostActual)[0])) {
    responderPedido(403, ['success' => false, 'message' => 'No pudimos validar el origen del formulario.'], $esJson);
}

$nombre = valorTexto($_POST['nombre'] ?? null, 100);
$telefono = valorTexto($_POST['telefono'] ?? null, 20);
$zona = valorTexto($_POST['zona'] ?? null, 100);
$direccion = valorTexto($_POST['direccion'] ?? null, 180);
$indicaciones = valorTexto($_POST['indicaciones'] ?? null, 160);
$telefonos = preg_replace('/[^0-9]/', '', $telefono) ?? '';
$idsEntrada = $_POST['productos'] ?? [];
$cantidadesEntrada = $_POST['cantidades'] ?? [];
if ($nombre === '' || $zona === '' || $direccion === '' || strlen($telefonos) < 7 || strlen($telefonos) > 15) {
    responderPedido(422, ['success' => false, 'message' => 'Revisa tu nombre, WhatsApp, zona y dirección.'], $esJson);
}
if (!is_array($idsEntrada) || !is_array($cantidadesEntrada) || count($idsEntrada) < 1 || count($idsEntrada) > 40 || count($idsEntrada) !== count($cantidadesEntrada)) {
    responderPedido(422, ['success' => false, 'message' => 'Agrega productos al pedido e inténtalo de nuevo.'], $esJson);
}

$cantidadesSolicitadas = [];
foreach ($idsEntrada as $index => $idEntrada) {
    $id = filter_var($idEntrada, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $cantidad = filter_var($cantidadesEntrada[$index] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
    if ($id === false || $cantidad === false) {
        responderPedido(422, ['success' => false, 'message' => 'Hay una cantidad o producto inválido en el pedido.'], $esJson);
    }
    $id = (int)$id;
    $cantidadesSolicitadas[$id] = ($cantidadesSolicitadas[$id] ?? 0) + (int)$cantidad;
    if ($cantidadesSolicitadas[$id] > 99) {
        responderPedido(422, ['success' => false, 'message' => 'La cantidad de un producto supera el máximo permitido.'], $esJson);
    }
}

try {
    require_once __DIR__ . '/catalogo-lib.php';
    $conexion = ch_db();
    $conexion->beginTransaction();
    $placeholders = implode(',', array_fill(0, count($cantidadesSolicitadas), '?'));
    // FOR UPDATE: dos personas no pueden comprar la misma pieza única al mismo tiempo.
    $consulta = $conexion->prepare("SELECT id, nombre, precio, tipo_precio, peso_gramos, activo, vendido FROM productos WHERE id IN ($placeholders) FOR UPDATE");
    $consulta->execute(array_keys($cantidadesSolicitadas));
    $productos = $consulta->fetchAll(PDO::FETCH_ASSOC);
    $disponibles = array_filter($productos, static fn(array $p): bool => (int)$p['activo'] === 1 && (int)$p['vendido'] === 0 && (float)$p['precio'] > 0);
    if (count($productos) !== count($cantidadesSolicitadas) || count($disponibles) !== count($productos)) {
        $conexion->rollBack();
        responderPedido(422, ['success' => false, 'message' => 'Uno de los productos ya no está disponible. Actualiza la página e inténtalo de nuevo.'], $esJson);
    }

    $lineas = [];
    $resumen = [];
    $piezasVendidas = [];
    $totalCentavos = 0;
    foreach ($productos as $producto) {
        $id = (int)$producto['id'];
        $cantidad = $cantidadesSolicitadas[$id];
        $porPeso = ($producto['tipo_precio'] ?? 'fijo') === 'peso';
        if ($porPeso && $cantidad !== 1) {
            $conexion->rollBack();
            responderPedido(422, ['success' => false, 'message' => 'Cada pieza por peso es única: agrega solo una de cada una.'], $esJson);
        }
        $precio = (float)$producto['precio'];
        if (!is_finite($precio) || $precio < 0) {
            throw new RuntimeException('El catálogo contiene un precio inválido.');
        }
        $precioCentavos = (int)round($precio * 100);
        $totalCentavos += $precioCentavos * $cantidad;
        $productoNombre = valorTexto((string)$producto['nombre'], 120);
        if ($porPeso) {
            $productoNombre .= ' (' . ch_formato_gramos((int)$producto['peso_gramos']) . ')';
            $piezasVendidas[] = $id;
        }
        $lineas[] = $productoNombre . ' x ' . $cantidad;
        $resumen[] = $productoNombre . ' x ' . $cantidad . ' — ' . precioFormateado($precioCentavos * $cantidad);
    }
    $detalle = implode(', ', $lineas) . "\n\nZona de entrega: $zona\nDirección: $direccion";
    if ($indicaciones !== '') {
        $detalle .= "\nIndicaciones: $indicaciones";
    }
    if ($totalCentavos > 9999999999) {
        $conexion->rollBack();
        responderPedido(422, ['success' => false, 'message' => 'El total supera el valor que se puede registrar.'], $esJson);
    }
    $total = $totalCentavos / 100;
    $totalDecimal = number_format($total, 2, '.', '');
    $stmt = $conexion->prepare("INSERT INTO pedidos (nombre, telefono, detalle, total, fecha, estado, estado_fecha) VALUES (?, ?, ?, ?, NOW(), 'recibido', NOW())");
    $stmt->execute([$nombre, $telefono, $detalle, $totalDecimal]);
    $pedidoId = (int)$conexion->lastInsertId();
    $conexion->prepare("INSERT INTO pedido_historial (pedido_id, estado, fecha) VALUES (?, 'recibido', NOW())")->execute([$pedidoId]);
    $codigo = ch_codigo_pedido($pedidoId);
    $consultaUrl = ch_url_consulta($pedidoId);
    if ($piezasVendidas) {
        $marcar = $conexion->prepare('UPDATE productos SET vendido = 1 WHERE id = ?');
        foreach ($piezasVendidas as $idPieza) {
            $marcar->execute([$idPieza]);
        }
    }
    $conexion->commit();

    $mensajeCorreo = "Nuevo pedido $codigo desde el sitio web:\n\n";
    $mensajeCorreo .= "Nombre: $nombre\nTeléfono (WhatsApp): $telefono\nZona: $zona\nDirección de entrega: $direccion\n";
    if ($indicaciones !== '') {
        $mensajeCorreo .= "Indicaciones: $indicaciones\n";
    }
    $mensajeCorreo .= "\nProductos:\n";
    $mensajeCorreo .= implode("\n", $resumen) . "\n\nSubtotal: " . precioFormateado($totalCentavos) . "\nEl valor del envío se confirma según destino.";
    try {
        require_once __DIR__ . '/enviar-correo-smtp.php';
        if (!enviarCorreoSMTP("Nuevo pedido $codigo desde el sitio web", $mensajeCorreo)) {
            error_log('El pedido quedó registrado, pero no fue posible enviar el correo de notificación.');
        }
    } catch (Throwable $mailError) {
        error_log('El pedido quedó registrado, pero falló el correo de notificación: ' . $mailError->getMessage());
    }

    // Aviso al dueño por Telegram y/o WhatsApp, aunque el cliente no siga la conversación.
    try {
        ch_avisar_dueno(ch_ajustes($conexion), ch_texto_pedido_nuevo($pedidoId, $nombre, $zona, $lineas, $total), ch_enlace_pedido_admin($pedidoId));
    } catch (Throwable $avisoError) {
        error_log('Falló el aviso de WhatsApp del pedido: ' . $avisoError->getMessage());
    }

    $mensajeWhatsApp = "Hola, soy $nombre. Acabo de hacer el pedido $codigo en la web:\n";
    $mensajeWhatsApp .= "Zona: $zona\nDirección: $direccion\n";
    if ($indicaciones !== '') {
        $mensajeWhatsApp .= "Indicaciones: $indicaciones\n";
    }
    $mensajeWhatsApp .= "\n" . implode("\n", $resumen);
    $mensajeWhatsApp .= "\nSubtotal: " . precioFormateado($totalCentavos) . "\nEl envío se confirma según destino.";
    $whatsappUrl = 'https://wa.me/573167029243?text=' . rawurlencode($mensajeWhatsApp);

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    responderPedido(200, [
        'success' => true,
        'nombre' => $nombre,
        'whatsappUrl' => $whatsappUrl,
        'codigo' => $codigo,
        'consultaUrl' => $consultaUrl,
        'message' => 'Tu pedido quedó registrado correctamente.',
    ], $esJson);
} catch (Throwable $e) {
    if (isset($conexion) && $conexion instanceof PDO && $conexion->inTransaction()) {
        $conexion->rollBack();
    }
    error_log('No fue posible registrar un pedido: ' . $e->getMessage());
    responderPedido(500, ['success' => false, 'message' => 'No pudimos registrar el pedido ahora. Inténtalo de nuevo o escríbenos por WhatsApp.'], $esJson);
}
