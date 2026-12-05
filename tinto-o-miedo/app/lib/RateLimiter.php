<?php
declare(strict_types=1);

/**
 * Límite genérico por ventana fija. Solo se guarda un hash de la clave
 * (acción + identificador), nunca el correo o la IP en claro.
 * Devuelve false cuando se superó el límite.
 */
function rateLimitHit(string $action, string $identifier, int $max, int $windowSeconds): bool
{
    $key = hash('sha256', $action . "\0" . $identifier);
    $now = nowUtc();
    $windowStart = gmdate('Y-m-d H:i:s', time() - $windowSeconds);
    q(
        'INSERT INTO action_rate_limits (bucket_key, hits, window_started_at) VALUES (?, 1, ?)
         ON DUPLICATE KEY UPDATE
           hits = IF(window_started_at <= ?, 1, LEAST(hits + 1, 65000)),
           window_started_at = IF(window_started_at <= ?, ?, window_started_at)',
        [$key, $now, $windowStart, $windowStart, $now]
    );
    $hits = (int) scalar('SELECT hits FROM action_rate_limits WHERE bucket_key = ?', [$key]);
    return $hits <= $max;
}
