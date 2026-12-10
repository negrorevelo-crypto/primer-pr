<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$configPath = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'radar-robots' . DIRECTORY_SEPARATOR . 'config.php');
if ($configPath === false || !is_file($configPath)) {
    http_response_code(500);
    echo json_encode(['error' => 'No se encontró la configuración privada del Radar.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$cfg = require $configPath;
$dbCfg = $cfg['db'] ?? [];

try {
    $host = (string)($dbCfg['host'] ?? 'localhost');
    $port = (int)($dbCfg['port'] ?? 3306);
    $name = (string)($dbCfg['name'] ?? '');
    $user = (string)($dbCfg['user'] ?? '');
    $pass = (string)($dbCfg['pass'] ?? '');

    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );


    // Los Estudios de la Entidad son antecedentes documentales, no un estado.
    // La etapa vigente se determina por la última etapa real con información publicada.
    $ordenEtapas = [
        'manifestacion_interes' => 'Manifestación de Interés',
        'rueda_seleccion' => 'Rueda de Selección',
        'respuesta_observaciones' => 'Respuesta de Observaciones',
        'convocatoria_negociacion' => 'Convocatoria Rueda de Negociación',
        'rueda_negociacion' => 'Rueda de Negociación',
        'seguimiento_negociacion' => 'Seguimiento de la Negociación',
    ];
    $resolverEstadoNegociacion = static function (array $etapas) use ($ordenEtapas): array {
        $porCodigo = [];
        foreach ($etapas as $etapa) {
            $codigo = (string)($etapa['etapa_codigo'] ?? '');
            if (!isset($ordenEtapas[$codigo])) {
                continue; // excluye estudios_entidad
            }
            $hayDato = !empty($etapa['fecha_etapa'])
                || !empty($etapa['numero_boletin'])
                || !empty($etapa['fecha_publicacion'])
                || !empty($etapa['fecha_rueda'])
                || !empty($etapa['estado_boletin']);
            if ($hayDato) {
                $porCodigo[$codigo] = $etapa;
            }
        }
        $vigente = null;
        $ultimoBoletin = null;
        $ultimaFechaPublicacion = null;
        foreach (array_keys($ordenEtapas) as $codigo) {
            if (isset($porCodigo[$codigo])) {
                $vigente = $porCodigo[$codigo];
                if (!empty($porCodigo[$codigo]['numero_boletin'])
                    && in_array($codigo, ['rueda_seleccion', 'convocatoria_negociacion', 'rueda_negociacion'], true)) {
                    $ultimoBoletin = $porCodigo[$codigo]['numero_boletin'];
                }
                if (!empty($porCodigo[$codigo]['fecha_publicacion'])) {
                    $ultimaFechaPublicacion = $porCodigo[$codigo]['fecha_publicacion'];
                }
            }
        }
        return [
            'codigo' => $vigente['etapa_codigo'] ?? null,
            'nombre' => $vigente ? $ordenEtapas[$vigente['etapa_codigo']] : 'Etapa no identificada',
            'numero_boletin' => $ultimoBoletin,
            'fecha_publicacion' => $ultimaFechaPublicacion,
            'identificada' => $vigente !== null,
        ];
    };

    // Consulta complementaria de una oportunidad BMC.
    // Se activa únicamente cuando se recibe un consecutivo.
    $consecutivoDetalle = trim((string)($_GET['consecutivo'] ?? ''));
    if ($consecutivoDetalle !== '') {
        $st = $pdo->prepare("SELECT consecutivo, etapa_codigo, etapa_nombre, fecha_etapa,
                                    numero_boletin, fecha_publicacion, fecha_rueda,
                                    estado_boletin, datos_json
                             FROM bmc_etapas
                             WHERE consecutivo = :c
                             ORDER BY COALESCE(fecha_etapa, fecha_publicacion) ASC, etapa_codigo ASC");
        $st->execute([':c' => $consecutivoDetalle]);
        $etapas = $st->fetchAll();
        $estadoNegociacion = $resolverEstadoNegociacion($etapas);

        $st = $pdo->prepare("SELECT consecutivo, etapa_codigo, servicio, documento_id,
                                    numero_boletin, nombre_documento, nombre_archivo,
                                    tipo_documento, fecha_publicacion, url_descarga
                             FROM bmc_documentos
                             WHERE consecutivo = :c
                             ORDER BY fecha_publicacion DESC, documento_id DESC");
        $st->execute([':c' => $consecutivoDetalle]);
        $documentos = $st->fetchAll();

        $st = $pdo->prepare("SELECT consecutivo, numero_boletin, numero_lote, descripcion,
                                    estado_lote, codigo_operacion
                             FROM bmc_lotes
                             WHERE consecutivo = :c
                             ORDER BY numero_boletin, numero_lote");
        $st->execute([':c' => $consecutivoDetalle]);
        $lotes = $st->fetchAll();

        $st = $pdo->prepare("SELECT n.numero_operacion, n.consecutivo, n.fecha_entrega_final,
                                    n.porcentaje_avance, n.adiciones, n.incumplimiento
                             FROM bmc_negociaciones n
                             WHERE n.consecutivo = :c
                             ORDER BY n.numero_operacion");
        $st->execute([':c' => $consecutivoDetalle]);
        $negociaciones = $st->fetchAll();

        echo json_encode([
            'fuente' => 'BMC',
            'consecutivo' => $consecutivoDetalle,
            'estado_negociacion' => $estadoNegociacion,
            'detalle_complementario' => [
                'etapas' => $etapas,
                'documentos' => $documentos,
                'lotes' => $lotes,
                'negociaciones' => $negociaciones
            ]
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    $state = trim((string)($_GET['state'] ?? ''));
    $interest = trim((string)($_GET['interes'] ?? ''));

    // La subcategoría tiene prioridad: permite excluir una subcategoría
    // aunque su categoría principal esté marcada como "interesa".
    $interestSql = "COALESCE(sub.interes_comercial, cat.interes_comercial, 'pendiente')";

    $sql = "
        SELECT
            bp.consecutivo,
            bp.id_bmc,
            bp.fecha_apertura,
            bp.entidad,
            bp.producto,
            p.categoria AS categoria_origen,
            bp.presupuesto,
            bp.scb_compradora,
            bp.estado,
            bp.es_interes,
            bp.posible_estancado,
            bp.fecha_estado,
            p.id AS proceso_id,
            rc.categoria_id,
            rc.subcategoria_id,
            cat.nombre AS categoria_radar,
            sub.nombre AS subcategoria_radar,
            {$interestSql} AS interes_comercial,
            rc.estado AS estado_clasificacion,
            rc.confianza
        FROM bmc_proceso bp
        LEFT JOIN procesos p
            ON p.fuente = 'BMC'
           AND p.id_externo = bp.id_bmc
        LEFT JOIN radar_clasificaciones rc
            ON rc.fuente = 'BMC'
           AND rc.proceso_id = p.id
        LEFT JOIN radar_categorias cat
            ON cat.id = rc.categoria_id
        LEFT JOIN radar_categorias sub
            ON sub.id = rc.subcategoria_id
        WHERE 1 = 1
    ";

    $params = [];

    if ($state !== '') {
        $sql .= " AND bp.estado = :estado";
        $params[':estado'] = $state;
    }

    if (in_array($interest, ['interesa', 'no_interesa', 'pendiente'], true)) {
        $sql .= " AND {$interestSql} = :interes";
        $params[':interes'] = $interest;
    }

    $sql .= "
        ORDER BY
            CASE {$interestSql}
                WHEN 'interesa' THEN 0
                WHEN 'pendiente' THEN 1
                WHEN 'no_interesa' THEN 2
                ELSE 3
            END,
            bp.fecha_apertura DESC,
            bp.consecutivo DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Cargar etapas de los procesos listados para mostrar estado, boletín y publicación
    // en la tarjeta principal sin convertir Estudios de la Entidad en un estado.
    if ($rows) {
        $consecutivos = array_values(array_unique(array_map(
            static fn(array $r): string => (string)$r['consecutivo'],
            $rows
        )));
        $placeholders = implode(',', array_fill(0, count($consecutivos), '?'));
        $etapasStmt = $pdo->prepare(
            "SELECT consecutivo, etapa_codigo, fecha_etapa, numero_boletin,
                    fecha_publicacion, fecha_rueda, estado_boletin
             FROM bmc_etapas
             WHERE consecutivo IN ($placeholders)"
        );
        $etapasStmt->execute($consecutivos);
        $etapasPorProceso = [];
        foreach ($etapasStmt->fetchAll() as $etapa) {
            $etapasPorProceso[(string)$etapa['consecutivo']][] = $etapa;
        }
        foreach ($rows as &$row) {
            $estadoEtapa = $resolverEstadoNegociacion(
                $etapasPorProceso[(string)$row['consecutivo']] ?? []
            );
            $row['estado_negociacion'] = $estadoEtapa['nombre'];
            $row['etapa_codigo_vigente'] = $estadoEtapa['codigo'];
            $row['numero_boletin_actual'] = $estadoEtapa['numero_boletin'];
            $row['fecha_publicacion_actual'] = $estadoEtapa['fecha_publicacion'];
            $row['etapa_identificada'] = $estadoEtapa['identificada'] ? 1 : 0;
        }
        unset($row);
    }

    $countsStmt = $pdo->query(
        "SELECT COALESCE(estado, 'Sin estado') AS estado, COUNT(*) AS total
         FROM bmc_proceso
         GROUP BY estado
         ORDER BY total DESC, estado ASC"
    );

    $counts = [];
    foreach ($countsStmt as $r) {
        $counts[] = [
            'estado' => (string)$r['estado'],
            'total' => (int)$r['total']
        ];
    }

    echo json_encode([
        'fuente' => 'BMC',
        'total' => count($rows),
        'estado_filtro' => $state !== '' ? $state : null,
        'interes_filtro' => $interest !== '' ? $interest : null,
        'estados_disponibles' => $counts,
        'procesos' => $rows
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Error consultando la base BMC.',
        'detalle' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

