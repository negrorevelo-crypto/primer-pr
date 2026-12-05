<?php
declare(strict_types=1);

/*
 * Vencimientos y recordatorios. Se ejecuta en cada visita autenticada (barato e idempotente)
 * y en la tarea programada bin/cron.php (cada 5 a 15 minutos en Plesk).
 */

function expireStale(): void
{
    $now = nowUtc();
    foreach (q("SELECT id, sender_id FROM connection_requests WHERE status = 'pending' AND expires_at <= ?", [$now])->fetchAll() as $r) {
        if (q("UPDATE connection_requests SET status = 'expired', active_pair = NULL WHERE id = ? AND status = 'pending'", [$r['id']])->rowCount()) {
            notify((int) $r['sender_id'], 'request_expired', 'Una solicitud que enviaste venció sin respuesta.', '/solicitudes', 'req-exp-' . $r['id']);
        }
    }
    foreach (q("SELECT id, proposer_id FROM plans WHERE status = 'proposed' AND expires_at <= ?", [$now])->fetchAll() as $p) {
        if (q("UPDATE plans SET status = 'expired' WHERE id = ? AND status = 'proposed'", [$p['id']])->rowCount()) {
            notify((int) $p['proposer_id'], 'plan_expired', 'Tu propuesta venció sin respuesta. La conexión sigue abierta para proponer otra.', '/plan?id=' . $p['id'], 'plan-exp-' . $p['id']);
        }
    }
    q("UPDATE plans SET status = 'expired' WHERE status = 'awaiting_link' AND scheduled_at <= ?", [$now]);
    foreach (q("SELECT ch.id, ch.plan_id, ch.requested_by FROM plan_changes ch JOIN plans p ON p.id = ch.plan_id
                WHERE (ch.status = 'pending' AND ch.expires_at <= ?) OR (ch.status = 'awaiting_link' AND p.scheduled_at <= ?)", [$now, $now])->fetchAll() as $c) {
        if (q("UPDATE plan_changes SET status = 'expired' WHERE id = ? AND status IN ('pending','awaiting_link')", [$c['id']])->rowCount()) {
            notify((int) $c['requested_by'], 'change_expired', 'El cambio no se completó a tiempo. Se mantiene el plan original.', '/plan?id=' . $c['plan_id'], 'chg-exp-' . $c['id']);
        }
    }
}

/** Recordatorios 24 h y 1 h antes (D-036): aviso interno siempre; correo genérico si la persona no lo desactivó. */
function sendReminders(): void
{
    $now = nowUtc();
    $windows = [
        ['col' => 'reminder24_sent_at', 'within' => '+24 hours', 'tag' => '24h', 'text' => 'mañana'],
        ['col' => 'reminder1_sent_at', 'within' => '+1 hour', 'tag' => '1h', 'text' => 'en una hora'],
    ];
    foreach ($windows as $w) {
        $rows = q("SELECT p.id, p.kind, p.scheduled_at, p.timezone, c.user_low_id, c.user_high_id FROM plans p JOIN connections c ON c.id = p.connection_id
                   WHERE p.status = 'confirmed' AND p.{$w['col']} IS NULL AND p.scheduled_at > ? AND p.scheduled_at <= ?",
            [$now, utcPlus($w['within'])])->fetchAll();
        foreach ($rows as $p) {
            q("UPDATE plans SET {$w['col']} = ? WHERE id = ?", [$now, $p['id']]);
            if ($w['tag'] === '24h' && $p['scheduled_at'] <= utcPlus('+1 hour')) {
                continue; // demasiado tarde para el de 24 h: lo cubre el de 1 h
            }
            $what = $p['kind'] === 'call' ? 'Tu llamada' : 'Tu tinto';
            foreach ([(int) $p['user_low_id'], (int) $p['user_high_id']] as $uid) {
                notify($uid, 'reminder', $what . ' es ' . $w['text'] . ': ' . fechaCita($p['scheduled_at'], $p['timezone']) . '.', '/plan?id=' . $p['id'],
                    'plan-' . $p['id'] . '-rem' . $w['tag'] . '-' . $uid . '-' . substr(md5($p['scheduled_at']), 0, 8));
                queueEmail($uid, 'reminder', 'Tienes un plan pronto en Tinto o Miedo',
                    "Hola:\n\nTienes un plan confirmado " . $w['text'] . ".\nEntra a la app para ver los detalles: " . baseUrl() . "/planes\n\n" .
                    "Puedes desactivar estos correos en Ajustes. Los avisos dentro de la app siguen activos.",
                    'plan-' . $p['id'] . '-' . $w['tag'] . '-' . $uid . '-' . substr(md5($p['scheduled_at']), 0, 8));
            }
        }
    }
}

/** Aviso 24 h antes del cierre del registro privado, solo a quien no respondió (D-018). */
function sendFeedbackNudges(): void
{
    $rows = q("SELECT p.id, p.scheduled_at, c.user_low_id, c.user_high_id FROM plans p JOIN connections c ON c.id = p.connection_id
               WHERE p.status = 'confirmed' AND p.feedback_nudge_sent_at IS NULL
                 AND p.scheduled_at <= ? AND p.scheduled_at > ?", [utcPlus('-' . (FEEDBACK_DAYS - 1) . ' days'), utcPlus('-' . FEEDBACK_DAYS . ' days')])->fetchAll();
    foreach ($rows as $p) {
        q('UPDATE plans SET feedback_nudge_sent_at = ? WHERE id = ?', [nowUtc(), $p['id']]);
        foreach ([(int) $p['user_low_id'], (int) $p['user_high_id']] as $uid) {
            $answered = scalar('SELECT happened IS NOT NULL FROM plan_feedback WHERE plan_id = ? AND user_id = ?', [$p['id'], $uid]);
            if (!$answered) {
                notify($uid, 'feedback_nudge', 'Mañana se cierra el registro privado de un plan. ¿Ocurrió? ¿Repetirías?', '/plan?id=' . $p['id'], 'fb-' . $p['id'] . '-' . $uid);
            }
        }
    }
}

/** Denuncias que superan 48 h: aviso a quien denunció de que sigue en revisión, sin detalles. */
function notifyOverdueReports(): void
{
    foreach (q("SELECT id, reporter_id FROM reports WHERE status = 'open' AND due_at <= ? AND overdue_notified_at IS NULL", [nowUtc()])->fetchAll() as $r) {
        q('UPDATE reports SET overdue_notified_at = ? WHERE id = ?', [nowUtc(), $r['id']]);
        notify((int) $r['reporter_id'], 'report_overdue', 'Tu denuncia sigue en revisión. Te avisaremos cuando se cierre.', '/avisos', 'rep-od-' . $r['id']);
    }
}

function runHousekeeping(bool $full = false): void
{
    expireStale();
    sendReminders();
    sendFeedbackNudges();
    notifyOverdueReports();
    if ($full) {
        processOutbox();
        q('DELETE FROM action_rate_limits WHERE window_started_at < ?', [utcPlus('-2 days')]);
        q('DELETE FROM login_rate_limits WHERE window_started_at < ? AND (blocked_until IS NULL OR blocked_until < ?)', [utcPlus('-1 day'), nowUtc()]);
    }
}
