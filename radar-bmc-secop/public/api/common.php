<?php
declare(strict_types=1);

/**
 * Radar API - common bootstrap.
 *
 * Expected server layout:
 *   <home>\radar.revelco.com.co\api\*.php
 *   <home>\radar-robots\config.php
 *
 * If your private radar-robots folder is in another location, change
 * $configPath below. Keep config.php outside the public web root.
 */
$configPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'radar-robots' . DIRECTORY_SEPARATOR . 'config.php';
$configPath = realpath($configPath);

if ($configPath === false || !is_file($configPath)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error'=>'No se encontró config.php fuera del sitio público.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$cfg = require $configPath;
date_default_timezone_set($cfg['tz'] ?? 'America/Bogota');
require_once $configPath ? dirname($configPath) . DIRECTORY_SEPARATOR . 'db.php' : '';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Radar-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$expectedKey = (string)($cfg['radar']['api_key'] ?? '');
if ($expectedKey === '') {
    http_response_code(500);
    echo json_encode(['error'=>'Falta configurar radar.api_key en config.php.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$providedKey = (string)($_GET['k'] ?? ($_SERVER['HTTP_X_RADAR_KEY'] ?? ''));
if (!hash_equals($expectedKey, $providedKey)) {
    http_response_code(403);
    echo json_encode(['error'=>'Clave inválida.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = db($cfg);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error'=>'No fue posible conectar con la base de datos.'], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_out(array $data, int $status=200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
