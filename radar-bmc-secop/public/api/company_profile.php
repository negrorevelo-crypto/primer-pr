<?php
declare(strict_types=1);

/**
 * Radar BMC-SECOP
 * Perfil empresarial por NIT.
 *
 * GET: consulta una ficha.
 * POST: crea o actualiza una ficha.
 *
 * Enriquecimiento automático desde SECOP II - Proveedores Registrados.
 * GET: consulta, completa campos vacíos y guarda automáticamente.
 * POST: crea o actualiza manualmente la ficha existente.
 */

require_once __DIR__ . '/common.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

function normalizar_nit(string $nit): string
{
    $nit = preg_replace('/[\s.]/', '', trim($nit)) ?? '';
    return $nit;
}

function validar_nit(string $nit): bool
{
    return $nit !== '' && (bool) preg_match('/^\d{5,15}(-\d)?$/', $nit);
}

$campos = [
    'codigo_proveedor',
    'razon_social',
    'representante_legal',
    'correo_contacto',
    'telefono_contacto',
    'direccion',
    'sitio_web',
    'camara_comercio',
    'matricula_mercantil',
    'estado_registro',
    'fuente_datos',
    'estado_verificacion',
    'estado_comercial',
    'observaciones'
];


function nit_base(string $nit): string
{
    return preg_replace('/\D/', '', explode('-', $nit)[0]) ?? '';
}

function texto_fuente($valor): string
{
    if (!is_scalar($valor)) return '';
    $v = trim((string)$valor);
    if ($v === '' || in_array(mb_strtolower($v, 'UTF-8'), [
        'no provisto', 'no definido', 'no disponible', 'null', 'n/a'
    ], true)) return '';
    return $v;
}

/** Normaliza URL opcional. Devuelve vacío si no es una URL utilizable. */
function normalizar_sitio_web($valor): string
{
    $url = texto_fuente($valor);
    if ($url === '') return '';
    $url = trim($url);
    if (!preg_match('~^https?://~i', $url)) {
        $url = 'https://' . $url;
    }
    // No permitir espacios ni esquemas distintos de HTTP/HTTPS.
    if (preg_match('/\s/', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }
    $esquema = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($esquema, ['http', 'https'], true) ? $url : '';
}

/**
 * Consulta el dataset público de proveedores SECOP II por NIT.
 * Devuelve los campos disponibles sin inferir ni fabricar información.
 */
function consultar_secop_proveedor(string $nit): array
{
    $base = nit_base($nit);
    if ($base === '') return [];

    $endpoint = 'https://www.datos.gov.co/resource/qmzu-gj57.json';
    $candidatos = array_values(array_unique([$base, $nit]));
    $whereParts = [];
    foreach ($candidatos as $c) {
        $safe = str_replace("'", "''", $c);
        $whereParts[] = "nit = '{$safe}'";
    }

    $params = [
        '$where' => '(' . implode(' OR ', $whereParts) . ')',
        '$limit' => '10'
    ];
    $url = $endpoint . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_USERAGENT => 'RadarBMCSECOP/1.0 (revelco.com.co)',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);
    $body = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($body === false || $http < 200 || $http >= 300) {
        error_log('Radar SECOP enrichment HTTP ' . $http . ': ' . $err);
        return [];
    }

    $rows = json_decode($body, true);
    if (!is_array($rows)) return [];

    // Priorizar coincidencia exacta del NIT base y registros con más datos.
    $rows = array_values(array_filter($rows, static function ($row) use ($base) {
        return is_array($row) && nit_base((string)($row['nit'] ?? '')) === $base;
    }));
    if (!$rows) return [];

    usort($rows, static function ($a, $b) {
        $score = static function ($r) {
            $keys = ['nombre','nombre_representante_legal','correo','telefono','direccion','sitio_web'];
            $n = 0;
            foreach ($keys as $k) if (texto_fuente($r[$k] ?? '') !== '') $n++;
            return $n;
        };
        return $score($b) <=> $score($a);
    });
    $r = $rows[0];

    $direccion = texto_fuente($r['direccion'] ?? '');
    $ubicacion = array_filter([
        texto_fuente($r['municipio'] ?? ''),
        texto_fuente($r['departamento'] ?? '')
    ]);
    if ($direccion !== '' && $ubicacion) {
        $direccion .= ', ' . implode(', ', $ubicacion);
    } elseif ($direccion === '' && $ubicacion) {
        $direccion = implode(', ', $ubicacion);
    }

    $estado = texto_fuente($r['esta_activa'] ?? '');
    $mapeo = [
        'razon_social' => texto_fuente($r['nombre'] ?? ''),
        'representante_legal' => texto_fuente($r['nombre_representante_legal'] ?? ''),
        'correo_contacto' => texto_fuente($r['correo'] ?? ''),
        'telefono_contacto' => texto_fuente($r['telefono'] ?? ''),
        'direccion' => $direccion,
        'sitio_web' => normalizar_sitio_web($r['sitio_web'] ?? ''),
        'estado_registro' => $estado !== '' ? 'SECOP II: ' . $estado : '',
        'fuente_datos' => 'SECOP II – Proveedores Registrados (Datos Abiertos Colombia; consulta automática ' . date('Y-m-d H:i:s') . ')'
    ];

    return array_filter($mapeo, static fn($v) => $v !== '');
}

/**
 * Persiste el enriquecimiento automático, solo rellenando campos vacíos.
 * No sobrescribe datos ya registrados ni estados comerciales manuales.
 */
function completar_perfil_secop(PDO $pdo, string $nit, array $datosFuente, array $campos): array
{
    $stmt = $pdo->prepare('SELECT * FROM empresas_perfil WHERE nit = :nit LIMIT 1');
    $stmt->execute(['nit' => $nit]);
    $actual = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$actual && strpos($nit, '-') !== false) {
        $base = explode('-', $nit)[0];
        $stmt->execute(['nit' => $base]);
        $actual = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    $insertar = [];
    foreach ($datosFuente as $campo => $valor) {
        if (!in_array($campo, $campos, true)) continue;
        if (!$actual || trim((string)($actual[$campo] ?? '')) === '') {
            $insertar[$campo] = $valor;
        }
    }

    // No crear una ficha vacía cuando SECOP II no devuelve datos coincidentes.
    if (!$actual && !$insertar) {
        return [];
    }

    if (!$actual) {
        $insertar['nit'] = $nit;
        $insertar['estado_verificacion'] = 'pendiente';
        $insertar['estado_comercial'] = 'identificada';
        $insertar['fecha_consulta'] = date('Y-m-d H:i:s');
        $columnas = array_keys($insertar);
        $marcadores = array_map(static fn($c) => ':' . $c, $columnas);
        $sql = 'INSERT INTO empresas_perfil (' . implode(',', $columnas) . ') VALUES (' . implode(',', $marcadores) . ')';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($insertar);
    } elseif ($insertar) {
        $insertar['fecha_consulta'] = date('Y-m-d H:i:s');
        $asignaciones = [];
        $params = ['nit' => $actual['nit']];
        foreach ($insertar as $campo => $valor) {
            $asignaciones[] = "{$campo} = :{$campo}";
            $params[$campo] = $valor;
        }
        $sql = 'UPDATE empresas_perfil SET ' . implode(',', $asignaciones) . ', actualizado_en = CURRENT_TIMESTAMP WHERE nit = :nit';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    $nitGuardado = $actual['nit'] ?? $nit;
    $stmt = $pdo->prepare('SELECT * FROM empresas_perfil WHERE nit = :nit LIMIT 1');
    $stmt->execute(['nit' => $nitGuardado]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}


/**
 * Busca posibles proveedores por razón social en el dataset público.
 * Solo devuelve candidatos; no asigna ni guarda un NIT automáticamente.
 */
function consultar_secop_por_nombre(string $nombre): array
{
    $nombre = trim(preg_replace('/\s+/', ' ', $nombre) ?? '');
    if (mb_strlen($nombre, 'UTF-8') < 4) {
        return ['error' => 'Escribe al menos cuatro caracteres del nombre de la empresa.'];
    }

    $endpoint = 'https://www.datos.gov.co/resource/qmzu-gj57.json';

    /*
     * Usar búsqueda de texto completo ($q) en lugar de LIKE sobre todo
     * el campo nombre, que puede agotar el tiempo de consulta en Socrata.
     * La coincidencia final se valida localmente antes de mostrar candidatos.
     */
    $params = [
        '$q' => $nombre,
        '$select' => 'nit,nombre,codigo,nombre_representante_legal,correo,telefono,direccion,pais,departamento,municipio,sitio_web,esta_activa',
        '$limit' => '100'
    ];
    $url = $endpoint . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_USERAGENT => 'RadarBMCSECOP/1.0 (revelco.com.co)',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);
    $body = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($body === false || $http < 200 || $http >= 300) {
        error_log('Radar SECOP name lookup HTTP ' . $http . ': ' . $err);
        return ['error' => 'No fue posible consultar el registro público de proveedores en este momento. Intenta nuevamente más tarde.'];
    }

    $rows = json_decode($body, true);
    if (!is_array($rows)) {
        return ['error' => 'La fuente pública devolvió una respuesta no válida.'];
    }

    $normalizar = static function ($v): string {
        $v = mb_strtolower(trim((string)$v), 'UTF-8');
        $v = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $v) ?? $v;
        return trim(preg_replace('/\s+/', ' ', $v) ?? $v);
    };

    $needle = $normalizar($nombre);
    $palabras = array_values(array_filter(explode(' ', $needle), static fn($p) => mb_strlen($p, 'UTF-8') >= 3));
    $candidatos = [];

    foreach ($rows as $r) {
        if (!is_array($r)) continue;
        $nit = trim((string)($r['nit'] ?? ''));
        $razon = texto_fuente($r['nombre'] ?? '');
        if ($nit === '' || $razon === '') continue;

        $candidateName = $normalizar($razon);
        // Aceptar coincidencia de frase o que todas las palabras relevantes aparezcan.
        $coincide = ($needle !== '' && (
            str_contains($candidateName, $needle) ||
            str_contains($needle, $candidateName)
        ));
        if (!$coincide && count($palabras) >= 2) {
            $coincide = true;
            foreach ($palabras as $palabra) {
                if (!str_contains($candidateName, $palabra)) {
                    $coincide = false;
                    break;
                }
            }
        }
        if (!$coincide) continue;

        $candidatos[] = [
            'nit' => $nit,
            'razon_social' => $razon,
            'codigo_proveedor' => texto_fuente($r['codigo'] ?? ''),
            'representante_legal' => texto_fuente($r['nombre_representante_legal'] ?? ''),
            'correo_contacto' => texto_fuente($r['correo'] ?? ''),
            'telefono_contacto' => texto_fuente($r['telefono'] ?? ''),
            'direccion' => trim(implode(', ', array_filter([
                texto_fuente($r['direccion'] ?? ''),
                texto_fuente($r['municipio'] ?? ''),
                texto_fuente($r['departamento'] ?? '')
            ]))),
            'sitio_web' => normalizar_sitio_web($r['sitio_web'] ?? ''),
            'estado_registro' => texto_fuente($r['esta_activa'] ?? ''),
        ];
    }

    // Deduplicar por NIT y razón social.
    $unicos = [];
    foreach ($candidatos as $c) {
        $key = nit_base($c['nit']) . '|' . $normalizar($c['razon_social']);
        if (!isset($unicos[$key])) $unicos[$key] = $c;
    }
    return array_values($unicos);
}

try {
    /*
     * GET: consultar perfil.
     */
    if ($method === 'GET') {
        $nombre = trim((string)($_GET['nombre'] ?? ''));
        if ($nombre !== '') {
            $resultados = consultar_secop_por_nombre($nombre);
            if (isset($resultados['error'])) {
                json_out(['error' => $resultados['error']], 400);
            }
            json_out([
                'encontrado' => false,
                'modo' => 'busqueda_por_nombre',
                'total' => count($resultados),
                'resultados' => $resultados,
                'fuente_consultada' => 'SECOP II – Proveedores Registrados'
            ]);
        }

        $nit = normalizar_nit((string)($_GET['nit'] ?? ''));

        if (!validar_nit($nit)) {
            json_out([
                'error' => 'NIT inválido.',
                'ejemplo' => '900123456-7'
            ], 400);
        }

        // Consultar SECOP II y completar automáticamente los campos vacíos.
        $datosFuente = consultar_secop_proveedor($nit);
        $empresa = completar_perfil_secop($pdo, $nit, $datosFuente, $campos);

        if (!$empresa) {
            json_out([
                'encontrado' => false,
                'nit' => $nit,
                'enriquecido' => false,
                'mensaje' => $datosFuente
                    ? 'Se consultó SECOP II, pero no fue posible guardar el perfil.'
                    : 'No se encontró información coincidente en SECOP II ni una ficha guardada para este NIT.',
                'fuente_consultada' => 'SECOP II – Proveedores Registrados'
            ]);
        }

        json_out([
            'encontrado' => true,
            'empresa' => $empresa,
            'enriquecido' => !empty($datosFuente),
            'fuente_consultada' => 'SECOP II – Proveedores Registrados',
            'mensaje' => !empty($datosFuente)
                ? 'Perfil consultado y completado automáticamente. Los campos existentes se conservaron.'
                : 'Se recuperó la ficha guardada; SECOP II no aportó nuevos datos en esta consulta.'
        ]);
    }

    /*
     * POST: crear o actualizar perfil.
     */
    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $datos = json_decode($raw ?: '', true);

        if (!is_array($datos)) {
            json_out([
                'error' => 'El cuerpo debe contener un objeto JSON válido.'
            ], 400);
        }

        $nit = normalizar_nit((string)($datos['nit'] ?? ''));

        if (!validar_nit($nit)) {
            json_out([
                'error' => 'NIT inválido.',
                'ejemplo' => '900123456-7'
            ], 400);
        }

        $permitidos = [];

        foreach ($campos as $campo) {
            if (array_key_exists($campo, $datos)) {
                $valor = $datos[$campo];

                if (!is_string($valor) && $valor !== null) {
                    json_out([
                        'error' => "El campo {$campo} debe ser texto."
                    ], 400);
                }

                $permitidos[$campo] = $valor === null
                    ? null
                    : trim($valor);

                if ($campo === 'sitio_web') {
                    // Es un campo opcional: normalizarlo o guardarlo vacío, sin bloquear la ficha.
                    $permitidos[$campo] = normalizar_sitio_web($valor);
                }
            }
        }

        if (isset($permitidos['correo_contacto'])
            && $permitidos['correo_contacto'] !== ''
            && !filter_var(
                $permitidos['correo_contacto'],
                FILTER_VALIDATE_EMAIL
            )) {
            json_out([
                'error' => 'El correo de contacto no tiene un formato válido.'
            ], 400);
        }

        $permitidos['fecha_consulta'] = date('Y-m-d H:i:s');

        if (!isset($permitidos['estado_verificacion'])) {
            $permitidos['estado_verificacion'] = 'pendiente';
        }

        if (!isset($permitidos['estado_comercial'])) {
            $permitidos['estado_comercial'] = 'identificada';
        }

        $stmt = $pdo->prepare(
            'SELECT id FROM empresas_perfil WHERE nit = :nit LIMIT 1'
        );
        $stmt->execute(['nit' => $nit]);
        $existe = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existe) {
            $asignaciones = [];
            $parametros = ['nit' => $nit];

            foreach ($permitidos as $campo => $valor) {
                $asignaciones[] = "{$campo} = :{$campo}";
                $parametros[$campo] = $valor;
            }

            $sql = 'UPDATE empresas_perfil SET '
                . implode(', ', $asignaciones)
                . ', actualizado_en = CURRENT_TIMESTAMP '
                . 'WHERE nit = :nit';

            $stmt = $pdo->prepare($sql);
            $stmt->execute($parametros);

            json_out([
                'guardado' => true,
                'operacion' => 'actualizacion',
                'nit' => $nit,
                'mensaje' => 'Ficha empresarial actualizada.'
            ]);
        }

        $permitidos['nit'] = $nit;

        $columnas = array_keys($permitidos);
        $marcadores = array_map(
            static fn(string $campo): string => ':' . $campo,
            $columnas
        );

        $sql = 'INSERT INTO empresas_perfil ('
            . implode(', ', $columnas)
            . ') VALUES ('
            . implode(', ', $marcadores)
            . ')';

        $stmt = $pdo->prepare($sql);
        $parametros = [];

        foreach ($permitidos as $campo => $valor) {
            $parametros[$campo] = $valor;
        }

        $stmt->execute($parametros);

        json_out([
            'guardado' => true,
            'operacion' => 'creacion',
            'nit' => $nit,
            'mensaje' => 'Ficha empresarial creada.'
        ], 201);
    }

    json_out([
        'error' => 'Método no permitido.'
    ], 405);

} catch (Throwable $e) {
    error_log('company_profile.php: ' . $e->getMessage());

    json_out([
        'error' => 'No fue posible procesar el perfil empresarial.'
    ], 500);
}