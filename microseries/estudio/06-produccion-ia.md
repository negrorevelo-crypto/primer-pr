# Capítulo 6 · Producción con inteligencia artificial

> Vértigo Studios · Estudio de prefactibilidad · Borrador 1 (17-dic-2026) · Tasa 1 USD = 3.507 COP.
> Enfoque pedido por el usuario: **producir con el menor costo posible**, con tecnología existente, y creativos contratados por historia (a riesgo) o reemplazados por IA.
> Estados: VERIFICADO / ESTIMACIÓN / HIPÓTESIS / **POR VERIFICAR**. Los precios de herramientas cambian cada mes: todos están POR VERIFICAR en la página oficial antes de comprar.

## En una frase
Hoy se puede producir una temporada de 60 episodios con IA por **unos USD 8.000–25.000 (COP 28–88 millones)**, contra **USD 150.000–300.000** de una producción con actores en EE. UU. El costo de las máquinas es la parte pequeña; lo caro es la **gente que escribe, dirige la IA, revisa y edita**. Por eso el modelo de Vértigo debe ser **IA para la imagen y la voz, y creativos pagados por historia**.

## 6.1 Dos noticias de 2026 que cambian el mapa
- **OpenAI cerró Sora** (app y API), anunciado el 24-mar-2026 [F40]. VERIFICADO (prensa: Axios, CBS, Engadget). No se debe planear con Sora.
- **Google reemplazó Veo 3.1 por la familia Gemini Omni** (lanzada en mayo de 2026). En Flow, Veo 3.1 Fast y Quality se retiraron el 5-dic-2026; quedan Veo 3.1 Lite y Omni Flash 1.2 [F41]. POR VERIFICAR en la ayuda de Google Flow.

**Lección:** las herramientas cambian o desaparecen en meses. Vértigo no debe casarse con una sola: el método de trabajo (guion, biblioteca de personajes, guion gráfico) tiene que servir con cualquier generador.

## 6.2 Generadores de video

| Herramienta | Fuerte en | Débil en | Clip máx. | Precio de referencia | Uso comercial |
|---|---|---|---|---|---|
| **Kling 3.0** (Kuaishou, China) | **Personajes consistentes** entre tomas (función «Elements» con fotos de referencia), diálogo con varios personajes y sincronía de labios | Contenido sensible filtrado; términos de licencia confusos | ≈ 15 s (O3); extensiones de hasta 3 min (2.6 Pro) | Planes: Standard ≈ USD 9–10/mes (660 créditos), Pro ≈ USD 33–37 (3.000), Premier ≈ USD 81–92 (8.000). API ≈ USD 0,08–0,17 por segundo según audio | **Pro** incluye licencia comercial; en Standard las fuentes no coinciden |
| **Google Omni / Veo 3.1 Lite** (EE. UU.) | **Realismo, audio propio y sincronía de labios** (caras que hablan) | Menos control de personaje de una toma a otra | ≈ 8 s | Google AI Pro USD 19,99/mes (1.000 créditos); Ultra USD 199,99 (25.000). Veo 3.1 Lite: 10 créditos por clip de 8 s (5 en Ultra) | POR VERIFICAR términos |
| **Seedance 2.x** (ByteDance, China) | Física, varias tomas seguidas con el mismo personaje, secuencias narrativas | Fuentes no coinciden sobre sincronía de labios | — | ≈ USD 0,09/s (2.0 Fast) | POR VERIFICAR |
| **Runway Gen-4.5** (EE. UU.) | Herramientas de edición y control de cámara | Más caro por segundo útil en planes bajos | — | ≈ USD 0,12/s en el plan alto (12 créditos/s) | Planes pagos dan derechos comerciales; indemnización solo en Enterprise |
| **Hailuo 2.3** (MiniMax, China) | Barato, buen movimiento | Sin audio | 10 s | ≈ USD 0,10/s (1080p) | POR VERIFICAR |
| **Luma** | Bueno para planos ambientales | Caro en 1080p | — | ≈ USD 0,06/s (720p) a 0,24/s (1080p) | POR VERIFICAR |
| **Pika** | Barato, efectos | Calidad menor para drama | — | ≈ USD 0,07/s (720p) | POR VERIFICAR |
| ~~Sora 2 (OpenAI)~~ | — | **Cerrado en 2026** | — | — | — |

Fuentes: comparaciones de precios y calidad [F42][F43][F44]; Google [F45]; Kling [F46]; derechos [F47]. Todas son de terceros (blogs y guías), salvo las de Google: **POR VERIFICAR**.

**Lectura:** para microdramas, que viven de caras, diálogos y el mismo personaje en 60 episodios, la combinación más mencionada es **Kling para escenas con personajes recurrentes + Omni/Veo para primeros planos que hablan**. Hay que probar las dos con una escena de 5 tomas antes de decidir.

## 6.3 Personajes y avatares consistentes
- **Lo que de verdad funciona** no es una herramienta sino un método: **ficha de cada personaje** (fotos de referencia frontal, perfil, cuerpo entero, vestuario), **hoja de continuidad** y **guion gráfico aprobado** antes de generar [F44].
- **Kling Elements:** usa las fotos de referencia para mantener la cara entre tomas [F44].
- **HeyGen:** avatares que hablan a cámara; Creator USD 29/mes, Pro USD 49/mes (1.000 créditos, 4K) [F48]. Útil para escenas de «confesión» o narrador, no para acción.
- **Personajes sintéticos vs. actores reales escaneados:** si se usa la cara o la voz de una persona real, hace falta **contrato de cesión de imagen y voz** (capítulo 9). Los personajes 100 % sintéticos evitan ese costo pero pueden parecer artificiales.

## 6.4 Voces y doblaje
- **ElevenLabs:** voces naturales, clonación y doblaje a otros idiomas. Planes: Starter USD 6/mes (incluye licencia comercial y clonación instantánea), Creator USD 22/mes (clonación profesional), Pro ≈ USD 99/mes [F49]. El plan gratis **no** permite uso comercial. La clonación profesional exige verificar que la voz sea de quien la sube: **no se puede clonar a un tercero sin su permiso** [F49].
- **Audio propio de los generadores:** Kling y Omni/Veo ya generan la voz junto con la imagen y sincronizan los labios, lo que ahorra un paso [F44].
- **Doblaje con IA** (español → inglés y portugués): consume muchos créditos; el costo exacto por minuto va en el capítulo 7.

## 6.5 Edición y posproducción
- **CapCut:** editor vertical con subtítulos automáticos; Standard ≈ USD 10/mes, Pro más caro según país [F50]. POR VERIFICAR precio en Colombia.
- **DaVinci Resolve:** lo usa Stargate Studios Colombia para microdramas (edición, color y efectos) [F16]. Tiene versión gratuita y licencia Studio de pago único.
- **Automatización propia:** subtítulos, cortes y versiones por red (TikTok, Reels, Shorts) se pueden automatizar con herramientas gratuitas (ffmpeg); Vértigo ya tiene un programa base que arma videos verticales sin costo (`trailer/generar_trailer.py`).

## 6.6 Costos: tradicional, híbrido e IA

| Modelo | Costo por temporada (60–70 episodios) | Por episodio | Estado |
|---|---|---|---|
| Tradicional, estudio en EE. UU. | USD 100.000–300.000 | USD 2.000–4.000 | ESTIMACIÓN (varias fuentes coinciden) [F32][F51] |
| Tradicional, independiente en EE. UU. | USD 30.000–80.000 | — | ESTIMACIÓN [F51] |
| Tradicional en Colombia | **Sin dato confiable** | — | PENDIENTE: preguntar a productoras locales (capítulo 9) |
| IA, calidad profesional (agencia) | USD 60.000–100.000 | ≈ USD 1.000–1.500 | ESTIMACIÓN (proveedores de IA) [F51] |
| IA, agencia media | ≈ USD 31.000–79.000 | USD 524–1.310 | ESTIMACIÓN [F51] |
| **IA, equipo pequeño propio** | **USD 8.000–25.000** (50 episodios) | **USD 150–500** | ESTIMACIÓN (estudios de IA, con interés en el dato) [F51] |

**Ojo:** las cifras de IA vienen de empresas que venden producción con IA. El ahorro real va de 66 % a 87 % cuando se compara la misma calidad; un episodio tradicional muy barato y uno de IA bien hecho pueden costar parecido [F51].

### Cálculo propio para Vértigo (HIPÓTESIS)
Temporada de **60 episodios de 90 segundos** (90 minutos de pantalla):

| Concepto | Supuesto | USD | COP |
|---|---|---|---|
| Generación de video | Se generan 4 veces más segundos de los que se usan (pruebas y repeticiones): 21.600 s × USD 0,10–0,17 | 2.200–3.700 | 7,7–13 M |
| Suscripciones (Kling Pro o Premier, Google AI Pro, ElevenLabs Creator, CapCut, música) | 2 meses de producción × ≈ USD 250 | 500 | 1,8 M |
| Guion (a riesgo) | Pago mínimo + porcentaje de ingresos; ver capítulo 9 | 1.000–3.000 de mínimo | 3,5–10,5 M |
| Operador de IA y editor | 2 personas × 2 meses (salarios de Colombia por confirmar en el capítulo 11) | 3.000–6.000 | 10,5–21 M |
| Imprevistos (15 %) | — | 1.000–2.000 | 3,5–7 M |
| **Total temporada** | | **≈ 7.700–15.200** | **≈ 27–53 M** |
| **Por episodio** | | **≈ 130–250** | **≈ 450.000–890.000** |

Queda dentro del rango «equipo pequeño» que reportan los estudios de IA (USD 8.000–25.000). Hay que **confirmarlo con un piloto real** de 5–10 episodios (Fase 3 del lanzamiento).

## 6.7 Recomendación para arrancar en Colombia
1. **Modelo principal: IA con equipo mínimo.** Kling (personajes) + Omni/Veo (caras que hablan) + ElevenLabs (voces y doblaje) + CapCut o DaVinci (edición). Costo fijo de herramientas: **≈ USD 150–300 al mes (COP 0,5–1,1 M)**. HIPÓTESIS.
2. **Híbrido como plan B:** si las plataformas o el público rechazan series 100 % de IA, grabar con 2–3 actores reales en pocas locaciones y usar IA para fondos, escenas caras y doblaje. Así lo hacen ya productoras colombianas para las apps [F15].
3. **No depender de una sola herramienta:** Sora cerró y Veo cambió en el mismo año. Guardar fichas de personajes y guiones gráficos independientes de la herramienta.
4. **Primero probar, después comprar planes grandes:** un mes de prueba con planes medios (Kling Pro, Google AI Pro, ElevenLabs Creator) y una escena de 5 tomas por herramienta.

## Pendientes de este capítulo
- Confirmar precios y licencia comercial en las páginas oficiales de Kling, Google (Flow/Omni), Seedance, Runway y ElevenLabs.
- Confirmar si DramaBox, ReelShort y My Drama aceptan series 100 % de IA y con qué condiciones.
- Tabla de avatares con Hedra, Higgsfield y otras (sin datos en esta ronda).
- Costo real de producción tradicional en Colombia (capítulo 9).
- Piloto de 5–10 episodios para medir el costo real por episodio.
