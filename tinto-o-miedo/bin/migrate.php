<?php
declare(strict_types=1);

/*
 * Aplica las migraciones pendientes de database/migrations en orden.
 * Uso: php bin/migrate.php
 * Requiere un usuario de base de datos con permiso para CREATE/ALTER (solo durante la migración).
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = db();
$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
    version VARCHAR(190) NOT NULL PRIMARY KEY,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

// Migraciones .sql (sentencia por sentencia) o .php (cargas de datos que no caben en SQL plano).
$files = array_merge(glob(APP_ROOT . '/database/migrations/*.sql') ?: [], glob(APP_ROOT . '/database/migrations/*.php') ?: []);
sort($files, SORT_STRING);
foreach ($files as $file) {
    $version = basename($file);
    if (scalar('SELECT 1 FROM schema_migrations WHERE version = ?', [$version])) {
        fwrite(STDOUT, "Ya aplicada: {$version}\n");
        continue;
    }
    if (str_ends_with($file, '.php')) {
        require $file;
        q('INSERT INTO schema_migrations (version) VALUES (?)', [$version]);
        fwrite(STDOUT, "Aplicada: {$version}\n");
        continue;
    }
    $sql = (string) file_get_contents($file);
    // Quita comentarios de línea y ejecuta sentencia por sentencia (el DDL de MariaDB confirma implícitamente).
    $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        $pdo->exec($statement);
    }
    q('INSERT INTO schema_migrations (version) VALUES (?)', [$version]);
    fwrite(STDOUT, "Aplicada: {$version}\n");
}
