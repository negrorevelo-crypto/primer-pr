<?php
declare(strict_types=1);

const REQUEST_TTL = '+24 hours';      // D-016
const MAX_PENDING_OUTGOING = 10;

function pairKey(int $a, int $b): string
{
    return min($a, $b) . '-' . max($a, $b);
}

function requireAvailable(array $me): void
{
    if ($me['city_id'] === null) {
        throw new UserError('Elige una ciudad en tu perfil para conocer a alguien.');
    }
    if ($me['availability'] !== 'available') {
        throw new UserError('Activa tu disponibilidad para enviar solicitudes.');
    }
}

function sendRequest(array $me, int $otherId, string $mode): void
{
    requireAvailable($me);
    $mode = $mode === 'surprise' ? 'surprise' : 'choose';
    if (!rateLimitHit('request', (string) $me['id'], 30, 86400)) {
        throw new UserError('Enviaste muchas solicitudes hoy. Vuelve a intentarlo mañana.');
    }
    $pending = (int) scalar("SELECT COUNT(*) FROM connection_requests WHERE sender_id = ? AND status = 'pending'", [$me['id']]);
    if ($pending >= MAX_PENDING_OUTGOING) {
        throw new UserError('Tienes 10 solicitudes esperando respuesta. Espera a que respondan o retira alguna.');
    }
    $reverse = one("SELECT id FROM connection_requests WHERE sender_id = ? AND receiver_id = ? AND status = 'pending'", [$otherId, $me['id']]);
    if ($reverse) {
        throw new UserError('Esta persona ya te envió una solicitud. Respóndela en Solicitudes.');
    }
    if (!isEligibleFor($me, $otherId)) {
        throw new UserError('Esta persona ya no está disponible para una solicitud.');
    }
    try {
        q('INSERT INTO connection_requests (sender_id, receiver_id, mode, active_pair, created_at, expires_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$me['id'], $otherId, $mode, pairKey($me['id'], $otherId), nowUtc(), utcPlus(REQUEST_TTL)]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            throw new UserError('Ya hay una solicitud abierta entre ustedes.');
        }
        throw $e;
    }
    $id = (int) db()->lastInsertId();
    notify($otherId, 'request_new', $me['display_name'] . ' quiere tomarse un tinto contigo. Tienes 24 horas para responder.', '/solicitudes', 'req-new-' . $id);
}

function withdrawRequest(array $me, int $id): void
{
    $n = q("UPDATE connection_requests SET status = 'withdrawn', active_pair = NULL, responded_at = ?
            WHERE id = ? AND sender_id = ? AND status = 'pending'", [nowUtc(), $id, $me['id']])->rowCount();
    if ($n === 0) {
        throw new UserError('Esa solicitud ya no está pendiente.');
    }
    // Al retirarla deja de ser visible para la otra persona (D-016).
    q('DELETE FROM notifications WHERE dedupe_key = ?', ['req-new-' . $id]);
}

function respondRequest(array $me, int $id, bool $accept): void
{
    transaction(function () use ($me, $id, $accept): void {
        $r = one("SELECT * FROM connection_requests WHERE id = ? AND receiver_id = ? AND status = 'pending' FOR UPDATE", [$id, $me['id']]);
        if (!$r || $r['expires_at'] <= nowUtc()) {
            throw new UserError('Esa solicitud ya no está disponible.');
        }
        $sender = (int) $r['sender_id'];
        $blocked = scalar('SELECT 1 FROM blocks WHERE (blocker_id = ? AND blocked_id = ?) OR (blocker_id = ? AND blocked_id = ?)', [$me['id'], $sender, $sender, $me['id']]);
        if ($blocked) {
            throw new UserError('Esa solicitud ya no está disponible.');
        }
        $now = nowUtc();
        if (!$accept) {
            q("UPDATE connection_requests SET status = 'rejected', active_pair = NULL, responded_at = ? WHERE id = ?", [$now, $id]);
            notify($sender, 'request_rejected', 'Una solicitud que enviaste no fue aceptada. Podrás volver a escribirle a esa persona en 30 días.', '/solicitudes');
            return;
        }
        q("UPDATE connection_requests SET status = 'accepted', active_pair = NULL, responded_at = ? WHERE id = ?", [$now, $id]);
        $low = min($me['id'], $sender);
        $high = max($me['id'], $sender);
        $existing = one('SELECT id FROM connections WHERE user_low_id = ? AND user_high_id = ? FOR UPDATE', [$low, $high]);
        if ($existing) {
            q('UPDATE connections SET closed_at = NULL, request_id = ? WHERE id = ?', [$id, $existing['id']]);
            $connId = (int) $existing['id'];
        } else {
            q('INSERT INTO connections (user_low_id, user_high_id, request_id, created_at) VALUES (?, ?, ?, ?)', [$low, $high, $id, $now]);
            $connId = (int) db()->lastInsertId();
        }
        notify($sender, 'request_accepted', $me['display_name'] . ' aceptó tu solicitud. Ya pueden proponer un plan.', '/conexion?id=' . $connId);
    });
}

function incomingRequests(int $me): array
{
    $rows = q("SELECT r.id, r.sender_id AS other_id, r.mode, r.created_at, r.expires_at, p.display_name, c.name, c.name_es, c.admin1_name, c.country_name
               FROM connection_requests r JOIN profiles p ON p.user_id = r.sender_id LEFT JOIN cities c ON c.id = p.city_id
               WHERE r.receiver_id = ? AND r.status = 'pending' AND r.expires_at > ? ORDER BY r.expires_at", [$me, nowUtc()])->fetchAll();
    return decorateRequests($rows);
}

function outgoingRequests(int $me): array
{
    $rows = q("SELECT r.id, r.receiver_id AS other_id, r.mode, r.created_at, r.expires_at, p.display_name, c.name, c.name_es, c.admin1_name, c.country_name
               FROM connection_requests r JOIN profiles p ON p.user_id = r.receiver_id LEFT JOIN cities c ON c.id = p.city_id
               WHERE r.sender_id = ? AND r.status = 'pending' AND r.expires_at > ? ORDER BY r.created_at DESC", [$me, nowUtc()])->fetchAll();
    return decorateRequests($rows);
}

function decorateRequests(array $rows): array
{
    $labels = interestLabelsFor(array_map(fn($r) => (int) $r['other_id'], $rows));
    foreach ($rows as &$r) {
        $r['other_id'] = (int) $r['other_id'];
        $r['interests'] = $labels[$r['other_id']] ?? [];
        $r['city_label'] = $r['name'] ? cityLabel($r) : 'Sin ciudad';
    }
    return $rows;
}

/** Conexiones abiertas de la persona, con la otra parte y su próximo plan. */
function myConnections(int $me): array
{
    $rows = q("SELECT c.id, c.created_at, IF(c.user_low_id = ?, c.user_high_id, c.user_low_id) AS other_id
               FROM connections c WHERE c.closed_at IS NULL AND (c.user_low_id = ? OR c.user_high_id = ?)
               ORDER BY c.created_at DESC", [$me, $me, $me])->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $p = publicProfile((int) $r['other_id']);
        if (!$p || $p['status'] === 'closed') {
            continue;
        }
        $r['other'] = $p;
        $r['favorite'] = (bool) scalar('SELECT 1 FROM favorites WHERE user_id = ? AND favorite_user_id = ?', [$me, $p['id']]);
        $r['open_plan'] = one("SELECT id, kind, status, scheduled_at, timezone FROM plans WHERE connection_id = ?
                               AND status IN ('proposed','awaiting_link','confirmed') AND scheduled_at > ? ORDER BY scheduled_at LIMIT 1", [$r['id'], nowUtc()]);
        $out[] = $r;
    }
    usort($out, fn($a, $b) => [$b['favorite'], $b['created_at']] <=> [$a['favorite'], $a['created_at']]);
    return $out;
}

/** Conexión abierta en la que participa :me, o null (control de acceso por propietario). */
function connectionFor(int $me, int $connectionId): ?array
{
    $c = one('SELECT id, user_low_id, user_high_id, created_at, closed_at FROM connections WHERE id = ? AND (user_low_id = ? OR user_high_id = ?)',
        [$connectionId, $me, $me]);
    if (!$c) {
        return null;
    }
    $c['other_id'] = (int) $c['user_low_id'] === $me ? (int) $c['user_high_id'] : (int) $c['user_low_id'];
    return $c;
}

function toggleFavorite(int $me, int $other): bool
{
    if (scalar('SELECT 1 FROM favorites WHERE user_id = ? AND favorite_user_id = ?', [$me, $other])) {
        q('DELETE FROM favorites WHERE user_id = ? AND favorite_user_id = ?', [$me, $other]);
        return false;
    }
    q('INSERT INTO favorites (user_id, favorite_user_id, created_at) VALUES (?, ?, ?)', [$me, $other, nowUtc()]);
    return true;
}
