<?php
declare(strict_types=1);

/*
 * Radar BMC/SECOP - suppliers.php
 * Versión corregida: no depende de funciones inexistentes de common.php.
 */

header('Content-Type: application/json; charset=utf-8');

function radar_config_local(): array
{
    $configPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '..' .
        DIRECTORY_SEPARATOR . 'radar-robots' . DIRECTORY_SEPARATOR . 'config.php';

    $configPath = realpath($configPath);

    if ($configPath === false || !is_file($configPath)) {
        throw new RuntimeException('No se encontró config.php en la ruta privada de radar-robots.');
    }

    $cfg = require $configPath;

    if (!is_array($cfg)) {
        throw new RuntimeException('config.php no devolvió una configuración válida.');
    }

    return $cfg;
}

function radar_auth_local(array $cfg): void
{
    $expectedKey = (string)($cfg['radar']['api_key'] ?? '');

    if ($expectedKey === '') {
        throw new RuntimeException('No existe radar.api_key en config.php.');
    }

    $providedKey = (string)($_GET['k'] ?? ($_SERVER['HTTP_X_RADAR_KEY'] ?? ''));

    if ($providedKey === '' || !hash_equals($expectedKey, $providedKey)) {
        http_response_code(403);
        echo json_encode([
            'error' => 'Clave incorrecta.'
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}

function secop_get_local(array $params, array $cfg): array
{
    $endpoint = (string)($cfg['secop']['endpoint'] ?? 'https://www.datos.gov.co/resource/p6dx-8zbt.json');
    $url = $endpoint . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);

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
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        throw new RuntimeException('Error de conexión con SECOP: ' . $err);
    }

    if ($status !== 200) {
        throw new RuntimeException('SECOP respondió HTTP ' . $status . ': ' . substr($body, 0, 500));
    }

    $data = json_decode($body, true);

    if (!is_array($data)) {
        throw new RuntimeException('SECOP devolvió JSON inválido.');
    }

    return $data;
}

function clean_value($value): ?string
{
    if ($value === null) {
        return null;
    }

    $v = trim((string)$value);

    if ($v === '' || strcasecmp($v, 'No Definido') === 0) {
        return null;
    }

    return $v;
}

function norm_value(?string $value): string
{
    $value = trim((string)$value);
    $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
    return mb_strtolower($value, 'UTF-8');
}


function secop_url_value($value): ?string {
    if (is_string($value)) {
        $value = trim($value);
        return $value === '' ? null : $value;
    }

    if (is_array($value)) {
        // SECOP can return URL fields as an array. Prefer the first non-empty scalar.
        foreach ($value as $item) {
            $url = secop_url_value($item);
            if ($url !== null) return $url;
        }
    }

    return null;
}

function process_key_for_detail(array $row): string {
    $id = clean_value($row['id_del_proceso'] ?? null);
    if ($id !== null) return 'id:' . norm_value($id);

    $ref = clean_value($row['referencia_del_proceso'] ?? null);
    if ($ref !== null) return 'ref:' . norm_value($ref);

    return 'row:' . md5(json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

try {
    $cfg = radar_config_local();
    radar_auth_local($cfg);

    $need = trim((string)($_GET['necesidad'] ?? $_GET['need'] ?? $_GET['q'] ?? ''));
    $unspsc = trim((string)($_GET['unspsc'] ?? ''));
    $modo = strtolower(trim((string)($_GET['modo'] ?? 'resumen')));

    if (!in_array($modo, ['resumen', 'detalle'], true)) {
        $modo = 'resumen';
    }

    if ($need === '' && $unspsc === '') {
        http_response_code(400);
        echo json_encode([
            'error' => 'Debe indicar necesidad=... o unspsc=...'
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    $select = implode(',', [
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

    $where = [
        "adjudicado = 'Si'",
        "nombre_del_proveedor IS NOT NULL",
        "nombre_del_proveedor != 'No Definido'",
        "nombre_del_proveedor != ''"
    ];

    if ($unspsc !== '') {
        $u = preg_replace('/[^0-9]/', '', $unspsc);

        if ($u !== '') {
            $where[] = "codigo_principal_de_categoria = '" .
                str_replace("'", "''", $u) . "'";
        }
    }

    $limit = (int)($_GET['limite'] ?? 500);
    if ($limit < 1) $limit = 1;
    if ($limit > 500) $limit = 500;

    $params = [
        '$select' => $select,
        '$where' => implode(' AND ', $where),
        '$order' => 'fecha_adjudicacion DESC',
        '$limit' => (string)$limit
    ];

    if ($need !== '') {
        $params['$q'] = $need;
    }

    $rows = secop_get_local($params, $cfg);

    /*
     * En modo detalle se identifica la empresa seleccionada por:
     * 1) NIT, 2) código de proveedor, o 3) nombre exacto.
     * Se conserva la misma consulta SECOP que ya fue validada.
     */
    $selectedNit = clean_value($_GET['nit'] ?? null);
    $selectedCode = clean_value($_GET['codigo_proveedor'] ?? $_GET['codigo'] ?? null);
    $selectedName = clean_value($_GET['empresa'] ?? null);

    // Recuperar el NIT persistido en el perfil empresarial cuando SECOP
    // no lo incluya en los registros de adjudicación.
    $profileNit = null;
    if ($selectedCode !== null) {
        try {
            $dbConfigPath = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . '..' .
                DIRECTORY_SEPARATOR . 'radar-robots' . DIRECTORY_SEPARATOR . 'config.php');
            if ($dbConfigPath !== false && is_file($dbConfigPath)) {
                $dbCfg = require $dbConfigPath;
                if (is_array($dbCfg)) {
                    require_once dirname($dbConfigPath) . DIRECTORY_SEPARATOR . 'db.php';
                    if (function_exists('db')) {
                        $profilePdo = db($dbCfg);
                        $profileStmt = $profilePdo->prepare(
                            'SELECT nit FROM empresas_perfil WHERE codigo_proveedor = :codigo LIMIT 1'
                        );
                        $profileStmt->execute(['codigo' => $selectedCode]);
                        $profileRow = $profileStmt->fetch(PDO::FETCH_ASSOC);
                        if ($profileRow && !empty($profileRow['nit'])) {
                            $profileNit = (string)$profileRow['nit'];
                        }
                    }
                }
            }
        } catch (Throwable $lookupError) {
            error_log('Radar suppliers profile NIT lookup: ' . $lookupError->getMessage());
        }
    }
    if ($selectedNit === null && $profileNit !== null) {
        $selectedNit = $profileNit;
    }

    if ($modo === 'detalle') {
        if ($selectedNit === null && $selectedCode === null && $selectedName === null) {
            http_response_code(400);
            echo json_encode([
                'error' => 'En modo detalle debe indicar nit=..., codigo_proveedor=... o empresa=...'
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            exit;
        }

        $processes = [];
        $seenRows = [];

        foreach ($rows as $row) {
            if (!is_array($row)) continue;

            $name = clean_value($row['nombre_del_proveedor'] ?? null);
            $nit = clean_value($row['nit_del_proveedor_adjudicado'] ?? null);
            $code = clean_value($row['codigoproveedor'] ?? null);

            $match = false;

            if ($selectedNit !== null && $nit !== null &&
                norm_value($nit) === norm_value($selectedNit)) {
                $match = true;
            }

            if (!$match && $selectedCode !== null && $code !== null &&
                norm_value($code) === norm_value($selectedCode)) {
                $match = true;
            }

            if (!$match && $selectedName !== null && $name !== null &&
                norm_value($name) === norm_value($selectedName)) {
                $match = true;
            }

            if (!$match || $name === null) continue;

            $processKey = process_key_for_detail($row);

            if (!isset($processes[$processKey])) {
                $processes[$processKey] = [
                    'id_proceso' => clean_value($row['id_del_proceso'] ?? null),
                    'referencia' => clean_value($row['referencia_del_proceso'] ?? null),
                    'entidad' => clean_value($row['entidad'] ?? null),
                    'nit_entidad' => clean_value($row['nit_entidad'] ?? null),
                    'procedimiento' => clean_value($row['nombre_del_procedimiento'] ?? null),
                    'objeto' => clean_value($row['descripci_n_del_procedimiento'] ?? null),
                    'categoria_unspsc' => clean_value($row['codigo_principal_de_categoria'] ?? null),
                    'modalidad' => clean_value($row['modalidad_de_contratacion'] ?? null),
                    'fecha_publicacion' => clean_value($row['fecha_de_publicacion_del'] ?? null),
                    'fecha_adjudicacion' => clean_value($row['fecha_adjudicacion'] ?? null),
                    'adjudicado' => $row['adjudicado'] ?? null,
                    'codigo_proveedor' => $code,
                    'nombre_proveedor' => $name,
                    'nit_proveedor' => $nit,
                    'departamento_proveedor' => clean_value($row['departamento_proveedor'] ?? null),
                    'ciudad_proveedor' => clean_value($row['ciudad_proveedor'] ?? null),
                    'url' => secop_url_value($row['urlproceso'] ?? null),
                    'valores_adjudicacion' => [],
                    'filas_secop' => 0
                ];
            }

            $process =& $processes[$processKey];
            $process['filas_secop']++;

            $awardValue = $row['valor_total_adjudicacion'] ?? null;
            if (is_numeric($awardValue)) {
                $value = (float)$awardValue;

                // Keep distinct values without summing duplicated representations
                // of the same process.
                if (!in_array($value, $process['valores_adjudicacion'], true)) {
                    $process['valores_adjudicacion'][] = $value;
                }
            }

            $url = secop_url_value($row['urlproceso'] ?? null);
            if ($process['url'] === null && $url !== null) {
                $process['url'] = $url;
            }
            unset($process);
        }

        $processes = array_values($processes);

        usort($processes, static function ($a, $b) {
            return strcmp(
                (string)($b['fecha_adjudicacion'] ?? ''),
                (string)($a['fecha_adjudicacion'] ?? '')
            );
        });

        $companyName = null;
        $companyNit = null;
        $companyCode = null;

        if (!empty($processes)) {
            $companyName = $processes[0]['nombre_proveedor'];
            $companyNit = $processes[0]['nit_proveedor'];
            $companyCode = $processes[0]['codigo_proveedor'];
        }

        $missingDate = 0;
        $totalValue = 0.0;

        /*
         * No sumamos todos los valores de las filas porque un mismo proceso
         * puede aparecer varias veces con diferentes valores en SECOP.
         * Para el detalle mostramos los valores únicos asociados a cada proceso.
         */
        foreach ($processes as &$process) {
            if (($process['fecha_adjudicacion'] ?? null) === null) {
                $missingDate++;
            }

            if (count($process['valores_adjudicacion']) === 1) {
                $process['valor_adjudicacion'] = $process['valores_adjudicacion'][0];
                $totalValue += $process['valores_adjudicacion'][0];
            } elseif (count($process['valores_adjudicacion']) > 1) {
                $process['valor_adjudicacion'] = null;
                $process['valores_adjudicacion'] = array_values($process['valores_adjudicacion']);
            } else {
                $process['valor_adjudicacion'] = null;
            }

            unset($process['valores_adjudicacion']);
        }
        unset($process);

        echo json_encode([
            'fuente' => 'SECOP II',
            'modo' => 'detalle',
            'necesidad_consultada' => $need,
            'unspsc' => $unspsc,
            'empresa' => $companyName,
            'nit' => $companyNit ?? $profileNit ?? $selectedNit,
            'codigo_proveedor' => $companyCode,
            'contratos_encontrados' => count($processes),
            'procesos_unicos' => count($processes),
            'valor_total' => $totalValue,
            'nota_valor' => 'El valor_total suma únicamente procesos con un solo valor de adjudicación distinto en las filas consultadas. Cuando un proceso tiene varios valores, se conserva el detalle sin sumarlos entre sí.',
            'contratos_sin_fecha_adjudicacion' => $missingDate,
            'procesos' => $processes
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    // MODO RESUMEN: agrupa empresas, pero NO devuelve todos los contratos.
    $companies = [];

    foreach ($rows as $row) {
        if (!is_array($row)) continue;

        $name = clean_value($row['nombre_del_proveedor'] ?? null);
        $nit = clean_value($row['nit_del_proveedor_adjudicado'] ?? null);
        $code = clean_value($row['codigoproveedor'] ?? null);

        if ($name === null) continue;

        $processId = clean_value($row['id_del_proceso'] ?? null);
        $awardDate = clean_value($row['fecha_adjudicacion'] ?? null);
        $awardValue = $row['valor_total_adjudicacion'] ?? null;

        $companyKey = $nit !== null
            ? 'nit:' . norm_value($nit)
            : ($code !== null
                ? 'code:' . norm_value($code)
                : 'name:' . norm_value($name));

        if (!isset($companies[$companyKey])) {
            $companies[$companyKey] = [
                'nit' => $nit,
                'nit_disponible' => $nit !== null,
                'codigo_proveedor' => $code,
                'empresa' => $name,
                'procesos_unicos' => 0,
                'adjudicaciones' => 0,
                'valor_total' => 0.0,
                'ultima_adjudicacion' => null,
                '_seen_processes' => [],
                '_seen_awards' => []
            ];
        }

        $company =& $companies[$companyKey];

        $awardKey = implode('|', [
            (string)$processId,
            (string)$code,
            (string)$awardValue,
            (string)$awardDate
        ]);

        if (isset($company['_seen_awards'][$awardKey])) {
            continue;
        }

        $company['_seen_awards'][$awardKey] = true;
        $company['adjudicaciones']++;

        if ($processId !== null && !isset($company['_seen_processes'][$processId])) {
            $company['_seen_processes'][$processId] = true;
            $company['procesos_unicos']++;
        }

        if ($awardDate !== null &&
            ($company['ultima_adjudicacion'] === null ||
             strcmp($awardDate, (string)$company['ultima_adjudicacion']) > 0)) {
            $company['ultima_adjudicacion'] = $awardDate;
        }

        if (is_numeric($awardValue)) {
            $company['valor_total'] += (float)$awardValue;
        }
    }
    unset($company);

    foreach ($companies as &$company) {
        unset($company['_seen_processes'], $company['_seen_awards']);
    }
    unset($company);

    $companies = array_values($companies);

    usort($companies, static function ($a, $b) {
        $cmp = ($b['adjudicaciones'] <=> $a['adjudicaciones']);
        if ($cmp !== 0) return $cmp;
        return ($b['valor_total'] <=> $a['valor_total']);
    });

    $allProcesses = [];
    $missingNit = 0;
    $missingDate = 0;
    $totalAwards = 0;

    foreach ($companies as $company) {
        $totalAwards += (int)$company['adjudicaciones'];
        if (!$company['nit_disponible']) $missingNit++;

        /*
         * En resumen no tenemos que recorrer contratos completos porque
         * deliberadamente no los devolvemos. La consulta original conserva
         * adjudicaciones sin fecha para no perder registros potencialmente útiles.
         */
        if ((int)$company['adjudicaciones'] > 0) {
            // El conteo exacto de fechas faltantes se calcula sobre las filas.
        }
    }

    foreach ($rows as $row) {
        if (!is_array($row)) continue;
        $processId = clean_value($row['id_del_proceso'] ?? null);
        if ($processId !== null) $allProcesses[(string)$processId] = true;
        if (clean_value($row['fecha_adjudicacion'] ?? null) === null) $missingDate++;
    }

    echo json_encode([
        'fuente' => 'SECOP II',
        'modo' => 'resumen',
        'necesidad_consultada' => $need,
        'unspsc' => $unspsc,
        'solo_adjudicados' => true,
        'registros_secop_consultados' => count($rows),
        'empresas_encontradas' => count($companies),
        'adjudicaciones_unicas' => $totalAwards,
        'procesos_unicos' => count($allProcesses),
        'calidad_datos' => [
            'empresas_sin_nit' => $missingNit,
            'adjudicaciones_sin_fecha' => $missingDate
        ],
        'nota' => 'El resumen no incluye contratos. Para verlos, consultar modo=detalle con nit, codigo_proveedor o empresa.',
        'empresas' => $companies
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

} catch (Throwable $e) {
    http_response_code(502);

    echo json_encode([
        'error' => 'No fue posible consultar el histórico SECOP.',
        'detalle_tecnico' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
?>

