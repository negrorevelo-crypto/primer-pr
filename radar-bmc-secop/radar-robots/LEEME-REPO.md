# radar-robots en el repositorio

Copia de la carpeta privada `radar-robots` del servidor (paquete `radar-robotsbcp.zip`, recibido el 30-dic-2026).

**No se guardaron aquí** (nunca van a Git):
- `config.php` y `configbcp.php`: tienen las claves de la base de datos. Usar `config.example.php` como plantilla.
- `db.php`: regla de la ficha del proyecto.
- Los `*.txt` de diagnóstico (respuestas guardadas de la BMC) y `Importaciones/codigos-UNSPSC.zip` (6,5 MB).

El paquete trae los robots de detección (`run_bmc.php`, `run_secop.php`, `lib/`). El robot complementario por pasos llegó aparte el 30-dic-2026 y se guardó como `robot_bmc_complementario_pasos.php` y `bmc_lib.php` (llegaron con el nombre `…_1.php`). `bmc_lib.php` carga `bmc_config.php`, que tiene las claves (`BMC_DB_*`, `BMC_CLAVE`) y **no** va a Git.
