<?php
declare(strict_types=1);

function planInput(): array
{
    return [
        'kind' => input('kind'),
        'provider' => input('provider'),
        'city_id' => inputInt('city_id'),
        'date' => input('date'),
        'time' => input('time'),
        'place_name' => input('place_name'),
        'place_address' => input('place_address'),
        'public_place' => !empty($_POST['public_place']),
        'link' => input('link'),
        'check_new' => !empty($_POST['check_new']),
        'check_waiting' => !empty($_POST['check_waiting']),
        'check_recording' => !empty($_POST['check_recording']),
        'check_revoked' => !empty($_POST['check_revoked']),
    ];
}

function pagePlans(): void
{
    $me = requireUser();
    $up = upcomingPlans($me['id']);
    $past = pastPlans($me['id']);
    $ids = array_unique(array_map(fn($p) => (int) $p['other_id'], array_merge($up, $past)));
    $people = [];
    foreach ($ids as $id) {
        $people[$id] = publicProfile($id);
    }
    render('plans', ['title' => 'Planes', 'nav' => 'planes', 'me' => $me, 'upcoming' => $up, 'past' => $past, 'people' => $people]);
}

function pagePlan(): void
{
    $me = requireUser();
    $plan = planFor($me['id'], inputInt('id'));
    if (!$plan) {
        notFound();
    }
    $other = publicProfile($plan['other_id']);
    render('plan', [
        'title' => 'Plan',
        'nav' => 'planes',
        'me' => $me,
        'plan' => $plan,
        'other' => $other,
        'otherClosed' => !$other || $other['status'] === 'closed',
        'city' => findCity((int) $plan['city_id']) ?? one('SELECT * FROM cities WHERE id = ?', [$plan['city_id']]),
        'change' => pendingChange((int) $plan['id']),
        'feedback' => myFeedback($me['id'], (int) $plan['id']),
        'feedbackOpen' => feedbackWindowOpen($plan),
        'mutual' => mutualRepeat($plan),
        'cities' => cityOptions((int) $plan['city_id'], $me['city_id'] ?? null, $other['city_id'] ?? null),
    ]);
}

function doProposePlan(): void
{
    $me = requireUser();
    $conn = connectionFor($me['id'], inputInt('connection'));
    if (!$conn) {
        notFound();
    }
    $id = proposePlan($me, $conn, planInput());
    flash('Propuesta enviada. La otra persona tiene 24 horas para responder.', 'success');
    redirect('/plan?id=' . $id);
}

function doRespondPlan(): void
{
    $me = requireUser();
    $id = inputInt('id');
    $accept = input('decision') === 'accept';
    respondPlan($me, $id, $accept);
    $plan = planFor($me['id'], $id);
    flash($accept
        ? ($plan && $plan['kind'] === 'call' ? 'Aceptaste la llamada. Falta que la otra persona añada el enlace.' : '¡Plan confirmado!')
        : 'Rechazaste la propuesta. La conexión sigue abierta.', 'success');
    redirect('/plan?id=' . $id);
}

function doCounterPlan(): void
{
    $me = requireUser();
    $original = planFor($me['id'], inputInt('id'));
    if (!$original) {
        notFound();
    }
    $conn = connectionFor($me['id'], (int) $original['connection_id']);
    $in = planInput();
    $in['kind'] = $original['kind'];
    $in['provider'] = $original['call_provider'];
    $id = proposePlan($me, $conn, $in, (int) $original['id']);
    flash('Enviaste otra opción. La otra persona tiene 24 horas para responder.', 'success');
    redirect('/plan?id=' . $id);
}

function doWithdrawPlan(): void
{
    $me = requireUser();
    withdrawPlan($me, inputInt('id'));
    flash('Retiraste la propuesta.', 'success');
    redirect('/plan?id=' . inputInt('id'));
}

function doAddLink(): void
{
    $me = requireUser();
    addCallLink($me, inputInt('id'), planInput());
    flash('Llamada confirmada. El enlace solo se ve aquí, con la sesión iniciada.', 'success');
    redirect('/plan?id=' . inputInt('id'));
}

function doCancelPlan(): void
{
    $me = requireUser();
    $plan = planFor($me['id'], inputInt('id'));
    cancelPlan($me, inputInt('id'));
    $msg = 'Cancelaste el plan. Avisamos a la otra persona.';
    if ($plan && $plan['link_owner_id'] !== null && (int) $plan['link_owner_id'] === $me['id']) {
        $msg .= ' Recuerda eliminar o revocar el enlace en ' . providerLabel($plan['call_provider']) . '.';
    }
    flash($msg, 'success');
    redirect('/plan?id=' . inputInt('id'));
}

function doRequestChange(): void
{
    $me = requireUser();
    requestChange($me, inputInt('id'), planInput());
    flash('Pediste el cambio. Si no responden en 24 horas, se mantiene el plan original.', 'success');
    redirect('/plan?id=' . inputInt('id'));
}

function doRespondChange(): void
{
    $me = requireUser();
    respondChange($me, inputInt('id'), input('decision') === 'accept');
    flash(input('decision') === 'accept' ? 'Aceptaste el cambio.' : 'Rechazaste el cambio. Se mantiene el plan original.', 'success');
    redirect('/plan?id=' . inputInt('id'));
}

function doWithdrawChange(): void
{
    $me = requireUser();
    withdrawChange($me, inputInt('id'));
    flash('Retiraste el cambio. Sigue el plan original.', 'success');
    redirect('/plan?id=' . inputInt('id'));
}

function doAddChangeLink(): void
{
    $me = requireUser();
    addChangeLink($me, inputInt('id'), planInput());
    flash('Cambio aplicado con el enlace nuevo.', 'success');
    redirect('/plan?id=' . inputInt('id'));
}

function doFeedback(): void
{
    $me = requireUser();
    $h = input('happened');
    $r = input('repeat');
    saveFeedback($me, inputInt('id'), $h === '' ? null : $h === 'yes', $r === '' ? null : $r === 'yes');
    flash('Guardamos tu respuesta. Es privada y puedes cambiarla hasta el cierre.', 'success');
    redirect('/plan?id=' . inputInt('id'));
}
