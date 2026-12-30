<?php
/**
 * ROBOT DIARIO — BMC (Mercado de Compras Públicas).
 * Se ejecuta desde Plesk › Scheduled Tasks, igual que run_secop.php.
 * Escribe en la MISMA tabla `procesos` (fuente='BMC').
 *
 * IMPORTANTE: antes de la primera corrida, confirma los campos del
 * formulario con descubrir_bmc.php y complétalos en config.php › bmc.
 */
declare(strict_types=1);
$cfg = require __DIR__ . '/config.php';
date_default_timezone_set($cfg['tz'] ?? 'America/Bogota');
require __DIR__ . '/db.php';
require __DIR__ . '/lib/Bmc.php';
require __DIR__ . '/lib/Interes.php';

if (PHP_SAPI !== 'cli') header('Content-Type: text/plain; charset=utf-8');
$log = fn(string $m) => print("[" . date('H:i:s') . "] $m\n");

$pdo = db($cfg);
$bmc = new Bmc($cfg);
$interes = new Interes($pdo, 'bmc');

$logId = null; $rev = $nue = $act = $intCount = 0;

try {
  $pdo->prepare("INSERT INTO robot_log (fuente,inicio_at) VALUES ('BMC',?)")->execute([date('Y-m-d H:i:s')]);
  $logId = (int)$pdo->lastInsertId();

  $log("Consultando BMC (Compras Públicas)…");
  $filas = $bmc->traerRecientes();
  $log("Filas en la tabla de resultados: " . count($filas) . " (HTTP {$bmc->lastStatus}).");
	  $htmlDebug = @file_get_contents(
    __DIR__ . '/../bmc_post_debug.txt'
  );

  if ($htmlDebug !== false) {
    $textoDebug = html_entity_decode(
      strip_tags($htmlDebug),
      ENT_QUOTES | ENT_HTML5,
      'UTF-8'
    );

    $lineas = preg_split('/\R+/', $textoDebug);

    echo "\n===== MENSAJES BMC =====\n";

    foreach ($lineas as $linea) {
      $linea = trim(preg_replace('/\s+/', ' ', $linea));

      if ($linea === '') {
        continue;
      }

      if (
        stripos($linea, 'revise') !== false ||
        stripos($linea, 'error') !== false ||
        stripos($linea, 'fecha desde') !== false ||
        stripos($linea, 'fecha hasta') !== false ||
        stripos($linea, 'total registros') !== false ||
        stripos($linea, 'criterios de búsqueda') !== false
      ) {
        echo $linea . "\n";
      }
    }
  }
  $ins = $pdo->prepare(
    "INSERT INTO procesos
      (fuente,hash_dedupe,id_externo,entidad,departamento,ciudad,objeto,categoria,
       unspsc,modalidad,valor,fecha_publicacion,fecha_cierre,url,de_interes,raw_json)
     VALUES
      (:fuente,:hash_dedupe,:id_externo,:entidad,:departamento,:ciudad,:objeto,:categoria,
       :unspsc,:modalidad,:valor,:fecha_publicacion,:fecha_cierre,:url,:de_interes,:raw_json)
     ON DUPLICATE KEY UPDATE last_checked_at=NOW()");

  foreach ($filas as $f) {
    $p = $bmc->normalizar($f);
    if ($p === null) continue;     // fila de encabezado o vacía
    $rev++;
    $p['de_interes'] = $interes->coincide($p) ? 1 : 0;
    $ins->execute($p);
    
if ($ins->rowCount() === 1) {
    $nue++;
} else {
    $act++;
}

if ($p['de_interes']) {
    $intCount++;
}
}

$pdo->prepare(
    "UPDATE robot_log
     SET fin_at=NOW(), http_status=?, revisados=?, nuevos=?,
         actualizados=?, de_interes=?
     WHERE id=?"
)->execute([$bmc->lastStatus, $rev, $nue, $act, $intCount, $logId]);
  $log("Listo. Útiles: $rev · Nuevos: $nue · Actualizados: $act · De interés: $intCount");
  if ($rev === 0) $log("AVISO: 0 filas útiles. Revisa 'col' e ids en config.php con descubrir_bmc.php.");

} catch (Throwable $e) {
  $msg = $e->getMessage();
  $log("ERROR: $msg");
  if ($logId) $pdo->prepare("UPDATE robot_log SET fin_at=NOW(),error=? WHERE id=?")->execute([$msg, $logId]);
  http_response_code(500);
  exit(1);
}
