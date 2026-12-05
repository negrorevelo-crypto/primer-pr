<?php
declare(strict_types=1);

/*
 * Moderación humana (D-021). Solo cuentas con role = 'moderator' (bin/make-moderator.php).
 * Nunca se revela a la persona denunciada quién la denunció; quien denuncia no conoce las medidas.
 */

function openReports(): array
{
    return q("SELECT r.id, r.category, r.created_at, r.due_at, p.display_name AS reported_name, r.reported_id,
                     (SELECT COUNT(*) FROM reports r2 WHERE r2.reported_id = r.reported_id) AS total_reports
              FROM reports r JOIN profiles p ON p.user_id = r.reported_id
              WHERE r.status = 'open' ORDER BY r.due_at")->fetchAll();
}

function reportDetail(int $id): ?array
{
    return one("SELECT r.*, pr.display_name AS reported_name, u.status AS reported_status, u.created_at AS reported_since,
                       pp.display_name AS reporter_name
                FROM reports r JOIN profiles pr ON pr.user_id = r.reported_id JOIN users u ON u.id = r.reported_id
                JOIN profiles pp ON pp.user_id = r.reporter_id WHERE r.id = ?", [$id]);
}

function resolveReport(array $mod, int $reportId, string $outcome, int $days, string $note): void
{
    if (!in_array($outcome, ['no_action', 'warning', 'suspension', 'closure'], true)) {
        throw new UserError('Elige una decisión.');
    }
    if ($outcome === 'suspension' && ($days < 1 || $days > 90)) {
        throw new UserError('La suspensión temporal debe durar entre 1 y 90 días.');
    }
    transaction(function () use ($mod, $reportId, $outcome, $days, $note): void {
        $r = one("SELECT * FROM reports WHERE id = ? AND status = 'open' FOR UPDATE", [$reportId]);
        if (!$r) {
            throw new UserError('Esa denuncia ya está cerrada.');
        }
        if ((int) $r['reported_id'] === $mod['id'] || (int) $r['reporter_id'] === $mod['id']) {
            throw new UserError('No puedes revisar una denuncia en la que participas.');
        }
        $now = nowUtc();
        q("UPDATE reports SET status = 'closed', closed_at = ?, reviewer_id = ?, outcome = ?, internal_note = ? WHERE id = ?",
            [$now, $mod['id'], $outcome, mb_substr(trim($note), 0, 500) ?: null, $reportId]);
        notify((int) $r['reporter_id'], 'report_closed', 'Cerramos la revisión de tu denuncia. Gracias por ayudarnos a cuidar la comunidad.', '/avisos');
        if ($outcome === 'no_action') {
            return;
        }
        $target = (int) $r['reported_id'];
        $until = $outcome === 'suspension' ? utcPlus('+' . $days . ' days') : null;
        q('INSERT INTO moderation_actions (report_id, user_id, action, suspended_until, moderator_id, created_at, appeal_deadline) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$reportId, $target, $outcome, $until, $mod['id'], $now, utcPlus('+7 days')]);
        if ($outcome === 'suspension') {
            q("UPDATE users SET status = 'suspended', suspended_until = ? WHERE id = ? AND status IN ('active','suspended')", [$until, $target]);
            q("UPDATE profiles SET availability = 'paused' WHERE user_id = ?", [$target]);
            notify($target, 'moderation', 'Tu cuenta quedó suspendida temporalmente tras una revisión. Puedes apelar dentro de 7 días.', '/cuenta-restringida');
        } elseif ($outcome === 'closure') {
            q("UPDATE users SET status = 'banned', suspended_until = NULL WHERE id = ? AND status <> 'closed'", [$target]);
            q("UPDATE profiles SET availability = 'paused' WHERE user_id = ?", [$target]);
            notify($target, 'moderation', 'Tu cuenta fue cerrada tras una revisión. Puedes apelar dentro de 7 días.', '/cuenta-restringida');
        } else {
            notify($target, 'moderation', 'Recibiste una advertencia tras una revisión de tu conducta en la app. Puedes apelar dentro de 7 días.', '/cuenta-restringida');
        }
        securityEvent($target, 'moderation_' . $outcome);
    });
}

function latestAction(int $userId): ?array
{
    return one('SELECT a.*, (SELECT status FROM appeals WHERE action_id = a.id) AS appeal_status
                FROM moderation_actions a WHERE a.user_id = ? AND a.reverted_at IS NULL ORDER BY a.id DESC LIMIT 1', [$userId]);
}

function fileAppeal(array $user, int $actionId, string $body): void
{
    $body = trim($body);
    if (charCount($body) < 10 || charCount($body) > 1000) {
        throw new UserError('Cuéntanos tu apelación en 10 a 1000 caracteres.');
    }
    $a = one('SELECT * FROM moderation_actions WHERE id = ? AND user_id = ? AND reverted_at IS NULL', [$actionId, $user['id']]);
    if (!$a || $a['appeal_deadline'] <= nowUtc()) {
        throw new UserError('El plazo para apelar esta decisión ya terminó.');
    }
    try {
        q('INSERT INTO appeals (action_id, user_id, body, created_at, due_at) VALUES (?, ?, ?, ?, ?)',
            [$actionId, $user['id'], $body, nowUtc(), utcPlus('+7 days')]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            throw new UserError('Ya enviaste una apelación para esta decisión.');
        }
        throw $e;
    }
    notify($user['id'], 'appeal_received', 'Recibimos tu apelación. Otra persona del equipo la revisará.', '/cuenta-restringida');
}

function openAppeals(): array
{
    return q("SELECT ap.id, ap.created_at, ap.due_at, a.action, a.moderator_id, p.display_name
              FROM appeals ap JOIN moderation_actions a ON a.id = ap.action_id JOIN profiles p ON p.user_id = ap.user_id
              WHERE ap.status = 'open' ORDER BY ap.due_at")->fetchAll();
}

function appealDetail(int $id): ?array
{
    return one('SELECT ap.*, a.action, a.suspended_until, a.moderator_id, a.report_id, a.created_at AS action_at, p.display_name
                FROM appeals ap JOIN moderation_actions a ON a.id = ap.action_id JOIN profiles p ON p.user_id = ap.user_id WHERE ap.id = ?', [$id]);
}

/** La apelación la decide un moderador distinto del que tomó la medida; su decisión es final dentro de la app. */
function decideAppeal(array $mod, int $appealId, bool $revert): void
{
    transaction(function () use ($mod, $appealId, $revert): void {
        $ap = one("SELECT ap.*, a.moderator_id, a.action, a.id AS action_id FROM appeals ap JOIN moderation_actions a ON a.id = ap.action_id
                   WHERE ap.id = ? AND ap.status = 'open' FOR UPDATE", [$appealId]);
        if (!$ap) {
            throw new UserError('Esa apelación ya fue resuelta.');
        }
        if ((int) $ap['moderator_id'] === $mod['id'] || (int) $ap['user_id'] === $mod['id']) {
            throw new UserError('La apelación debe revisarla otra persona del equipo.');
        }
        $now = nowUtc();
        q('UPDATE appeals SET status = ?, reviewer_id = ?, decided_at = ? WHERE id = ?', [$revert ? 'reverted' : 'upheld', $mod['id'], $now, $appealId]);
        if ($revert) {
            q('UPDATE moderation_actions SET reverted_at = ? WHERE id = ?', [$now, $ap['action_id']]);
            q("UPDATE users SET status = 'active', suspended_until = NULL WHERE id = ? AND status IN ('suspended','banned')", [$ap['user_id']]);
            notify((int) $ap['user_id'], 'appeal_decided', 'Revisamos tu apelación y revertimos la decisión. Tu acceso quedó restablecido.', '/');
        } else {
            notify((int) $ap['user_id'], 'appeal_decided', 'Revisamos tu apelación y se mantiene la decisión. Esta respuesta es final dentro de la app.', '/cuenta-restringida');
        }
    });
}
