<?php
declare(strict_types=1);

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $route, array $params = []): string
{
    $query = $route === '' ? $params : ['r' => $route] + $params;
    return 'index.php' . ($query ? '?' . http_build_query($query) : '');
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** Valor de un campo secreto (contraseñas): sin recortar espacios y nunca en registros. */
function secret_input(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        if (wants_json()) {
            json_out(['ok' => false, 'error' => t('err.session_json')], 419);
        }
        render_error(419, t('err.session_title'), t('err.session_text'));
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/** Fecha legible según el idioma: «18 dic 2026» (es-CO) o «Dec 18, 2026» (en-US). */
function fecha(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '';
    }
    $months = (array) lang_raw('fmt.months_short');
    $out = fill_vars((string) lang_raw('fmt.date'), [
        'd' => (int) date('j', $ts),
        'm' => $months[(int) date('n', $ts) - 1] ?? date('M', $ts),
        'y' => date('Y', $ts),
    ]);
    if ($withTime && date('H:i', $ts) !== '00:00') {
        $out .= ', ' . date((string) lang_raw('fmt.time'), $ts);
    }
    return $out;
}

/** Fecha corta sin año, para ejes de gráficas: «14 dic» / «Dec 14». */
function fecha_corta(?string $datetime): string
{
    $ts = $datetime ? strtotime($datetime) : false;
    if ($ts === false) {
        return '';
    }
    $months = (array) lang_raw('fmt.months_short');
    return fill_vars((string) lang_raw('fmt.date_short'), ['d' => (int) date('j', $ts), 'm' => $months[(int) date('n', $ts) - 1] ?? date('M', $ts)]);
}

/** Número con los separadores del idioma: 1.234,5 (es-CO) o 1,234.5 (en-US). */
function numero($value, int $decimals = 0): string
{
    return number_format((float) $value, $decimals, (string) lang_raw('fmt.decimal'), (string) lang_raw('fmt.thousands'));
}
