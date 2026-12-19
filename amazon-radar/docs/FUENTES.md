# Fuentes de datos de Amazon: qué se investigó y qué se eligió

Investigado el 19-dic-2026. Las condiciones de Amazon cambian: revisa las fuentes oficiales antes de decidir algo con dinero de por medio.

## Resumen en una frase

**No hay una fuente automática que sea gratuita, permitida y estable** para traer productos populares de Amazon. Por eso el radar usa **entrada manual rápida**: tú ves el producto en Amazon y lo pasas al radar pegando enlaces, filas de una hoja o un CSV. El radar lee el ASIN del enlace **sin visitar la página** y guarda cada dato con su fuente y su fecha.

## Comparación

| Fuente | Tipo | Qué entrega | ¿Gratis? | ¿Se puede automatizar? | Requisitos y límites | Mercados |
|---|---|---|---|---|---|---|
| **Product Advertising API 5.0 (PA‑API)** | Oficial | Título, ASIN, precio, imagen, categoría, puesto de ventas (BSR) de la ficha | Era gratis | Ya no: retirada | Amazon la dejó obsoleta el 30-abr-2026 y la apagó en mayo de 2026 (responde 403). | Todos los de Afiliados |
| **Creators API** (la que reemplaza a PA‑API) | Oficial | Datos de producto para afiliados (precio, imagen, título…) | Sin costo directo | Sí, pero solo con cuenta que vende | Exige cuenta de Afiliados **aprobada** y, según fuentes de terceros, **10 ventas calificadas en los últimos 30 días**. Si bajas de ahí, deja de responder. No sirve para empezar. | Los de Afiliados |
| **Páginas públicas** (Más vendidos, Productos del momento, Novedades, Más deseados) | Oficial, de consulta humana | Puesto, título, precio, valoración, número de valoraciones, imagen | Sí, mirándolas | **No.** Las Condiciones de Uso de Amazon prohíben «minería de datos, robots o herramientas similares de recolección y extracción». | Uso personal en el navegador | Cada mercado tiene sus listas |
| **SiteStripe** (barra de Afiliados en amazon.com) | Oficial | Enlace de afiliado de texto del producto que estás viendo | Sí | No (es manual) | Requiere cuenta de Afiliados. Las imágenes y precios ya no se ofrecen para pegar. | Los de Afiliados |
| **Keepa** | Externa, de pago | Historial de precios y de puesto, listas de más vendidos | La extensión tiene parte gratis; la **API es de pago** (desde unos 49 €/mes) | Sí | Pago mensual, tokens que caducan | Varios |
| **Bright Data, Rainforest, Apify, ScraperAPI, Oxylabs…** | Externas, basadas en extracción | Listas de más vendidos, precios, valoraciones | Muestras gratis limitadas; luego de pago (Bright Data: muestra de 1.000 filas gratis; conjuntos completos con pedido mínimo de 250 USD) | Sí | Pago por registro o por crédito; la extracción la hace el tercero | Varios |
| **Conjuntos abiertos** (Kaggle y similares) | Externa | Capturas antiguas de productos o reseñas | Sí | Descarga única | Estáticos y viejos: no sirven para saber qué se vende **ahora**. Revisar la licencia de cada uno. | Pocos |
| **Selling Partner API** | Oficial | Catálogo y datos **de tus propios productos** como vendedor | Requiere cuenta de vendedor (de pago) | Sí | No es para afiliados ni da listas de populares | Los de vendedor |

### Qué es dato observado, qué es estimación y qué no existe

- **Observado** (lo ves en Amazon): puesto en una lista, título, precio en ese momento, valoración, número de valoraciones y el indicador «Más de X comprados el mes pasado» que muestra Amazon en algunas fichas (es un dato **aproximado y redondeado** por Amazon).
- **Estimado** (lo calculan terceros, no Amazon): «ventas mensuales» de herramientas como Jungle Scout o Helium 10. El radar **no** guarda estimaciones porque no hay una fuente gratuita y verificable.
- **No disponible**: unidades vendidas reales, búsquedas, márgenes y comisiones. Amazon no los publica. El radar los muestra como «No disponible» y nunca los inventa.
- **El puesto no son ventas.** El puesto #3 en «Más vendidos · Cocina» es una posición relativa dentro de esa lista y ese momento. El radar nunca lo convierte en unidades.

## Lo que se eligió y por qué

1. **Pegar enlaces o ASIN** (lo más rápido desde el celular): el radar saca el mercado y el ASIN **del texto del enlace**, sin visitar Amazon. En la vista previa escribes el título, la categoría y el puesto.
2. **Pegar filas de una hoja** (Google Sheets o Excel): para quien ya lleva un registro con puesto, precio y valoración.
3. **CSV con plantilla descargable**: lo mismo para lotes grandes (hasta 500 filas y 2 MB).
4. **Alta manual** de un producto con todos sus campos.

Las cuatro pasan por la misma **validación y vista previa**: errores por fila, avisos, detección de duplicados (mismo mercado + ASIN = captura nueva del mismo producto; misma fila dos veces en el lote = repetida) y edición de título, categoría y puesto antes de guardar.

**Qué es manual y por qué:** buscar los productos en Amazon y copiar sus datos. No hay una vía automática gratis y permitida (ver la tabla). El radar no rastrea páginas ni elude bloqueos, cuotas o CAPTCHA, y no presenta nada de esto como una integración oficial.

**Integración futura posible:** cuando la cuenta de Afiliados tenga las ventas que exige la Creators API, se puede añadir como fuente automática (precio e imagen actualizados). Queda pendiente y **no está declarada como funcionando**.

## Afiliación: qué hace falta para ganar comisión

- Cuenta en el **programa de Afiliados de Amazon** de cada mercado (amazon.com, amazon.es, amazon.com.mx… son cuentas separadas), con su identificador (*Tracking ID* o *Store ID*, por ejemplo `minombre-20`).
- La cuenta queda en revisión hasta lograr las **ventas calificadas** que pide el programa en los primeros 180 días; si no, la cierran.
- En cada publicación hay que **avisar** que el enlace es de afiliado.
- **Precios y estrellas:** las normas de enlaces solo permiten mostrar precios si vienen de la API de Amazon (actualizados), o en un formato comparativo con condiciones. Por eso la **página pública del radar no muestra precios ni valoraciones**, solo tu texto, tus imágenes y el enlace.
- El radar **no genera identificadores ni simula comisiones**. Arma el enlace como `https://www.amazon.com/dp/ASIN?tag=tu-identificador`, sin otros parámetros, o usa **tal cual** el enlace que copiaste de SiteStripe (`amzn.to/…`).
- Mientras no haya identificador, el estado se muestra como **«Afiliación pendiente»** y todo lo demás funciona.

## Fuentes consultadas

- Amazon: [Associates Program Operating Agreement](https://affiliate-program.amazon.com/help/operating/agreement), [Linking Requirements](https://affiliate-program.amazon.com/gp/associates/help/operating/linking/), [Program Policies](https://affiliate-program.amazon.com/help/operating/policies), [SiteStripe](https://affiliate-program.amazon.com/help/stripe.html) y las Condiciones de Uso (amazon.com/conditionsofuse, cláusula de licencia y acceso).
- Retiro de PA‑API y Creators API (fuentes de terceros, coinciden en fechas y requisitos): [dev.to](https://dev.to/th3nate/amazon-pa-api-v5-is-shutting-down-april-30-2026-here-is-what-changes-at-the-auth-layer-22ek), [Freshstore](https://blog.freshstore.com/amazon-creators-api-pa-api-retirement/), [Velantio](https://velantio.com/blog/how-to-get-amazon-creators-api-access), [lobstr.io](https://www.lobstr.io/blog/amazon-product-api).
- Keepa: [RevenueGeeks, precios de la API](https://revenuegeeks.com/software/keepa/api).
- Bright Data: [conjunto Best Sellers](https://brightdata.com/products/datasets/amazon/best-sellers).
- Sobre la cláusula de extracción: [ConductAtlas](https://conductatlas.com/platform/amazon/amazon-conditions-of-use/license-and-access-restrictions/).

Algunas cifras (las 10 ventas de la Creators API, los precios de Keepa) vienen de sitios de terceros y no de Amazon: confírmalas en Associates Central o en el sitio del proveedor.
