# Revelco Digital · ficha del proyecto

**Qué es:** sitio público de Revelco Digital, la división de tecnología de Revelco S.A.S. Desde el 7-dic-2026 se presenta como **integración de inteligencia artificial con equilibrio**: IA, automatización y sistemas para vender más, atender mejor y decidir con datos, sin dejar de ofrecer sitios web. Clientes en EE. UU. y Latinoamérica.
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

## Enfoque comercial (desde el 7-dic-2026)
- Mensaje central: «Inteligencia artificial que trabaja para tu empresa». No vendemos herramientas, entregamos resultados; lo diseñamos, lo ponemos a funcionar y lo **mantenemos** (el usuario aprobó prometer operación y mejora mes a mes).
- Orden de la página: portada → «No vendemos herramientas» (lo que suelen venderte / lo que te entregamos) → servicios → proyectos → cómo trabajamos → nosotros → contacto.
- **Cuatro líneas:** Ventas y atención con IA (incluye sitios web y tiendas), Automatización de la operación, Inteligencia de negocios y Soluciones a la medida.
- Proyectos contados por el problema que resolvieron («Para…: …»).
- Proceso: Diagnóstico, Diseño de la solución, Implementación, Operación y mejora.
- Formulario: «¿Qué quieres mejorar?» (valores `sales`, `service`, `automation`, `bi`, `website`, `software`, `unsure`) y tamaño de la empresa; `api/brief.php` usa los mismos valores.
- Charlie & Co. es el caso de IA en construcción: su tarjeta dice «IA en camino». Cuando el asistente esté funcionando, actualizar la tarjeta y la descripción.
- No nombrar marcas de proveedores de IA; sí se pueden nombrar canales y tipos de sistema (WhatsApp, correo, CRM, ERP).

## Estado (7-dic-2026)
- **Orden de los proyectos, igual en el portátil de la portada y en «Conoce nuestros proyectos»:** Chelart Construction, Revelco S.A.S. (revelco.com.co), Akkos Arquitectura, Tinto o Miedo («En desarrollo»), Charlie & Co. (tienda en línea), ATuRitmo, Radar BMC–SECOP y Portal de entrenamiento bursátil. Para cambiarlo hay que tocar las imágenes de `.screen` y `.phone-screen` en `index.html`, la lista `names` en `assets/js/site.js` y el orden de los `<article class="proj">`.
- «Ver sitio» en todos menos Radar y el portal. **Radar y el portal son privados: nunca llevan enlace.**
- Radar lleva el crédito «Una iniciativa de Alejandro Acuña» (aprobado el 7-dic-2026), también en Instagram.
- Charlie & Co.: capturas de la edición de Navidad (7-dic-2026), tomadas del código de `charlieandco/`. **Cambiarlas después del 6-ene-2027.**
- Imagen para compartir el enlace: `public/assets/img/og-revelco-ia.jpg` (1200×630, logo azul y mensaje central).
- SumaRitmo se llama ahora **ATuRitmo** (https://aturitmo.revelco.com.co). Sus capturas son `aturitmo-desktop` y `aturitmo-mobile`.
- Ya no hay línea de «Próximamente».
- **Instagram** (@revelco.digital, conectado a la página de Facebook «Revelco Digital»):
  - Kit actual: `instagram/kit-ia/` (7-dic-2026), con el enfoque de IA: 9 publicaciones, destacadas, textos, perfil nuevo («Revelco | IA para empresas») y **`PLAN.md`** con el calendario semanal (martes carrusel, jueves imagen, sábado conversar), pilares, respuestas a mensajes y revisión mensual. Palabras clave de mensaje directo: **IA** y **DIAGNÓSTICO**.
  - Para hacer las piezas de una semana: agregar frames en `instagram/kit-ia/fuente/generar.py` (reutiliza marca y estilos de `instagram/fuente/generar.py`) y renderizar con `render.js`.
  - El kit anterior (`instagram/` raíz, «Transformamos ideas…») se dejó tal cual; sus publicaciones siguen en la cuenta.
- Al cambiar CSS o JS, sube la versión `?v=` en `index.html` (hoy `20261207b` en site.js, i18n.js y CSS).

## Pendientes y opciones
- Portal: falta una captura del simulador en plena rueda.
- Chelart: tomar una captura nueva cuando esté en su dominio final.
