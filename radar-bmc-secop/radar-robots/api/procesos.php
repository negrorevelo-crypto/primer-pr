<?php
/**
 * API de lectura para el Radar. Entrega los procesos guardados en el
 * formato que el tablero ya sabe leer: { corte, rows:[...] }.
 * Colócalo bajo una carpeta pública. Solo lectura.
 */
declare(strict_types=1);
$cfg = require __DIR__ . '/../config.php';
date_default_timezone_set($cfg['tz'] ?? 'America/Bogota');
require __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); // ajusta al dominio del radar en producción

try {
  $pdo = db($cfg);
  $soloInteres = isset($_GET['solo_interes']) && $_GET['solo_interes'] === '1';
  $sql = "SELECT fuente,entidad AS e,departamento AS d,ciudad AS c,objeto AS n,
                 categoria AS cat,unspsc,modalidad,valor AS v,
                 fecha_cierre,de_interes,estado_seguimiento,url AS u
          FROM procesos
          WHERE (fecha_cierre IS NULL OR fecha_cierre >= CURDATE())";
  if ($soloInteres) $sql .= " AND de_interes=1";
  $sql .= " ORDER BY fecha_cierre ASC LIMIT 1000";

  $rows = [];
  $hoy = new DateTime('today');
  foreach ($pdo->query($sql) as $r) {
    $dl = null;
    if (!empty($r['fecha_cierre'])) {
      $dl = (int)$hoy->diff(new DateTime($r['fecha_cierre']))->format('%r%a');
    }
    $rows[] = [
      'fuente' => $r['fuente'],
      'e' => $r['e'], 'd' => $r['d'], 'c' => $r['c'],
      'cat' => $r['cat'] ?: ($r['unspsc'] ?: '—'),
      'n' => $r['n'],
      'v' => $r['v'] !== null ? (float)$r['v'] : 0,
      'q' => '',
      'unspsc' => $r['unspsc'],
      'dl' => $dl ?? 99,
      'mine' => (int)$r['de_interes'] === 1,
      'estado' => $r['estado_seguimiento'],
      'u' => $r['u'],
    ];
  }
  echo json_encode(['corte' => date('Y-m-d'), 'rows' => $rows], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['error' => 'No fue posible leer los procesos.']);
}
