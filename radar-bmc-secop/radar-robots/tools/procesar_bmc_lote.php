<?php
/**
 * Procesamiento masivo BMC para Radar.
 * Ejecutar manualmente desde Plesk > Scheduled Tasks > Run Now.
 * No crear una tarea recurrente.
 */

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);
set_time_limit(300);

try {
    $root = dirname(__DIR__);

    $configFile = $root . '/config.php';
    $dbFile = $root . '/db.php';
    $clasificadorFile = $root . '/lib/ClasificadorComercial.php';

    foreach ([$configFile, $dbFile, $clasificadorFile] as $file) {
        if (!is_file($file)) {
            throw new RuntimeException('No se encontró un archivo requerido: ' . basename($file));
        }
    }

    $cfg = require $configFile;
    require_once $dbFile;
    require_once $clasificadorFile;

    $pdo = db($cfg);
    $clasificador = new ClasificadorComercial($pdo);

    // Límite superior permitido por la clase: 1.000 registros.
    $resultado = $clasificador->clasificarPendientes('BMC', 1000);

    echo "PROCESAMIENTO MASIVO BMC\n";
    echo "========================\n";
    echo "Revisados: " . (int)$resultado['revisados'] . "\n";
    echo "Clasificados automáticamente: " . (int)$resultado['clasificados'] . "\n";
    echo "Para revisión: " . (int)$resultado['revision'] . "\n";
    echo "Sin coincidencia: " . (int)$resultado['sin_coincidencia'] . "\n";
    echo "Errores: " . count($resultado['errores']) . "\n";

    if (!empty($resultado['errores'])) {
        echo "\nDetalle de errores:\n";
        foreach (array_slice($resultado['errores'], 0, 20) as $error) {
            echo "- ID " . (int)$error['proceso_id'] . ": "
                . preg_replace('/[\r\n]+/', ' ', (string)$error['error']) . "\n";
        }
        if (count($resultado['errores']) > 20) {
            echo "... y " . (count($resultado['errores']) - 20) . " errores adicionales.\n";
        }
    }

    echo "\nProceso terminado.\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo "ERROR EN PROCESAMIENTO BMC: "
        . preg_replace('/[\r\n]+/', ' ', $e->getMessage()) . "\n";
    exit(1);
}
