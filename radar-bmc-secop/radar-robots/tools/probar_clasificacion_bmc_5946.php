<?php
/**
 * Prueba controlada: clasifica únicamente el proceso BMC 5946.
 * No modifica la tabla original `procesos`.
 * Guarda/actualiza únicamente su resultado en `radar_clasificaciones`.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$raiz = dirname(__DIR__);

try {
    $cfg = require $raiz . '/config.php';
    require_once $raiz . '/db.php';
    require_once $raiz . '/lib/ClasificadorComercial.php';

    $pdo = db($cfg);

    echo "PRUEBA DE CLASIFICACION INDIVIDUAL - BMC\n";
    echo "========================================\n";

    $id = 5946;

    $stmt = $pdo->prepare(
        "SELECT id, fuente, objeto, categoria
         FROM procesos
         WHERE id = :id AND fuente = 'BMC'
         LIMIT 1"
    );
    $stmt->execute([':id' => $id]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$fila) {
        throw new RuntimeException("No se encontró el proceso BMC 566.");
    }

    echo "Proceso seleccionado: ID " . $fila['id'] . "\n";
    echo "Fuente: " . $fila['fuente'] . "\n";
    echo "Objeto: " . mb_substr((string)$fila['objeto'], 0, 350, 'UTF-8') . "\n";
    echo "Categoría original: " . mb_substr((string)$fila['categoria'], 0, 250, 'UTF-8') . "\n\n";

    $clasificador = new ClasificadorComercial($pdo);
    $resultado = $clasificador->clasificarProceso('BMC', $id);

    echo "Método clasificarProceso ejecutado.\n";
    if (is_array($resultado)) {
        echo "Respuesta: " . json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    } elseif ($resultado !== null) {
        echo "Respuesta: " . (string)$resultado . "\n";
    }

    $consulta = $pdo->prepare(
        "SELECT rc.fuente, rc.proceso_id, rc.categoria_id, rc.subcategoria_id,
                rc.puntaje, rc.confianza, rc.terminos_encontrados, rc.estado,
                c.nombre AS categoria,
                s.nombre AS subcategoria
         FROM radar_clasificaciones rc
         LEFT JOIN radar_categorias c ON c.id = rc.categoria_id
         LEFT JOIN radar_categorias s ON s.id = rc.subcategoria_id
         WHERE rc.fuente = 'BMC' AND rc.proceso_id = :id
         LIMIT 1"
    );
    $consulta->execute([':id' => $id]);
    $guardado = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$guardado) {
        echo "\nADVERTENCIA: no se encontró resultado guardado para BMC / " . $id . ".\n";
        exit(2);
    }

    echo "\nRESULTADO GUARDADO\n";
    echo "Fuente: " . $guardado['fuente'] . "\n";
    echo "Proceso ID: " . $guardado['proceso_id'] . "\n";
    echo "Categoría: " . ($guardado['categoria'] ?? 'Sin asignar') . "\n";
    echo "Subcategoría: " . ($guardado['subcategoria'] ?? 'Sin asignar') . "\n";
    echo "Puntaje: " . $guardado['puntaje'] . "\n";
    echo "Confianza: " . $guardado['confianza'] . "\n";
    echo "Estado: " . $guardado['estado'] . "\n";
    echo "Términos: " . ($guardado['terminos_encontrados'] ?? '') . "\n";
    echo "\nPRUEBA COMPLETADA: se procesó únicamente BMC 5946.\n";

} catch (Throwable $e) {
    echo "\nERROR: " . $e->getMessage() . "\n";
    exit(1);
}
