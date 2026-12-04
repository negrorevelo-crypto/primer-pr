<?php
declare(strict_types=1);

/*
 * Núcleo compartido de TINTO O MIEDO.
 * Esta carpeta vive FUERA de la raíz web (public/). Ningún archivo de app/,
 * config/, storage/ ni database/ debe quedar accesible por URL.
 */

define('APP_ROOT', dirname(__DIR__));
define('APP_DIR', __DIR__);

date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');

/** Configuración: config/config.php (privado, fuera de Git) o variables de entorno (Docker local). */
function config(string $key, mixed $default = null): mixed
{
    static $config = null;
    if ($config === null) {
        $file = APP_ROOT . '/config/config.php';
        $config = is_file($file) ? (array) require $file : [];
        $env = [
            'app_env' => 'APP_ENV', 'base_url' => 'APP_BASE_URL',
            'db_host' => 'DB_HOST', 'db_port' => 'DB_PORT', 'db_name' => 'DB_DATABASE',
            'db_user' => 'DB_USERNAME', 'db_password' => 'DB_PASSWORD',
            'mail_driver' => 'MAIL_DRIVER',
        ];
        foreach ($env as $k => $var) {
            $value = getenv($var);
            if (!array_key_exists($k, $config) && $value !== false && $value !== '') {
                $config[$k] = $value;
            }
        }
    }
    return $config[$key] ?? $default;
}

function isLocal(): bool
{
    return config('app_env', 'local') === 'local';
}

function baseUrl(): string
{
    return rtrim((string) config('base_url', 'http://localhost:8080'), '/');
}

const TERMS_VERSION = '2026-12-piloto';

foreach (['Db', 'Http', 'View', 'RateLimiter', 'Mailer', 'Notifications', 'Accounts', 'Profiles',
          'Matching', 'Requests', 'Plans', 'Safety', 'Moderation', 'Housekeeping', 'GeoNames'] as $lib) {
    require_once APP_DIR . '/lib/' . $lib . '.php';
}

if (PHP_SAPI !== 'cli') {
    startSecureSession();
    sendSecurityHeaders();
}
