<?php
declare(strict_types=1);
require __DIR__ . '/common.php';

$state = trim((string)($_GET['state'] ?? ''));
$limit = max(1, min(200, (int)($_GET['limit'] ?? 100)));

$where = [];
$params = [];
if ($state !== '' && mb_strtolower($state) !== 'todos') {
    $where[] = 'estado = ?';
    $params[] = $state;
}

$sql = 'SELECT consecutivo,id_bmc,fecha_apertura,entidad,producto,presupuesto,
               scb_compradora,estado,es_interes,posible_estancado,
               fecha_estado,primera_vez,ultima_vez,
               "https://bpmapps.bolsamercantil.com.co/transparencia/transparencia.aspx" AS url_portal
        FROM bmc_proceso';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY posible_estancado ASC, fecha_apertura DESC LIMIT ' . $limit;

try {
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();

    $states = $pdo->query(
        'SELECT estado, COUNT(*) total
         FROM bmc_proceso
         WHERE estado IS NOT NULL AND estado <> ""
         GROUP BY estado ORDER BY estado'
    )->fetchAll();

    json_out([
        'fuente' => 'BMC Transparencia',
        'filtro_estado' => $state !== '' ? $state : 'Todos',
        'total' => count($rows),
        'estados_disponibles' => $states,
        'procesos' => $rows
    ]);
} catch (Throwable $e) {
    json_out(['error'=>'No fue posible leer los procesos BMC.'],500);
}
