# Calibrador de pantalla · ficha del proyecto

**Qué es:** página que cada corredor abre en su computador para registrar cómo está configurada su pantalla: resolución, escala de Windows, monitores y ventanas de su puesto. El simulador del portal (`portal/`) usa ese perfil.
**Estado:** construido (26-nov-2026). Paquete anterior: `calibrador.zip`, en la raíz del repositorio.

## Técnica
- PHP 8 sin base de datos: `index.html`, `guardar.php`, `admin.php` (con contraseña) y `config.php`, donde se cambia `ADMIN_PASSWORD`.
- Los perfiles se guardan como JSON en `calibrador_datos/perfiles/`, fuera de la carpeta pública. Se pueden adjuntar hasta 3 capturas.
- Necesita HTTPS para detectar varios monitores. Instalación en Plesk y enlaces en `LEEME.md`.
- Ver en local: desde la carpeta que contiene `calibrador`, ejecutar `php -S localhost:8000` y abrir `/calibrador/`.
