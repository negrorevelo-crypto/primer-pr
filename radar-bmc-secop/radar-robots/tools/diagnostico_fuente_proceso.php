<?php
/**
 * Diagnóstico de solo lectura del proceso 5946.
 * No modifica tablas ni registros.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$raiz = dirname(__DIR__);

try {
    $cfg = require $raiz . '/config.php';
    require_once $raiz . '/db.php';
    $pdo = db($cfg);

    echo "DIAGNOSTICO DE FUENTE - PROCESO 5946\n";
    echo "===================================\n";

    echo "\nValores distintos de procesos.fuente:\n";
    $fuentes = $pdo->query(
        "SELECT fuente, COUNT(*) AS cantidad
         FROM procesos
         GROUP BY fuente
         ORDER BY fuente"
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($fuentes as $f) {
        echo "- " . var_export($f['fuente'], true) . " : " . $f['cantidad'] . " registros\n";
    }

    echo "\nRegistro con id = 5946:\n";
    $stmt = $pdo->prepare(
        "SELECT id, fuente, objeto, categoria, unspsc
         FROM procesos
         WHERE id = :id
         LIMIT 1"
    );
    $stmt->execute([':id' => 5946]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$fila) {
        echo "No existe un registro con id = 5946 en la tabla procesos.\n";
    } else {
        foreach ($fila as $campo => $valor) {
            if ($campo === 'objeto' || $campo === 'categoria') {
                $valor = mb_substr((string)$valor, 0, 500, 'UTF-8');
            }
            echo $campo . ": " . ($valor === null ? "NULL" : $valor) . "\n";
        }
    }

    echo "\nDIAGNOSTICO COMPLETADO. SOLO SE REALIZARON CONSULTAS.\n";

} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
