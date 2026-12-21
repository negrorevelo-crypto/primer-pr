<?php
declare(strict_types=1);

/** Dibuja una vista dentro del diseño general. $layout: 'app' (con menú), 'plain' (entrar, instalar) o 'public' (perfil público). */
function render(string $view, array $data = [], string $layout = 'app', int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    $data['flashes'] = $data['flashes'] ?? (session_status() === PHP_SESSION_ACTIVE ? take_flashes() : []);
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/app/views/' . $view . '.php';
    $content = ob_get_clean();
    require APP_ROOT . '/app/views/layout-' . $layout . '.php';
    exit;
}

function render_error(int $status, string $title, string $message, ?string $detail = null): never
{
    $layout = function_exists('current_user') && session_status() === PHP_SESSION_ACTIVE && tables_exist_safe() && current_user() ? 'app' : 'plain';
    render('error', ['pageTitle' => $title, 'title' => $title, 'message' => $message, 'detail' => $detail, 'active' => ''], $layout, $status);
}

function tables_exist_safe(): bool
{
    try {
        return tables_exist();
    } catch (Throwable $e) {
        return false;
    }
}

function partial(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP_ROOT . '/app/views/partials/' . $name . '.php';
}

/** Icono SVG de trazo (estilo único: 1,75 px, esquinas redondeadas). */
function icon(string $name): string
{
    $paths = [
        'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.6"/><path d="M12 17h.01"/>',
        'radar' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><path d="M12 12l6-6"/>',
        'import' => '<path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M4 17v3h16v-3"/>',
        'saved' => '<path d="M6 3h12v18l-6-4-6 4z"/>',
        'compare' => '<path d="M8 4v16"/><path d="M16 4v16"/><path d="M3 8h5"/><path d="M16 16h5"/>',
        'posts' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/>',
        'profile' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.5-5 6.5-5s5.5 1.5 6.5 5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 15c2 .6 3.2 2.2 3.5 5"/>',
        'external' => '<path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
        'trash' => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/>',
        'menu' => '<path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>',
        'close' => '<path d="M6 6l12 12"/><path d="M18 6L6 18"/>',
        'up' => '<path d="M12 19V5"/><path d="M6 11l6-6 6 6"/>',
        'down' => '<path d="M12 5v14"/><path d="M6 13l6 6 6-6"/>',
        'logout' => '<path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h10"/>',
        'filter' => '<path d="M4 5h16l-6 8v6l-4-2v-4z"/>',
        'plus' => '<path d="M12 5v14"/><path d="M5 12h14"/>',
        'edit' => '<path d="M4 20h4l11-11-4-4L4 16z"/>',
        'home' => '<path d="M4 11l8-7 8 7"/><path d="M6 9.5V20h12V9.5"/><path d="M10 20v-5h4v5"/>',
        'box' => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5l8 4.5 8-4.5"/><path d="M12 12v9"/>',
        'camera' => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
        'target' => '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5"/><path d="M15.5 8.5l5-5"/>',
        'star' => '<path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.8-5.2 2.8 1-5.8-4.3-4.1 5.9-.9z"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3c2.5 2.6 3.7 5.6 3.7 9s-1.2 6.4-3.7 9c-2.5-2.6-3.7-5.6-3.7-9S9.5 5.6 12 3z"/>',
        'chevron' => '<path d="M7 10l5 5 5-5"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'copy' => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/>',
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
        'arrow' => '<path d="M5 12h14"/><path d="M13 6l6 6-6 6"/>',
        'download' => '<path d="M12 4v11"/><path d="M7 10l5 5 5-5"/><path d="M5 20h14"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
}

function asset(string $path): string
{
    $file = APP_ROOT . '/public/assets/' . $path;
    $v = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : '1';
    return 'assets/' . $path . '?v=' . $v;
}

/** Valor de un campo o el rótulo de «sin dato». */
function or_missing(?string $value, ?string $label = null): string
{
    return ($value === null || $value === '') ? missing($label) : e($value);
}

/** Rótulo gris de dato ausente: «Sin dato» / «No data». */
function missing(?string $label = null): string
{
    return '<span class="missing">' . e($label ?? t('common.no_data')) . '</span>';
}

function price_text(array $p): ?string
{
    if ($p['price_amount'] === null || $p['price_amount'] === '') {
        return null;
    }
    return numero($p['price_amount'], 2) . ' ' . ($p['price_currency'] ?? '');
}
