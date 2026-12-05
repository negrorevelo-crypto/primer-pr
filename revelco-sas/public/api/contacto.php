<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/bootstrap.php';

/** Recibe el formulario de contacto y el de cotización de materiales. Guarda cada solicitud y avisa por correo. */
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function out(int $code, array $body): void
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(405, ['ok' => false, 'error' => 'method']);
if (trim((string) ($_POST['website'] ?? '')) !== '') out(200, ['ok' => true]);
if (!csrf_ok($_POST['csrf'] ?? null)) out(403, ['ok' => false, 'error' => 'csrf']);

$now = time();
$_SESSION['sent'] = array_values(array_filter($_SESSION['sent'] ?? [], fn($t) => $t > $now - 3600));
if (count($_SESSION['sent']) >= 6) out(429, ['ok' => false, 'error' => 'rate']);

$f = fn(string $k, int $max) => mb_substr(trim(str_replace(["\r", "\0"], '', (string) ($_POST[$k] ?? ''))), 0, $max);
$tipo = ($_POST['tipo'] ?? '') === 'cotizacion' ? 'cotizacion' : 'contacto';
$d = [
    'tipo' => $tipo,
    'nombre' => $f('nombre', 120),
    'empresa' => $f('empresa', 160),
    'correo' => $f('correo', 160),
    'telefono' => $f('telefono', 40),
    'servicio' => $f('servicio', 120),
    'cantidad' => $f('cantidad', 40),
    'lugar' => $f('lugar', 160),
    'mensaje' => $f('mensaje', 4000),
];

$bad = [];
if ($d['nombre'] === '') $bad[] = 'nombre';
if (!filter_var($d['correo'], FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $d['correo'])) $bad[] = 'correo';
if (!preg_match('/\d{7,}/', preg_replace('/\D/', '', $d['telefono']) ?? '')) $bad[] = 'telefono';
if ($d['servicio'] === '') $bad[] = 'servicio';
if ($tipo === 'contacto' && $d['mensaje'] === '') $bad[] = 'mensaje';
if ($bad) out(422, ['ok' => false, 'error' => 'invalid', 'fields' => $bad]);

$ref = ($tipo === 'cotizacion' ? 'COT-' : 'CON-') . strtoupper(bin2hex(random_bytes(3)));
$d['ref'] = $ref;
$d['fecha'] = date('c');

if (!is_dir(RV_STORAGE)) @mkdir(RV_STORAGE, 0775, true);
$saved = @file_put_contents(RV_STORAGE . '/solicitudes.jsonl', json_encode($d, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX) !== false;

$to = (string) cfg('NOTIFY_EMAIL') ?: (string) (content()['contacto']['correo'] ?? '');
$mailed = false;
if ($to !== '') {
    $labels = ['nombre' => 'Nombre', 'empresa' => 'Empresa', 'correo' => 'Correo', 'telefono' => 'Teléfono', 'servicio' => $tipo === 'cotizacion' ? 'Material' : 'Servicio', 'cantidad' => 'Cantidad (m³)', 'lugar' => 'Lugar de entrega', 'mensaje' => 'Mensaje'];
    $body = ($tipo === 'cotizacion' ? 'Nueva solicitud de cotización' : 'Nuevo mensaje de contacto') . " $ref\n\n";
    foreach ($labels as $k => $l) if ($d[$k] !== '') $body .= "$l: {$d[$k]}\n";
    $subject = '=?UTF-8?B?' . base64_encode(($tipo === 'cotizacion' ? 'Cotización' : 'Contacto') . " $ref — {$d['nombre']}") . '?=';
    $headers = implode("\r\n", ['From: Revelco <' . cfg('MAIL_FROM') . '>', 'Reply-To: ' . $d['correo'], 'Content-Type: text/plain; charset=UTF-8']);
    $mailed = @mail($to, $subject, $body, $headers);
    if (!$mailed) error_log("Revelco $ref: mail() falló");
}

if (!$saved && !$mailed) out(502, ['ok' => false, 'error' => 'store']);
$_SESSION['sent'][] = $now;
out(200, ['ok' => true, 'ref' => $ref]);
