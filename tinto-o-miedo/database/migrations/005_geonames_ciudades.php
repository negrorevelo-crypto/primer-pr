<?php
declare(strict_types=1);

// D-038 / D-054: carga el catálogo GeoNames (ciudades de 15 000+ habitantes, nombres en español cuando existen).
// Ejecutada por bin/migrate.php. Datos: GeoNames, CC BY 4.0.
$n = loadGeoNamesTsv();
fwrite(STDOUT, "  {$n} ciudades GeoNames cargadas\n");
