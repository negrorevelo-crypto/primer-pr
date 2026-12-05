<?php
declare(strict_types=1);

function render(string $template, array $vars = [], string $layout = 'layout'): void
{
    $file = APP_DIR . '/views/' . $template . '.php';
    if (!is_file($file)) {
        throw new RuntimeException('Vista inexistente: ' . $template);
    }
    extract($vars, EXTR_SKIP);
    ob_start();
    require $file;
    $content = (string) ob_get_clean();
    $title = $vars['title'] ?? 'Tinto o Miedo';
    $flashes = takeFlashes();
    $user = currentUser();
    $unread = $user ? unreadCount($user['id']) : 0;
    $nav = $vars['nav'] ?? '';
    $bodyClass = $vars['bodyClass'] ?? '';
    require APP_DIR . '/views/' . $layout . '.php';
}

const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

function localDate(string $utc, string $tz): DateTimeImmutable
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($tz));
}

/** «sábado 12 de diciembre, 4:30 p. m.» en la zona de la cita. */
function fechaCita(string $utc, string $tz): string
{
    $d = localDate($utc, $tz);
    $hora = (int) $d->format('g') . ':' . $d->format('i') . ' ' . ($d->format('A') === 'AM' ? 'a. m.' : 'p. m.');
    return DIAS[(int) $d->format('w')] . ' ' . (int) $d->format('j') . ' de ' . MESES[(int) $d->format('n') - 1] . ', ' . $hora;
}

function fechaCorta(string $utc, string $tz = 'America/Bogota'): string
{
    $d = localDate($utc, $tz);
    return (int) $d->format('j') . ' ' . mb_substr(MESES[(int) $d->format('n') - 1], 0, 3) . ' ' . $d->format('Y');
}

function haceCuanto(string $utc): string
{
    $s = time() - (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->getTimestamp();
    if ($s < 60) return 'hace un momento';
    if ($s < 3600) return 'hace ' . intdiv($s, 60) . ' min';
    if ($s < 86400) return 'hace ' . intdiv($s, 3600) . ' h';
    $d = intdiv($s, 86400);
    return $d === 1 ? 'ayer' : 'hace ' . $d . ' días';
}

function faltan(string $utc): string
{
    $s = (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->getTimestamp() - time();
    if ($s <= 0) return 'vencida';
    if ($s < 3600) return 'quedan ' . max(1, intdiv($s, 60)) . ' min';
    return 'quedan ' . intdiv($s, 3600) . ' h';
}

function cityLabel(?array $city): string
{
    if (!$city || empty($city['name'])) {
        return 'Sin ciudad';
    }
    $name = $city['name_es'] ?: $city['name'];
    $parts = [$name];
    if (!empty($city['admin1_name']) && $city['admin1_name'] !== $name) {
        $parts[] = $city['admin1_name'];
    }
    $parts[] = $city['country_name'];
    return implode(', ', $parts);
}

/** Avatar predeterminado: iniciales sobre un tono del mundo café (no hay fotos en esta versión). */
function avatar(string $name, int $seed, string $size = 'md'): string
{
    $words = preg_split('/\s+/u', trim($name)) ?: [''];
    $initials = mb_strtoupper(mb_substr($words[0], 0, 1) . (isset($words[1]) ? mb_substr($words[1], 0, 1) : ''));
    $tone = $seed % 4;
    return '<span class="avatar avatar--' . e($size) . ' avatar--t' . $tone . '" aria-hidden="true">' . e($initials) . '</span>';
}

function icon(string $name): string
{
    static $paths = [
        'bell' => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
        'people' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5"/><circle cx="17" cy="9" r="2.5"/><path d="M16.5 14.6c2.6.3 4.3 2 5 5.4"/>',
        'cup' => '<path d="M4 9h13v5a6 6 0 0 1-6 6h-1a6 6 0 0 1-6-6Z"/><path d="M17 11h1.5a2.5 2.5 0 0 1 0 5H17"/><path d="M8 3c-.7 1 .7 2 0 3M12 3c-.7 1 .7 2 0 3"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/>',
        'hand' => '<path d="M7 11V6.5a1.5 1.5 0 0 1 3 0V11"/><path d="M10 10V4.5a1.5 1.5 0 0 1 3 0V10"/><path d="M13 10V5.5a1.5 1.5 0 0 1 3 0V12"/><path d="M16 9.5a1.5 1.5 0 0 1 3 0V14a7 7 0 0 1-7 7h-.5a7 7 0 0 1-5.6-2.8L3.4 15a1.6 1.6 0 0 1 2.4-2.1L7 14"/>',
        'shuffle' => '<path d="M16 3h5v5"/><path d="M4 20 21 3"/><path d="M21 16v5h-5"/><path d="M15 15l6 6"/><path d="M4 4l5 5"/>',
        'pin' => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'video' => '<rect x="2.5" y="6" width="13" height="12" rx="2"/><path d="m15.5 10.5 6-3.5v10l-6-3.5"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'shield' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6Z"/>',
        'star' => '<path d="m12 3 2.7 5.6 6.1.8-4.5 4.2 1.1 6L12 16.8 6.6 19.6l1.1-6L3.2 9.4l6.1-.8Z"/>',
        'chat' => '<path d="M4 5h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1h-9l-5 4v-4H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z"/>',
        'bulb' => '<path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3Z"/>',
        'compass' => '<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5Z"/>',
        'flag' => '<path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/>',
        'ban' => '<circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/>',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'back' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
}

function planStatusLabel(string $status): string
{
    return [
        'proposed' => 'Propuesta', 'awaiting_link' => 'Falta el enlace', 'confirmed' => 'Confirmado',
        'rejected' => 'Rechazada', 'expired' => 'Vencida', 'cancelled' => 'Cancelado',
        'superseded' => 'Reemplazada', 'withdrawn' => 'Retirada',
    ][$status] ?? $status;
}

function providerLabel(?string $p): string
{
    return ['zoom' => 'Zoom', 'meet' => 'Google Meet', 'teams' => 'Microsoft Teams'][$p ?? ''] ?? 'Llamada externa';
}

const REPORT_CATEGORIES = [
    'harassment' => 'Acoso o amenazas',
    'impersonation' => 'Suplantación',
    'minor' => 'Posible menor de edad',
    'spam' => 'Spam',
    'meeting_conduct' => 'Conducta en un encuentro',
    'other' => 'Otro',
];
