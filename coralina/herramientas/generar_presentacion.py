#!/usr/bin/env python3
"""Presentación ejecutiva (pptx) de la propuesta de La Coralina al POT de Villavicencio.
Uso: python3 coralina/herramientas/generar_presentacion.py
"""
import json, pathlib
from pptx import Presentation
from pptx.util import Cm, Pt
from pptx.dml.color import RGBColor
from pptx.enum.text import PP_ALIGN, MSO_ANCHOR
from pptx.enum.shapes import MSO_SHAPE

RAIZ = pathlib.Path(__file__).resolve().parent.parent
EXP = RAIZ / "POT VILLAVICENCIO 2026-2027"
D = json.loads((RAIZ / "herramientas" / "propuestas.json").read_text(encoding="utf-8"))
VERDE = RGBColor(0x1F, 0x3A, 0x2E); ARENA = RGBColor(0xF3, 0xEE, 0xE3); OCRE = RGBColor(0xB5, 0x7A, 0x2A)
GRIS = RGBColor(0x4A, 0x4A, 0x4A); BLANCO = RGBColor(0xFF, 0xFF, 0xFF); AMARILLO = RGBColor(0xFF, 0xF2, 0x9E)

CORTO = {
 "P1": ("La Tabla 67 dice «vivienda y turismo», pero no nombra el alojamiento, los restaurantes campestres ni la recreación. Y todo uso no mencionado está prohibido.",
        ["Compatibles: alojamiento rural de bajo impacto, restaurantes campestres y recreación de bajo impacto.", "Condicionado: apartahotel y alojamiento de mayor escala, con Plan de Implantación.", "Con Cormacarena: cómo cuenta el alojamiento frente a las 5 viv/ha."],
        "No cambia la densidad, la ocupación del 30 % ni el autoabastecimiento."),
 "P2": ("El POT crea centralidades en El Cairo y Apiay, pero no dice dónde quedan ni con qué criterio.",
        ["Polígonos con coordenadas en el Plano 11 y en la Cartera de Coordenadas.", "Sobre corredores viales o en sus cruces, con acceso solo por vía de servicio.", "Tamaño según la población que atiende; Plan de Implantación y estudio de tráfico."],
        "Fuera de suelo de protección y respetando las restricciones del aeropuerto."),
 "P3": ("Hoy el máximo es 4 pisos. Con el mismo número de viviendas, eso obliga a ocupar más suelo.",
        ["Altura máxima de 5 pisos en suelo suburbano y en las centralidades.", "Más de 5 pisos solo si se reduce la ocupación en la misma proporción.", "Sin cambiar las 5 viv/ha, la ocupación máxima ni los aislamientos."],
        "Ejemplo: un bloque de 1.000 m² en 4 pisos ocupa unos 800 m² en 5 pisos. Cerca del aeropuerto manda la Aerocivil."),
 "P4": ("Cada parcelación hace sus vías sin conectarse con las vecinas. El perfil exigido (VL1) es urbano, y la norma da 200 m y 300 m entre accesos.",
        ["Plano de red vial suburbana: vías paralelas continuas y vías VR1 de enlace.", "Cada parcelación construye el tramo que le corresponde.", "Perfil vial suburbano propio y una sola distancia entre accesos: 300 m."],
        "Las vías nacionales y sus fajas las define la Nación, no el POT."),
 "P5": ("Las cargas y cesiones de las parcelaciones no mencionan las ciclorrutas, y el perfil VL1 no las incluye.",
        ["Ciclorrutas como obligación en las vías principales de las parcelaciones.", "Que su área cuente dentro de la cesión de zona verde, con un tope (se sugiere la mitad).", "Solo las conectadas a la red del Plano 13A o a los bicicorredores."],
        "Nunca en suelo de protección ni en zonas de riesgo (art. 398)."),
}

prs = Presentation(); prs.slide_width = Cm(33.867); prs.slide_height = Cm(19.05)
VACIA = prs.slide_layouts[6]
W, H = prs.slide_width, prs.slide_height

def caja(sl, x, y, w, h, color=None, linea=None):
    s = sl.shapes.add_shape(MSO_SHAPE.RECTANGLE, x, y, w, h)
    if color is None:
        s.fill.background()
    else:
        s.fill.solid(); s.fill.fore_color.rgb = color
    if linea is None:
        s.line.fill.background()
    else:
        s.line.color.rgb = linea; s.line.width = Pt(1)
    s.shadow.inherit = False
    return s

def texto(sl, x, y, w, h, parrafos, tam=16, color=GRIS, negrita=False, alin=PP_ALIGN.LEFT, ancla=MSO_ANCHOR.TOP):
    tb = sl.shapes.add_textbox(x, y, w, h); tf = tb.text_frame; tf.word_wrap = True; tf.vertical_anchor = ancla
    tf.margin_left = tf.margin_right = Cm(0.2)
    if isinstance(parrafos, str):
        parrafos = [parrafos]
    for i, p in enumerate(parrafos):
        par = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        par.alignment = alin
        trozos = p if isinstance(p, list) else [(p, {})]
        for t, o in trozos:
            r = par.add_run(); r.text = t
            r.font.size = Pt(o.get("tam", tam)); r.font.name = "Arial"
            r.font.bold = o.get("b", negrita); r.font.color.rgb = o.get("c", color)
        par.space_after = Pt(6)
    return tb

def base(titulo, n):
    sl = prs.slides.add_slide(VACIA)
    caja(sl, 0, 0, W, Cm(2.6), VERDE)
    texto(sl, Cm(1.2), Cm(0.45), Cm(30), Cm(1.8), titulo, tam=24, color=BLANCO, negrita=True, ancla=MSO_ANCHOR.MIDDLE)
    texto(sl, Cm(1.2), H - Cm(1.1), Cm(28), Cm(0.8), "Propuesta de normas generales del suelo suburbano · Revisión del POT de Villavicencio · Borrador para revisión", tam=9)
    texto(sl, W - Cm(3), H - Cm(1.1), Cm(2), Cm(0.8), str(n), tam=9, alin=PP_ALIGN.RIGHT)
    return sl

# 1 Portada
sl = prs.slides.add_slide(VACIA)
caja(sl, 0, 0, W, H, VERDE)
caja(sl, Cm(1.5), Cm(11.2), Cm(5), Cm(0.18), OCRE)
texto(sl, Cm(1.5), Cm(4), Cm(30), Cm(4), ["Cinco propuestas para el suelo suburbano", "Revisión del POT de Villavicencio"], tam=36, color=BLANCO, negrita=True)
texto(sl, Cm(1.5), Cm(11.8), Cm(30), Cm(4), ["Convocatoria pública de la Secretaría de Planeación · cierre: 25 de enero de 2027, 23:59",
                                            "Propuestas de carácter general para las Áreas de Vivienda y Turismo (AAV1) y las Centralidades Suburbanas",
                                            "Presentación ejecutiva · borrador del 11 de diciembre de 2026 · RBR Estructuradores S.A.S."], tam=15, color=ARENA)

# 2 En una frase
sl = base("La idea en una frase", 2)
texto(sl, Cm(2), Cm(4), Cm(30), Cm(5), "Pedirle al municipio que mejore cinco reglas generales del suelo suburbano: qué usos se permiten, dónde van las centralidades, cuántos pisos, cómo se conectan las vías y cómo entran las ciclorrutas.", tam=26, color=VERDE, negrita=True)
texto(sl, Cm(2), Cm(11), Cm(30), Cm(6), ["Por qué generales: la Alcaldía solo acepta propuestas de carácter general. Aplican a todo el suelo suburbano, no a un predio.",
                                        "Lo que NO se pide: convertir suelo rural en urbano, subir las 5 viviendas por hectárea ni construir en zonas protegidas."], tam=17)

# 3 Convocatoria
sl = base("La convocatoria: qué pide y cómo se radica", 3)
filas = [("Quién convoca", "Secretaría de Planeación, Dirección de Ordenamiento Territorial (oficio 1100/1559, 20-nov-2026)"),
         ("Qué se revisa", "Vencimiento de las vigencias de corto y mediano plazo y modificación excepcional de norma urbanística del Acuerdo 287 de 2015"),
         ("Plazo", "23-nov-2026 al 25-ene-2027, 23:59. Recomendado: radicar a más tardar el 22-ene-2027"),
         ("Formato", "Anexo 1 «Formato Propuesta Comunidad» más un oficio de presentación (destinatario, asunto, remitente y contacto)"),
         ("Soporte", "Las propuestas que modifican el POT necesitan soporte técnico (Decreto 1077/2015, modificado por el 1232/2020)"),
         ("Radicación", "Física: Calle 40 No. 33-64, primer piso, con hojas foliadas · Digital: pot@villavicencio.gov.co, un solo archivo comprimido con PDFs"),
         ("Evaluación", "Conformidad con la norma, viabilidad técnica, soporte técnico y concordancia con los objetivos del POT. Respuesta motivada")]
y = Cm(3.4)
for k, v in filas:
    caja(sl, Cm(1.5), y, Cm(7), Cm(1.85), ARENA)
    texto(sl, Cm(1.7), y, Cm(6.8), Cm(1.85), k, tam=14, color=VERDE, negrita=True, ancla=MSO_ANCHOR.MIDDLE)
    texto(sl, Cm(8.9), y, Cm(23.5), Cm(1.85), v, tam=13, ancla=MSO_ANCHOR.MIDDLE)
    y += Cm(2.05)

# 4 Qué dice hoy el POT
sl = base("Qué dice hoy el POT (Acuerdo 287 de 2015)", 4)
texto(sl, Cm(1.5), Cm(3.2), Cm(16.5), Cm(14.5), [
    [("Usos (art. 385, Tabla 67): ", {"b": True}), ("vivienda como uso principal; comercio de primera necesidad y turismo «y demás tipologías turísticas». Lo no mencionado está prohibido.", {})],
    [("Centralidades (art. 387): ", {"b": True}), ("en El Cairo y Apiay, con comercio de los grupos I y II. No tienen polígono ni criterios de ubicación.", {})],
    [("Altura (art. 395, Tabla 73): ", {"b": True}), ("hasta 4 pisos; densidad de 5 viv/ha (art. 386); 70 % del área para vegetación nativa (Ley 99).", {})],
    [("Vías (arts. 396 y 399): ", {"b": True}), ("cada parcelación hace las suyas; perfil urbano VL1; accesos a 200 m (art. 396) o 300 m (Tabla 78 y D. 1077).", {})],
    [("Cesiones (arts. 397 y 398): ", {"b": True}), ("8 % zona verde y 4 % equipamiento para vivienda. Las ciclorrutas no aparecen.", {})]], tam=13)
sl.shapes.add_picture(str(EXP / "03_ESTUDIOS_TECNICOS" / "figuras" / "Plano11_POT2015_sector_El_Cairo.png"), Cm(18.5), Cm(3.4), width=Cm(14.3))
texto(sl, Cm(18.5), Cm(11), Cm(14.3), Cm(2), "Plano 11 del POT, sector El Cairo (recorte de referencia, sin escala). No se distingue el polígono de la Centralidad Suburbana.", tam=10)

# 5 Las cinco propuestas
sl = base("Las cinco propuestas", 5)
y = Cm(3.4)
for p in D["propuestas"]:
    caja(sl, Cm(1.5), y, Cm(1.6), Cm(2.3), VERDE)
    texto(sl, Cm(1.5), y, Cm(1.6), Cm(2.3), p["id"][1], tam=22, color=BLANCO, negrita=True, alin=PP_ALIGN.CENTER, ancla=MSO_ANCHOR.MIDDLE)
    texto(sl, Cm(3.4), y, Cm(29), Cm(2.3), [[(p["titulo"], {"b": True, "c": VERDE, "tam": 15})], [(p["beneficio"], {"tam": 11})]], ancla=MSO_ANCHOR.MIDDLE)
    y += Cm(2.75)

# 6-7 Detalle
grupos = [D["propuestas"][0:3], D["propuestas"][3:5]]
n = 6
for g in grupos:
    sl = base("Qué se pide, en concreto · propuestas " + ", ".join(p["id"][1] for p in g), n); n += 1
    ancho = (Cm(31) - Cm(0.8) * (len(g) - 1)) / len(g)
    x = Cm(1.5)
    for p in g:
        caja(sl, x, Cm(3.3), ancho, Cm(14.2), ARENA)
        c = CORTO[p["id"]]
        texto(sl, x + Cm(0.3), Cm(3.5), ancho - Cm(0.6), Cm(14), [[(f"{p['id']} · {p['tema']}", {"b": True, "c": VERDE, "tam": 16})],
              [("Hoy: ", {"b": True}), (c[0], {})]] + [[("• ", {"b": True}), (t, {})] for t in c[1]] +
              [[("Ojo: ", {"b": True, "c": OCRE}), (c[2], {})]], tam=13)
        x += ancho + Cm(0.8)

# 8 Lo que falta
sl = base("Lo que falta antes de radicar", n); n += 1
col1 = ["Definir quién radica: un propietario en nombre propio o una organización",
        "Nombre, cédula o NIT, dirección, correo, teléfono y firma del proponente",
        "Datos de la comunidad: habitantes, hogares, estrato y JAC (numeral 2 del formato)"]
col2 = ["Revisión de las cinco propuestas por los propietarios y el asesor jurídico",
        "Foliar y anotar los folios en el formato y en la lista de anexos",
        "Radicar en físico y por correo el mismo día"]
for i, col in enumerate((col1, col2)):
    texto(sl, Cm(1.5 + 16 * i), Cm(3.4), Cm(15.5), Cm(10), [[("☐  " + t, {})] for t in col], tam=15)
caja(sl, Cm(1.5), Cm(14.6), Cm(31), Cm(2.6), AMARILLO)
texto(sl, Cm(1.8), Cm(14.7), Cm(30.5), Cm(2.4), "El equipo consultor no firma, no envía ni radica. Entrega el expediente listo para que el proponente lo revise, firme y radique.", tam=15, negrita=True, ancla=MSO_ANCHOR.MIDDLE)

# 9 Ruta
sl = base("Ruta hasta el 25 de enero de 2027", n)
pasos = [("Hasta el 18-dic-2026", "Propietarios revisan las cinco propuestas y definen quién radica"),
         ("Hasta el 8-ene-2027", "Datos del proponente y de la comunidad; revisión jurídica"),
         ("Hasta el 15-ene-2027", "Versión final, foliado y firma"),
         ("Hasta el 22-ene-2027", "Radicación física (sello) y digital (pot@villavicencio.gov.co) el mismo día"),
         ("Después", "Seguimiento del radicado, socialización y respuesta motivada de la Alcaldía")]
x = Cm(1.5)
for f, t in pasos:
    caja(sl, x, Cm(4.5), Cm(5.9), Cm(0.25), OCRE)
    texto(sl, x, Cm(5.1), Cm(5.9), Cm(1.5), f, tam=15, color=VERDE, negrita=True)
    texto(sl, x, Cm(6.8), Cm(5.9), Cm(6), t, tam=13)
    x += Cm(6.3)
texto(sl, Cm(1.5), Cm(14.5), Cm(31), Cm(2), "Las fechas intermedias son una sugerencia. La única fecha oficial es el cierre: 25 de enero de 2027 a las 23:59.", tam=12)

sal = EXP / "04_PROPUESTA_DILIGENCIADA" / "04_Presentacion_Ejecutiva_La_Coralina.pptx"
prs.save(sal)
print("OK", sal)
