# ATuRitmo · ficha del proyecto

**Qué es:** app web en español, pensada para el celular. Registra deporte, sueño, alimentación y ánimo, y da una sugerencia diaria con su motivo. La idea es mejorar frente al propio punto de partida, sin competir. Incluye importación de CSV de Garmin, OCR opcional de capturas y «Comparte tu logro» (video o imagen 1080×1920).
**Estado:** v1.12.0 (5-dic-2026: cambia de nombre de SumaRitmo a ATuRitmo), piloto «Nivel 1 · A tu ritmo» sin cobros. Último trabajo: 5-dic-2026.

## Técnica
- PHP 8.2+, MariaDB y JavaScript. Raíz web en `public/` (landing en `public/landing.html`) y secretos en `config/plesk-secrets.php` (no está en Git).
- Base de datos: `sql/schema.sql` para una instalación nueva, o las migraciones en orden hasta `migration-v7.sql`.
- Ver en local: `php -S 127.0.0.1:8000 -t aturitmo/public`.
- Paquete: `aturitmo-nivel1-piloto-v1.12.0.zip`, que se arma en `entregas/`. Pasos en `SUBIR-A-PRUEBA.md`. Al armarlo se incluyen `config/` (sin secretos), `public/` y `sql/`.
- Nombre: **ATuRitmo** (antes SumaRitmo). Los nombres de la base de datos siguen con `sumaritmo_` y no se deben cambiar.

## Diseño
Paleta Concrete `#C5BAAA`, Craft `#806D61`, Bright Brick `#EE7828` y Graphite `#2C2C2C`. Tipografía Archivo, alojada en el propio sitio.

## Datos personales
La política está en `public/privacy.php`. El proveedor de hosting informado es Boom Host, con infraestructura en Canadá. El registro de alcohol y sustancias está construido, pero no forma parte de la versión inicial.
