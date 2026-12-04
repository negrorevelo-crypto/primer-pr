<?php
declare(strict_types=1);

function redirectIfLoggedIn(): void
{
    if (currentUser()) {
        redirect('/inicio');
    }
}

function pageWelcome(): void
{
    redirectIfLoggedIn();
    render('welcome', ['title' => 'Tinto o Miedo · Menos vueltas. Más tintos.', 'bodyClass' => 'is-welcome']);
}

function pageRegisterAge(): void
{
    redirectIfLoggedIn();
    render('register_age', ['title' => 'Crear cuenta']);
}

/** Paso 1: 18+ antes de crear la cuenta. Solo se guarda en la sesión que se superó, nunca la fecha. */
function doAgeCheck(): void
{
    if (!rateLimitHit('age', remoteIp(), 20, 3600)) {
        throw new UserError('Demasiados intentos. Inténtalo más tarde.');
    }
    $adult = isAdult((int) input('year'), (int) input('month'), (int) input('day'));
    if (!$adult) {
        $_SESSION['age_denied'] = true;
        render('age_denied', ['title' => 'Solo para personas adultas']);
        return;
    }
    if (!empty($_SESSION['age_denied'])) {
        // Quien ya declaró ser menor en esta sesión no puede repetir el paso con otra fecha.
        render('age_denied', ['title' => 'Solo para personas adultas']);
        return;
    }
    $_SESSION['age_ok_at'] = time();
    redirect('/registro/datos');
}

function ageCheckPassed(): bool
{
    $at = $_SESSION['age_ok_at'] ?? null;
    return is_int($at) && time() - $at < 1800 && empty($_SESSION['age_denied']);
}

function pageRegister(): void
{
    redirectIfLoggedIn();
    if (!ageCheckPassed()) {
        redirect('/registro');
    }
    render('register', ['title' => 'Crear cuenta']);
}

function doRegister(): void
{
    if (!ageCheckPassed()) {
        redirect('/registro');
    }
    if (!rateLimitHit('register', remoteIp(), 10, 3600)) {
        throw new UserError('Demasiados registros desde esta conexión. Inténtalo más tarde.');
    }
    $_SESSION['register_old'] = ['name' => input('profile_name'), 'email' => input('email')];
    registerAccount(input('email'), (string) ($_POST['password'] ?? ''), input('profile_name'), !empty($_POST['accept_terms']));
    unset($_SESSION['register_old'], $_SESSION['age_ok_at']);
    redirect('/revisa-tu-correo');
}

function pageCheckEmail(): void
{
    render('check_email', ['title' => 'Revisa tu correo']);
}

function pageVerify(): void
{
    $ok = verifyEmailToken(input('token'));
    render('verify', ['title' => $ok ? 'Correo confirmado' : 'Enlace no válido', 'ok' => $ok]);
}

function pageResend(): void
{
    render('resend', ['title' => 'Reenviar confirmación']);
}

function doResend(): void
{
    $email = normalizeEmail(input('email'));
    if (rateLimitHit('resend', remoteIp() . '|' . $email, 3, 3600)) {
        resendVerification($email);
    }
    flash('Si hay una cuenta pendiente con ese correo, enviamos un enlace nuevo.', 'success');
    redirect('/revisa-tu-correo');
}

function pageLogin(): void
{
    redirectIfLoggedIn();
    render('login', ['title' => 'Entrar']);
}

function doLogin(): void
{
    $identity = authenticate(input('email'), (string) ($_POST['password'] ?? ''), remoteIp());
    if (!$identity) {
        flash('No pudimos iniciar sesión. Revisa tus datos y confirma tu correo. Tras varios intentos fallidos, espera 15 minutos.', 'error');
        redirect('/entrar');
    }
    loginSession($identity);
    redirect('/inicio');
}

function doLogout(): void
{
    logoutSession();
    flash('Cerraste sesión. ¡Hasta el próximo tinto!', 'success');
    redirect('/entrar');
}

function pageForgot(): void
{
    render('forgot', ['title' => 'Recuperar acceso']);
}

function doForgot(): void
{
    $email = normalizeEmail(input('email'));
    if (rateLimitHit('forgot', remoteIp() . '|' . $email, 3, 3600) && rateLimitHit('forgot-ip', remoteIp(), 10, 3600)) {
        requestPasswordReset($email);
    }
    flash('Si el correo corresponde a una cuenta, enviamos un enlace para elegir una contraseña nueva. Vence en 1 hora.', 'success');
    redirect('/entrar');
}

function pageReset(): void
{
    $token = input('token');
    render('reset', ['title' => 'Nueva contraseña', 'token' => $token, 'valid' => resetTokenValid($token)]);
}

function doReset(): void
{
    if (!rateLimitHit('reset', remoteIp(), 10, 3600)) {
        throw new UserError('Demasiados intentos. Inténtalo más tarde.');
    }
    $pass = (string) ($_POST['password'] ?? '');
    if ($pass !== (string) ($_POST['password_confirm'] ?? '')) {
        throw new UserError('Las contraseñas no coinciden.');
    }
    if (!resetPassword(input('token'), $pass)) {
        flash('El enlace venció o ya se usó. Pide uno nuevo.', 'error');
        redirect('/recuperar');
    }
    logoutSession();
    flash('Listo: tu contraseña cambió y cerramos las demás sesiones. Ya puedes entrar.', 'success');
    redirect('/entrar');
}

/** Cuentas del prototipo 0.2 creadas sin el paso 18+: lo completan antes de usar la app. */
function pageConfirmAge(): void
{
    $user = currentUser();
    if (!$user) {
        redirect('/entrar');
    }
    if ($user['adult_confirmed_at'] !== null) {
        redirect('/inicio');
    }
    render('confirm_age', ['title' => 'Confirma tu edad']);
}

function doConfirmAge(): void
{
    $user = currentUser();
    if (!$user) {
        redirect('/entrar');
    }
    if (empty($_POST['accept_terms'])) {
        throw new UserError('Para continuar debes aceptar las condiciones y la política de privacidad.');
    }
    if (!isAdult((int) input('year'), (int) input('month'), (int) input('day'))) {
        q("UPDATE profiles SET availability = 'paused' WHERE user_id = ?", [$user['id']]);
        logoutSession();
        render('age_denied', ['title' => 'Solo para personas adultas']);
        return;
    }
    q('UPDATE users SET adult_confirmed_at = ?, terms_version = ?, terms_accepted_at = ? WHERE id = ?',
        [nowUtc(), TERMS_VERSION, nowUtc(), $user['id']]);
    redirect('/inicio');
}
