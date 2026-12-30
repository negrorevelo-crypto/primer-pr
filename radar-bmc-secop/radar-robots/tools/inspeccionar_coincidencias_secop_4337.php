<?php
/**
 * Inspecciona coincidencias del proceso SECOP 4337.
 * Solo lectura: no clasifica ni modifica registros.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$raiz = dirname(__DIR__);

try {
    $cfg = require $raiz . '/config.php';
    require_once $raiz . '/db.php';
    $pdo = db($cfg);

    echo "REVISION DE CLASIFICACION SECOP 4337\n";
    echo "===================================\n";

    $q = $pdo->prepare(
        "SELECT id, fuente, objeto, categoria
         FROM procesos
         WHERE id = 4337 AND fuente = 'SECOP'
         LIMIT 1"
    );
    $q->execute();
    $proceso = $q->fetch(PDO::FETCH_ASSOC);
    if (!$proceso) {
        throw new RuntimeException("No se encontró SECOP 4337.");
    }

    echo "OBJETO ORIGINAL:\n" . $proceso['objeto'] . "\n";
    echo "\nCATEGORIA ORIGINAL:\n" . ($proceso['categoria'] ?? '') . "\n";

    $q = $pdo->prepare(
        "SELECT categoria_id, subcategoria_id, puntaje, confianza, estado,
                terminos_encontrados, texto_analizado
         FROM radar_clasificaciones
         WHERE fuente = 'SECOP' AND proceso_id = 4337
         LIMIT 1"
    );
    $q->execute();
    $r = $q->fetch(PDO::FETCH_ASSOC);
    if (!$r) {
        throw new RuntimeException("No existe clasificación guardada para SECOP 4337.");
    }

    echo "\nCLASIFICACION GUARDADA:\n";
    echo "Categoria ID: " . $r['categoria_id'] . "\n";
    echo "Subcategoria ID: " . $r['subcategoria_id'] . "\n";
    echo "Puntaje: " . $r['puntaje'] . "\n";
    echo "Confianza: " . $r['confianza'] . "\n";
    echo "Estado: " . $r['estado'] . "\n";
    echo "Terminos encontrados (completo):\n" . $r['terminos_encontrados'] . "\n";

    $q = $pdo->prepare(
        "SELECT c.nombre AS categoria, s.nombre AS subcategoria
         FROM radar_clasificaciones r
         LEFT JOIN radar_categorias c ON c.id = r.categoria_id
         LEFT JOIN radar_categorias s ON s.id = r.subcategoria_id
         WHERE r.fuente = 'SECOP' AND r.proceso_id = 4337
         LIMIT 1"
    );
    $q->execute();
    $n = $q->fetch(PDO::FETCH_ASSOC);
    echo "\nNOMBRE CATEGORIA: " . ($n['categoria'] ?? 'NULL') . "\n";
    echo "NOMBRE SUBCATEGORIA: " . ($n['subcategoria'] ?? 'NULL') . "\n";

    echo "\nINSPECCION COMPLETADA. SOLO LECTURA.\n";

} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
