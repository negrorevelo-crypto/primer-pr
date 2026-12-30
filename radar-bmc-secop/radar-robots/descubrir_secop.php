<?php
/**
 * DIAGNÓSTICO — corre esto UNA vez en el servidor (por navegador o CLI)
 * para confirmar los nombres reales de los campos del SECOP.
 * Muestra 1 registro completo. Si algún campo de config.php no aparece,
 * ajústalo en la sección 'campos'. Borra este archivo cuando termines.
 */
declare(strict_types=1);
$cfg = require __DIR__ . '/config.php';
header('Content-Type: text/plain; charset=utf-8');

$url = $cfg['secop']['endpoint'] . '?' . http_build_query(['$limit' => 1]);
$headers = ['Accept: application/json'];
if (!empty($cfg['secop']['app_token'])) $headers[] = 'X-App-Token: ' . $cfg['secop']['app_token'];

$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_HTTPHEADER     => $headers,
  CURLOPT_TIMEOUT        => 60,
  CURLOPT_USERAGENT      => 'RadarBMC/1.0',
  CURLOPT_SSL_VERIFYPEER => true,
]);
$body = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if ($body === false) { echo "Error cURL: " . curl_error($ch) . "\n"; exit; }
curl_close($ch);

echo "HTTP $status\n\n";
$data = json_decode($body, true);
if (!is_array($data) || !isset($data[0])) { echo "Respuesta:\n$body\n"; exit; }

echo "CAMPOS DISPONIBLES (nombre_api => valor de ejemplo):\n";
echo str_repeat('-', 60) . "\n";
foreach ($data[0] as $k => $v) {
  $val = is_scalar($v) ? mb_substr((string)$v, 0, 70) : json_encode($v, JSON_UNESCAPED_UNICODE);
  printf("%-42s => %s\n", $k, $val);
}
echo "\nCompara estos nombres con la sección 'campos' de config.php.\n";
