<?php
declare(strict_types=1);

/* Bloqueo y denuncia son acciones distintas (D-021). Ambas son gratuitas. */

function blockUser(array $me, int $other): void
{
    if (!hasRelation($me['id'], $other) || !scalar('SELECT 1 FROM users WHERE id = ?', [$other])) {
        throw new UserError('No se pudo bloquear a esa persona.');
    }
    transaction(function () use ($me, $other): void {
        $now = nowUtc();
        q('INSERT IGNORE INTO blocks (blocker_id, blocked_id, created_at) VALUES (?, ?, ?)', [$me['id'], $other, $now]);
        q("UPDATE connection_requests SET status = 'withdrawn', active_pair = NULL, responded_at = ?
           WHERE status = 'pending' AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))",
            [$now, $me['id'], $other, $other, $me['id']]);
        $conn = one('SELECT id FROM connections WHERE user_low_id = ? AND user_high_id = ?', [min($me['id'], $other), max($me['id'], $other)]);
        if ($conn) {
            $plans = q("SELECT id, link_owner_id, call_provider FROM plans WHERE connection_id = ? AND status IN ('proposed','awaiting_link','confirmed') AND scheduled_at > ?",
                [$conn['id'], $now])->fetchAll();
            foreach ($plans as $p) {
                q("UPDATE plans SET status = 'cancelled', cancelled_at = ?, cancelled_by = ?, link_url = NULL WHERE id = ?", [$now, $me['id'], $p['id']]);
                q("UPDATE plan_changes SET status = 'withdrawn' WHERE plan_id = ? AND status IN ('pending','awaiting_link')", [$p['id']]);
                notify($other, 'plan_cancelled', 'Un plan fue cancelado por la otra persona.', '/planes');
                if ($p['link_owner_id'] !== null) {
                    notify((int) $p['link_owner_id'], 'link_revoke', 'Se canceló una llamada. Revoca el enlace en ' . providerLabel($p['call_provider']) . '.', '/planes');
                }
            }
            q('UPDATE connections SET closed_at = ? WHERE id = ?', [$now, $conn['id']]);
        }
        q('DELETE FROM favorites WHERE (user_id = ? AND favorite_user_id = ?) OR (user_id = ? AND favorite_user_id = ?)', [$me['id'], $other, $other, $me['id']]);
    });
    unset($_SESSION['surprise']);
}

function unblockUser(array $me, int $other): void
{
    q('DELETE FROM blocks WHERE blocker_id = ? AND blocked_id = ?', [$me['id'], $other]);
}

function blockedList(int $me): array
{
    return q('SELECT b.blocked_id, b.created_at, p.display_name FROM blocks b JOIN profiles p ON p.user_id = b.blocked_id
              WHERE b.blocker_id = ? ORDER BY b.created_at DESC', [$me])->fetchAll();
}

function fileReport(array $me, int $other, string $category, string $description): void
{
    if (!hasRelation($me['id'], $other) || !scalar("SELECT 1 FROM users WHERE id = ? AND status <> 'closed'", [$other])) {
        throw new UserError('No se pudo registrar la denuncia.');
    }
    if (!isset(REPORT_CATEGORIES[$category])) {
        throw new UserError('Elige una categoría.');
    }
    $description = trim($description);
    if (charCount($description) > 500) {
        throw new UserError('La descripción admite hasta 500 caracteres.');
    }
    if (!rateLimitHit('report', (string) $me['id'], 10, 86400)) {
        throw new UserError('Registraste muchas denuncias hoy. Si es urgente, escribe al equipo de soporte.');
    }
    q('INSERT INTO reports (reporter_id, reported_id, category, description, created_at, due_at) VALUES (?, ?, ?, ?, ?, ?)',
        [$me['id'], $other, $category, $description !== '' ? $description : null, nowUtc(), utcPlus('+48 hours')]);
    notify($me['id'], 'report_received', 'Recibimos tu denuncia. Una persona del equipo la revisará; te avisaremos cuando se cierre.', '/avisos');
}

/**
 * Solo se puede bloquear o denunciar a alguien con quien hubo contacto en la app
 * (sugerencia mostrada, solicitud o conexión). Evita recorrer ids para ver nombres.
 */
function hasRelation(int $me, int $other): bool
{
    if ($me === $other) {
        return false;
    }
    $round = $_SESSION['round']['ids'] ?? [];
    $surprise = $_SESSION['surprise']['id'] ?? null;
    if ((is_array($round) && in_array($other, array_map('intval', $round), true)) || (int) $surprise === $other) {
        return true;
    }
    return (bool) scalar('SELECT 1 FROM connection_requests WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) LIMIT 1',
            [$me, $other, $other, $me])
        || (bool) scalar('SELECT 1 FROM connections WHERE user_low_id = ? AND user_high_id = ?', [min($me, $other), max($me, $other)]);
}
