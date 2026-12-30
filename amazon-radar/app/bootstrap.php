<?php
declare(strict_types=1);

// Radar Amazon · arranque común. Todo lo que no es público vive fuera de public/.

define('APP_ROOT', dirname(__DIR__));
define('STORAGE', APP_ROOT . '/storage');

$configFile = APP_ROOT . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Falta config/config.php. Copia config/config.example.php como config.php y llena los datos (ver docs/PLESK.md).";
    exit;
}
$GLOBALS['config'] = require $configFile;

date_default_timezone_set(cfg('timezone', 'America/Bogota'));
mb_internal_encoding('UTF-8');

require __DIR__ . '/lib/db.php';
require __DIR__ . '/lib/http.php';
require __DIR__ . '/lib/i18n.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/marketplaces.php';
require __DIR__ . '/lib/importer.php';
require __DIR__ . '/lib/products.php';
require __DIR__ . '/lib/dashboard.php';
require __DIR__ . '/lib/posts.php';
require __DIR__ . '/lib/uploads.php';
require __DIR__ . '/lib/barcode.php';
require __DIR__ . '/lib/view.php';
require __DIR__ . '/lib/menu.php';

set_exception_handler(function (Throwable $e): void {
    app_log('error', get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }
    $detail = cfg('debug', false) ? $e->getMessage() : null;
    render_error(500, t('err.500_title'), t('err.500_text'), $detail);
});

function cfg(string $key, $default = null)
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Registro sin datos sensibles: nunca recibe contraseñas, tokens ni claves. */
function app_log(string $level, string $message): void
{
    $message = preg_replace('/(password|clave|token|tag)=\S+/i', '$1=[oculto]', $message);
    $line = sprintf("[%s] %s %s\n", date('Y-m-d H:i:s'), strtoupper($level), str_replace(["\r", "\n"], ' ', $message));
    @file_put_contents(STORAGE . '/logs/app.log', $line, FILE_APPEND | LOCK_EX);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('radar_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' https: data:; style-src 'self'; script-src 'self'; font-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
}
