<?php
/**
 * ROBOT DIARIO — SECOP II.  (Paso 1)
 * Se ejecuta desde Plesk › Scheduled Tasks:
 *    php-cgi.exe  D:\...\secop-robot\run_secop.php
 * o por URL protegida. Trae procesos recientes, deduplica, marca interés y guarda.
 *
 * Diseñado para caber en 120 s y 256M: un solo lote, inserción una a una.
 */
declare(strict_types=1);
$cfg = require __DIR__ . '/config.php';
date_default_timezone_set($cfg['tz'] ?? 'America/Bogota');
require __DIR__ . '/db.php';
require __DIR__ . '/lib/Secop.php';
require __DIR__ . '/lib/Interes.php';

$esWeb = PHP_SAPI !== 'cli';
if ($esWeb) header('Content-Type: text/plain; charset=utf-8');
$log = fn(string $m) => print("[" . date('H:i:s') . "] $m\n");

$pdo = db($cfg);
$secop = new Secop($cfg);
$interes = new Interes($pdo);

$logId = null;
$inicio = date('Y-m-d H:i:s');
$rev = $nue = $act = $intCount = 0;

try {
  $pdo->prepare("INSERT INTO robot_log (fuente,inicio_at) VALUES ('SECOP',?)")->execute([$inicio]);
  $logId = (int)$pdo->lastInsertId();

  $log("Consultando SECOP II…");
  $registros = $secop->traerRecientes();
  $log("Recibidos: " . count($registros) . " registros (HTTP {$secop->lastStatus}).");

  $ins = $pdo->prepare(
    "INSERT INTO procesos
      (fuente,hash_dedupe,id_externo,entidad,departamento,ciudad,objeto,categoria,
       unspsc,modalidad,valor,fecha_publicacion,fecha_cierre,url,de_interes,raw_json)
     VALUES
      (:fuente,:hash_dedupe,:id_externo,:entidad,:departamento,:ciudad,:objeto,:categoria,
       :unspsc,:modalidad,:valor,:fecha_publicacion,:fecha_cierre,:url,:de_interes,:raw_json)
     
	 ON DUPLICATE KEY UPDATE
  last_checked_at=NOW(),
  url=VALUES(url),
  entidad=VALUES(entidad),
  departamento=VALUES(departamento),
  ciudad=VALUES(ciudad),
  objeto=VALUES(objeto),
  unspsc=VALUES(unspsc),
  modalidad=VALUES(modalidad),
  valor=VALUES(valor),
  fecha_publicacion=VALUES(fecha_publicacion),
  fecha_cierre=VALUES(fecha_cierre),
  unspsc=VALUES(unspsc),
  de_interes=VALUES(de_interes),
  raw_json=VALUES(raw_json)");

  foreach ($registros as $r) {
    $rev++;
    $p = $secop->normalizar($r);
    $p['de_interes'] = $interes->coincide($p) ? 1 : 0;
    $ins->execute($p);
    // rowCount(): 1 = insert nuevo, 2 = update por duplicado (MariaDB)
    if ($ins->rowCount() === 1) { $nue++; if ($p['de_interes']) $intCount++; }
    else { $act++; }
  }

  $pdo->prepare(
    "UPDATE robot_log SET fin_at=NOW(),http_status=?,revisados=?,nuevos=?,actualizados=?,de_interes=? WHERE id=?"
  )->execute([$secop->lastStatus, $rev, $nue, $act, $intCount, $logId]);

  $log("Listo. Nuevos: $nue · Actualizados: $act · De interés (nuevos): $intCount");

} catch (Throwable $e) {
  $msg = $e->getMessage();
  $log("ERROR: $msg");
  if ($logId) {
    $pdo->prepare("UPDATE robot_log SET fin_at=NOW(),error=? WHERE id=?")->execute([$msg, $logId]);
  }
  http_response_code(500);
  exit(1);
}

