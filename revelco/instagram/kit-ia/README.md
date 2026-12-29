# Instagram de Revelco Digital · kit del nuevo enfoque (IA)

Desde el 7-dic-2026 Revelco Digital se presenta como **«Inteligencia artificial que trabaja para tu empresa»**. Este kit cambia el perfil y deja 9 publicaciones nuevas, 5 historias destacadas y dos plantillas. Las publicaciones viejas **se quedan** en la cuenta: no hay que borrar nada.

El plan para seguir publicando semana a semana está en **`PLAN.md`**.

## Qué hay en esta carpeta

| Carpeta | Qué es |
|---|---|
| `publicaciones/01` a `09` | Las 9 publicaciones. 01, 02, 03 y 08 son carruseles |
| `textos/01` a `09` | El texto de cada publicación, listo para copiar y pegar |
| `destacadas/historia-*.png` | Una historia nueva para cada destacada |
| `destacadas/portada-*.png` | La portada (el circulito) de cada destacada |
| `plantillas/` | Dos piezas de ejemplo para las publicaciones semanales (ver `PLAN.md`) |
| `fuente/` | El programa que genera las imágenes |

## 1. Cambiar el perfil (desde el celular)

Toca **Editar perfil** y reemplaza:

- **Nombre** (máximo 30 letras; es lo que Instagram usa en las búsquedas):
  `Revelco | IA para empresas`
- **Presentación:**
  ```
  IA que trabaja para tu empresa: ventas, atención y procesos.
  La ponemos a funcionar y la mejoramos mes a mes.
  Una empresa de Revelco S.A.S. 🇨🇴
  ```
- **Enlace:** se queda `https://digital.revelco.com.co`.
- **Categoría:** «Empresa de software» (si no aparece, «Servicios de tecnología de la información»).
- La foto de perfil se queda igual: el logo no cambió.

## 2. Quitar las fijadas viejas

En el perfil, toca cada una de las tres publicaciones fijadas (Proyectos, Servicios, Nosotros) → los **tres puntitos** → **Dejar de fijar**. Siguen en la cuenta, solo bajan.

## 3. Subir las publicaciones, en este orden

Se sube **de la 09 a la 01**, para que los tres carruseles principales queden arriba.

| Orden | Carpeta | Tipo | Texto |
|---|---|---|---|
| 1.º | `09-charlie-ia-en-camino` | 1 imagen | `textos/09-charlie-ia-en-camino.txt` |
| 2.º | `08-problemas-reales` | carrusel de 10 | `textos/08-problemas-reales.txt` |
| 3.º | `07-a-la-medida` | 1 imagen | `textos/07-a-la-medida.txt` |
| 4.º | `06-inteligencia-de-negocios` | 1 imagen | `textos/06-inteligencia-de-negocios.txt` |
| 5.º | `05-automatizacion` | 1 imagen | `textos/05-automatizacion.txt` |
| 6.º | `04-ventas-y-atencion` | 1 imagen | `textos/04-ventas-y-atencion.txt` |
| 7.º | `03-como-trabajamos` | carrusel de 8 | `textos/03-como-trabajamos.txt` |
| 8.º | `02-cuatro-lineas` | carrusel de 8 | `textos/02-cuatro-lineas.txt` |
| 9.º | `01-ia-que-trabaja` | carrusel de 8 | `textos/01-ia-que-trabaja.txt` |

Para cada una:
1. Toca el **+** → **Publicación**.
2. Si es carrusel, toca el ícono de **varias hojas** y elige las imágenes **en orden: 01, 02, 03…**.
3. Toca el ícono de recorte y elige **vertical 4:5**. **Siguiente** dos veces, sin filtros.
4. Pega el texto del `.txt`.
5. En la 09 puedes etiquetar la cuenta de Charlie & Co. si tiene Instagram.
6. **Compartir**.

**Ritmo sugerido** (o prográmalas en Meta Business Suite, como en el kit anterior):

| Día | 12:30 p. m. | 6:30 p. m. |
|---|---|---|
| Día 1 | 09 Charlie | 08 Problemas reales |
| Día 2 | 07 A la medida | 06 Inteligencia de negocios |
| Día 3 | 05 Automatización | 04 Ventas y atención |
| Día 4 | 03 Cómo trabajamos | 02 Cuatro líneas |
| Día 5 | 01 IA que trabaja | (fija las tres) |

## 4. Fijar las tres nuevas

Cuando salga la 01: en el perfil toca **01 IA que trabaja** → tres puntitos → **Fijar en tu perfil**. Repite con **02 Cuatro líneas** y **03 Cómo trabajamos**.

## 5. Renovar las historias destacadas

Para Servicios, Cómo trabajamos, Proyectos, Nosotros y Contacto:
1. Sube como historia `destacadas/historia-...png`.
2. En la de **Contacto**, pon el sticker de **Enlace** (`https://digital.revelco.com.co`) sobre el recuadro punteado.
3. Ábrela ya publicada → **Destacar** → elige la destacada que **ya existe** con ese nombre.
4. Mantén presionada la destacada → **Editar destacada** → quita la historia vieja si quieres, y en **Editar portada** elige `destacadas/portada-...png`.

## 6. Responder los mensajes

Las publicaciones invitan a escribir **IA** o **DIAGNÓSTICO**. Respuestas listas para copiar (en `PLAN.md` hay más):

- **IA:** «¡Hola! Gracias por escribir. Cuéntanos a qué se dedica tu empresa y qué te gustaría que funcionara mejor: ventas, atención, procesos o información. Con eso te decimos qué se puede hacer con IA.»
- **DIAGNÓSTICO:** «¡Hola! Con gusto. Para empezar, ¿qué tarea le quita más tiempo a tu equipo o dónde sientes que se te van clientes? Con eso te proponemos por dónde empezar.»

## Reglas que se respetaron

- No se nombran herramientas ni proveedores de IA. Sí canales (WhatsApp, correo) y tipos de sistema (CRM, ERP).
- No hay precios, cifras de clientes ni testimonios inventados. La conversación de la 04 dice «Ejemplo» y el tablero de la 06 dice «Ilustración».
- Radar BMC–SECOP y el portal aparecen como **privados**. Radar lleva el crédito «Iniciativa de Alejandro Acuña».
- Los textos no llevan enlaces (Instagram no los deja tocar); el enlace va en el perfil.

## Cambiar las imágenes

Desde la raíz del repositorio:
```
python3 revelco/instagram/kit-ia/fuente/generar.py
node revelco/instagram/kit-ia/fuente/render.js
```
Los textos de las diapositivas están en `fuente/generar.py`. La marca y los estilos vienen del kit anterior (`revelco/instagram/fuente/generar.py`).
