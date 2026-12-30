<?php

$url = 'https://mcp.bolsamercantil.com.co/Administracion.aspx?Opcion=CON_C';

$cookieFile = sys_get_temp_dir() . '/bmc_diag_' . md5($url) . '.txt';

function curlGet($url, $cookieFile) {

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
        CURLOPT_HTTPHEADER => [
            'Accept: text/html,application/xhtml+xml',
            'Accept-Language: es-CO,es;q=0.9'
        ]
    ]);

    $html = curl_exec($ch);

    if ($html === false) {
        die("ERROR CURL: " . curl_error($ch));
    }

    $info = curl_getinfo($ch);

    curl_close($ch);

    return [$html, $info];
}


function hiddenFields($html) {

    $out = [];

    preg_match_all(
        '/<input[^>]+type=["\']hidden["\'][^>]*>/i',
        $html,
        $matches
    );

    foreach ($matches[0] as $tag) {

        if (
            preg_match('/name=["\']([^"\']+)["\']/i', $tag, $n)
        ) {

            $name = html_entity_decode($n[1]);

            $value = '';

            if (
                preg_match('/value=["\']([^"\']*)["\']/is', $tag, $v)
            ) {
                $value = html_entity_decode($v[1]);
            }

            $out[$name] = $value;
        }
    }

    return $out;
}


function postRequest($url, $post, $cookieFile) {

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($post),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: text/html,application/xhtml+xml',
            'Accept-Language: es-CO,es;q=0.9'
        ]
    ]);

    $html = curl_exec($ch);

    if ($html === false) {
        die("ERROR POST CURL: " . curl_error($ch));
    }

    $info = curl_getinfo($ch);

    curl_close($ch);

    return [$html, $info];
}


/*
 * ---------------------------------------------------------
 * 1. GET INICIAL
 * ---------------------------------------------------------
 */

[$html, $info] = curlGet($url, $cookieFile);

$hidden = hiddenFields($html);

$out = '';

$out .= "=== GET INICIAL ===\n";
$out .= "HTTP: " . ($info['http_code'] ?? '') . "\n";
$out .= "LONGITUD: " . strlen($html) . "\n\n";

$out .= "=== CAMPOS OCULTOS ===\n";

foreach ($hidden as $k => $v) {

    if (in_array($k, [
        '__VIEWSTATE',
        '__EVENTVALIDATION',
        '__VIEWSTATEGENERATOR'
    ])) {

        $out .= "$k = PRESENTE (" . strlen($v) . " caracteres)\n";

    } else {

        $out .= "$k = $v\n";
    }
}


/*
 * ---------------------------------------------------------
 * 2. POST COMO SI SE HUBIERA PRESIONADO
 *    EL CALENDARIO DE FECHA DESDE
 * ---------------------------------------------------------
 */

$post = $hidden;

$post['__EVENTTARGET'] = '';
$post['__EVENTARGUMENT'] = '';

$post['txtFechaDesde'] = '2026-09-25';
$post['txtFechaHasta'] = '2026-09-28';

$post['btnConsultar'] = 'Consultar';

[$resFechaDesde, $infoFechaDesde] =
    postRequest($url, $post, $cookieFile);

$out .= "\n\n=== POST btnFechaDesde ===\n";
$out .= "HTTP: " . ($infoFechaDesde['http_code'] ?? '') . "\n";
$out .= "LONGITUD: " . strlen($resFechaDesde) . "\n";

$out .= "\n=== RESULTADO txtFechaDesde ===\n";

if (
    preg_match(
        '/name=["\']txtFechaDesde["\'][^>]*value=["\']([^"\']*)["\']/i',
        $resFechaDesde,
        $m
    )
) {
    $out .= "txtFechaDesde = " . html_entity_decode($m[1]) . "\n";
} else {
    $out .= "txtFechaDesde NO ENCONTRADO\n";
}


/*
 * Guardar respuesta para inspección.
 */

file_put_contents(
    __DIR__ . '/../bmc_calendario_post_desde.html',
    $resFechaDesde
);


/*
 * ---------------------------------------------------------
 * 3. BUSCAR SI AHORA APARECE ALGÚN CAMBIO
 * ---------------------------------------------------------
 */

$terminos = [
    'txtFechaDesde',
    'txtFechaHasta',
    'btnFechaDesde',
    'btnFechaHasta',
    '__EVENTTARGET',
    '__VIEWSTATE',
    'CalendarBehavior'
];

$out .= "\n\n=== ELEMENTOS EN RESPUESTA ===\n";

foreach ($terminos as $termino) {

    $pos = stripos($resFechaDesde, $termino);

    if ($pos === false) {

        $out .= "$termino = NO\n";

    } else {

        $inicio = max(0, $pos - 250);

        $fragmento = substr(
            $resFechaDesde,
            $inicio,
            700
        );

        $out .= "\n--- $termino ---\n";
        $out .= $fragmento . "\n";
    }
}


/*
 * ---------------------------------------------------------
 * GUARDAR RESULTADO
 * ---------------------------------------------------------
 */

$archivo = __DIR__ . '/../bmc_calendario_post.txt';

file_put_contents($archivo, $out);

echo "DIAGNOSTICO TERMINADO\n";
echo "Archivo:\n";
echo $archivo . "\n";