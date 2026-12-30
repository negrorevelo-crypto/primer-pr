<?php
/**
 * Revisión de términos de la subcategoría 49.
 * Solo lectura. No modifica la base de datos.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

$raiz = dirname(__DIR__);

try {
    $cfg = require $raiz . '/config.php';
    require_once $raiz . '/db.php';

    $pdo = db($cfg);

    $sql = "
        SELECT
            t.id,
            t.termino,
            t.tipo,
            t.peso,
            t.activo,
            s.nombre AS subcategoria,
            p.nombre AS categoria
        FROM radar_categoria_terminos t
        INNER JOIN radar_categorias s
            ON s.id = t.categoria_id
        LEFT JOIN radar_categorias p
            ON p.id = s.categoria_padre_id
        WHERE t.categoria_id = 49
        ORDER BY t.activo DESC, t.tipo, t.peso DESC, t.termino
    ";

    $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    echo "DICCIONARIO DE LA SUBCATEGORIA 49\n";
    echo "=================================\n";

    echo "Categoria: " .
        ($filas[0]['categoria'] ?? 'No encontrada') . "\n";

    echo "Subcategoria: " .
        ($filas[0]['subcategoria'] ?? 'No encontrada') . "\n";

    echo "Total de terminos: " . count($filas) . "\n";

    foreach ($filas as $f) {
        echo "\nID: " . $f['id'] . "\n";
        echo "Termino: " . $f['termino'] . "\n";
        echo "Tipo: " . $f['tipo'] . "\n";
        echo "Peso: " . $f['peso'] . "\n";
        echo "Activo: " . $f['activo'] . "\n";
    }

    echo "\nCONSULTA COMPLETADA. SOLO LECTURA.\n";

} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}