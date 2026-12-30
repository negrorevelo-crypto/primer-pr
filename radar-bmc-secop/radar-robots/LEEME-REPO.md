# radar-robots en el repositorio

Copia de la carpeta privada `radar-robots` del servidor (paquete `radar-robotsbcp.zip`, recibido el 30-dic-2026).

**No se guardaron aquí** (nunca van a Git):
- `config.php` y `configbcp.php`: tienen las claves de la base de datos. Usar `config.example.php` como plantilla.
- `db.php`: regla de la ficha del proyecto.
- Los `*.txt` de diagnóstico (respuestas guardadas de la BMC) y `Importaciones/codigos-UNSPSC.zip` (6,5 MB).

Este paquete trae los robots de detección (`run_bmc.php`, `run_secop.php`, `lib/`), pero **no** el robot complementario por pasos (`robot_bmc_complementario_pasos.php`, `bmc_lib.php`) que menciona la ficha: falta pedirlo.
