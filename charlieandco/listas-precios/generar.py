#!/usr/bin/env python3
"""Arma la lista de precios de Charlie & Co. para distribuidores.

Produce dos HTML (lista sola y con imágenes) y sus PDF en A4:
    python3 generar.py
Los precios salen del catálogo de la tienda (precio de venta al público).
Para cambiar un precio, edita CATALOGO abajo y vuelve a correr el script.
"""
from pathlib import Path

AQUI = Path(__file__).resolve().parent
FECHA = "15 de diciembre de 2026"

# Productos por peso: precio por gramo (igual que en el admin). Pesos de referencia en gramos.
PESOS = [250, 500, 750]
REDONDEO = 100

POR_PESO = [
    dict(nombre="Jamón Sellano ahumado", por_gramo=100, img="jamon",
         desc="Cerdo criollo Casco de Mula, sazonado con sal, horneado y ahumado."),
    dict(nombre="Costilla ahumada", por_gramo=100, img="costilla",
         desc="Cerdo criollo Casco de Mula, ahumada y empacada al vacío."),
    dict(nombre="Queso de cabeza artesanal", por_gramo=60, img="queso",
         desc="Cerdo criollo de pastoreo, curado con especias y finas hierbas."),
]
SET_REGALO = dict(nombre="Set de regalo", precio=50000, img="set",
                  desc="Mermeladas de mora, fresa y maracuyá con Charlie Churry, en caja de regalo con moño.")

# Categorías con presentaciones fijas: (nombre, descripción, [(presentación, precio)], imagen)
CATEGORIAS = [
    dict(titulo="Mermeladas", lema="Dulzura natural, sabor que enamora.", tamanos=["110 cc", "220 cc", "370 cc"], items=[
        ("Mora", "", [8000, 15000, 25000], "mora"),
        ("Fresa", "", [8000, 15000, 25000], "fresa"),
        ("Maracuyá", "", [14000, 28000, 47000], "maracuya"),
    ]),
    dict(titulo="Charlie Churry", lema="Chimichurri gourmet para la parrilla.", tamanos=["110 cc", "220 cc", "370 cc"], items=[
        ("Tradicional", "", [17000, 32000, 52000], "churry-tradicional"),
        ("Picante", "", [17000, 32000, 52000], "churry-picante"),
    ]),
    dict(titulo="Salsas", lema="Para carnes y filetes.", tamanos=["370 cc"], items=[
        ("Salsa de Filet Mignon", "", [38000], "mignon"),
    ]),
    dict(titulo="Caldos", lema="Caldo de hueso, rico en colágeno.", tamanos=["1 L", "2 L"], items=[
        ("Caldo de hueso con colágeno", "", [85000, 150000], "caldo"),
    ]),
    dict(titulo="Zumos", lema="Zumo de puro limón.", tamanos=["0,5 L", "1 L"], items=[
        ("Luje, zumo de limón", "", [10000, 20000], "luje"),
    ]),
    dict(titulo="Gourmet", lema="Despensa para la mesa.", tamanos=["Paquete x 25"], items=[
        ("Tortillas de maíz", "100 % maíz nixtamalizado.", [20000], "tortillas"),
    ]),
]

CONTACTO = dict(whatsapp="316 702 9243", correo="pedidos@charlieandco.revelco.com.co",
                web="charlieandco.revelco.com.co", instagram="@charliechurry")


def pesos(v):
    return "$" + f"{v:,.0f}".replace(",", ".")


def por_peso(por_gramo, gramos):
    v = por_gramo * gramos
    return round(v / REDONDEO) * REDONDEO


# ---------------------------------------------------------------- estilos
CSS = """
@font-face{font-family:"Playfair Display";font-style:normal;font-weight:400 700;src:url(fonts/playfair-display-latin.woff2) format("woff2");unicode-range:U+0000-00FF,U+2000-206F,U+20AC}
@font-face{font-family:"Playfair Display";font-style:normal;font-weight:400 700;src:url(fonts/playfair-display-latin-ext.woff2) format("woff2");unicode-range:U+0100-02BA,U+1E00-1EFF}
@font-face{font-family:"Playfair Display";font-style:italic;font-weight:400 700;src:url(fonts/playfair-display-italic-latin.woff2) format("woff2");unicode-range:U+0000-00FF,U+2000-206F,U+20AC}
@font-face{font-family:"Playfair Display";font-style:italic;font-weight:400 700;src:url(fonts/playfair-display-italic-latin-ext.woff2) format("woff2");unicode-range:U+0100-02BA,U+1E00-1EFF}
@font-face{font-family:"DM Sans";font-style:normal;font-weight:400 700;src:url(fonts/dm-sans-latin.woff2) format("woff2");unicode-range:U+0000-00FF,U+2000-206F,U+20AC}
@font-face{font-family:"DM Sans";font-style:normal;font-weight:400 700;src:url(fonts/dm-sans-latin-ext.woff2) format("woff2");unicode-range:U+0100-02BA,U+1E00-1EFF}

:root{
  --cream:#f8efe4; --paper:#fffaf4; --line:#e2d3bf; --ink:#1e1a15; --ink-2:#4f463d; --ink-3:#6d6155;
  --red:#a63826; --pine:#1f4634; --pine-2:#173627; --gold:#d8b04c; --on-dark:#f5ecdf; --on-dark-2:#cfd8cc;
  --display:"Playfair Display",Georgia,serif; --sans:"DM Sans","Segoe UI",sans-serif;
}
@page{size:A4;margin:0}
*{box-sizing:border-box}
html,body{margin:0;background:var(--cream);color:var(--ink);font-family:var(--sans);font-size:9.5pt;line-height:1.4;
  -webkit-print-color-adjust:exact;print-color-adjust:exact;font-variant-numeric:tabular-nums lining-nums}
.page{width:210mm;height:297mm;padding:12mm 15mm 9mm;display:flex;flex-direction:column;position:relative;overflow:hidden;break-after:page}
.page:last-child{break-after:auto}
h1,h2,h3{font-family:var(--display);font-weight:600;margin:0;letter-spacing:-.005em;text-wrap:balance}
p{margin:0}

/* cabezote */
.mast{display:flex;align-items:center;gap:5mm;padding-bottom:4mm;border-bottom:.6pt solid var(--ink)}
.mast img{width:19mm;height:19mm;mix-blend-mode:multiply}
.mast .marca{font:600 25pt/1 var(--display)}
.mast .marca small{display:block;font:italic 400 10.5pt/1.3 var(--display);color:var(--ink-3);margin-top:1.6mm}
.mast .doc{margin-left:auto;text-align:right}
.mast .doc h1{font:italic 500 27pt/1 var(--display);color:var(--red)}
.mast .doc p{margin-top:2mm;color:var(--ink-2);font-size:9pt}
.mast.mini{padding-bottom:3.5mm}
.mast.mini img{width:12mm;height:12mm}
.mast.mini .marca{font-size:16pt}
.mast.mini .doc h1{font-size:15pt}

.aviso{display:flex;justify-content:space-between;gap:6mm;margin:3mm 0 4mm;color:var(--ink-2);font-size:8.8pt}
.aviso b{color:var(--ink);font-weight:600}

/* temporada (franja verde) */
.temporada{background:var(--pine);color:var(--on-dark);padding:5mm 7mm 4.5mm;border-radius:1.6mm}
.temporada .tit{display:flex;align-items:baseline;justify-content:space-between;gap:4mm;padding-bottom:3mm;border-bottom:.6pt solid rgba(216,176,76,.55)}
.temporada h2{font-size:19pt;color:var(--gold)}
.temporada .tit p{font:italic 400 10pt/1.3 var(--display);color:var(--on-dark-2)}
.temporada table{width:100%;border-collapse:collapse;margin-top:1mm}
.temporada th{font:600 8pt/1 var(--sans);color:var(--gold);text-align:right;padding:2.2mm 0 1.2mm}
.temporada th:first-child{text-align:left;font-weight:500;color:var(--on-dark-2)}
.temporada td{padding:1.7mm 0;border-top:.5pt solid rgba(245,236,223,.16);vertical-align:baseline}
.temporada tr:first-child td{border-top:0}
.temporada td.n{text-align:right;font-weight:600;font-size:10.5pt;white-space:nowrap;width:19mm}
.temporada .prod{font:600 12pt/1.2 var(--display)}
.temporada .det{display:block;color:var(--on-dark-2);font-size:8.1pt;margin-top:.5mm}
.temporada .det b{color:var(--gold);font-weight:600}
.temporada .nota{margin-top:1.5mm;padding-top:2.2mm;border-top:.6pt solid rgba(216,176,76,.55);font-size:8.2pt;color:var(--on-dark-2)}
.temporada .nota b{color:var(--on-dark);font-weight:600}

/* categorías */
.cat h2{font-size:16pt;line-height:1.1}
.cat .lema,.seccion .lema{font:italic 400 9.5pt/1.3 var(--display);color:var(--ink-3);margin-top:1mm}
.tabla{width:100%;border-collapse:collapse;margin-top:2.5mm}
.tabla th{font:600 7.8pt/1 var(--sans);color:var(--ink-3);text-align:right;padding:0 0 1.8mm;border-bottom:.6pt solid var(--ink)}
.tabla th:first-child{text-align:left}
.tabla td{padding:1.6mm 0;border-bottom:.5pt solid var(--line);vertical-align:baseline}
.tabla td:first-child{font-weight:500;font-size:10pt}
.tabla td.n{text-align:right;font-weight:600;white-space:nowrap;width:19mm}
.tabla td small{display:block;font-weight:400;color:var(--ink-3);font-size:8pt}

/* pie */
.pie{margin-top:auto;display:grid;grid-template-columns:1.25fr 1fr 1fr;gap:6mm;align-items:start;padding-top:4mm;border-top:.6pt solid var(--ink)}
.pie .wa{font:600 15pt/1.1 var(--display);color:var(--red)}
.pie .eti{font-size:8pt;color:var(--ink-3);margin-bottom:1mm}
.pie p{font-size:8.8pt}
.pie .legal{grid-column:1/-1;font-size:7.6pt;color:var(--ink-3);display:flex;justify-content:space-between}
.pie.mini{grid-template-columns:1fr auto;gap:4mm;padding-top:3mm}
.pie.mini p{font-size:8pt;color:var(--ink-2)}
"""

CSS_LISTA = """
.grilla{display:grid;grid-template-columns:1fr 1fr;column-gap:12mm;row-gap:5.5mm;margin:6mm 0 5mm}
"""

CSS_FOTOS = """
.fotos-temp{display:grid;grid-template-columns:1fr 1fr;gap:5mm 6mm;margin-top:4.5mm}
.ft{display:grid;grid-template-columns:33mm 1fr;gap:4mm;align-items:start}
.ft .foto{width:33mm;height:36mm;background:#fff;border-radius:1.4mm;overflow:hidden;display:flex;align-items:center;justify-content:center}
.ft .foto img{width:100%;height:100%;object-fit:contain}
.ft .foto.llena img{object-fit:cover}
.ft h3{font-size:12.5pt;line-height:1.15;color:var(--on-dark)}
.ft .det{display:block;color:var(--on-dark-2);font-size:8.1pt;margin-top:1mm;line-height:1.35}
.ft dl{display:grid;grid-template-columns:auto 1fr;margin:2.4mm 0 0;font-size:9pt}
.ft dt,.ft dd{margin:0;padding:1mm 0;border-top:.5pt solid rgba(245,236,223,.16)}
.ft dt{color:var(--on-dark-2)}
.ft dd{text-align:right;font-weight:600}
.ft .unico{margin-top:2.4mm;padding-top:1.2mm;border-top:.5pt solid rgba(245,236,223,.16);display:flex;justify-content:space-between;font-size:9pt}
.ft .unico b{font-weight:600;font-size:11pt}

.seccion{margin-top:7mm}
.mixta .seccion,.trio .seccion{margin-top:6mm}
.seccion .cab{padding-bottom:2.4mm;border-bottom:.6pt solid var(--ink)}
.seccion .cab h2{font-size:18pt}
.seccion .cab .lema{margin-top:.6mm}
.prods{display:grid;grid-template-columns:repeat(3,1fr);gap:6mm;margin-top:4mm}
.prod .foto{height:44mm;display:flex;align-items:center;justify-content:center;background:#fff;border-radius:1.4mm;overflow:hidden}
.prod .foto img{width:100%;height:100%;object-fit:contain}
.prod h3{font-size:12.5pt;margin-top:2.5mm}
.prod .det{font-size:8.2pt;color:var(--ink-3);margin-top:.6mm}
.prod dl{display:grid;grid-template-columns:auto 1fr;margin:2mm 0 0;font-size:9.2pt}
.prod dt,.prod dd{margin:0;padding:1.4mm 0;border-top:.5pt solid var(--line)}
.prod dt{color:var(--ink-2)}
.prod dd{text-align:right;font-weight:600}
.mixta{display:grid;grid-template-columns:2fr 1fr;gap:6mm}
.mixta .prods{grid-template-columns:repeat(2,1fr)}
.mixta .prods.uno{grid-template-columns:1fr}
.trio{display:grid;grid-template-columns:repeat(3,1fr);gap:6mm}
.trio .prods{grid-template-columns:1fr}
.cierre{margin-top:9mm;background:var(--pine);color:var(--on-dark);border-radius:1.6mm;padding:7mm 8mm;display:grid;grid-template-columns:1.55fr 1fr;gap:8mm;align-items:center}
.cierre h2{font-size:19pt;color:var(--gold)}
.cierre p{color:var(--on-dark-2);margin-top:2mm;font-size:9.2pt;max-width:70ch}
.cierre .wa{font:600 20pt/1.1 var(--display);color:var(--on-dark)}
.cierre .eti{font-size:8pt;color:var(--gold);margin-bottom:1mm}
.cierre .otros{margin-top:3mm;font-size:8.8pt;color:var(--on-dark-2);line-height:1.6}
"""


def html(titulo, cuerpo, extra_css):
    return f"""<!DOCTYPE html>
<html lang="es-CO"><head><meta charset="utf-8"><title>{titulo}</title>
<style>{CSS}{extra_css}</style></head><body>
{cuerpo}
</body></html>
"""


def cabezote(mini=False):
    clase = "mast mini" if mini else "mast"
    sub = "" if mini else '<small>Puro sabor, hecho en los Llanos</small>'
    fecha = "" if mini else f"<p>Vigente desde el {FECHA}</p>"
    return f"""<header class="{clase}">
  <img src="img/sello.png" alt="">
  <div class="marca">Charlie &amp; Co.{sub}</div>
  <div class="doc"><h1>Lista de precios</h1>{fecha}</div>
</header>"""


AVISO = """<div class="aviso">
  <p><b>Precios de venta al público sugeridos</b>, en pesos colombianos.</p>
  <p>Condiciones para distribuidores: escríbenos por WhatsApp.</p>
</div>"""


def pie(mini=False, pagina=""):
    c = CONTACTO
    if mini:
        return f"""<footer class="pie mini">
  <p>Pedidos y distribución: WhatsApp {c['whatsapp']} · {c['correo']}</p>
  <p>{pagina}</p>
</footer>"""
    return f"""<footer class="pie">
  <div><p class="eti">Pedidos y distribución</p><p class="wa">WhatsApp {c['whatsapp']}</p></div>
  <div><p class="eti">Correo</p><p>{c['correo']}</p></div>
  <div><p class="eti">Tienda e Instagram</p><p>{c['web']}<br>{c['instagram']}</p></div>
  <p class="legal"><span>Precios sujetos a cambio sin previo aviso.</span><span>Lista vigente desde el {FECHA}.</span></p>
</footer>"""


NOTA_PESO = ("<b>Peso variable.</b> Cada paquete se cobra según su peso exacto; los valores de "
             "250, 500 y 750 g son de referencia.")


# ---------------------------------------------------------------- versión lista
def lista():
    filas = ""
    for p in POR_PESO:
        celdas = "".join(f'<td class="n">{pesos(por_peso(p["por_gramo"], g))}</td>' for g in PESOS)
        filas += (f'<tr><td><span class="prod">{p["nombre"]}</span>'
                  f'<span class="det">{p["desc"]} <b>·&nbsp;{pesos(p["por_gramo"])}&nbsp;por&nbsp;gramo</b></span></td>{celdas}</tr>')
    s = SET_REGALO
    filas += (f'<tr><td><span class="prod">{s["nombre"]}</span><span class="det">{s["desc"]}</span></td>'
              f'<td></td><td class="n" colspan="2" style="text-align:right">Unidad&nbsp;&nbsp;{pesos(s["precio"])}</td></tr>')
    cab = "".join(f"<th>{g} g</th>" for g in PESOS)
    temporada = f"""<section class="temporada">
  <div class="tit"><h2>Navideño Gourmet</h2><p>Charcutería artesanal de cerdo criollo y regalos</p></div>
  <table><thead><tr><th>Producto</th>{cab}</tr></thead><tbody>{filas}</tbody></table>
  <p class="nota">{NOTA_PESO}</p>
</section>"""

    bloques = ""
    for c in CATEGORIAS:
        cab = "".join(f"<th>{t}</th>" for t in c["tamanos"])
        filas = ""
        for nombre, det, precios, _ in c["items"]:
            sub = f"<small>{det}</small>" if det else ""
            filas += f"<tr><td>{nombre}{sub}</td>" + "".join(f'<td class="n">{pesos(v)}</td>' for v in precios) + "</tr>"
        primera = "Sabor" if c["titulo"] in ("Mermeladas", "Charlie Churry") else "Producto"
        bloques += f"""<section class="cat"><h2>{c['titulo']}</h2><p class="lema">{c['lema']}</p>
  <table class="tabla"><thead><tr><th>{primera}</th>{cab}</tr></thead><tbody>{filas}</tbody></table></section>"""

    cuerpo = f"""<main class="page">
{cabezote()}
{AVISO}
{temporada}
<div class="grilla">{bloques}</div>
{pie()}
</main>"""
    return html("Charlie & Co. · Lista de precios", cuerpo, CSS_LISTA)


# ---------------------------------------------------------------- versión con fotos
def tarjeta(nombre, det, filas, img):
    dl = "".join(f"<dt>{t}</dt><dd>{pesos(v)}</dd>" for t, v in filas)
    det = f'<p class="det">{det}</p>' if det else ""
    return f"""<article class="prod"><div class="foto"><img src="img/{img}.jpg" alt=""></div>
  <h3>{nombre}</h3>{det}<dl>{dl}</dl></article>"""


def seccion(c, extra=""):
    prods = "".join(tarjeta(n, d, list(zip(c["tamanos"], p)), i) for n, d, p, i in c["items"])
    uno = " uno" if len(c["items"]) == 1 else ""
    return f"""<section class="seccion{extra}"><div class="cab"><h2>{c['titulo']}</h2><p class="lema">{c['lema']}</p></div>
  <div class="prods{uno}">{prods}</div></section>"""


def fotos():
    cats = {c["titulo"]: c for c in CATEGORIAS}
    tiles = ""
    for p in POR_PESO:
        dl = "".join(f"<dt>{g} g</dt><dd>{pesos(por_peso(p['por_gramo'], g))}</dd>" for g in PESOS)
        tiles += f"""<div class="ft"><div class="foto"><img src="img/{p['img']}.jpg" alt=""></div>
  <div><h3>{p['nombre']}</h3><span class="det">{p['desc']} {pesos(p['por_gramo'])} por gramo.</span><dl>{dl}</dl></div></div>"""
    s = SET_REGALO
    tiles += f"""<div class="ft"><div class="foto llena"><img src="img/{s['img']}.jpg" alt=""></div>
  <div><h3>{s['nombre']}</h3><span class="det">{s['desc']}</span>
  <p class="unico"><span>Unidad</span><b>{pesos(s['precio'])}</b></p></div></div>"""

    p1 = f"""<main class="page">
{cabezote()}
{AVISO}
<section class="temporada">
  <div class="tit"><h2>Navideño Gourmet</h2><p>Charcutería artesanal de cerdo criollo y regalos</p></div>
  <div class="fotos-temp">{tiles}</div>
  <p class="nota">{NOTA_PESO}</p>
</section>
{seccion(cats['Mermeladas'])}
{pie(True, "1 de 2")}
</main>"""

    churry = "".join(tarjeta(n, d, list(zip(cats['Charlie Churry']['tamanos'], p)), i) for n, d, p, i in cats['Charlie Churry']['items'])
    salsa = "".join(tarjeta(n, d, list(zip(cats['Salsas']['tamanos'], p)), i) for n, d, p, i in cats['Salsas']['items'])
    p2 = f"""<main class="page">
{cabezote(True)}
<div class="mixta">
  <section class="seccion"><div class="cab"><h2>Charlie Churry</h2><p class="lema">{cats['Charlie Churry']['lema']}</p></div><div class="prods">{churry}</div></section>
  <section class="seccion"><div class="cab"><h2>Salsas</h2><p class="lema">{cats['Salsas']['lema']}</p></div><div class="prods uno">{salsa}</div></section>
</div>
<div class="trio">{seccion(cats['Caldos'])}{seccion(cats['Zumos'])}{seccion(cats['Gourmet'])}</div>
<section class="cierre">
  <div><h2>¿Quieres tener Charlie&nbsp;&amp;&nbsp;Co. en tu punto de venta?</h2>
  <p>Escríbenos y te contamos las condiciones para distribuidores, pedidos mínimos y tiempos de entrega.</p></div>
  <div><p class="eti">WhatsApp</p><p class="wa">{CONTACTO['whatsapp']}</p>
  <p class="otros">{CONTACTO['correo']}<br>{CONTACTO['web']}<br>Instagram {CONTACTO['instagram']}</p></div>
</section>
{pie(True, "2 de 2")}
</main>"""
    return html("Charlie & Co. · Lista de precios con fotos", p1 + p2, CSS_FOTOS)


if __name__ == "__main__":
    (AQUI / "lista-precios.html").write_text(lista(), encoding="utf-8")
    (AQUI / "lista-precios-fotos.html").write_text(fotos(), encoding="utf-8")
    import subprocess
    subprocess.run(["node", str(AQUI / "pdf.js")], check=True)
