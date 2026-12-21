# Radar Amazon · ficha del proyecto

Radar de oportunidades de productos virales en Amazon para creadores: importar productos (con fuente y fecha), revisarlos, guardarlos, compararlos, preparar publicaciones y una página pública de recomendaciones con enlaces de afiliado cuando existan. Empezó el 19-dic-2026; el encargo completo está en `PROMPT.md`.

## Técnica
- PHP 8.1+ sin framework, MySQL/MariaDB en Plesk (SQLite solo para pruebas locales). Entrada única `public/index.php?r=<ruta>`; rutas en `app/routes.php`, lógica en `app/lib/`, vistas en `app/views/`.
- Migraciones en `database/migrations/{mysql,sqlite}/` (mismo esquema en los dos dialectos); se aplican desde `index.php?r=instalar`.
- Claves en `config/config.php` (no va a Git; plantilla `config.example.php`). Datos privados en `storage/` (fuera de `public`).
- Sitio: **amazon.revelco.com.co**, Document root `amazon.revelco.com.co/public`. Guía: `docs/PLESK.md`.

## Reglas del producto (no romper)
- Nunca inventar ventas, precios, valoraciones ni comisiones. Si falta, se muestra «Sin dato». El puesto es relativo, no unidades.
- Demo siempre con `is_demo`, sello DEMO y pestaña aparte; nunca se mezcla con capturas reales ni sale en el perfil público.
- El cambio de puesto solo se calcula entre capturas reales del mismo tipo y lista.
- No rastrear páginas de Amazon (sus Condiciones de Uso lo prohíben). El ASIN se lee del texto del enlace. Ver `docs/FUENTES.md`.
- Página pública sin precios ni estrellas (normas de Afiliados). Enlaces de afiliado: `?tag=` del usuario o su enlace de SiteStripe tal cual.

## Diseño
- Mundo «etiqueta de envío»: etiqueta térmica blanca y tinta negra, barra kraft, fondo gris bodega, sello DEMO magenta, Archivo / Archivo Narrow (alojadas en `public/assets/fonts`). Código de barras Code 128 real del ASIN.
- Dirección en `.impeccable/surfaces/amazon-radar.md`; sistema en la sección del proyecto en `DESIGN.md`. Usar las skills instaladas (ver `PROMPT.md`).

## Idiomas y créditos
- Español (es-CO, inicial) e inglés (en-US); textos en `app/lang/<idioma>/` con claves estables, nunca texto fijo en vistas ni mensajes. Reglas y cómo sumar portugués: `docs/IDIOMAS.md` (manual de imagen de Revelco Digital, sección 13).
- Cada texto nuevo va en **todos** los idiomas; `tests/unit.php` falla si falta una clave. No se traducen ASIN, BSR, Tracking ID, Store ID ni los datos de producto; la moneda no se convierte.
- Crédito discreto «Desarrollado por Revelco Digital» con el logo (`public/assets/revelco-digital*.png`) al pie del menú, de la entrada y de la página pública. La marca Revelco va solo en ese crédito: el radar conserva su propio mundo y su tipo Archivo.

## Pruebas y entrega
- Lista fija: `php tests/unit.php` (también con MySQL) y `node tests/e2e.cjs` (ver `docs/PRUEBAS.md`).
- Zip: `python3 herramientas/armar-zip.py` → `entregas/amazon-radar-AAAAMMDD.zip` con rutas desde la carpeta del dominio (`public/…`, `app/…`). El hook `revisar-zip.py` lo revisa.
- Antes de entregar un cambio visual, capturas de computador y celular.
