# Revelco S.A.S. · ficha del proyecto

**Qué es:** sitio corporativo de Revelco S.A.S. (Villavicencio, Meta): construcción e infraestructura, ingeniería y obras civiles, materiales pétreos (gravas y arenas con título minero ICQ-081511 en el río Salinas) y gestión de proyectos.
**Dirección:** https://revelco.com.co · **Estado:** publicado, con administrador de contenidos.

## Técnica
- PHP sin base de datos: el contenido vive en `content/sitio.json` y se edita en `/admin/`. El núcleo está en `app/`, la raíz web en `public/` y la configuración privada en `config/revelco-sas-secrets.php` (no está en Git).
- Ver en local: `php -S 127.0.0.1:8120 -t revelco-sas/public revelco-sas/dev/router.php`.
- Plesk: Document root `revelco-sas\public`. Pasos completos en el README («Publicar en Plesk»).
- Fotos: `public/assets/img/fotos/<ancho>/<nombre>.webp` con `manifest.json`, servidas con `srcset` y `sizes` según el espacio.

## Diseño
- «Propuesta 2 · Industrial / Arquitectónica»: antracita, blanco, rojo corporativo y el gris del logo. Montserrat para títulos y Roboto para textos. **Logo (desde el 6-dic-2026):** dos círculos negros con anillo gris, unidos por un enlace rojo sobre círculos grises, junto a la palabra «Revelco». Se usa sin alterar, con sus colores (rojo `#FA0000`, negro `#000000`, gris `#7E7E7E`). Está en `RV_MARK` (`app/views.php`), en `public/favicon.svg` y, como archivos maestros, en `public/assets/img/brand/` (SVG, PNG transparente de 1024 px e ícono para celular de 180 px).
- Ver `.impeccable/surfaces/revelco-sas.md` y la sección de Revelco S.A.S. en `DESIGN.md`.

## Últimos cambios (3 al 6-dic-2026)
- Logo nuevo (6-dic) en el menú, el pie de página, el administrador, el ícono de la pestaña y el ícono para celular.
- Mapa del título minero con Leaflet local, que se crea con su tamaño real y muestra el contorno hasta que carga el satélite.
- Proyecto Santa Teresita en Restrepo (Meta), concluido, con fotos reales. Pie de foto del título minero en el río Salinas.
- Fotos retocadas, con variantes responsivas y sin repetir imágenes. Imagen del río con gravas en «Materiales pétreos».
- NIT y carga de KML en el administrador.
