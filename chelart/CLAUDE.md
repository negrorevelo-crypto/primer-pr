# Chelart Construction · ficha del proyecto

**Qué es:** sitio bilingüe (EN/ES) de una empresa de remodelación en Florida, EE. UU. Convierte visitas en solicitudes de cotización con un cotizador guiado de 4 pasos y tiene un panel privado (`/admin/`).
**Dirección de revisión:** https://chelartconstruction.revelco.com.co · **Dominio final previsto:** chelart.com.

## Técnica
- PHP 8.2+ y MariaDB en Plesk. Raíz web en `public/`, arranque y conexión en `config/` (secretos en `config/plesk-secrets.php`, no está en Git) y tablas en `sql/schema.sql`.
- **Entorno local** (detalle en `ENTORNO-LOCAL.md`), desde la raíz del repositorio: `docker compose up -d --build` (usa `docker-compose.yml` y `dev/`). Sitio en http://localhost:8080, admin `admin` / `chelart-local-2026`, Mailpit en :8025 y phpMyAdmin en :8081. Sin Docker: `./dev/servidor-local.sh`.
- Publicar: subir solo `public/` y `config/`, sin tocar el `plesk-secrets.php` del servidor. No subir `sql/`, `dev/` ni `docker-compose.yml`.

## Campaña de Navidad (Black Friday 2026)
Página `/christmas-decoration-services/` y módulo `/admin/christmas.php`. Detalles y pasos en `CAMPANA-NAVIDAD.md`. Antes de publicar, ejecutar `sql/christmas_campaign.sql` con un respaldo previo.

## Notas
- «Home care» y «Project oversight» aparecen como propuesta, no como servicios confirmados.
- `hero-home-placeholder.png` es provisional, a la espera de una foto definitiva de Canva (ver `CANVA-ASSETS` en el README).
