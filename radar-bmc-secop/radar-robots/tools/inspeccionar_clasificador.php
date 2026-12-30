<?php
/**
 * Inspección segura de la clase ClasificadorComercial.
 * No clasifica procesos ni modifica la base de datos.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$raiz = dirname(__DIR__);
require_once $raiz . '/lib/ClasificadorComercial.php';

echo "INSPECCION DE CLASIFICADOR COMERCIAL\n";
echo "====================================\n";

try {
    $ref = new ReflectionClass('ClasificadorComercial');
    echo "Clase encontrada: SI\n";
    echo "Métodos públicos disponibles:\n";

    foreach ($ref->getMethods(ReflectionMethod::IS_PUBLIC) as $metodo) {
        if ($metodo->getDeclaringClass()->getName() !== 'ClasificadorComercial') {
            continue;
        }

        $parametros = [];
        foreach ($metodo->getParameters() as $parametro) {
            $texto = '$' . $parametro->getName();
            if ($parametro->isOptional()) {
                $texto .= ' (opcional)';
            }
            $parametros[] = $texto;
        }

        echo "- " . $metodo->getName() . "(" . implode(', ', $parametros) . ")\n";
    }

    echo "\nINSPECCION COMPLETADA. NO SE MODIFICARON DATOS.\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
