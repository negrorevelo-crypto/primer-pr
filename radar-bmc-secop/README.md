# Radar BMC–SECOP

Sitio: https://radar.revelco.com.co (privado; iniciativa de Alejandro Acuña). Detalles técnicos y pendientes en `CLAUDE.md`.

## Carpetas en el servidor
- `radar.revelco.com.co\` → la página (en este repo: `public/`).
- `radar-robots\` → configuración privada y robots (no está en el repo; nunca subir `config.php`).

## Subir una actualización
1. Plesk → Archivos → carpeta `radar.revelco.com.co`.
2. Sube el zip de `entregas/` y descomprímelo **ahí mismo** (el zip trae `index.php` y `api\` en su raíz). Acepta reemplazar.
3. Nunca toques `radar-robots\config.php` con un zip.
