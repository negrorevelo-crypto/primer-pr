# BodyLaser · ficha del proyecto

**Qué es:** sitio web de BodyLaser, centro de estética facial y corporal de la **Dra. Sandra Milena Buitrago Acosta**, odontóloga de la Pontificia Universidad Javeriana (armonización orofacial, depilación láser, antienvejecimiento, papada, marcas de acné, rejuvenecimiento con láser, bótox, despigmentación de zonas íntimas, moldeamiento corporal con LipoZero).
**Dirección:** https://bodylaser.revelco.com.co · **Document root:** `bodylaser/public`. Arrancó el 16-dic-2026.

## Técnica
- Página estática de una sola hoja: `public/index.html`, `styles.css`, `app.js`, `web.config` (IIS: tipos webp/woff2 y caché). Sin PHP ni base de datos.
- **WhatsApp +57 310 222 4422** (16-dic-2026). En `app.js` va en la constante `WHATSAPP` (`573102224422`): el formulario de «Agenda» abre WhatsApp con el mensaje armado (nombre, tratamiento, horario). El número también está escrito en `index.html` (agenda, pie, botón flotante) y en la tarjeta: si cambia, buscar `3102224422` en todo `bodylaser/`.
- **Instagram:** @drasandrabuitrago y @bodylaser.co (agenda, pie y tarjeta).
- **Dirección:** Cra. 30 # 47-38, barrio El Caudal, Villavicencio (16-dic-2026): en la agenda (`data-dato="direccion"`, enlace a Google Maps), en los datos para Google (`ld+json` del `<head>`) y en `tarjeta/contacto.vcf`. 
- **Horario** (17-dic-2026): lunes a viernes 8–12 y 2–6 p. m.; sábados 8–12; domingos cerrado. Está en la agenda (`data-dato="horario"`), en `openingHoursSpecification` del `ld+json` y en la nota de `tarjeta/contacto.vcf`.
- Si se cambia CSS o JS, sube `?v=` en `index.html`.
- El menú del celular se oculta con `clip-path`, no corriéndolo a la derecha: correrlo ensanchaba la página en el celular (arreglado el 17-dic-2026).

## Tarjeta digital (16-dic-2026)
- Página `public/tarjeta/` → https://bodylaser.revelco.com.co/tarjeta/ : Guardar contacto (`contacto.vcf`), WhatsApp, los dos Instagram y «Visita la página web» (botón sin la dirección escrita; el logo del pie también lleva a la página, 17-dic-2026). `tarjeta/web.config` registra `.vcf` en IIS. `vista-previa.jpg` es la imagen que muestra WhatsApp al pegar el enlace.
- Carpeta `tarjeta-qr/` (no se publica): `qr.png`/`qr.svg` (llevan a la tarjeta), `qr-celular.png` (para guardar en el celular), `celular.html`, `vista-previa.html` y `node render.js`, que regenera la imagen del QR, la vista previa y las capturas. El QR se hizo con `segno` (Python).

## Redes (17-dic-2026)
- `redes/` (no se publica): post de Instagram que anuncia la página. `post-pagina-web.html` arma la imagen 1080×1350 con `pantalla-inicio.png` (captura del sitio en celular, 390×880 a 3x) y `post-pagina-web.txt` es el texto. La imagen final se genera con Playwright a `entregas/bodylaser-post-pagina-web.png`.

## Imágenes
- `dev/preparar-imagenes.py` arma todo `public/img/` desde `dev/originales/` (Pillow, numpy, opencv-python-headless).
- **`ref-*` son de referencia** (recortes del mockup y del brochure escaneado) mientras llegan las fotos definitivas. Al cambiarlas, guardar con el mismo nombre o actualizar `index.html`; conservar proporciones (héroe 3:2 horizontal, tarjetas 275:160).
- `resultado-papada.webp` y `resultado-acne.webp` (16:9, 1344×756): antes y después definitivos, editados y **con autorización de los pacientes** (16-dic-2026); originales en `dev/originales/resultado-*.jpg`.
- `armonizacion.webp` (1092×635): foto definitiva de la tarjeta de armonización orofacial (17-dic-2026), recortada sin el logo de abajo desde `dev/originales/armonizacion-orofacial.webp`; en `index.html` lleva `object-position: 68% 40%` para que en celular se vea la cara.
- `doctora.webp` (3:4, 864×1152): foto definitiva de la doctora (17-dic-2026); original en `dev/originales/doctora.jpg`.
- `consultorio-*` son fotos reales del consultorio. `bodylaser-marca.webp` es el logo sin «Depilación láser» (va como texto debajo, como en el mockup). `firma-sb.png` es la firma SB dorada sacada del mockup.
- `dev/originales/certificados/` tiene los diplomas con la **cédula** de la doctora: no se suben a Git (están en `.gitignore`) ni se publican; la formación va escrita en la sección «La Doctora» (17-dic-2026 se agregó la Especialización en Administración en Salud, 2004; falta la universidad).

## Diseño
- Mockup: `dev/originales/mockup-inicio.webp`. Sistema en `DESIGN.md` (sección BodyLaser) y `.impeccable/surfaces/bodylaser.md`.
- Marcellus (títulos) y Nunito Sans (texto), en `public/fonts/`. Marfil, petróleo `#02656c`, abismo `#0b4152`, oro `#c4902a`.

## Textos
- **Armonización orofacial** (17-dic-2026) va de primera en tarjetas, menú, detalle (`#armonizacion`) y formulario: perfilamiento de labios y rinomodelación con ácido hialurónico, perfilamiento del óvalo facial (ángulo mandibular y mentón) y proyección de pómulos. Son 5 tarjetas: en computador van en una fila; en tableta la primera ocupa todo el ancho.
- Salen del brochure viejo (`dev/originales/brochure-*.webp`), reescritos en tú y en lenguaje sencillo. Se suavizaron frases que el brochure afirmaba sin respaldo («cero riesgo de quemaduras», «la tecnología más avanzada del mercado»).

## Pendientes
Listado completo en el documento «BodyLaser · Pendientes del sitio web» (https://claude.ai/artifact/7rAKGpus7Stf49Lg3ghj7u). En corto:
- Fotos definitivas para el héroe y las tarjetas de depilación, antienvejecimiento, papada y acné.
- En Plesk: crear el subdominio `bodylaser.revelco.com.co` con Document root en la carpeta `public` y activar SSL.
