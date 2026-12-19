# Pruebas y funciones verificadas

Lista fija de pruebas del Radar: se corre antes y después de cada cambio, y el zip solo se arma si pasan (`herramientas/armar-zip.py` corre las de lógica).

## Cómo correrlas (en el entorno de desarrollo)

```bash
php amazon-radar/tests/unit.php
```

```bash
RADAR_TEST_MYSQL=1 RADAR_TEST_PASS=… php amazon-radar/tests/unit.php
```

```bash
cd amazon-radar/public && php -S 127.0.0.1:8090
```

```bash
cd amazon-radar && rm -f storage/data/radar.sqlite* && node tests/e2e.cjs
```

La de recorrido necesita `config/config.php` local con SQLite y `setup_token` = `prueba-local-larga-123`, Playwright con Chromium y `zbarimg` (para leer el código de barras). Las capturas quedan en `.impeccable/review/amazon-radar/`.

## Resultado del 19-dic-2026

- `tests/unit.php`: **60 de 60** con SQLite y **60 de 60** con MariaDB (misma base de las migraciones de Plesk).
- `tests/e2e.cjs`: **42 de 42** en Chromium (computador 1366×900 e iPhone 13).

## Qué cubren

| Función | Cómo se verificó |
|---|---|
| Instalador: rechaza clave equivocada, crea tablas y cuenta de administración | e2e |
| Lectura de enlaces de Amazon (/dp/, /gp/product/, sin https, minúsculas) sin visitar la página | unit |
| Enlaces cortos, búsquedas y dominios falsos: error claro, nada adivinado | unit + e2e |
| Números de varios países (1.234,56 / 1,234.56), valoraciones «4,7 de 5», cifras abreviadas (12K) que no se inventan | unit |
| Fechas: formato, futuro rechazado, fecha de hoy avisada si falta | unit |
| Pegar enlaces → vista previa editable → guardar | e2e |
| Pegar filas: producto existente = captura nueva, fila repetida, fila con error | e2e |
| CSV: la plantilla sin llenar no importa nada (la fila de ejemplo se rechaza) | unit + e2e |
| Duplicados por mercado + ASIN; mismo ASIN en otro mercado = otro producto | unit |
| Demo separado: pestaña propia, sello DEMO, sin enlace a Amazon, sin cambio de puesto, nunca mezclado con capturas reales | unit + e2e |
| Cambio de puesto solo entre dos capturas reales del mismo tipo de lista | unit + e2e |
| Guardar/quitar sin recargar (y persiste al recargar) | e2e |
| Filtros: búsqueda por ASIN, valoración mínima excluye «sin dato», búsqueda con % y _ literal | unit + e2e |
| Ficha: «Ventas: no disponible», afiliación pendiente | e2e |
| Afiliación: identificador inválido rechazado, `?tag=` del mercado correcto, enlace propio tal cual, enlaces no Amazon/http rechazados | unit + e2e |
| Comparar guardados sin mezclar demo | e2e |
| Publicación con imagen; archivo falso con extensión .png rechazado | e2e |
| Perfil público sin sesión, con aviso de afiliado, sin precios ni estrellas | e2e |
| Seguridad: sin sesión no se guarda, CSRF falso → 419, otro usuario → 404, invitación de un solo uso, bloqueo tras 5 intentos, búsqueda escapa HTML, `app/` y `config/` no se sirven | unit + e2e |
| Contraseñas con hash; contraseña corta rechazada; correo duplicado sin importar mayúsculas | unit |
| Código de barras Code 128: tabla completa y **leído con un lector real** (zbarimg) como el ASIN | unit + e2e |
| Celular: sin desborde horizontal, menú abre, campos a 16 px (sin zoom), comparar sin desborde | e2e |
| Sin errores de JavaScript en todo el recorrido | e2e |

## Pasos para probar a mano en Plesk

Ver la lista de verificación del paso 8 en `docs/PLESK.md`.

## No verificado

- El despliegue en el Plesk real (no hay acceso al panel desde esta sesión): permisos de `storage/`, versión de PHP del subdominio y SSL se comprueban con la guía.
- Ninguna integración automática con Amazon: no existe en esta versión (ver `docs/FUENTES.md`).
