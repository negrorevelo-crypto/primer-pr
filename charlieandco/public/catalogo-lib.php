<?php
declare(strict_types=1);

/*
 * Charlie & Co. · catálogo compartido por la tienda, los pedidos y el administrador.
 * La conexión ($conexion, PDO MySQL) viene de conexion.php, que vive solo en el servidor.
 * La primera vez que corre agrega a la tabla «productos» las columnas nuevas y crea «ajustes».
 * Si más adelante se suma una columna (como «ingredientes», 8-dic-2026), se agrega sola en la siguiente visita.
 */

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

const CH_CATEGORIAS_BASE = ['Navideño Gourmet', 'Mermeladas', 'Charlie Churry', 'Salsas', 'Caldos', 'Zumos', 'Gourmet', 'Otros'];
const CH_AJUSTES_INICIALES = [
    'redondeo' => '100',                 // 0 = exacto, 100 = a la centena, 1000 = al mil
    'navidad_hasta' => '2027-01-06',     // último día en que se ve la decoración de Navidad
    'categoria_navidad' => 'Navideño Gourmet',
    'categoria_fuera_temporada' => 'Gourmet',
];

function ch_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    require __DIR__ . '/conexion.php';
    if (!isset($conexion) || !$conexion instanceof PDO) {
        throw new RuntimeException('No hay conexión a la base de datos.');
    }
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo = $conexion;
    ch_asegurar_esquema($pdo);
    return $pdo;
}

function ch_asegurar_esquema(PDO $pdo): void
{
    $columnas = [];
    foreach ($pdo->query('SHOW COLUMNS FROM productos') as $fila) {
        $columnas[strtolower((string)$fila['Field'])] = true;
    }
    $nuevas = [
        'categoria' => "ALTER TABLE productos ADD COLUMN categoria VARCHAR(60) NULL",
        'descripcion' => "ALTER TABLE productos ADD COLUMN descripcion VARCHAR(400) NULL",
        'ingredientes' => "ALTER TABLE productos ADD COLUMN ingredientes VARCHAR(1000) NULL",
        'tipo_precio' => "ALTER TABLE productos ADD COLUMN tipo_precio VARCHAR(10) NOT NULL DEFAULT 'fijo'",
        'precio_gramo' => "ALTER TABLE productos ADD COLUMN precio_gramo DECIMAL(10,2) NULL",
        'peso_gramos' => "ALTER TABLE productos ADD COLUMN peso_gramos INT NULL",
        'activo' => "ALTER TABLE productos ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1",
        'vendido' => "ALTER TABLE productos ADD COLUMN vendido TINYINT(1) NOT NULL DEFAULT 0",
        'orden' => "ALTER TABLE productos ADD COLUMN orden INT NOT NULL DEFAULT 0",
    ];
    foreach ($nuevas as $nombre => $sql) {
        if (!isset($columnas[$nombre])) {
            $pdo->exec($sql);
        }
    }
    if (!isset($columnas['categoria'])) {
        // Primera vez: los productos que ya existían reciben la categoría que la tienda deducía de su nombre.
        $reglas = [
            'Mermeladas' => ['%mermelada%'],
            'Charlie Churry' => ['%churry%', '%chimichurri%'],
            'Caldos' => ['%caldo%'],
            'Salsas' => ['%salsa%', '%mignon%', '%bbq%'],
            'Zumos' => ['%limon%', '%limón%', '%zumo%'],
        ];
        $asignar = $pdo->prepare("UPDATE productos SET categoria = ? WHERE (categoria IS NULL OR categoria = '') AND LOWER(nombre) LIKE ?");
        foreach ($reglas as $categoria => $patrones) {
            foreach ($patrones as $patron) {
                $asignar->execute([$categoria, $patron]);
            }
        }
        $pdo->exec("UPDATE productos SET categoria = 'Otros' WHERE categoria IS NULL OR categoria = ''");
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS ajustes (clave VARCHAR(60) NOT NULL PRIMARY KEY, valor VARCHAR(255) NOT NULL) DEFAULT CHARSET=utf8mb4');
    $insertar = $pdo->prepare('INSERT IGNORE INTO ajustes (clave, valor) VALUES (?, ?)');
    foreach (CH_AJUSTES_INICIALES as $clave => $valor) {
        $insertar->execute([$clave, $valor]);
    }
}

function ch_ajustes(PDO $pdo): array
{
    $ajustes = CH_AJUSTES_INICIALES;
    foreach ($pdo->query('SELECT clave, valor FROM ajustes') as $fila) {
        $ajustes[(string)$fila['clave']] = (string)$fila['valor'];
    }
    return $ajustes;
}

function ch_guardar_ajuste(PDO $pdo, string $clave, string $valor): void
{
    $pdo->prepare('INSERT INTO ajustes (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)')->execute([$clave, $valor]);
}

/** Precio de una pieza vendida por peso: precio por gramo × gramos, con el redondeo elegido (al valor más cercano). */
function ch_precio_pieza(float $precioGramo, int $gramos, int $redondeo): float
{
    $bruto = $precioGramo * $gramos;
    if ($redondeo > 0) {
        return (float)(round($bruto / $redondeo) * $redondeo);
    }
    return round($bruto, 2);
}

function ch_hoy(): string
{
    $zona = new DateTimeZone('America/Bogota');
    return (new DateTimeImmutable('now', $zona))->format('Y-m-d');
}

/** ¿Se está mostrando la decoración de Navidad hoy? */
function ch_es_navidad(array $ajustes): bool
{
    $hasta = (string)($ajustes['navidad_hasta'] ?? '');
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta) === 1 && ch_hoy() <= $hasta;
}

/** Nombre de la categoría tal como lo ve el cliente: la de Navidad cambia de nombre al terminar la temporada. */
function ch_categoria_visible(?string $categoria, array $ajustes, bool $navidad): string
{
    $categoria = trim((string)$categoria);
    if ($categoria !== '' && !$navidad && $categoria === ($ajustes['categoria_navidad'] ?? '')) {
        return (string)($ajustes['categoria_fuera_temporada'] ?? 'Gourmet');
    }
    return $categoria;
}

function ch_formato_pesos(float $valor): string
{
    $decimales = fmod($valor, 1.0) === 0.0 ? 0 : 2;
    return '$' . number_format($valor, $decimales, ',', '.');
}

function ch_formato_gramos(int $gramos): string
{
    return number_format($gramos, 0, ',', '.') . ' g';
}
