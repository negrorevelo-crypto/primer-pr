<?php
declare(strict_types=1);

const PASSWORD_MIN = 12;

function normalizeEmail(string $email): string
{
    return mb_strtolower(trim($email));
}

function normalizeName(string $name): string
{
    return trim((string) preg_replace('/\s+/u', ' ', $name));
}

function charCount(string $value): int
{
    return preg_match('//u', $value) === 1 ? mb_strlen($value) : PHP_INT_MAX;
}

/**
 * Comprueba 18+ con la fecha de nacimiento SIN guardarla (D-019, D-030).
 * Devuelve true/false; lanza UserError si la fecha no es válida.
 */
function isAdult(int $year, int $month, int $day): bool
{
    if (!checkdate($month, $day, $year) || $year < 1900) {
        throw new UserError('Escribe una fecha de nacimiento válida.');
    }
    $birth = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day), new DateTimeZone('America/Bogota'));
    $today = new DateTimeImmutable('today', new DateTimeZone('America/Bogota'));
    if ($birth > $today) {
        throw new UserError('Escribe una fecha de nacimiento válida.');
    }
    return $birth->diff($today)->y >= 18;
}

function validatePassword(string $password): void
{
    if (charCount($password) < PASSWORD_MIN || strlen($password) > 72) {
        throw new UserError('La contraseña debe tener al menos 12 caracteres (máximo 72 bytes).');
    }
}

function createToken(string $table, int $userId, string $interval): string
{
    $token = bin2hex(random_bytes(32));
    q("INSERT INTO {$table} (user_id, token_hash, expires_at, created_at) VALUES (?, ?, ?, ?)",
        [$userId, hash('sha256', $token), utcPlus($interval), nowUtc()]);
    return $token;
}

function sendVerificationEmail(int $userId, string $email): void
{
    q('UPDATE email_verification_tokens SET consumed_at = ? WHERE user_id = ? AND consumed_at IS NULL', [nowUtc(), $userId]);
    $token = createToken('email_verification_tokens', $userId, '+24 hours');
    $link = baseUrl() . '/verificar?token=' . $token;
    sendMail($email, 'Confirma tu correo en Tinto o Miedo',
        "Hola:\n\nPara activar tu cuenta abre este enlace (vence en 24 horas):\n{$link}\n\n" .
        "Si no creaste una cuenta, ignora este mensaje.\n\nTinto o Miedo · Menos vueltas. Más tintos.");
}

/**
 * Registro: correo, contraseña, nombre de perfil, 18+ y aceptación de condiciones (D-031).
 * La respuesta al usuario es siempre la misma para no revelar si el correo existe.
 */
function registerAccount(string $email, string $password, string $name, bool $acceptedTerms): void
{
    $email = normalizeEmail($email);
    $name = normalizeName($name);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        throw new UserError('Escribe un correo válido.');
    }
    if (charCount($name) < 2 || charCount($name) > 40) {
        throw new UserError('El nombre de perfil debe tener entre 2 y 40 caracteres.');
    }
    validatePassword($password);
    if (!$acceptedTerms) {
        throw new UserError('Para crear la cuenta debes aceptar las condiciones y la política de privacidad.');
    }

    $existing = one('SELECT id, email_verified_at, status FROM users WHERE email = ?', [$email]);
    if ($existing) {
        if ($existing['status'] === 'active' && $existing['email_verified_at'] === null) {
            sendVerificationEmail((int) $existing['id'], $email);
        } elseif ($existing['status'] === 'active') {
            sendMail($email, 'Ya tienes una cuenta en Tinto o Miedo',
                "Hola:\n\nAlguien intentó crear una cuenta con este correo, pero ya tienes una.\n" .
                "Puedes entrar en " . baseUrl() . "/entrar o recuperar tu contraseña en " . baseUrl() . "/recuperar.\n\n" .
                "Si no fuiste tú, no tienes que hacer nada.");
        }
        return;
    }

    $userId = transaction(function () use ($email, $password, $name): int {
        q('INSERT INTO users (email, password_hash, adult_confirmed_at, terms_version, terms_accepted_at, created_at)
           VALUES (?, ?, ?, ?, ?, ?)',
            [$email, password_hash($password, PASSWORD_DEFAULT), nowUtc(), TERMS_VERSION, nowUtc(), nowUtc()]);
        $id = (int) db()->lastInsertId();
        q('INSERT INTO profiles (user_id, display_name) VALUES (?, ?)', [$id, $name]);
        return $id;
    });
    securityEvent($userId, 'registered');
    sendVerificationEmail($userId, $email);
}

function verifyEmailToken(string $token): bool
{
    if (preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
        return false;
    }
    return transaction(function () use ($token): bool {
        $row = one(
            'SELECT t.id, t.user_id FROM email_verification_tokens t JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = ? AND t.consumed_at IS NULL AND t.expires_at > ? AND u.email_verified_at IS NULL
             LIMIT 1 FOR UPDATE',
            [hash('sha256', $token), nowUtc()]
        );
        if (!$row) {
            return false;
        }
        q('UPDATE email_verification_tokens SET consumed_at = ? WHERE id = ?', [nowUtc(), $row['id']]);
        q('UPDATE users SET email_verified_at = ? WHERE id = ?', [nowUtc(), $row['user_id']]);
        securityEvent((int) $row['user_id'], 'email_verified');
        return true;
    });
}

function resendVerification(string $email): void
{
    $email = normalizeEmail($email);
    $user = one("SELECT id FROM users WHERE email = ? AND email_verified_at IS NULL AND status = 'active'", [$email]);
    if ($user) {
        sendVerificationEmail((int) $user['id'], $email);
    }
}

/** Inicio de sesión con límite de 5 intentos fallidos por correo+IP en 15 minutos (prototipo 0.2). */
function authenticate(string $email, string $password, string $ip): ?array
{
    $email = normalizeEmail($email);
    $attemptKey = hash('sha256', $email . "\0" . $ip);
    $dummy = '$2y$10$6Pg9OaVUJ16FA0b9F5yQnOJRC8/5XPcwowDd0tjcI7HBCXdjir24O';

    $blocked = scalar('SELECT blocked_until > ? FROM login_rate_limits WHERE attempt_key = ?', [nowUtc(), $attemptKey]);
    if ($blocked) {
        password_verify($password, $dummy);
        return null;
    }
    $user = one('SELECT id, password_hash, email_verified_at, status, session_version FROM users WHERE email = ?', [$email]);
    $ok = password_verify($password, $user ? $user['password_hash'] : $dummy);

    if (!$user || !$ok || $user['email_verified_at'] === null || $user['status'] === 'closed') {
        $now = nowUtc();
        $windowStart = utcPlus('-15 minutes');
        q('INSERT INTO login_rate_limits (attempt_key, attempts, window_started_at) VALUES (?, 1, ?)
           ON DUPLICATE KEY UPDATE
             blocked_until = CASE WHEN window_started_at <= ? THEN NULL
                                  WHEN attempts + 1 >= 5 THEN ? ELSE blocked_until END,
             attempts = CASE WHEN window_started_at <= ? THEN 1 ELSE LEAST(attempts + 1, 255) END,
             window_started_at = CASE WHEN window_started_at <= ? THEN ? ELSE window_started_at END',
            [$attemptKey, $now, $windowStart, utcPlus('+15 minutes'), $windowStart, $windowStart, $now]);
        return null;
    }
    q('DELETE FROM login_rate_limits WHERE attempt_key = ?', [$attemptKey]);
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    securityEvent((int) $user['id'], 'login');
    return ['id' => (int) $user['id'], 'session_version' => (int) $user['session_version']];
}

function loginSession(array $identity): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $identity['id'];
    $_SESSION['session_version'] = $identity['session_version'];
    unset($_SESSION['age_ok_at']);
}

/** Recuperación: misma respuesta exista o no la cuenta. Enlace de un uso, 1 hora. */
function requestPasswordReset(string $email): void
{
    $email = normalizeEmail($email);
    $user = one("SELECT id FROM users WHERE email = ? AND email_verified_at IS NOT NULL AND status <> 'closed'", [$email]);
    if (!$user) {
        return;
    }
    q('UPDATE password_reset_tokens SET consumed_at = ? WHERE user_id = ? AND consumed_at IS NULL', [nowUtc(), $user['id']]);
    $token = createToken('password_reset_tokens', (int) $user['id'], '+1 hour');
    securityEvent((int) $user['id'], 'reset_requested');
    sendMail($email, 'Recupera tu acceso a Tinto o Miedo',
        "Hola:\n\nPara elegir una contraseña nueva abre este enlace (vence en 1 hora y sirve una sola vez):\n" .
        baseUrl() . '/restablecer?token=' . $token . "\n\nSi no lo pediste, ignora este mensaje: tu contraseña no cambia.");
}

function resetTokenValid(string $token): bool
{
    return preg_match('/\A[a-f0-9]{64}\z/', $token) === 1
        && (bool) scalar('SELECT 1 FROM password_reset_tokens WHERE token_hash = ? AND consumed_at IS NULL AND expires_at > ?',
            [hash('sha256', $token), nowUtc()]);
}

function resetPassword(string $token, string $password): bool
{
    validatePassword($password);
    if (preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
        return false;
    }
    return transaction(function () use ($token, $password): bool {
        $row = one('SELECT id, user_id FROM password_reset_tokens WHERE token_hash = ? AND consumed_at IS NULL AND expires_at > ? FOR UPDATE',
            [hash('sha256', $token), nowUtc()]);
        if (!$row) {
            return false;
        }
        q('UPDATE password_reset_tokens SET consumed_at = ? WHERE user_id = ? AND consumed_at IS NULL', [nowUtc(), $row['user_id']]);
        // Cambiar la versión de sesión cierra cualquier sesión abierta en otros dispositivos.
        q('UPDATE users SET password_hash = ?, session_version = session_version + 1, updated_at = ? WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), nowUtc(), $row['user_id']]);
        securityEvent((int) $row['user_id'], 'password_reset');
        return true;
    });
}

function changePassword(int $userId, string $current, string $new): void
{
    $hash = (string) scalar('SELECT password_hash FROM users WHERE id = ?', [$userId]);
    if (!password_verify($current, $hash)) {
        throw new UserError('La contraseña actual no coincide.');
    }
    validatePassword($new);
    q('UPDATE users SET password_hash = ?, session_version = session_version + 1, updated_at = ? WHERE id = ?',
        [password_hash($new, PASSWORD_DEFAULT), nowUtc(), $userId]);
    $_SESSION['session_version'] = (int) scalar('SELECT session_version FROM users WHERE id = ?', [$userId]);
    securityEvent($userId, 'password_changed');
}

/**
 * Cierre de cuenta (D-022): el perfil se oculta de inmediato y los datos se anonimizan en el acto.
 * Denuncias o apelaciones abiertas se conservan con el id interno (acceso restringido a moderación).
 * En el historial ajeno solo queda una marca neutra del encuentro.
 */
function closeAccount(int $userId, string $password): void
{
    $hash = (string) scalar('SELECT password_hash FROM users WHERE id = ?', [$userId]);
    if (!password_verify($password, $hash)) {
        throw new UserError('La contraseña no coincide.');
    }
    transaction(function () use ($userId): void {
        $now = nowUtc();
        // Planes futuros: se cancelan con aviso a la otra persona.
        $plans = q("SELECT p.id, c.user_low_id, c.user_high_id FROM plans p JOIN connections c ON c.id = p.connection_id
                    WHERE (c.user_low_id = ? OR c.user_high_id = ?) AND p.status IN ('proposed','awaiting_link','confirmed') AND p.scheduled_at > ?",
            [$userId, $userId, $now])->fetchAll();
        foreach ($plans as $p) {
            $other = (int) $p['user_low_id'] === $userId ? (int) $p['user_high_id'] : (int) $p['user_low_id'];
            q("UPDATE plans SET status = 'cancelled', cancelled_at = ?, cancelled_by = ?, link_url = NULL WHERE id = ?", [$now, $userId, $p['id']]);
            notify($other, 'plan_cancelled', 'Un plan quedó cancelado porque la otra persona cerró su cuenta.', '/planes');
        }
        q("UPDATE connection_requests SET status = 'withdrawn', active_pair = NULL, responded_at = ?
           WHERE status = 'pending' AND (sender_id = ? OR receiver_id = ?)", [$now, $userId, $userId]);
        q('UPDATE connections SET closed_at = ? WHERE closed_at IS NULL AND (user_low_id = ? OR user_high_id = ?)', [$now, $userId, $userId]);
        q('DELETE FROM user_interests WHERE user_id = ?', [$userId]);
        q('DELETE FROM favorites WHERE user_id = ? OR favorite_user_id = ?', [$userId, $userId]);
        q('DELETE FROM plan_feedback WHERE user_id = ?', [$userId]);
        q('DELETE FROM notifications WHERE user_id = ?', [$userId]);
        q('DELETE FROM email_outbox WHERE user_id = ?', [$userId]);
        q('DELETE FROM email_verification_tokens WHERE user_id = ?', [$userId]);
        q('DELETE FROM password_reset_tokens WHERE user_id = ?', [$userId]);
        q("UPDATE profiles SET display_name = 'Cuenta cerrada', city_id = NULL, city_opt_out = 1, availability = 'paused' WHERE user_id = ?", [$userId]);
        q("UPDATE users SET email = ?, password_hash = ?, status = 'closed', closed_at = ?, role = 'member',
                 email_reminders = 0, session_version = session_version + 1, updated_at = ? WHERE id = ?",
            ['cerrada-' . $userId . '-' . bin2hex(random_bytes(4)) . '@invalid.local', password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT), $now, $now, $userId]);
    });
    securityEvent($userId, 'account_closed');
}
