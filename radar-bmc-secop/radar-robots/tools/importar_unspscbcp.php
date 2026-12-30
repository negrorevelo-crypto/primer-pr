<?php
declare(strict_types=1);

/**
 * Importa codigos.csv desde el ZIP oficial entregado por el usuario.
 * Ejecutar por CLI desde radar-robots:
 *   php tools/importar_unspsc.php /ruta/absoluta/codigos-UNSPSC.zip
 *
 * Requiere PHP ZipArchive y PDO MySQL.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este importador solo se puede ejecutar por consola (CLI).\n");
}
// Ruta fija: Plesk puede no entregar argumentos al ejecutar PHP scripts.
$zipPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Importaciones'
    . DIRECTORY_SEPARATOR . 'codigos-UNSPSC.zip';
if (!is_file($zipPath)) {
    fwrite(STDERR, "No se encontró el ZIP en: {$zipPath}\\n");
    exit(1);
}
$configPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config.php';
$dbPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'db.php';
if (!is_file($configPath) || !is_file($dbPath)) {
    fwrite(STDERR, "No se encontraron config.php y db.php en radar-robots.\n");
    exit(1);
}
$cfg = require $configPath;
require_once $dbPath;
$pdo = db($cfg);

$zip = new ZipArchive();
if ($zip->open($zipPath) !== true) {
    fwrite(STDERR, "No fue posible abrir el ZIP.\n");
    exit(1);
}
$csvName = null;
for ($i = 0; $i < $zip->numFiles; $i++) {
    $name = $zip->getNameIndex($i);
    if (strtolower(basename($name)) === 'codigos.csv') {
        $csvName = $name;
        break;
    }
}
if ($csvName === null) {
    $zip->close();
    fwrite(STDERR, "El ZIP no contiene codigos.csv.\n");
    exit(1);
}
$stream = $zip->getStream($csvName);
if (!$stream) {
    $zip->close();
    fwrite(STDERR, "No fue posible leer codigos.csv dentro del ZIP.\n");
    exit(1);
}

$upsert = $pdo->prepare(
    "INSERT INTO unspsc_catalog
      (codigo,nivel,codigo_padre,descripcion,definicion,version_catalogo,activo)
     VALUES (?,?,?,?,?,?,1)
     ON DUPLICATE KEY UPDATE
      nivel=VALUES(nivel), codigo_padre=VALUES(codigo_padre),
      descripcion=VALUES(descripcion), definicion=VALUES(definicion),
      version_catalogo=VALUES(version_catalogo), activo=1"
);
$counts = [1=>0,2=>0,3=>0,4=>0];
$seen = [1=>[],2=>[],3=>[],4=>[]];
$header = fgetcsv($stream, 0, ';', '"', '\\');
if (!$header) {
    fclose($stream); $zip->close();
    fwrite(STDERR, "CSV vacío o encabezado ilegible.\n"); exit(1);
}
$pdo->beginTransaction();
try {
    $line = 1;
    while (($r = fgetcsv($stream, 0, ';', '"', '\\')) !== false) {
        $line++;
        if (count($r) < 16) continue;
        // El CSV fuente está codificado en Latin-1.
        $r = array_map(static function($v) {
            $v = trim((string)$v);
            return mb_convert_encoding($v, 'UTF-8', 'ISO-8859-1');
        }, $r);
        $version = $r[0] ?: null;
        $nodes = [
            1 => [$r[4], $r[5], $r[6], null],
            2 => [$r[7], $r[8], $r[9], $r[4]],
            3 => [$r[10], $r[11], $r[12], $r[7]],
            4 => [$r[13], $r[14], $r[15], $r[10]],
        ];
        foreach ($nodes as $level => [$code,$title,$definition,$parent]) {
            if ($code === '' || $title === '') continue;
            if (isset($seen[$level][$code])) continue;
            $seen[$level][$code] = true;
            $upsert->execute([
                $code, $level, $parent !== '' ? $parent : null,
                mb_substr($title, 0, 500),
                $definition !== '' ? $definition : null,
                $version
            ]);
            $counts[$level]++;
        }
        if ($line % 5000 === 0) {
            $pdo->commit();
            $pdo->beginTransaction();
            fwrite(STDOUT, "Filas leídas: " . ($line-1) . "\n");
        }
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fclose($stream); $zip->close();
    fwrite(STDERR, "Error en fila aproximada {$line}: {$e->getMessage()}\n");
    exit(1);
}
fclose($stream);
$zip->close();
fwrite(STDOUT, "Importación terminada.\n");
fwrite(STDOUT, "Segmentos: {$counts[1]}\nFamilias: {$counts[2]}\nClases: {$counts[3]}\nProductos: {$counts[4]}\n");
