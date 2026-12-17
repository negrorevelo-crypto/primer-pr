# Microseries digitales desde Colombia · ficha del proyecto

**Tipo:** idea de negocio (en estudio). Abierto el 17-dic-2026.
**Qué es:** crear desde Colombia una empresa que produzca, distribuya y monetice microseries de ficción (episodios cortos, sobre todo verticales 9:16) para mercados internacionales, con producción tradicional, con IA o con una mezcla de ambas.
**Encargo:** el prompt completo del usuario está en `PROMPT-ESTUDIO.md` (15 capítulos, de mercado a recomendación). No se edita; los cambios al encargo se anotan aquí.

## Qué se va a entregar
Un estudio de prefactibilidad para socios e inversionistas: mercado mundial, competidores (ReelShort, DramaBox, ShortMax, FlexTV, GoodShort, NetShort, My Drama…), redes sociales, formatos, herramientas de IA, idiomas, modelos de negocio, oportunidad desde Colombia, plan de negocios con 3 escenarios (productora, productora-distribuidora, plataforma propia) y modelo financiero en COP y USD, equipo, lanzamiento de 180 días, riesgos y recomendación.

## Ajustes del usuario al encargo (17-dic-2026)
- **Objetivo central: costos de producción bajos.** La mayor parte de la producción se hace con tecnología existente (IA de video, voz, edición automática). La producción tradicional con actores y rodaje es la excepción y se justifica caso por caso.
- **Creativos sin nómina fija:** guionistas, editores y directores creativos se contratan **por historia y a riesgo** (pago por resultados o participación en ingresos) o se reemplazan con IA. El estudio debe comparar estas dos vías y proponer contratos tipo (cesión de derechos, porcentaje, pago mínimo).
- Esto cambia el énfasis de los capítulos 6 (herramientas de IA, ahora el centro), 9 (contratación a riesgo y cesión de derechos), 10 (costos fijos mínimos) y 11 (equipo interno muy pequeño).
- **Nombre:** la empresa no tiene nombre; Claude propuso opciones el 17-dic-2026 (ver «Nombre» abajo).
- **Formato final:** un **documento compartible**, acompañado de piezas **audiovisuales** (el proyecto es de video).

## Reglas del estudio (del encargo)
- Priorizar datos de 2025 y 2026, con enlace y fecha de cada fuente.
- Cada cifra con su estado: **VERIFICADO / ESTIMACIÓN / PROYECCIÓN / HIPÓTESIS**. No inventar estadísticas ni rentabilidad de competidores.
- Valores en USD y COP, indicando la tasa de cambio usada y su fecha.
- Tablas comparativas, gráficos cuando aclaren, resumen ejecutivo y matriz de los tres modelos.
- Lenguaje para tomar decisiones, no académico.

## Forma de trabajar (proyecto nuevo, ver «Para proyectos nuevos» en el `CLAUDE.md` raíz)
- Empezar simple: un solo agente y pocas herramientas.
- Investigar por capítulos y guardar cada uno en `estudio/` (por ejemplo `estudio/02-mercado.md`) antes de pasar al siguiente, para no perder trabajo.
- Las fuentes van en `estudio/fuentes.md` (enlace, fecha de publicación y fecha de consulta).
- Textos importantes (resumen ejecutivo, recomendación): escribir, calificar de 1 a 5 y corregir; parar al llegar a 5 o a las 3 rondas.
- El hook de secretos del repositorio ya aplica. Si más adelante hay sitio web o zips, se agrega la revisión del zip.

## Estado
- 17-dic-2026: carpeta creada y prompt guardado. El estudio todavía no ha empezado.
- 17-dic-2026: borrador 1 de los capítulos 2 (mercado) y 3 (competidores) en `estudio/`, con 39 fuentes en `estudio/fuentes.md`. Las cifras vienen de búsquedas web: falta abrir las fuentes primarias y confirmarlas.
- 17-dic-2026: borrador 1 del capítulo 6 (producción con IA): Sora cerró, Veo pasó a Gemini Omni; temporada de 60 episodios con IA ≈ USD 7.700–15.200 (HIPÓTESIS, confirmar con piloto).
- 17-dic-2026: borrador 1 de los capítulos 8 (modelos de negocio: empezar por producir para terceros + redes como vitrina + licencias por idioma; app propia al final) y 9 (Colombia: IVA exento en exportación de servicios, contratos a riesgo, servicio vs. regalía con EE. UU.).
- 17-dic-2026: borrador 1 del capítulo 10 y modelo financiero `estudio/vertigo-modelo-financiero.xlsx` (generado con `estudio/generar_modelo.py`). Caso base: solo E1 se sostiene (capital ≈ USD 38.000, EBITDA positivo mes 13, recupera mes 34). Precio mínimo por serie ≈ USD 17.800.
- 17-dic-2026: borrador 1 de los capítulos 11 (equipo: 2 internos, COP 12 M/mes; resto por serie o episodio), 12 (lanzamiento de 180 días con 4 decisiones de seguir o parar; ≈ USD 43.000–46.000) y 13 (14 riesgos con manejo).
- 17-dic-2026: borrador 1 de los capítulos 4 (redes: vitrina; YouTube cobra episodios; TikTok no paga en Colombia), 5 (formatos: telenovela en un minuto; géneros para probar) y 7 (idiomas: producir en español y doblar con IA; ≈ USD 1.000–1.800 por idioma).
- 17-dic-2026: el usuario eligió el nombre **Vértigo Studios** y el **tráiler** como pieza audiovisual. El tráiler se genera **al final, cuando el estudio esté listo**, para que lleve cifras verificadas.
- 17-dic-2026: cierre del borrador 1. Capítulo 14 (`estudio/14-conclusiones.md`: las 10 respuestas, condiciones para invertir y hoja de ruta) y resumen ejecutivo (`estudio/00-resumen-ejecutivo.md`), calificados 5/5 tras 2 y 3 rondas. **Documento compartible** en Claude Docs: «Vértigo Studios · Estudio de prefactibilidad de microseries», https://claude.ai/artifact/XAzWLYKtbqoBCUhFAt54cg (resumen, cap. 14, cap. 2–13, fuentes; con gráfico de caja de E1 y diagrama de los 180 días). Los `.md` de `estudio/` son la copia de trabajo; si se corrige algo, corregir en los dos lados.
- 17-dic-2026: propuesta de arranque con un **piloto de los fundadores** (Marcela, Angélica «Gilla» y Carlos Revelo): miniserie de 3 episodios cortos con IA para TikTok, ≈ USD 300–600, 6 semanas, para presentar a productoras. En `estudio/01-piloto-fundadores.md` y en el documento, después del resumen ejecutivo. Falta repartir los roles entre los tres.

## Pendientes
1. Verificar que «Vértigo Studios» esté libre (SIC en Colombia, USPTO en EE. UU., dominio .com y redes).
2. Todo el estudio es borrador 1. Para pasar a factibilidad: confirmar en las fuentes primarias las cifras «por leer» y POR VERIFICAR; entrevistas a productoras colombianas y a 1–2 compradores (precio real por serie); concepto de abogado y contador (ver capítulo 9); piloto de 10 episodios para medir costo.
3. Tráiler generado (17-dic-2026). Si se confirman en la fuente las cifras de Omdia (F1, F11), quitar la palabra «estimaciones» de la escena de cifras; si cambian, corregirlas y volver a generar.

## Nombre: Vértigo Studios (elegido el 17-dic-2026, sin verificar marca ni dominio)
Opciones que se propusieron: Vértigo Studios (elegido: sirve en español, inglés y portugués; evoca el formato vertical y el suspenso) · Cliffhanger Lab · Episodio Cero · Trama Corta · Gancho Studios · Nueve Dieciséis (9:16).

## Tráiler (generado el 17-dic-2026)
- `trailer/generar_trailer.py`: arma un MP4 vertical de unos 36 s (1080x1920, 30 cuadros/s) solo con Python, Pillow, numpy y ffmpeg: textos animados, transiciones de deslizar como en TikTok, barra de episodios arriba y sonido sintetizado (latidos, golpes, barridos). No usa servicios pagos.
- Uso: `python3 trailer/generar_trailer.py <carpeta_fuentes> entregas/vertigo-trailer.mp4`. Las fuentes (Playfair Display Bold Italic y Bebas Neue, de Google Fonts) se descargan a esa carpeta y no van a Git. El MP4 va en `entregas/`.
- **Video:** `entregas/vertigo-trailer.mp4` (42 s, 1080x1920, ≈ 13 MB, no va a Git). Las fuentes tipográficas se guardaron en la carpeta temporal de la sesión; en otra sesión hay que bajarlas otra vez de Google Fonts.
- Guion actual: «Un episodio. Un minuto. Un final que no te deja ir.» → «El mundo ya ve historias en vertical» → **cifras: USD 11.000 millones al año en el mundo y 35,7 minutos al día por usuario de ReelShort en EE. UU., más que Netflix (24,8); fuente: Omdia, estimaciones** → «Romance. Venganza. Secretos.» → «Producidas con IA. Sin grandes rodajes ni costos» → «Talento creativo por historia. Tecnología para todo lo demás» → «Desde Colombia para el mundo (ES/EN/PT)» → marca Vértigo Studios → «Continuará…».
- Si se quiere voz o escenas generadas con IA, hacen falta complementos (Video Creation Skills, Abracadabrax) o servicios pagos.
