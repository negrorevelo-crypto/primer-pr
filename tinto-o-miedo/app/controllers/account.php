<?php
declare(strict_types=1);

function pageNotifications(): void
{
    $me = requireUser();
    $items = listNotifications($me['id']);
    render('notifications', ['title' => 'Avisos', 'nav' => 'avisos', 'me' => $me, 'items' => $items]);
    markAllRead($me['id']);
}

function doMarkRead(): void
{
    $me = requireUser();
    markAllRead($me['id']);
    redirect('/avisos');
}

function pageProfile(): void
{
    $me = requireUser();
    $term = input('ciudad');
    render('profile', [
        'title' => 'Perfil',
        'nav' => 'perfil',
        'me' => $me,
        'city' => $me['city_id'] ? findCity((int) $me['city_id']) : null,
        'interests' => allInterests(),
        'mine' => userInterestIds($me['id']),
        'term' => $term,
        'results' => $term !== '' ? searchCities($term) : [],
        'geonames' => catalogUsesGeoNames(),
    ]);
}

function doProfile(): void
{
    $me = requireUser();
    $ids = $_POST['interests'] ?? [];
    updateProfile($me['id'], input('profile_name'), input('city_choice', 'keep'), is_array($ids) ? $ids : []);
    flash('Perfil actualizado.', 'success');
    redirect('/perfil');
}

function apiCities(): void
{
    requireUser();
    header('Content-Type: application/json; charset=utf-8');
    $rows = array_map(fn($c) => ['id' => (int) $c['id'], 'label' => cityLabel($c)], searchCities(input('q')));
    echo json_encode($rows, JSON_UNESCAPED_UNICODE);
}

function pageSettings(): void
{
    $me = requireUser();
    render('settings', ['title' => 'Ajustes', 'nav' => 'perfil', 'me' => $me, 'blocked' => blockedList($me['id']),
        'mailOn' => mailEnabled()]);
}

function doEmailPrefs(): void
{
    $me = requireUser();
    $on = !empty($_POST['email_reminders']);
    q('UPDATE users SET email_reminders = ? WHERE id = ?', [(int) $on, $me['id']]);
    if (!$on) {
        q("UPDATE email_outbox SET status = 'cancelled' WHERE user_id = ? AND status = 'pending'", [$me['id']]);
    }
    flash($on ? 'Recibirás recordatorios por correo.' : 'Desactivaste los correos. Los avisos dentro de la app siguen activos.', 'success');
    redirect('/ajustes');
}

function doChangePassword(): void
{
    $me = requireUser();
    if ((string) ($_POST['new_password'] ?? '') !== (string) ($_POST['new_password_confirm'] ?? '')) {
        throw new UserError('Las contraseñas nuevas no coinciden.');
    }
    changePassword($me['id'], (string) ($_POST['current_password'] ?? ''), (string) ($_POST['new_password'] ?? ''));
    flash('Contraseña actualizada. Cerramos las sesiones en otros dispositivos.', 'success');
    redirect('/ajustes');
}

function doCloseAccount(): void
{
    $me = requireUser();
    if (input('confirm_text') !== 'CERRAR') {
        throw new UserError('Escribe CERRAR para confirmar.');
    }
    closeAccount($me['id'], (string) ($_POST['password'] ?? ''));
    logoutSession();
    flash('Tu cuenta quedó cerrada y tus datos de perfil se eliminaron.', 'success');
    redirect('/');
}

function doBlock(): void
{
    $me = requireUser();
    blockUser($me, inputInt('user'));
    flash('Bloqueaste a esta persona. No volverán a verse en sugerencias ni podrán enviarse propuestas.', 'success');
    redirect(input('then') === 'report' ? '/inicio' : '/ajustes');
}

function doUnblock(): void
{
    $me = requireUser();
    unblockUser($me, inputInt('user'));
    flash('Desbloqueaste a esta persona.', 'success');
    redirect('/ajustes');
}

function pageReport(): void
{
    $me = requireUser();
    $target = publicProfile(inputInt('u'));
    if (!$target || $target['status'] === 'closed' || !hasRelation($me['id'], $target['id'])) {
        notFound();
    }
    $isBlocked = (bool) scalar('SELECT 1 FROM blocks WHERE blocker_id = ? AND blocked_id = ?', [$me['id'], $target['id']]);
    render('report', ['title' => 'Denunciar', 'nav' => '', 'me' => $me, 'target' => $target, 'isBlocked' => $isBlocked,
        'sent' => input('enviada') === '1']);
}

function doReport(): void
{
    $me = requireUser();
    $target = inputInt('user');
    fileReport($me, $target, input('category'), input('description'));
    redirect('/denunciar?u=' . $target . '&enviada=1');
}

/** Acceso limitado para cuentas suspendidas o cerradas por moderación: aviso y apelación. */
function pageRestricted(): void
{
    $user = currentUser();
    if (!$user) {
        redirect('/entrar');
    }
    $action = latestAction($user['id']);
    if ($user['status'] === 'active' && !$action) {
        redirect('/inicio');
    }
    render('restricted', ['title' => 'Estado de tu cuenta', 'user' => $user, 'action' => $action,
        'bodyClass' => $user['status'] === 'active' ? '' : 'is-restricted']);
}

function doAppeal(): void
{
    $user = currentUser();
    if (!$user) {
        redirect('/entrar');
    }
    fileAppeal($user, inputInt('action'), input('body'));
    flash('Enviamos tu apelación. Otra persona del equipo la revisará en un plazo objetivo de 7 días.', 'success');
    redirect('/cuenta-restringida');
}

function pagePrivacy(): void
{
    render('privacy', ['title' => 'Privacidad', 'geonames' => catalogUsesGeoNames()]);
}

function pageTerms(): void
{
    render('terms', ['title' => 'Condiciones']);
}

function pageSafetyTips(): void
{
    render('safety', ['title' => 'Encuentros seguros']);
}
