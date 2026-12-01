<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

/** Mapa del sitio dinámico: portada + cada proyecto publicado. Se sirve como /sitemap.xml. */
header('Content-Type: application/xml; charset=utf-8');
$mtime = is_file(RV_CONTENT) ? date('Y-m-d', (int) filemtime(RV_CONTENT)) : date('Y-m-d');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
echo '  <url><loc>' . h(abs_url()) . '</loc><lastmod>' . $mtime . '</lastmod><priority>1.0</priority></url>' . "\n";
foreach (published_projects() as $p) {
    echo '  <url><loc>' . h(abs_url('proyectos/' . $p['slug'])) . '</loc><lastmod>' . $mtime . '</lastmod><priority>0.7</priority></url>' . "\n";
}
echo '</urlset>' . "\n";
