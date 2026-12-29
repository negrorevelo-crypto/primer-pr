<?php
// Aplica migraciones pendientes desde la terminal: php herramientas/migrar.php
// (En Plesk se hace desde la web: index.php?r=instalar)
require dirname(__DIR__) . '/app/bootstrap.php';
$applied = run_migrations();
echo $applied ? "Aplicadas: " . implode(', ', $applied) . "\n" : "No había migraciones pendientes.\n";
