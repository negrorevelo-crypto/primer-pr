<?php
/**
 * Resumen compacto de la clasificación SECOP 4337.
 * Solo lectura; no modifica datos.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$raiz = dirname(__DIR__);

try {
    $cfg = require $raiz . '/config.php';
    require_once $raiz . '/db.php';
    $pdo = db($cfg);

    $sql = "
        SELECT r.fuente, r.proceso_id, r.categoria_id, r.subcategoria_id,
               r.puntaje, r.confianza, r.estado, r.terminos_encontrados,
               c.nombre AS categoria, s.nombre AS subcategoria,
               p.objeto
        FROM radar_clasificaciones r
        LEFT JOIN radar_categorias c ON c.id = r.categoria_id
        LEFT JOIN radar_categorias s ON s.id = r.subcategoria_id
        LEFT JOIN procesos p ON p.id = r.proceso_id AND p.fuente = r.fuente
        WHERE r.fuente = 'SECOP' AND r.proceso_id = 4337
        LIMIT 1
    ";
    $r = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC);

    if (!$r) {
        throw new RuntimeException("No existe clasificación guardada para SECOP 4337.");
    }

    echo "RESULTADO SECOP 4337\n";
    echo "Categoria: " . ($r['categoria'] ?? 'NULL') . "\n";
    echo "Subcategoria: " . ($r['subcategoria'] ?? 'NULL') . "\n";
    echo "Puntaje: " . $r['puntaje'] . "\n";
    echo "Confianza: " . $r['confianza'] . "%\n";
    echo "Estado: " . $r['estado'] . "\n";
    echo "Terminos encontrados: " . $r['terminos_encontrados'] . "\n";
    echo "Objeto (primeros 180 caracteres): " . mb_substr((string)$r['objeto'], 0, 180, 'UTF-8') . "\n";
    echo "CONSULTA COMPLETADA. SOLO LECTURA.\n";

} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
