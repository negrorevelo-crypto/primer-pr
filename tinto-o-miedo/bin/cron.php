<?php
declare(strict_types=1);

/*
 * Tarea programada (Plesk: Tareas programadas, cada 5 a 15 minutos; máx. 120 s por ejecución).
 * Vence solicitudes y propuestas, genera recordatorios 24 h / 1 h, avisos de cierre del registro
 * privado y de denuncias atrasadas, y procesa la cola de correo con reintentos (15 y 60 min).
 * Uso: php bin/cron.php
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';
set_time_limit(100);

$lock = fopen(APP_ROOT . '/storage/cron.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    fwrite(STDOUT, "Otra ejecución está en curso.\n");
    exit(0);
}
runHousekeeping(true);
fwrite(STDOUT, '[' . gmdate('c') . "] Tareas completadas.\n");
flock($lock, LOCK_UN);
