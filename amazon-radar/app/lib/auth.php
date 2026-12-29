<?php
declare(strict_types=1);

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_WINDOW_MINUTES = 15;

function current_user(): ?array
{
    static $cache = [];
    $uid = (int) ($_SESSION['uid'] ?? 0);
    if ($uid === 0) {
        return null;
    }
    if (!array_key_exists($uid, $cache)) {
        $row = q_one('SELECT id, email, display_name, slug, bio, avatar_path, public_enabled, is_admin, created_at FROM users WHERE id = ?', [$uid]);
        if ($row) {
            $row['id'] = (int) $row['id'];
        }
        $cache[$uid] = $row;
    }
    return $cache[$uid];
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        if (wants_json()) {
            json_out(['ok' => false, 'error' => t('auth.session_ended')], 401);
        }
        redirect(url('entrar'));
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if (!(int) $user['is_admin']) {
        render_error(403, t('err.forbidden_title'), t('err.forbidden_text'));
    }
    return $user;
}

function password_algo()
{
    return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
}

function hash_password(string $plain): string
{
    return password_hash($plain, password_algo());
}

function validate_password(string $plain): ?string
{
    if (mb_strlen($plain) < 10) {
        return t('auth.pw_short');
    }
    if (mb_strlen($plain) > 200) {
        return t('auth.pw_long');
    }
    return null;
}

function login_hashes(string $email): array
{
    return [hash('sha256', client_ip()), hash('sha256', mb_strtolower($email))];
}

function login_blocked(string $email): bool
{
    [$ip, $em] = login_hashes($email);
    $since = date('Y-m-d H:i:s', time() - LOGIN_WINDOW_MINUTES * 60);
    $count = (int) q_value('SELECT COUNT(*) FROM login_attempts WHERE (ip_hash = ? OR email_hash = ?) AND attempted_at >= ?', [$ip, $em, $since]);
    return $count >= LOGIN_MAX_ATTEMPTS;
}

/** Intentos fallidos con la clave de instalación (no cuenta los de entrada normal, para poder recuperar la cuenta). */
function setup_token_blocked(): bool
{
    $since = date('Y-m-d H:i:s', time() - LOGIN_WINDOW_MINUTES * 60);
    return (int) q_value('SELECT COUNT(*) FROM login_attempts WHERE email_hash = ? AND attempted_at >= ?', [hash('sha256', 'setup-token'), $since]) >= LOGIN_MAX_ATTEMPTS;
}

function record_failed_login(string $email): void
{
    [$ip, $em] = login_hashes($email);
    q('INSERT INTO login_attempts (ip_hash, email_hash, attempted_at) VALUES (?, ?, ?)', [$ip, $em, now()]);
    q('DELETE FROM login_attempts WHERE attempted_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
}

function attempt_login(string $email, string $password): ?string
{
    $email = mb_strtolower(trim($email));
    if (login_blocked($email)) {
        return t('auth.too_many', ['minutes' => LOGIN_WINDOW_MINUTES]);
    }
    $user = q_one('SELECT id, password_hash FROM users WHERE email = ?', [$email]);
    // Verificar siempre un hash para no revelar por tiempo si el correo existe.
    $hash = $user['password_hash'] ?? password_hash('cuenta-inexistente', password_algo());
    if (!$user || !password_verify($password, $hash)) {
        record_failed_login($email);
        return t('auth.wrong');
    }
    if (password_needs_rehash($user['password_hash'], password_algo())) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [hash_password($password), $user['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $user['id'];
    return null;
}

function logout(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
        session_destroy();
    }
}

function make_slug(string $text): string
{
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $text = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $text) ?? '');
    $text = trim($text, '-');
    return substr($text !== '' ? $text : 'creador', 0, 40);
}

function unique_slug(string $base, ?int $exceptUserId = null): string
{
    $slug = make_slug($base);
    $candidate = $slug;
    $n = 2;
    while (q_value('SELECT id FROM users WHERE slug = ? AND id <> ?', [$candidate, $exceptUserId ?? 0])) {
        $candidate = $slug . '-' . $n++;
    }
    return $candidate;
}

/** Crea una cuenta. Devuelve [id|null, error|null]. */
function create_user(string $email, string $password, string $name, bool $admin = false): array
{
    $email = mb_strtolower(trim($email));
    $name = trim($name);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        return [null, t('auth.bad_email')];
    }
    if ($name === '' || mb_strlen($name) > 80) {
        return [null, t('auth.bad_name')];
    }
    if ($err = validate_password($password)) {
        return [null, $err];
    }
    if (q_value('SELECT id FROM users WHERE email = ?', [$email])) {
        return [null, t('auth.email_taken')];
    }
    q('INSERT INTO users (email, password_hash, display_name, slug, public_enabled, is_admin, created_at) VALUES (?, ?, ?, ?, 0, ?, ?)', [
        $email, hash_password($password), $name, unique_slug($name), $admin ? 1 : 0, now(),
    ]);
    return [(int) db()->lastInsertId(), null];
}

function new_invite_code(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 12; $i++) {
        $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        if ($i === 3 || $i === 7) {
            $code .= '-';
        }
    }
    return $code;
}

function find_valid_invite(string $code): ?array
{
    $code = strtoupper(trim($code));
    $invite = q_one('SELECT * FROM invites WHERE code = ?', [$code]);
    if (!$invite || $invite['used_by'] !== null || strtotime($invite['expires_at']) < time()) {
        return null;
    }
    return $invite;
}
