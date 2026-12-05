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
- Logo original de Revelco sin alterar, más la palabra DIGITAL. Colores: azul marino `#173b67` y azul del logo.
- **Nunca** mencionar herramientas, plataformas, hosting ni bases de datos usadas.
- No inventar precios, número de clientes, testimonios ni videos.
- Las capturas de proyectos van en `public/assets/img/work/` (1600×1000 WebP), cada una con su `.json` de origen.
- Dirección de diseño: `.impeccable/surfaces/revelco.md` y la sección «Revelco Digital» de `DESIGN.md`.

## Estado (5-dic-2026)
- El carrusel «Conoce nuestros proyectos» tiene: Chelart Construction, SumaRitmo, Portal de entrenamiento bursátil, Akkos Arquitectura, Radar BMC–SECOP y Tinto o Miedo (con la etiqueta «En desarrollo»). Las tres últimas tienen enlace «Ver sitio». Este cambio ya está subido a Plesk.
- «Próximamente: Charlie & Co.»

## Pendientes y opciones
- ¿Dar crédito a Alejandro Acuña en la tarjeta de Radar? La app dice «Una iniciativa de Alejandro Acuña». El usuario aún no lo ha decidido.
- ¿Agregar «Ver sitio» a Chelart, SumaRitmo y el portal?
- Agregar Charlie & Co cuando tenga capturas.
- Portal: falta una captura del simulador en plena rueda.
- Chelart: tomar una captura nueva cuando esté en su dominio final.
