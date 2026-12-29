<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
session_start();

function out(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$configPath = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'radar-robots' . DIRECTORY_SEPARATOR . 'config.php');
if (!$configPath || !is_file($configPath)) out(['error' => 'No se encontró la configuración privada.'], 500);
$cfg = require $configPath;
$db = $cfg['db'] ?? [];
$adminPassword = (string)($cfg['radar']['categorias_admin_password'] ?? '');
if ($adminPassword === '') out(['error' => 'Falta configurar radar.categorias_admin_password en config.php.'], 500);

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$input = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($input)) $input = [];
$action = (string)($_GET['action'] ?? $input['action'] ?? 'list');

if ($action === 'login') {
    $password = (string)($input['password'] ?? '');
    if (!hash_equals($adminPassword, $password)) out(['error' => 'Contraseña incorrecta.'], 401);
    session_regenerate_id(true);
    $_SESSION['radar_categorias_admin'] = true;
    $_SESSION['radar_categorias_csrf'] = bin2hex(random_bytes(24));
    out(['ok' => true, 'csrf' => $_SESSION['radar_categorias_csrf']]);
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    out(['ok' => true]);
}

if (empty($_SESSION['radar_categorias_admin'])) out(['error' => 'Sesión no autorizada. Inicia sesión.'], 401);
if ($method === 'POST' && !hash_equals((string)($_SESSION['radar_categorias_csrf'] ?? ''), (string)($input['csrf'] ?? ''))) {
    out(['error' => 'Token de seguridad inválido. Recarga la página e inicia sesión nuevamente.'], 403);
}

try {
    $pdo = new PDO(
        'mysql:host=' . (string)($db['host'] ?? 'localhost') . ';port=' . (int)($db['port'] ?? 3306) . ';dbname=' . (string)($db['name'] ?? '') . ';charset=utf8mb4',
        (string)($db['user'] ?? ''), (string)($db['pass'] ?? ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );

    if ($action === 'list') {
        $rows = $pdo->query("SELECT id, categoria_padre_id, nombre, nivel, activo, COALESCE(interes_comercial,'pendiente') AS interes_comercial FROM radar_categorias WHERE activo=1 ORDER BY CASE WHEN nivel=1 THEN id ELSE categoria_padre_id END, nivel, orden, nombre")->fetchAll();
        out(['ok' => true, 'categorias' => $rows]);
    }

    if ($action === 'save' && $method === 'POST') {
        $id = (int)($input['id'] ?? 0);
        $value = (string)($input['interes_comercial'] ?? '');
        if ($id < 1 || !in_array($value, ['interesa', 'no_interesa', 'pendiente'], true)) out(['error' => 'Datos de actualización inválidos.'], 400);
        $applyChildren = !empty($input['aplicar_hijas']);
        $pdo->beginTransaction();
        $check = $pdo->prepare('SELECT id, nivel FROM radar_categorias WHERE id=:id AND activo=1');
        $check->execute([':id' => $id]);
        $cat = $check->fetch();
        if (!$cat) { $pdo->rollBack(); out(['error' => 'La categoría no existe o está inactiva.'], 404); }
        $upd = $pdo->prepare('UPDATE radar_categorias SET interes_comercial=:v WHERE id=:id');
        $upd->execute([':v' => $value, ':id' => $id]);
        $childrenUpdated = 0;
        if ((int)$cat['nivel'] === 1 && $applyChildren) {
            $child = $pdo->prepare('UPDATE radar_categorias SET interes_comercial=:v WHERE categoria_padre_id=:id AND nivel=2 AND activo=1');
            $child->execute([':v' => $value, ':id' => $id]);
            $childrenUpdated = $child->rowCount();
        }
        $pdo->commit();
        out(['ok' => true, 'id' => $id, 'interes_comercial' => $value, 'subcategorias_actualizadas' => $childrenUpdated]);
    }

    out(['error' => 'Acción no permitida.'], 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    out(['error' => 'Error procesando categorías.', 'detalle' => $e->getMessage()], 500);
}
