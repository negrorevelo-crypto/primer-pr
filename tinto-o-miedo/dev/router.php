<?php
// Enrutador para el servidor embebido de PHP (solo local):
//   php -S 127.0.0.1:8090 -t tinto-o-miedo/public tinto-o-miedo/dev/router.php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$file = __DIR__ . '/../public' . $path;
if ($path !== '/' && is_file($file)) {
    return false;
}
require __DIR__ . '/../public/index.php';
