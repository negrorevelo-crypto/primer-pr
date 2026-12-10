<?php
declare(strict_types=1);

/*
 * Proxy privado del Radar:
 * el navegador NUNCA recibe la API key. Este PHP lee config.php fuera
 * del sitio público y llama a /api/bmc.php o /api/suppliers.php.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$endpoint = (string)($_GET['endpoint'] ?? '');
if (!in_array(
    $endpoint,
    ['bmc_full', 'suppliers', 'company_profile', 'informa'],
    true
)) {
    http_response_code(400);
    echo json_encode(
        ['error' => 'Endpoint no permitido.'],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

$configPath = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'radar-robots' . DIRECTORY_SEPARATOR . 'config.php');
if ($configPath === false || !is_file($configPath)) {
    http_response_code(500);
    echo json_encode(['error'=>'No se encontró la configuración privada del Radar.'], JSON_UNESCAPED_UNICODE);
    exit;
}
$cfg = require $configPath;
$key = (string)($cfg['radar']['api_key'] ?? '');
if ($key === '') {
    http_response_code(500);
    echo json_encode(['error'=>'No existe radar.api_key en config.php.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if (!in_array($method, ['GET', 'POST'], true)) {
    http_response_code(405);
    echo json_encode(
        ['error' => 'Método no permitido.'],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

$params = [];

foreach ($_GET as $k => $v) {
    if ($k === 'endpoint') {
        continue;
    }

    if (is_string($v)) {
        $params[$k] = $v;
    }
}

$url = 'https://radar.revelco.com.co/api/' . $endpoint . '.php';

if ($params) {
    $url .= '?' . http_build_query(
        $params,
        '',
        '&',
        PHP_QUERY_RFC3986
    );
}

$headers = [
    'Accept: application/json',
    'X-Radar-Key: ' . $key,
    'User-Agent: RadarUI/1.0'
];

$options = [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 90,
    CURLOPT_HTTPHEADER => $headers,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
];

if ($method === 'POST') {
    $bodyPost = file_get_contents('php://input');

    $options[CURLOPT_POST] = true;
    $options[CURLOPT_POSTFIELDS] = $bodyPost;
    $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
}

$ch = curl_init($url);
curl_setopt_array($ch, $options);

$body = curl_exec($ch);
$status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err = curl_error($ch);

curl_close($ch);

if ($body === false) {
    http_response_code(502);
    echo json_encode([
        'error' => 'No fue posible comunicarse con la API del Radar.',
        'detalle' => $err
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code($status ?: 502);
echo $body;
