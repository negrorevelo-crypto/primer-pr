# Capítulo 10 · Plan de negocios y modelo financiero

> Vértigo Studios · Estudio de prefactibilidad · Borrador 1 (17-dic-2026) · Tasa 1 USD = 3.507 COP.
> **Modelo completo:** `estudio/vertigo-modelo-financiero.xlsx` (36 meses, 3 escenarios × 3 casos, todo con fórmulas). Los supuestos están en la hoja «Supuestos», con su fuente y su estado; **todos son HIPÓTESIS** hasta validarlos con el piloto y con productoras colombianas. Se regenera con `python3 estudio/generar_modelo.py`.

## En una frase
Con los supuestos de hoy, **solo la productora por encargo (escenario 1) se sostiene en el caso base**: necesita unos **USD 38.000 (≈ COP 134 M)** de capital, da EBITDA positivo desde el mes 13 y recupera la inversión hacia el mes 34. El negocio entero depende de **una sola cifra: cuánto pagan por serie frente a lo que cuesta producirla**. Las series propias y la app solo tienen sentido cuando esa diferencia esté probada.

## 10.1 Los tres escenarios

| | E1 · Productora independiente | E2 · Productora y distribuidora | E3 · Plataforma propia |
|---|---|---|---|
| **Propuesta de valor** | Series verticales en español (y luego inglés y portugués) a una fracción del costo, gracias a la IA | E1 + historias propias que se prueban en redes y se licencian por idioma | E2 + app propia de microdramas latinos |
| **Clientes** | Apps (DramaBox, ReelShort, My Drama, NetShort, ViX Micro, Idilio TV) y productoras que les venden | Los de E1 + público en YouTube/Facebook/Reels + apps que compran licencias por idioma | Público final (suscripción y monedas) |
| **Ingresos** | Precio por serie | + redes + licencias | + app (monedas, suscripción) |
| **Costos principales** | Producción por serie (IA), equipo de 2 personas, creativos a riesgo | + producción de series propias, doblaje, marketing | + desarrollo de la app, publicidad para usuarios, comisiones del 18 % |
| **Equipo interno** | 2 (productor-comercial y director creativo-IA) | 3 (+ marketing y comunidad) | 4 (+ producto/app) |
| **Estrategia comercial** | Paquete de propuesta + 2 pilotos; contacto directo con apps y con productoras colombianas | + publicar series propias y medir retención | + comprar usuarios en Meta y TikTok |
| **Riesgo principal** | Precio por serie bajo o pocos pedidos | Series propias que no se licencian | Publicidad que no se recupera |

## 10.2 Supuestos clave (caso base)

| Supuesto | Conservador | Base | Optimista |
|---|---|---|---|
| Precio por serie de 60 episodios | USD 15.000 | **USD 22.000** | USD 35.000 |
| Costo de producción por serie (IA) | USD 15.200 | **USD 12.000** | USD 9.000 |
| Series por encargo al mes (año 1 / 2 / 3) | 0,25 / 0,5 / 0,75 | **0,4 / 0,75 / 1,0** | 0,6 / 1,0 / 1,5 |
| Primera serie entregada | mes 6 | **mes 4** | mes 3 |
| Creativos a riesgo | 5 % del ingreso | 5 % | 5 % |
| Equipo interno E1 | COP 12 M/mes (2 personas) | igual | igual |
| Series propias al año (E2 / E3) | 2 / 6 | **4 / 12** | 6 / 18 |
| Licencias por idioma por serie propia × precio | 0,5 × USD 5.000 | **1 × USD 8.000** | 2 × USD 15.000 |
| App (E3): publicidad mensual × retorno | USD 15.000 × 0,9 | **USD 20.000 × 1,15** | USD 30.000 × 1,4 |

Fuentes y explicación de cada uno: hoja «Supuestos» del modelo y capítulos 3, 6, 8 y 9.

## 10.3 Resultados (36 meses)

| | E1 Cons. | **E1 Base** | E1 Opt. | E2 Cons. | E2 Base | E2 Opt. | E3 Cons. | E3 Base | E3 Opt. |
|---|---|---|---|---|---|---|---|---|---|
| Inversión inicial (USD) | 13.000 | **11.000** | 9.000 | 15.000 | 13.000 | 11.000 | 95.000 | 73.000 | 61.000 |
| **Capital necesario** (USD) | 206.558 | **38.175** | 18.869 | 354.284 | 95.802 | 25.635 | 882.675 | 352.051 | 81.968 |
| Capital necesario (COP M) | 724 | **134** | 66 | 1.242 | 336 | 90 | 3.096 | 1.235 | 287 |
| Ingresos año 3 (USD) | 135.000 | **264.000** | 630.000 | 144.700 | 326.600 | 937.200 | 333.150 | 773.700 | 2.246.400 |
| EBITDA año 1 (USD) | −60.878 | **−27.175** | 86.285 | −100.759 | −66.879 | 141.367 | −170.148 | −140.294 | 289.284 |
| EBITDA año 2 (USD) | −64.915 | **20.885** | 231.785 | −118.978 | −15.923 | 374.307 | −312.234 | −112.092 | 781.440 |
| EBITDA año 3 (USD) | −67.765 | **47.585** | 377.285 | −119.548 | 24.457 | 574.527 | −305.292 | −26.640 | 1.161.948 |
| Margen EBITDA año 3 | −50 % | **18 %** | 60 % | −83 % | 7 % | 61 % | −92 % | −3 % | 52 % |
| Caja acumulada mes 36 (USD) | −206.558 | **6.330** | 439.526 | −354.284 | −79.905 | 692.509 | −882.675 | −352.036 | 1.382.897 |
| Primer mes con EBITDA positivo | nunca | **13** | 3 | nunca | 25 | 3 | nunca | 36 | 3 |
| Mes en que se recupera la inversión | nunca | **34** | 6 | nunca | > 36 | 6 | nunca | > 36 | 8 |

«Capital necesario» = lo máximo que hay que poner (inversión + pérdidas de los primeros meses). Todo en USD salvo la fila en COP; las cifras salen del modelo (redondeadas).

## 10.4 Lo que dicen los números

1. **El conservador pierde en los tres escenarios** porque supone que la serie se vende a USD 15.000 y cuesta USD 15.200: **sin margen por serie no hay negocio**, por barato que sea el equipo. Es la primera cifra a validar.
2. **Punto de equilibrio de E1:** con costos fijos de ≈ USD 4.900/mes, una serie al mes de costo USD 12.000 necesita venderse por al menos **≈ USD 17.800**. Por debajo de eso se pierde aunque haya pedidos. Cálculo: (12.000 + 4.900) ÷ 0,95.
3. **El optimista es muy bueno pero frágil:** supone USD 35.000 por serie y USD 9.000 de costo (margen de casi 4 a 1). Es posible con IA si las apps pagan precios cercanos a los de EE. UU., pero no hay evidencia todavía.
4. **Las series propias (E2) restan en el caso base:** cada una cuesta USD 12.000 y recupera ≈ USD 6.500 en una licencia más lo poco que dan las redes. Solo convienen si se **prevenden** (licencia firmada antes de producir) o si una serie demuestra audiencia en redes.
5. **La app propia (E3) pierde salvo en el optimista** y pide hasta USD 0,9 M en el conservador: confirma el capítulo 8 (la publicidad se come el ingreso). No se recomienda en los primeros 3 años.

## 10.5 Recomendación del capítulo
- **Arrancar con E1**, con un capital de **USD 40.000–50.000 (COP 140–175 M)** para cubrir el caso base con margen.
- **Antes de invertir:** cerrar 1 pedido real (o una carta de intención) que confirme precio por serie ≥ USD 18.000, y medir el costo real con un piloto de 10 episodios.
- **Pasar a E2 de forma gradual:** solo series propias con licencia prevendida o con buena respuesta en redes.
- **E3 (app):** descartado por ahora; revisar en el año 3 si una serie propia tiene audiencia fiel y hay socios con capital.

## Pendientes de este capítulo
- Reemplazar las hipótesis de precio y costo por datos reales (entrevistas y piloto).
- Agregar cobro anticipado (50 % al firmar) que reduciría el capital necesario.
- Sensibilidad de precio por serie y número de pedidos (tabla de dos entradas) cuando haya datos.
