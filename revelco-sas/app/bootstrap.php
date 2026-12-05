<?php
declare(strict_types=1);

/**
 * Revelco S.A.S. — núcleo compartido por el sitio, la API y el administrador.
 * Carpeta fuera de la raíz web (public/). Sin base de datos: el contenido vive en content/sitio.json.
 */

date_default_timezone_set('America/Bogota');

const RV_ROOT = __DIR__ . '/..';
const RV_CONTENT = RV_ROOT . '/content/sitio.json';
const RV_STORAGE = RV_ROOT . '/storage';
const RV_UPLOADS = RV_ROOT . '/public/uploads';
const RV_VERSION = '20261201';

/** Configuración privada: config/revelco-sas-secrets.php (no va al repositorio). */
function cfg(string $key, $default = '')
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = [
            'SITE_URL' => 'https://revelco.com.co',
            'NOTIFY_EMAIL' => '',
            'MAIL_FROM' => 'no-reply@revelco.com.co',
            'ADMIN_USER' => '',
            'ADMIN_PASSWORD_HASH' => '',
            'GA_MEASUREMENT_ID' => '',
            'GSC_VERIFICATION' => '',
        ];
        $file = RV_ROOT . '/config/revelco-sas-secrets.php';
        if (is_file($file)) {
            $cfg = array_merge($cfg, (array) require $file);
        }
        foreach ($cfg as $k => $v) {
            $env = getenv($k);
            if ($env !== false && $env !== '') $cfg[$k] = $env;
        }
    }
    return $cfg[$key] ?? $default;
}

function h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Ruta base del sitio (soporta la vista previa de Plesk en una subcarpeta). */
function base(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = preg_replace('#/(api|admin)$#', '', $dir);
    return rtrim($dir, '/') . '/';
}

function url(string $path = ''): string
{
    return base() . ltrim($path, '/');
}

function abs_url(string $path = ''): string
{
    return rtrim((string) cfg('SITE_URL'), '/') . '/' . ltrim($path, '/');
}

/* ---------- Contenido ---------- */

function content(): array
{
    static $data = null;
    if ($data === null) {
        $raw = is_file(RV_CONTENT) ? file_get_contents(RV_CONTENT) : '{}';
        $data = json_decode((string) $raw, true) ?: [];
    }
    return $data;
}

function save_content(array $data): bool
{
    if (!is_dir(RV_STORAGE . '/backups')) @mkdir(RV_STORAGE . '/backups', 0775, true);
    if (is_file(RV_CONTENT)) {
        @copy(RV_CONTENT, RV_STORAGE . '/backups/sitio-' . date('Ymd-His') . '.json');
        $old = glob(RV_STORAGE . '/backups/sitio-*.json') ?: [];
        rsort($old);
        foreach (array_slice($old, 30) as $f) @unlink($f);
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $tmp = RV_CONTENT . '.tmp';
    if ($json === false || file_put_contents($tmp, $json, LOCK_EX) === false) return false;
    return rename($tmp, RV_CONTENT);
}

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = strtr($text, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'proyecto';
}

function project_by_slug(string $slug): ?array
{
    foreach (content()['proyectos'] ?? [] as $p) {
        if (($p['slug'] ?? '') === $slug && !empty($p['publicado'])) return $p;
    }
    return null;
}

function published_projects(): array
{
    return array_values(array_filter(content()['proyectos'] ?? [], fn($p) => !empty($p['publicado'])));
}

/* ---------- Fotografías ---------- */

/** Manifiesto de fotos responsivas: assets/img/fotos/manifest.json (slug => anchos, ancho y alto máximos). */
function photo_manifest(): array
{
    static $m = null;
    if ($m === null) {
        $f = RV_ROOT . '/public/assets/img/fotos/manifest.json';
        $m = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
    }
    return $m;
}

/** Datos de una foto del manifiesto a partir de una referencia "fotos:slug", o null. */
function photo(?string $ref): ?array
{
    $ref = (string) $ref;
    if (strpos($ref, 'fotos:') !== 0) return null;
    $slug = substr($ref, 6);
    $m = photo_manifest()[$slug] ?? null;
    if (!$m || empty($m['w'])) return null;
    $m['slug'] = $slug;
    return $m;
}

function photo_url(array $ph, int $w): string
{
    return url('assets/img/fotos/' . $w . '/' . $ph['slug'] . '.webp');
}

/** URL de una imagen (foto del manifiesto o archivo subido) o cadena vacía. $want = ancho preferido. */
function img(?string $path, int $want = 1400): string
{
    $path = (string) $path;
    if ($path === '') return '';
    if ($ph = photo($path)) {
        $pick = $ph['w'][0];
        foreach ($ph['w'] as $w) if ($w <= $want) $pick = $w;
        return photo_url($ph, $pick);
    }
    return is_file(RV_ROOT . '/public/' . ltrim($path, '/')) ? url($path) : '';
}

/** URL de la variante más grande (galería ampliada). */
/**
 * sizes para una imagen con object-fit: cover dentro de una caja cuyo alto se conoce aproximadamente.
 * Si la foto es más apaisada que la caja, el navegador necesita alto × proporción, no solo el ancho de la caja.
 * $boxes: lista de [media query o '', ancho CSS en px, alto CSS en px]; el último sin media query.
 */
function cover_sizes(?string $ref, array $boxes): string
{
    $ph = photo($ref);
    $r = $ph ? $ph['width'] / max(1, $ph['height']) : 1.5;
    $parts = [];
    foreach ($boxes as [$mq, $w, $hgt]) {
        $need = (int) ceil(max($w, $hgt * $r));
        $parts[] = ($mq !== '' ? $mq . ' ' : '') . $need . 'px';
    }
    return implode(', ', $parts);
}

function img_large(?string $path): string
{
    $ph = photo($path);
    return $ph ? photo_url($ph, max($ph['w'])) : img($path);
}

/**
 * <img> responsivo con srcset y sizes. Para fotos subidas desde el administrador (una sola versión) cae a <img> simple.
 * $eager = true para la imagen principal visible al cargar.
 */
function pic(?string $ref, string $sizes, string $alt = '', string $class = '', bool $eager = false, string $focus = ''): string
{
    $focus = preg_match('/^\d{1,3}% \d{1,3}%$/', $focus) ? $focus : '';
    $attrs = ($class !== '' ? ' class="' . h($class) . '"' : '') . ($focus !== '' ? ' style="object-position: ' . $focus . '"' : '') . ' alt="' . h($alt) . '" decoding="async"'
        . ($eager ? ' fetchpriority="high"' : ' loading="lazy"');
    if ($ph = photo($ref)) {
        $set = implode(', ', array_map(fn($w) => photo_url($ph, $w) . ' ' . $w . 'w', $ph['w']));
        $fallback = img($ref, 1024);
        return '<img src="' . h($fallback) . '" srcset="' . h($set) . '" sizes="' . h($sizes) . '" width="' . (int) $ph['width'] . '" height="' . (int) $ph['height'] . '"' . $attrs . '>';
    }
    $u = img($ref);
    return $u !== '' ? '<img src="' . h($u) . '"' . $attrs . '>' : '';
}

/* ---------- Sesión y seguridad ---------- */

function start_session(string $name = 'rvsas'): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name($name);
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'use_strict_mode' => true,
    ]);
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_ok(?string $token): bool
{
    start_session();
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/* ---------- Contacto ---------- */

function wa_link(string $number, string $text = ''): string
{
    $digits = preg_replace('/\D+/', '', $number) ?? '';
    if ($digits === '') return '';
    if (strlen($digits) === 10) $digits = '57' . $digits;
    return 'https://wa.me/' . $digits . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function tel_link(string $number): string
{
    $digits = preg_replace('/[^\d+]+/', '', $number) ?? '';
    return $digits !== '' ? 'tel:' . $digits : '';
}

/* ---------- Imágenes ---------- */

/**
 * Valida y guarda una imagen subida como WebP (máx. 2000 px de ancho).
 * Devuelve la ruta relativa a public/ o lanza una excepción con un mensaje para el administrador.
 */
function store_image(array $file, string $prefix): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('No se recibió la imagen.');
    if (($file['size'] ?? 0) > 12 * 1024 * 1024) throw new RuntimeException('La imagen supera 12 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $loaders = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'];
    if (!isset($loaders[$mime])) throw new RuntimeException('Formato no permitido. Use JPG, PNG o WebP.');
    if (!is_dir(RV_UPLOADS)) @mkdir(RV_UPLOADS, 0775, true);
    $name = slugify($prefix) . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.webp';

    if (function_exists('imagewebp')) {
        $src = @$loaders[$mime]($file['tmp_name']);
        if (!$src) throw new RuntimeException('No se pudo leer la imagen.');
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $o = (@exif_read_data($file['tmp_name'])['Orientation'] ?? 1);
            if ($o === 3) $src = imagerotate($src, 180, 0);
            if ($o === 6) $src = imagerotate($src, -90, 0);
            if ($o === 8) $src = imagerotate($src, 90, 0);
        }
        $w = imagesx($src);
        $hgt = imagesy($src);
        $max = 2000;
        if ($w > $max) {
            $nh = (int) round($hgt * $max / $w);
            $dst = imagecreatetruecolor($max, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $max, $nh, $w, $hgt);
            imagedestroy($src);
            $src = $dst;
        }
        if (!imagewebp($src, RV_UPLOADS . '/' . $name, 82)) throw new RuntimeException('No se pudo guardar la imagen.');
        imagedestroy($src);
    } else {
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime];
        $name = preg_replace('/\.webp$/', '.' . $ext, $name);
        if (!move_uploaded_file($file['tmp_name'], RV_UPLOADS . '/' . $name)) throw new RuntimeException('No se pudo guardar la imagen.');
    }
    return 'uploads/' . $name;
}

function delete_upload(?string $path): void
{
    $path = (string) $path;
    if (strpos($path, 'uploads/') !== 0 || strpos($path, '..') !== false) return;
    $full = RV_ROOT . '/public/' . $path;
    if (is_file($full)) @unlink($full);
}

/* ---------- Mapas ---------- */

/** Extrae el primer polígono de un archivo KML como [[lat, lng], ...]. */
function parse_kml_polygon(string $xml): array
{
    if (!preg_match('#<coordinates>(.*?)</coordinates>#s', $xml, $m)) throw new RuntimeException('El KML no tiene coordenadas.');
    $pts = [];
    foreach (preg_split('/\s+/', trim($m[1])) ?: [] as $t) {
        $p = explode(',', $t);
        if (count($p) < 2 || !is_numeric($p[0]) || !is_numeric($p[1])) continue;
        $lng = (float) $p[0];
        $lat = (float) $p[1];
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) continue;
        $pts[] = [round($lat, 6), round($lng, 6)];
    }
    if (count($pts) < 3) throw new RuntimeException('El KML no tiene un polígono válido.');
    return array_slice($pts, 0, 2000);
}
