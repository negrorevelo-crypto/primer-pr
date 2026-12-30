<?php
/**
 * Diagnóstico de solo lectura del clasificador comercial.
 * Ubicación: radar-robots/tools/probar_clasificador.php
 * Eliminar este archivo después de completar las pruebas.
 */
declare(strict_types=1);

header('Content-Type: text/plain; charset=utf-8');

try {
    $raiz = dirname(__DIR__);

    $cfg = require $raiz . '/config.php';
    require_once $raiz . '/db.php';
    require_once $raiz . '/lib/ClasificadorComercial.php';

    date_default_timezone_set($cfg['tz'] ?? 'America/Bogota');

    $pdo = db($cfg);

    echo "DIAGNOSTICO DEL CLASIFICADOR COMERCIAL\n";
    echo "--------------------------------------\n";
    echo "1. Conexion a la base de datos: OK\n";

    $conteo = $pdo->query("
        SELECT
            COUNT(*) AS total_terminos,
            COUNT(DISTINCT categoria_id) AS subcategorias_con_terminos
        FROM radar_categoria_terminos
        WHERE activo = 1
    ")->fetch(PDO::FETCH_ASSOC);

    $categorias = $pdo->query("
        SELECT COUNT(*)
        FROM radar_categorias
        WHERE activo = 1 AND nivel = 2
    ")->fetchColumn();

    echo "2. Terminos activos: " . (int)$conteo['total_terminos'] . "\n";
    echo "3. Subcategorias con terminos: " . (int)$conteo['subcategorias_con_terminos'] . "\n";
    echo "4. Subcategorias activas en catalogo: " . (int)$categorias . "\n";

    // Instanciar la clase comprueba que puede leer y cargar el diccionario.
    $clasificador = new ClasificadorComercial($pdo);
    echo "5. Carga del diccionario por el clasificador: OK\n";

    $tabla = $pdo->query("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND table_name = 'radar_clasificaciones'
    ")->fetchColumn();

    if ((int)$tabla === 1) {
        echo "6. Tabla radar_clasificaciones: EXISTE\n";
    } else {
        echo "6. Tabla radar_clasificaciones: AUN NO EXISTE\n";
        echo "   No se ha ejecutado ninguna clasificacion ni se han modificado procesos.\n";
    }

    echo "\nDIAGNOSTICO FINAL: COMPLETADO. SOLO SE REALIZARON LECTURAS.\n";

} catch (Throwable $e) {
    http_response_code(500);
    echo "ERROR EN EL DIAGNOSTICO\n";
    echo $e->getMessage() . "\n";
}
