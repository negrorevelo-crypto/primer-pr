<?php
declare(strict_types=1);

/** Filtros del radar a partir de la petición. Solo campos que existen en los datos. */
function radar_filters(): array
{
    $f = [
        'q' => mb_substr(input('q'), 0, 100),
        'mercado' => input('mercado'),
        'categoria' => mb_substr(input('categoria'), 0, 160),
        'fuente' => input('fuente'),
        'ranking' => input('ranking'),
        'puesto_max' => input('puesto_max'),
        'valoracion_min' => input('valoracion_min'),
        'guardados' => input('guardados') === '1',
        'datos' => input('datos', 'reales') === 'demo' ? 'demo' : 'reales',
        'orden' => input('orden', 'puesto'),
    ];
    if (!isset(marketplaces()[$f['mercado']])) {
        $f['mercado'] = '';
    }
    if (!isset(source_types()[$f['fuente']])) {
        $f['fuente'] = '';
    }
    if (!isset(rank_types()[$f['ranking']])) {
        $f['ranking'] = '';
    }
    $f['puesto_max'] = ctype_digit($f['puesto_max']) && (int) $f['puesto_max'] > 0 ? (int) $f['puesto_max'] : '';
    $f['valoracion_min'] = is_numeric($f['valoracion_min']) && (float) $f['valoracion_min'] > 0 && (float) $f['valoracion_min'] <= 5 ? (float) $f['valoracion_min'] : '';
    if (!in_array($f['orden'], ['puesto', 'reciente', 'valoracion', 'resenas', 'titulo'], true)) {
        $f['orden'] = 'puesto';
    }
    return $f;
}

/** SQL de la última captura de cada producto (la más reciente por fecha de consulta). */
function latest_observation_join(): string
{
    return 'LEFT JOIN observations o ON o.id = (SELECT o2.id FROM observations o2 WHERE o2.product_id = p.id ORDER BY o2.observed_at DESC, o2.id DESC LIMIT 1)';
}

function product_select_columns(): string
{
    return 'p.*, o.id AS obs_id, o.source_type, o.source_name, o.rank_type, o.rank_category, o.rank_position, o.price_amount, o.price_currency, o.rating, o.review_count, o.bought_badge, o.observed_at, o.imported_at,
        (SELECT COUNT(*) FROM observations oc WHERE oc.product_id = p.id) AS obs_count';
}

function search_products(int $userId, array $f, int $limit = 60, int $offset = 0): array
{
    $where = ['p.user_id = ?', 'p.is_demo = ?'];
    $params = [$userId, $f['datos'] === 'demo' ? 1 : 0];
    if ($f['q'] !== '') {
        // «!» como carácter de escape: funciona igual en MySQL y SQLite (la barra invertida no).
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $f['q']) . '%';
        $where[] = "(p.title LIKE ? ESCAPE '!' OR p.asin LIKE ? ESCAPE '!' OR p.category LIKE ? ESCAPE '!')";
        array_push($params, $like, $like, $like);
    }
    if ($f['mercado'] !== '') {
        $where[] = 'p.marketplace = ?';
        $params[] = $f['mercado'];
    }
    if ($f['categoria'] !== '') {
        $where[] = 'p.category = ?';
        $params[] = $f['categoria'];
    }
    if ($f['fuente'] !== '') {
        $where[] = 'o.source_type = ?';
        $params[] = $f['fuente'];
    }
    if ($f['ranking'] !== '') {
        $where[] = 'o.rank_type = ?';
        $params[] = $f['ranking'];
    }
    if ($f['puesto_max'] !== '') {
        $where[] = 'o.rank_position IS NOT NULL AND o.rank_position <= ?';
        $params[] = $f['puesto_max'];
    }
    if ($f['valoracion_min'] !== '') {
        $where[] = 'o.rating IS NOT NULL AND o.rating >= ?';
        $params[] = $f['valoracion_min'];
    }
    if ($f['guardados']) {
        $where[] = 'p.saved_at IS NOT NULL';
    }
    $order = match ($f['orden']) {
        'reciente' => 'o.observed_at DESC, p.id DESC',
        'valoracion' => 'CASE WHEN o.rating IS NULL THEN 1 ELSE 0 END, o.rating DESC, p.id DESC',
        'resenas' => 'CASE WHEN o.review_count IS NULL THEN 1 ELSE 0 END, o.review_count DESC, p.id DESC',
        'titulo' => 'CASE WHEN p.title IS NULL THEN 1 ELSE 0 END, p.title ASC',
        default => 'CASE WHEN o.rank_position IS NULL THEN 1 ELSE 0 END, o.rank_position ASC, o.observed_at DESC',
    };
    $sql = 'SELECT ' . product_select_columns() . ' FROM products p ' . latest_observation_join() . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
    $countSql = 'SELECT COUNT(*) FROM products p ' . latest_observation_join() . ' WHERE ' . implode(' AND ', $where);
    return [q_all($sql, $params), (int) q_value($countSql, $params)];
}

function get_product(int $userId, int $productId): ?array
{
    return q_one('SELECT ' . product_select_columns() . ' FROM products p ' . latest_observation_join() . ' WHERE p.id = ? AND p.user_id = ?', [$productId, $userId]);
}

function product_observations(int $productId): array
{
    return q_all('SELECT * FROM observations WHERE product_id = ? ORDER BY observed_at DESC, id DESC', [$productId]);
}

/**
 * Cambio de puesto entre las dos últimas capturas reales comparables (mismo tipo y lista de ranking, fechas distintas).
 * Si no hay dos capturas reales fechadas, no hay cambio que mostrar.
 */
function rank_change(array $product): ?array
{
    if ((int) $product['is_demo'] || empty($product['rank_position']) || empty($product['rank_type'])) {
        return null;
    }
    $prev = q_one('SELECT rank_position, observed_at FROM observations WHERE product_id = ? AND is_demo = 0 AND rank_type = ? AND COALESCE(rank_category, \'\') = COALESCE(?, \'\') AND rank_position IS NOT NULL AND observed_at < ? ORDER BY observed_at DESC LIMIT 1', [
        $product['id'], $product['rank_type'], $product['rank_category'], $product['observed_at'],
    ]);
    if (!$prev) {
        return null;
    }
    return ['from' => (int) $prev['rank_position'], 'to' => (int) $product['rank_position'], 'since' => $prev['observed_at']];
}

function user_categories(int $userId, bool $demo): array
{
    return array_column(q_all('SELECT DISTINCT category FROM products WHERE user_id = ? AND is_demo = ? AND category IS NOT NULL AND category <> \'\' ORDER BY category', [$userId, $demo ? 1 : 0]), 'category');
}

function user_markets(int $userId, bool $demo): array
{
    return array_column(q_all('SELECT DISTINCT marketplace FROM products WHERE user_id = ? AND is_demo = ? ORDER BY marketplace', [$userId, $demo ? 1 : 0]), 'marketplace');
}

function set_saved(int $userId, int $productId, bool $saved): bool
{
    $stmt = q('UPDATE products SET saved_at = ' . ($saved ? '?' : 'NULL') . ' WHERE id = ? AND user_id = ?', $saved ? [now(), $productId, $userId] : [$productId, $userId]);
    return $stmt->rowCount() > 0 || (bool) q_value('SELECT id FROM products WHERE id = ? AND user_id = ?', [$productId, $userId]);
}

function delete_product(int $userId, int $productId): bool
{
    return q('DELETE FROM products WHERE id = ? AND user_id = ?', [$productId, $userId])->rowCount() > 0;
}

function affiliate_tags_for(int $userId): array
{
    $tags = [];
    foreach (q_all('SELECT marketplace, tag FROM affiliate_tags WHERE user_id = ?', [$userId]) as $row) {
        $tags[$row['marketplace']] = $row['tag'];
    }
    return $tags;
}

/** Muestra de demostración: productos ficticios, marcados como demo y nunca mezclados con los reales. */
function load_demo_sample(int $userId): array
{
    $today = date('Y-m-d');
    $rows = [
        ['DEMO000001', 'Botella térmica de acero 1 L (ejemplo ficticio)', 'Deportes', 'mas_vendidos', 'Botellas', 3, '24.99', '4.7', '18342', 'Más de 10 mil comprados el mes pasado'],
        ['DEMO000002', 'Lámpara LED de escritorio plegable (ejemplo ficticio)', 'Hogar y oficina', 'movimientos', 'Iluminación', 7, '32.50', '4.4', '2210', ''],
        ['DEMO000003', 'Organizador de cables magnético, pack de 6 (ejemplo ficticio)', 'Electrónica', 'mas_vendidos', 'Accesorios', 15, '', '4.2', '', ''],
        ['DEMO000004', 'Freidora de aire compacta 4 L (ejemplo ficticio)', 'Cocina', 'novedades', 'Electrodomésticos pequeños', 1, '79.00', '', '', ''],
        ['DEMO000005', 'Set de pinceles para maquillaje con estuche, un nombre deliberadamente largo para probar cómo se corta el texto en la tarjeta (ejemplo ficticio)', 'Belleza', 'mas_deseados', 'Brochas', 42, '15.90', '3.9', '512', ''],
    ];
    $prepared = [];
    foreach ($rows as $i => $r) {
        $base = ['_line' => $i + 1, 'marketplace' => 'amazon.com', 'asin' => $r[0], 'titulo' => $r[1], 'categoria' => $r[2], 'tipo_ranking' => $r[3], 'categoria_ranking' => $r[4], 'puesto' => (string) $r[5], 'precio' => $r[6], 'moneda' => $r[6] !== '' ? 'USD' : '', 'valoracion' => $r[7], 'num_resenas' => $r[8], 'compras_amazon' => $r[9], 'fuente' => 'Muestra demo (datos inventados para probar la interfaz)'];
        $prepared[] = normalize_import_row($base + ['fecha_consulta' => $today], 'amazon.com', 'Muestra demo');
    }
    foreach ($prepared as &$p) {
        $p['status'] = 'nuevo';
    }
    unset($p);
    return commit_import($prepared, $userId, 'demo', true);
}

function delete_demo_sample(int $userId): int
{
    return q('DELETE FROM products WHERE user_id = ? AND is_demo = 1', [$userId])->rowCount();
}
