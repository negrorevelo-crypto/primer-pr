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

from pptx import Presentation
from pptx.util import Inches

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

    # ---------------------------------------------------------------- 16 · La oportunidad
    a.nueva(6)
    a.copiar(6, "Text 0", texto="UNA OPORTUNIDAD · REVISIÓN DEL POT 2026–2027")
    a.copiar(6, "Text 1", h=1.2, texto="Villavicencio está revisando su POT y la comunidad puede proponer")
    a.copiar(6, "Text 2", texto="25 ene")
    a.copiar(6, "Text 3", w=5.6, h=0.62, texto="de 2027, 11:59 p. m.: cierre de la convocatoria de Planeación (oficio 1100/1559 del 20-nov-2026)")
    a.copiar(6, "Text 4", texto="5")
    a.copiar(6, "Text 5", texto="temas generales del suelo suburbano que nos convendría proponer")
    a.copiar(6, "Text 6", texto="Solo se reciben propuestas de carácter general, con soporte técnico (Decreto 1077 de 2015, modificado por el Decreto 1232 de 2020). Por eso no se piden cosas para un predio en particular.")
    a.pie(6, n + 1)
    a.notas(
        "Antes de terminar, queremos contarles de una oportunidad. La Alcaldía abrió la revisión del POT: el plan "
        "que fija las reglas que acabamos de ver. Por un tiempo limitado, la comunidad puede proponer cambios. "
        "La convocatoria la abrió la Secretaría de Planeación con el oficio 1100/1559 del 20 de noviembre de 2026 "
        "y cierra el 25 de enero de 2027 a las 11:59 de la noche; lo prudente es radicar a más tardar el 22 de enero. "
        "Hay una condición importante: solo se aceptan propuestas generales, es decir, que sirvan para todo el suelo "
        "suburbano y no para un predio en particular. Y toda propuesta que cambie el POT necesita soporte técnico. "
        "Hoy no vamos a presentar la propuesta: les vamos a explicar qué exige y cómo podríamos hacerla."
    )

    # ---------------------------------------------------------------- 17 · Qué se podría proponer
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
    a.pie(11, n + 2)
    a.notas(
        "Estos son los cinco temas que identificamos al leer completo el Acuerdo 287. Primero, que el área de vivienda "
        "y turismo nombre con claridad usos como el alojamiento rural, los restaurantes campestres y la recreación de "
        "bajo impacto. Segundo, que la centralidad suburbana de El Cairo tenga un polígono y criterios de ubicación, "
        "porque hoy el POT la menciona sin dibujarla. Tercero, permitir 5 pisos sin aumentar la densidad ni lo construido "
        "en el terreno. Cuarto, un sistema de vías paralelas para el suelo suburbano, con una sola regla de accesos cada "
        "300 metros, porque el POT dice 200 y el decreto nacional 300. Quinto, que las ciclorrutas cuenten dentro de las "
        "cesiones. Son temas generales: benefician a todo el sector, y también a estos predios."
    )

    # ---------------------------------------------------------------- 18 · Las seis piezas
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
    xs = [0.90, 4.78, 8.67]
    for i, (tit, txt) in enumerate(piezas):
        x, y = xs[i % 3], 2.02 + (i // 3) * 2.13
        a.copiar(10, "Shape 2", x=x, y=y, w=3.76, h=1.98)
        a.copiar(10, "Text 3", x=x + 0.22, y=y + 0.20, w=0.6, texto=str(i + 1))
        a.copiar(10, "Text 4", x=x + 0.22, y=y + 0.66, w=3.3, h=0.32, texto=tit)
        a.copiar(10, "Text 5", x=x + 0.22, y=y + 1.04, w=3.3, h=0.85, texto=txt)
    a.pie(10, n + 3)
    a.notas(
        "Una propuesta no basta con escribirla: hay que sustentarla ante la Secretaría de Planeación. Son seis piezas. "
        "Uno, un documento de seguimiento y evaluación que muestre cómo se han aplicado las normas que queremos cambiar; "
        "se hace con la metodología que expidió el Ministerio de Vivienda. Dos, el sustento legal: las normas que permiten "
        "el cambio. Tres, el sustento técnico: los análisis que demuestran que el cambio es necesario y viable. Cuatro, "
        "la propuesta de modificación del articulado, es decir, cómo quedaría el texto de cada artículo, con el ajuste "
        "de la cartografía donde sea necesario, por ejemplo en el sistema vial. Cinco, la memoria justificativa, que "
        "explica el porqué y los efectos. Y seis, los estudios de soporte. Es un trabajo técnico completo, no un formulario."
    )

    # ---------------------------------------------------------------- 19 · Cartografía
    a.nueva(8)
    a.copiar(8, "Text 0", texto="LOS PLANOS · DECRETO 1232 DE 2020")
    a.copiar(8, "Text 1", texto="Los planos de la propuesta siguen reglas nacionales")
    tarjetas = [
        ("Base oficial", "Se dibujan sobre la cartografía oficial y el sistema de coordenadas oficial del país"),
        ("Escala según el suelo", "Cada tipo de suelo tiene un nivel de detalle mínimo; el suburbano se trata como suelo rural"),
        ("Formato digital", "Se entregan como información geográfica digital, con sus datos descriptivos, no solo como dibujo"),
    ]
    # Las tres tarjetas con el estilo verde de la lámina 3 (misma etiqueta, mismo color).
    for k, (tit, txt) in enumerate(tarjetas):
        dx = 0.89 + k * 3.925
        a.copiar(3, "Shape 2", x=dx)
        a.copiar(3, "Shape 3", x=dx)
        a.copiar(3, "Text 4", x=dx + 0.28, texto="REQUISITO")
        a.copiar(3, "Text 5", x=dx + 0.28, h=0.60, texto=tit)
        a.copiar(3, "Text 6", x=dx + 0.28, y=3.57, h=0.95, texto=txt)
    a.copiar(10, "Text 27", y=4.95, h=0.55, texto="Ejemplo: la propuesta del sistema vial necesita un plano vial ajustado a estas reglas, no solo un texto.")
    a.pie(8, n + 4)
    a.notas(
        "Un detalle técnico que pesa: los planos. El Decreto 1232 de 2020 fija los lineamientos de la cartografía de los "
        "POT. En sencillo: los planos se elaboran sobre la cartografía oficial y en el sistema de coordenadas oficial del país, "
        "con el nivel de detalle que corresponde a cada tipo de suelo, y se entregan como información geográfica digital, "
        "no como un dibujo suelto. Por ejemplo, si proponemos un sistema de vías paralelas para el suelo suburbano, "
        "tenemos que entregar el plano vial ajustado bajo esas reglas. Las escalas exactas y el formato de entrega los "
        "verificamos en el texto del decreto al preparar el alcance del trabajo."
    )

    # ---------------------------------------------------------------- 20 · Trabajo aparte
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
    a.pie(4, n + 5)
    a.notas(
        "Queremos ser transparentes. Preparar esta propuesta no está dentro del estudio que ustedes contrataron: es un "
        "trabajo técnico distinto, con documentos, estudios y planos propios, y con un plazo muy corto. Por eso merece "
        "un cobro aparte. El estudio actual sigue igual. Lo que proponemos es acordar hoy, o en los próximos días, el "
        "alcance y un valor que nos parezca justo a todos. Como la convocatoria cierra el 25 de enero, si decidimos hacerlo "
        "hay que empezar en diciembre."
    )

    # ---------------------------------------------------------------- 21 · Decisión
    a.nueva(15)
    a.copiar(15, "Text 0", texto="PARA DECIDIR HOY")
    a.copiar(15, "Text 1", texto="¿Preparamos juntos una propuesta para la revisión del POT?")
    a.copiar(15, "Text 2", texto="Si la respuesta es sí: acordamos alcance y honorarios · definimos quién la presenta · trabajamos para radicar a más tardar el 22 de enero de 2027")
    a.notas(
        "Esta es la decisión que les pedimos. Si les interesa, los siguientes pasos son tres: acordar el alcance y los "
        "honorarios, definir quién presenta la propuesta, que puede ser uno de ustedes en nombre propio o un representante, "
        "y trabajar para radicarla a más tardar el 22 de enero, con margen antes del cierre. Gracias. Abrimos el espacio "
        "para preguntas."
    )


if __name__ == "__main__":
    origen, salida = sys.argv[1], sys.argv[2]
    prs = Presentation(origen)
    construir(prs)
    prs.save(salida)
    print("Guardado:", salida)
