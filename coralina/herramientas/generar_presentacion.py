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
 "P1": ("El POT nombra a El Cairo como Centralidad Suburbana (art. 387), pero no hay un polígono que diga dónde aplica.",
        ["Delimitar la centralidad en el Plano 11, con coordenadas.", "Evaluar incluir el frente de El Desquite sobre la vía nacional proyectada.", "Reconocer el corredor como área estratégica en el programa de ejecución."],
        "Requiere un estudio de tráfico y revisar las restricciones del aeropuerto y de la vía nacional."),
 "P2": ("El AAVT admite «demás tipologías turísticas», pero el hotel y el apartahotel son comercio del Grupo II (art. 286).",
        ["Decir qué tipos de alojamiento caben en el AAVT y con qué condiciones.", "Fijar, con Cormacarena, cómo cuenta una unidad turística frente a las 5 viv/ha.", "Incluir la recreación de bajo impacto como uso compatible."],
        "Hoy no se puede afirmar que el apartahotel esté permitido en AAV1."),
 "P3": ("Las normas se aplican predio a predio y la UPR de El Cairo no se formuló.",
        ["Calcular la densidad y la ocupación sobre el total de los predios y repartirlas entre ellos.", "Concentrar las cesiones y conectarlas con las rondas.", "Un esquema único que se ejecuta por etapas."],
        "Puede exigir una fiducia o un acuerdo de integración entre propietarios."),
 "P4": ("Hasta 17,3 ha de los predios tienen restricción ambiental y hoy no tienen manejo ni incentivo.",
        ["Restauración, senderos y recreación pasiva con un plan de manejo de Cormacarena.", "Que esas áreas cuenten dentro del 70 % verde.", "Reglamentar los estímulos y compensaciones por conservar (arts. 470 y 476)."],
        "La delimitación y el régimen de esas áreas los define Cormacarena."),
 "P5": ("La vía nacional proyectada (Concesión Vial de los Llanos) no está adoptada en el Acuerdo 287. La afectación de 1,27 ha no tiene soporte.",
        ["Incorporar el trazado solo cuando la ANI lo defina.", "Que no se oponga una afectación sin Demarcación de Áreas de Reserva (art. 97).", "Definir la vía paralela y los accesos de El Cairo."],
        "La faja de 60 m de la Ley 1228 es nacional; el trazado lo decide la ANI."),
 "P6": ("Las rondas, la zona POMCA y la reserva vienen de mapas generales. La topografía del proyecto está a escala 1:2.500.",
        ["Plazos y un trámite conjunto con Cormacarena para ajustar los mapas (art. 503).", "Aceptar levantamientos de 1:2.000 a 1:5.000.", "Ajustar los mapas de los tres predios."],
        "Primero se necesita el aval de Cormacarena sobre los cauces y las coberturas."),
 "P7": ("El texto y los planos usan nombres distintos, y la base de la densidad (bruta o neta) no está escrita.",
        ["Unificar AAVT/AAV1/AAV2.", "Escribir en el art. 386 la base de cálculo de la densidad.", "Corregir los arts. 387, 395 y 396 (accesos a 300 m) y fijar un régimen de transición."],
        "Si Cormacarena exige el área neta, el tope baja de ≈ 294 a 201–226 viviendas."),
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
    texto(sl, Cm(1.2), H - Cm(1.1), Cm(28), Cm(0.8), "La Coralina – Ciudad Natural · Propuesta para la revisión del POT de Villavicencio · Borrador para revisión", tam=9)
    texto(sl, W - Cm(3), H - Cm(1.1), Cm(2), Cm(0.8), str(n), tam=9, alin=PP_ALIGN.RIGHT)
    return sl

# 1 Portada
sl = prs.slides.add_slide(VACIA)
caja(sl, 0, 0, W, H, VERDE)
caja(sl, Cm(1.5), Cm(11.2), Cm(5), Cm(0.18), OCRE)
texto(sl, Cm(1.5), Cm(4), Cm(30), Cm(4), ["La Coralina – Ciudad Natural", "Propuesta para la revisión del POT de Villavicencio"], tam=36, color=BLANCO, negrita=True)
texto(sl, Cm(1.5), Cm(11.8), Cm(30), Cm(4), ["Convocatoria pública de la Secretaría de Planeación · cierre: 25 de enero de 2027, 23:59",
                                            "Vereda El Cairo · tres predios · 58,9 ha brutas (preliminar)",
                                            "Presentación ejecutiva · borrador del 10 de diciembre de 2026 · RBR Estructuradores S.A.S."], tam=15, color=ARENA)

# 2 En una frase
sl = base("La idea en una frase", 2)
texto(sl, Cm(2), Cm(4), Cm(30), Cm(5), "Pedirle al municipio que aclare y precise las reglas del suelo suburbano de El Cairo, para que un proyecto de vivienda campestre, turismo, comercio de barrio y conservación sea posible y seguro, sin cambiar la clasificación del suelo ni pedir más densidad.", tam=26, color=VERDE, negrita=True)
texto(sl, Cm(2), Cm(11), Cm(30), Cm(6), ["Lo que NO se pide: convertir el terreno en suelo urbano, subir las 5 viviendas por hectárea ni construir en las rondas.",
                                        "Lo que SÍ se pide: reglas claras sobre usos turísticos, proyectos de varios predios, vías, mapas ambientales a escala de predio y la centralidad de El Cairo."], tam=17)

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

# 4 Predios y áreas
sl = base("Los predios y sus áreas (todas preliminares)", 4)
datos = [("La Coralina 1 / Los Patios", "24,75 ha"), ("Parte San Carlos", "21,49 ha"), ("El Desquite", "12,65 ha"), ("Total bruto", "58,88 ha")]
x = Cm(1.5)
for n, v in datos:
    caja(sl, x, Cm(3.4), Cm(7.4), Cm(3.4), ARENA)
    texto(sl, x, Cm(3.6), Cm(7.4), Cm(1.6), v, tam=28, color=VERDE, negrita=True, alin=PP_ALIGN.CENTER)
    texto(sl, x, Cm(5.3), Cm(7.4), Cm(1.4), n, tam=13, alin=PP_ALIGN.CENTER)
    x += Cm(7.8)
texto(sl, Cm(1.5), Cm(7.5), Cm(15), Cm(9), [[("Dos cuadros que no coinciden", {"b": True, "c": VERDE, "tam": 17})],
     "Versión A: −1,27 vial −6,69 POMCA −5,70 reserva = 45,23 ha",
     "Versión B: −4,91 rondas −6,69 POMCA −5,70 reserva = 41,58 ha",
     "Con todos los descuentos y sin traslapos: ≈ 40,3 ha",
     [("Se cierra con la superposición digital de los mapas oficiales y la delimitación de Cormacarena.", {"b": True})]], tam=14)
texto(sl, Cm(17.5), Cm(7.5), Cm(15), Cm(9), [[("Cuántas viviendas (5 por hectárea, art. 386)", {"b": True, "c": VERDE, "tam": 17})],
     "Sobre el área bruta: ≈ 294 (según el concepto de norma de nov-2026)",
     "Sobre el área neta: 201 a 226",
     "El Acuerdo 287 no dice cuál base usar; depende de la Resolución 1682/2022 de Cormacarena (PENDIENTE de conseguir).",
     "El alojamiento turístico no se suma: el POT no dice cómo contarlo."], tam=14)

# 5 Qué dice el POT hoy
sl = base("Qué dice hoy el POT (Acuerdo 287 de 2015)", 5)
texto(sl, Cm(1.5), Cm(3.2), Cm(16.5), Cm(14.5), [
    [("Suelo suburbano", {"b": True}), (", Área de Vivienda y Turismo (arts. 382–385). AAV1 Vivienda Rural en todo el polígono (Plano 11, según el concepto de norma).", {})],
    [("Uso principal: ", {"b": True}), ("vivienda abierta o en condominio. Compatibles: comercio de primera necesidad y servicios ecoturísticos «y demás tipologías turísticas».", {})],
    [("El Cairo es una de las dos Centralidades Suburbanas ", {"b": True}), ("(art. 387), con comercio de los grupos I y II, que incluye hoteles y apartahoteles. Falta un polígono que la delimite.", {})],
    [("Intensidad: ", {"b": True}), ("5 viv/ha, 30 % de ocupación y 70 % verde, 4 pisos, unidad mínima de 2 ha, aislamientos de 7 m y 5 m (arts. 386 y 395, Tabla 73).", {})],
    [("Accesos ", {"b": True}), ("solo por vía paralela, nunca directo a la vía nacional: franja de 5 m y calzada de 8 m que se ceden; accesos cada 300 m (D. 1077/2015; el art. 396 dice 200 m).", {})],
    [("Rondas de 30 m ", {"b": True}), ("a cada lado de quebradas y caños (art. 28). Todo el polígono está en el POMCA Guatiquía (Res. 003/2010); sus áreas de protección no admiten vivienda (art. 347).", {})],
    [("Los mapas pueden ajustarse ", {"b": True}), ("a solicitud del propietario, con un levantamiento de detalle (arts. 501–503).", {})]], tam=13)
sl.shapes.add_picture(str(EXP / "03_ESTUDIOS_TECNICOS" / "figuras" / "Plano11_POT2015_sector_El_Cairo.png"), Cm(18.5), Cm(3.4), width=Cm(14.3))
texto(sl, Cm(18.5), Cm(11), Cm(14.3), Cm(2), "Plano 11 del POT, sector El Cairo (recorte de referencia, sin escala). El concepto de norma ya trae el polígono sobre los planos del POT; falta el archivo digital.", tam=10)

# 6 Las siete propuestas
sl = base("Las siete propuestas", 6)
y = Cm(3.2)
for p in D["propuestas"]:
    caja(sl, Cm(1.5), y, Cm(1.6), Cm(1.75), VERDE)
    texto(sl, Cm(1.5), y, Cm(1.6), Cm(1.75), p["id"][1], tam=20, color=BLANCO, negrita=True, alin=PP_ALIGN.CENTER, ancla=MSO_ANCHOR.MIDDLE)
    texto(sl, Cm(3.4), y, Cm(29), Cm(1.75), [[(p["titulo"], {"b": True, "c": VERDE, "tam": 14})], [(p["beneficio"], {"tam": 11})]], ancla=MSO_ANCHOR.MIDDLE)
    y += Cm(2.1)

# 7-9 Detalle
grupos = [D["propuestas"][0:3], D["propuestas"][3:5], D["propuestas"][5:7]]
n = 7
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

# 10 Lo que falta
sl = base("Lo que falta antes de radicar", n); n += 1
col1 = ["Nombre, cédula y firma de quien radica; poder de los propietarios",
        "Certificados de tradición (menos de 30 días), escrituras y fichas catastrales",
        "Topografía en formato digital con amarre IGAC",
        "Copia del concepto de norma de la Curaduría 2 y del oficio CU2-26-2388"]
col2 = ["Resoluciones 1682/2022 y 0580/2010 de Cormacarena",
        "Capas del POMCA Guatiquía y qué figura es la «reserva forestal»",
        "Origen de la afectación vial de 1,27 ha (ANI, vía Catama–Puente Amarillo)",
        "Plano de los predios sobre los mapas oficiales del POT (Anexo A5)"]
for i, col in enumerate((col1, col2)):
    texto(sl, Cm(1.5 + 16 * i), Cm(3.4), Cm(15.5), Cm(12), [[("☐  " + t, {})] for t in col], tam=15)
caja(sl, Cm(1.5), Cm(14.6), Cm(31), Cm(2.6), AMARILLO)
texto(sl, Cm(1.8), Cm(14.7), Cm(30.5), Cm(2.4), "El equipo consultor no firma, no envía ni radica. Entrega el expediente listo para que el propietario o su apoderado lo revise, firme y radique.", tam=15, negrita=True, ancla=MSO_ANCHOR.MIDDLE)

# 11 Ruta
sl = base("Ruta hasta el 25 de enero de 2027", n)
pasos = [("Hasta el 18-dic-2026", "Propietarios revisan las propuestas y entregan sus documentos y el poder"),
         ("Hasta el 8-ene-2027", "Se completan los anexos: superposición de mapas, áreas y copias"),
         ("Hasta el 15-ene-2027", "Versión final, foliado y firma"),
         ("Hasta el 22-ene-2027", "Radicación física (sello) y digital (pot@villavicencio.gov.co) el mismo día"),
         ("Después", "Seguimiento del radicado, socialización y respuesta motivada de la Alcaldía")]
x = Cm(1.5)
for f, t in pasos:
    caja(sl, x, Cm(4.5), Cm(5.9), Cm(0.25), OCRE)
    texto(sl, x, Cm(5.1), Cm(5.9), Cm(1.5), f, tam=15, color=VERDE, negrita=True)
    texto(sl, x, Cm(6.8), Cm(5.9), Cm(6), t, tam=13)
    x += Cm(6.3)
texto(sl, Cm(1.5), Cm(14.5), Cm(31), Cm(2), "Las fechas intermedias son una sugerencia para revisar con los propietarios. La única fecha oficial es el cierre: 25 de enero de 2027 a las 23:59.", tam=12)

sal = EXP / "04_PROPUESTA_DILIGENCIADA" / "04_Presentacion_Ejecutiva_La_Coralina.pptx"
prs.save(sal)
print("OK", sal)
