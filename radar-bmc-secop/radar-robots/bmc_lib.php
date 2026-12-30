<?php
/**
 * Radar BMC — funciones comunes del módulo Transparencia.
 */
require_once __DIR__ . '/bmc_config.php';

function bmc_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . BMC_DB_HOST . ';dbname=' . BMC_DB_NAME . ';charset=utf8mb4',
            BMC_DB_USER, BMC_DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

function bmc_log(string $nivel, string $msg): void {
    echo date('Y-m-d H:i:s') . " [$nivel] $msg\n";
    try {
        bmc_db()->prepare('INSERT INTO bmc_log (nivel, mensaje) VALUES (?, ?)')->execute([$nivel, mb_substr($msg, 0, 2000)]);
    } catch (Throwable $e) { /* la tabla puede no existir aún */ }
}

/** Texto sin tildes, minúsculas, espacios simples. */
function bmc_norm(?string $s): string {
    $s = trim((string)$s);
    if ($s === '') return '';
    $s = mb_strtolower($s, 'UTF-8');
    $s = strtr($s, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n']);
    return preg_replace('/\s+/', ' ', $s);
}

/* ------------------------------------------------------------------ HTTP */

function bmc_http(string $url, string $metodo = 'GET', array $headers = [], ?string $body = null, ?string $cookieFile = null): array {
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 40,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_ENCODING       => '',
        CURLOPT_CUSTOMREQUEST  => $metodo,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_USERAGENT      => BMC_USER_AGENT,
    ];
    if ($body !== null && $metodo !== 'GET') $opts[CURLOPT_POSTFIELDS] = $body;
    if ($cookieFile) { $opts[CURLOPT_COOKIEJAR] = $cookieFile; $opts[CURLOPT_COOKIEFILE] = $cookieFile; }
    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    $info = curl_getinfo($ch);
    $err  = curl_error($ch);
    curl_close($ch);
    return ['codigo' => (int)$info['http_code'], 'cuerpo' => $resp === false ? '' : $resp,
            'tipo' => (string)($info['content_type'] ?? ''), 'error' => $err];
}

/**
 * Lee un archivo con la petición copiada de Chrome ("Copy as cURL (bash)")
 * y devuelve url, método, cabeceras y cuerpo.
 */
function bmc_leer_curl(string $archivo): array {
    $txt = file_get_contents($archivo);
    if ($txt === false || stripos($txt, 'curl') === false) throw new RuntimeException("El archivo $archivo no contiene un comando curl.");
    // Une líneas cortadas con "\" (bash) o "^" (cmd de Windows).
    $txt = preg_replace("/[\\\\^]\r?\n/", ' ', $txt);
    $tok = [];
    preg_match_all("/'((?:[^'\\\\]|\\\\.|'\\\\'')*)'|\"((?:[^\"\\\\]|\\\\.)*)\"|\\$'((?:[^'\\\\]|\\\\.)*)'|(\\S+)/s", $txt, $m, PREG_SET_ORDER);
    foreach ($m as $x) {
        if (isset($x[4]) && $x[4] !== '') $tok[] = $x[4];
        elseif (isset($x[3]) && $x[3] !== '') $tok[] = stripcslashes($x[3]);
        elseif (isset($x[2]) && $x[2] !== '') $tok[] = stripslashes($x[2]);
        else $tok[] = str_replace("'\\''", "'", $x[1] ?? '');
    }
    $url = ''; $metodo = null; $headers = []; $body = null;
    for ($i = 0; $i < count($tok); $i++) {
        $t = $tok[$i];
        if ($t === 'curl') continue;
        if (in_array($t, ['-X', '--request'], true))  { $metodo = strtoupper($tok[++$i]); continue; }
        if (in_array($t, ['-H', '--header'], true))   { $headers[] = $tok[++$i]; continue; }
        if (in_array($t, ['-b', '--cookie'], true))   { $headers[] = 'Cookie: ' . $tok[++$i]; continue; }
        if (in_array($t, ['--data-raw', '--data', '-d', '--data-binary', '--data-ascii'], true)) { $body = $tok[++$i]; continue; }
        if ($t[0] === '-') continue; // --compressed, etc.
        if ($url === '' && preg_match('#^https?://#', $t)) $url = $t;
    }
    if ($url === '') throw new RuntimeException("No se encontró la URL en $archivo.");
    // Quitar cabeceras que cURL calcula solo o que caducan.
    $headers = array_values(array_filter($headers, fn($h) => !preg_match('/^(content-length|host|cookie|accept-encoding)\s*:/i', $h)));
    return ['url' => $url, 'metodo' => $metodo ?? ($body !== null ? 'POST' : 'GET'), 'headers' => $headers, 'body' => $body];
}

/** Campos ocultos de ASP.NET (__VIEWSTATE, __EVENTVALIDATION, ...) de una página. */
function bmc_campos_ocultos(string $html): array {
    $out = [];
    if (preg_match_all('/<input[^>]+type="hidden"[^>]*>/i', $html, $m)) {
        foreach ($m[0] as $inp) {
            if (preg_match('/name="([^"]+)"/i', $inp, $n)) {
                preg_match('/value="([^"]*)"/i', $inp, $v);
                $out[$n[1]] = html_entity_decode($v[1] ?? '', ENT_QUOTES);
            }
        }
    }
    return $out;
}

/**
 * Ejecuta una petición guardada. Antes abre la página para obtener cookies de sesión
 * y, si el cuerpo trae __VIEWSTATE u otros campos ocultos, los reemplaza por valores frescos.
 */
function bmc_ejecutar_peticion(array $p): array {
    $cookies = tempnam(sys_get_temp_dir(), 'bmc');
    $pagina = bmc_http(BMC_URL_PAGINA, 'GET', [], null, $cookies);
    if ($pagina['codigo'] !== 200) {
        @unlink($cookies);
        throw new RuntimeException('La página de Transparencia respondió HTTP ' . $pagina['codigo'] . ' ' . $pagina['error']);
    }
    $body = $p['body'];
    if ($body !== null && strpos($body, '__VIEWSTATE') !== false) {
        parse_str($body, $campos);
        foreach (bmc_campos_ocultos($pagina['cuerpo']) as $k => $v) {
            if (array_key_exists($k, $campos)) $campos[$k] = $v;
        }
        $body = http_build_query($campos);
    }
    sleep(BMC_PAUSA);
    $r = bmc_http($p['url'], $p['metodo'], $p['headers'], $body, $cookies);
    @unlink($cookies);
    return $r;
}

/**
 * Ejecuta la petición y, si su cuerpo JSON trae parámetros de paginación, recorre las páginas.
 * Devuelve ['filas' => [...], 'paginas' => n, 'aviso' => texto|null].
 */
function bmc_traer_todo(array $p, int $segundosMax = 80): array {
    $t0 = time();
    $r = bmc_ejecutar_peticion($p);
    if ($r['codigo'] !== 200) throw new RuntimeException("HTTP {$r['codigo']} {$r['error']}");
    $filas = bmc_extraer_filas($r['cuerpo']);
    $aviso = null;

    $json = $p['body'] !== null ? json_decode($p['body'], true) : null;
    $kPag = $kIni = $kTam = null;
    if (is_array($json)) {
        foreach (array_keys($json) as $k) {
            $n = bmc_norm(str_replace('_', '', $k));
            if (in_array($n, ['pagina', 'numeropagina', 'paginaactual', 'page', 'pageindex', 'pagenumber'], true)) $kPag = $k;
            if (in_array($n, ['start', 'inicio', 'desde', 'offset', 'skip'], true)) $kIni = $k;
            if (in_array($n, ['tamanopagina', 'registrosporpagina', 'pagesize', 'length', 'cantidad', 'top', 'limit', 'take'], true)) $kTam = $k;
        }
    }
    $paginas = 1;
    if (($kPag || $kIni) && $filas) {
        $tam = $kTam ? max(1, (int)$json[$kTam]) : count($filas);
        $vistos = array_flip(array_map(fn($f) => json_encode($f), $filas));
        while (count($filas) % $tam === 0 && $paginas < 50 && time() - $t0 < $segundosMax) {
            $b = $json;
            if ($kPag) $b[$kPag] = (int)$json[$kPag] + $paginas;
            if ($kIni) $b[$kIni] = (int)$json[$kIni] + $paginas * $tam;
            $r = bmc_ejecutar_peticion(['body' => json_encode($b, JSON_UNESCAPED_UNICODE)] + $p);
            $nuevas = $r['codigo'] === 200 ? bmc_extraer_filas($r['cuerpo']) : [];
            $agregadas = 0;
            foreach ($nuevas as $f) { $h = json_encode($f); if (!isset($vistos[$h])) { $vistos[$h] = 1; $filas[] = $f; $agregadas++; } }
            $paginas++;
            if ($agregadas === 0 || count($nuevas) < $tam) break;
        }
    } elseif (in_array(count($filas), [10, 20, 25, 50, 100], true)) {
        $aviso = 'La respuesta trae exactamente ' . count($filas) . ' filas y la petición no tiene parámetros de página. '
               . 'Verifique en el portal que ese sea el total real.';
    }
    return ['filas' => $filas, 'paginas' => $paginas, 'aviso' => $aviso, 'bytes' => strlen($r['cuerpo']), 'tipo' => $r['tipo'], 'ultimo' => $r];
}

/* ------------------------------------------------------ Lectura de datos */

/** Busca en una respuesta JSON la lista de filas más grande (array de objetos). */
function bmc_buscar_filas_json($d): array {
    if (is_string($d)) {
        $t = trim($d);
        if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
            $x = json_decode($t, true);
            if ($x !== null) return bmc_buscar_filas_json($x);
        }
        return [];
    }
    if (!is_array($d)) return [];
    $mejor = [];
    $esLista = array_is_list($d) && $d && is_array($d[0] ?? null) && !array_is_list($d[0]);
    if ($esLista) $mejor = $d;
    foreach ($d as $v) {
        if (is_array($v) || is_string($v)) {
            $c = bmc_buscar_filas_json($v);
            if (count($c) > count($mejor)) $mejor = $c;
        }
    }
    return $mejor;
}

/** Filas de la tabla HTML (por si el portal devuelve HTML en vez de JSON). */
function bmc_filas_html(string $html): array {
    $filas = [];
    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    if (!$dom->loadHTML('<?xml encoding="utf-8"?>' . $html)) return [];
    foreach ($dom->getElementsByTagName('tr') as $tr) {
        $tds = $tr->getElementsByTagName('td');
        if ($tds->length < 6) continue;
        $c = [];
        foreach ($tds as $td) $c[] = trim(preg_replace('/\s+/', ' ', $td->textContent));
        if (!preg_match('/\d{4}[\/-]\d{2}[\/-]\d{2}|\d{2}\/\d{2}\/\d{4}/', $c[0])) continue;
        $filas[] = ['fecha apertura' => $c[0], 'consecutivo proceso' => $c[1], 'entidad estatal' => $c[2],
                    'producto o servicio' => $c[3], 'sociedad comisionista compradora' => $c[4], 'estado del proceso' => $c[5]];
    }
    return $filas;
}

/** Convierte la respuesta del portal (JSON o HTML) en filas. */
function bmc_extraer_filas(string $cuerpo): array {
    $t = ltrim($cuerpo);
    if ($t !== '' && ($t[0] === '{' || $t[0] === '[')) {
        $j = json_decode($t, true);
        if ($j !== null) return bmc_buscar_filas_json($j);
    }
    return bmc_filas_html($cuerpo);
}

/**
 * Mapea una fila del portal a nuestras columnas.
 * Primero busca el nombre exacto del campo; solo si no existe, busca por coincidencia parcial
 * (ignorando campos Id*, *String y *Format, que son códigos o textos de formato).
 * Campos reales del portal (diagnóstico 29/09/2026): Id, IdEntidad, Entidad, Sociedad, Consecutivo,
 * FechaApertura, FechaAperturaString, IdProducto, Producto, Presupuesto, PresupuestoFormat,
 * IdEstado, Estado, EstadosConvocatoriaRueda, EstadoProceso.
 */
function bmc_mapear(array $fila): array {
    $claves = [
        'id_bmc'      => ['id'],
        'consecutivo' => ['consecutivo', 'consecutivoproceso', 'numeroproceso'],
        'fecha'       => ['fechaapertura', 'fechaaperturastring', 'fecha'],
        'entidad'     => ['entidad', 'entidadestatal', 'nombreentidad'],
        'producto'    => ['producto', 'productoservicio', 'nombreproducto'],
        'scb'         => ['sociedad', 'sociedadcomisionista', 'scb', 'scbcompradora'],
        'estado'      => ['estadoproceso', 'estado'],
        'presupuesto' => ['presupuesto'],
    ];
    $plano = [];
    foreach ($fila as $k => $v) if (!is_array($v)) $plano[bmc_norm(str_replace([' ', '-', '_'], '', (string)$k))] = $v;
    $vacio = fn($v) => $v === null || trim((string)$v) === '';
    $out = [];
    foreach ($claves as $campo => $lista) {
        $out[$campo] = null;
        foreach ($lista as $c) {                       // 1) nombre exacto
            if (array_key_exists($c, $plano)) { $out[$campo] = $vacio($plano[$c]) ? null : trim((string)$plano[$c]); continue 2; }
        }
        if ($campo === 'id_bmc') continue;
        foreach ($lista as $c) {                       // 2) coincidencia parcial
            foreach ($plano as $k => $v) {
                if (str_starts_with($k, 'id') || str_ends_with($k, 'string') || str_ends_with($k, 'format')) continue;
                if ($campo === 'estado' && str_contains($k, 'rueda')) continue;
                if (str_contains($k, $c) && !$vacio($v)) { $out[$campo] = trim((string)$v); continue 3; }
            }
        }
    }
    $out['fecha'] = bmc_fecha($out['fecha']);
    // Antes de la rueda de selección el portal no publica la SCB (llega vacía o con un texto fijo).
    if ($out['scb'] && str_starts_with(bmc_norm($out['scb']), 'esta informacion')) $out['scb'] = null;
    $out['presupuesto'] = is_numeric($out['presupuesto']) ? (float)$out['presupuesto']
        : (($n = preg_replace('/[^\d]/', '', (string)$out['presupuesto'])) !== '' ? (float)$n : null);
    return $out;
}

function bmc_fecha(?string $s): ?string {
    if (!$s) return null;
    if (preg_match('/\/Date\((\d+)/', $s, $m)) return date('Y-m-d', intdiv((int)$m[1], 1000));
    if (preg_match('/(\d{4})[\/-](\d{1,2})[\/-](\d{1,2})/', $s, $m)) return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
    if (preg_match('/(\d{1,2})\/(\d{1,2})\/(\d{4})/', $s, $m)) return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
    return null;
}
