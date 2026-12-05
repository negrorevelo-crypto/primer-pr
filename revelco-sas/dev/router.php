<?php
// Enrutador solo para ver el sitio en local con el servidor integrado de PHP:
//   php -S 127.0.0.1:8120 -t revelco-sas/public revelco-sas/dev/router.php
// Imita las reglas de web.config (IIS) y .htaccess (Apache) del servidor real.
$root = $_SERVER['DOCUMENT_ROOT'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

if (preg_match('#^/proyectos/([a-z0-9-]+)/?$#', $path, $m)) {
    $_GET['slug'] = $m[1];
    $_SERVER['SCRIPT_NAME'] = '/proyecto.php';
    require $root . '/proyecto.php';
    return true;
}
if ($path === '/sitemap.xml') {
    $_SERVER['SCRIPT_NAME'] = '/sitemap.php';
    require $root . '/sitemap.php';
    return true;
}
$dir = rtrim($path, '/');
if (is_dir($root . $path) && is_file($root . $dir . '/index.php')) {
    $_SERVER['SCRIPT_NAME'] = $dir . '/index.php';
    require $root . $dir . '/index.php';
    return true;
}
return false; // archivos estáticos y .php existentes
