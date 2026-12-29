<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $cfg = radar_config();
    radar_auth($cfg);

    $need = trim((string)($_GET['necesidad'] ?? $_GET['q'] ?? ''));

    if ($need === '') {
        http_response_code(400);
        echo json_encode([
            'error' => 'Falta el parámetro necesidad.',
            'ejemplo' => 'suppliers.php?necesidad=LICENCIAMIENTO%20Y%20SOFTWARE&k=...',
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    $endpoint = (string)$cfg['secop']['endpoint'];

    /*
     * Primera consulta:
     * Usa los nombres de campos oficiales de adjudicación cuando están disponibles.
     * Si SECOP rechaza alguno de esos campos, hacemos fallback a la versión
     * que ya estaba funcionando en el servidor.
     */
    $selectOfficial = implode(',', [
        'id_del_proceso',
        'referencia_del_proceso',
        'entidad',
        'nit_entidad',
        'nombre_del_procedimiento',
        'descripci_n_del_procedimiento',
        'codigo_principal_de_categoria',
        'modalidad_de_contratacion',
        'fecha_de_publicacion_del',
        'id_adjudicacion',
        'fecha_adjudicacion',
        'valor_total_adjudicacion',
        'adjudicado',
        'codigoproveedor',
        'nombre_del_proveedor_adjudicado',
        'nit_del_proveedor_adjudicado',
        'departamento_proveedor',
        'ciudad_proveedor',
        'urlproceso'
    ]);

    $selectFallback = implode(',', [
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
    ]);

    $baseParams = [
        '$q' => $need,
        '$where' => "adjudicado = 'Si'",
        '$order' => 'fecha_adjudicacion DESC',
        '$limit' => '500'
    ];

    $request = function (string $select) use ($endpoint, $baseParams): array {
        $params = $baseParams;
        $params['$select'] = $select;

        $url = $endpoint . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => 'Radar-BMC-SECOP/1.0'
        ]);

        $body = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false || $err !== '') {
            throw new RuntimeException('Error de conexión SECOP: ' . $err);
        }

        $json = json_decode($body, true);

        if (!is_array($json)) {
            throw new RuntimeException('SECOP devolvió una respuesta no JSON. HTTP ' . $http);
        }

        if ($http < 200 || $http >= 300) {
            throw new RuntimeException('SECOP respondió HTTP ' . $http . ': ' . substr($body, 0, 500));
        }

        return $json;
    };

    $modoCampos = 'oficiales';
    try {
        $rows = $request($selectOfficial);
    } catch (Throwable $e) {
        $modoCampos = 'compatibilidad';
        $rows = $request($selectFallback);
    }

    $companies = [];

    $norm = static function (?string $value): string {
        $value = trim((string)$value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        return mb_strtolower($value, 'UTF-8');
    };

    $clean = static function ($value): ?string {
        if ($value === null) {
            return null;
        }
        $v = trim((string)$value);
        if ($v === '' || strcasecmp($v, 'No Definido') === 0) {
            return null;
        }
        return $v;
    };

    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }

        $name = $clean(
            $row['nombre_del_proveedor_adjudicado']
            ?? $row['nombre_del_proveedor']
            ?? null
        );

        if ($name === null) {
            continue;
        }

        $nit = $clean($row['nit_del_proveedor_adjudicado'] ?? null);
        $code = $clean($row['codigoproveedor'] ?? null);
        $processId = $clean($row['id_del_proceso'] ?? null);
        $awardId = $clean($row['id_adjudicacion'] ?? null);
        $awardDate = $clean($row['fecha_adjudicacion'] ?? null);
        $awardValue = $row['valor_total_adjudicacion'] ?? null;

        // Clave de empresa: NIT > código proveedor > nombre normalizado.
        $companyKey = $nit !== null
            ? 'nit:' . $norm($nit)
            : ($code !== null
                ? 'code:' . $norm($code)
                : 'name:' . $norm($name));

        if (!isset($companies[$companyKey])) {
            $companies[$companyKey] = [
                'nit' => $nit,
                'nit_disponible' => $nit !== null,
                'codigo_proveedor' => $code,
                'empresa' => $name,
                'procesos_unicos' => 0,
                'adjudicaciones' => 0,
                'valor_total' => 0,
                'ultima_adjudicacion' => null,
                'contratos' => [],
                '_seen' => []
            ];
        }

        $company =& $companies[$companyKey];

        /*
         * Identidad de una adjudicación:
         * 1) ID de adjudicación, cuando existe.
         * 2) En fallback, combinación de proceso + proveedor + valor + fecha.
         * Esto evita contar varias filas del mismo proceso/lote como contratos
         * independientes cuando SECOP repite información.
         */
        if ($awardId !== null) {
            $awardKey = 'award:' . $awardId;
        } else {
            $awardKey = 'fallback:' . implode('|', [
                (string)$processId,
                (string)$code,
                (string)$awardValue,
                (string)$awardDate
            ]);
        }

        if (isset($company['_seen'][$awardKey])) {
            continue;
        }

        $company['_seen'][$awardKey] = true;
        $company['adjudicaciones']++;

        $processKey = (string)$processId;
        $existingProcess = false;

        foreach ($company['contratos'] as $c) {
            if ((string)($c['id_proceso'] ?? '') === $processKey && $processKey !== '') {
                $existingProcess = true;
                break;
            }
        }

        if (!$existingProcess && $processKey !== '') {
            $company['procesos_unicos']++;
        }

        if ($awardDate !== null) {
            if ($company['ultima_adjudicacion'] === null ||
                strcmp($awardDate, (string)$company['ultima_adjudicacion']) > 0) {
                $company['ultima_adjudicacion'] = $awardDate;
            }
        }

        if (is_numeric($awardValue)) {
            $company['valor_total'] += (float)$awardValue;
        }

        $company['contratos'][] = [
            'id_proceso' => $processId,
            'id_adjudicacion' => $awardId,
            'referencia' => $clean($row['referencia_del_proceso'] ?? null),
            'entidad' => $clean($row['entidad'] ?? null),
            'nit_entidad' => $clean($row['nit_entidad'] ?? null),
            'procedimiento' => $clean($row['nombre_del_procedimiento'] ?? null),
            'objeto' => $clean($row['descripci_n_del_procedimiento'] ?? null),
            'categoria_unspsc' => $clean($row['codigo_principal_de_categoria'] ?? null),
            'modalidad' => $clean($row['modalidad_de_contratacion'] ?? null),
            'fecha_publicacion' => $clean($row['fecha_de_publicacion_del'] ?? null),
            'fecha_adjudicacion' => $awardDate,
            'valor_adjudicacion' => $awardValue,
            'adjudicado' => $row['adjudicado'] ?? null,
            'codigo_proveedor' => $code,
            'nombre_proveedor' => $name,
            'nit_proveedor' => $nit,
            'departamento_proveedor' => $clean($row['departamento_proveedor'] ?? null),
            'ciudad_proveedor' => $clean($row['ciudad_proveedor'] ?? null),
            'url' => $clean($row['urlproceso'] ?? null)
        ];
    }

    foreach ($companies as &$company) {
        unset($company['_seen']);
        usort($company['contratos'], static function ($a, $b) {
            return strcmp(
                (string)($b['fecha_adjudicacion'] ?? ''),
                (string)($a['fecha_adjudicacion'] ?? '')
            );
        });
    }
    unset($company);

    // Orden descendente por cantidad de adjudicaciones y luego por valor.
    usort($companies, static function ($a, $b) {
        $cmp = ($b['adjudicaciones'] <=> $a['adjudicaciones']);
        if ($cmp !== 0) {
            return $cmp;
        }
        return ($b['valor_total'] <=> $a['valor_total']);
    });

    $totalAdjudicaciones = 0;
    $totalProcesos = [];
    $missingNit = 0;
    $missingDate = 0;

    foreach ($companies as $company) {
        $totalAdjudicaciones += (int)$company['adjudicaciones'];
        if (!$company['nit_disponible']) {
            $missingNit++;
        }

        foreach ($company['contratos'] as $c) {
            if (($c['id_proceso'] ?? null) !== null) {
                $totalProcesos[(string)$c['id_proceso']] = true;
            }
            if (($c['fecha_adjudicacion'] ?? null) === null) {
                $missingDate++;
            }
        }
    }

    echo json_encode([
        'fuente' => 'SECOP II',
        'necesidad_consultada' => $need,
        'solo_adjudicados' => true,
        'modo_campos' => $modoCampos,
        'registros_secop_consultados' => count($rows),
        'empresas_encontradas' => count($companies),
        'adjudicaciones_unicas' => $totalAdjudicaciones,
        'procesos_unicos' => count($totalProcesos),
        'calidad_datos' => [
            'empresas_sin_nit' => $missingNit,
            'adjudicaciones_sin_fecha' => $missingDate
        ],
        'empresas' => array_values($companies)
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

} catch (Throwable $e) {
    http_response_code(502);
    echo json_encode([
        'error' => 'No fue posible consultar el histórico SECOP.',
        'detalle_tecnico' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
?>
