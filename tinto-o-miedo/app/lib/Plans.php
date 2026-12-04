<?php
declare(strict_types=1);

/*
 * Coordinación por propuestas estructuradas, sin chat (D-017, D-032 a D-035, D-020, D-024).
 */

const PLAN_TTL = '+24 hours';
const FEEDBACK_DAYS = 7;

const CALL_HOSTS = [
    'zoom' => ['zoom.us'],
    'meet' => ['meet.google.com'],
    'teams' => ['teams.microsoft.com', 'teams.live.com'],
];

/** Fecha y hora escritas en la zona de la ciudad de la cita → instante UTC. */
function parsePlanTime(string $date, string $time, string $tz): string
{
    if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date) !== 1 || preg_match('/\A\d{2}:\d{2}\z/', $time) !== 1) {
        throw new UserError('Elige fecha y hora.');
    }
    $local = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time, new DateTimeZone($tz));
    if (!$local || $local->format('Y-m-d H:i') !== $date . ' ' . $time) {
        throw new UserError('La fecha u hora no es válida.');
    }
    $utc = $local->setTimezone(new DateTimeZone('UTC'));
    if ($utc->getTimestamp() < time() + 3600) {
        throw new UserError('Propón un momento con al menos una hora de anticipación.');
    }
    if ($utc->getTimestamp() > time() + 60 * 86400) {
        throw new UserError('Propón una fecha dentro de los próximos 60 días.');
    }
    return $utc->format('Y-m-d H:i:s');
}

function looksPrivatePlace(string $text): bool
{
    $t = searchKey($text);
    return preg_match('/\b(mi casa|tu casa|su casa|casa de|apartamento|apto|apt|domicilio|residencia|habitacion|cuarto|conjunto residencial|motel)\b/', $t) === 1;
}

/** Datos comunes de una propuesta o de un cambio. Devuelve columnas listas para guardar. */
function planFields(array $in, string $kind, int $defaultCityId): array
{
    $cityId = (int) ($in['city_id'] ?? 0) ?: $defaultCityId;
    $city = findCity($cityId);
    if (!$city) {
        throw new UserError('Elige la ciudad de la cita.');
    }
    $fields = [
        'city_id' => $cityId,
        'timezone' => $city['timezone'],
        'scheduled_at' => parsePlanTime((string) ($in['date'] ?? ''), (string) ($in['time'] ?? ''), $city['timezone']),
        'place_name' => null,
        'place_address' => null,
    ];
    if ($kind === 'in_person') {
        $name = normalizeName((string) ($in['place_name'] ?? ''));
        $address = normalizeName((string) ($in['place_address'] ?? ''));
        if (charCount($name) < 3 || charCount($name) > 120 || charCount($address) > 200) {
            throw new UserError('Escribe el nombre del lugar (entre 3 y 120 caracteres).');
        }
        if (empty($in['public_place'])) {
            throw new UserError('Confirma que el lugar es público. No se permiten domicilios privados.');
        }
        if (looksPrivatePlace($name . ' ' . $address)) {
            throw new UserError('El encuentro debe ser en un lugar público (un café, una biblioteca, un parque concurrido), no en una vivienda.');
        }
        $fields['place_name'] = $name;
        $fields['place_address'] = $address !== '' ? $address : null;
    }
    return $fields;
}

function planFor(int $me, int $planId): ?array
{
    $p = one('SELECT p.*, c.user_low_id, c.user_high_id, c.closed_at AS connection_closed_at
              FROM plans p JOIN connections c ON c.id = p.connection_id
              WHERE p.id = ? AND (c.user_low_id = ? OR c.user_high_id = ?)', [$planId, $me, $me]);
    if (!$p) {
        return null;
    }
    $p['other_id'] = (int) $p['user_low_id'] === $me ? (int) $p['user_high_id'] : (int) $p['user_low_id'];
    $p['mine'] = (int) $p['proposer_id'] === $me;
    return $p;
}

function openPlanExists(int $connectionId): bool
{
    return (bool) scalar("SELECT 1 FROM plans WHERE connection_id = ? AND (status IN ('proposed','awaiting_link')
                          OR (status = 'confirmed' AND scheduled_at > ?)) LIMIT 1", [$connectionId, nowUtc()]);
}

function assertConnectionUsable(array $me, array $conn): void
{
    if ($conn['closed_at'] !== null) {
        throw new UserError('Esta conexión ya no está activa.');
    }
    $other = one('SELECT status FROM users WHERE id = ?', [$conn['other_id']]);
    if (!$other || $other['status'] !== 'active') {
        throw new UserError('La otra persona no puede recibir propuestas en este momento.');
    }
    if (scalar('SELECT 1 FROM blocks WHERE (blocker_id = ? AND blocked_id = ?) OR (blocker_id = ? AND blocked_id = ?)',
        [$me['id'], $conn['other_id'], $conn['other_id'], $me['id']])) {
        throw new UserError('Esta conexión ya no está activa.');
    }
}

function proposePlan(array $me, array $conn, array $in, ?int $supersedes = null): int
{
    assertConnectionUsable($me, $conn);
    $kind = ($in['kind'] ?? '') === 'call' ? 'call' : 'in_person';
    $provider = null;
    if ($kind === 'call') {
        $provider = (string) ($in['provider'] ?? 'zoom');
        if (!isset(CALL_HOSTS[$provider])) {
            throw new UserError('Elige Zoom, Google Meet o Microsoft Teams.');
        }
    }
    $f = planFields($in, $kind, (int) ($me['city_id'] ?? 0));
    if (!rateLimitHit('plan', (string) $me['id'], 20, 86400)) {
        throw new UserError('Hiciste muchas propuestas hoy. Inténtalo mañana.');
    }
    return transaction(function () use ($me, $conn, $kind, $provider, $f, $supersedes): int {
        q('SELECT id FROM connections WHERE id = ? FOR UPDATE', [$conn['id']]);
        if ($supersedes !== null) {
            $n = q("UPDATE plans SET status = 'superseded', responded_at = ? WHERE id = ? AND connection_id = ? AND status = 'proposed' AND proposer_id <> ?",
                [nowUtc(), $supersedes, $conn['id'], $me['id']])->rowCount();
            if ($n === 0) {
                throw new UserError('Esa propuesta ya no admite cambios.');
            }
        }
        if (openPlanExists((int) $conn['id'])) {
            throw new UserError('Ya hay una propuesta o un plan próximo con esta persona. Respóndelo o cancélalo primero.');
        }
        $expires = min(utcPlus(PLAN_TTL), $f['scheduled_at']);
        q('INSERT INTO plans (connection_id, proposer_id, kind, call_provider, scheduled_at, timezone, city_id, place_name, place_address,
                              status, supersedes_id, created_at, expires_at)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'proposed\', ?, ?, ?)',
            [$conn['id'], $me['id'], $kind, $provider, $f['scheduled_at'], $f['timezone'], $f['city_id'], $f['place_name'], $f['place_address'],
             $supersedes, nowUtc(), $expires]);
        $id = (int) db()->lastInsertId();
        $what = $kind === 'call' ? 'una llamada por ' . providerLabel($provider) : 'un tinto en persona';
        $verb = $supersedes ? ' sugirió otro momento: ' : ' te propone ';
        notify($conn['other_id'], 'plan_proposed', $me['display_name'] . $verb . $what . '. Tienes 24 horas para responder.', '/plan?id=' . $id);
        return $id;
    });
}

function respondPlan(array $me, int $planId, bool $accept): void
{
    transaction(function () use ($me, $planId, $accept): void {
        $p = planFor($me['id'], $planId);
        if (!$p || $p['mine'] || $p['status'] !== 'proposed' || $p['expires_at'] <= nowUtc()) {
            throw new UserError('Esa propuesta ya no está disponible.');
        }
        q('SELECT id FROM plans WHERE id = ? FOR UPDATE', [$planId]);
        $now = nowUtc();
        if (!$accept) {
            q("UPDATE plans SET status = 'rejected', responded_at = ? WHERE id = ? AND status = 'proposed'", [$now, $planId]);
            notify((int) $p['proposer_id'], 'plan_rejected', $me['display_name'] . ' no puede en ese momento. La conexión sigue abierta: puedes proponer otra fecha o modalidad.', '/plan?id=' . $planId);
            return;
        }
        if ($p['kind'] === 'call') {
            q("UPDATE plans SET status = 'awaiting_link', responded_at = ? WHERE id = ? AND status = 'proposed'", [$now, $planId]);
            notify((int) $p['proposer_id'], 'plan_link_needed', $me['display_name'] . ' aceptó la llamada. Crea un enlace nuevo y añádelo para confirmarla.', '/plan?id=' . $planId);
            return;
        }
        q("UPDATE plans SET status = 'confirmed', responded_at = ?, confirmed_at = ? WHERE id = ? AND status = 'proposed'", [$now, $now, $planId]);
        notify((int) $p['proposer_id'], 'plan_confirmed', $me['display_name'] . ' confirmó el tinto. Revisa los detalles del plan.', '/plan?id=' . $planId);
    });
}

function withdrawPlan(array $me, int $planId): void
{
    $n = q("UPDATE plans p JOIN connections c ON c.id = p.connection_id SET p.status = 'withdrawn', p.responded_at = ?
            WHERE p.id = ? AND p.proposer_id = ? AND p.status = 'proposed'", [nowUtc(), $planId, $me['id']])->rowCount();
    if ($n === 0) {
        throw new UserError('Esa propuesta ya no se puede retirar.');
    }
}

/** Valida un enlace de llamada: HTTPS, dominio aprobado del proveedor elegido, sin credenciales embebidas. */
function validateCallLink(string $url, string $provider): string
{
    $url = trim($url);
    if (strlen($url) > 500 || !filter_var($url, FILTER_VALIDATE_URL)) {
        throw new UserError('Pega el enlace completo de la reunión.');
    }
    $parts = parse_url($url);
    $host = strtolower((string) ($parts['host'] ?? ''));
    if (($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
        throw new UserError('El enlace debe empezar por https:// y no llevar usuario, contraseña ni puerto.');
    }
    $allowed = false;
    foreach (CALL_HOSTS[$provider] ?? [] as $base) {
        if ($host === $base || str_ends_with($host, '.' . $base)) {
            $allowed = true;
        }
    }
    if (!$allowed) {
        throw new UserError('El enlace no es de ' . providerLabel($provider) . '. Solo se aceptan enlaces del proveedor acordado.');
    }
    if (empty($parts['path']) || $parts['path'] === '/') {
        throw new UserError('Ese enlace no parece el de una reunión concreta.');
    }
    return $url;
}

function requireLinkChecks(array $in, bool $revocation = false): void
{
    $checks = ['check_new' => 'el enlace es nuevo y solo para esta llamada',
               'check_waiting' => 'la reunión tiene sala de espera o contraseña',
               'check_recording' => 'la grabación, la transcripción y las notas automáticas están desactivadas'];
    if ($revocation) {
        $checks['check_revoked'] = 'ya eliminaste o revocaste el enlace anterior en el proveedor';
    }
    foreach ($checks as $key => $text) {
        if (empty($in[$key])) {
            throw new UserError('Confirma que ' . $text . '.');
        }
    }
}

function addCallLink(array $me, int $planId, array $in): void
{
    transaction(function () use ($me, $planId, $in): void {
        $p = planFor($me['id'], $planId);
        if (!$p || !$p['mine'] || $p['status'] !== 'awaiting_link' || $p['scheduled_at'] <= nowUtc()) {
            throw new UserError('Esta llamada ya no espera un enlace.');
        }
        $url = validateCallLink((string) ($in['link'] ?? ''), (string) $p['call_provider']);
        requireLinkChecks($in);
        q("UPDATE plans SET status = 'confirmed', confirmed_at = ?, link_url = ?, link_owner_id = ?, link_confirmed_at = ?
           WHERE id = ? AND status = 'awaiting_link'", [nowUtc(), $url, $me['id'], nowUtc(), $planId]);
        notify($p['other_id'], 'plan_confirmed', 'La llamada quedó confirmada. El enlace está en el plan (solo visible con tu sesión iniciada).', '/plan?id=' . $planId);
    });
}

function cancelPlan(array $me, int $planId): void
{
    transaction(function () use ($me, $planId): void {
        $p = planFor($me['id'], $planId);
        if (!$p || !in_array($p['status'], ['confirmed', 'awaiting_link'], true) || $p['scheduled_at'] <= nowUtc()) {
            throw new UserError('Este plan ya no se puede cancelar.');
        }
        q("UPDATE plans SET status = 'cancelled', cancelled_at = ?, cancelled_by = ?, link_url = NULL WHERE id = ?", [nowUtc(), $me['id'], $planId]);
        q("UPDATE plan_changes SET status = 'withdrawn', responded_at = ? WHERE plan_id = ? AND status IN ('pending','awaiting_link')", [nowUtc(), $planId]);
        q("UPDATE email_outbox SET status = 'cancelled' WHERE status = 'pending' AND dedupe_key LIKE ?", ['plan-' . $planId . '-%']);
        notify($p['other_id'], 'plan_cancelled', $me['display_name'] . ' canceló el plan del ' . fechaCita($p['scheduled_at'], $p['timezone']) . '.', '/plan?id=' . $planId);
        if ($p['link_owner_id'] !== null) {
            notify((int) $p['link_owner_id'], 'link_revoke', 'La llamada se canceló. Elimina o revoca el enlace en ' . providerLabel($p['call_provider']) . ': la app no puede hacerlo por ti.', '/plan?id=' . $planId);
        }
    });
}

function pendingChange(int $planId): ?array
{
    return one("SELECT * FROM plan_changes WHERE plan_id = ? AND status IN ('pending','awaiting_link') ORDER BY id DESC LIMIT 1", [$planId]);
}

function requestChange(array $me, int $planId, array $in): void
{
    $p = planFor($me['id'], $planId);
    if (!$p || $p['status'] !== 'confirmed' || $p['scheduled_at'] <= nowUtc()) {
        throw new UserError('Este plan ya no admite cambios.');
    }
    if (pendingChange($planId)) {
        throw new UserError('Ya hay un cambio pendiente para este plan.');
    }
    $f = planFields($in, $p['kind'], (int) $p['city_id']);
    q('INSERT INTO plan_changes (plan_id, requested_by, scheduled_at, timezone, city_id, place_name, place_address, created_at, expires_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$planId, $me['id'], $f['scheduled_at'], $f['timezone'], $f['city_id'], $f['place_name'], $f['place_address'], nowUtc(),
         min(utcPlus(PLAN_TTL), $p['scheduled_at'])]);
    notify($p['other_id'], 'change_requested', $me['display_name'] . ' pide cambiar el plan. Si no respondes en 24 horas, se mantiene el plan original.', '/plan?id=' . $planId);
}

function respondChange(array $me, int $planId, bool $accept): void
{
    transaction(function () use ($me, $planId, $accept): void {
        $p = planFor($me['id'], $planId);
        $c = $p ? one("SELECT * FROM plan_changes WHERE plan_id = ? AND status = 'pending' FOR UPDATE", [$planId]) : null;
        if (!$p || !$c || (int) $c['requested_by'] === $me['id'] || $c['expires_at'] <= nowUtc() || $p['status'] !== 'confirmed') {
            throw new UserError('Ese cambio ya no está disponible.');
        }
        $now = nowUtc();
        if (!$accept) {
            q("UPDATE plan_changes SET status = 'rejected', responded_at = ? WHERE id = ?", [$now, $c['id']]);
            notify((int) $c['requested_by'], 'change_rejected', 'El cambio no fue aceptado. Se mantiene el plan original.', '/plan?id=' . $planId);
            return;
        }
        if ($p['kind'] === 'call') {
            // Para llamadas, el cambio rige cuando quien creó el enlace añade uno nuevo y confirma que revocó el anterior (D-035).
            q("UPDATE plan_changes SET status = 'awaiting_link', responded_at = ? WHERE id = ?", [$now, $c['id']]);
            notify((int) $p['link_owner_id'], 'change_link_needed', 'Se aceptó el cambio de la llamada. Crea un enlace nuevo, revoca el anterior y añádelo para que el cambio rija.', '/plan?id=' . $planId);
            if ((int) $p['link_owner_id'] !== (int) $c['requested_by']) {
                notify((int) $c['requested_by'], 'change_accepted', 'Se aceptó tu cambio. Falta el enlace nuevo; mientras tanto sigue el horario original.', '/plan?id=' . $planId);
            }
            return;
        }
        applyChange($p, $c);
        notify((int) $c['requested_by'], 'change_accepted', $me['display_name'] . ' aceptó el cambio. El plan ya está actualizado.', '/plan?id=' . $planId);
    });
}

function applyChange(array $plan, array $change, ?string $newLink = null): void
{
    q("UPDATE plans SET scheduled_at = ?, timezone = ?, city_id = ?, place_name = ?, place_address = ?,
              link_url = COALESCE(?, link_url), link_confirmed_at = IF(? IS NULL, link_confirmed_at, ?),
              reminder24_sent_at = NULL, reminder1_sent_at = NULL WHERE id = ?",
        [$change['scheduled_at'], $change['timezone'], $change['city_id'], $change['place_name'], $change['place_address'],
         $newLink, $newLink, nowUtc(), $plan['id']]);
    q("UPDATE plan_changes SET status = 'applied', responded_at = COALESCE(responded_at, ?) WHERE id = ?", [nowUtc(), $change['id']]);
    q("UPDATE email_outbox SET status = 'cancelled' WHERE status = 'pending' AND dedupe_key LIKE ?", ['plan-' . $plan['id'] . '-%']);
    q("DELETE FROM notifications WHERE dedupe_key LIKE ? AND read_at IS NULL", ['plan-' . $plan['id'] . '-%']);
}

function addChangeLink(array $me, int $planId, array $in): void
{
    transaction(function () use ($me, $planId, $in): void {
        $p = planFor($me['id'], $planId);
        $c = $p ? one("SELECT * FROM plan_changes WHERE plan_id = ? AND status = 'awaiting_link' FOR UPDATE", [$planId]) : null;
        if (!$p || !$c || (int) $p['link_owner_id'] !== $me['id'] || $p['status'] !== 'confirmed') {
            throw new UserError('Este cambio ya no espera un enlace.');
        }
        $url = validateCallLink((string) ($in['link'] ?? ''), (string) $p['call_provider']);
        if (hash_equals((string) $p['link_url'], $url)) {
            throw new UserError('Usa un enlace nuevo, distinto del anterior.');
        }
        requireLinkChecks($in, true);
        applyChange($p, $c, $url);
        notify($p['other_id'], 'change_applied', 'La llamada cambió de horario y tiene un enlace nuevo. Revisa el plan.', '/plan?id=' . $planId);
    });
}

function withdrawChange(array $me, int $planId): void
{
    $n = q("UPDATE plan_changes SET status = 'withdrawn', responded_at = ? WHERE plan_id = ? AND requested_by = ? AND status = 'pending'",
        [nowUtc(), $planId, $me['id']])->rowCount();
    if ($n === 0) {
        throw new UserError('Ese cambio ya no se puede retirar.');
    }
}

/* ---------- Después del plan: respuestas privadas (D-018, D-026) ---------- */

function feedbackWindowOpen(array $p): bool
{
    if ($p['status'] !== 'confirmed' || $p['scheduled_at'] > nowUtc()) {
        return false;
    }
    $close = (new DateTimeImmutable($p['scheduled_at'], new DateTimeZone('UTC')))->modify('+' . FEEDBACK_DAYS . ' days')->format('Y-m-d H:i:s');
    return nowUtc() < $close;
}

function feedbackCloseAt(array $p): string
{
    return (new DateTimeImmutable($p['scheduled_at'], new DateTimeZone('UTC')))->modify('+' . FEEDBACK_DAYS . ' days')->format('Y-m-d H:i:s');
}

function saveFeedback(array $me, int $planId, ?bool $happened, ?bool $repeat): void
{
    $p = planFor($me['id'], $planId);
    if (!$p || !feedbackWindowOpen($p)) {
        throw new UserError('El registro de este plan ya está cerrado.');
    }
    if ($happened === false) {
        $repeat = null;
    }
    q('INSERT INTO plan_feedback (plan_id, user_id, happened, would_repeat, updated_at) VALUES (?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE happened = VALUES(happened), would_repeat = VALUES(would_repeat), updated_at = VALUES(updated_at)',
        [$planId, $me['id'], $happened === null ? null : (int) $happened, $repeat === null ? null : (int) $repeat, nowUtc()]);
}

function myFeedback(int $me, int $planId): ?array
{
    return one('SELECT happened, would_repeat FROM plan_feedback WHERE plan_id = ? AND user_id = ?', [$planId, $me]);
}

/**
 * Sugerencia de reencuentro: solo cuando el registro ya cerró y ambas personas marcaron que repetirían.
 * Esperar al cierre evita que alguien deduzca la respuesta individual de la otra persona.
 */
function mutualRepeat(array $p): bool
{
    if ($p['status'] !== 'confirmed' || nowUtc() < feedbackCloseAt($p)) {
        return false;
    }
    return (int) scalar('SELECT COUNT(*) FROM plan_feedback WHERE plan_id = ? AND would_repeat = 1', [$p['id']]) === 2;
}

function upcomingPlans(int $me): array
{
    return q("SELECT p.*, IF(c.user_low_id = ?, c.user_high_id, c.user_low_id) AS other_id, ci.name AS city_name
              FROM plans p JOIN connections c ON c.id = p.connection_id JOIN cities ci ON ci.id = p.city_id
              WHERE (c.user_low_id = ? OR c.user_high_id = ?) AND p.status IN ('proposed','awaiting_link','confirmed') AND p.scheduled_at > ?
              ORDER BY p.scheduled_at", [$me, $me, $me, nowUtc()])->fetchAll();
}

function pastPlans(int $me): array
{
    return q("SELECT p.*, IF(c.user_low_id = ?, c.user_high_id, c.user_low_id) AS other_id, ci.name AS city_name
              FROM plans p JOIN connections c ON c.id = p.connection_id JOIN cities ci ON ci.id = p.city_id
              WHERE (c.user_low_id = ? OR c.user_high_id = ?) AND p.status IN ('confirmed','cancelled') AND p.scheduled_at <= ?
              ORDER BY p.scheduled_at DESC LIMIT 50", [$me, $me, $me, nowUtc()])->fetchAll();
}
