# Tinto o Miedo · ficha del proyecto

**Qué es:** microapp para tomarse un tinto y conversar con alguien nuevo, en un café o por videollamada. **No es una app de citas.** Funciona con aceptación mutua, solo en lugares públicos, sin chat abierto ni perfiles públicos. Solo para mayores de 18 años.
**Dirección:** https://tinto-o-miedo.revelco.com.co · **Estado:** v0.4, en desarrollo y ya publicada en Plesk (con el correo desactivado).

## Técnica
- PHP 8 sin dependencias, MariaDB, Plesk sobre Windows/IIS. Document root `tinto-o-miedo/public`.
- Vistas en `app/views/` (la portada es `welcome.php` y la plantilla `layout.php`). Estilos en `public/assets/css/app.css`. Íconos en la función `icon()` de `app/lib/View.php`.
- Paquete completo: `sh tinto-o-miedo/bin/package.sh` → `entregas/tinto-o-miedo-plesk.zip`. Para actualizar solo algunos archivos, arma un zip con rutas desde `tinto-o-miedo/` (por ejemplo `app/...` y `public/...`) y descomprímelo dentro de la carpeta `tinto-o-miedo` del servidor.
- Guía de despliegue: README («Subir a Plesk»). Documentos del producto: `docs/00` a `docs/11`. Para retomar el contexto: `docs/PROMPT_CONTINUIDAD_TINTO_O_MIEDO.md`.
- Ver en local sin base de datos: en la sesión del 5-dic-2026 se usó un script PHP que renderiza `welcome.php` con funciones simuladas (`e`, `csrfField`, `isLocal`, `icon`, `avatar`). Con base de datos, ver el README.

## Diseño
- Paleta: café `#2b1a12`, crema `#f6efe4`, cobre `#a24e27` y mostaza `#e0a526`. Firma visual: el ticket de comanda. Ver `.impeccable/surfaces/tinto-o-miedo.md`.
- Portada (5-dic-2026): fondo crema cálido, nombre «TINTO O MIEDO» en Permanent Marker (Apache 2.0, archivo en `public/assets/fonts/`) con la «o» en cobre, frase de marca «Menos vueltas. Más tintos.», título «No es una cita. Es un tinto.» y subtítulo «Una buena conversación puede cambiar tu día.».
- Foto de las tazas con el ticket encima, y una sección oscura «Conversaciones reales con personas reales.» con la foto de videollamada y 4 íconos: comparte ideas, conoce personas, aprende de otros, descubre nuevas perspectivas.
- El cierre usa «¿TINTO O MIEDO?» y «Prepárate para tomarte un tinto diferente.».
- Imágenes: las suministró el autor. Las personas son generadas con IA, salvo una, que es foto del autor, quien autorizó su uso. Ver `public/assets/img/ORIGEN.md`.

## Pendientes
- Correo SMTP (D-036) para abrir el registro.
- Fotos de perfil (pospuestas) y catálogo GeoNames completo (ver README).
- Opcional: que el ticket no tape la base de las tazas en el celular.
