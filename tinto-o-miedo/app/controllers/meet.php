<?php
declare(strict_types=1);

function pageHome(): void
{
    $me = requireUser();
    $city = $me['city_id'] ? findCity((int) $me['city_id']) : null;
    $plans = upcomingPlans($me['id']);
    $next = null;
    foreach ($plans as $p) {
        if ($p['status'] === 'confirmed') {
            $next = $p;
            break;
        }
    }
    $nextOther = $next ? publicProfile((int) $next['other_id']) : null;
    $actionPlans = 0;
    foreach ($plans as $p) {
        if (($p['status'] === 'proposed' && (int) $p['proposer_id'] !== $me['id']) || ($p['status'] === 'awaiting_link' && (int) $p['proposer_id'] === $me['id'])) {
            $actionPlans++;
        }
    }
    render('home', [
        'title' => 'Inicio',
        'nav' => 'inicio',
        'me' => $me,
        'city' => $city,
        'incoming' => count(incomingRequests($me['id'])),
        'next' => $next,
        'nextOther' => $nextOther,
        'actionPlans' => $actionPlans,
        'restrictionNotice' => latestAction($me['id']),
    ]);
}

function doAvailability(): void
{
    $me = requireUser();
    setAvailability($me['id'], input('availability') === 'available');
    flash(input('availability') === 'available'
        ? 'Estás disponible. Ya puedes conocer a alguien y aparecer en sugerencias.'
        : 'Disponibilidad en pausa. No aparecerás en sugerencias.', 'success');
    redirect(input('back') === 'perfil' ? '/perfil' : '/inicio');
}

function pageChoose(): void
{
    $me = requireUser();
    $blocked = null;
    $round = [];
    try {
        requireAvailable($me);
        $round = currentRound($me, false);
    } catch (UserError $e) {
        $blocked = $e->getMessage();
    }
    render('choose', ['title' => 'Yo elijo', 'nav' => 'inicio', 'me' => $me, 'round' => $round, 'blocked' => $blocked]);
}

function doNewRound(): void
{
    $me = requireUser();
    requireAvailable($me);
    currentRound($me, true);
    redirect('/yo-elijo');
}

function pageSurprise(): void
{
    $me = requireUser();
    $blocked = null;
    $pick = null;
    try {
        requireAvailable($me);
        $saved = $_SESSION['surprise'] ?? null;
        if (is_array($saved) && ($saved['user'] ?? 0) === $me['id'] && isEligibleFor($me, (int) $saved['id'])) {
            $pick = publicProfile((int) $saved['id']);
            if ($pick) {
                $pick['same_city'] = (int) ($pick['city_id'] == $me['city_id']);
            }
        }
    } catch (UserError $e) {
        $blocked = $e->getMessage();
    }
    render('surprise', ['title' => 'Sorpréndeme', 'nav' => 'inicio', 'me' => $me, 'pick' => $pick, 'blocked' => $blocked,
        'drawn' => isset($_SESSION['surprise_empty'])]);
    unset($_SESSION['surprise_empty']);
}

/** SORPRÉNDEME: una sola persona, la de mayor prioridad; empate al azar (D-015). */
function doSurpriseDraw(): void
{
    $me = requireUser();
    requireAvailable($me);
    $skip = [];
    if (is_array($_SESSION['surprise'] ?? null) && ($_SESSION['surprise']['user'] ?? 0) === $me['id']) {
        $skip[] = (int) $_SESSION['surprise']['id'];
    }
    $rows = findCandidates($me, 1, $skip) ?: findCandidates($me, 1);
    if ($rows) {
        $_SESSION['surprise'] = ['user' => $me['id'], 'id' => $rows[0]['id']];
    } else {
        unset($_SESSION['surprise']);
        $_SESSION['surprise_empty'] = true;
    }
    redirect('/sorprendeme');
}

function pageRequests(): void
{
    $me = requireUser();
    render('requests', ['title' => 'Solicitudes', 'nav' => 'conexiones', 'me' => $me,
        'incoming' => incomingRequests($me['id']), 'outgoing' => outgoingRequests($me['id'])]);
}

function doSendRequest(): void
{
    $me = requireUser();
    $other = inputInt('user');
    sendRequest($me, $other, input('mode'));
    if (input('mode') === 'surprise') {
        unset($_SESSION['surprise']);
    }
    flash('Solicitud enviada. Tiene 24 horas para responder.', 'success');
    redirect(input('mode') === 'surprise' ? '/solicitudes' : '/yo-elijo');
}

function doRespondRequest(): void
{
    $me = requireUser();
    $accept = input('decision') === 'accept';
    respondRequest($me, inputInt('id'), $accept);
    if ($accept) {
        flash('¡Conexión confirmada! Ahora pueden proponer un plan.', 'success');
        redirect('/conexiones');
    }
    flash('Solicitud rechazada. Si cambias de opinión, puedes iniciar el contacto cuando quieras.', 'success');
    redirect('/solicitudes');
}

function doWithdrawRequest(): void
{
    $me = requireUser();
    withdrawRequest($me, inputInt('id'));
    flash('Retiraste la solicitud.', 'success');
    redirect('/solicitudes');
}

function pageConnections(): void
{
    $me = requireUser();
    render('connections', ['title' => 'Conexiones', 'nav' => 'conexiones', 'me' => $me,
        'connections' => myConnections($me['id']), 'incomingCount' => count(incomingRequests($me['id']))]);
}

function pageConnection(): void
{
    $me = requireUser();
    $conn = connectionFor($me['id'], inputInt('id'));
    if (!$conn || $conn['closed_at'] !== null) {
        notFound();
    }
    $other = publicProfile($conn['other_id']);
    if (!$other || $other['status'] === 'closed') {
        notFound();
    }
    $plans = q("SELECT * FROM plans WHERE connection_id = ? ORDER BY id DESC LIMIT 20", [$conn['id']])->fetchAll();
    render('connection', [
        'title' => $other['display_name'],
        'nav' => 'conexiones',
        'me' => $me,
        'conn' => $conn,
        'other' => $other,
        'plans' => $plans,
        'canPropose' => !openPlanExists((int) $conn['id']) && $other['status'] === 'active',
        'favorite' => (bool) scalar('SELECT 1 FROM favorites WHERE user_id = ? AND favorite_user_id = ?', [$me['id'], $other['id']]),
        'myCity' => $me['city_id'] ? findCity((int) $me['city_id']) : null,
        'cities' => cityOptions($me['city_id'] ?? null, $other['city_id'] ?? null),
    ]);
}

function doFavorite(): void
{
    $me = requireUser();
    $conn = connectionFor($me['id'], inputInt('id'));
    if (!$conn || $conn['closed_at'] !== null) {
        notFound();
    }
    $on = toggleFavorite($me['id'], $conn['other_id']);
    flash($on ? 'Guardado en favoritos. Solo tú lo ves.' : 'Quitado de favoritos.', 'success');
    redirect('/conexion?id=' . $conn['id']);
}

/**
 * Ciudades para el formulario de planes. Con el catálogo GeoNames (miles de ciudades) se ofrecen solo
 * las ciudades de las dos personas y la del plan; con el catálogo provisional, la lista completa.
 */
function cityOptions(?int ...$ids): array
{
    if (catalogUsesGeoNames()) {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        return q("SELECT id, name, name_es, admin1_name, country_name, timezone FROM cities WHERE active = 1 AND id IN ({$marks}) ORDER BY population DESC", $ids)->fetchAll();
    }
    return q("SELECT id, name, name_es, admin1_name, country_name FROM cities WHERE active = 1 ORDER BY name LIMIT 200")->fetchAll();
}
