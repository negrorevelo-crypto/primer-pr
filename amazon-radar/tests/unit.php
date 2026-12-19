<?php
declare(strict_types=1);

// Pruebas de lógica sin navegador: php tests/unit.php
// Usa una base SQLite temporal; no toca config/config.php ni datos reales.

$tmp = sys_get_temp_dir() . '/radar-unit-' . bin2hex(random_bytes(4)) . '.sqlite';
// Con RADAR_TEST_MYSQL=1 se prueba contra MySQL/MariaDB (base radar_test, se vacía al empezar).
$mysql = getenv('RADAR_TEST_MYSQL') === '1';
$GLOBALS['config'] = ['db' => $mysql
    ? ['driver' => 'mysql', 'host' => getenv('RADAR_TEST_HOST') ?: 'localhost', 'port' => 3306, 'name' => 'radar_test', 'user' => getenv('RADAR_TEST_USER') ?: 'radar', 'password' => getenv('RADAR_TEST_PASS') ?: '']
    : ['driver' => 'sqlite', 'sqlite_path' => $tmp], 'timezone' => 'America/Bogota', 'debug' => true];
define('APP_ROOT', dirname(__DIR__));
define('STORAGE', sys_get_temp_dir());
function cfg(string $key, $default = null)
{
    $v = $GLOBALS['config'];
    foreach (explode('.', $key) as $p) {
        if (!is_array($v) || !array_key_exists($p, $v)) {
            return $default;
        }
        $v = $v[$p];
    }
    return $v;
}
function now(): string { return date('Y-m-d H:i:s'); }
function app_log(string $l, string $m): void {}
foreach (['db', 'http', 'auth', 'marketplaces', 'importer', 'products', 'posts', 'uploads', 'barcode', 'view'] as $lib) {
    require APP_ROOT . "/app/lib/$lib.php";
}
date_default_timezone_set('America/Bogota');

$fails = 0;
$count = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $fails, $count;
    $count++;
    if (!$ok) {
        $fails++;
        echo "FALLA  $name" . ($detail ? " → $detail" : '') . "\n";
    } else {
        echo "ok     $name\n";
    }
}

// ── Lectura de enlaces (sin visitar Amazon) ──
$r = parse_amazon_reference('https://www.amazon.com/Stanley-Quencher/dp/B0CJZMP7L1/ref=sr_1_1?crid=abc&tag=otro-20');
check('enlace /dp/ con ref y parámetros', $r['asin'] === 'B0CJZMP7L1' && $r['marketplace'] === 'amazon.com' && $r['url'] === 'https://www.amazon.com/dp/B0CJZMP7L1');
$r = parse_amazon_reference('https://www.amazon.es/gp/product/B08N5WRWNW?th=1');
check('enlace /gp/product/ de amazon.es', $r['asin'] === 'B08N5WRWNW' && $r['marketplace'] === 'amazon.es');
$r = parse_amazon_reference('amazon.com.mx/dp/b07xjf8cz5');
check('sin https y ASIN en minúsculas', $r['asin'] === 'B07XJF8CZ5' && $r['marketplace'] === 'amazon.com.mx');
$r = parse_amazon_reference('https://amzn.to/3abcd');
check('enlace corto se informa, no se adivina', $r['asin'] === null && str_contains((string) $r['error'], 'corto'));
$r = parse_amazon_reference('https://www.amazon.com/s?k=termo');
check('búsqueda sin ASIN da error claro', $r['asin'] === null && $r['marketplace'] === 'amazon.com' && $r['error'] !== null);
$r = parse_amazon_reference('https://www.amaz0n.com/dp/B0CJZMP7L1');
check('dominio falso rechazado', $r['asin'] === null && $r['error'] !== null);
$r = parse_amazon_reference('B0CJZMP7L1');
check('ASIN suelto', $r['asin'] === 'B0CJZMP7L1' && $r['marketplace'] === null);

// ── Números en formatos de distintos países ──
check('precio 1.234,56', parse_decimal('1.234,56') === 1234.56);
check('precio $1,234.56', parse_decimal('$1,234.56') === 1234.56);
check('precio 24,99 €', parse_decimal('24,99 €') === 24.99);
check('precio 19.99', parse_decimal('19.99') === 19.99);
check('valoraciones 18.342 → 18342', parse_whole_number('18.342') === 18342);
check('valoraciones abreviadas 12K no se inventan', parse_whole_number('12K') === null);
check('valoraciones 1,2 mil no se inventan', parse_whole_number('1,2 mil') === null);

// ── Normalización de filas ──
$row = normalize_import_row(['_line' => 2, 'url' => 'https://www.amazon.com/dp/B0CJZMP7L1', 'puesto' => '#3', 'tipo_ranking' => 'Best Sellers', 'valoracion' => '4,7 de 5 estrellas', 'precio' => '24.99', 'fecha_consulta' => '2026-12-18'], 'amazon.com', 'Prueba');
check('fila completa sin errores', $row['errors'] === [], implode('; ', $row['errors']));
check('puesto #3 → 3', $row['rank_position'] === 3);
check('tipo «Best Sellers» → mas_vendidos', $row['rank_type'] === 'mas_vendidos');
check('valoración «4,7 de 5 estrellas» → 4.7', $row['rating'] === 4.7);
check('moneda asumida del mercado avisada', $row['price_currency'] === 'USD' && count($row['warnings']) === 1);
check('fecha conservada', $row['observed_at'] === '2026-12-18 00:00:00');
$row = normalize_import_row(['_line' => 3, 'asin' => 'B0CJZMP7L1', 'valoracion' => '7'], 'amazon.com', 'Prueba');
check('valoración fuera de 0–5 es error', count($row['errors']) === 1);
$row = normalize_import_row(['_line' => 4, 'asin' => 'XYZ'], 'amazon.com', 'Prueba');
check('ASIN corto es error', count($row['errors']) === 1);
$row = normalize_import_row(['_line' => 5, 'asin' => 'B0CJZMP7L1', 'url' => 'https://www.amazon.com/dp/B000000000'], 'amazon.com', 'Prueba');
check('ASIN que no coincide con el enlace es error', count($row['errors']) === 1);
$row = normalize_import_row(['_line' => 6, 'asin' => 'B0CJZMP7L1', 'fecha_consulta' => '2099-01-01'], 'amazon.com', 'Prueba');
check('fecha futura es error', count($row['errors']) === 1);
$row = normalize_import_row(['_line' => 7, 'asin' => 'B0CJZMP7L1'], 'amazon.com', 'Prueba');
check('sin datos: todo queda vacío, nada inventado', $row['rank_position'] === null && $row['price_amount'] === null && $row['rating'] === null && $row['review_count'] === null);

// ── Tablas pegadas ──
[$rows, $err] = parse_table_text("asin\tmarketplace\ttitulo\tpuesto\nB0CJZMP7L1\tamazon.com\tTermo\t3\nB08N5WRWNW\tamazon.es\tEco\t5\n");
check('TSV pegado con encabezado', $err === null && count($rows) === 2 && $rows[1]['marketplace'] === 'amazon.es');
[$rows, $err] = parse_table_text("ASIN;Mercado;Título;Rank\nB0CJZMP7L1;amazon.com;\"Termo; 1 L\";3\n");
check('CSV con punto y coma, alias y comillas', $err === null && $rows[0]['titulo'] === 'Termo; 1 L' && $rows[0]['puesto'] === '3');
[$rows, $err] = parse_table_text("B0CJZMP7L1\tamazon.com\n");
check('sin encabezado: error claro', $err !== null && $rows === []);
[$rows, $err] = parse_table_text(csv_template());
check('la plantilla se puede volver a importar', $err === null && count($rows) === 1 && $rows[0]['marketplace'] === 'amazon.com');
check('la fila de ejemplo de la plantilla nunca se guarda', normalize_import_row($rows[0], 'amazon.com', 'x')['errors'] !== []);

// ── Base de datos: duplicados, capturas, demo, aislamiento ──
if ($mysql) {
    db()->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        db()->exec('DROP TABLE `' . $t . '`');
    }
    db()->exec('SET FOREIGN_KEY_CHECKS = 1');
}
run_migrations();
check('migraciones aplicadas (' . db_driver() . ')', tables_exist());
[$u1] = create_user('uno@example.com', 'clave-larga-uno', 'Uno');
[$u2] = create_user('dos@example.com', 'clave-larga-dos', 'Dos');
[, $dupErr] = create_user('UNO@example.com', 'clave-larga-uno', 'Otra');
check('correo duplicado rechazado sin importar mayúsculas', $dupErr !== null);

$mk = fn ($extra) => normalize_import_row(array_merge(['_line' => 1, 'asin' => 'B0CJZMP7L1', 'marketplace' => 'amazon.com', 'tipo_ranking' => 'mas_vendidos', 'categoria_ranking' => 'Cocina'], $extra), 'amazon.com', 'Prueba');
$batch = classify_rows([$mk(['puesto' => '9', 'fecha_consulta' => '2026-12-10']), $mk(['puesto' => '9', 'fecha_consulta' => '2026-12-10'])], $u1);
check('fila repetida en el mismo lote se detecta', $batch[0]['status'] === 'nuevo' && $batch[1]['status'] === 'repetida');
$s = commit_import($batch, $u1, 'csv');
check('se guarda 1 producto y 1 captura, 1 omitida', $s === ['nuevos' => 1, 'capturas' => 1, 'omitidas' => 1], json_encode($s));
$batch = classify_rows([$mk(['puesto' => '3', 'fecha_consulta' => '2026-12-18'])], $u1);
check('mismo mercado+ASIN ya existe → captura nueva', $batch[0]['status'] === 'existente');
commit_import($batch, $u1, 'csv');
$p = get_product($u1, (int) q_value('SELECT id FROM products WHERE user_id = ?', [$u1]));
check('la última captura es la más reciente', (int) $p['rank_position'] === 3 && (int) $p['obs_count'] === 2);
$c = rank_change($p);
check('cambio de puesto con dos capturas reales', $c !== null && $c['from'] === 9 && $c['to'] === 3);
$batch = classify_rows([$mk(['puesto' => '4', 'fecha_consulta' => '2026-12-18', 'marketplace' => 'amazon.es'])], $u1);
check('mismo ASIN en otro mercado es otro producto', $batch[0]['status'] === 'nuevo');
check('otro usuario no ve el producto', get_product($u2, (int) $p['id']) === null);
check('otro usuario no puede guardarlo', set_saved($u2, (int) $p['id'], true) === false);
check('otro usuario no puede borrarlo', delete_product($u2, (int) $p['id']) === false);

load_demo_sample($u1);
[$real, $realTotal] = search_products($u1, ['q' => '', 'mercado' => '', 'categoria' => '', 'fuente' => '', 'ranking' => '', 'puesto_max' => '', 'valoracion_min' => '', 'guardados' => false, 'datos' => 'reales', 'orden' => 'puesto'], 60);
[$demo, $demoTotal] = search_products($u1, ['q' => '', 'mercado' => '', 'categoria' => '', 'fuente' => '', 'ranking' => '', 'puesto_max' => '', 'valoracion_min' => '', 'guardados' => false, 'datos' => 'demo', 'orden' => 'puesto'], 60);
check('demo y reales separados', $realTotal === 1 && $demoTotal === 5 && !array_filter($real, fn ($x) => (int) $x['is_demo']));
check('los demo no tienen enlace a Amazon', outbound_link($demo[0], ['amazon.com' => 'mio-20'])['url'] === null);
check('demo sin cambio de puesto', rank_change($demo[0]) === null);
[$f] = search_products($u1, ['q' => '', 'mercado' => '', 'categoria' => '', 'fuente' => '', 'ranking' => '', 'puesto_max' => '', 'valoracion_min' => 4.5, 'guardados' => false, 'datos' => 'demo', 'orden' => 'puesto'], 60);
check('filtro de valoración excluye los que no tienen dato', count($f) === 1);
[$f] = search_products($u1, ['q' => '50%_', 'mercado' => '', 'categoria' => '', 'fuente' => '', 'ranking' => '', 'puesto_max' => '', 'valoracion_min' => '', 'guardados' => false, 'datos' => 'demo', 'orden' => 'puesto'], 60);
check('búsqueda con % y _ no es comodín', count($f) === 0);
$mixed = classify_rows([normalize_import_row(['_line' => 1, 'asin' => 'DEMO000001', 'marketplace' => 'amazon.com'], 'amazon.com', 'x')], $u1);
$s = commit_import($mixed, $u1, 'csv');
check('una captura real no se mezcla con un producto demo', $s['capturas'] === 0 && $s['omitidas'] === 1);

// ── Enlaces de afiliado ──
$prod = ['is_demo' => 0, 'affiliate_url' => null, 'marketplace' => 'amazon.com', 'asin' => 'B0CJZMP7L1'];
check('sin identificador: enlace limpio y pendiente', outbound_link($prod, [])['url'] === 'https://www.amazon.com/dp/B0CJZMP7L1' && outbound_link($prod, [])['kind'] === 'sin_afiliado');
check('con identificador del mercado: ?tag=', outbound_link($prod, ['amazon.com' => 'mio-20'])['url'] === 'https://www.amazon.com/dp/B0CJZMP7L1?tag=mio-20');
check('identificador de otro mercado no se usa', outbound_link($prod, ['amazon.es' => 'mio-21'])['kind'] === 'sin_afiliado');
$own = array_merge($prod, ['affiliate_url' => 'https://amzn.to/AbC123']);
check('enlace propio se usa tal cual', outbound_link($own, ['amazon.com' => 'mio-20'])['url'] === 'https://amzn.to/AbC123');
check('identificador con espacios rechazado', !valid_affiliate_tag('mi tag-20'));
check('identificador normal aceptado', valid_affiliate_tag('minombre-20'));
check('enlace de afiliado de otro dominio rechazado', !valid_affiliate_url('https://evil.example.com/dp/B0CJZMP7L1'));
check('enlace http (sin s) rechazado', !valid_affiliate_url('http://www.amazon.com/dp/B0CJZMP7L1?tag=x-20'));

// ── Código de barras Code 128 ──
$svg = barcode_svg('B0CJZMP7L1');
check('código de barras genera SVG', str_starts_with($svg, '<svg') && substr_count($svg, 'M') > 20);
check('tabla Code 128 completa (107 símbolos)', count(code128_patterns()) === 107);
$widthsOk = true;
foreach (code128_patterns() as $i => $pat) {
    $sum = array_sum(array_map('intval', str_split($pat)));
    if ($sum !== ($i === 106 ? 13 : 11)) {
        $widthsOk = false;
    }
}
check('cada símbolo mide 11 módulos (13 el de parada)', $widthsOk);

// ── Contraseñas ──
$h = hash_password('una-clave-larga');
check('contraseña con hash seguro', password_verify('una-clave-larga', $h) && !str_contains($h, 'una-clave'));
check('contraseña corta rechazada', validate_password('corta') !== null);

@unlink($tmp);
echo "\n$count pruebas, $fails fallas\n";
exit($fails ? 1 : 0);
