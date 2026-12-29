<?php
declare(strict_types=1);

/*
 * Importación gratuita: enlaces/ASIN pegados, filas pegadas de una hoja, archivo CSV y alta manual.
 * Nada se descarga de Amazon: el ASIN se lee del texto del enlace y el resto lo trae la persona.
 */

const IMPORT_MAX_ROWS = 500;
const IMPORT_MAX_BYTES = 2_000_000;

function import_columns(): array
{
    return [
        'marketplace'       => t('col.marketplace'),
        'asin'              => t('col.asin'),
        'url'               => t('col.url'),
        'titulo'            => t('col.titulo'),
        'categoria'         => t('col.categoria'),
        'tipo_ranking'      => t('col.tipo_ranking'),
        'categoria_ranking' => t('col.categoria_ranking'),
        'puesto'            => t('col.puesto'),
        'precio'            => t('col.precio'),
        'moneda'            => t('col.moneda'),
        'valoracion'        => t('col.valoracion'),
        'num_resenas'       => t('col.num_resenas'),
        'compras_amazon'    => t('col.compras_amazon'),
        'imagen_url'        => t('col.imagen_url'),
        'fuente'            => t('col.fuente'),
        'fecha_consulta'    => t('col.fecha_consulta'),
        'notas'             => t('col.notas'),
    ];
}

function import_aliases(): array
{
    return [
        'mercado' => 'marketplace', 'market' => 'marketplace', 'dominio' => 'marketplace',
        'enlace' => 'url', 'link' => 'url', 'product_url' => 'url',
        'title' => 'titulo', 'nombre' => 'titulo', 'producto' => 'titulo', 'name' => 'titulo',
        'category' => 'categoria',
        'rank_type' => 'tipo_ranking', 'lista' => 'categoria_ranking', 'rank_category' => 'categoria_ranking',
        'rank' => 'puesto', 'position' => 'puesto', 'posicion' => 'puesto', 'bsr' => 'puesto',
        'price' => 'precio', 'currency' => 'moneda',
        'rating' => 'valoracion', 'estrellas' => 'valoracion', 'stars' => 'valoracion',
        'reviews' => 'num_resenas', 'resenas' => 'num_resenas', 'ratings' => 'num_resenas', 'valoraciones' => 'num_resenas',
        'bought' => 'compras_amazon', 'compras' => 'compras_amazon',
        'image' => 'imagen_url', 'imagen' => 'imagen_url', 'image_url' => 'imagen_url',
        'source' => 'fuente', 'date' => 'fecha_consulta', 'fecha' => 'fecha_consulta', 'notes' => 'notas', 'nota' => 'notas',
    ];
}

function normalize_header(string $h): string
{
    $h = trim($h, " \t\n\r\0\x0B\xEF\xBB\xBF\"");
    $h = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $h) ?: $h;
    $h = strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', $h) ?? '');
    $h = trim($h, '_');
    if (isset(import_columns()[$h])) {
        return $h;
    }
    return import_aliases()[$h] ?? '';
}

function detect_delimiter(string $firstLine): string
{
    if (str_contains($firstLine, "\t")) {
        return "\t";
    }
    return substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
}

/** Convierte texto CSV/TSV con encabezado en filas asociativas. Devuelve [filas, error]. */
function parse_table_text(string $text): array
{
    if (strlen($text) > IMPORT_MAX_BYTES) {
        return [[], t('imp.too_big')];
    }
    if (!mb_check_encoding($text, 'UTF-8')) {
        $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;
    $text = str_replace(["\r\n", "\r"], "\n", trim($text));
    if ($text === '') {
        return [[], t('imp.empty')];
    }
    $firstLine = strtok($text, "\n");
    $delimiter = detect_delimiter((string) $firstLine);

    $handle = fopen('php://temp', 'r+');
    fwrite($handle, $text);
    rewind($handle);
    $header = fgetcsv($handle, 0, $delimiter, '"', '');
    $map = array_map(fn ($h) => normalize_header((string) $h), $header ?: []);
    if (!in_array('asin', $map, true) && !in_array('url', $map, true)) {
        fclose($handle);
        return [[], t('imp.no_header')];
    }
    $rows = [];
    $line = 1;
    while (($cells = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
        $line++;
        if ($cells === [null] || implode('', array_map('strval', $cells)) === '') {
            continue;
        }
        if (count($rows) >= IMPORT_MAX_ROWS) {
            fclose($handle);
            return [[], t('imp.too_many', ['max' => numero(IMPORT_MAX_ROWS)])];
        }
        $row = ['_line' => $line];
        foreach ($map as $i => $key) {
            if ($key !== '' && isset($cells[$i])) {
                $row[$key] = trim((string) $cells[$i]);
            }
        }
        $rows[] = $row;
    }
    fclose($handle);
    if (!$rows) {
        return [[], t('imp.only_header')];
    }
    return [$rows, null];
}

/** Filas a partir de una lista de enlaces o ASIN, uno por línea. */
function parse_link_lines(string $text): array
{
    $rows = [];
    $line = 0;
    foreach (preg_split('/\R/', $text) ?: [] as $raw) {
        $line++;
        $raw = trim($raw);
        if ($raw === '') {
            continue;
        }
        if (count($rows) >= IMPORT_MAX_ROWS) {
            break;
        }
        $rows[] = ['_line' => $line, 'url' => $raw];
    }
    return $rows;
}

function parse_decimal(string $value): ?float
{
    $v = preg_replace('/[^\d,.\-]/u', '', $value) ?? '';
    if ($v === '' || $v === '-' ) {
        return null;
    }
    $lastComma = strrpos($v, ',');
    $lastDot = strrpos($v, '.');
    if ($lastComma !== false && $lastDot !== false) {
        $decimalSep = $lastComma > $lastDot ? ',' : '.';
        $thousandSep = $decimalSep === ',' ? '.' : ',';
        $v = str_replace($thousandSep, '', $v);
        $v = str_replace($decimalSep, '.', $v);
    } elseif ($lastComma !== false) {
        $decimals = strlen($v) - $lastComma - 1;
        $v = ($decimals === 3 && substr_count($v, ',') >= 1 && strlen($v) > 4) ? str_replace(',', '', $v) : str_replace(',', '.', $v);
    } elseif ($lastDot !== false && substr_count($v, '.') > 1) {
        $v = str_replace('.', '', $v);
    }
    return is_numeric($v) ? (float) $v : null;
}

function parse_whole_number(string $value): ?int
{
    if (preg_match('/\d\s*(k|mil|m\b)/iu', $value)) {
        return null; // abreviado (12K, 1,2 mil): no se convierte en una cifra exacta
    }
    $digits = preg_replace('/\D/', '', $value) ?? '';
    return $digits === '' ? null : (int) $digits;
}

function parse_date_value(string $value): ?string
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }
    foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'd/m/Y H:i', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $format) {
        $dt = DateTime::createFromFormat('!' . $format, $value);
        if ($dt && $dt->format($format) === $value) {
            return $dt->format('Y-m-d H:i:s');
        }
    }
    return null;
}

function match_rank_type(string $value): ?string
{
    $v = mb_strtolower(trim($value));
    if ($v === '') {
        return null;
    }
    if (isset(rank_types()[$v])) {
        return $v;
    }
    $plain = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $v) ?: $v;
    $rules = [
        'mas_vendidos'  => ['best seller', 'bestseller', 'mas vendido'],
        'movimientos'   => ['mover', 'shaker', 'del momento', 'movimiento'],
        'novedades'     => ['new release', 'novedad'],
        'mas_deseados'  => ['wish', 'deseado'],
        'mas_regalados' => ['gift', 'regalado'],
        'busqueda'      => ['search', 'busqueda'],
        'rank_ficha'    => ['bsr', 'sales rank', 'ficha', 'clasificacion'],
    ];
    foreach ($rules as $key => $needles) {
        foreach ($needles as $needle) {
            if (str_contains($plain, $needle)) {
                return $key;
            }
        }
    }
    return 'otro';
}

/**
 * Valida y normaliza una fila. Nunca rellena con datos inventados: si falta, queda vacío.
 * Devuelve la fila con 'errors' y 'warnings'.
 */
function normalize_import_row(array $raw, string $defaultMarket, string $defaultSource): array
{
    $errors = [];
    $warnings = [];
    $row = [
        '_line' => $raw['_line'] ?? 0,
        'marketplace' => null, 'asin' => null, 'title' => null, 'category' => null,
        'rank_type' => null, 'rank_category' => null, 'rank_position' => null,
        'price_amount' => null, 'price_currency' => null, 'rating' => null, 'review_count' => null,
        'bought_badge' => null, 'image_url' => null, 'source_name' => null, 'observed_at' => null, 'notes' => null,
    ];

    $market = strtolower(trim($raw['marketplace'] ?? ''));
    $market = preg_replace('#^(https?://)?(www\.)?#', '', $market);
    if ($market !== '' && !isset(marketplaces()[$market])) {
        $errors[] = t('imp.unknown_market', ['market' => $market]);
    }

    $asin = strtoupper(trim($raw['asin'] ?? ''));
    $url = trim($raw['url'] ?? '');
    if ($url !== '') {
        $ref = parse_amazon_reference($url);
        if ($ref['error'] && $asin === '') {
            $errors[] = $ref['error'];
        }
        if ($ref['asin']) {
            if ($asin !== '' && $asin !== $ref['asin']) {
                $errors[] = t('imp.asin_mismatch', ['asin' => $asin, 'link' => $ref['asin']]);
            }
            $asin = $ref['asin'];
        }
        if ($ref['marketplace']) {
            if ($market !== '' && $market !== $ref['marketplace']) {
                $errors[] = t('imp.market_mismatch', ['market' => $market, 'link' => $ref['marketplace']]);
            }
            $market = $ref['marketplace'];
        }
    }
    if ($asin === '' && !$errors) {
        $errors[] = t('imp.no_asin');
    } elseif (!valid_asin($asin)) {
        $errors[] = t('imp.bad_asin', ['value' => $asin]);
    }
    if ($market === '') {
        $market = $defaultMarket;
    }
    $row['marketplace'] = isset(marketplaces()[$market]) ? $market : null;
    $row['asin'] = valid_asin($asin) ? $asin : null;

    $text = function (string $key, int $max) use ($raw, &$warnings): ?string {
        $v = trim((string) ($raw[$key] ?? ''));
        if ($v === '') {
            return null;
        }
        if (mb_strlen($v) > $max) {
            $warnings[] = t('imp.trimmed', ['field' => $key, 'max' => $max]);
            $v = mb_substr($v, 0, $max);
        }
        return $v;
    };
    $row['title'] = $text('titulo', 400);
    $row['category'] = $text('categoria', 160);
    $row['rank_category'] = $text('categoria_ranking', 160);
    $row['bought_badge'] = $text('compras_amazon', 80);
    $row['notes'] = $text('notas', 1000);
    $row['source_name'] = $text('fuente', 160) ?? $defaultSource;

    if (($v = trim($raw['tipo_ranking'] ?? '')) !== '') {
        $row['rank_type'] = match_rank_type($v);
    }
    if (($v = trim($raw['puesto'] ?? '')) !== '') {
        $n = parse_whole_number($v);
        if ($n === null || $n < 1 || $n > 50_000_000) {
            $errors[] = t('imp.bad_rank', ['value' => $v]);
        } else {
            $row['rank_position'] = $n;
            if ($row['rank_type'] === null) {
                $warnings[] = t('imp.rank_no_type', ['other' => t('rank.otro')]);
                $row['rank_type'] = 'otro';
            }
        }
    }
    if (($v = trim($raw['precio'] ?? '')) !== '') {
        $p = parse_decimal($v);
        if ($p === null || $p < 0 || $p > 9_999_999) {
            $errors[] = t('imp.bad_price', ['value' => $v]);
        } else {
            $row['price_amount'] = round($p, 2);
            $cur = strtoupper(trim($raw['moneda'] ?? ''));
            if ($cur !== '' && !preg_match('/^[A-Z]{3}$/', $cur)) {
                $errors[] = t('imp.bad_currency', ['value' => $cur]);
            }
            if ($cur === '' && $row['marketplace']) {
                $cur = marketplaces()[$row['marketplace']]['currency'];
                $warnings[] = t('imp.currency_assumed', ['currency' => $cur]);
            }
            $row['price_currency'] = $cur ?: null;
        }
    }
    if (($v = trim($raw['valoracion'] ?? '')) !== '') {
        $r = parse_decimal(preg_replace('/\s*(de|out of|\/)\s*5.*$/iu', '', $v) ?? $v);
        if ($r === null || $r < 0 || $r > 5) {
            $errors[] = t('imp.bad_rating', ['value' => $v]);
        } else {
            $row['rating'] = round($r, 1);
        }
    }
    if (($v = trim($raw['num_resenas'] ?? '')) !== '') {
        $n = parse_whole_number($v);
        if ($n === null) {
            $warnings[] = t('imp.reviews_abbrev', ['value' => $v]);
        } else {
            $row['review_count'] = $n;
        }
    }
    if (($v = trim($raw['imagen_url'] ?? '')) !== '') {
        if (filter_var($v, FILTER_VALIDATE_URL) && str_starts_with(strtolower($v), 'https://') && mb_strlen($v) <= 600) {
            $row['image_url'] = $v;
        } else {
            $warnings[] = t('imp.bad_image');
        }
    }
    $dateRaw = trim($raw['fecha_consulta'] ?? '');
    if ($dateRaw !== '') {
        $d = parse_date_value($dateRaw);
        if ($d === null) {
            $errors[] = t('imp.bad_date', ['value' => $dateRaw]);
        } elseif (strtotime($d) > time() + 86400) {
            $errors[] = t('imp.future_date', ['value' => $dateRaw]);
        } else {
            $row['observed_at'] = $d;
        }
    } else {
        $row['observed_at'] = now();
        $warnings[] = t('imp.today_assumed');
    }
    $row['errors'] = $errors;
    $row['warnings'] = $warnings;
    return $row;
}

/** Marca cada fila como nueva, existente (se añade una captura) o repetida dentro del mismo lote. */
function classify_rows(array $rows, int $userId): array
{
    $seen = [];
    foreach ($rows as &$row) {
        if ($row['errors']) {
            $row['status'] = 'error';
            continue;
        }
        $key = $row['marketplace'] . '|' . $row['asin'] . '|' . $row['observed_at'] . '|' . ($row['rank_type'] ?? '') . '|' . ($row['rank_category'] ?? '');
        if (isset($seen[$key])) {
            $row['status'] = 'repetida';
            continue;
        }
        $seen[$key] = true;
        $existing = q_one('SELECT id, is_demo FROM products WHERE user_id = ? AND marketplace = ? AND asin = ?', [$userId, $row['marketplace'], $row['asin']]);
        $row['status'] = $existing ? 'existente' : 'nuevo';
        $row['product_id'] = $existing ? (int) $existing['id'] : null;
    }
    unset($row);
    return $rows;
}

/** Guarda las filas válidas. Devuelve ['nuevos' => n, 'capturas' => n, 'omitidas' => n]. */
function commit_import(array $rows, int $userId, string $sourceType, bool $isDemo = false): array
{
    $summary = ['nuevos' => 0, 'capturas' => 0, 'omitidas' => 0];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach ($rows as $row) {
            if (!in_array($row['status'] ?? '', ['nuevo', 'existente'], true)) {
                $summary['omitidas']++;
                continue;
            }
            $product = q_one('SELECT id, is_demo FROM products WHERE user_id = ? AND marketplace = ? AND asin = ?', [$userId, $row['marketplace'], $row['asin']]);
            if ($product && (int) $product['is_demo'] !== ($isDemo ? 1 : 0)) {
                $summary['omitidas']++; // nunca mezclar una captura real con un producto demo, ni al revés
                continue;
            }
            if (!$product) {
                q('INSERT INTO products (user_id, marketplace, asin, title, category, image_url, notes, is_demo, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    $userId, $row['marketplace'], $row['asin'], $row['title'], $row['category'], $row['image_url'], $row['notes'], $isDemo ? 1 : 0, now(), now(),
                ]);
                $productId = (int) $pdo->lastInsertId();
                $summary['nuevos']++;
            } else {
                $productId = (int) $product['id'];
                // Solo se actualiza lo que la nueva fila sí trae.
                q('UPDATE products SET title = COALESCE(?, title), category = COALESCE(?, category), image_url = COALESCE(?, image_url), updated_at = ? WHERE id = ? AND user_id = ?', [
                    $row['title'], $row['category'], $row['image_url'], now(), $productId, $userId,
                ]);
            }
            q('INSERT INTO observations (product_id, source_type, source_name, source_url, rank_type, rank_category, rank_position, price_amount, price_currency, rating, review_count, bought_badge, observed_at, imported_at, is_demo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $productId, $sourceType, $row['source_name'], $row['source_url'] ?? null, $row['rank_type'], $row['rank_category'], $row['rank_position'],
                $row['price_amount'], $row['price_currency'], $row['rating'], $row['review_count'], $row['bought_badge'], $row['observed_at'], now(), $isDemo ? 1 : 0,
            ]);
            $summary['capturas']++;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $summary;
}

function csv_template(): string
{
    $headers = (array) lang_raw('csv.headers');
    // El ASIN de ejemplo es inválido a propósito: si alguien olvida borrar la fila, se rechaza en la vista previa.
    $example = ['amazon.com', t('csv.ex_asin'), '', t('csv.ex_title'), t('csv.ex_category'), 'mas_vendidos', t('csv.ex_list'), '12', '24.99', 'USD', '4.6', '18342', t('csv.ex_bought'), '', t('csv.ex_source'), date('Y-m-d'), t('csv.ex_note')];
    $out = fopen('php://temp', 'r+');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers, ',', '"', '');
    fputcsv($out, $example, ',', '"', '');
    rewind($out);
    $csv = stream_get_contents($out);
    fclose($out);
    return (string) $csv;
}
