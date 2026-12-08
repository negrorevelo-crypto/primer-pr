<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
header('X-CSRF-Token: ' . $_SESSION['csrf_token']);

try {
    require_once __DIR__ . '/catalogo-lib.php';
    $pdo = ch_db();
    $ajustes = ch_ajustes($pdo);
    $navidad = ch_es_navidad($ajustes);
    $filas = $pdo->query(
        "SELECT id, nombre, precio, imagen, categoria, descripcion, ingredientes, tipo_precio, precio_gramo, peso_gramos
         FROM productos
         WHERE activo = 1 AND vendido = 0 AND precio > 0
         ORDER BY orden ASC, nombre ASC, peso_gramos ASC"
    )->fetchAll();
    $productos = array_map(static function (array $p) use ($ajustes, $navidad): array {
        $porPeso = $p['tipo_precio'] === 'peso';
        return [
            'id' => (int)$p['id'],
            'nombre' => (string)$p['nombre'],
            'precio' => (string)$p['precio'],
            'imagen' => (string)($p['imagen'] ?? ''),
            'categoria' => ch_categoria_visible($p['categoria'] ?? null, $ajustes, $navidad),
            'descripcion' => (string)($p['descripcion'] ?? ''),
            'ingredientes' => (string)($p['ingredientes'] ?? ''),
            'tipo' => $porPeso ? 'peso' : 'fijo',
            'peso_gramos' => $porPeso ? (int)$p['peso_gramos'] : null,
            'precio_gramo' => $porPeso ? (float)$p['precio_gramo'] : null,
        ];
    }, $filas);
    echo json_encode([
        'productos' => $productos,
        'temporada' => [
            'navidad' => $navidad,
            'hasta' => $ajustes['navidad_hasta'] ?? '',
            'categoria' => $navidad ? ($ajustes['categoria_navidad'] ?? '') : ($ajustes['categoria_fuera_temporada'] ?? ''),
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    error_log('Error al cargar el catálogo: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'No fue posible cargar el catálogo.'], JSON_UNESCAPED_UNICODE);
}
