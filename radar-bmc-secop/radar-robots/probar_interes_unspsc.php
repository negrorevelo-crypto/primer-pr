<?php

$cfg = require __DIR__ . '/config.php';

require __DIR__ . '/db.php';
require __DIR__ . '/lib/Interes.php';

$pdo = db($cfg);

$proceso = [
    'unspsc' => '53111600',
    'objeto' => 'Adquisición de calzado',
    'categoria' => 'Calzado'
];

$secop = new Interes($pdo, 'secop');
$bmc   = new Interes($pdo, 'bmc');

$resultadoSecop = $secop->coincide($proceso);
$resultadoBmc = $bmc->coincide($proceso);

echo "PRUEBA DE SEPARACIÓN DE EXCLUSIONES\n";
echo "Código UNSPSC: 53111600\n\n";

echo "SECOP: " .
    ($resultadoSecop ? 'DE INTERÉS' : 'NO DE INTERÉS') . "\n";

echo "BMC: " .
    ($resultadoBmc ? 'DE INTERÉS' : 'NO DE INTERÉS') . "\n";

if (!$resultadoSecop && $resultadoBmc) {
    echo "\nPRUEBA SUPERADA: los alcances funcionan independientemente.\n";
} else {
    echo "\nREVISAR: resultado diferente al esperado.\n";
}