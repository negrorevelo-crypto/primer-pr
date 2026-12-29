# Cómo usar el Radar

Guía para encontrar productos, revisarlos, guardarlos y preparar recomendaciones.

## 0. Panel de control (la primera pantalla)

Al entrar ves el **Panel de control**:
- **Cuatro cifras:** productos registrados, capturas totales, cuántos **subieron de puesto** (comparando las dos últimas capturas reales de la misma lista) y cuántos guardaste. «+N esta semana» cuenta solo lo que importaste en los últimos 7 días.
- **Evolución del puesto** de un producto que tenga al menos dos capturas de la misma lista; puedes elegir cuál. Más arriba es mejor puesto.
- **Productos por mercado** (amazon.com, amazon.es…).
- **Últimas capturas**, con búsqueda, filtros y el botón **Capturar producto**.

Nada de esto incluye la muestra demo, y nada se estima: si una cifra no se puede calcular, no aparece.

## 1. Encontrar productos (en Amazon)

El radar no busca solo: tú decides qué entra. Las mejores pistas, gratis y a la vista en Amazon:

- **Más vendidos** (Best Sellers): los más comprados de cada categoría, se actualiza cada hora.
- **Productos del momento** (Movers & Shakers): los que más subieron en el último día. Son los más «virales».
- **Novedades más vendidas** (New Releases) y **Más deseados** (Most Wished For).
- En la ficha de un producto: su **ranking de ventas** (BSR) en la sección de detalles y, a veces, el aviso «Más de X comprados el mes pasado».

Abre la lista en tu celular o computador y copia el enlace de cada producto que te interese.

## 2. Pasarlos al radar (menú «Capturar productos»)

| Forma | Cuándo usarla |
|---|---|
| **Pegar enlaces** | Lo más rápido. Pega uno o varios enlaces (uno por línea). Elige la fecha en que los viste y escribe la fuente, por ejemplo «Más vendidos · Cocina». |
| **Pegar filas de una hoja** | Si anotas en Google Sheets o Excel. Copia las filas **con el encabezado** de la plantilla. |
| **Subir CSV** | Para muchos productos. Descarga la plantilla, llénala y guárdala como «CSV UTF-8». |
| **Uno a mano** | Para un producto con todos sus datos: puesto, precio, valoración… |

Siempre verás una **vista previa** antes de guardar:

- **Nuevo**: entra al radar.
- **Ya está: se añade una captura**: el producto ya existía (mismo mercado y ASIN). Se guarda lo nuevo como otra captura con su fecha.
- **Repetida en este lote**: la misma fila dos veces; se guarda una sola.
- **Con errores**: no se guarda; el mensaje dice qué corregir (por ejemplo, un enlace corto `amzn.to` no trae el ASIN).

En la vista previa puedes completar el título, la categoría y el puesto. Si un dato no lo tienes, **déjalo vacío**: el radar lo mostrará como «Sin dato» y nunca lo inventa.

## 3. Revisar (menú «Mis productos»)

Cada producto es una **etiqueta** con:

- **Mercado** (amazon.com, amazon.es…) y **puesto** en la lista. El puesto es una posición relativa, **no** unidades vendidas.
- La lista y su categoría, y si el puesto **subió o bajó** desde una captura anterior (solo aparece si hay dos capturas reales del mismo tipo de lista).
- Precio, valoración y número de valoraciones **tal como se vieron ese día**.
- El **código de barras** del ASIN (se puede leer con un lector), la **fuente** y la **fecha** en que se vio.

Usa **Filtros** para buscar por título o ASIN y para ver por mercado, categoría, tipo de ranking, fuente, puesto máximo o valoración mínima. Al filtrar por puesto o valoración, los productos sin ese dato no aparecen.

La pestaña **Muestra demo** tiene productos inventados para practicar. Llevan el sello **DEMO**, no tienen enlace a Amazon y nunca se mezclan con tus datos reales. Puedes borrarla cuando quieras.

### Corregir o actualizar el precio

- **El precio cambió otro día:** en la ficha del producto toca **«Añadir una captura nueva»**. Llega con el ASIN y el mercado ya puestos; escribe el precio nuevo y la fecha. Así queda el historial.
- **Escribiste mal un dato:** en la ficha toca **«Corregir precio y datos de esta captura»**, o el lápiz de cualquier fila de «Capturas». Cambia precio, moneda, puesto, valoración, fuente o fecha y toca **«Guardar corrección»**. No se crea una captura nueva.

## 4. Guardar y comparar

- Toca **Guardar** en una etiqueta: queda marcada en azul sin recargar la página. Vuelve a tocar para quitarla.
- **Guardados** muestra solo esos productos.
- **Comparar** pone hasta 4 guardados lado a lado, con la fecha de cada dato. Si mezclas reales y demo, el radar te avisa.

## 5. Preparar la publicación

1. En la etiqueta, toca **Publicar** (o «Crear publicación» en la ficha). El borrador queda unido al producto.
2. Escribe el texto, elige el canal (Instagram, TikTok, YouTube…), la fecha y hora, y sube tus fotos (JPG, PNG o WebP).
3. Estados: **Borrador** → **Listo para revisar** → **Publicado**.
4. El radar **no publica por ti**. Copia el texto y el enlace (botón «Copiar enlace»), publica en tu red y luego márcala como «Publicado» y pega el enlace de la publicación.

Consejos que muestra el propio radar: no pongas precios ni estrellas en el texto (cambian y Amazon solo permite mostrarlos con datos actualizados de su API), avisa si el enlace es de afiliado y usa tus propias fotos.

## 6. Tu página pública (menú «Mi perfil»)

- Pon tu nombre, una descripción y tu foto o logo, y la dirección de tu página.
- Marca «Hacer pública mi página». Solo aparecen las publicaciones en estado **Publicado** con «Mostrar en mi perfil público» marcado, y nunca productos demo.
- La página muestra tu texto, tu foto y el botón «Ver en Amazon». No muestra precios ni valoraciones. Si hay enlaces de afiliado, añade el aviso de comisión automáticamente.

## 7. Afiliación (menú «Enlaces de afiliado»)

- Sin identificador, todo funciona y verás «Afiliación pendiente»: los enlaces no generan comisión.
- Cuando tengas cuenta en el programa de Afiliados de un mercado, guarda su identificador (por ejemplo `minombre-20`). Los enlaces de ese mercado se arman como `…/dp/ASIN?tag=minombre-20`.
- También puedes pegar en la ficha de un producto el enlace que te da SiteStripe (`amzn.to/…`); se usa sin cambiarle nada.
- El radar no puede comprobar con Amazon que el identificador es válido: cópialo exacto.

## 8. Ayuda dentro de la app

El menú **Ayuda** tiene esta misma guía paso a paso para el creador afiliado (Instagram y TikTok), con el enlace de su página pública listo para copiar y avisos de lo que le falta (identificador de afiliado, página pública). La versión para imprimir o enviar está en `docs/MANUAL-AFILIADO.md`.

## 9. Idioma

Arriba a la derecha está el selector de idioma (**ES · Español / EN · English**, sin banderas). Cambia toda la interfaz sin sacarte de la página ni borrar lo que escribiste, y el radar lo recuerda en tu cuenta. Los títulos de los productos, la moneda y el mercado no cambian. Tu página pública tiene una dirección en cada idioma (en «Mi perfil»). Detalles: `docs/IDIOMAS.md`.

## 10. Invitar a otros creadores (solo administración)

Menú **Invitaciones** → «Crear código». Comparte el enlace; cada código sirve una vez y vence en los días que elijas.
