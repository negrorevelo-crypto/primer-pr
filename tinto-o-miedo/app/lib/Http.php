<?php
declare(strict_types=1);

function isHttps(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '7200');
    session_name('tom_sesion');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => isHttps(),
        'samesite' => 'Lax',
    ]);
    session_start();

    // Caducidad por inactividad (2 horas).
    $last = $_SESSION['last_seen'] ?? null;
    if (is_int($last) && time() - $last > 7200) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_seen'] = time();
}

function sendSecurityHeaders(): void
{
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Frame-Options: DENY');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; font-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'; object-src 'none'");
    if (isHttps()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    header('Cache-Control: no-store');
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function requireCsrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    $stored = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sent) || !is_string($stored) || $stored === '' || !hash_equals($stored, $sent)) {
        http_response_code(403);
        render('error', ['title' => 'La página expiró', 'message' => 'Por seguridad, vuelve a la página anterior, recárgala e inténtalo de nuevo.']);
        exit;
    }
}

function flash(string $message, string $type = 'info'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function takeFlashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($items) ? $items : [];
}

function redirect(string $path): never
{
    // Solo rutas internas: evita redirecciones abiertas.
    if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
        $path = '/';
    }
    header('Location: ' . $path, true, 303);
    exit;
}

function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function inputInt(string $key): int
{
    $value = filter_var($_POST[$key] ?? $_GET[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $value === false || $value === null ? 0 : (int) $value;
}

function remoteIp(): string
{
    return filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: '0.0.0.0';
}

function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Persona con sesión iniciada, o null. Comprueba versión de sesión (cierre global tras cambio de contraseña). */
function currentUser(): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id)) {
        return null;
    }
    $row = one(
        'SELECT u.id, u.email, u.status, u.role, u.suspended_until, u.session_version, u.email_reminders,
                u.adult_confirmed_at, p.display_name, p.city_id, p.city_opt_out, p.availability
         FROM users u JOIN profiles p ON p.user_id = u.id WHERE u.id = ?',
        [$id]
    );
    if (!$row || (int) $row['session_version'] !== (int) ($_SESSION['session_version'] ?? 0) || $row['status'] === 'closed') {
        logoutSession();
        return null;
    }
    // Suspensión vencida: se levanta sola salvo apelación abierta sobre un cierre.
    if ($row['status'] === 'suspended' && $row['suspended_until'] !== null && $row['suspended_until'] <= nowUtc()) {
        q("UPDATE users SET status = 'active', suspended_until = NULL WHERE id = ? AND status = 'suspended'", [$id]);
        $row['status'] = 'active';
    }
    $row['id'] = (int) $row['id'];
    $user = $row;
    return $user;
}

function logoutSession(): void
{
    unset($_SESSION['user_id'], $_SESSION['session_version'], $_SESSION['round'], $_SESSION['surprise']);
    session_regenerate_id(true);
}

function requireUser(): array
{
    $user = currentUser();
    if (!$user) {
        flash('Inicia sesión para continuar.');
        redirect('/entrar');
    }
    if ($user['status'] !== 'active') {
        redirect('/cuenta-restringida');
    }
    if ($user['adult_confirmed_at'] === null) {
        redirect('/confirmar-edad');
    }
    return $user;
}

function requireModerator(): array
{
    $user = requireUser();
    if ($user['role'] !== 'moderator') {
        http_response_code(404);
        render('error', ['title' => 'Página no encontrada', 'message' => 'Esta dirección no existe.']);
        exit;
    }
    return $user;
}

function notFound(): never
{
    http_response_code(404);
    render('error', ['title' => 'Página no encontrada', 'message' => 'Esta dirección no existe o ya no está disponible.']);
    exit;
}
