"""Arma las imágenes de bodylaser/public/img a partir de dev/originales.

Correr desde la raíz del repositorio:  python3 bodylaser/dev/preparar-imagenes.py
Necesita Pillow, numpy y opencv-python-headless.

Las fotos marcadas «ref-» son de REFERENCIA (recortes del mockup o del brochure
escaneado) mientras llegan las definitivas. Las de «consultorio-» son reales.
"""
from pathlib import Path

import cv2
import numpy as np
from PIL import Image

BASE = Path(__file__).resolve().parent
ORI = BASE / "originales"
OUT = BASE.parent / "public" / "img"
OUT.mkdir(parents=True, exist_ok=True)


def abrir(nombre):
    return Image.open(ORI / nombre).convert("RGB")


def borrar(im, cajas, radio=9):
    """Rellena cajas (x0, y0, x1, y1) con el fondo de alrededor (inpaint)."""
    arr = cv2.cvtColor(np.array(im), cv2.COLOR_RGB2BGR)
    mask = np.zeros(arr.shape[:2], np.uint8)
    for x0, y0, x1, y1 in cajas:
        mask[y0:y1, x0:x1] = 255
    arr = cv2.inpaint(arr, mask, radio, cv2.INPAINT_TELEA)
    return Image.fromarray(cv2.cvtColor(arr, cv2.COLOR_BGR2RGB))


def guardar(im, nombre, ancho=None, calidad=82):
    if ancho and im.width != ancho:
        alto = round(im.height * ancho / im.width)
        im = im.resize((ancho, alto), Image.LANCZOS)
    im.save(OUT / nombre, "WEBP", quality=calidad, method=6)
    print(nombre, im.size)


def sobre_blanco_a_alfa(im, fuerza=1.45, color=None, piso=22):
    """Quita el fondo blanco. Si se da color, la tinta queda de ese color."""
    a = np.asarray(im).astype(np.float32)
    alfa = np.clip((255 - a.min(axis=2) - piso) * fuerza, 0, 255)
    if color is None:
        af = np.maximum(alfa[..., None] / 255, 1e-3)
        rgb = np.clip((a - 255 * (1 - af)) / af, 0, 255)
    else:
        rgb = np.zeros_like(a) + np.array(color, np.float32)
    rgba = np.dstack([rgb, alfa]).astype(np.uint8)
    out = Image.fromarray(rgba, "RGBA")
    return out.crop(out.getbbox())


# --- Marca -------------------------------------------------------------
logo = Image.open(ORI / "bodylaser-logo.webp").convert("RGBA")  # ya viene sin fondo
logo = logo.crop(logo.getbbox())
logo.thumbnail((900, 400), Image.LANCZOS)
logo.save(OUT / "bodylaser-logo.png", optimize=True)
logo.save(OUT / "bodylaser-logo.webp", "WEBP", quality=90, lossless=False)
print("bodylaser-logo", logo.size)
# Versión apilada de la cabecera (como el mockup): solo «BodyLaser» y el trazo;
# «Depilación láser» va como texto debajo.
marca = logo.crop((300, 0, logo.width, logo.height))
marca = marca.crop(marca.getbbox())
marca.save(OUT / "bodylaser-marca.webp", "WEBP", quality=90)
print("bodylaser-marca", marca.size)



def dorado_a_alfa(im, escala=3, color=(192, 142, 46)):
    """La tinta dorada es lo único saturado: la saturación da el alfa."""
    im = im.resize((im.width * escala, im.height * escala), Image.LANCZOS)
    hsv = np.asarray(im.convert("HSV")).astype(np.float32)
    alfa = np.clip((hsv[..., 1] - 70) * 2.6, 0, 255)
    tono = hsv[..., 0]
    alfa[(tono < 14) | (tono > 40)] = 0  # solo el dorado (fuera la hoja verde)
    # quita manchas sueltas: solo quedan los trazos grandes de la firma
    n, etiquetas, stats, _ = cv2.connectedComponentsWithStats((alfa > 30).astype(np.uint8), 8)
    grandes = stats[1:, cv2.CC_STAT_AREA].max()
    for i in range(1, n):
        if stats[i, cv2.CC_STAT_AREA] < grandes * 0.04:
            alfa[etiquetas == i] = 0
    # «DRA. SANDRA BUITRAGO» es gris (sin saturación): se cae solo y va como texto.
    rgba = np.dstack([np.zeros(alfa.shape + (3,)) + color, alfa]).astype(np.uint8)
    out = Image.fromarray(rgba, "RGBA")
    return out.crop(out.getbbox())


firma = dorado_a_alfa(abrir("mockup-inicio.webp").crop((878, 158, 1165, 330)))
firma.save(OUT / "firma-sb.png", optimize=True)
print("firma-sb", firma.size)

# --- Mockup: fotos de referencia --------------------------------------
mock = abrir("mockup-inicio.webp")
heroe = mock.crop((455, 108, 1199, 592))
heroe = borrar(heroe, [(418, 52, 712, 222)], radio=15)  # firma SB del mockup
guardar(heroe.resize((heroe.width * 2, heroe.height * 2), Image.LANCZOS), "ref-heroe.webp", calidad=80)

tarjetas = {
    "ref-depilacion.webp": (39, 700, 312, 858),
    "ref-antienvejecimiento.webp": (332, 700, 592, 858),
    "ref-papada.webp": (612, 700, 872, 858),
    "ref-acne.webp": (891, 700, 1164, 858),
}
for nombre, caja in tarjetas.items():
    t = mock.crop(caja)
    guardar(t.resize((t.width * 2, t.height * 2), Image.LANCZOS), nombre)

# --- Consultorio (fotos reales) ---------------------------------------
col = abrir("consultorio-collage.webp")
guardar(col.crop((0, 0, 694, 941)), "consultorio-equipo.webp")
guardar(col.crop((708, 0, 1672, 510)), "consultorio-recepcion.webp")
guardar(col.crop((708, 522, 1672, 941)), "consultorio-cabina.webp")

# --- Brochure (referencias) -------------------------------------------
# Foto definitiva de la doctora (17-dic-2026)
guardar(abrir("doctora.jpg"), "doctora.webp", calidad=86)


# --- Resultados (fotos definitivas, con autorización de los pacientes, 16-dic-2026) ---
guardar(abrir("resultado-papada.jpg"), "resultado-papada.webp", calidad=84)
guardar(abrir("resultado-acne.jpg"), "resultado-acne.webp", calidad=84)

# Foto definitiva de la tarjeta de armonización orofacial (17-dic-2026): solo la parte
# de la foto (sin el logo de abajo), recortada en franja horizontal.
guardar(abrir("armonizacion-orofacial.webp").crop((0, 230, 1414, 1052)), "armonizacion.webp", ancho=1092, calidad=84)
