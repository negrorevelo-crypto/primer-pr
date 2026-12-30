<?php

$url = 'https://mcp.bolsamercantil.com.co/Administracion.aspx?Opcion=CON_C';

$cookieFile = sys_get_temp_dir() . '/bmc_consulta_' . md5($url) . '.txt';

function curlRequest($url, ?array $post, $cookieFile) {

    $ch = curl_init($url);

    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_USERAGENT =>
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) RadarBMC/1.0',
        CURLOPT_HTTPHEADER => [
            'Accept: text/html,application/xhtml+xml',
            'Accept-Language: es-CO,es;q=0.9'
        ]
    ];

    if ($post !== null) {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = http_build_query($post);
    }

    curl_setopt_array($ch, $opts);

    $body = curl_exec($ch);

    if ($body === false) {
        die("ERROR CURL: " . curl_error($ch));
    }

    $info = curl_getinfo($ch);

    curl_close($ch);

    return [$body, $info];
}


/*
 * =========================================================
 * 1. GET INICIAL
 * =========================================================
 */

[$html, $info] = curlRequest(
    $url,
    null,
    $cookieFile
);

if (($info['http_code'] ?? 0) != 200) {
    die("GET HTTP ERROR: " . ($info['http_code'] ?? ''));
}


/*
 * =========================================================
 * 2. EXTRAER CAMPOS HIDDEN
 * =========================================================
 */

$post = [];

preg_match_all(
    '/<input[^>]+type=["\']hidden["\'][^>]*>/i',
    $html,
    $hiddenTags
);

foreach ($hiddenTags[0] as $tag) {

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

        $post[$name] = $value;
    }
}


/*
 * =========================================================
 * 3. EXTRAER SELECTS
 * =========================================================
 */

$prev = libxml_use_internal_errors(true);

$dom = new DOMDocument();

$dom->loadHTML(
    '<?xml encoding="utf-8" ?>' . $html
);

libxml_clear_errors();

libxml_use_internal_errors($prev);

$xp = new DOMXPath($dom);

foreach ($xp->query('//select[@name]') as $select) {

    $name = $select->getAttribute('name');

    $option = $xp
        ->query('./option[@selected]', $select)
        ->item(0);

    if (!$option) {

        $option = $xp
            ->query('./option', $select)
            ->item(0);
    }

    if ($option) {

        $post[$name] =
            $option->getAttribute('value');
    }
}


/*
 * =========================================================
 * 4. FECHAS
 * =========================================================
 */

$post['txtFechaDesde'] = '2026-09-25';
$post['txtFechaHasta'] = '2026-09-28';


/*
 * =========================================================
 * 5. BOTÓN CONSULTAR
 * ========================================================= */

$post['btnConsultar'] = 'Consultar';


/*
 * IMPORTANTE:
 * No usamos __EVENTTARGET.
 *
 * El botón Consultar es un submit normal.
 */

$post['__EVENTTARGET'] = '';
$post['__EVENTARGUMENT'] = '';


/*
 * =========================================================
 * 6. GUARDAR EXACTAMENTE LO QUE VAMOS A ENVIAR
 * =========================================================
 */

$debug = '';

$debug .= "=== POST ENVIADO A BMC ===\n\n";

foreach ($post as $key => $value) {

    if (
        $key === '__VIEWSTATE'
    ) {

        $debug .=
            $key . " = [VIEWSTATE - " .
            strlen($value) .
            " caracteres]\n";

    } else {

        $debug .=
            '[' . $key . '] => ' .
            $value .
            "\n";
    }
}

file_put_contents(
    __DIR__ . '/../bmc_consulta_post.txt',
    $debug
);


/*
 * =========================================================
 * 7. EJECUTAR POST
 * =========================================================
 */

[$res, $postInfo] = curlRequest(
    $url,
    $post,
    $cookieFile
);


/*
 * =========================================================
 * 8. GUARDAR RESPUESTA COMPLETA
 * =========================================================
 */

file_put_contents(
    __DIR__ . '/../bmc_consulta_respuesta.html',
    $res
);


/*
 * =========================================================
 * 9. ANALIZAR RESPUESTA
 * =========================================================
 */

$analisis = '';

$analisis .= "=== RESPUESTA BMC ===\n\n";

$analisis .=
    "HTTP: " .
    ($postInfo['http_code'] ?? '') .
    "\n";

$analisis .=
    "LONGITUD: " .
    strlen($res) .
    "\n\n";


if (stripos($res, 'grvPublicaciones') !== false) {

    $analisis .=
        "GRV_PUBLICACIONES: SI\n";

} else {

    $analisis .=
        "GRV_PUBLICACIONES: NO\n";
}


if (
    stripos(
        $res,
        'No hay resultados para su consulta'
    ) !== false
) {

    $analisis .=
        "MENSAJE SIN RESULTADOS: SI\n";

} else {

    $analisis .=
        "MENSAJE SIN RESULTADOS: NO\n";
}


if (
    stripos($res, 'Total registros:') !== false
) {

    $analisis .=
        "TOTAL REGISTROS: SI\n";

} else {

    $analisis .=
        "TOTAL REGISTROS: NO\n";
}


/*
 * Buscar cantidad de filas de grvPublicaciones
 */

if (
    preg_match(
        '/<table[^>]+id=["\']grvPublicaciones["\'][^>]*>(.*?)<\/table>/is',
        $res,
        $m
    )
) {

    $tabla = $m[1];

    preg_match_all(
        '/<tr\b/i',
        $tabla,
        $rows
    );

    $analisis .=
        "FILAS grvPublicaciones: " .
        count($rows[0]) .
        "\n";

} else {

    $analisis .=
        "FILAS grvPublicaciones: 0\n";
}


/*
 * Buscar las fechas que devuelve BMC
 */

foreach (
    ['txtFechaDesde', 'txtFechaHasta']
    as $campo
) {

    if (
        preg_match(
            '/name=["\']' .
            preg_quote($campo, '/') .
            '["\'][^>]*value=["\']([^"\']*)["\']/i',
            $res,
            $m
        )
    ) {

        $analisis .=
            $campo .
            " respuesta = [" .
            html_entity_decode($m[1]) .
            "]\n";

    } else {

        $analisis .=
            $campo .
            " respuesta = NO ENCONTRADO\n";
    }
}


/*
 * Buscar errores/validaciones
 */

if (
    stripos($res, 'Revise el formato') !== false
) {

    $analisis .=
        "VALIDACION FECHA: SI\n";

} else {

    $analisis .=
        "VALIDACION FECHA: NO\n";
}


/*
 * Guardar análisis
 */

file_put_contents(
    __DIR__ . '/../bmc_consulta_analisis.txt',
    $analisis
);


echo "DIAGNOSTICO TERMINADO\n\n";

echo "Post enviado:\n";
echo "D:\\inetpub\\vhosts\\revelco.com.co\\bmc_consulta_post.txt\n\n";

echo "Respuesta:\n";
echo "D:\\inetpub\\vhosts\\revelco.com.co\\bmc_consulta_respuesta.html\n\n";

echo "Analisis:\n";
echo "D:\\inetpub\\vhosts\\revelco.com.co\\bmc_consulta_analisis.txt\n";