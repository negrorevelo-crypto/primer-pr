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
            bp.presupuesto,
            bp.scb_compradora,
            bp.estado,
            bp.es_interes,
            bp.posible_estancado,
            bp.fecha_estado,
            p.id AS proceso_id,
            rc.categoria_id,
            rc.subcategoria_id,
            cat.nombre AS categoria,
            sub.nombre AS subcategoria,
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


