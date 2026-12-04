<?php
declare(strict_types=1);

/*
 * Importa el catálogo de ciudades de GeoNames (D-038) desde archivos descargados y revisados a mano.
 * NO descarga nada: la carga y la actualización mensual se aprueban y validan antes de aplicarse.
 *
 * Archivos (https://download.geonames.org/export/dump/):
 *   cities15000.txt (o cities5000.txt), admin1CodesASCII.txt, countryInfo.txt
 *   opcional: alternateNamesV2.txt (para el nombre en español)
 *
 * Uso:
 *   php bin/import-geonames.php --dir=/ruta/a/archivos [--alternates] [--aplicar]
 * Sin --aplicar solo muestra lo que haría (simulación).
 *
 * Licencia de los datos: CC BY 4.0. La atribución se muestra en el perfil y en Privacidad
 * en cuanto exista al menos una ciudad con source = 'geonames'.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';
ini_set('memory_limit', '512M');

$opts = getopt('', ['dir:', 'alternates', 'aplicar', 'archivo::']);
$dir = rtrim((string) ($opts['dir'] ?? ''), '/\\');
$apply = isset($opts['aplicar']);
$citiesFile = $dir . '/' . ($opts['archivo'] ?? 'cities15000.txt');
foreach ([$citiesFile, $dir . '/admin1CodesASCII.txt', $dir . '/countryInfo.txt'] as $f) {
    if (!is_file($f)) {
        fwrite(STDERR, "Falta el archivo: {$f}\n");
        exit(1);
    }
}

$countries = [];
foreach (file($dir . '/countryInfo.txt', FILE_IGNORE_NEW_LINES) as $line) {
    if ($line === '' || $line[0] === '#') continue;
    $c = explode("\t", $line);
    $countries[$c[0]] = $c[4];
}
$admin1 = [];
foreach (file($dir . '/admin1CodesASCII.txt', FILE_IGNORE_NEW_LINES) as $line) {
    $c = explode("\t", $line);
    $admin1[$c[0]] = $c[1];
}

$ids = [];
$rows = [];
$fh = fopen($citiesFile, 'r');
while (($line = fgets($fh)) !== false) {
    $c = explode("\t", rtrim($line, "\r\n"));
    if (count($c) < 19) continue;
    $rows[(int) $c[0]] = [
        'geoname_id' => (int) $c[0], 'name' => $c[1], 'ascii' => $c[2], 'cc' => $c[8],
        'admin1' => $admin1[$c[8] . '.' . $c[10]] ?? null, 'population' => (int) $c[14], 'tz' => $c[17], 'name_es' => null,
    ];
}
fclose($fh);

if (isset($opts['alternates']) && is_file($dir . '/alternateNamesV2.txt')) {
    $fh = fopen($dir . '/alternateNamesV2.txt', 'r');
    while (($line = fgets($fh)) !== false) {
        $c = explode("\t", $line);
        if (($c[2] ?? '') !== 'es') continue;
        $gid = (int) $c[1];
        if (!isset($rows[$gid])) continue;
        $preferred = ($c[4] ?? '') === '1';
        $historic = ($c[7] ?? '') === '1';
        if ($historic) continue;
        if ($rows[$gid]['name_es'] === null || $preferred) {
            $rows[$gid]['name_es'] = $c[3];
        }
    }
    fclose($fh);
}

fwrite(STDOUT, count($rows) . " ciudades leídas de " . basename($citiesFile) . "\n");
if (!$apply) {
    fwrite(STDOUT, "Simulación: no se cambió nada. Repite con --aplicar tras revisar los archivos.\n");
    exit(0);
}

transaction(function () use ($rows, $countries): void {
    $stmt = db()->prepare('INSERT INTO cities (geoname_id, name, name_es, search_name, country_code, country_name, admin1_name, timezone, population, source, active, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'geonames\', 1, ?)
        ON DUPLICATE KEY UPDATE name = VALUES(name), name_es = VALUES(name_es), search_name = VALUES(search_name), country_name = VALUES(country_name),
          admin1_name = VALUES(admin1_name), timezone = VALUES(timezone), population = VALUES(population), active = 1, updated_at = VALUES(updated_at)');
    foreach ($rows as $r) {
        $search = searchKey(($r['name_es'] ?? '') . ' ' . $r['ascii']);
        $stmt->execute([$r['geoname_id'], $r['name'], $r['name_es'], mb_substr($search, 0, 160), $r['cc'], $countries[$r['cc']] ?? $r['cc'],
            $r['admin1'], $r['tz'], $r['population'], nowUtc()]);
    }
    // Las ciudades del catálogo provisional se enlazan a su equivalente GeoNames y se desactivan.
    foreach (q("SELECT id, name, country_code FROM cities WHERE source = 'seed' AND active = 1")->fetchAll() as $seed) {
        $match = scalar("SELECT id FROM cities WHERE source = 'geonames' AND country_code = ? AND (name = ? OR name_es = ?) ORDER BY population DESC LIMIT 1",
            [$seed['country_code'], $seed['name'], $seed['name']]);
        if ($match) {
            q('UPDATE profiles SET city_id = ? WHERE city_id = ?', [$match, $seed['id']]);
            q('UPDATE plans SET city_id = ? WHERE city_id = ?', [$match, $seed['id']]);
            q('UPDATE plan_changes SET city_id = ? WHERE city_id = ?', [$match, $seed['id']]);
            q('UPDATE cities SET active = 0 WHERE id = ?', [$seed['id']]);
        }
    }
});
fwrite(STDOUT, "Catálogo GeoNames aplicado.\n");
