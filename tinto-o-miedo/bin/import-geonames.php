<?php
declare(strict_types=1);

/*
 * Genera database/data/geonames-ciudades.tsv a partir de los volcados oficiales de GeoNames (D-038)
 * y, con --aplicar, lo carga en la base. NO descarga nada: los archivos se bajan y revisan a mano.
 *
 * Archivos (https://download.geonames.org/export/dump/):
 *   cities15000.txt, admin1CodesASCII.txt, countryInfo.txt y alternateNamesV2.txt (nombres en español)
 *
 * Uso:
 *   php bin/import-geonames.php --dir=/ruta/a/archivos            genera el TSV (no toca la base)
 *   php bin/import-geonames.php --dir=/ruta/a/archivos --aplicar  genera el TSV y lo carga
 *   php bin/import-geonames.php --aplicar                         carga el TSV ya incluido en el repositorio
 *
 * Actualización mensual: regenerar el TSV, revisar el diff y publicarlo como una migración nueva.
 * Datos: GeoNames, CC BY 4.0. La atribución se muestra en el perfil y en Privacidad.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';
ini_set('memory_limit', '1024M');

$opts = getopt('', ['dir:', 'aplicar', 'archivo::']);
$apply = isset($opts['aplicar']);

if (isset($opts['dir'])) {
    $dir = rtrim((string) $opts['dir'], '/\\');
    $citiesFile = $dir . '/' . ($opts['archivo'] ?? 'cities15000.txt');
    foreach ([$citiesFile, $dir . '/admin1CodesASCII.txt', $dir . '/countryInfo.txt'] as $f) {
        if (!is_file($f)) {
            fwrite(STDERR, "Falta el archivo: {$f}\n");
            exit(1);
        }
    }

    // País: código => [nombre, geonameid]; subdivisión: código => [nombre, geonameid]
    $countries = [];
    foreach (file($dir . '/countryInfo.txt', FILE_IGNORE_NEW_LINES) as $line) {
        if ($line === '' || $line[0] === '#') continue;
        $c = explode("\t", $line);
        $countries[$c[0]] = [$c[4], (int) ($c[16] ?? 0)];
    }
    $admin1 = [];
    foreach (file($dir . '/admin1CodesASCII.txt', FILE_IGNORE_NEW_LINES) as $line) {
        $c = explode("\t", $line);
        $admin1[$c[0]] = [$c[1], (int) ($c[3] ?? 0)];
    }
    $cities = [];
    $fh = fopen($citiesFile, 'r');
    while (($line = fgets($fh)) !== false) {
        $c = explode("\t", rtrim($line, "\r\n"));
        if (count($c) < 19) continue;
        $cities[(int) $c[0]] = [$c[1], $c[8], $c[8] . '.' . $c[10], $c[17], (int) $c[14]];
    }
    fclose($fh);

    // Nombres en español para ciudades, países y subdivisiones: preferido > primero; sin cortos, coloquiales ni históricos.
    $wanted = array_fill_keys(array_keys($cities), true);
    foreach ($countries as [, $gid]) $wanted[$gid] = true;
    foreach ($admin1 as [, $gid]) $wanted[$gid] = true;
    $es = [];
    $alt = $dir . '/alternateNamesV2.txt';
    if (is_file($alt)) {
        $fh = fopen($alt, 'r');
        while (($line = fgets($fh)) !== false) {
            if (!str_contains($line, "\tes\t")) continue;
            $c = explode("\t", rtrim($line, "\r\n"));
            if (($c[2] ?? '') !== 'es') continue;
            $gid = (int) $c[1];
            if (!isset($wanted[$gid])) continue;
            if (($c[5] ?? '') === '1' || ($c[6] ?? '') === '1' || ($c[7] ?? '') === '1') continue;
            $preferred = ($c[4] ?? '') === '1';
            if (!isset($es[$gid]) || ($preferred && !$es[$gid][1])) {
                $es[$gid] = [$c[3], $preferred];
            }
        }
        fclose($fh);
    } else {
        fwrite(STDERR, "Aviso: sin alternateNamesV2.txt no habrá nombres en español.\n");
    }
    // Nombre corriente en español de Colombia cuando GeoNames trae la forma oficial larga o no trae el español.
    $countryOverrides = ['AD' => 'Andorra', 'AX' => 'Islas Åland', 'BQ' => 'Bonaire', 'CI' => 'Costa de Marfil', 'CN' => 'China',
        'CU' => 'Cuba', 'CW' => 'Curazao', 'GB' => 'Reino Unido', 'GQ' => 'Guinea Ecuatorial', 'IE' => 'Irlanda', 'IR' => 'Irán',
        'KR' => 'Corea del Sur', 'LY' => 'Libia', 'MA' => 'Marruecos', 'MC' => 'Mónaco', 'SA' => 'Arabia Saudita',
        'SK' => 'Eslovaquia', 'SS' => 'Sudán del Sur', 'TL' => 'Timor Oriental', 'EH' => 'Sahara Occidental'];
    $esName = static fn (int $gid): ?string => isset($es[$gid]) ? $es[$gid][0] : null;
    // Quita prefijos y sufijos administrativos («Departamento del Meta», «Arauca Department», «Municipio de Copacabana»).
    $plain = static fn (?string $s): ?string => $s === null ? null
        : (static fn (string $t): string => mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1))(preg_replace(['/^(Departamento|Provincia|Municipio|Estado|Comunidad Autónoma|Ciudad Autónoma|Comunidad Foral|Región) (del |de la |de )/u', '/ (Department|Province)$/u'], '', $s) ?: $s);
    $clean = static fn (?string $s): string => str_replace(["\t", "\r", "\n"], ' ', (string) $s);

    ksort($cities);
    $out = fopen(GEONAMES_TSV, 'w');
    fwrite($out, implode("\t", GEONAMES_COLUMNS) . "\n");
    foreach ($cities as $gid => [$name, $cc, $a1key, $tz, $pop]) {
        $nameEs = $plain($esName($gid));
        [$countryEn, $countryGid] = $countries[$cc] ?? [$cc, 0];
        [$admin1En, $admin1Gid] = $admin1[$a1key] ?? [null, 0];
        fwrite($out, implode("\t", array_map($clean, [
            $gid, $name, $nameEs === $name ? '' : $nameEs, $cc,
            $countryOverrides[$cc] ?? $esName($countryGid) ?? $countryEn,
            $admin1En === null ? '' : str_replace('San Andres y', 'San Andrés y', (string) $plain($esName($admin1Gid) ?? $admin1En)),
            $tz, $pop,
        ])) . "\n");
    }
    fclose($out);
    fwrite(STDOUT, count($cities) . " ciudades escritas en database/data/geonames-ciudades.tsv\n");
}

if ($apply) {
    $n = loadGeoNamesTsv();
    fwrite(STDOUT, "{$n} ciudades GeoNames cargadas en la base.\n");
} elseif (!isset($opts['dir'])) {
    fwrite(STDERR, "Indique --dir para generar el TSV y/o --aplicar para cargarlo.\n");
    exit(1);
}
