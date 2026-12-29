# Revelco S.A.S. — sitio corporativo (revelco.com.co)

Página corporativa de Revelco S.A.S. (Villavicencio, Meta): construcción e infraestructura, ingeniería y obras civiles, materiales pétreos (gravas y arenas con título minero) y gestión de proyectos. Incluye administrador de contenidos, formularios de contacto y de cotización de materiales, páginas de proyecto con galería y SEO técnico.

Dirección visual: «Propuesta 2 · Industrial / Arquitectónica». Antracita, blanco, rojo corporativo y el gris del logotipo; Montserrat para títulos y Roboto para textos. El logotipo (círculos negros con anillo gris unidos por un enlace rojo, desde el 6-dic-2026) se usa sin modificar; los archivos maestros están en `public/assets/img/brand/`.

## Diagnóstico de partida

- El repositorio no tenía una versión del sitio de revelco.com.co; en el servidor solo estaba la página por defecto de Plesk.
- Los demás sitios del grupo (Chelart, SumaRitmo, portal, Revelco Digital) usan PHP en Plesk (Windows/IIS). Se mantiene la misma tecnología.
- No se necesita base de datos: el contenido es pequeño y se guarda en un archivo JSON, con copia de seguridad en cada cambio. Esto simplifica la instalación y los respaldos.

## Estructura

| Ruta | Qué es |
|---|---|
| `public/` | Raíz web (Document root en Plesk) |
| `public/index.php` | Portada: Inicio, Empresa, Servicios, Proyectos, Materiales, Contacto |
| `public/proyecto.php` | Página de cada proyecto (`/proyectos/{nombre}`), con galería |
| `public/admin/` | Administrador de contenidos (usuario y contraseña) |
| `public/api/contacto.php` | Recibe los formularios de contacto y cotización |
| `public/sitemap.php` | Mapa del sitio dinámico, servido como `/sitemap.xml` |
| `public/uploads/` | Fotos subidas desde el administrador (convertidas a WebP) |
| `app/` | Núcleo PHP compartido (fuera de la raíz web) |
| `content/sitio.json` | Todo el contenido editable |
| `storage/` | Solicitudes recibidas y copias de seguridad del contenido |
| `config/` | Configuración privada (`revelco-sas-secrets.php`, no va a Git) |

## Administrador de contenidos

En `https://revelco.com.co/admin/` se edita, sin tocar código:

- **Empresa:** razón social, NIT, dirección, quiénes somos, trayectoria, filosofía, misión, visión, valores y capacidad técnica. Los campos vacíos no se muestran en el sitio.
- **Contacto:** teléfono, WhatsApp, correo y horario. Los botones de WhatsApp, llamada y correo aparecen solo cuando el dato existe.
- **Imágenes:** portada, empresa, materiales e imagen para redes sociales. Mientras no haya foto, el sitio muestra una ilustración técnica.
- **Servicios:** textos, beneficios y fotografía de las cuatro líneas de negocio.
- **Proyectos:** crear, editar, publicar u ocultar y eliminar; nombre, ubicación, tipo, estado, cliente, año, descripción y galería de hasta 30 fotos con portada.
- **Materiales:** presentación, materiales con descripción y aplicaciones.
- **Solicitudes:** mensajes y cotizaciones recibidos, con descarga en CSV.

## Ver en local

Requiere PHP 8.2 o superior, con las extensiones gd y fileinfo. Desde la raíz del repositorio:

```bash
php -S 127.0.0.1:8120 -t revelco-sas/public revelco-sas/dev/router.php
```

Abra http://127.0.0.1:8120. El enrutador `dev/router.php` imita las reglas del servidor (`/proyectos/...` y `/sitemap.xml`). En el servidor real no se usa.

Para entrar a `/admin/` en local, cree `revelco-sas/config/revelco-sas-secrets.php` a partir del ejemplo, con `ADMIN_USER`, `ADMIN_PASSWORD_HASH` y `SITE_URL` en `http://127.0.0.1:8120`. En local el correo no sale, pero las solicitudes se guardan y se ven en el administrador.

## Fotografías

Las fotos del sitio están en `public/assets/img/fotos/<ancho>/<nombre>.webp`. Son las variantes WebP de `PHOTO_STUDIO/RESPONSIVE`, en anchos de 480 a 1870 px. `manifest.json` lista los anchos de cada foto. El sitio arma `srcset` y `sizes` a partir de ese archivo, y el navegador descarga solo la variante que necesita según el espacio y la pantalla. En el contenido, una foto se indica como `fotos:nombre`. Las fotos que se suben desde el administrador se guardan en `public/uploads/` en una sola versión de hasta 2000 px. Cada foto aparece una sola vez en el sitio.

## Publicar en Plesk (revelco.com.co)

1. En el File Manager, dentro de la carpeta del dominio, suba y descomprima `revelco-sas.zip`. Deben quedar `public`, `app`, `content`, `config` y `storage` lado a lado.
2. **Hosting Settings → Document root:** `revelco-sas\public` (relativo a la carpeta que Plesk muestra).
3. En `config/`, copie `revelco-sas-secrets.example.php` como `revelco-sas-secrets.php` y complete:
   - `NOTIFY_EMAIL`: buzón que recibe las solicitudes.
   - `MAIL_FROM`: remitente autorizado del dominio.
   - `ADMIN_USER` y `ADMIN_PASSWORD_HASH`. El hash se genera con `php -r "echo password_hash('SU-CLAVE', PASSWORD_DEFAULT);"`, o pidiéndolo a soporte.
   - Opcionales: `GA_MEASUREMENT_ID` (Google Analytics 4) y `GSC_VERIFICATION` (Search Console).
4. Dé permiso de escritura al usuario del sitio sobre `content/`, `storage/` y `public/uploads/`. En Plesk: File Manager → cambiar permisos.
5. Active PHP 8.2 o superior (con las extensiones GD y fileinfo) y HTTPS con Let's Encrypt.
6. Entre a `/admin/`, complete Contacto y suba las fotografías reales.
7. En Google Search Console, agregue la propiedad y envíe `https://revelco.com.co/sitemap.xml`.

## Pendiente de información real

Teléfono, WhatsApp, correo, dirección, NIT, misión, visión y trayectoria; portafolio completo de materiales (hoy: arena y grava); proyectos con fotografías; fotos de obra, planta y maquinaria propias.
