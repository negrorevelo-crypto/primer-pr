<?php
declare(strict_types=1);

function findCity(int $id): ?array
{
    return one('SELECT id, name, name_es, admin1_name, country_name, country_code, timezone, source FROM cities WHERE id = ? AND active = 1', [$id]);
}

/** Búsqueda en el catálogo local (sin geolocalización). Prioriza coincidencia por inicio y población. */
function searchCities(string $term, int $limit = 12): array
{
    $term = mb_strtolower(trim($term));
    if (mb_strlen($term) < 2) {
        return [];
    }
    $ascii = searchKey($term);
    return q(
        "SELECT id, name, name_es, admin1_name, country_name, country_code, timezone
         FROM cities WHERE active = 1 AND search_name LIKE ?
         ORDER BY (search_name LIKE ?) DESC, population DESC, name LIMIT " . (int) $limit,
        ['%' . addcslashes($ascii, '%_\\') . '%', addcslashes($ascii, '%_\\') . '%']
    )->fetchAll();
}

function searchKey(string $value): string
{
    $value = mb_strtolower($value);
    $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    if ($converted === false) {
        $converted = $value;
    }
    return trim((string) preg_replace('/[^a-z0-9 ]+/', '', $converted));
}

function catalogUsesGeoNames(): bool
{
    try {
        return (bool) scalar("SELECT 1 FROM cities WHERE source = 'geonames' LIMIT 1");
    } catch (Throwable) {
        return false;
    }
}

function allInterests(): array
{
    return q('SELECT id, label FROM interests WHERE active = 1 ORDER BY sort_order, label')->fetchAll();
}

function userInterestIds(int $userId): array
{
    return array_map('intval', q('SELECT interest_id FROM user_interests WHERE user_id = ?', [$userId])->fetchAll(PDO::FETCH_COLUMN));
}

function interestLabelsFor(array $userIds): array
{
    if (!$userIds) {
        return [];
    }
    $in = implode(',', array_fill(0, count($userIds), '?'));
    $rows = q("SELECT ui.user_id, i.label FROM user_interests ui JOIN interests i ON i.id = ui.interest_id
               WHERE ui.user_id IN ($in) AND i.active = 1 ORDER BY i.sort_order", array_values($userIds))->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $out[(int) $r['user_id']][] = $r['label'];
    }
    return $out;
}

/**
 * Perfil: nombre (puede repetirse), ciudad del catálogo u opción «Prefiero no especificar», intereses opcionales.
 * Si la persona queda sin ciudad, la disponibilidad se apaga (D-025, D-039).
 */
function updateProfile(int $userId, string $name, string $cityChoice, array $interestIds): void
{
    $name = normalizeName($name);
    if (charCount($name) < 2 || charCount($name) > 40) {
        throw new UserError('El nombre de perfil debe tener entre 2 y 40 caracteres.');
    }
    $cityId = null;
    $optOut = 0;
    if ($cityChoice === 'none') {
        $optOut = 1;
    } elseif ($cityChoice !== '' && ctype_digit($cityChoice)) {
        if (!findCity((int) $cityChoice)) {
            throw new UserError('Elige una ciudad de la lista.');
        }
        $cityId = (int) $cityChoice;
    } elseif ($cityChoice === 'keep') {
        $current = one('SELECT city_id, city_opt_out FROM profiles WHERE user_id = ?', [$userId]);
        $cityId = $current['city_id'] !== null ? (int) $current['city_id'] : null;
        $optOut = (int) $current['city_opt_out'];
    }
    $valid = array_map('intval', q('SELECT id FROM interests WHERE active = 1')->fetchAll(PDO::FETCH_COLUMN));
    $chosen = array_values(array_intersect($valid, array_map('intval', $interestIds)));
    if (count($chosen) > 8) {
        throw new UserError('Elige hasta 8 intereses.');
    }
    transaction(function () use ($userId, $name, $cityId, $optOut, $chosen): void {
        q('UPDATE profiles SET display_name = ?, city_id = ?, city_opt_out = ?,
             availability = IF(? IS NULL, \'paused\', availability) WHERE user_id = ?',
            [$name, $cityId, $optOut, $cityId, $userId]);
        q('DELETE FROM user_interests WHERE user_id = ?', [$userId]);
        foreach ($chosen as $iid) {
            q('INSERT INTO user_interests (user_id, interest_id) VALUES (?, ?)', [$userId, $iid]);
        }
    });
}

function setAvailability(int $userId, bool $available): void
{
    if ($available) {
        $cityId = scalar('SELECT city_id FROM profiles WHERE user_id = ?', [$userId]);
        if ($cityId === null) {
            throw new UserError('Para activar tu disponibilidad primero elige una ciudad en tu perfil.');
        }
    }
    q('UPDATE profiles SET availability = ?, availability_updated_at = ? WHERE user_id = ?',
        [$available ? 'available' : 'paused', nowUtc(), $userId]);
}

function publicProfile(int $userId): ?array
{
    $row = one(
        "SELECT u.id, u.status, p.display_name, p.availability, c.id AS city_id, c.name, c.name_es, c.admin1_name, c.country_name
         FROM users u JOIN profiles p ON p.user_id = u.id LEFT JOIN cities c ON c.id = p.city_id WHERE u.id = ?",
        [$userId]
    );
    if (!$row) {
        return null;
    }
    $row['id'] = (int) $row['id'];
    $row['interests'] = interestLabelsFor([$row['id']])[$row['id']] ?? [];
    $row['city_label'] = $row['city_id'] ? cityLabel($row) : 'Sin ciudad';
    return $row;
}
