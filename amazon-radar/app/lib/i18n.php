<?php
declare(strict_types=1);

/*
 * Idiomas del radar (i18n).
 *
 * Cada idioma es una carpeta en app/lang/<código> (por ejemplo es-CO, en-US) con varios
 * archivos PHP que devuelven arreglos de «clave estable => texto». Para agregar un idioma
 * (por ejemplo pt-BR): copiar la carpeta en-US como pt-BR, traducir los textos y añadir
 * 'pt-BR' a la lista 'locales' de config.php. La prueba tests/unit.php revisa que todos
 * los idiomas tengan las mismas claves y las mismas variables {así}.
 *
 * Idioma inicial: decisión de producto (config 'default_locale', por defecto es-CO).
 * No se adivina por país ni por IP. Orden: ?lang= en la dirección (páginas públicas,
 * dirección estable por idioma) > preferencia guardada en la cuenta > cookie > inicial.
 */

const LANG_COOKIE = 'radar_lang';

/** Idiomas activos: código => nombre en su propio idioma («Español», «English»). */
function available_locales(): array
{
    static $list = null;
    if ($list === null) {
        $list = [];
        foreach ((array) cfg('locales', ['es-CO', 'en-US']) as $code) {
            if (is_string($code) && preg_match('/^[a-z]{2}-[A-Z]{2}$/', $code) && is_dir(APP_ROOT . '/app/lang/' . $code)) {
                $list[$code] = (string) (lang_table($code)['meta.name'] ?? $code);
            }
        }
        if (!$list) {
            $list = ['es-CO' => 'Español'];
        }
    }
    return $list;
}

function default_locale(): string
{
    $wanted = (string) cfg('default_locale', 'es-CO');
    $list = available_locales();
    return isset($list[$wanted]) ? $wanted : (string) array_key_first($list);
}

function valid_locale(?string $code): ?string
{
    return ($code !== null && isset(available_locales()[$code])) ? $code : null;
}

/** Idioma de esta petición. */
function locale(?string $set = null): string
{
    static $current = null;
    if ($set !== null) {
        $current = valid_locale($set) ?? $current;
    }
    if ($current === null) {
        $current = valid_locale(is_string($_GET['lang'] ?? null) ? $_GET['lang'] : null)
            ?? valid_locale(saved_user_locale())
            ?? valid_locale(is_string($_COOKIE[LANG_COOKIE] ?? null) ? $_COOKIE[LANG_COOKIE] : null)
            ?? default_locale();
    }
    return $current;
}

/** Preferencia guardada en la cuenta (null si no hay sesión o la base aún no tiene la columna). */
function saved_user_locale(): ?string
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['uid'])) {
        return null;
    }
    try {
        $value = q_value('SELECT locale FROM users WHERE id = ?', [(int) $_SESSION['uid']]);
        return is_string($value) && $value !== '' ? $value : null;
    } catch (Throwable $e) {
        return null; // Falta aplicar la migración 002: se usa la cookie.
    }
}

function remember_locale(string $code): void
{
    $code = valid_locale($code) ?? default_locale();
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie(LANG_COOKIE, $code, ['expires' => time() + 365 * 86400, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    }
    if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['uid'])) {
        try {
            q('UPDATE users SET locale = ? WHERE id = ?', [$code, (int) $_SESSION['uid']]);
        } catch (Throwable $e) {
            app_log('warning', 'No se pudo guardar el idioma en la cuenta: falta la migración 002.');
        }
    }
    locale($code);
}

/** Todos los textos de un idioma (se cargan una vez). */
function lang_table(string $code): array
{
    static $tables = [];
    if (!isset($tables[$code])) {
        $table = [];
        $files = glob(APP_ROOT . '/app/lang/' . $code . '/*.php') ?: [];
        sort($files);
        foreach ($files as $file) {
            $part = require $file;
            if (is_array($part)) {
                $table += $part;
            }
        }
        $tables[$code] = $table;
    }
    return $tables[$code];
}

function lang_raw(string $key)
{
    $table = lang_table(locale());
    if (array_key_exists($key, $table)) {
        return $table[$key];
    }
    // Nunca se muestra la clave técnica: se usa el idioma inicial y se deja registro.
    static $warned = [];
    if (!isset($warned[$key])) {
        $warned[$key] = true;
        app_log('warning', 'Texto sin traducir: ' . $key . ' (' . locale() . ')');
    }
    $fallback = lang_table(default_locale());
    return $fallback[$key] ?? lang_table('es-CO')[$key] ?? $key;
}

/** Texto traducido con variables {nombre}. */
function t(string $key, array $vars = []): string
{
    $text = lang_raw($key);
    if (is_array($text)) {
        $text = (string) ($text['other'] ?? reset($text));
    }
    return fill_vars((string) $text, $vars);
}

/** Texto con plural: la clave guarda ['one' => …, 'other' => …]. {n} es la cantidad ya formateada. */
function tn(string $key, int $count, array $vars = []): string
{
    $forms = lang_raw($key);
    if (!is_array($forms)) {
        return fill_vars((string) $forms, ['n' => numero($count)] + $vars);
    }
    $form = plural_form(locale(), $count);
    $text = (string) ($forms[$form] ?? $forms['other'] ?? reset($forms));
    return fill_vars($text, ['n' => numero($count)] + $vars);
}

/** Regla de plural por idioma (español, inglés y portugués: «one» solo para 1). */
function plural_form(string $code, int $count): string
{
    $lang = substr($code, 0, 2);
    if ($lang === 'fr' || $code === 'pt-BR') {
        return ($count === 0 || $count === 1) ? 'one' : 'other';
    }
    return $count === 1 ? 'one' : 'other';
}

function fill_vars(string $text, array $vars): string
{
    if (!$vars) {
        return $text;
    }
    $map = [];
    foreach ($vars as $name => $value) {
        $map['{' . $name . '}'] = (string) $value;
    }
    return strtr($text, $map);
}

/** Texto con HTML seguro: las variables se escapan y el texto puede traer <b>…</b>. */
function t_html(string $key, array $vars = []): string
{
    $escaped = [];
    foreach ($vars as $name => $value) {
        $escaped[$name] = $value instanceof RawHtml ? $value->html : e($value);
    }
    return fill_vars((string) (is_array($r = lang_raw($key)) ? ($r['other'] ?? '') : $r), $escaped);
}

final class RawHtml
{
    public function __construct(public string $html) {}
}

function raw(string $html): RawHtml
{
    return new RawHtml($html);
}

/** Código corto para <html lang>. */
function html_lang(): string
{
    return locale();
}

/** Dirección para cambiar de idioma y volver a la misma página (con sus filtros). */
function switch_locale_url(string $code): string
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $query = str_contains($uri, '?') ? substr($uri, strpos($uri, '?') + 1) : '';
    parse_str($query, $params);
    unset($params['lang']);
    $back = 'index.php' . ($params ? '?' . http_build_query($params) : '');
    return url('idioma', ['a' => $code, 'volver' => $back]);
}

/** Solo se vuelve a direcciones internas de la app. */
function safe_back(string $to): string
{
    return preg_match('/^index\.php(\?[^\s\\\\]*)?$/', $to) ? $to : url('radar');
}
