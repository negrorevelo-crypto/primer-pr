# Idiomas del Radar (español e inglés, abierto a más)

Sigue la sección 13 del *Manual de imagen corporativa de Revelco Digital* («Diseño multilingüe: español e inglés»).

## Qué ve la persona
- **Selector por nombre**, nunca con banderas: «Español» · «English». Dentro de la app es un menú arriba a la derecha (globo, «ES» o «EN», y la lista con los nombres), arriba en la pantalla de entrada y arriba a la derecha en la página pública.
- **Cambiar de idioma no la saca de donde está:** conserva la página, los filtros y lo que haya escrito sin guardar.
- **La preferencia se recuerda:** en la cuenta (columna `users.locale`) y, para quien no ha entrado, en una cookie (`radar_lang`, 1 año).
- **Idioma inicial: español de Colombia (es-CO).** Es una decisión del producto (`default_locale` en `config.php`); no se adivina por el país ni por la IP.

## Qué no se traduce
- ASIN, BSR, Tracking ID, Store ID ni los identificadores de afiliado.
- Títulos, categorías, notas y fuentes de los productos: quedan como vinieron de Amazon o como los escribió el creador.
- La moneda nunca se convierte por el idioma, y el mercado (amazon.com, amazon.es…) no depende del idioma de la interfaz.

## Qué cambia con la región (no solo el idioma)
Fechas (`5 dic 2026` / `Dec 5, 2026`), horas (`3:30 p. m.` / `3:30 PM`) y números (`12.345,5` / `12,345.5`). Están en las claves `fmt.*` de cada idioma.

## Página pública
- Una dirección estable por idioma: `index.php?r=perfil&u=nombre` (español) y `…&lang=en-US` (inglés). Nunca cambia de contenido según quién la abra.
- Cada versión declara su idioma, su canónica y las alternativas `hreflang` (es-CO, en-US y x-default), con título y descripción traducidos.
- En «Mi perfil» aparecen las dos direcciones para copiarlas (la de español para la biografía en español, la de inglés para público en inglés).

## Cómo está hecho
- Textos en `app/lang/<idioma>/*.php`, con claves estables (`radar.empty_title`, `imp.bad_asin`…). Cada archivo devuelve `clave => texto`.
- Variables por parámetro, nunca pegando pedazos: `t('imp.bad_asin', ['value' => $x])` con el texto «El ASIN «{value}» no es válido».
- Plurales con reglas: `'label.captures' => ['one' => '{n} capture', 'other' => '{n} captures']` y `tn('label.captures', $n)`.
- Funciones en `app/lib/i18n.php`: `t()`, `tn()`, `t_html()` (para textos con enlaces, sin perder el escape), `locale()`, `fecha()` y `numero()` en `http.php`.
- Textos del navegador (avisos al guardar, copiar…): van en `partials/js-strings.php`, sin código en línea.
- Si falta un texto en un idioma, se muestra el de español y queda un aviso en el registro; nunca se ve una clave técnica.

## Agregar portugués (u otro idioma)
1. Copia la carpeta `app/lang/en-US` como `app/lang/pt-BR`.
2. Traduce los textos (las claves no se tocan). En `00-base.php` cambia `meta.name` por «Português» y los formatos `fmt.*` (meses, separadores, orden de la fecha).
3. En `config/config.php`, agrega `'pt-BR'` a `'locales'`.
4. Corre `php tests/unit.php`: revisa que el idioma nuevo tenga **todas** las claves, las mismas variables `{…}` y los plurales completos.
5. Revisa las pantallas en el idioma nuevo, en computador y celular, antes de publicar (el manual lo pide).
