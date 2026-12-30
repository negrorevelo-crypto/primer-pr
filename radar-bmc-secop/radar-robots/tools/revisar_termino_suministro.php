<?php
/**
 * Revisa en qué subcategorías está registrado el término genérico "suministro".
 * Solo lectura; no modifica el diccionario.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$raiz = dirname(__DIR__);

try {
    $cfg = require $raiz . '/config.php';
    require_once $raiz . '/db.php';
    $pdo = db($cfg);

    $sql = "
        SELECT t.id AS termino_id, t.termino, t.tipo, t.peso, t.activo,
               s.id AS subcategoria_id, s.nombre AS subcategoria,
               p.nombre AS categoria
        FROM radar_categoria_terminos t
        INNER JOIN radar_categorias s ON s.id = t.categoria_id
        LEFT JOIN radar_categorias p ON p.id = s.categoria_padre_id
        WHERE LOWER(TRIM(t.termino)) = 'suministro'
        ORDER BY p.nombre, s.nombre
    ";

    $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    echo "REVISION DEL TERMINO: SUMINISTRO\n";
    echo "================================\n";
    echo "Coincidencias encontradas: " . count($filas) . "\n";

    foreach ($filas as $f) {
        echo "\nID término: " . $f['termino_id'] . "\n";
        echo "Término: " . $f['termino'] . "\n";
        echo "Tipo: " . $f['tipo'] . "\n";
        echo "Peso: " . $f['peso'] . "\n";
        echo "Activo: " . $f['activo'] . "\n";
        echo "Categoría: " . ($f['categoria'] ?? 'Sin categoría padre') . "\n";
        echo "Subcategoría: " . $f['subcategoria'] . "\n";
        echo "ID subcategoría: " . $f['subcategoria_id'] . "\n";
    }

    echo "\nCONSULTA COMPLETADA. SOLO LECTURA.\n";

} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
