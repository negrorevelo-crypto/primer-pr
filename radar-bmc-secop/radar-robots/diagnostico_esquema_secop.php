<?php

$url = 'https://www.datos.gov.co/api/views/p6dx-8zbt';

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json'
    ],
]);

$response = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP $http\n\n";

$data = json_decode($response, true);

foreach (($data['columns'] ?? []) as $col) {

    $name = $col['name'] ?? '';
    $field = $col['fieldName'] ?? '';

    if (
        stripos($name, 'Recepcion de Respuestas') !== false ||
        stripos($name, 'Recepción de Respuestas') !== false ||
        stripos($name, 'Respuesta') !== false
    ) {
        echo "NOMBRE: $name\n";
        echo "API:    $field\n";
        echo "TIPO:   " . ($col['dataTypeName'] ?? '') . "\n";
    }
}