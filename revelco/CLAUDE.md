# Revelco Digital · ficha del proyecto

**Qué es:** sitio público de Revelco Digital, la división de soluciones digitales de Revelco S.A.S. Diseña y construye sitios web, apps, software empresarial, BI y automatización para empresas de EE. UU. y Latinoamérica.
**Dirección:** https://digital.revelco.com.co · **Estado:** publicado.

## Técnica
- HTML estático (`public/index.html`, con el español en el HTML) y el inglés en `public/assets/js/i18n.js` (`window.RD_EN`). Estilos en `public/assets/css/site.css`; carrusel, idioma y formulario en `public/assets/js/site.js`.
- El formulario de contacto lo recibe `public/api/brief.php` y lo envía a `info@digital.revelco.com.co`. La configuración privada va en `config/revelco-secrets.php`, que no está en Git.
- Ver en local: `php -S 127.0.0.1:8110 -t revelco/public`. Las secciones aparecen al hacer scroll, así que para una captura completa hay que recorrer la página antes.
- Plesk: Document root `digital.revelco.com.co\public`.

## Reglas de contenido
- Bilingüe ES/EN. Cada texto nuevo lleva su `data-i18n` y su traducción en `i18n.js`.
- **Logo de Revelco Digital (desde el 6-dic-2026):** dos círculos azul marino `#002541` y una «S» celeste `#24bfda`, sobre círculos grises `#7c8387`, junto a «Revelco» y la palabra DIGITAL. Se usa sin alterar en todas las páginas y piezas. Archivos maestros en `public/assets/img/brand/` (SVG, PNG para fondo claro y oscuro, ícono para celular).
- Colores del sitio: azul marino `#002541`; celeste del logo solo sobre azul marino; para textos se usa el celeste oscurecido (`#0e8eab` en títulos grandes, `#0a7690` en textos pequeños) porque el celeste puro no se lee sobre blanco.
- **Nunca** mencionar herramientas, plataformas, hosting ni bases de datos usadas.
- No inventar precios, número de clientes, testimonios ni videos.
- Las capturas de proyectos van en `public/assets/img/work/` (1600×1000 WebP), cada una con su `.json` de origen.
- Dirección de diseño: `.impeccable/surfaces/revelco.md` y la sección «Revelco Digital» de `DESIGN.md`.

## Estado (6-dic-2026)
- **Orden de los proyectos, igual en el portátil de la portada y en «Conoce nuestros proyectos»:** Chelart Construction, Revelco S.A.S. (revelco.com.co), Akkos Arquitectura, Tinto o Miedo («En desarrollo»), Charlie & Co. (tienda en línea), ATuRitmo, Radar BMC–SECOP y Portal de entrenamiento bursátil. Para cambiarlo hay que tocar las imágenes de `.screen` y `.phone-screen` en `index.html`, la lista `names` en `assets/js/site.js` y el orden de los `<article class="proj">`.
- «Ver sitio» en todos menos Radar y el portal. **Radar y el portal son privados: nunca llevan enlace.**
- SumaRitmo se llama ahora **ATuRitmo** (https://aturitmo.revelco.com.co). Sus capturas son `aturitmo-desktop` y `aturitmo-mobile`.
- Ya no hay línea de «Próximamente».
- Kit de Instagram en `instagram/` (imágenes, textos y guía en su README). Usuario: @revelco.digital (ya creado y conectado a la página de Facebook «Revelco Digital»).
- Al cambiar CSS o JS, sube la versión `?v=` en `index.html` (hoy `20261205-3` en site.js, `20261205-2` en i18n.js y `20261205` en CSS).

## Pendientes y opciones
- ¿Dar crédito a Alejandro Acuña en la tarjeta de Radar? La app dice «Una iniciativa de Alejandro Acuña». El usuario aún no lo ha decidido.
- Portal: falta una captura del simulador en plena rueda.
- Chelart: tomar una captura nueva cuando esté en su dominio final.
