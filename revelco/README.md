# Revelco Digital — sitio de la división digital (digital.revelco.com.co)

Página pública de Revelco como estudio que diseña y construye páginas web y aplicaciones. Bilingüe: inglés por defecto (clientes en EE. UU.) y español automático si el navegador está en español, con selector EN / ES. Dirección visual: un juego de planos técnicos (fondo azul de plano, líneas que se dibujan solas, «redline» rojo del arquitecto para marcas y botones).

## Estructura

| Ruta | Qué es |
|---|---|
| `public/index.html` | La página (textos en inglés en el HTML) |
| `public/assets/js/i18n.js` | Textos en español y detección del idioma |
| `public/assets/js/site.js` | Animaciones de trazo, carrusel del plano principal, idioma y formulario |
| `public/assets/css/site.css` | Estilos |
| `public/api/brief.php` | Recibe el formulario «Start your project» y lo envía por correo |
| `config/revelco-secrets.example.php` | Correo de destino y remitente (copiar como `revelco-secrets.php`, fuera de `public/`) |

## Ver en local

```bash
php -S 127.0.0.1:8110 -t revelco/public
```

Abrir http://127.0.0.1:8110 (añadir `?lang=es` para forzar español). En local el correo no sale, así que el formulario muestra el mensaje de error; en Plesk usa el correo del hosting.

## Publicar en Plesk

1. Raíz de documentos del dominio → carpeta `public`.
2. Subir `config/` al mismo nivel que `public/` y crear `config/revelco-secrets.php` desde el ejemplo.
3. PHP 8.2+ y HTTPS activos. Probar el formulario una vez.

## Imágenes

Las capturas de `public/assets/img/work/` se tomaron del código real de este repositorio (Chelart, SumaRitmo, calibrador y portal). Pendientes:

- **Charlie & Co** y **Tinto o Miedo**: 1 captura de escritorio (1600×1000) y 1 de celular (600×1300) de cada uno, más una línea de qué es, para quién y dónde.
- **Portal de corredores**: una captura del simulador en plena rueda (ahora se muestran el calibrador y el inicio de sesión).
- **Chelart en el dominio final** (`chelart.com`) cuando esté en línea, para que la captura muestre la versión publicada.
- **Imagen para redes** `public/assets/img/og-revelco.jpg` (1200×630) para cuando se comparta el enlace.
