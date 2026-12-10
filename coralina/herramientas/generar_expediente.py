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
    poner_texto(r[4], "[" + PEND + ": «en nombre propio» o «en calidad de apoderado de los propietarios de los predios La Coralina 1 / Los Patios, Parte San Carlos y El Desquite, vereda El Cairo», según poder que se anexa]", pend=True)
    for k in (5, 6, 7):
        poner_texto(r[k], "")
    base = r[9]._r.rPr
    # 1. Objeto
    p1 = ps[11]
    obj = ("Solicitar que, dentro de la revisión por vencimiento de vigencias de corto y mediano plazo y de la modificación "
           "excepcional de norma urbanística del POT (Acuerdo 287 de 2015), se precisen y aclaren las normas del suelo suburbano "
           "de la vereda El Cairo que aplican a los predios La Coralina 1 / Los Patios, Parte San Carlos y El Desquite (área bruta "
           "preliminar 58,884 ha), para hacer viable un proyecto integral de vivienda campestre, alojamiento turístico, comercio de "
           "servicio a la vereda, recreación y conservación ambiental («La Coralina – Ciudad Natural»), dentro de los límites de "
           "densidad, ocupación y protección ambiental vigentes. La propuesta no pide cambiar la clasificación del suelo. Se presentan "
           "siete propuestas, sustentadas en el documento técnico del Anexo A4.")
    poner_texto(p1.runs[1], " " + obj)
    # 2. Caracterización social
    p2 = ps[12]
    poner_texto(p2.runs[2], " Vereda El Cairo, suelo rural suburbano del municipio de Villavicencio (Área de Actividad de Vivienda y Turismo, AAV1 Vivienda Rural, según el concepto de norma de los predios), en el sector del corredor hacia Restrepo y cerca del Aeropuerto Vanguardia.")
    base2 = p2.runs[2]._r.rPr
    items2 = [
        [("Número aproximado de habitantes y hogares de la vereda: ", {}), ("[" + PEND + ": dato DANE o de la JAC]", {"pend": True}), (". En los tres predios del proyecto: ", {}), ("[" + PEND + ": indicar si hay viviendas o trabajadores residentes]", {"pend": True}), (".", {})],
        [("Condiciones socioeconómicas: sector de vivienda campestre y fincas de recreo, con parcelaciones licenciadas desde 2016 en El Cairo y Cairo Alto (seguimiento del POT, MEPOT 2023, Tomo I cap. 3) y uso agropecuario. Estratificación: ", {}), ("[" + PEND + "]", {"pend": True}), (".", {})],
        [("Servicios públicos: no hay red pública de acueducto ni de alcantarillado en los predios. El POT exige autoabastecimiento (arts. 382, 405 y 408); las alternativas son un pozo con concesión de Cormacarena y PTAR propia, o los acueductos veredales La Poyata y Vanguardia. Energía, gas y aseo: ", {}), ("[" + PEND + "]", {"pend": True}), (".", {})],
        [("Vías y equipamientos: el polígono colinda al sur con la vía veredal de El Cairo y al occidente con una vía nacional proyectada (trazado de la Concesión Vial de los Llanos, que el proyecto identifica como Catama – Puente Amarillo, ANI) sin adoptar en el Acuerdo 287; la vía nacional a Restrepo (Marginal de la Selva, ruta 65, POT arts. 87 y 410) es el corredor del sector; equipamientos educativos campestres en Cairo Alto. Equipamientos de salud y comunitarios cercanos: ", {}), ("[" + PEND + "]", {"pend": True}), (".", {})],
        [("Formas de organización comunitaria: ", {}), ("[" + PEND + ": Junta de Acción Comunal de la vereda El Cairo u otras organizaciones]", {"pend": True}), (".", {})],
    ]
    ult = p2
    for it in items2:
        ult = parrafo_despues(ult, [("• ", {})] + it, base2, sangria=Cm(0.6))
    # 3. Problemáticas
    p3 = ps[13]
    for k in range(7, len(p3.runs)):
        poner_texto(p3.runs[k], "")
    poner_texto(p3.runs[7], " Se identifican siete problemáticas en el POT vigente que afectan a los predios y a la vereda. Cada una se desarrolla en el Anexo A4.")
    base3 = p3.runs[2]._r.rPr
    ult = p3
    for p in P:
        normas = "; ".join(p["norma"])
        ult = parrafo_despues(ult, [(f"{p['id'][1]}. {p['tema']}. ", {"bold": True}), (p["problema"], {}), (f" (Norma: {normas}.)", {"italic": True})], base3, sangria=Cm(0.6))
    # 4. Propuestas
    p4 = ps[14]
    poner_texto(p4.runs[3], " Área o polígono de aplicación: " + DATOS["poligono"].split(" Matrículas")[0] + " ")
    agregar_tramos(p4, [("Matrículas inmobiliarias: 230-38893 (El Desquite), 230-20601 (Los Patios / La Coralina) y 230-42278 (Parte San Carlos) ", {}), ("[" + PEND + " con los certificados de tradición]", {"pend": True}), (". Cédulas catastrales: ", {}), ("[" + PEND + "]", {"pend": True}), (". Para cada problemática se propone:", {})], p4.runs[3]._r.rPr)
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
    d.core_properties.title = "Propuesta revisión POT Villavicencio – La Coralina (borrador para firma)"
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
    pie.text = "La Coralina – Ciudad Natural · Propuesta revisión POT Villavicencio · Borrador para revisión y firma, sin validez hasta que lo firme el proponente"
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
                 "Propuesta de La Coralina – Ciudad Natural para la revisión del POT de Villavicencio (Acuerdo 287 de 2015) · Anexo A4 · Borrador del 10 de diciembre de 2026")
    d.add_heading("1. Objeto y alcance", level=1)
    p_txt(d, "Este documento sustenta las siete propuestas que se presentan en el Anexo 1 «Formato Propuesta Comunidad» de la convocatoria pública de la Secretaría de Planeación (oficio 1100/1559 del 20 de noviembre de 2026). Sigue la estructura mínima que la convocatoria pide a gremios, organizaciones y academia: marco normativo, metodología, análisis y soporte técnico. También atiende lo que exige el Decreto 1077 de 2015, modificado por el Decreto 1232 de 2020: soporte técnico para las propuestas que modifican elementos del POT.")
    p_txt(d, "Las propuestas se mantienen dentro del alcance de la revisión: no piden cambiar la clasificación del suelo ni aumentar la densidad fijada por Cormacarena. Piden precisar y aclarar normas urbanísticas generales del suelo suburbano y su cartografía.")
    d.add_heading("2. Metodología", level=1)
    for t in ["Descarga de los documentos oficiales de la biblioteca pública de la Alcaldía, con su huella SHA-256 (carpetas 01 y 02 del expediente).",
              "Lectura completa del Acuerdo 287 de 2015 y extracción de los artículos aplicables al suelo suburbano, el sistema de soporte ambiental, la gestión del riesgo, la movilidad, los instrumentos y la cartografía.",
              "Revisión visual del Plano 11 «Áreas de Actividad Suelo Rural» en el sector de El Cairo y de sus convenciones.",
              "Contraste con la norma nacional (Ley 388 de 1997, Ley 99 de 1993, Decretos 1076 y 1077 de 2015, Ley 1228 de 2008 y Decreto-Ley 2811 de 1974) y con la Resolución PS-GJ 1.2.6.18.2053 de 2018 de Cormacarena.",
              "Revisión de los antecedentes del proyecto (topografía de julio de 2026 y concepto de norma urbanística de los predios del 17 de noviembre de 2026, contrastado artículo por artículo con el Acuerdo 287 y la norma nacional). Cada cifra se marca CONFIRMADO, PROBABLE, POR CONFIRMAR o PENDIENTE.",
              "Formulación de cada propuesta con seis elementos: situación actual, problema, norma aplicable, justificación técnica, modificación solicitada y beneficio."]:
        d.add_paragraph(t, style="List Number")
    d.add_heading("3. Marco normativo", level=1)
    md_a_doc(d, EXP / "03_ESTUDIOS_TECNICOS" / "01_MARCO_NORMATIVO.md", nivel_base=2)
    d.add_heading("4. Antecedentes y cuadro de áreas", level=1)
    md_a_doc(d, EXP / "03_ESTUDIOS_TECNICOS" / "02_ANTECEDENTES_Y_CUADRO_DE_AREAS.md", nivel_base=2)
    d.add_heading("5. Análisis y propuestas", level=1)
    for p in P:
        d.add_heading(f"Propuesta {p['id'][1]}. {p['titulo']}", level=2)
        p_txt(d, p["tema"] + ". Alcance: " + p["alcance"] + ".", "Tema: ")
        for et, k in (("Situación actual", "situacion"), ("Problema", "problema"), ("Justificación técnica", "justificacion"), ("Modificación solicitada", "modificacion"), ("Beneficio esperado", "beneficio"), ("Riesgos y condiciones", "riesgos")):
            d.add_heading(et, level=3)
            p_txt(d, p[k].replace("**", ""))
        d.add_heading("Norma aplicable", level=3)
        for n in p["norma"]:
            d.add_paragraph(n, style="List Bullet")
        p_txt(d, ", ".join(p["anexos"]), "Soportes: ")
    d.add_heading("6. Figuras", level=1)
    for f, cap in (("Plano11_POT2015_sector_El_Cairo.png", "Plano 11 del POT 2015 (Áreas de Actividad Suelo Rural), sector El Cairo, entre la vía nacional a Restrepo (rojo) y el río Guatiquía. Recorte sin escala, solo de referencia. El concepto de norma de los predios (anexo A3) muestra el polígono sobre este plano, todo en AAV1 Vivienda Rural."),
                   ("Plano11_POT2015_convenciones.png", "Convenciones del Plano 11: AAV1 Vivienda Rural, AAV2 Centralidad Suburbana y Zonificación POMCA, entre otras.")):
        d.add_picture(str(EXP / "03_ESTUDIOS_TECNICOS" / "figuras" / f), width=Cm(16))
        c = d.add_paragraph(cap); c.runs[0].italic = True; c.runs[0].font.size = Pt(8.5)
    d.add_heading("7. Advertencias", level=1)
    for t in ["Las cifras de área son preliminares. Requieren corrección de áreas y linderos y la delimitación ambiental de Cormacarena.",
              "Este documento no afirma que un uso esté permitido cuando la norma no lo dice expresamente. Señala los vacíos y propone aclararlos.",
              "Los conceptos de la Curaduría orientan, pero no otorgan derechos. La delimitación ambiental le corresponde a Cormacarena.",
              "Los datos del proponente y las firmas quedan PENDIENTES DE CONFIRMACIÓN. El equipo consultor no firma ni radica en nombre de los propietarios."]:
        d.add_paragraph(t, style="List Bullet")
    sal = EXP / "03_ESTUDIOS_TECNICOS" / "Documento_Tecnico_Soporte_La_Coralina_A4.docx"
    d.save(sal)
    return sal

# ---------- 3. Carta remisoria ----------
def carta():
    d = doc_base("", "")
    d.paragraphs[0].text = ""
    agregar_tramos(d.add_paragraph(), [("Villavicencio, ", {}), ("[fecha de radicación: " + PEND + "]", {"pend": True})])
    d.add_paragraph()
    for t, b in (("Señores", False), ("SECRETARÍA DE PLANEACIÓN MUNICIPAL", True), ("Dirección de Ordenamiento Territorial – Plan de Ordenamiento Territorial", True), ("Alcaldía de Villavicencio", False), ("Calle 40 No. 33-64, Centro · pot@villavicencio.gov.co", False), ("Villavicencio, Meta", False)):
        par = d.add_paragraph(); r = par.add_run(t); r.bold = b; par.paragraph_format.space_after = Pt(0)
    d.add_paragraph()
    agregar_tramos(d.add_paragraph(), [("Asunto: ", {"bold": True}), ("Propuesta de revisión y modificación del POT – propuestas o aportes. Convocatoria pública (oficio 1100/1559 del 20 de noviembre de 2026). Proyecto La Coralina – Ciudad Natural, vereda El Cairo.", {})])
    d.add_paragraph("Respetados señores:")
    agregar_tramos(d.add_paragraph(), [("[NOMBRE COMPLETO O RAZÓN SOCIAL DEL REMITENTE: " + PEND + "]", {"pend": True}), (", identificado(a) con ", {}), ("[C.C. o NIT No.: " + PEND + "]", {"pend": True}), (", ", {}), ("[en nombre propio / como apoderado de los propietarios: " + PEND + "]", {"pend": True}),
                                         (", presento dentro del plazo de la convocatoria (23 de noviembre de 2026 a 25 de enero de 2027) la propuesta de los predios La Coralina 1 / Los Patios, Parte San Carlos y El Desquite, de la vereda El Cairo, para la revisión por vencimiento de vigencias de corto y mediano plazo y la modificación excepcional de norma urbanística del Plan de Ordenamiento Territorial (Acuerdo 287 de 2015), conforme a los artículos 4, 22 y 24 de la Ley 388 de 1997.", {})])
    d.add_paragraph("La propuesta contiene siete aportes: (1) delimitar la Centralidad Suburbana de El Cairo; (2) aclarar la compatibilidad de los usos turísticos, residenciales y recreativos; (3) fijar reglas para proyectos integrales de varios predios; (4) proteger y dar uso sostenible a las áreas ambientales; (5) precisar las afectaciones viales; (6) precisar la cartografía de los determinantes ambientales; y (7) aclarar normas para dar seguridad jurídica. Ninguno pide cambiar la clasificación del suelo ni aumentar la densidad fijada por Cormacarena.")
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
    ws.append(["Matriz de propuestas · La Coralina – Ciudad Natural · Revisión del POT de Villavicencio (Acuerdo 287 de 2015) · Borrador del 10-dic-2026"])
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
    wr.append(["Resumen de propuestas · La Coralina – Ciudad Natural · Revisión del POT de Villavicencio · Borrador del 10-dic-2026"])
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
    ws3 = wb.create_sheet("Cuadro de áreas")
    filas = [["Concepto", "Encargo (ha)", "Concepto de norma (ha)", "Estado"],
             ["Área bruta", 58.884, 58.88, "PROBABLE"],
             ["Afectación vial", 1.2658, 0, "POR CONFIRMAR"],
             ["Quebradas y caños (rondas)", 0, 4.91, "POR CONFIRMAR"],
             ["Zona POMCA", 6.6903, 6.69, "PROBABLE"],
             ["Reserva forestal", 5.6988, 5.70, "PROBABLE (el tipo de figura, POR CONFIRMAR)"],
             ["Área restante", "=B2-B3-B4-B5-B6", "=C2-C3-C4-C5-C6", "POR CONFIRMAR"],
             ["Viviendas a 5 viv/ha sobre el área bruta", "=ROUNDDOWN(B2*5,0)", "=ROUNDDOWN(C2*5,0)", "Depende de la Res. 1682/2022 (PENDIENTE)"],
             ["Viviendas a 5 viv/ha sobre el área restante", "=ROUNDDOWN(B7*5,0)", "=ROUNDDOWN(C7*5,0)", "Alternativa si se exige el área neta"],
             ["Ocupación máxima del 30 % sobre el área bruta", "=B2*0.3", "=C2*0.3", "Referencia"],
             ["Ocupación máxima del 30 % sobre el área restante", "=B7*0.3", "=C7*0.3", "Referencia"]]
    for f in filas:
        ws3.append(f)
    for i, w in enumerate([46, 16, 22, 44], start=1):
        ws3.column_dimensions[openpyxl.utils.get_column_letter(i)].width = w
    for c in ws3[1]:
        c.font = Font(bold=True, color="FFFFFF"); c.fill = PatternFill("solid", fgColor="1F3A2E")
    for row in ws3.iter_rows(min_row=2, min_col=2, max_col=3):
        for c in row:
            c.number_format = "#,##0.0000"
    for r in (8, 9):
        for col in (2, 3):
            ws3.cell(row=r, column=col).number_format = "0"
    sal = EXP / "04_PROPUESTA_DILIGENCIADA" / "03_Matriz_de_Propuestas_La_Coralina.xlsx"
    wb.save(sal)
    return sal

# ---------- 5. Lista de anexos ----------
def lista_anexos():
    d = doc_base("Lista de anexos", "Propuesta de La Coralina – Ciudad Natural · Revisión del POT de Villavicencio · El número de folios se completa al foliar el expediente definitivo")
    tabla(d, ["Código", "Documento", "Estado", "Folios"], [[a["id"], a["nombre"], a["estado"], "[" + PEND + "]"] for a in ANX], [1.6, 9, 4.2, 2.4])
    d.add_heading("Cómo foliar", level=2)
    for t in ["Ordenar en este orden: carta de presentación, Anexo 1 diligenciado y firmado, y luego los anexos A1 a A9.",
              "Numerar a mano o con sello cada hoja, de la primera a la última, en la esquina superior derecha. Una hoja es un folio aunque esté impresa por las dos caras.",
              "Para la radicación digital, cada PDF lleva el prefijo de su número (01_, 02_…) y todos van en un solo archivo comprimido (.zip), como pide el numeral 3.1 de la convocatoria."]:
        d.add_paragraph(t, style="List Number")
    sal = EXP / "05_ANEXOS" / "00_Lista_de_Anexos_La_Coralina.docx"
    d.save(sal)
    return sal

if __name__ == "__main__":
    for f in (formato_oficial, documento_tecnico, carta, matriz, lista_anexos):
        print("OK", f())
