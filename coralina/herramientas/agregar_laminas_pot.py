#!/usr/bin/env python3
"""Agrega al final de la presentación «Concepto de norma» la sección sobre la
revisión del POT (oportunidad y lo que exige sustentarla ante Planeación).

Uso:
    python3 agregar_laminas_pot.py original.pptx salida.pptx

Las láminas nuevas copian los estilos de las láminas existentes (tarjetas,
cuadros numerados, fondo verde), así que se ven iguales al resto del informe.
"""
import copy
import sys
import tempfile
from pathlib import Path

from lxml import etree
from PIL import Image
from pptx import Presentation
from pptx.dml.color import RGBColor
from pptx.enum.shapes import MSO_SHAPE
from pptx.util import Inches, Pt

IMG = Path(__file__).resolve().parent.parent / "presentaciones" / "img"
A = "{http://schemas.openxmlformats.org/drawingml/2006/main}"

PIE = "LA CORALINA · Revisión del POT"


class Armador:
    def __init__(self, prs):
        self.prs = prs
        self.fuente = list(prs.slides)
        self.layout = self.fuente[2].slide_layout

    def forma(self, n_lamina, nombre):
        for sh in self.fuente[n_lamina - 1].shapes:
            if sh.name == nombre:
                return sh
        raise KeyError(f"lámina {n_lamina}: {nombre}")

    def nueva(self, fondo_de):
        s = self.prs.slides.add_slide(self.layout)
        for sh in list(s.shapes):
            sh._element.getparent().remove(sh._element)
        bg = self.fuente[fondo_de - 1]._element.cSld.bg
        if bg is not None:
            s._element.cSld.insert(0, copy.deepcopy(bg))
        self.s = s
        self.sig_id = 2
        return s

    def copiar(self, n_lamina, nombre, x=None, y=None, w=None, h=None, texto=None):
        el = copy.deepcopy(self.forma(n_lamina, nombre)._element)
        self.s.shapes._spTree.append(el)
        sh = self.s.shapes[-1]
        el.xpath("./*[1]/p:cNvPr")[0].set("id", str(100 + self.sig_id))
        self.sig_id += 1
        # Sin la reducción automática de letra que traía la forma original.
        for af in el.iter("{http://schemas.openxmlformats.org/drawingml/2006/main}normAutofit"):
            af.attrib.pop("fontScale", None)
            af.attrib.pop("lnSpcReduction", None)
        if x is not None:
            sh.left = Inches(x)
        if y is not None:
            sh.top = Inches(y)
        if w is not None:
            sh.width = Inches(w)
        if h is not None:
            sh.height = Inches(h)
        if texto is not None:
            poner_texto(sh, texto)
        return sh

    def pie(self, n_lamina_estilo, numero):
        self.copiar(n_lamina_estilo, "Text " + str(self._ultimo(n_lamina_estilo, -2)), texto=PIE)
        sh = self.copiar(n_lamina_estilo, "Text " + str(self._ultimo(n_lamina_estilo, -1)), texto=str(numero))
        sh.width = Inches(0.4)
        sh.left = Inches(12.45 - 0.4)
        for p in sh.text_frame.paragraphs:
            p.alignment = 3  # derecha

    def _ultimo(self, n, k):
        nombres = [sh.name for sh in self.fuente[n - 1].shapes if sh.name.startswith("Text ")]
        return int(nombres[k].split()[1])

    def foto(self, nombre, x, y, w, h, foco=(0.5, 0.5), redondo=False):
        """Pone una imagen recortada a la proporción del cuadro (sin deformarla)."""
        im = Image.open(IMG / nombre).convert("RGB")
        W, H = im.size
        meta = w / h
        if W / H > meta:
            nw = int(H * meta)
            x0 = int(min(max((W - nw) * foco[0], 0), W - nw))
            im = im.crop((x0, 0, x0 + nw, H))
        else:
            nh = int(W / meta)
            y0 = int(min(max((H - nh) * foco[1], 0), H - nh))
            im = im.crop((0, y0, W, y0 + nh))
        tmp = Path(tempfile.mkdtemp()) / (Path(nombre).stem + ".jpg")
        im.save(tmp, quality=88)
        pic = self.s.shapes.add_picture(str(tmp), Inches(x), Inches(y), Inches(w), Inches(h))
        if redondo:
            pic.auto_shape_type = MSO_SHAPE.ROUNDED_RECTANGLE
            geo = pic._element.spPr.find(A + "prstGeom")
            av = geo.find(A + "avLst")
            gd = etree.SubElement(av, A + "gd")
            gd.set("name", "adj")
            gd.set("fmla", "val 3000")
        return pic

    def velo(self, x, y, w, h, color="1E3B26", opacidad=60):
        """Rectángulo de color con transparencia, para leer texto sobre una foto."""
        r = self.s.shapes.add_shape(MSO_SHAPE.RECTANGLE, Inches(x), Inches(y), Inches(w), Inches(h))
        r.fill.solid()
        r.fill.fore_color.rgb = RGBColor.from_string(color)
        r.line.fill.background()
        r.shadow.inherit = False
        clr = r._element.spPr.find(A + "solidFill").find(A + "srgbClr")
        alpha = etree.SubElement(clr, A + "alpha")
        alpha.set("val", str(opacidad * 1000))
        return r

    def notas(self, texto):
        self.s.notes_slide.notes_text_frame.text = texto


def poner_texto(sh, texto):
    """Cambia el texto conservando el formato del primer párrafo y del primer tramo."""
    tf = sh.text_frame
    p0 = tf.paragraphs[0]
    for p in tf.paragraphs[1:]:
        p._p.getparent().remove(p._p)
    runs = p0.runs
    for r in runs[1:]:
        r._r.getparent().remove(r._r)
    runs[0].text = texto


def construir(prs):
    a = Armador(prs)
    n = len(a.fuente)
    num = iter(range(n + 1, n + 50))

    # ---------------------------------------------------------------- Apertura con foto del predio
    a.nueva(15)
    a.foto("predio-paisaje.jpg", 0, 0, 13.333, 7.5, foco=(0.5, 0.6))
    a.velo(0, 0, 13.333, 7.5, opacidad=66)
    a.copiar(15, "Text 0", texto="UNA OPORTUNIDAD PARA EL SECTOR")
    a.copiar(15, "Text 1", w=10.5, texto="La revisión del POT puede mejorar las reglas de El Cairo")
    a.copiar(15, "Text 2", w=9.5, texto="Una introducción: qué se podría proponer y qué exige sustentarlo ante Planeación")
    a.copiar(6, "Text 7", y=6.86, w=6.0, texto="Foto: paisaje del predio, quebradas y bosque")
    next(num)
    a.notas(
        "Hasta aquí, lo que ya sabemos de la tierra y de la norma. Ahora queremos hablarles de una oportunidad que "
        "abrió la Alcaldía y que puede mejorar las reglas de todo el sector de El Cairo, incluidos estos predios. "
        "No la vamos a presentar hoy: queremos que la conozcan y decidan."
    )

    # ---------------------------------------------------------------- La convocatoria + Plano 11
    a.nueva(6)
    a.copiar(6, "Text 0", texto="LA CONVOCATORIA · REVISIÓN DEL POT 2026–2027")
    a.copiar(6, "Text 1", w=11.6, h=1.2, texto="Villavicencio está revisando su POT y la comunidad puede proponer")
    a.copiar(6, "Text 2", y=2.55, texto="25 ene")
    a.copiar(6, "Text 3", y=3.95, w=5.4, h=0.62, texto="de 2027, 11:59 p. m.: cierre de la convocatoria de Planeación (oficio 1100/1559 del 20-nov-2026)")
    a.copiar(6, "Text 6", y=4.85, w=5.4, h=0.9, texto="Solo se reciben propuestas de carácter general, con soporte técnico (Decreto 1077 de 2015, modificado por el Decreto 1232 de 2020). No se piden cosas para un predio en particular.")
    a.foto("plano-11-pot.jpg", 7.0, 2.45, 5.45, 3.9, redondo=True)
    a.copiar(6, "Text 6", x=7.0, y=6.5, w=5.45, h=0.5, texto="Plano 11 del POT: el sector es Vivienda Rural (AAV1)")
    a.pie(6, next(num))
    a.notas(
        "La Alcaldía abrió la revisión del POT: el plan que fija las reglas que acabamos de ver. Por un tiempo limitado, "
        "la comunidad puede proponer cambios. La convocatoria la abrió la Secretaría de Planeación con el oficio 1100/1559 "
        "del 20 de noviembre de 2026 y cierra el 25 de enero de 2027 a las 11:59 de la noche; lo prudente es radicar a más "
        "tardar el 22 de enero. Solo se aceptan propuestas generales, que sirvan para todo el suelo suburbano, y toda "
        "propuesta que cambie el POT necesita soporte técnico. En el mapa ven el Plano 11 del POT con los predios "
        "dibujados: todo el sector aparece como vivienda rural, AAV1."
    )

    # ---------------------------------------------------------------- Qué se podría proponer
    a.nueva(11)
    a.copiar(11, "Text 0", texto="QUÉ SE PODRÍA PROPONER · ACUERDO 287 DE 2015")
    a.copiar(11, "Text 1", texto="Cinco ajustes que mejorarían las reglas del sector")
    temas = [
        ("1 · Usos del área de vivienda", "Alojamiento rural, restaurantes y recreación de bajo impacto (art. 385)"),
        ("2 · Centralidad de El Cairo", "Ubicarla con un polígono y criterios claros (arts. 387 y 388)"),
        ("3 · Altura", "De 4 a 5 pisos, sin cambiar la densidad ni la ocupación (art. 395)"),
        ("4 · Sistema vial suburbano", "Vías paralelas continuas y accesos cada 300 m (arts. 396 y 413)"),
        ("5 · Ciclorrutas", "Que cuenten dentro de las cesiones de zona verde (arts. 397 y 398)"),
    ]
    xs = [0.90, 4.78, 8.67]
    for i, (tit, txt) in enumerate(temas):
        x, y = xs[i % 3], 2.08 + (i // 3) * 1.62
        a.copiar(11, "Shape 2", x=x, y=y, h=1.42)
        a.copiar(11, "Text 3", x=x + 0.20, y=y + 0.18, texto=tit)
        a.copiar(11, "Text 4", x=x + 0.20, y=y + 0.52, h=0.75, texto=txt)
    x, y = xs[2], 2.08 + 1.62
    a.copiar(11, "Shape 11", x=x, y=y, h=1.42)
    a.copiar(11, "Text 12", x=x + 0.20, y=y + 0.18, texto="Reglas para todos")
    a.copiar(11, "Text 13", x=x + 0.20, y=y + 0.52, h=0.75, texto="Ninguna pide cambiar la clasificación del suelo, subir la densidad ni construir en zonas protegidas")
    a.copiar(10, "Text 27", y=5.45, texto="Son temas POR PROPONER: la Alcaldía decide si los incluye en la revisión.")
    a.pie(11, next(num))
    a.notas(
        "Estos son los cinco temas que identificamos al leer completo el Acuerdo 287. Primero, que el área de vivienda "
        "y turismo nombre con claridad usos como el alojamiento rural, los restaurantes campestres y la recreación de "
        "bajo impacto. Segundo, que la centralidad suburbana de El Cairo tenga un polígono y criterios de ubicación, "
        "porque hoy el POT la menciona sin dibujarla. Tercero, permitir 5 pisos sin aumentar la densidad ni lo construido "
        "en el terreno. Cuarto, un sistema de vías paralelas para el suelo suburbano, con una sola regla de accesos cada "
        "300 metros, porque el POT dice 200 y el decreto nacional 300. Quinto, que las ciclorrutas cuenten dentro de las "
        "cesiones. Son temas generales: benefician a todo el sector, y también a estos predios."
    )

    # ---------------------------------------------------------------- Imágenes de referencia
    a.nueva(2)
    a.copiar(11, "Text 0", texto="IMÁGENES DE REFERENCIA · OTROS PROYECTOS")
    a.copiar(11, "Text 1", texto="Así se ven usos que la revisión podría ordenar")
    refs = [
        ("ref-comercio-arboles.jpg", (0.5, 0.45), "Comercio entre árboles", "Locales bajo cubiertas livianas, con sombra y zonas verdes (temas 1 y 2)"),
        ("ref-comercio-abierto.jpg", (0.5, 0.5), "Centro comercial abierto", "Comercio al aire libre, con jardines y recorridos peatonales (tema 2)"),
        ("ref-edificio-bajo.jpg", (0.5, 0.5), "Edificio bajo con comercio", "Pocos pisos, terrazas con plantas y locales en el primer piso (tema 3)"),
    ]
    for k, (img, foco, tit, txt) in enumerate(refs):
        x = xs[k]
        a.foto(img, x, 2.08, 3.76, 2.75, foco=foco, redondo=True)
        a.copiar(11, "Text 3", x=x, y=5.0, w=3.76, texto=tit)
        a.copiar(11, "Text 4", x=x, y=5.34, w=3.76, h=0.5, texto=txt)
    a.copiar(10, "Text 27", y=6.15, texto="Son imágenes de otros proyectos: no son el diseño de La Coralina ni algo que el POT permita hoy.")
    a.pie(2, next(num))
    a.notas(
        "Para que nos imaginemos de qué hablamos, tres imágenes de otros proyectos. Ojo: no son el diseño de La Coralina "
        "ni algo que hoy esté permitido; son ejemplos del tipo de lugar que las propuestas buscarían ordenar. Comercio y "
        "servicios entre árboles, con sombra y zonas verdes; un centro comercial abierto, como el que imaginamos para la "
        "centralidad; y un edificio bajo, de pocos pisos, con locales en el primer piso, que es lo que la propuesta de "
        "altura permitiría sin aumentar el número de viviendas."
    )

    # ---------------------------------------------------------------- Las seis piezas
    a.nueva(2)
    a.copiar(10, "Text 0", texto="CÓMO SE SUSTENTA ANTE PLANEACIÓN")
    a.copiar(10, "Text 1", texto="Cada propuesta se sustenta con seis piezas")
    piezas = [
        ("Seguimiento y evaluación", "Cómo se han aplicado las normas que se quieren cambiar, con la metodología del Ministerio de Vivienda"),
        ("Sustento legal", "Las leyes y decretos que permiten el cambio: Ley 388 de 1997 y Decreto 1077 de 2015"),
        ("Sustento técnico", "Los análisis que muestran que el cambio es necesario y viable"),
        ("Articulado y planos", "El nuevo texto de cada artículo y, donde haga falta, el plano ajustado (por ejemplo, el sistema vial)"),
        ("Memoria justificativa", "El documento que explica por qué se propone el cambio, para qué y con qué efectos"),
        ("Estudios de soporte", "Los estudios técnicos que respaldan cada punto: ambiente, riesgo, movilidad"),
    ]
    for i, (tit, txt) in enumerate(piezas):
        x, y = xs[i % 3], 2.02 + (i // 3) * 2.13
        a.copiar(10, "Shape 2", x=x, y=y, w=3.76, h=1.98)
        a.copiar(10, "Text 3", x=x + 0.22, y=y + 0.20, w=0.6, texto=str(i + 1))
        a.copiar(10, "Text 4", x=x + 0.22, y=y + 0.66, w=3.3, h=0.32, texto=tit)
        a.copiar(10, "Text 5", x=x + 0.22, y=y + 1.04, w=3.3, h=0.85, texto=txt)
    a.pie(10, next(num))
    a.notas(
        "Una propuesta no basta con escribirla: hay que sustentarla ante la Secretaría de Planeación. Son seis piezas. "
        "Uno, un documento de seguimiento y evaluación que muestre cómo se han aplicado las normas que queremos cambiar; "
        "se hace con la metodología que expidió el Ministerio de Vivienda. En San Benito, en 2018, este documento lo aportó "
        "el Municipio como punto de partida; hay que confirmar con Planeación si esta vez también lo entrega. Dos, el sustento legal: las normas que permiten "
        "el cambio. Tres, el sustento técnico: los análisis que demuestran que el cambio es necesario y viable. Cuatro, "
        "la propuesta de modificación del articulado, es decir, cómo quedaría el texto de cada artículo, con el ajuste "
        "de la cartografía donde sea necesario, por ejemplo en el sistema vial. Cinco, la memoria justificativa, que "
        "explica el porqué y los efectos. Y seis, los estudios de soporte. Es un trabajo técnico completo, no un formulario."
    )

    # ---------------------------------------------------------------- Antecedente: San Benito 2018
    a.nueva(11)
    a.copiar(11, "Text 0", texto="UN ANTECEDENTE EN VILLAVICENCIO · SAN BENITO, 2018")
    a.copiar(11, "Text 1", texto="San Benito armó una propuesta así en 2018")
    antecedente = [
        (None, "1 · Seguimiento y evaluación", "Lo aportó el Municipio como punto de partida"),
        (True, "2 · Sustento legal", "Sí: Constitución, Ley 388 y Decretos 4002 y 1077"),
        (True, "3 · Sustento técnico", "Sí: encuesta, mapa de ruido, riñas y delitos"),
        (True, "4 · Articulado y planos", "Sí: art. 236 y Plano 11D, sin las reglas de 2020"),
        (False, "5 · Memoria justificativa", "Solo una justificación corta"),
        (True, "6 · Estudios de soporte", "Sí: encuesta en 673 predios, como anexo"),
    ]
    for i, (tenia, tit, txt) in enumerate(antecedente):
        x, y = xs[i % 3], 2.08 + (i // 3) * 1.30
        caja, t1, t2 = ("Shape 2", "Text 3", "Text 4") if tenia is not False else ("Shape 14", "Text 15", "Text 16")
        a.copiar(11, caja, x=x, y=y, h=1.15)
        a.copiar(11, t1, x=x + 0.20, y=y + 0.18, texto=tit)
        a.copiar(11, t2, x=x + 0.20, y=y + 0.52, h=0.5, texto=txt)
    a.copiar(10, "Text 27", y=4.85, h=0.3, texto="Verde: lo traía o lo aportó el Municipio. Blanco: venía incompleto.")
    a.copiar(4, "Text 0", y=5.35, w=11.55, texto="LO QUE NOS ENSEÑA")
    a.copiar(10, "Text 5", x=0.89, y=5.7, w=11.55, h=0.8, texto="La presentaron la Junta de Acción Comunal del barrio y una corporación urbana, con el respaldo de los vecinos (Ley 388, art. 22). Pedía un cambio para un solo barrio; hoy solo se reciben propuestas generales.")
    a.pie(11, next(num))
    a.notas(
        "Esto ya se ha hecho en Villavicencio. En 2018, la Junta de Acción Comunal del barrio San Benito, con la "
        "Corporación Observatorio Urbano Orinoquia Tres, presentó una propuesta para cambiar la zona de bares y "
        "discotecas del barrio. Traía sustento legal, sustento técnico con una encuesta en 673 predios, el texto del "
        "artículo 236 y el plano 11D modificado. El documento de seguimiento y evaluación no lo hicieron ellos: lo aportó "
        "el Municipio como insumo y punto de partida. Lo que sí le faltó fue una memoria justificativa completa, y sus "
        "planos no seguían reglas de cartografía, porque el Decreto 1232 llegó en 2020. Para nosotros eso deja una "
        "pregunta para Planeación: si en esta convocatoria el Municipio también entrega el seguimiento como insumo. Ya "
        "existe uno, el del MEPOT de 2023; si lo entregan, el trabajo se reduce. Dos lecciones más: la propuesta tuvo el respaldo de la comunidad, a través de la Junta de Acción "
        "Comunal, que la Ley 388 en su artículo 22 reconoce también para las veredas; y se apoyó en datos propios. "
        "Una diferencia: San Benito pedía algo para un solo barrio, y la convocatoria de ahora solo recibe propuestas "
        "generales. No sabemos si se la aprobaron, así que la usamos como ejemplo de cómo se arma, no de resultado."
    )

    # ---------------------------------------------------------------- Cartografía + levantamiento
    a.nueva(8)
    a.copiar(8, "Text 0", texto="LOS PLANOS · DECRETO 1232 DE 2020")
    a.copiar(8, "Text 1", texto="Los planos de la propuesta siguen reglas nacionales")
    reglas = [
        ("Base oficial", "Sobre la cartografía oficial y el sistema de coordenadas oficial del país"),
        ("Escala según el suelo", "Cada tipo de suelo tiene un nivel de detalle mínimo; el suburbano es suelo rural"),
        ("Formato digital", "Información geográfica digital, con sus datos descriptivos, no solo un dibujo"),
    ]
    for k, (tit, txt) in enumerate(reglas):
        y = 2.08 + k * 1.30
        a.copiar(11, "Shape 14", x=0.90, y=y, w=5.85, h=1.15)
        a.copiar(11, "Text 15", x=1.10, y=y + 0.17, w=5.4, texto=tit)
        a.copiar(11, "Text 16", x=1.10, y=y + 0.50, w=5.4, h=0.5, texto=txt)
    a.foto("plano-topografico-1.jpg", 7.05, 2.08, 5.4, 3.81, redondo=True)
    a.copiar(10, "Text 27", x=7.05, y=6.0, w=5.4, h=0.55, texto="Nuestro levantamiento de julio de 2026 ya usa el sistema oficial (MAGNA-SIRGAS, Origen Nacional CTM12).")
    a.copiar(10, "Text 27", x=0.89, y=6.0, w=5.85, h=0.55, texto="Ejemplo: la propuesta vial necesita un plano vial ajustado a estas reglas.")
    a.pie(8, next(num))
    a.notas(
        "Un detalle técnico que pesa: los planos. El Decreto 1232 de 2020 fija los lineamientos de la cartografía de los "
        "POT. En sencillo: los planos se elaboran sobre la cartografía oficial y en el sistema de coordenadas oficial del país, "
        "con el nivel de detalle que corresponde a cada tipo de suelo, y se entregan como información geográfica digital, "
        "no como un dibujo suelto. La buena noticia es que el levantamiento topográfico que hicimos en julio ya está en el "
        "sistema oficial, Origen Nacional CTM12. Por ejemplo, si proponemos un sistema de vías paralelas para el suelo "
        "suburbano, tenemos que entregar el plano vial ajustado bajo esas reglas. Las escalas exactas y el formato de "
        "entrega los verificamos en el texto del decreto al preparar el alcance del trabajo."
    )

    # ---------------------------------------------------------------- Trabajo aparte
    a.nueva(4)
    a.copiar(4, "Text 0", texto="ALCANCE Y HONORARIOS")
    a.copiar(4, "Text 1", texto="La propuesta al POT es un trabajo aparte")
    a.copiar(3, "Shape 2", x=0.89, y=2.13, w=5.55, h=2.75)
    a.copiar(3, "Shape 3", x=0.89, y=2.13, w=5.55, h=2.75)
    a.copiar(3, "Text 4", x=1.17, y=2.48, w=2.2, texto="CONTRATO ACTUAL")
    a.copiar(3, "Text 5", x=1.17, y=2.87, w=5.0, h=0.34, texto="Estudio de prefactibilidad")
    a.copiar(3, "Text 6", x=1.17, y=3.32, w=5.0, h=1.3, texto="Lo que hoy les presentamos: norma, esquema, estudios, prefactibilidad financiera e informe final. Sigue igual.")
    a.copiar(3, "Shape 12", x=6.89, y=2.13, w=5.55, h=2.75)
    a.copiar(3, "Shape 13", x=6.89, y=2.13, w=5.55, h=2.75)
    a.copiar(3, "Text 14", x=7.17, y=2.48, w=1.75, texto="TRABAJO NUEVO")
    a.copiar(3, "Text 15", x=7.17, y=2.87, w=5.0, h=0.34, texto="Propuesta para la revisión del POT")
    a.copiar(3, "Text 16", x=7.17, y=3.32, w=5.0, h=1.3, texto="Las seis piezas, los planos ajustados y el acompañamiento hasta radicar. Necesita su propio alcance y unos honorarios que acordemos con ustedes.")
    a.copiar(10, "Text 27", y=5.20, h=0.55, texto="Valor y plazos: [por acordar con los propietarios]. Para llegar al cierre del 25 de enero hay que arrancar en diciembre.")
    a.pie(4, next(num))
    a.notas(
        "Queremos ser transparentes. Preparar esta propuesta no está dentro del estudio que ustedes contrataron: es un "
        "trabajo técnico distinto, con documentos, estudios y planos propios, y con un plazo muy corto. Por eso merece "
        "un cobro aparte. El estudio actual sigue igual. Lo que proponemos es acordar hoy, o en los próximos días, el "
        "alcance y un valor que nos parezca justo a todos. Como la convocatoria cierra el 25 de enero, si decidimos hacerlo "
        "hay que empezar en diciembre."
    )

    # ---------------------------------------------------------------- Decisión, sobre el esquema aéreo
    a.nueva(15)
    a.foto("esquema-aereo.jpg", 0, 0, 13.333, 7.5, foco=(0.55, 0.5))
    a.velo(0, 0, 13.333, 7.5, opacidad=62)
    a.velo(0, 0, 13.333, 3.4, opacidad=30)
    a.copiar(15, "Text 0", texto="PARA DECIDIR HOY")
    a.copiar(15, "Text 1", texto="¿Preparamos juntos una propuesta para la revisión del POT?")
    a.copiar(15, "Text 2", y=5.45, w=11.55, h=0.95, texto="Si la respuesta es sí: acordamos alcance y honorarios · definimos quién la presenta (un propietario o la Junta de Acción Comunal de El Cairo) · trabajamos para radicar a más tardar el 22 de enero de 2027")
    a.copiar(6, "Text 7", y=6.86, w=8.0, texto="Imagen: esquema conceptual del equipo sobre foto aérea; no es un diseño definitivo")
    a.notas(
        "Esta es la decisión que les pedimos. Si les interesa, los siguientes pasos son tres: acordar el alcance y los "
        "honorarios, definir quién presenta la propuesta, que puede ser uno de ustedes en nombre propio, un representante "
        "o, como en San Benito, la Junta de Acción Comunal de El Cairo, lo que le da el respaldo de la comunidad y facilita "
        "los datos sociales que pide el formato oficial (habitantes, hogares, organización comunitaria); y trabajar para radicarla a más tardar el 22 de enero, con margen antes del cierre. Gracias. Abrimos el espacio "
        "para preguntas."
    )


def zonificacion_en_lamina_12(prs):
    """Lámina 12 (casas, edificios y urbanismo): angosta la tabla y pone al lado
    el borrador de zonificación del equipo."""
    a = Armador(prs)
    a.s = prs.slides[11]
    a.sig_id = 200
    tabla = next(sh for sh in a.s.shapes if sh.has_table)
    tabla.width = Inches(7.05)
    for col, ancho in zip(tabla.table.columns, (1.55, 3.05, 2.45)):
        col.width = Inches(ancho)
    for f, fila in enumerate(tabla.table.rows):
        for celda in fila.cells:
            for p in celda.text_frame.paragraphs:
                for r in p.runs:
                    if f > 0:
                        r.font.size = Pt(12)
    a.foto("zonificacion-borrador.jpg", 8.2, 2.51, 4.25, 3.42, redondo=True)
    a.copiar(10, "Text 27", x=8.2, y=6.05, w=4.25, h=0.5, texto="Borrador de zonificación del equipo: muestra zonas, no es un diseño definitivo.")


if __name__ == "__main__":
    origen, salida = sys.argv[1], sys.argv[2]
    prs = Presentation(origen)
    construir(prs)
    zonificacion_en_lamina_12(prs)
    prs.save(salida)
    print("Guardado:", salida)
