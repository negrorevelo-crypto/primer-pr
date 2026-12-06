<?php
declare(strict_types=1);

// Recibe el brief del formulario y lo envía por correo. Responde JSON.
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function respond(int $code, array $body): void
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(405, ['ok' => false, 'error' => 'method']);
}

$cfg = [
    'BRIEF_NOTIFY_EMAIL' => getenv('BRIEF_NOTIFY_EMAIL') ?: 'info@digital.revelco.com.co',
    'MAIL_FROM' => getenv('MAIL_FROM') ?: 'no-reply@digital.revelco.com.co',
];
$secrets = dirname(__DIR__, 2) . '/config/revelco-secrets.php';
if (is_file($secrets)) {
    $cfg = array_merge($cfg, (array) require $secrets);
}

// Campo trampa: los bots lo llenan, las personas no lo ven.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    respond(200, ['ok' => true]);
}

// Límite simple: 5 envíos por sesión cada hora.
session_name('rvbrief');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'cookie_secure' => !empty($_SERVER['HTTPS'])]);
$now = time();
$_SESSION['sent'] = array_values(array_filter($_SESSION['sent'] ?? [], fn($t) => $t > $now - 3600));
if (count($_SESSION['sent']) >= 5) {
    respond(429, ['ok' => false, 'error' => 'rate']);
}

$clean = fn(string $k, int $max) => mb_substr(trim(str_replace(["\r", "\0"], '', (string) ($_POST[$k] ?? ''))), 0, $max);
$name = $clean('name', 120);
$email = $clean('email', 160);
$company = $clean('company', 160);
$message = $clean('message', 4000);
$lang = ($_POST['lang'] ?? 'en') === 'es' ? 'es' : 'en';

$budgets = ['small' => 'Up to 10 people', 'medium' => '11 to 50 people', 'large' => 'More than 50 people', 'unsure' => 'Prefers not to say'];
$types = ['sales' => 'Sell more', 'service' => 'Better customer service', 'automation' => 'Automate tasks', 'bi' => 'Decide with data', 'website' => 'Website or online store', 'software' => 'Custom platform', 'unsure' => 'Not sure'];
$budget = $budgets[$_POST['budget'] ?? ''] ?? '—';
$picked = array_values(array_intersect_key($types, array_flip(array_map('strval', (array) ($_POST['type'] ?? [])))));

$errors = [];
if ($name === '') $errors[] = 'name';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email)) $errors[] = 'email';
if ($message === '') $errors[] = 'message';
if ($errors) {
    respond(422, ['ok' => false, 'error' => 'invalid', 'fields' => $errors]);
}

$ref = 'RV-' . strtoupper(bin2hex(random_bytes(3)));
$body = "New project brief $ref\n\n"
    . "Name: $name\nEmail: $email\nCompany: " . ($company ?: '—') . "\n"
    . 'Wants to improve: ' . ($picked ? implode(', ', $picked) : '—') . "\n"
    . "Company size: $budget\nLanguage: " . strtoupper($lang) . "\n\n"
    . "Message:\n$message\n";

$subject = '=?UTF-8?B?' . base64_encode("Revelco Digital brief $ref — $name") . '?=';
$headers = implode("\r\n", [
    'From: Revelco Digital <' . $cfg['MAIL_FROM'] . '>',
    'Reply-To: ' . $email,
    'Content-Type: text/plain; charset=UTF-8',
    'X-Mailer: Revelco brief',
]);

$sent = @mail((string) $cfg['BRIEF_NOTIFY_EMAIL'], $subject, $body, $headers);
if (!$sent) {
    error_log("Revelco Digital brief $ref: mail() failed");
    respond(502, ['ok' => false, 'error' => 'mail', 'ref' => $ref]);
}

$_SESSION['sent'][] = $now;
respond(200, ['ok' => true, 'ref' => $ref]);
