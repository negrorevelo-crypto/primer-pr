<?php
/**
 * DIAGNÓSTICO BMC — córrelo UNA vez en el servidor (navegador o CLI).
 * Hace el GET al formulario y te muestra:
 *   - los campos ocultos (viewstate, etc.),
 *   - los <input> y <select> con sus 'name' (para las fechas y el botón),
 *   - las tablas de la página con su nº de filas y columnas, y un ejemplo
 *     de la primera fila de datos (para saber qué columna es cada dato).
 * Con eso completas la sección 'bmc' de config.php. Borra este archivo al terminar.
 */
declare(strict_types=1);
$cfg = require __DIR__ . '/config.php';
date_default_timezone_set($cfg['tz'] ?? 'America/Bogota');
require __DIR__ . '/lib/Bmc.php';
header('Content-Type: text/plain; charset=utf-8');

$bmc = new Bmc($cfg);
$url = $cfg['bmc']['url'];

// GET directo con cURL para inspeccionar
$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_SSL_VERIFYPEER => true,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_USERAGENT => 'Mozilla/5.0 RadarBMC/1.0',
]);
$html = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if ($html === false) { echo "Error cURL: " . curl_error($ch) . "\n"; exit; }
curl_close($ch);
echo "HTTP $status\n\n";

// 1) Campos ocultos
echo "== CAMPOS OCULTOS (hidden) ==\n";
foreach ($bmc->camposOcultos($html) as $k => $v) {
  printf("  %-30s = %s\n", $k, strlen($v) > 40 ? '[' . strlen($v) . ' chars]' : $v);
}

// 2) Inputs visibles y selects
$prev = libxml_use_internal_errors(true);
$dom = new DOMDocument(); $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
libxml_clear_errors(); libxml_use_internal_errors($prev);
$xp = new DOMXPath($dom);

echo "\n== INPUTS (no hidden) ==\n";
foreach ($xp->query('//input') as $in) {
  $type = strtolower($in->getAttribute('type') ?: 'text');
  if ($type === 'hidden') continue;
  printf("  name=%-40s type=%-8s value=%s\n", $in->getAttribute('name'), $type, mb_substr($in->getAttribute('value'), 0, 20));
}
echo "\n== SELECTS (dropdowns) ==\n";
foreach ($xp->query('//select') as $sel) {
  $opts = $xp->query('.//option', $sel);
  printf("  name=%-40s (%d opciones)\n", $sel->getAttribute('name'), $opts->length);
}

// 3) Tabla de publicaciones BMC
echo "\n== TABLA grvPublicaciones ==\n";

$tabla = $xp->query("//table[@id='grvPublicaciones']");

if ($tabla->length === 0) {
    echo "NO SE ENCONTRO la tabla grvPublicaciones\n";
} else {

    $t = $tabla->item(0);
    $trs = $xp->query(".//tr", $t);

    echo "Tabla encontrada: grvPublicaciones\n";
    echo "Filas encontradas: " . $trs->length . "\n\n";

    $filaMostrada = 0;

    foreach ($trs as $tr) {

        // Buscar td y th directamente dentro de la fila
        $celdas = $xp->query("./td | ./th", $tr);

        if ($celdas->length === 0) {
            continue;
        }

        echo "FILA " . ($filaMostrada + 1) . " (" . $celdas->length . " columnas):\n";

        $col = 0;

        foreach ($celdas as $celda) {

            $texto = trim(
                preg_replace(
                    '/\s+/',
                    ' ',
                    $celda->textContent
                )
            );

            echo "  [col $col] " .
                 mb_substr($texto, 0, 250) .
                 "\n";

            $col++;
        }

        echo "\n";

        $filaMostrada++;

        if ($filaMostrada >= 5) {
            break;
        }
    }
}
echo "\n\n===== FORMULARIOS =====\n";

$forms = $xp->query('//form');

foreach ($forms as $i => $form) {
    echo "\nFORMULARIO #" . ($i + 1) . "\n";
    echo "action: " . $form->getAttribute('action') . "\n";
    echo "method: " . $form->getAttribute('method') . "\n";
}

echo "\n\n===== BOTON btnConsultar =====\n";

$boton = $xp->query("//*[@name='btnConsultar']")->item(0);

if ($boton) {
    echo "TAG: " . $boton->nodeName . "\n";
    echo "name: " . $boton->getAttribute('name') . "\n";
    echo "value: " . $boton->getAttribute('value') . "\n";
    echo "type: " . $boton->getAttribute('type') . "\n";
    echo "onclick: " . $boton->getAttribute('onclick') . "\n";
} else {
    echo "NO SE ENCONTRO btnConsultar\n";
}
$diagnosticoForm = [];

$forms = $xp->query('//form');

foreach ($forms as $i => $form) {
    $diagnosticoForm[] = [
        'formulario' => $i + 1,
        'action' => $form->getAttribute('action'),
        'method' => $form->getAttribute('method'),
    ];
}

$boton = $xp->query("//*[@name='btnConsultar']")->item(0);

$diagnosticoBoton = [];

if ($boton) {
    $diagnosticoBoton = [
        'tag' => $boton->nodeName,
        'name' => $boton->getAttribute('name'),
        'value' => $boton->getAttribute('value'),
        'type' => $boton->getAttribute('type'),
        'onclick' => $boton->getAttribute('onclick'),
        'onclientclick' => $boton->getAttribute('onclientclick'),
    ];
}

file_put_contents(
    __DIR__ . '/../bmc_form_diagnostico.txt',
    "===== FORMULARIOS =====\n" .
    print_r($diagnosticoForm, true) .
    "\n===== BOTON btnConsultar =====\n" .
    print_r($diagnosticoBoton, true)
);

echo "\nDiagnostico de formulario guardado en bmc_form_diagnostico.txt\n";
echo "\nUsa estos datos para completar config.php › bmc.\n";
echo "Cuando termines, BORRA este archivo del servidor.\n";
echo "\nUsa estos datos para completar config.php › bmc (campos de fecha, botón, tabla_id, col).\n";
echo "Cuando termines, BORRA este archivo del servidor.\n";
