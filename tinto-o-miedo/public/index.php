<?php
declare(strict_types=1);

/*
 * Controlador frontal. IIS (web.config) y Apache (.htaccess) envían aquí toda ruta
 * que no sea un archivo estático de public/.
 */

require dirname(__DIR__) . '/app/bootstrap.php';

foreach (glob(APP_DIR . '/controllers/*.php') ?: [] as $controller) {
    require_once $controller;
}

$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$path = rtrim($path, '/') ?: '/';
$method = isPost() ? 'POST' : 'GET';

$routes = [
    'GET /' => 'pageWelcome',
    'GET /registro' => 'pageRegisterAge',
    'POST /registro/edad' => 'doAgeCheck',
    'GET /registro/datos' => 'pageRegister',
    'POST /registro/datos' => 'doRegister',
    'GET /revisa-tu-correo' => 'pageCheckEmail',
    'GET /verificar' => 'pageVerify',
    'GET /reenviar' => 'pageResend',
    'POST /reenviar' => 'doResend',
    'GET /entrar' => 'pageLogin',
    'POST /entrar' => 'doLogin',
    'POST /salir' => 'doLogout',
    'GET /recuperar' => 'pageForgot',
    'POST /recuperar' => 'doForgot',
    'GET /restablecer' => 'pageReset',
    'POST /restablecer' => 'doReset',
    'GET /confirmar-edad' => 'pageConfirmAge',
    'POST /confirmar-edad' => 'doConfirmAge',

    'GET /inicio' => 'pageHome',
    'POST /disponibilidad' => 'doAvailability',
    'GET /yo-elijo' => 'pageChoose',
    'POST /yo-elijo/nueva-ronda' => 'doNewRound',
    'GET /sorprendeme' => 'pageSurprise',
    'POST /sorprendeme' => 'doSurpriseDraw',
    'GET /solicitudes' => 'pageRequests',
    'POST /solicitudes/enviar' => 'doSendRequest',
    'POST /solicitudes/responder' => 'doRespondRequest',
    'POST /solicitudes/retirar' => 'doWithdrawRequest',
    'GET /conexiones' => 'pageConnections',
    'GET /conexion' => 'pageConnection',
    'POST /conexion/favorito' => 'doFavorite',

    'GET /planes' => 'pagePlans',
    'GET /plan' => 'pagePlan',
    'POST /plan/proponer' => 'doProposePlan',
    'POST /plan/responder' => 'doRespondPlan',
    'POST /plan/contrapropuesta' => 'doCounterPlan',
    'POST /plan/retirar' => 'doWithdrawPlan',
    'POST /plan/enlace' => 'doAddLink',
    'POST /plan/cancelar' => 'doCancelPlan',
    'POST /plan/cambio' => 'doRequestChange',
    'POST /plan/cambio/responder' => 'doRespondChange',
    'POST /plan/cambio/retirar' => 'doWithdrawChange',
    'POST /plan/cambio/enlace' => 'doAddChangeLink',
    'POST /plan/registro' => 'doFeedback',

    'GET /avisos' => 'pageNotifications',
    'POST /avisos/leidos' => 'doMarkRead',
    'GET /perfil' => 'pageProfile',
    'POST /perfil' => 'doProfile',
    'GET /api/ciudades' => 'apiCities',
    'GET /ajustes' => 'pageSettings',
    'POST /ajustes/correo' => 'doEmailPrefs',
    'POST /ajustes/contrasena' => 'doChangePassword',
    'POST /ajustes/cerrar-cuenta' => 'doCloseAccount',
    'POST /bloquear' => 'doBlock',
    'POST /desbloquear' => 'doUnblock',
    'GET /denunciar' => 'pageReport',
    'POST /denunciar' => 'doReport',
    'GET /cuenta-restringida' => 'pageRestricted',
    'POST /cuenta-restringida/apelar' => 'doAppeal',

    'GET /moderacion' => 'pageModeration',
    'GET /moderacion/denuncia' => 'pageModReport',
    'POST /moderacion/denuncia' => 'doModReport',
    'GET /moderacion/apelacion' => 'pageModAppeal',
    'POST /moderacion/apelacion' => 'doModAppeal',

    'GET /privacidad' => 'pagePrivacy',
    'GET /condiciones' => 'pageTerms',
    'GET /seguridad' => 'pageSafetyTips',
];

$handler = $routes[$method . ' ' . $path] ?? null;
if ($handler === null) {
    $allowed = array_filter(array_keys($routes), fn($k) => str_ends_with($k, ' ' . $path));
    if ($allowed) {
        http_response_code(405);
        header('Allow: ' . implode(', ', array_map(fn($k) => strtok($k, ' '), $allowed)));
        render('error', ['title' => 'Acción no permitida', 'message' => 'Vuelve a la página anterior e inténtalo desde allí.']);
        exit;
    }
    notFound();
}

try {
    if ($method === 'POST') {
        requireCsrf();
    }
    if (currentUser()) {
        expireStale();
    }
    $handler();
} catch (UserError $e) {
    flash($e->getMessage(), 'error');
    $back = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    $backPath = parse_url($back, PHP_URL_PATH);
    $backHost = parse_url($back, PHP_URL_HOST);
    $query = parse_url($back, PHP_URL_QUERY);
    $sameHost = $backHost === null || $backHost === ($_SERVER['HTTP_HOST'] ?? '') || $backHost === parse_url(baseUrl(), PHP_URL_HOST);
    redirect($sameHost && is_string($backPath) ? $backPath . ($query ? '?' . $query : '') : '/');
} catch (PDOException $e) {
    error_log('[tinto] Error de base de datos: ' . $e->getCode());
    http_response_code(503);
    render('error', ['title' => 'Servicio no disponible', 'message' => 'No pudimos completar la acción. Inténtalo de nuevo en unos minutos.']);
} catch (Throwable $e) {
    error_log('[tinto] Error: ' . $e::class . ' ' . (isLocal() ? $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() : ''));
    http_response_code(500);
    render('error', ['title' => 'Algo salió mal', 'message' => 'Tuvimos un problema inesperado. Inténtalo de nuevo.']);
}
