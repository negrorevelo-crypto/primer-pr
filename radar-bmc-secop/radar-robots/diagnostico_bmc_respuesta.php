<?php

$url = 'https://mcp.bolsamercantil.com.co/Administracion.aspx?Opcion=CON_C';

$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_USERAGENT => 'Mozilla/5.0'
]);

$html = curl_exec($ch);

curl_close($ch);

if ($html === false || $html === '') {
    die("NO SE PUDO OBTENER LA PAGINA");
}

$out = "";

$out .= "=== CALENDARIO BMC ===\n\n";

$terminos = [
    'btnFechaDesde',
    'btnFechaHasta',
    'txtFechaDesde',
    'txtFechaHasta',
    'Calendario',
    'calendar',
    'Calendar',
    'fecha',
    'Fecha'
];

foreach ($terminos as $termino) {

    $out .= "===== " . $termino . " =====\n";

    $pos = 0;
    $encontrado = 0;

    while (($pos = stripos($html, $termino, $pos)) !== false) {

        $inicio = max(0, $pos - 500);
        $fragmento = substr($html, $inicio, 1400);

        $out .= $fragmento . "\n";
        $out .= "----------------------------------------\n";

        $pos += strlen($termino);
        $encontrado++;

        if ($encontrado >= 5) {
            break;
        }
    }

    if ($encontrado == 0) {
        $out .= "NO ENCONTRADO\n";
    }

    $out .= "\n";
}

$out .= "===== FIN =====\n";

$archivo = __DIR__ . '/bmc_calendario.txt';

file_put_contents($archivo, $out);

echo "ARCHIVO GENERADO:\n";
echo $archivo . "\n";