<?php
declare(strict_types=1);

/*
 * Catálogo de ciudades GeoNames (D-038). Datos: GeoNames, CC BY 4.0 (https://www.geonames.org).
 * El archivo database/data/geonames-ciudades.tsv se genera con bin/import-geonames.php a partir de
 * los volcados oficiales y se carga con la migración 005 o con import-geonames.php --aplicar.
 */

const GEONAMES_TSV = APP_ROOT . '/database/data/geonames-ciudades.tsv';
const GEONAMES_COLUMNS = ['geoname_id', 'name', 'name_es', 'country_code', 'country_name', 'admin1_name', 'timezone', 'population'];

/** Inserta o actualiza las ciudades del TSV y traslada las ciudades provisionales a su equivalente. Devuelve cuántas filas cargó. */
function loadGeoNamesTsv(string $path = GEONAMES_TSV): int
{
    $fh = fopen($path, 'r');
    if ($fh === false) {
        throw new RuntimeException("No se puede leer {$path}");
    }
    $header = explode("\t", rtrim((string) fgets($fh), "\r\n"));
    if ($header !== GEONAMES_COLUMNS) {
        throw new RuntimeException('Encabezado inesperado en el catálogo de ciudades');
    }
    $count = 0;
    transaction(function () use ($fh, &$count): void {
        $stmt = db()->prepare("INSERT INTO cities (geoname_id, name, name_es, search_name, country_code, country_name, admin1_name, timezone, population, source, active, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'geonames', 1, ?)
            ON DUPLICATE KEY UPDATE name = VALUES(name), name_es = VALUES(name_es), search_name = VALUES(search_name),
              country_name = VALUES(country_name), admin1_name = VALUES(admin1_name), timezone = VALUES(timezone),
              population = VALUES(population), active = 1, updated_at = VALUES(updated_at)");
        $now = nowUtc();
        while (($line = fgets($fh)) !== false) {
            $c = explode("\t", rtrim($line, "\r\n"));
            if (count($c) !== 8) {
                continue;
            }
            [$id, $name, $es, $cc, $country, $admin1, $tz, $pop] = $c;
            $search = mb_substr(searchKey(trim($es . ' ' . $name)), 0, 160);
            $stmt->execute([(int) $id, mb_substr($name, 0, 160), $es === '' ? null : mb_substr($es, 0, 160), $search, $cc,
                mb_substr($country, 0, 80), $admin1 === '' ? null : mb_substr($admin1, 0, 120), $tz, (int) $pop, $now]);
            $count++;
        }
        // Las ciudades provisionales (D-041) se enlazan a su equivalente GeoNames y se desactivan.
        foreach (q("SELECT id, name, country_code FROM cities WHERE source = 'seed' AND active = 1")->fetchAll() as $seed) {
            $match = scalar("SELECT id FROM cities WHERE source = 'geonames' AND country_code = ? AND (name = ? OR name_es = ?)
                ORDER BY population DESC LIMIT 1", [$seed['country_code'], $seed['name'], $seed['name']]);
            if ($match) {
                q('UPDATE profiles SET city_id = ? WHERE city_id = ?', [$match, $seed['id']]);
                q('UPDATE plans SET city_id = ? WHERE city_id = ?', [$match, $seed['id']]);
                q('UPDATE plan_changes SET city_id = ? WHERE city_id = ?', [$match, $seed['id']]);
                q('UPDATE cities SET active = 0 WHERE id = ?', [$seed['id']]);
            }
        }
    });
    fclose($fh);
    return $count;
}
