# BodyLaser · ficha del proyecto

**Qué es:** sitio web de BodyLaser, centro de estética facial y corporal de la **Dra. Sandra Milena Buitrago Acosta** (depilación láser, antienvejecimiento, papada, marcas de acné, rejuvenecimiento con láser, bótox, despigmentación de zonas íntimas, moldeamiento corporal con LipoZero).
**Dirección:** https://bodylaser.revelco.com.co · **Document root:** `bodylaser/public`. Arrancó el 16-dic-2026.

## Técnica
- Página estática de una sola hoja: `public/index.html`, `styles.css`, `app.js`, `web.config` (IIS: tipos webp/woff2 y caché). Sin PHP ni base de datos.
- **WhatsApp:** el número va en la constante `WHATSAPP` al inicio de `app.js` (formato `573001234567`). Vacía, el formulario de «Agenda» avisa que se está configurando y el botón flotante lleva a la sección. Con número, el formulario abre WhatsApp con el mensaje armado (nombre, tratamiento, horario).
- Dirección y horario: textos con `data-dato="direccion"` y `data-dato="horario"` en `index.html`.
- Si se cambia CSS o JS, sube `?v=` en `index.html`.

## Imágenes
- `dev/preparar-imagenes.py` arma todo `public/img/` desde `dev/originales/` (Pillow, numpy, opencv-python-headless).
- **`ref-*` son de referencia** (recortes del mockup y del brochure escaneado) mientras llegan las fotos definitivas. Al cambiarlas, guardar con el mismo nombre o actualizar `index.html`; conservar proporciones (héroe 3:2 horizontal, tarjetas 275:160, doctora 4:5).
- `consultorio-*` son fotos reales del consultorio. `bodylaser-marca.webp` es el logo sin «Depilación láser» (va como texto debajo, como en el mockup). `firma-sb.png` es la firma SB dorada sacada del mockup.
- `dev/originales/certificados/` tiene los diplomas con la **cédula** de la doctora: no se suben a Git (están en `.gitignore`) ni se publican; la formación va escrita en la sección «La Doctora».

## Diseño
- Mockup: `dev/originales/mockup-inicio.webp`. Sistema en `DESIGN.md` (sección BodyLaser) y `.impeccable/surfaces/bodylaser.md`.
- Marcellus (títulos) y Nunito Sans (texto), en `public/fonts/`. Marfil, petróleo `#02656c`, abismo `#0b4152`, oro `#c4902a`.

## Textos
- Salen del brochure viejo (`dev/originales/brochure-*.webp`), reescritos en tú y en lenguaje sencillo. Se suavizaron frases que el brochure afirmaba sin respaldo («cero riesgo de quemaduras», «la tecnología más avanzada del mercado»).

## Pendientes
- Número de WhatsApp, dirección, horario, Instagram/Facebook.
- Fotos definitivas para héroe, tarjetas, doctora y resultados (y permiso de los pacientes de antes/después).
- Confirmar profesión de base de la doctora (los diplomas dicen «para odontólogos»): hoy no se menciona.
- En Plesk: crear el subdominio `bodylaser.revelco.com.co` con Document root en la carpeta `public` y activar SSL.
