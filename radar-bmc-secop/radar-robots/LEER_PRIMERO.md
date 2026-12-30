# Radar BMC/SECOP — Robots de detección (PHP)

Servidor: **Windows Server 2022 · IIS · MariaDB 11.8 · PHP 8.4 (FastCGI) · Plesk**.
Salida HTTPS habilitada · Scheduled Tasks (mín. 5 min) · 120 s · 256M.

Este paquete detecta a diario los procesos de **dos fuentes** y los guarda en **una sola base**:
- **SECOP II** — datos abiertos (API pública, directo).
- **BMC** — Mercado de Compras Públicas (formulario web; requiere un paso de confirmación de campos).

Un endpoint entrega ambos al Radar (tablero) en un formato JSON común.

---

## Archivos

| Archivo | Para qué |
|---|---|
| `schema.sql` | Crea las tablas (una sola vez). |
| `config.example.php` | Plantilla de configuración → copiar a `config.php`. Sirve a los DOS robots. |
| `db.php` | Conexión a MariaDB. |
| `lib/Secop.php` · `lib/Bmc.php` | Clientes de cada fuente. |
| `lib/Interes.php` | Marca los procesos que coinciden con tus categorías. |
| `run_secop.php` · `run_bmc.php` | **Los robots.** Cada uno es una tarea programada. |
| `descubrir_secop.php` · `descubrir_bmc.php` | Diagnósticos: confirman campos antes de la 1a corrida. Se borran al terminar. |
| `api/procesos.php` | Entrega los procesos (SECOP + BMC) al Radar. |

Ambos robots escriben en la misma tabla `procesos` (columna `fuente` = 'SECOP' o 'BMC').
La configuración de la base y del subdominio se hace **una sola vez** para los dos.

---

## Orden de instalación

La instalación completa está en el documento de Word **“Instrucciones de instalación para el
técnico”**. Resumen del orden:

1. Crear base de datos e importar `schema.sql` (una vez).
2. Subir el código fuera de `httpdocs`; copiar `config.example.php` → `config.php` y llenar la base.
3. (SECOP) Token de datos.gov.co · confirmar campos con `descubrir_secop.php`.
4. (BMC) Confirmar campos del formulario con `descubrir_bmc.php` y completar la sección `bmc` de `config.php`.
5. Primera corrida manual de cada robot (`run_secop.php`, `run_bmc.php`).
6. Programar ambas tareas en Plesk › Scheduled Tasks.
7. Publicar `api/procesos.php` en el subdominio con SSL.
8. Borrar los `descubrir_*.php`.

---

## Notas honestas

- **SECOP** usa una API pública documentada; el único ajuste posible es confirmar nombres de campo
  con `descubrir_secop.php` (rápido).
- **BMC** es un formulario ASP.NET; su estructura no es pública, así que `descubrir_bmc.php` es
  **obligatorio** para saber los nombres reales de los campos de fecha, el botón y las columnas de
  la tabla de resultados, y completarlos en `config.php`. Es el paso que más atención pide.
- El código respeta los límites del hosting (un lote por corrida, sin cargar todo en memoria).
- **Legal:** SECOP II es de datos abiertos (uso permitido). Para la BMC, consultar 1 vez al día,
  con User-Agent identificable; revisar términos/robots.txt del sitio. Vale la pena preguntar a la
  BMC si ofrecen un canal oficial (sería más estable que el scraping).
- **Seguridad:** `config.php` lleva la clave de la base; mantenlo fuera de `httpdocs` y de repos.
  Restringe el acceso web a `run_*.php` y borra los `descubrir_*.php` al terminar.
