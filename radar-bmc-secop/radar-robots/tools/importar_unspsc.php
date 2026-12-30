<?php
declare(strict_types=1);

/**
 * Importador UNSPSC V2. Solo CLI / tarea programada Plesk.
 * Busca el ZIP en ../Importaciones/codigos-UNSPSC.zip.
 * Importa en tablas temporales v2; no toca las tablas productivas actuales.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Solo ejecución por consola.\n");
}
$configPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config.php';
$dbPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'db.php';
$zipPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Importaciones'
    . DIRECTORY_SEPARATOR . 'codigos-UNSPSC.zip';

foreach ([$configPath, $dbPath, $zipPath] as $path) {
    if (!is_file($path)) {
        fwrite(STDERR, "No se encontró el archivo requerido: {$path}\n");
        exit(1);
    }
}
if (!class_exists(ZipArchive::class)) {
    fwrite(STDERR, "La extensión PHP ZipArchive no está habilitada.\n");
    exit(1);
}
if (!function_exists('mb_convert_encoding')) {
    fwrite(STDERR, "La extensión PHP mbstring no está habilitada.\n");
    exit(1);
}
$cfg = require $configPath;
require_once $dbPath;
$pdo = db($cfg);

$zip = new ZipArchive();
if ($zip->open($zipPath) !== true) {
    fwrite(STDERR, "No fue posible abrir el ZIP: {$zipPath}\n");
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
if ($csvName === null || !($stream = $zip->getStream($csvName))) {
    $zip->close();
    fwrite(STDERR, "El ZIP no contiene un codigos.csv legible.\n");
    exit(1);
}

$insert = $pdo->prepare(
    "INSERT INTO unspsc_catalog_v2
      (codigo,nivel,codigo_padre,nivel_padre,descripcion,definicion,version_catalogo,activo)
     VALUES (?,?,?,?,?,?,?,1)
     ON DUPLICATE KEY UPDATE
      codigo_padre=VALUES(codigo_padre), nivel_padre=VALUES(nivel_padre),
      descripcion=VALUES(descripcion), definicion=VALUES(definicion),
      version_catalogo=VALUES(version_catalogo), activo=1"
);

$levels = [
    1 => ['Segmento','Título del Segmento','Definición del Segmento',null],
    2 => ['Familia','Título de Familia','Definición de familia',1],
    3 => ['Clase','Título de Clase','Definición de Clase',2],
    4 => ['Producto','Título Producto','Definición Producto',3],
];
$counts = [1=>0,2=>0,3=>0,4=>0];
$seen = [1=>[],2=>[],3=>[],4=>[]];

$header = fgetcsv($stream, 0, ';', '"', '\\');
if (!$header) {
    fclose($stream); $zip->close();
    fwrite(STDERR, "No se pudo leer el encabezado CSV.\n");
    exit(1);
}
// El CSV fuente está codificado en ISO-8859-1; convertir también los encabezados
// antes de compararlos con los nombres UTF-8 definidos en este importador.
$header = array_map(static function ($name): string {
    $name = mb_convert_encoding(trim((string)$name), 'UTF-8', 'ISO-8859-1');
    return preg_replace('/^\\xEF\\xBB\\xBF/', '', $name) ?? $name;
}, $header);
$positions = array_flip($header);
$required = ['Version','Segmento','Título del Segmento','Definición del Segmento',
             'Familia','Título de Familia','Definición de familia',
             'Clase','Título de Clase','Definición de Clase',
             'Producto','Título Producto','Definición Producto'];
foreach ($required as $col) {
    if (!isset($positions[$col])) {
        fclose($stream); $zip->close();
        fwrite(STDERR, "Falta la columna CSV requerida: {$col}\n");
        exit(1);
    }
}
$line = 1;
$pdo->beginTransaction();
try {
    while (($row = fgetcsv($stream, 0, ';', '"', '\\')) !== false) {
        $line++;
        if ($row === [null] || count($row) < count($header)) continue;
        $get = static function(string $name) use ($positions, $row): string {
            $v = trim((string)($row[$positions[$name]] ?? ''));
            return $v === '' ? '' : trim(mb_convert_encoding($v, 'UTF-8', 'ISO-8859-1'));
        };
        $version = $get('Version');
        $codes = [
            1 => [$get('Segmento'), $get('Título del Segmento'), $get('Definición del Segmento'), null],
            2 => [$get('Familia'), $get('Título de Familia'), $get('Definición de familia'), $get('Segmento')],
            3 => [$get('Clase'), $get('Título de Clase'), $get('Definición de Clase'), $get('Familia')],
            4 => [$get('Producto'), $get('Título Producto'), $get('Definición Producto'), $get('Clase')],
        ];
        foreach ($codes as $level => [$code,$title,$definition,$parent]) {
            if ($code === '' || $title === '') continue;
            if (isset($seen[$level][$code])) continue;
            $seen[$level][$code] = true;
            $parentLevel = $level > 1 ? $level - 1 : null;
            $insert->execute([
                $code, $level, $parent !== '' ? $parent : null, $parentLevel,
                mb_substr($title, 0, 500), $definition !== '' ? $definition : null,
                $version !== '' ? $version : null
            ]);
            $counts[$level]++;
        }
        if ($line % 5000 === 0) {
            $pdo->commit();
            $pdo->beginTransaction();
            fwrite(STDOUT, "Filas CSV procesadas: " . ($line - 1) . "\n");
        }
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fclose($stream); $zip->close();
    fwrite(STDERR, "Error cerca de la fila {$line}: {$e->getMessage()}\n");
    exit(1);
}
fclose($stream);
$zip->close();

fwrite(STDOUT, "Importación V2 terminada.\n");
fwrite(STDOUT, "Segmentos: {$counts[1]}\nFamilias: {$counts[2]}\nClases: {$counts[3]}\nProductos: {$counts[4]}\n");
