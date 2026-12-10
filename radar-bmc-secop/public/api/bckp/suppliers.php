<?php
declare(strict_types=1);

require __DIR__ . '/common.php';

$need   = trim((string)($_GET['need'] ?? ''));
$unspsc = trim((string)($_GET['unspsc'] ?? ''));
$limit  = max(10, min(200, (int)($_GET['limit'] ?? 100)));

if ($need === '' && $unspsc === '') {
    json_out(['error' => 'Debe indicar need=... o unspsc=...'], 400);
}

function secop_get(array $params, array $cfg): array
{
    $url = 'https://www.datos.gov.co/resource/p6dx-8zbt.json?' . http_build_query($params);

    $headers = [
        'Accept: application/json',
        'User-Agent: RadarBMCSECOP/1.0 (revelco.com.co)'
    ];

    if (!empty($cfg['secop']['app_token'])) {
        $headers[] = 'X-App-Token: ' . $cfg['secop']['app_token'];
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $body   = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err    = curl_error($ch);
    curl_close($ch);

    if ($body === false || $status !== 200) {
        throw new RuntimeException('SECOP HTTP '.$status.($err ? ': '.$err : ''));
    }

    $data = json_decode($body, true);

    if (!is_array($data)) {
        throw new RuntimeException('SECOP devolvió JSON inválido.');
    }

    return $data;
}

try {
    $where = [];

    /*
     * Solo procesos que realmente fueron adjudicados.
     * Esto evita que "No Definido" entre como si fuera una empresa.
     */
    $where[] = "adjudicado = 'Si'";
    $where[] = "nombre_del_proveedor IS NOT NULL";
    $where[] = "nombre_del_proveedor != 'No Definido'";
    $where[] = "nombre_del_proveedor != ''";

    if ($unspsc !== '') {
        $u = preg_replace('/[^0-9]/', '', $unspsc);
        if ($u !== '') {
            $where[] = "codigo_principal_de_categoria = '" .
                str_replace("'", "''", $u) . "'";
        }
    }

    /*
     * Para texto usamos $q de Socrata.
     * Es más robusto que construir muchos lower(... like ...).
     */
    $params = [
        '$select' => implode(',', [
            'id_del_proceso',
            'referencia_del_proceso',
            'entidad',
            'nit_entidad',
            'nombre_del_procedimiento',
            'descripci_n_del_procedimiento',
            'codigo_principal_de_categoria',
            'modalidad_de_contratacion',
            'fecha_de_publicacion_del',
            'fecha_adjudicacion',
            'valor_total_adjudicacion',
            'adjudicado',
            'codigoproveedor',
            'nombre_del_proveedor',
            'nit_del_proveedor_adjudicado',
            'departamento_proveedor',
            'ciudad_proveedor',
            'urlproceso'
        ]),
        '$where' => implode(' AND ', $where),
        '$order' => 'fecha_adjudicacion DESC',
        '$limit' => (string)$limit
    ];

    if ($need !== '') {
        $params['$q'] = $need;
    }

    $rows = secop_get($params, $cfg);

    $suppliers = [];

    foreach ($rows as $r) {
        $name = trim((string)($r['nombre_del_proveedor'] ?? ''));
        $nit  = trim((string)($r['nit_del_proveedor_adjudicado'] ?? ''));
        $code = trim((string)($r['codigoproveedor'] ?? ''));

        if ($name === '' || mb_strtolower($name) === 'no definido') {
            continue;
        }

        $key = $nit !== ''
            ? 'nit:' . $nit
            : ($code !== ''
                ? 'code:' . $code
                : 'name:' . mb_strtolower($name));

        $value = (
            isset($r['valor_total_adjudicacion']) &&
            $r['valor_total_adjudicacion'] !== ''
        )
            ? (float)$r['valor_total_adjudicacion']
            : 0.0;

        if (!isset($suppliers[$key])) {
            $suppliers[$key] = [
                'nit' => $nit,
                'codigo_proveedor' => $code,
                'empresa' => $name,
                'contratos_en_resultado' => 0,
                'valor_total_en_resultado' => 0.0,
                'ultima_adjudicacion' => $r['fecha_adjudicacion'] ?? null,
                'contratos' => []
            ];
        }

        $suppliers[$key]['contratos_en_resultado']++;
        $suppliers[$key]['valor_total_en_resultado'] += $value;

        $suppliers[$key]['contratos'][] = [
            'proceso' => $r['id_del_proceso'] ?? null,
            'referencia' => $r['referencia_del_proceso'] ?? null,
            'entidad' => $r['entidad'] ?? null,
            'objeto' => $r['nombre_del_procedimiento']
                ?? ($r['descripci_n_del_procedimiento'] ?? null),
            'categoria_unspsc' => $r['codigo_principal_de_categoria'] ?? null,
            'modalidad' => $r['modalidad_de_contratacion'] ?? null,
            'fecha_adjudicacion' => $r['fecha_adjudicacion'] ?? null,
            'valor_adjudicacion' => $value,
            'url' => $r['urlproceso'] ?? null
        ];
    }

    usort($suppliers, function ($a, $b) {
        return ($b['contratos_en_resultado'] <=> $a['contratos_en_resultado'])
            ?: ($b['valor_total_en_resultado'] <=> $a['valor_total_en_resultado']);
    });

    json_out([
        'fuente' => 'SECOP II',
        'necesidad_consultada' => $need,
        'unspsc' => $unspsc,
        'solo_adjudicados' => true,
        'registros_secop_consultados' => count($rows),
        'empresas_encontradas' => count($suppliers),
        'empresas' => array_values($suppliers)
    ]);

} catch (Throwable $e) {
    json_out([
        'error' => 'No fue posible consultar el histórico SECOP.'
    ], 500);
}
