# Escribe los muros del recorrido 3D (public/casa.js, entre // <muros> y // </muros>)
# a partir de los datos del plano acotado (plano.py), para que el 3D y el plano sean iguales.
# Uso: python3 dev/plano-impreso/casa3d.py
import os, re

AQUI = os.path.dirname(os.path.abspath(__file__))
CASA = os.path.join(AQUI, '..', '..', 'public', 'casa.js')
src = open(os.path.join(AQUI, 'plano.py')).read().split('# ============================================================ dibujo SVG')[0]
g = {'__file__': os.path.join(AQUI, 'plano.py')}
exec(src, g)

CLASE = {'puerta': 'puerta', 'vaiven': 'puerta', 'corrediza': 'puerta', 'ventana': 'ventana', 'vidrio': 'vidrio'}

# Muros del plano, menos el machón de la puerta principal (va entero abajo, con su puerta)
muros = [m for m in g['MUROS'] if m != (14.95, 8.95, 15.08, 9.45)]
# Muros que en el plano son solo vidrio, puerta o ventana (sin tramo macizo)
muros += [
    (14.95, 7.95, 15.08, 9.45),      # línea de la puerta principal
    (2.45, 6.85, 2.55, 12.20),       # sala: vidrio y puerta a la terraza
    (7.40, 2.97, 10.75, 3.10),       # vidrio del patio 1
    (7.55, 10.78, 11.05, 10.86),     # vidrios del patio 2
    (10.97, 7.95, 11.05, 10.78),
    (5.55, 16.80, 8.05, 16.95),      # vidrio del desayunador a su jardinera
    (17.85, 10.55, 18.40, 10.70),    # remate del muro diagonal del estudio
]
aberturas = [a for a in g['ABERTURAS'] if a[1:5] != (7.40, 10.60, 7.55, 12.20)]
# Sala a la galería: en el plano es vidriera; en 3D se deja una hoja abierta para poder pasar
aberturas += [('vidrio', 7.40, 10.60, 7.55, 11.35), ('puerta', 7.40, 11.35, 7.55, 12.20)]

def r2(v):
    return round(v + 1e-9, 3)

lineas = []
for (x1, y1, x2, y2) in muros:
    horiz = (x2 - x1) >= (y2 - y1)
    if horiz:
        gro = y2 - y1; e = (y1 + y2) / 2; a, b = x1 + gro / 2, x2 - gro / 2
        if b < a: a = b = (x1 + x2) / 2
    else:
        gro = x2 - x1; e = (x1 + x2) / 2; a, b = y1 + gro / 2, y2 - gro / 2
        if b < a: a = b = (y1 + y2) / 2
    huecos = []
    for ab in aberturas:
        clase = CLASE[ab[0]]; ax1, ay1, ax2, ay2 = ab[1:5]
        ahoriz = (ax2 - ax1) > (ay2 - ay1)
        if ahoriz != horiz:
            continue
        if horiz:
            if not (ay1 < y2 - .01 and ay2 > y1 + .01): continue
            d, h = max(ax1, x1), min(ax2, x2)
        else:
            if not (ax1 < x2 - .01 and ax2 > x1 + .01): continue
            d, h = max(ay1, y1), min(ay2, y2)
        if h - d > .05:
            huecos.append([r2(d), r2(h), clase])
    huecos.sort()
    if horiz:
        lineas.append(f"  [{r2(a)}, {r2(e)}, {r2(b)}, {r2(e)}, 'ext', {huecos}, {r2(gro)}],")
    else:
        lineas.append(f"  [{r2(e)}, {r2(a)}, {r2(e)}, {r2(b)}, 'ext', {huecos}, {r2(gro)}],")
# muro diagonal del estudio
lineas.append("  [16.10, 9.475, 18.05, 10.40, 'ext', [], .15],")

js = 'export const MUROS = [\n' + '\n'.join(lineas).replace("'", "'").replace('"', "'") + '\n];'
casa = open(CASA).read()
casa = re.sub(r'// <muros>\n.*?// </muros>', '// <muros>\n' + js + '\n// </muros>', casa, flags=re.S)
open(CASA, 'w').write(casa)
print(len(lineas), 'muros escritos en', os.path.normpath(CASA))
