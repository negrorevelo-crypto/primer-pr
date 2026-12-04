<?php
declare(strict_types=1);

const ROUND_SIZE = 10;          // D-014: hasta 10 sugerencias por ronda.
const REJECT_COOLDOWN_DAYS = 30; // D-016

/**
 * Condición SQL de «persona sugerible para :me». Alias u (users) y p (profiles).
 * Excluye bloqueos en ambos sentidos, conexiones abiertas, solicitudes pendientes y la espera de 30 días
 * que solo aplica a quien envió una solicitud rechazada.
 */
function eligibleSql(): string
{
    return "u.status = 'active' AND u.email_verified_at IS NOT NULL AND u.adult_confirmed_at IS NOT NULL
        AND p.availability = 'available' AND p.city_id IS NOT NULL AND u.id <> :me
        AND NOT EXISTS (SELECT 1 FROM blocks b WHERE (b.blocker_id = :me AND b.blocked_id = u.id) OR (b.blocker_id = u.id AND b.blocked_id = :me))
        AND NOT EXISTS (SELECT 1 FROM connections c WHERE c.closed_at IS NULL AND c.user_low_id = LEAST(:me, u.id) AND c.user_high_id = GREATEST(:me, u.id))
        AND NOT EXISTS (SELECT 1 FROM connection_requests r WHERE r.status = 'pending'
              AND ((r.sender_id = :me AND r.receiver_id = u.id) OR (r.sender_id = u.id AND r.receiver_id = :me)))
        AND NOT EXISTS (SELECT 1 FROM connection_requests r2 WHERE r2.sender_id = :me AND r2.receiver_id = u.id
              AND r2.status = 'rejected' AND r2.responded_at > :cooldown)";
}

/**
 * Prioridad: misma ciudad, luego intereses en común; empates al azar (D-015, D-027).
 * Los intereses ordenan, nunca excluyen.
 */
function findCandidates(array $me, int $limit, array $excludeIds = []): array
{
    $params = [
        'me' => $me['id'],
        'city' => (int) $me['city_id'],
        'cooldown' => utcPlus('-' . REJECT_COOLDOWN_DAYS . ' days'),
    ];
    $exclude = '';
    foreach (array_values($excludeIds) as $i => $id) {
        $exclude .= ($i === 0 ? ' AND u.id NOT IN (' : ',') . ':x' . $i;
        $params['x' . $i] = (int) $id;
    }
    if ($exclude !== '') {
        $exclude .= ')';
    }
    $sql = "SELECT u.id, p.display_name, c.name, c.name_es, c.admin1_name, c.country_name,
                   (p.city_id = :city) AS same_city,
                   (SELECT COUNT(*) FROM user_interests a JOIN user_interests b ON b.interest_id = a.interest_id
                     WHERE a.user_id = :me AND b.user_id = u.id) AS shared
            FROM users u JOIN profiles p ON p.user_id = u.id JOIN cities c ON c.id = p.city_id
            WHERE " . eligibleSql() . $exclude . "
            ORDER BY same_city DESC, shared DESC, RAND() LIMIT " . max(1, min($limit, ROUND_SIZE));
    $rows = qn($sql, $params)->fetchAll();
    $labels = interestLabelsFor(array_map(fn($r) => (int) $r['id'], $rows));
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
        $r['interests'] = $labels[$r['id']] ?? [];
        $r['city_label'] = cityLabel($r);
    }
    return $rows;
}

function isEligibleFor(array $me, int $otherId): bool
{
    return (bool) qn('SELECT 1 FROM users u JOIN profiles p ON p.user_id = u.id WHERE u.id = :other AND ' . eligibleSql(),
        ['me' => $me['id'], 'other' => $otherId, 'cooldown' => utcPlus('-' . REJECT_COOLDOWN_DAYS . ' days')])->fetchColumn();
}

/** La ronda de «YO ELIJO» se mantiene estable hasta que la persona pide una nueva. */
function currentRound(array $me, bool $fresh): array
{
    $saved = $_SESSION['round'] ?? null;
    if (!$fresh && is_array($saved) && ($saved['user'] ?? 0) === $me['id']) {
        $ids = array_map('intval', $saved['ids'] ?? []);
        $still = [];
        foreach ($ids as $id) {
            if (isEligibleFor($me, $id)) {
                $still[] = $id;
            }
        }
        if ($still) {
            $all = findCandidatesByIds($me, $still);
            return $all;
        }
    }
    $previous = is_array($saved) && ($saved['user'] ?? 0) === $me['id'] ? array_map('intval', $saved['ids'] ?? []) : [];
    $rows = findCandidates($me, ROUND_SIZE, $fresh ? $previous : []);
    if (!$rows && $fresh && $previous) {
        $rows = findCandidates($me, ROUND_SIZE); // si no hay personas nuevas, se repite el grupo
    }
    $_SESSION['round'] = ['user' => $me['id'], 'ids' => array_map(fn($r) => $r['id'], $rows)];
    return $rows;
}

function findCandidatesByIds(array $me, array $ids): array
{
    $rows = [];
    foreach ($ids as $id) {
        $p = publicProfile($id);
        if ($p) {
            $p['same_city'] = (int) ($p['city_id'] == $me['city_id']);
            $rows[] = $p;
        }
    }
    return $rows;
}
