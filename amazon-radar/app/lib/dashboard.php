<?php
declare(strict_types=1);

/**
 * Datos del panel de control. Todo sale de capturas reales (nunca de la muestra demo)
 * y nada se estima: si una cifra no se puede calcular, no se muestra.
 */

function dashboard_stats(int $userId): array
{
    $products = (int) q_value('SELECT COUNT(*) FROM products WHERE user_id = ? AND is_demo = 0', [$userId]);
    $captures = (int) q_value('SELECT COUNT(*) FROM observations o JOIN products p ON p.id = o.product_id WHERE p.user_id = ? AND p.is_demo = 0', [$userId]);
    $saved = (int) q_value('SELECT COUNT(*) FROM products WHERE user_id = ? AND is_demo = 0 AND saved_at IS NOT NULL', [$userId]);
    $since = date('Y-m-d H:i:s', time() - 7 * 86400);
    $productsWeek = (int) q_value('SELECT COUNT(*) FROM products WHERE user_id = ? AND is_demo = 0 AND created_at >= ?', [$userId, $since]);
    $capturesWeek = (int) q_value('SELECT COUNT(*) FROM observations o JOIN products p ON p.id = o.product_id WHERE p.user_id = ? AND p.is_demo = 0 AND o.imported_at >= ?', [$userId, $since]);

    // Subieron de puesto: mismo cálculo que la etiqueta del radar (dos capturas reales comparables).
    $up = 0;
    $comparable = 0;
    $f = radar_filters_default();
    [$rows] = search_products($userId, $f, 1000);
    foreach ($rows as $p) {
        $c = rank_change($p);
        if ($c) {
            $comparable++;
            if ($c['to'] < $c['from']) {
                $up++;
            }
        }
    }
    return [
        'products' => $products, 'products_week' => $productsWeek,
        'captures' => $captures, 'captures_week' => $capturesWeek,
        'saved' => $saved, 'up' => $up, 'comparable' => $comparable,
    ];
}

/** Filtros neutros del radar (datos reales, sin filtrar). */
function radar_filters_default(): array
{
    return ['q' => '', 'mercado' => '', 'categoria' => '', 'fuente' => '', 'ranking' => '', 'puesto_max' => '', 'valoracion_min' => '', 'guardados' => false, 'datos' => 'reales', 'orden' => 'puesto'];
}

/**
 * Productos con al menos dos puestos reales en la misma lista: los únicos con una evolución que mostrar.
 * Devuelve [id => título] ordenados por número de capturas.
 */
function chartable_products(int $userId): array
{
    $rows = q_all('SELECT p.id, p.title, p.asin, COUNT(*) AS n FROM observations o JOIN products p ON p.id = o.product_id
        WHERE p.user_id = ? AND p.is_demo = 0 AND o.is_demo = 0 AND o.rank_position IS NOT NULL AND o.rank_type IS NOT NULL
        GROUP BY p.id, p.title, p.asin, o.rank_type, o.rank_category HAVING COUNT(*) >= 2 ORDER BY n DESC, p.id DESC LIMIT 50', [$userId]);
    $out = [];
    foreach ($rows as $r) {
        $out[(int) $r['id']] ??= ($r['title'] ?: $r['asin']);
    }
    return $out;
}

/**
 * Serie del puesto de un producto en su lista más reciente (hasta 12 capturas, de la más vieja a la más nueva).
 * Solo capturas reales del mismo tipo y categoría de ranking.
 */
function rank_series(int $userId, int $productId): array
{
    $last = q_one('SELECT o.rank_type, o.rank_category FROM observations o JOIN products p ON p.id = o.product_id
        WHERE p.id = ? AND p.user_id = ? AND p.is_demo = 0 AND o.rank_position IS NOT NULL AND o.rank_type IS NOT NULL
        ORDER BY o.observed_at DESC, o.id DESC LIMIT 1', [$productId, $userId]);
    if (!$last) {
        return [];
    }
    $rows = q_all('SELECT rank_position, observed_at FROM observations WHERE product_id = ? AND is_demo = 0 AND rank_type = ?
        AND COALESCE(rank_category, \'\') = COALESCE(?, \'\') AND rank_position IS NOT NULL ORDER BY observed_at DESC, id DESC LIMIT 12',
        [$productId, $last['rank_type'], $last['rank_category']]);
    $rows = array_reverse($rows);
    return [
        'rank_type' => $last['rank_type'], 'rank_category' => $last['rank_category'],
        'points' => array_map(fn ($r) => ['rank' => (int) $r['rank_position'], 'date' => $r['observed_at']], $rows),
    ];
}

/** Productos reales por mercado, del más usado al menos usado. */
function market_split(int $userId): array
{
    return q_all('SELECT marketplace, COUNT(*) AS n FROM products WHERE user_id = ? AND is_demo = 0 GROUP BY marketplace ORDER BY n DESC, marketplace', [$userId]);
}

/** Últimas capturas reales con su producto y su estado (publicado, guardado o en el radar). */
function latest_captures(int $userId, int $limit = 8): array
{
    return q_all('SELECT o.id AS obs_id, o.rank_type, o.rank_category, o.rank_position, o.price_amount, o.price_currency, o.rating, o.review_count,
            o.observed_at, o.imported_at, o.source_type, o.source_name,
            p.id, p.title, p.asin, p.marketplace, p.category, p.image_url, p.saved_at, p.is_demo,
            (SELECT COUNT(*) FROM posts ps WHERE ps.product_id = p.id AND ps.user_id = p.user_id AND ps.status = \'publicado\') AS published
        FROM observations o JOIN products p ON p.id = o.product_id
        WHERE p.user_id = ? AND p.is_demo = 0
        ORDER BY o.imported_at DESC, o.id DESC LIMIT ' . (int) $limit, [$userId]);
}

/** Estado de un producto para la tabla: la clave de la insignia y su texto. */
function capture_status(array $row): array
{
    if ((int) $row['published'] > 0) {
        return ['publicado', t('dash.st_published')];
    }
    if (!empty($row['saved_at'])) {
        return ['guardado', t('dash.st_saved')];
    }
    return ['radar', t('dash.st_radar')];
}

/**
 * Escala «redonda» para el eje del puesto: de 3 a 5 marcas que cubren todo el rango.
 * El puesto 1 es el mejor, así que la escala nunca baja de 1.
 */
function rank_scale(int $min, int $max): array
{
    $span = max(1, $max - $min);
    $raw = $span / 3;
    $mag = 10 ** floor(log10($raw));
    $f = $raw / $mag;
    $step = (int) max(1, $mag * ($f <= 1 ? 1 : ($f <= 2 ? 2 : ($f <= 5 ? 5 : 10))));
    $top = (int) (floor($min / $step) * $step);
    $bottom = (int) (ceil($max / $step) * $step);
    if ($bottom === $max && $max === $min) {
        $bottom += $step;
    }
    $ticks = [];
    for ($v = $top; $v <= $bottom; $v += $step) {
        $ticks[] = max(1, $v);
    }
    return ['top' => max(1, $top), 'bottom' => $bottom, 'ticks' => array_values(array_unique($ticks))];
}
