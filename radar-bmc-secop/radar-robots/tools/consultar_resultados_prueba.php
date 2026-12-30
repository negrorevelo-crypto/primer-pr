<?php
/**
 * Consulta de solo lectura de las dos pruebas individuales.
 * No clasifica ni modifica registros.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$raiz = dirname(__DIR__);

try {
    $cfg = require $raiz . '/config.php';
    require_once $raiz . '/db.php';
    $pdo = db($cfg);

    echo "RESULTADOS GUARDADOS DE LAS PRUEBAS\n";
    echo "==================================\n";

    $stmt = $pdo->prepare(
        "SELECT rc.fuente, rc.proceso_id, rc.categoria_id, rc.subcategoria_id,
                rc.puntaje, rc.confianza, rc.estado,
                c.nombre AS categoria, s.nombre AS subcategoria,
                rc.terminos_encontrados
         FROM radar_clasificaciones rc
         LEFT JOIN radar_categorias c ON c.id = rc.categoria_id
         LEFT JOIN radar_categorias s ON s.id = rc.subcategoria_id
         WHERE (rc.fuente = 'BMC' AND rc.proceso_id = 5946)
            OR (rc.fuente = 'SECOP' AND rc.proceso_id = 4337)
         ORDER BY rc.fuente"
    );
    $stmt->execute();
    $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$filas) {
        echo "No se encontraron resultados guardados para las pruebas.\n";
    }

    foreach ($filas as $f) {
        echo "\nFUENTE: " . $f['fuente'] . "\n";
        echo "ID: " . $f['proceso_id'] . "\n";
        echo "Categoría: " . ($f['categoria'] ?? 'Sin asignar') . "\n";
        echo "Subcategoría: " . ($f['subcategoria'] ?? 'Sin asignar') . "\n";
        echo "Puntaje: " . $f['puntaje'] . "\n";
        echo "Confianza: " . $f['confianza'] . "%\n";
        echo "Estado: " . $f['estado'] . "\n";
        echo "Términos: " . ($f['terminos_encontrados'] ?? '[]') . "\n";
    }

    echo "\nCONSULTA COMPLETADA. SOLO LECTURA.\n";

} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
