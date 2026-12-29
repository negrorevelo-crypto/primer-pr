#!/usr/bin/env python3
"""Genera el expediente de La Coralina para la convocatoria del POT de Villavicencio.

Lee coralina/herramientas/propuestas.json y el formato oficial de 01_CONVOCATORIA y escribe:
  04_PROPUESTA_DILIGENCIADA/  formato oficial diligenciado, carta remisoria, matriz y presentación
  03_ESTUDIOS_TECNICOS/       documento técnico de soporte (.docx)
  05_ANEXOS/                  lista de anexos (.docx)
No firma ni envía nada: los datos del proponente quedan resaltados como PENDIENTES DE CONFIRMACIÓN.
Uso: python3 coralina/herramientas/generar_expediente.py
"""
import copy, json, re, pathlib
import docx
from docx.enum.text import WD_COLOR_INDEX, WD_ALIGN_PARAGRAPH
from docx.shared import Pt, Cm, RGBColor
from docx.oxml.ns import qn

RAIZ = pathlib.Path(__file__).resolve().parent.parent
EXP = RAIZ / "POT VILLAVICENCIO 2026-2027"
DATOS = json.loads((RAIZ / "herramientas" / "propuestas.json").read_text(encoding="utf-8"))
P = DATOS["propuestas"]
ANX = DATOS["anexos"]
PEND = "PENDIENTE DE CONFIRMACIÓN"

# ---------- utilidades Word ----------
def run_fmt(r, base=None, bold=None, pend=False):
    if base is not None:
        r._r.insert(0, copy.deepcopy(base)) if base is not None else None
    if bold is not None:
        r.bold = bold
    if pend:
        r.font.highlight_color = WD_COLOR_INDEX.YELLOW
        r.bold = True

def limpiar_resaltado(run):
    rpr = run._r.rPr
    if rpr is not None:
        for h in rpr.findall(qn("w:highlight")):
            rpr.remove(h)

def poner_texto(run, texto, pend=False):
    run.text = texto
    limpiar_resaltado(run)
    if pend:
        run.font.highlight_color = WD_COLOR_INDEX.YELLOW
        run.bold = True

def agregar_tramos(par, tramos, plantilla_rpr=None):
    """tramos: lista de (texto, dict) con claves bold/pend/italic."""
    for texto, opt in tramos:
        r = par.add_run()
        if plantilla_rpr is not None:
            r._r.insert(0, copy.deepcopy(plantilla_rpr))
            limpiar_resaltado(r)
        r.text = texto
        if opt.get("bold"):
            r.bold = True
        if opt.get("italic"):
            r.italic = True
        if opt.get("pend"):
            r.font.highlight_color = WD_COLOR_INDEX.YELLOW
            r.bold = True

def parrafo_despues(par, tramos, plantilla_rpr=None, sangria=None):
    nuevo = copy.deepcopy(par._p)
    for r in nuevo.findall(qn("w:r")):
        nuevo.remove(r)
    par._p.addnext(nuevo)
    np = docx.text.paragraph.Paragraph(nuevo, par._parent)
    if sangria is not None:
        np.paragraph_format.left_indent = sangria
    agregar_tramos(np, tramos, plantilla_rpr)
    return np

def texto_con_pendientes(texto):
    """Divide un texto marcando [PENDIENTE...] y [por completar] como pendientes."""
    partes = re.split(r"(\[[^\]]*(?:PENDIENTE|por completar)[^\]]*\])", texto)
    return [(t, {"pend": t.startswith("[")}) for t in partes if t]

# ---------- 1. Formato oficial diligenciado ----------
def formato_oficial():
    d = docx.Document(EXP / "01_CONVOCATORIA" / "Anexo_Formato_Propuesta_Revision_POT_Villavicencio.docx")
    ps = d.paragraphs
    # Fecha
    r = ps[0].runs
    poner_texto(r[1], "[día]", pend=True)
    poner_texto(r[3], "[mes]", pend=True)
    poner_texto(r[4], "")
    poner_texto(r[5], " de [año, 2026 o 2027: fecha de radicación " + PEND + "]")
    r[5].font.highlight_color = WD_COLOR_INDEX.YELLOW
    # Proponente (párrafo 10)
    r = ps[10].runs
    poner_texto(r[0], "[NOMBRE COMPLETO DEL PROPIETARIO O APODERADO: " + PEND + "]", pend=True)
    poner_texto(r[2], "[NÚMERO: " + PEND + "]", pend=True)
    poner_texto(r[3], ", actuando ")
    poner_texto(r[4], "[" + PEND + ": «en nombre propio, como propietario de predio en suelo suburbano de la vereda El Cairo» o «en representación de» la organización o del grupo de propietarios que corresponda]", pend=True)
    for k in (5, 6, 7):
        poner_texto(r[k], "")
    base = r[9]._r.rPr
    # 1. Objeto
    p1 = ps[11]
    obj = ("Solicitar que, dentro de la revisión por vencimiento de vigencias de corto y mediano plazo y de la modificación "
           "excepcional de norma urbanística del POT (Acuerdo 287 de 2015), se ajusten cinco normas urbanísticas generales del "
           "suelo rural suburbano, aplicables a todas las Áreas de Actividad Vivienda y Turismo (AAV1) y a las Centralidades "
           "Suburbanas del municipio: (1) el régimen de usos del AAV1; (2) la localización de las Centralidades Suburbanas; "
           "(3) la altura de las edificaciones, de 4 a 5 o más pisos, sin variar la densidad; (4) un sistema vial para el AAV1; y "
           "(5) la inclusión de las ciclorrutas en las obligaciones urbanísticas y en las cesiones. Las propuestas no piden cambiar "
           "la clasificación del suelo ni aumentar la densidad fijada por Cormacarena, y se sustentan en el documento técnico del Anexo A2.")
    poner_texto(p1.runs[1], " " + obj)
    # 2. Caracterización social
    p2 = ps[12]
    poner_texto(p2.runs[2], " Suelo rural suburbano del municipio de Villavicencio, Áreas de Actividad Vivienda y Turismo (AAV1) y Centralidades Suburbanas de El Cairo y Apiay. Los proponentes residen o tienen predios en la vereda El Cairo, que se toma como referencia.")
    base2 = p2.runs[2]._r.rPr
    items2 = [
        [("Número aproximado de habitantes y hogares de las veredas suburbanas: ", {}), ("[" + PEND + ": dato DANE, del SISBÉN o de las JAC]", {"pend": True}), (".", {})],
        [("Condiciones socioeconómicas: zonas de vivienda campestre, fincas de recreo y uso agropecuario, con parcelaciones licenciadas desde 2016 en El Cairo y Cairo Alto, entre otras (seguimiento del POT, MEPOT 2023, Tomo I cap. 3). La población campestre crece y depende del casco urbano para abastecerse y para sus servicios. Estratificación: ", {}), ("[" + PEND + "]", {"pend": True}), (".", {})],
        [("Servicios públicos: en general no hay redes públicas de acueducto ni alcantarillado; el POT exige autoabastecimiento (arts. 382, 405 y 408), con concesiones de agua y permisos de vertimiento de Cormacarena o acueductos veredales. Energía, gas y aseo: ", {}), ("[" + PEND + "]", {"pend": True}), (".", {})],
        [("Vías y movilidad: las zonas suburbanas se apoyan en los corredores nacionales (por ejemplo, la vía a Restrepo y la variante Vanguardia, POT arts. 87 y 410) y en vías veredales. No hay una red vial suburbana proyectada ni ciclorrutas que conecten las parcelaciones con la ciudad. Equipamientos de salud, educación y comunitarios cercanos: ", {}), ("[" + PEND + "]", {"pend": True}), (".", {})],
        [("Formas de organización comunitaria: ", {}), ("[" + PEND + ": Juntas de Acción Comunal de las veredas u otras organizaciones]", {"pend": True}), (".", {})],
    ]
    ult = p2
    for it in items2:
        ult = parrafo_despues(ult, [("• ", {})] + it, base2, sangria=Cm(0.6))
    # 3. Problemáticas
    p3 = ps[13]
    for k in range(7, len(p3.runs)):
        poner_texto(p3.runs[k], "")
    poner_texto(p3.runs[7], " Se identifican cinco problemáticas de carácter general en las normas del suelo suburbano del POT vigente. Cada una se desarrolla en el Anexo A2.")
    base3 = p3.runs[2]._r.rPr
    ult = p3
    for p in P:
        normas = "; ".join(p["norma"])
        ult = parrafo_despues(ult, [(f"{p['id'][1]}. {p['tema']}. ", {"bold": True}), (p["problema"], {}), (f" (Norma: {normas}.)", {"italic": True})], base3, sangria=Cm(0.6))
    # 4. Propuestas
    p4 = ps[14]
    poner_texto(p4.runs[3], " Área o polígono de aplicación: " + DATOS["poligono"] + " ")
    agregar_tramos(p4, [("Para cada problemática se propone:", {})], p4.runs[3]._r.rPr)
    poner_texto(p4.runs[4], "")
    base4 = p4.runs[3]._r.rPr
    ult = p4
    for p in P:
        ult = parrafo_despues(ult, [(f"Propuesta {p['id'][1]}. {p['titulo']}. ", {"bold": True}), (p["modificacion"], {}), (" Beneficio esperado: ", {"bold": True}), (p["beneficio"], {})], base4, sangria=Cm(0.6))
    # 5. Anexos
    p5 = ps[15]
    poner_texto(p5.runs[2], "Se adjuntan los siguientes documentos. El número de folios ")
    poner_texto(p5.runs[3], "[" + PEND + ": se cuenta al foliar el expediente definitivo]", pend=True)
    agregar_tramos(p5, [(":", {})], p5.runs[2]._r.rPr)
    base5 = p5.runs[2]._r.rPr
    ult = p5
    for a in ANX:
        ult = parrafo_despues(ult, [(f"{a['id']}. {a['nombre'].rstrip('.')}. Folios: ", {}), ("[" + PEND + "]", {"pend": True}), (".", {}), (f"  Estado: {a['estado']}.", {"italic": True})], base5, sangria=Cm(0.6))
    # Firma y contacto
    r = ps[18].runs
    poner_texto(r[0], "[NOMBRE COMPLETO: " + PEND + "]", pend=True)
    poner_texto(r[1], "\nC.C. No. [" + PEND + "]\n[Firma: la pone el proponente; el equipo consultor no firma]")
    r[1].font.highlight_color = WD_COLOR_INDEX.YELLOW
    r = ps[19].runs
    for k, txt in ((4, "[" + PEND + "]"), (7, "[" + PEND + "]"), (9, "[" + PEND + "]")):
        poner_texto(r[k], txt, pend=True)
    poner_texto(r[3], "")
    d.core_properties.title = "Propuesta revisión POT Villavicencio – normas generales del suelo suburbano (borrador para firma)"
    d.core_properties.author = "Equipo consultor RBR Estructuradores S.A.S. (borrador)"
    sal = EXP / "04_PROPUESTA_DILIGENCIADA" / "01_Formato_Oficial_Propuesta_POT_La_Coralina_BORRADOR_PARA_FIRMA.docx"
    d.save(sal)
    return sal

# ---------- documentos nuevos (estilo sobrio) ----------
def doc_base(titulo, subtitulo):
    d = docx.Document()
    s = d.sections[0]
    s.page_width, s.page_height = Cm(21.59), Cm(27.94)
    s.left_margin = s.right_margin = Cm(2.5)
    s.top_margin = s.bottom_margin = Cm(2.2)
    st = d.styles["Normal"]
    st.font.name = "Arial"; st.font.size = Pt(10.5)
    st.element.rPr.rFonts.set(qn("w:eastAsia"), "Arial")
    st.paragraph_format.space_after = Pt(6)
    for n, tam in (("Heading 1", 14), ("Heading 2", 12), ("Heading 3", 11)):
        h = d.styles[n]; h.font.name = "Arial"; h.font.size = Pt(tam); h.font.bold = True
        h.font.color.rgb = RGBColor(0x1F, 0x3A, 0x2E)
        h.element.rPr.rFonts.set(qn("w:eastAsia"), "Arial")
    t = d.add_paragraph(); r = t.add_run(titulo); r.bold = True; r.font.size = Pt(17); r.font.color.rgb = RGBColor(0x1F, 0x3A, 0x2E)
    if subtitulo:
        t2 = d.add_paragraph(); r = t2.add_run(subtitulo); r.font.size = Pt(10); r.italic = True
    pie = s.footer.paragraphs[0]
    pie.text = "Propuesta de normas generales del suelo suburbano · Revisión POT Villavicencio · Borrador para revisión y firma, sin validez hasta que lo firme el proponente"
    pie.runs[0].font.size = Pt(7.5)
    return d

def p_txt(d, texto, bold_prefijo=None, estilo=None):
    par = d.add_paragraph(style=estilo)
    if bold_prefijo:
        r = par.add_run(bold_prefijo); r.bold = True
    agregar_tramos(par, texto_con_pendientes(texto))
    return par

def tabla(d, encab, filas, anchos=None):
    t = d.add_table(rows=1, cols=len(encab))
    t.style = "Table Grid"
    for i, h in enumerate(encab):
        c = t.rows[0].cells[i]; c.text = ""; r = c.paragraphs[0].add_run(h); r.bold = True; r.font.size = Pt(9)
        sh = c._tc.get_or_add_tcPr();
        shd = docx.oxml.OxmlElement("w:shd"); shd.set(qn("w:val"), "clear"); shd.set(qn("w:fill"), "DCE8DF"); sh.append(shd)
    for f in filas:
        cells = t.add_row().cells
        for i, v in enumerate(f):
            cells[i].text = ""
            agregar_tramos(cells[i].paragraphs[0], texto_con_pendientes(str(v)))
            for r in cells[i].paragraphs[0].runs:
                r.font.size = Pt(9)
    if anchos:
        for row in t.rows:
            for i, w in enumerate(anchos):
                row.cells[i].width = Cm(w)
    d.add_paragraph()
    return t

def md_a_doc(d, ruta_md, nivel_base=1):
    """Convierte un markdown sencillo (títulos, listas, tablas, párrafos) al documento."""
    lineas = pathlib.Path(ruta_md).read_text(encoding="utf-8").splitlines()
    i = 0
    while i < len(lineas):
        l = lineas[i].rstrip()
        if not l.strip():
            i += 1; continue
        if l.startswith("|"):
            bloque = []
            while i < len(lineas) and lineas[i].startswith("|"):
                bloque.append(lineas[i]); i += 1
            filas = [[c.strip().replace("**", "").replace("`", "") for c in b.strip("|").split("|")] for b in bloque if not re.match(r"^\|[\s\-:|]+\|$", b)]
            tabla(d, filas[0], filas[1:])
            continue
        m = re.match(r"^(#+)\s+(.*)", l)
        if m:
            n = len(m.group(1))
            if n == 1:
                i += 1; continue  # el título del archivo ya va como encabezado de capítulo
            d.add_heading(m.group(2).replace("**", ""), level=min(3, n - 1 + nivel_base - 1))
            i += 1; continue
        limpio = l.replace("`", "")
        if limpio.startswith("> "):
            par = d.add_paragraph(); r = par.add_run(limpio[2:].replace("**", "")); r.italic = True; r.font.size = Pt(9)
        elif re.match(r"^\s*[-*] ", limpio):
            par = d.add_paragraph(style="List Bullet")
            agregar_md_inline(par, re.sub(r"^\s*[-*] ", "", limpio))
        elif re.match(r"^\d+\. ", limpio):
            par = d.add_paragraph(style="List Number")
            agregar_md_inline(par, re.sub(r"^\d+\. ", "", limpio))
        else:
            par = d.add_paragraph(); agregar_md_inline(par, limpio)
        i += 1

def agregar_md_inline(par, texto):
    for k, trozo in enumerate(re.split(r"\*\*", texto)):
        for t, opt in texto_con_pendientes(trozo):
            r = par.add_run(t)
            if k % 2 == 1:
                r.bold = True
            if opt.get("pend"):
                r.font.highlight_color = WD_COLOR_INDEX.YELLOW

# ---------- 2. Documento técnico de soporte ----------
def documento_tecnico():
    d = doc_base("Documento técnico de soporte",
                 "Propuestas de carácter general sobre las normas del suelo rural suburbano para la revisión del POT de Villavicencio (Acuerdo 287 de 2015) · Anexo A2 · Borrador del 11 de diciembre de 2026")
    d.add_heading("1. Objeto y alcance", level=1)
    p_txt(d, "Este documento sustenta las cinco propuestas que se presentan en el Anexo 1 «Formato Propuesta Comunidad» de la convocatoria pública de la Secretaría de Planeación (oficio 1100/1559 del 20 de noviembre de 2026). Sigue la estructura mínima que la convocatoria pide: marco normativo, metodología, análisis y soporte técnico. También atiende lo que exige el Decreto 1077 de 2015, modificado por el Decreto 1232 de 2020: soporte técnico para las propuestas que modifican elementos del POT.")
    p_txt(d, "Las propuestas son de carácter general: aplican a todas las Áreas de Actividad Vivienda y Turismo (AAV1) y a las Centralidades Suburbanas del municipio, y no a un predio en particular. No piden cambiar la clasificación del suelo ni aumentar la densidad fijada por Cormacarena.")
    d.add_heading("2. Metodología", level=1)
    for t in ["Descarga de los documentos oficiales de la biblioteca pública de la Alcaldía (Acuerdo 287 de 2015, planos oficiales del POT y Resolución PS-GJ 1.2.6.18.2053 de 2018 de Cormacarena).",
              "Lectura completa del Acuerdo 287 de 2015 y extracción de los artículos del suelo suburbano: usos (arts. 384 a 388), volumetría (art. 395), accesibilidad, cargas, cesiones y vías (arts. 396 a 399), perfiles viales (arts. 90 y 413) y red de ciclorrutas (arts. 109 y 121).",
              "Revisión del Plano 11 «Áreas de Actividad Suelo Rural» y de sus convenciones.",
              "Contraste con la norma nacional: Ley 388 de 1997, Ley 99 de 1993, Decreto 1077 de 2015 y Ley 1228 de 2008.",
              "Formulación de cada propuesta con seis elementos: situación actual, problema, norma aplicable, justificación técnica, modificación solicitada y beneficio."]:
        d.add_paragraph(t, style="List Number")
    d.add_heading("3. Marco normativo", level=1)
    md_a_doc(d, EXP / "03_ESTUDIOS_TECNICOS" / "01_MARCO_NORMATIVO_GENERAL.md", nivel_base=2)
    d.add_heading("4. Análisis y propuestas", level=1)
    for p in P:
        d.add_heading(f"Propuesta {p['id'][1]}. {p['titulo']}", level=2)
        p_txt(d, p["tema"] + ". Alcance: " + p["alcance"] + ".", "Tema: ")
        for et, k in (("Situación actual", "situacion"), ("Problema", "problema"), ("Justificación técnica", "justificacion"), ("Modificación solicitada", "modificacion"), ("Beneficio esperado", "beneficio"), ("Riesgos y condiciones", "riesgos")):
            d.add_heading(et, level=3)
            p_txt(d, p[k].replace("**", ""))
        d.add_heading("Norma aplicable", level=3)
        for n in p["norma"]:
            d.add_paragraph(n, style="List Bullet")
    d.add_heading("5. Figuras", level=1)
    for f, cap in (("Plano11_POT2015_sector_El_Cairo.png", "Plano 11 del POT 2015 (Áreas de Actividad Suelo Rural), sector El Cairo. Recorte sin escala, solo de referencia: a esta escala no se distingue un polígono con coordenadas para la Centralidad Suburbana (propuesta 2)."),
                   ("Plano11_POT2015_convenciones.png", "Convenciones del Plano 11: AAV1 Vivienda Rural y AAV2 Centralidad Suburbana, entre otras.")):
        d.add_picture(str(EXP / "03_ESTUDIOS_TECNICOS" / "figuras" / f), width=Cm(16))
        c = d.add_paragraph(cap); c.runs[0].italic = True; c.runs[0].font.size = Pt(8.5)
    d.add_heading("6. Advertencias", level=1)
    for t in ["Las propuestas son generales y no solicitan derechos para ningún predio en particular.",
              "Este documento no afirma que un uso esté permitido cuando la norma no lo dice expresamente. Señala los vacíos y propone aclararlos.",
              "Los asuntos ambientales (densidad y su forma de cálculo) requieren concertación con Cormacarena. Las alturas cerca del Aeropuerto Vanguardia dependen de la Aerocivil, y los trazados de vías nacionales, de la entidad nacional competente.",
              "Los datos del proponente y las firmas quedan PENDIENTES DE CONFIRMACIÓN. El equipo consultor no firma ni radica en nombre de los proponentes."]:
        d.add_paragraph(t, style="List Bullet")
    sal = EXP / "03_ESTUDIOS_TECNICOS" / "Documento_Tecnico_Soporte_A2.docx"
    d.save(sal)
    return sal

def carta():
    d = doc_base("", "")
    d.paragraphs[0].text = ""
    agregar_tramos(d.add_paragraph(), [("Villavicencio, ", {}), ("[fecha de radicación: " + PEND + "]", {"pend": True})])
    d.add_paragraph()
    for t, b in (("Señores", False), ("SECRETARÍA DE PLANEACIÓN MUNICIPAL", True), ("Dirección de Ordenamiento Territorial – Plan de Ordenamiento Territorial", True), ("Alcaldía de Villavicencio", False), ("Calle 40 No. 33-64, Centro · pot@villavicencio.gov.co", False), ("Villavicencio, Meta", False)):
        par = d.add_paragraph(); r = par.add_run(t); r.bold = b; par.paragraph_format.space_after = Pt(0)
    d.add_paragraph()
    agregar_tramos(d.add_paragraph(), [("Asunto: ", {"bold": True}), ("Propuesta de revisión y modificación del POT – propuestas o aportes. Convocatoria pública (oficio 1100/1559 del 20 de noviembre de 2026). Normas generales del suelo rural suburbano.", {})])
    d.add_paragraph("Respetados señores:")
    agregar_tramos(d.add_paragraph(), [("[NOMBRE COMPLETO O RAZÓN SOCIAL DEL REMITENTE: " + PEND + "]", {"pend": True}), (", identificado(a) con ", {}), ("[C.C. o NIT No.: " + PEND + "]", {"pend": True}), (", ", {}), ("[en nombre propio / como apoderado de los propietarios: " + PEND + "]", {"pend": True}),
                                         (", presento dentro del plazo de la convocatoria (23 de noviembre de 2026 a 25 de enero de 2027) una propuesta de carácter general sobre las normas del suelo rural suburbano para la revisión por vencimiento de vigencias de corto y mediano plazo y la modificación excepcional de norma urbanística del Plan de Ordenamiento Territorial (Acuerdo 287 de 2015), conforme a los artículos 4, 22 y 24 de la Ley 388 de 1997.", {})])
    d.add_paragraph("La propuesta contiene cinco aportes, aplicables a todas las Áreas de Actividad Vivienda y Turismo (AAV1) y a las Centralidades Suburbanas: (1) modificar el régimen de usos del AAV1; (2) fijar la localización estratégica de las Centralidades Suburbanas; (3) permitir 5 o más pisos de altura sin variar la densidad; (4) proyectar un sistema vial para el AAV1; y (5) incluir las ciclorrutas en las obligaciones urbanísticas y en las cesiones. Ninguno pide cambiar la clasificación del suelo ni aumentar la densidad fijada por Cormacarena.")
    d.add_paragraph("Adjunto el Anexo 1 «Formato Propuesta Comunidad» diligenciado, el documento técnico de soporte y los anexos que se relacionan en la lista adjunta, con sus folios. Solicito que la propuesta sea evaluada y respondida de manera motivada, como señala la convocatoria, y que se me informe el número de radicado.")
    d.add_paragraph("Cordialmente,")
    d.add_paragraph(); d.add_paragraph()
    agregar_tramos(d.add_paragraph(), [("[Firma del remitente: la pone el proponente]", {"pend": True})])
    agregar_tramos(d.add_paragraph(), [("[NOMBRE COMPLETO · C.C./NIT · dirección · correo · teléfono: " + PEND + "]", {"pend": True})])
    d.add_paragraph()
    agregar_tramos(d.add_paragraph(), [("Anexos: ", {"bold": True}), ("según la lista de anexos, ", {}), ("[número total de folios: " + PEND + "]", {"pend": True}), (".", {})])
    sal = EXP / "04_PROPUESTA_DILIGENCIADA" / "02_Carta_de_Presentacion_La_Coralina_BORRADOR.docx"
    d.save(sal)
    return sal

# ---------- 4. Matriz ----------
def matriz():
    import openpyxl
    from openpyxl.styles import Alignment, Font, PatternFill, Border, Side
    wb = openpyxl.Workbook()
    ws = wb.active; ws.title = "Matriz de propuestas"
    enc = ["No.", "Tema", "Propuesta", "Alcance en la revisión", "Situación actual", "Problema", "Norma aplicable", "Justificación técnica", "Modificación solicitada", "Beneficio", "Riesgos y condiciones", "Soportes (anexos)"]
    ws.append(["Matriz de propuestas · Normas generales del suelo suburbano · Revisión del POT de Villavicencio (Acuerdo 287 de 2015) · Borrador del 10-dic-2026"])
    ws.append(enc)
    for p in P:
        ws.append([p["id"], p["tema"], p["titulo"], p["alcance"], p["situacion"], p["problema"], "\n".join(p["norma"]), p["justificacion"], p["modificacion"], p["beneficio"], p["riesgos"].replace("**", ""), ", ".join(p["anexos"])])
    anchos = [6, 22, 32, 26, 55, 50, 38, 50, 60, 36, 40, 14]
    borde = Border(*(Side(style="thin", color="999999"),) * 4)
    for i, w in enumerate(anchos, start=1):
        ws.column_dimensions[openpyxl.utils.get_column_letter(i)].width = w
    ws["A1"].font = Font(bold=True, size=12); ws.merge_cells(start_row=1, start_column=1, end_row=1, end_column=len(enc))
    for c in ws[2]:
        c.font = Font(bold=True, color="FFFFFF"); c.fill = PatternFill("solid", fgColor="1F3A2E")
        c.alignment = Alignment(wrap_text=True, vertical="center"); c.border = borde
    for row in ws.iter_rows(min_row=3):
        for c in row:
            c.alignment = Alignment(wrap_text=True, vertical="top"); c.border = borde; c.font = Font(size=9)
    ws.freeze_panes = "C3"
    for hoja in (ws,):
        hoja.page_setup.orientation = "landscape"
        hoja.page_setup.paperSize = hoja.PAPERSIZE_LEGAL
        hoja.sheet_properties.pageSetUpPr.fitToPage = True
        hoja.page_setup.fitToWidth = 1
        hoja.page_setup.fitToHeight = 0
        hoja.print_title_rows = "2:2"
        hoja.page_margins.left = hoja.page_margins.right = 0.4
    ws.row_dimensions[2].height = 30
    wr = wb.create_sheet("Resumen para imprimir", 0)
    wr.append(["Resumen de propuestas · Normas generales del suelo suburbano · Revisión del POT de Villavicencio · Borrador del 10-dic-2026"])
    wr.append(["No.", "Tema", "Problema", "Modificación solicitada", "Norma aplicable", "Beneficio"])
    for p in P:
        wr.append([p["id"], p["tema"], p["problema"], p["modificacion"], "\n".join(p["norma"]), p["beneficio"]])
    for i, w in enumerate([5, 18, 48, 70, 34, 32], start=1):
        wr.column_dimensions[openpyxl.utils.get_column_letter(i)].width = w
    wr["A1"].font = Font(bold=True, size=11); wr.merge_cells("A1:F1")
    for c in wr[2]:
        c.font = Font(bold=True, color="FFFFFF"); c.fill = PatternFill("solid", fgColor="1F3A2E"); c.alignment = Alignment(wrap_text=True, vertical="center")
    for row in wr.iter_rows(min_row=3):
        for c in row:
            c.alignment = Alignment(wrap_text=True, vertical="top"); c.border = borde; c.font = Font(size=8)
    wr.page_setup.orientation = "landscape"; wr.page_setup.paperSize = wr.PAPERSIZE_LEGAL
    wr.sheet_properties.pageSetUpPr.fitToPage = True; wr.page_setup.fitToWidth = 1; wr.page_setup.fitToHeight = 0
    wr.print_title_rows = "2:2"
    ws2 = wb.create_sheet("Anexos")
    ws2.append(["Código", "Documento", "Estado", "Folios"])
    for a in ANX:
        ws2.append([a["id"], a["nombre"], a["estado"], PEND])
    for i, w in enumerate([8, 80, 40, 26], start=1):
        ws2.column_dimensions[openpyxl.utils.get_column_letter(i)].width = w
    for c in ws2[1]:
        c.font = Font(bold=True, color="FFFFFF"); c.fill = PatternFill("solid", fgColor="1F3A2E")
    for row in ws2.iter_rows(min_row=2):
        for c in row:
            c.alignment = Alignment(wrap_text=True, vertical="top")
    sal = EXP / "04_PROPUESTA_DILIGENCIADA" / "03_Matriz_de_Propuestas_La_Coralina.xlsx"
    wb.save(sal)
    return sal

# ---------- 5. Lista de anexos ----------
def lista_anexos():
    d = doc_base("Lista de anexos", "Propuesta de normas generales del suelo suburbano · Revisión del POT de Villavicencio · El número de folios se completa al foliar el expediente definitivo")
    tabla(d, ["Código", "Documento", "Estado", "Folios"], [[a["id"], a["nombre"], a["estado"], "[" + PEND + "]"] for a in ANX], [1.6, 9, 4.2, 2.4])
    d.add_heading("Cómo foliar", level=2)
    for t in ["Ordenar en este orden: carta de presentación (A1), Anexo 1 diligenciado y firmado, documento técnico (A2) y matriz (A3).",
              "Numerar a mano o con sello cada hoja, de la primera a la última, en la esquina superior derecha. Una hoja es un folio aunque esté impresa por las dos caras.",
              "Para la radicación digital, cada PDF lleva el prefijo de su número (01_, 02_…) y todos van en un solo archivo comprimido (.zip), como pide el numeral 3.1 de la convocatoria."]:
        d.add_paragraph(t, style="List Number")
    sal = EXP / "05_ANEXOS" / "00_Lista_de_Anexos_La_Coralina.docx"
    d.save(sal)
    return sal

if __name__ == "__main__":
    for f in (formato_oficial, documento_tecnico, carta, matriz, lista_anexos):
        print("OK", f())
