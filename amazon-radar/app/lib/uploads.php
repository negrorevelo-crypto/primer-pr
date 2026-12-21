<?php
declare(strict_types=1);

const UPLOAD_MAX_BYTES = 5 * 1024 * 1024;
const UPLOAD_MAX_PER_POST = 8;

function allowed_image_types(): array
{
    return ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
}

/**
 * Guarda una imagen subida fuera de public/ con nombre al azar. Comprueba tamaño, tipo real y que sea una imagen legible.
 * Si GD está disponible, la vuelve a codificar (elimina metadatos y cualquier contenido escondido).
 * Devuelve [ruta|null, mime|null, bytes, error|null].
 */
function store_image_upload(array $file, string $folder): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null, 0, null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, null, 0, $file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE ? t('up.too_big_limit') : t('up.incomplete')];
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        return [null, null, 0, t('up.too_big')];
    }
    if (!is_uploaded_file($file['tmp_name']) && PHP_SAPI !== 'cli') {
        return [null, null, 0, t('up.invalid')];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
    $types = allowed_image_types();
    if (!isset($types[$mime])) {
        return [null, null, 0, t('up.type')];
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || $info[0] < 1 || $info[0] > 8000 || $info[1] > 8000) {
        return [null, null, 0, t('up.unreadable')];
    }
    $dir = STORAGE . '/uploads/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0750, true)) {
        return [null, null, 0, t('up.storage')];
    }
    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    $target = $dir . '/' . $name;
    $reencoded = reencode_image($file['tmp_name'], $mime, $target);
    if (!$reencoded && !(PHP_SAPI === 'cli' ? copy($file['tmp_name'], $target) : move_uploaded_file($file['tmp_name'], $target))) {
        return [null, null, 0, t('up.save_failed')];
    }
    return [$folder . '/' . $name, $mime, (int) filesize($target), null];
}

function reencode_image(string $source, string $mime, string $target): bool
{
    if (!function_exists('imagecreatefromstring')) {
        return false;
    }
    $img = @imagecreatefromstring((string) file_get_contents($source));
    if (!$img) {
        return false;
    }
    $ok = match ($mime) {
        'image/png' => (function () use ($img, $target) {
            imagesavealpha($img, true);
            return imagepng($img, $target, 6);
        })(),
        'image/webp' => function_exists('imagewebp') && imagewebp($img, $target, 85),
        default => imagejpeg($img, $target, 85),
    };
    imagedestroy($img);
    return (bool) $ok;
}

function upload_path(string $relative): ?string
{
    if (!preg_match('#^(avatars|posts)/[a-f0-9]{32}\.(jpg|png|webp)$#', $relative)) {
        return null;
    }
    $path = STORAGE . '/uploads/' . $relative;
    return is_file($path) ? $path : null;
}

function delete_upload(?string $relative): void
{
    if ($relative && ($path = upload_path($relative))) {
        @unlink($path);
    }
}

function media_url(?string $relative): ?string
{
    return $relative ? url('media', ['f' => $relative]) : null;
}
