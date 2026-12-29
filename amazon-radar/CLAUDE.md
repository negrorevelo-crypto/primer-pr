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
- Panel de control (desde el 21-dic-2026, según la imagen de referencia del usuario): barra lateral azul marino con el ítem activo en azul, barra superior con idioma y cuenta, tarjetas blancas de radio 14 px, cuatro indicadores con fondo pastel propio, sello DEMO magenta. Tipo Inter (alternativa de marca del manual de Revelco), alojado en `public/assets/fonts`.
- La página de inicio es el **Panel de control** (`r=panel`): indicadores, evolución del puesto de un producto, productos por mercado y últimas capturas. Solo cifras reales: nada de variaciones que no salgan de dos capturas comparables. «Mis productos» (`r=radar`) es la cuadrícula con filtros, guardados y demo.
- Menú por etapas (29-dic-2026): Panel → 1 Encontrar (Capturar productos, Mis productos) → 2 Elegir (Guardados, Comparar) → 3 Recomendar (Publicaciones, Mi página pública) → Tu cuenta → Ayuda. Cada ítem lleva una línea de para qué sirve. Se define una sola vez en `app/lib/menu.php` (lo usan el menú y el «Mapa del radar» de la ayuda).
- La política de seguridad del sitio (CSP) prohíbe estilos en línea (`style="…"`): las gráficas se dibujan en SVG desde el servidor.
- Dirección en `.impeccable/surfaces/amazon-radar.md`; sistema en la sección del proyecto en `DESIGN.md`. Usar las skills instaladas (ver `PROMPT.md`).

## Idiomas y créditos
- Español (es-CO, inicial) e inglés (en-US); textos en `app/lang/<idioma>/` con claves estables, nunca texto fijo en vistas ni mensajes. Reglas y cómo sumar portugués: `docs/IDIOMAS.md` (manual de imagen de Revelco Digital, sección 13).
- Cada texto nuevo va en **todos** los idiomas; `tests/unit.php` falla si falta una clave. No se traducen ASIN, BSR, Tracking ID, Store ID ni los datos de producto; la moneda no se convierte.
- Crédito discreto con el logo (`public/assets/revelco-digital*.png`): «Un producto de Revelco Digital» al pie del menú y «Desarrollado por» en la entrada y la página pública. La marca Revelco va solo en ese crédito.

## Pruebas y entrega
- Lista fija: `php tests/unit.php` (también con MySQL) y `node tests/e2e.cjs` (ver `docs/PRUEBAS.md`).
- Zip: `python3 herramientas/armar-zip.py` → `entregas/amazon-radar-AAAAMMDD.zip` con rutas desde la carpeta del dominio (`public/…`, `app/…`). El hook `revisar-zip.py` lo revisa.
- Antes de entregar un cambio visual, capturas de computador y celular.
