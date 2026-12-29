# Plano Casa Bogotá · redibujo acotado del plano original (17-dic-2026)
# Genera plano-acotado.svg (A3 horizontal, escala 1:75). Medidas en metros.
# Origen: X = 0 en la cara de afuera del muro oeste de la Alcoba 1; Y = 0 en la
# cara de afuera del muro norte (arriba del plano). Y crece hacia abajo.
# Cotas de cadena tomadas del original; lo demás leído del escaneo (±5 cm).
import math, sys, os

AQUI = os.path.dirname(os.path.abspath(__file__))
ESC = 1000 / 75          # mm de papel por metro (1:75)
OX, OY = 43.5, 31.5         # dónde cae el (0,0) de la casa en la hoja (mm)
HOJA = (420, 297)

def M(x, y):
    return (OX + x * ESC, OY + y * ESC)

def f(v):
    return f'{v:.2f}'.rstrip('0').rstrip('.')

def cota(v):          # 0.8 -> "0,80"; 20.3 -> "20,30"
    return f'{v:.2f}'.replace('.', ',')

# ----------------------------------------------------------------- muros
# rectángulos [x1, y1, x2, y2] en metros
MUROS = [
    # bloque norte
    (0, 0, 20.30, .25),                 # muro norte
    (0, 0, .15, 6.85),                  # muro oeste alcoba 1
    (0, 6.70, 2.95, 6.85),              # muro sur alcoba 1 (tramo oeste)
    (2.85, 6.00, 3.00, 6.85),           # nicho: lado oeste
    (2.85, 6.00, 4.30, 6.25),           # nicho: muro de arriba
    (2.85, 6.70, 7.55, 6.85),           # muro sur alcoba 1 / vestier
    (4.15, 0, 4.30, 3.15),              # alcoba 1 / baño 1
    (4.15, 4.35, 4.30, 6.85),           # alcoba 1 / vestier
    (4.15, 3.00, 6.75, 3.15),           # muro sur baño 1
    (4.30, 1.40, 5.10, 1.55),           # muretes de tina y ducha
    (5.85, 1.40, 6.60, 1.55),
    (6.60, 0, 6.75, 6.85),              # baño 1 / patio 1 y pasillo
    (4.15, 4.35, 7.55, 4.50),           # muro sur del pasillo de la alcoba 1
    (7.40, 4.35, 7.55, 12.20),          # estadero y sala, lado oeste/este
    (6.75, 2.95, 7.40, 3.12),           # jardinera al sur del patio 1
    (10.75, 0, 10.90, 3.10),            # costura / patio 1
    (10.75, 2.95, 12.20, 3.10),         # sur de costura (tramo bajo)
    (12.10, 2.60, 12.20, 3.10),
    (12.10, 2.60, 14.20, 2.75),         # muro norte del hall de alcobas
    (14.05, 0, 14.20, 2.75),            # costura / clósets
    (14.90, 0, 15.05, 2.60),            # entre clósets
    (15.60, 0, 15.75, 7.95),            # hall / alcobas 2 y 3
    (15.60, 3.85, 20.30, 4.10),         # alcoba 2 / alcoba 3
    (19.85, 0, 20.00, 3.85),            # muro este alcoba 2
    (20.15, 3.85, 20.30, 7.95),         # muro este alcoba 3
    (15.60, 7.70, 20.30, 7.95),         # muro sur alcoba 3
    # baños 2 (social y de alcobas)
    (12.05, 4.30, 12.20, 7.95),
    (13.50, 4.30, 13.65, 7.95),
    (12.20, 4.85, 13.50, 4.95),
    (12.20, 6.55, 13.50, 6.68),
    (14.75, 4.85, 14.85, 5.45),
    (13.65, 5.80, 14.10, 5.92),
    (14.75, 5.35, 15.60, 5.45),
    (7.40, 7.80, 15.75, 7.95),          # muro de la chimenea / sur de baños
    # entrada y estudio
    (14.95, 8.95, 15.08, 9.45),         # machón al lado de la puerta principal
    (13.45, 9.40, 16.15, 9.55),         # muro norte del estudio
    (13.45, 9.40, 13.60, 12.45),        # muro oeste del estudio
    (17.85, 10.55, 18.00, 12.45),       # muro este del estudio
    # ala sur (comedor a servicio)
    (1.20, 12.20, 3.60, 12.45),         # muro norte (hasta la corrediza)
    (5.40, 12.20, 20.30, 12.45),        # muro norte (resto)
    (1.20, 12.20, 1.35, 18.00),         # oeste comedor
    (5.40, 12.20, 5.55, 18.00),         # comedor / desayunos
    (8.05, 12.20, 8.20, 18.00),         # desayunos / cocina
    (12.20, 12.20, 12.35, 18.00),       # cocina / escalera
    (13.45, 12.20, 13.60, 13.00),       # escalera / ropas (arriba)
    (13.45, 14.00, 13.60, 18.00),       # escalera / ropas (abajo)
    (17.30, 12.20, 17.45, 18.00),       # ropas / servicio
    (17.45, 16.40, 20.15, 16.55),       # servicio / su baño
    (20.15, 12.20, 20.30, 18.00),       # muro este
    (1.20, 17.75, 20.30, 18.00),        # muro sur
]
# muro diagonal norte del estudio (polígono)
DIAG = [(16.05, 9.40), (18.40, 10.50), (18.40, 10.70), (17.85, 10.70), (17.85, 10.55), (16.05, 9.55)]

# ------------------------------------------------------------- aberturas
# ('puerta', x1,y1,x2,y2, bisagra 'a'|'b', abre '+'|'-', nombre)
#   a = extremo de menor coordenada, b = de mayor; + = hacia X o Y mayor
# ('vaiven', ...) puerta de vaivén; ('ventana', x1,y1,x2,y2); ('vidrio', ...);
# ('corrediza', x1,y1,x2,y2)
ABERTURAS = [
    ('puerta', 0, 2.75, .15, 3.65, 'b', '+'),            # alcoba 1 al patio oeste
    ('ventana', -.55, 4.05, .15, 5.65),                   # ventana saliente alcoba 1
    ('puerta', 5.05, 3.00, 5.85, 3.15, 'a', '-'),         # baño 1
    ('puerta', 6.60, 3.40, 6.75, 4.20, 'b', '-'),         # suite alcoba 1 desde el estadero
    ('puerta', 5.05, 4.35, 5.85, 4.50, 'b', '+'),         # vestier
    ('vidrio', 7.40, 2.97, 10.75, 3.10),                  # vidrio patio 1
    ('ventana', 10.75, .25, 10.90, 1.70),                 # costura al patio 1
    ('ventana', 10.75, 1.80, 10.90, 2.60),
    ('puerta', 13.40, 2.60, 14.20, 2.75, 'b', '-'),       # costura
    ('puerta', 15.60, 2.90, 15.75, 3.70, 'b', '+'),       # alcoba 2
    ('puerta', 15.60, 4.20, 15.75, 5.00, 'a', '+'),       # alcoba 3
    ('ventana', 19.85, 2.45, 20.00, 3.85),                # alcoba 2 este
    ('ventana', 20.15, 6.30, 20.30, 7.70),                # alcoba 3 este
    ('puerta', 12.85, 6.55, 13.50, 6.68, 'b', '-'),  # baño social: interior
    ('puerta', 12.75, 7.80, 13.50, 7.95, 'b', '-'),       # baño social desde la entrada
    ('puerta', 11.20, 7.80, 12.05, 7.95, 'b', '-'),       # estadero al corredor
    ('puerta', 14.85, 5.35, 15.60, 5.45, 'b', '+'),  # baño de alcobas
    ('puerta', 14.95, 8.05, 15.08, 8.95, 'a', '-'),       # PUERTA PRINCIPAL
    ('puerta', 13.45, 11.35, 13.60, 12.20, 'b', '+'),     # estudio
    ('ventana', 17.85, 10.75, 18.00, 12.20),              # estudio este
    ('vidrio', 2.45, 6.85, 2.55, 11.35),                  # sala: vidrio a la terraza
    ('puerta', 2.45, 11.35, 2.55, 12.20, 'b', '+'),       # sala a la terraza
    ('ventana', 7.40, 8.00, 7.55, 9.45),                  # sala al patio 2
    ('vidrio', 7.40, 10.60, 7.55, 12.20),                 # sala a la galería
    ('vidrio', 7.55, 10.78, 11.05, 10.86),                # patio 2 (sur)
    ('vidrio', 10.97, 7.95, 11.05, 10.86),                # patio 2 (este)
    ('corrediza', 3.60, 12.20, 5.40, 12.45),              # sala - comedor
    ('ventana', 1.20, 13.00, 1.35, 14.70),                # comedor oeste
    ('ventana', 1.20, 15.50, 1.35, 17.20),
    ('vaiven', 5.40, 13.00, 5.55, 14.00, 'a', '+'),       # comedor - desayunos
    ('vaiven', 8.05, 13.00, 8.20, 14.00, 'a', '+'),       # desayunos - cocina
    ('vidrio', 5.55, 16.80, 8.05, 16.95),                 # desayunos a su jardinera
    ('puerta', 12.20, 13.05, 12.35, 14.00, 'a', '-'),     # cocina - escalera
    ('puerta', 12.45, 12.20, 13.35, 12.45, 'b', '+'),     # galería - escalera
    ('puerta', 17.30, 13.15, 17.45, 14.05, 'a', '+'),     # ropas - servicio
    ('puerta', 17.55, 16.40, 18.25, 16.55, 'a', '+'),     # baño de servicio
    ('ventana', 20.15, 13.00, 20.30, 15.00),              # servicio este
    ('ventana', 20.15, 17.35, 20.30, 17.75),              # baño servicio
]

# ----------------------------------------------------------- espacios
# (nombre, polígono o rect, mostrar medidas (an, la) o None, punto del rótulo, piso)
def R(x1, y1, x2, y2):
    return [(x1, y1), (x2, y1), (x2, y2), (x1, y2)]

ESPACIOS = [
    ('Alcoba 1', R(.15, .25, 4.15, 6.70), (4.00, 6.45), (2.15, 2.0), None),
    ('Baño 1', R(4.30, .25, 6.60, 3.00), (2.30, 2.75), (5.40, 1.78), None),
    ('Vestier', R(4.30, 4.50, 6.60, 6.70), None, (5.45, 6.35), None),
    ('Patio 1', R(6.75, .25, 10.75, 2.97), (4.00, 2.75), (8.75, 1.55), 'jardin'),
    ('Costura', R(10.90, .25, 14.05, 2.95), (3.30, 2.35), (12.45, 1.25), None),
    ('Alcoba 2', R(15.75, .25, 19.85, 3.85), (4.10, 3.60), (17.75, 1.55), None),
    ('Alcoba 3', R(15.75, 4.10, 20.15, 7.70), (4.10, 3.60), (17.6, 6.25), None),
    ('Hall alcobas', R(12.20, 2.75, 15.60, 4.30), None, (13.55, 3.55), None),
    ('Estadero', R(7.55, 3.12, 12.05, 7.80), (4.50, 4.70), (9.75, 5.25), None),
    ('Baño\nsocial', R(12.20, 4.95, 13.50, 7.80), None, (13.17, 5.22), None),
    ('Baño\nalcobas', R(13.65, 5.45, 15.60, 7.80), None, (14.45, 6.80), None),
    ('Terraza', R(.15, 6.85, 2.45, 12.20), (2.30, 5.35), (1.30, 9.2), 'deck'),
    ('Sala', R(2.55, 6.85, 7.40, 12.20), (4.85, 5.35), (4.95, 9.0), None),
    ('Patio 2', R(7.55, 7.95, 10.97, 10.78), (3.30, 2.85), (9.25, 9.3), 'jardin'),
    ('Galería', R(7.55, 10.86, 13.45, 12.20), None, (10.0, 11.55), None),
    ('Corredor', R(11.05, 7.95, 13.45, 10.86), None, (12.25, 9.9), None),
    ('Entrada', R(13.60, 7.95, 14.95, 9.40), None, (14.25, 9.05), None),
    ('Estudio', [(13.60, 9.55), (16.05, 9.55), (17.85, 10.55), (17.85, 12.20), (13.60, 12.20)], None, (15.6, 11.2), None),
    ('Comedor', R(1.35, 12.45, 5.40, 17.75), (4.05, 5.30), (3.35, 15.1), None),
    ('Desayunos', R(5.55, 12.45, 8.05, 16.80), (2.50, 4.35), (6.8, 14.9), None),
    ('Cocina', R(8.20, 12.45, 12.20, 17.75), (4.00, 5.30), (10.2, 15.55), None),
    ('Ropas', R(13.60, 12.45, 17.30, 17.75), (3.70, 5.30), (15.45, 14.1), None),
    ('Servicio', R(17.45, 12.45, 20.15, 16.40), (2.70, 3.95), (18.8, 14.6), None),
    ('Baño serv.', R(17.45, 16.55, 20.15, 17.75), None, (18.85, 16.80), None),
]

# ============================================================ dibujo SVG
out = []
def add(s): out.append(s)

def poly(pts, **kw):
    p = ' '.join(f'{f(M(*q)[0])},{f(M(*q)[1])}' for q in pts)
    a = ' '.join(f'{k.replace("_", "-")}="{v}"' for k, v in kw.items())
    add(f'<polygon points="{p}" {a}/>')

def rect(x1, y1, x2, y2, **kw):
    poly(R(x1, y1, x2, y2), **kw)

def line(x1, y1, x2, y2, **kw):
    a = M(x1, y1); b = M(x2, y2)
    at = ' '.join(f'{k.replace("_", "-")}="{v}"' for k, v in kw.items())
    add(f'<line x1="{f(a[0])}" y1="{f(a[1])}" x2="{f(b[0])}" y2="{f(b[1])}" {at}/>')

def text(x, y, s, size=2.6, anchor='middle', weight=400, fill='#1d2430', rot=0, mm=False, cls=''):
    px, py = (x, y) if mm else M(x, y)
    tr = f' transform="rotate({rot} {f(px)} {f(py)})"' if rot else ''
    add(f'<text x="{f(px)}" y="{f(py)}" font-size="{size}" text-anchor="{anchor}" '
        f'font-weight="{weight}" fill="{fill}"{tr}>{s}</text>')

def arc(cx, cy, r, a0, a1, **kw):
    # arco en metros, ángulos en grados (0 = +X, 90 = +Y)
    p0 = M(cx + r * math.cos(math.radians(a0)), cy + r * math.sin(math.radians(a0)))
    p1 = M(cx + r * math.cos(math.radians(a1)), cy + r * math.sin(math.radians(a1)))
    sweep = 1 if (a1 - a0) % 360 < 180 else 0
    at = ' '.join(f'{k.replace("_", "-")}="{v}"' for k, v in kw.items())
    add(f'<path d="M{f(p0[0])},{f(p0[1])} A{f(r*ESC)},{f(r*ESC)} 0 0 {sweep} {f(p1[0])},{f(p1[1])}" fill="none" {at}/>')

TINTA = '#1d2430'
MURO = '#2b3340'
AZUL = '#2f5d8a'
FINO = 'stroke="#1d2430" stroke-width="0.18" fill="none"'

add(f'<svg xmlns="http://www.w3.org/2000/svg" width="{HOJA[0]}mm" height="{HOJA[1]}mm" '
    f'viewBox="0 0 {HOJA[0]} {HOJA[1]}" font-family="Inter, DejaVu Sans, sans-serif">')
add('<defs>'
    '<pattern id="jardin" width="3" height="3" patternUnits="userSpaceOnUse">'
    '<rect width="3" height="3" fill="#eef3e8"/><circle cx="0.8" cy="0.8" r="0.22" fill="#9fb58c"/>'
    '<circle cx="2.3" cy="2.1" r="0.18" fill="#9fb58c"/></pattern>'
    '<pattern id="ladrillo" width="2.4" height="1.2" patternUnits="userSpaceOnUse">'
    '<rect width="2.4" height="1.2" fill="#f3e6dc"/><path d="M0 .6H2.4M1.2 0V.6M0 .6V1.2" stroke="#b9917a" stroke-width=".12"/></pattern>'
    '</defs>')
add(f'<rect width="{HOJA[0]}" height="{HOJA[1]}" fill="#fff"/>')
# marco
add(f'<rect x="5" y="5" width="{HOJA[0]-10}" height="{HOJA[1]-10}" fill="none" stroke="{TINTA}" stroke-width="0.5"/>')

# --- pisos especiales
for nom, pts, medidas, pos, piso in ESPACIOS:
    if piso == 'jardin':
        poly(pts, fill='url(#jardin)')
    elif piso == 'deck':
        poly(pts, fill='#f6efe4')
        x1, y1 = pts[0]; x2, y2 = pts[2]
        y = y1 + .35
        while y < y2:
            line(x1, y, x2, y, stroke='#c9b391', stroke_width=0.12)
            y += .35
# jardinera de la alcoba 2, del desayuno y del estudio; porche y escalones
for r_ in [(20.00, .25, 20.30, 3.85), (5.55, 16.95, 8.05, 17.75), (18.00, 10.70, 18.40, 12.20)]:
    rect(*r_, fill='url(#jardin)', stroke=TINTA, stroke_width=0.18)
rect(15.08, 7.95, 16.95, 9.40, fill='#f4f4f1')                 # porche cubierto
poly([(16.95, 7.95), (18.45, 7.95), (18.45, 10.55), (16.05 + (16.95-16.05), 9.40 + (16.95-16.05) * 1.10/2.35)], fill='url(#ladrillo)')

# --- muros (relleno)
for m in MUROS:
    rect(*m, fill=MURO)
poly(DIAG, fill=MURO)
# ventana saliente (bay) alcoba 1: base
rect(-.55, 4.05, 0, 5.65, fill='#fff', stroke=TINTA, stroke_width=0.25)
# muro bajo exterior de la jardinera de alcoba 2
rect(20.22, .25, 20.30, 3.85, fill=MURO)

# --- aberturas
def abertura(a):
    tipo = a[0]; x1, y1, x2, y2 = a[1:5]
    horiz = (x2 - x1) > (y2 - y1)
    rect(x1, y1, x2, y2, fill='#fff')
    if tipo in ('ventana', 'vidrio'):
        if tipo == 'ventana':
            rect(x1, y1, x2, y2, fill='#fff', stroke=TINTA, stroke_width=0.18)
        if horiz:
            ym = (y1 + y2) / 2
            line(x1, ym, x2, ym, stroke=AZUL, stroke_width=0.35)
            if tipo == 'vidrio':
                line(x1, y1, x2, y1, stroke=TINTA, stroke_width=0.15); line(x1, y2, x2, y2, stroke=TINTA, stroke_width=0.15)
        else:
            xm = (x1 + x2) / 2
            line(xm, y1, xm, y2, stroke=AZUL, stroke_width=0.35)
            if tipo == 'vidrio':
                line(x1, y1, x1, y2, stroke=TINTA, stroke_width=0.15); line(x2, y1, x2, y2, stroke=TINTA, stroke_width=0.15)
        return
    if tipo == 'corrediza':
        L = x2 - x1; h = (y2 - y1)
        rect(x1, y1 + h * .2, x1 + L * .55, y1 + h * .45, fill='#fff', stroke=TINTA, stroke_width=0.2)
        rect(x2 - L * .55, y1 + h * .55, x2, y1 + h * .8, fill='#fff', stroke=TINTA, stroke_width=0.2)
        return
    bis, abre = a[5], a[6]
    s = 1 if abre == '+' else -1
    if horiz:
        L = a[7] if len(a) > 7 else (x2 - x1)
        hx = x1 if bis == 'a' else x2
        fy = y2 if s > 0 else y1
        ox = x2 if bis == 'a' else x1               # jamba opuesta
        tip = (hx, fy + s * L)
        line(hx, fy, tip[0], tip[1], stroke=TINTA, stroke_width=0.35)
        a0 = 90 * s; a1 = 0 if ox > hx else 180
        arc(hx, fy, L, a0, a1, stroke=TINTA, stroke_width=0.15) if (a1 - a0) % 360 < 180 else arc(hx, fy, L, a1, a0, stroke=TINTA, stroke_width=0.15)
        if tipo == 'vaiven':
            fy2 = y1 if s > 0 else y2
            arc(hx, fy2, L, -90 * s, a1, stroke=TINTA, stroke_width=0.12, stroke_dasharray='0.6 0.4') if (a1 + 90 * s) % 360 < 180 else arc(hx, fy2, L, a1, -90 * s, stroke=TINTA, stroke_width=0.12, stroke_dasharray='0.6 0.4')
        ancho = x2 - x1
    else:
        L = a[7] if len(a) > 7 else (y2 - y1)
        hy = y1 if bis == 'a' else y2
        fx = x2 if s > 0 else x1
        oy = y2 if bis == 'a' else y1
        tip = (fx + s * L, hy)
        line(fx, hy, tip[0], tip[1], stroke=TINTA, stroke_width=0.35)
        a0 = 0 if s > 0 else 180; a1 = 90 if oy > hy else -90
        if (a1 - a0) % 360 < 180: arc(fx, hy, L, a0, a1, stroke=TINTA, stroke_width=0.15)
        else: arc(fx, hy, L, a1, a0, stroke=TINTA, stroke_width=0.15)
        if tipo == 'vaiven':
            fx2 = x1 if s > 0 else x2
            b0 = 180 if s > 0 else 0
            if (a1 - b0) % 360 < 180: arc(fx2, hy, L, b0, a1, stroke=TINTA, stroke_width=0.12, stroke_dasharray='0.6 0.4')
            else: arc(fx2, hy, L, a1, b0, stroke=TINTA, stroke_width=0.12, stroke_dasharray='0.6 0.4')
        ancho = y2 - y1

for a in ABERTURAS:
    abertura(a)

# --- muebles fijos y aparatos (trazo fino)
def caja(x1, y1, x2, y2, sw=0.2, fill='#fff', dash=None):
    kw = dict(fill=fill, stroke=TINTA, stroke_width=sw)
    if dash: kw['stroke_dasharray'] = dash
    rect(x1, y1, x2, y2, **kw)

def closet(x1, y1, x2, y2):
    caja(x1, y1, x2, y2)
    line(x1, y1, x2, y2, stroke=TINTA, stroke_width=0.1); line(x1, y2, x2, y1, stroke=TINTA, stroke_width=0.1)

def sanitario(cx, cy, lado):   # lado = dónde queda el tanque: 'n','s','e','o'
    rot = {'n': 0, 's': 180, 'e': 90, 'o': -90}[lado]
    px, py = M(cx, cy)
    k = ESC
    add(f'<g transform="translate({f(px)} {f(py)}) rotate({rot})" fill="#fff" stroke="{TINTA}" stroke-width="0.2">'
        f'<rect x="{f(-.22*k)}" y="{f(-.36*k)}" width="{f(.44*k)}" height="{f(.18*k)}" rx="0.4"/>'
        f'<ellipse cx="0" cy="{f(.06*k)}" rx="{f(.19*k)}" ry="{f(.24*k)}"/></g>')

def lavamanos(x1, y1, x2, y2):
    caja(x1, y1, x2, y2)
    cx, cy = (x1 + x2) / 2, (y1 + y2) / 2
    px, py = M(cx, cy)
    add(f'<ellipse cx="{f(px)}" cy="{f(py)}" rx="{f((x2-x1)*ESC*.32)}" ry="{f((y2-y1)*ESC*.3)}" fill="none" stroke="{TINTA}" stroke-width="0.15"/>')

def ducha(x1, y1, x2, y2):
    caja(x1, y1, x2, y2, sw=0.15)
    line(x1, y1, x2, y2, stroke=TINTA, stroke_width=0.1); line(x1, y2, x2, y1, stroke=TINTA, stroke_width=0.1)
    px, py = M((x1 + x2) / 2, (y1 + y2) / 2)
    add(f'<circle cx="{f(px)}" cy="{f(py)}" r="0.5" fill="#fff" stroke="{TINTA}" stroke-width="0.15"/>')

# baño 1
add(f'<rect x="{f(M(4.38,.32)[0])}" y="{f(M(4.38,.32)[1])}" width="{f(1.2*ESC)}" height="{f(1.0*ESC)}" rx="2" fill="#fff" stroke="{TINTA}" stroke-width="0.2"/>')
add(f'<rect x="{f(M(4.48,.42)[0])}" y="{f(M(4.48,.42)[1])}" width="{f(1.0*ESC)}" height="{f(.8*ESC)}" rx="3" fill="none" stroke="{TINTA}" stroke-width="0.12"/>')
ducha(5.95, .25, 6.60, 1.40)
line(5.90, .25, 5.90, 1.40, stroke=AZUL, stroke_width=0.3)
lavamanos(4.30, 1.95, 4.80, 2.45)
sanitario(6.33, 1.95, 'e')
caja(6.05, 2.48, 6.55, 2.85)                 # bidé
# alcoba 1: clóset, nicho
closet(.15, 6.25, 2.85, 6.70)
caja(3.00, 6.25, 4.15, 6.70)
caja(3.15, 6.35, 3.95, 6.60, sw=0.12, dash='0.6 0.4')
# vestier
closet(4.30, 4.50, 5.00, 6.70)
closet(5.95, 4.50, 6.60, 6.70)
closet(6.75, 4.50, 7.40, 6.00)
# costura y clósets del hall
caja(10.90, 2.50, 12.10, 2.95)
closet(14.20, .25, 14.90, 2.60)
closet(15.05, .25, 15.60, 2.60)
# alcobas 2 y 3
caja(19.60, .25, 19.85, 2.15)
closet(19.55, 4.10, 20.15, 6.15)
# baños 2
closet(12.20, 4.30, 13.50, 4.85)
sanitario(12.60, 5.45, 'o')
lavamanos(12.30, 6.00, 12.75, 6.45)
caja(12.25, 6.90, 12.75, 7.80)               # mueble de la entrada del baño social
px, py = M(14.20, 4.95)
add(f'<path d="M{f(M(13.65,5.80)[0])},{f(M(13.65,5.80)[1])} V{f(M(0,4.95)[1])} '
    f'A{f(.55*ESC)},{f(.55*ESC)} 0 0 1 {f(M(14.75,4.95)[0])},{f(M(14.75,4.95)[1])} V{f(M(0,5.80)[1])}" '
    f'fill="#fff" stroke="{TINTA}" stroke-width="0.25"/>')
line(13.70, 4.45, 14.70, 5.75, stroke=TINTA, stroke_width=0.1); line(14.70, 4.45, 13.70, 5.75, stroke=TINTA, stroke_width=0.1)
lavamanos(13.68, 6.50, 14.05, 7.35)
caja(13.68, 5.95, 14.00, 6.42)
caja(14.95, 6.42, 15.45, 6.75)               # bidé
sanitario(15.20, 7.30, 'e')
# estadero: chimenea y banca
caja(7.60, 7.15, 10.95, 7.80)
poly([(8.40, 7.22), (9.15, 7.22), (9.00, 7.55), (8.55, 7.55)], fill='#e9e3dc', stroke=TINTA, stroke_width=0.2)
rect(10.80, 7.15, 10.95, 7.80, fill=MURO)
# sala: machón
caja(7.05, 9.50, 7.40, 10.55)
# terraza: postes
for yy in (6.95, 8.55, 10.45, 12.10):
    rect(.08, yy - .08, .22, yy + .08, fill=MURO)
for yy in (7.55, 8.55, 9.55, 10.45):
    rect(2.43, yy - .07, 2.57, yy + .07, fill=MURO)
# galería: pasaplatos hacia la cocina
caja(9.20, 12.12, 9.80, 12.20, sw=.15); caja(9.88, 12.12, 10.25, 12.20, sw=.15)
# comedor y desayunos
caja(1.50, 17.30, 5.35, 17.75)
caja(5.60, 12.45, 8.00, 13.05)
# cocina
caja(8.20, 12.45, 12.20, 13.05)
caja(8.20, 13.95, 8.85, 17.75)
caja(8.85, 17.10, 11.05, 17.75)
for bx, by in [(9.25, 17.28), (9.85, 17.28), (9.25, 17.58), (9.85, 17.58)]:
    px, py = M(bx, by)
    add(f'<circle cx="{f(px)}" cy="{f(py)}" r="1.3" fill="none" stroke="{TINTA}" stroke-width="0.15"/>')
caja(10.25, 17.20, 10.90, 17.65)             # lavaplatos
caja(10.55, 13.95, 11.65, 14.85)
caja(11.55, 15.35, 12.20, 15.85); caja(11.55, 15.90, 12.20, 16.40)
caja(8.90, 14.95, 11.50, 17.05, sw=0.15, dash='1.2 0.7')
# escalera (14 contrahuellas, sube hacia el norte)
caja(12.35, 13.95, 13.45, 17.75, sw=0.15)
y = 14.25
while y < 16.70:
    line(12.35, y, 13.45, y, stroke=TINTA, stroke_width=0.15); y += .29
for px_, py_ in [(12.35, 16.95), (12.40, 17.40), (12.80, 17.75)]:
    line(13.45, 16.70, px_, py_, stroke=TINTA, stroke_width=0.15)
line(12.90, 17.40, 12.90, 14.15, stroke=AZUL, stroke_width=0.25)
add(f'<polygon points="{f(M(12.90,14.05)[0])},{f(M(12.90,14.05)[1])} {f(M(12.82,14.3)[0])},{f(M(12.82,14.3)[1])} {f(M(12.98,14.3)[0])},{f(M(12.98,14.3)[1])}" fill="{AZUL}"/>')
text(12.90, 17.62, 'sube', size=1.7, fill=AZUL)
# ropas
caja(13.60, 12.45, 14.65, 13.00); caja(15.75, 12.45, 16.95, 12.90)
xs = [13.60, 14.35, 15.10, 15.80, 16.55, 17.30]
for i in range(5):
    caja(xs[i] + .05, 16.95, xs[i + 1] - .05, 17.72)
    if i == 3:
        poly([(xs[i] + .12, 17.02), (xs[i + 1] - .12, 17.02), (xs[i + 1] - .2, 17.65), (xs[i] + .2, 17.65)], fill='none', stroke=TINTA, stroke_width=0.12)
caja(13.65, 15.00, 17.25, 16.90, sw=0.15, dash='1.2 0.7')
text(15.45, 16.0, 'tendedero', size=1.8, fill='#6b7380')
# servicio
closet(17.90, 12.45, 20.15, 13.00)
ducha(19.40, 16.55, 20.15, 17.75)
sanitario(18.75, 17.38, 's')
lavamanos(17.70, 17.30, 18.20, 17.75)
# escalones de la entrada (bajan al jardín)
for xx in (16.95, 17.40, 17.95):
    yb = 9.40 + (xx - 16.05) * 1.10 / 2.35
    line(xx, 7.95, xx, yb, stroke=TINTA, stroke_width=0.2)

# --- rótulos de espacios
def area(pts):
    s = 0
    for i in range(len(pts)):
        x1, y1 = pts[i]; x2, y2 = pts[(i + 1) % len(pts)]
        s += x1 * y2 - x2 * y1
    return abs(s) / 2

for nom, pts, medidas, pos, piso in ESPACIOS:
    x, y = pos
    big = area(pts) > 8
    partes = nom.upper().split('\n')
    for i, pt in enumerate(partes):
        text(x, y + i * .2, pt, size=2.7 if big else 1.7, weight=700)
    y += (len(partes) - 1) * .2
    linea2 = f'{area(pts):.1f} m²'.replace('.', ',')
    if medidas:
        linea2 = f'{cota(medidas[0])} × {cota(medidas[1])} · ' + linea2
    text(x, y + (.33 if big else .22), linea2, size=1.9 if big else 1.4, fill='#4a5361')

text(16.0, 8.55, 'PORCHE', size=1.8, weight=700)
text(17.75, 9.15, 'escalones', size=1.6, fill='#6b3f2a', rot=-90)
text(-.27, 4.85, 'ventana saliente', size=1.4, fill='#4a5361', rot=-90)

# --- anchos de puertas
for a in ABERTURAS:
    if a[0] in ('puerta', 'vaiven', 'corrediza'):
        x1, y1, x2, y2 = a[1:5]
        horiz = (x2 - x1) > (y2 - y1)
        w = (x2 - x1) if horiz else (y2 - y1)
        cx, cy = (x1 + x2) / 2, (y1 + y2) / 2
        if horiz:
            px, py = M(cx, cy)
            text(px, py + (3.6 if a[0] == 'corrediza' else .55), cota(w), size=1.4, fill='#a0412d', mm=True)
        else:
            px, py = M(cx, cy); text(px + .55, py, cota(w), size=1.4, fill='#a0412d', mm=True, rot=-90)

# --- cotas exteriores
def cadena_h(xs, y, rotulos=None, tick=1.2, size=1.9):
    py = M(0, y)[1]
    a = M(xs[0], 0)[0]; b = M(xs[-1], 0)[0]
    add(f'<line x1="{f(a)}" y1="{f(py)}" x2="{f(b)}" y2="{f(py)}" stroke="{TINTA}" stroke-width="0.15"/>')
    for x in xs:
        px = M(x, 0)[0]
        add(f'<line x1="{f(px-.6)}" y1="{f(py+.6)}" x2="{f(px+.6)}" y2="{f(py-.6)}" stroke="{TINTA}" stroke-width="0.3"/>')
        add(f'<line x1="{f(px)}" y1="{f(py-tick)}" x2="{f(px)}" y2="{f(py+tick)}" stroke="{TINTA}" stroke-width="0.1"/>')
    prev_small = False
    for i in range(len(xs) - 1):
        w = xs[i + 1] - xs[i]
        px = (M(xs[i], 0)[0] + M(xs[i + 1], 0)[0]) / 2
        s = rotulos[i] if rotulos else cota(w)
        small = w < .5
        ty = py + 2.0 if (small and prev_small) else py - .7
        prev_small = small and not (small and prev_small)
        add(f'<text x="{f(px)}" y="{f(ty)}" font-size="{size*.78 if small else size}" text-anchor="middle" fill="{TINTA}">{s}</text>')

def cadena_v(ys, x, tick=1.2, size=1.9, lado=-1):
    px = M(x, 0)[0]
    a = M(0, ys[0])[1]; b = M(0, ys[-1])[1]
    add(f'<line x1="{f(px)}" y1="{f(a)}" x2="{f(px)}" y2="{f(b)}" stroke="{TINTA}" stroke-width="0.15"/>')
    for y in ys:
        py = M(0, y)[1]
        add(f'<line x1="{f(px-.6)}" y1="{f(py+.6)}" x2="{f(px+.6)}" y2="{f(py-.6)}" stroke="{TINTA}" stroke-width="0.3"/>')
        add(f'<line x1="{f(px-tick)}" y1="{f(py)}" x2="{f(px+tick)}" y2="{f(py)}" stroke="{TINTA}" stroke-width="0.1"/>')
    prev_small = False
    for i in range(len(ys) - 1):
        w = ys[i + 1] - ys[i]
        py = (M(0, ys[i])[1] + M(0, ys[i + 1])[1]) / 2
        small = w < .5
        otro = small and prev_small
        prev_small = small and not otro
        tx = px + (-lado * 2.0 if otro else lado * .7)
        add(f'<text x="{f(tx)}" y="{f(py)}" font-size="{size*.78 if small else size}" text-anchor="middle" fill="{TINTA}" transform="rotate(-90 {f(tx)} {f(py)})">{cota(w)}</text>')

# arriba
TOP = [0, .15, 4.15, 4.30, 6.60, 6.75, 10.75, 10.90, 14.20, 14.90, 15.05, 15.60, 15.75, 19.85, 20.00, 20.30]
cadena_h(TOP, -.85)
cadena_h([0, 20.30], -1.5)
# abajo
BOT = [1.20, 1.35, 5.40, 5.55, 8.05, 8.20, 12.20, 12.35, 13.45, 13.60, 17.30, 17.45, 20.15, 20.30]
cadena_h(BOT, 18.6)
cadena_h([0, 1.20, 20.30], 19.25)
# izquierda: aberturas y espacios
cadena_v([0, 2.75, 3.65, 4.05, 5.65, 6.85], -.95)
cadena_v([12.20, 13.00, 14.70, 15.50, 17.20, 18.00], .35, lado=-1)
cadena_v([0, .25, 6.70, 6.85, 12.20, 12.45, 17.75, 18.00], -1.6)
cadena_v([0, 18.00], -2.25)
# derecha: aberturas y espacios
R1 = [0, .25, 2.30, 2.45, 3.85, 4.10, 6.15, 6.30, 7.70, 7.95, 12.20, 12.45, 16.40, 16.55, 17.75, 18.00]
cadena_v(R1, 21.3, lado=1)
cadena_v([12.20, 13.00, 15.00, 17.35, 17.75, 18.00], 20.7, lado=1)
cadena_v([0, 18.00], 21.95, lado=1)
# aclaraciones de lote

# --- cuadro de rótulo (derecha)
bx = 347; by = 10; bw = 64
add(f'<line x1="{bx-4}" y1="5" x2="{bx-4}" y2="{HOJA[1]-5}" stroke="{TINTA}" stroke-width="0.35"/>')
def T(y, s, size=3, w=400, fill=TINTA, x=None):
    add(f'<text x="{x if x is not None else bx}" y="{y}" font-size="{size}" font-weight="{w}" fill="{fill}">{s}</text>')
T(by + 8, 'PLANO CASA BOGOTÁ', 5.2, 800)
T(by + 14.5, 'Planta del primer piso', 3.6, 600)
T(by + 20, 'Redibujo acotado del plano original', 2.8, 400, '#4a5361')
yy = by + 30
add(f'<line x1="{bx}" y1="{yy}" x2="{bx+bw}" y2="{yy}" stroke="{TINTA}" stroke-width="0.25"/>')
for k, v in [('Escala', '1:75 en hoja A3 (42 × 29,7 cm)'), ('Medidas', 'en metros'), ('Fecha', '17 de diciembre de 2026'),
             ('Muros', 'ext. 0,15–0,25 · int. 0,10–0,15'), ('Altura', 'muros 2,50 · dinteles 2,10')]:
    yy += 6
    T(yy, k.upper(), 2.0, 700, '#4a5361'); T(yy + 3.2, v, 2.7)
    yy += 2
# escala gráfica
yy += 10
T(yy - 2, 'ESCALA GRÁFICA', 2.0, 700, '#4a5361')
for i in range(4):
    x0 = bx + i * ESC
    add(f'<rect x="{f(x0)}" y="{yy}" width="{f(ESC)}" height="1.6" fill="{TINTA if i % 2 == 0 else "#fff"}" stroke="{TINTA}" stroke-width="0.2"/>')
    add(f'<text x="{f(x0)}" y="{yy+4.4}" font-size="2" text-anchor="middle">{i}</text>')
add(f'<text x="{f(bx+4*ESC)}" y="{yy+4.4}" font-size="2" text-anchor="middle">4 m</text>')
# convenciones
yy += 13
T(yy, 'CONVENCIONES', 2.0, 700, '#4a5361')
def conv(y, dib, s):
    add(dib); T(y + 1.3, s, 2.4, x=bx + 14)
yy += 4
conv(yy, f'<rect x="{bx}" y="{yy}" width="10" height="2" fill="{MURO}"/>', 'Muro')
yy += 5
conv(yy, f'<rect x="{bx}" y="{yy}" width="10" height="2" fill="#fff" stroke="{TINTA}" stroke-width="0.18"/><line x1="{bx}" y1="{yy+1}" x2="{bx+10}" y2="{yy+1}" stroke="{AZUL}" stroke-width="0.35"/>', 'Ventana')
yy += 5
conv(yy, f'<line x1="{bx}" y1="{yy+.4}" x2="{bx+10}" y2="{yy+.4}" stroke="{TINTA}" stroke-width="0.15"/><line x1="{bx}" y1="{yy+1}" x2="{bx+10}" y2="{yy+1}" stroke="{AZUL}" stroke-width="0.35"/><line x1="{bx}" y1="{yy+1.6}" x2="{bx+10}" y2="{yy+1.6}" stroke="{TINTA}" stroke-width="0.15"/>', 'Vidrio fijo / puerta vidriera')
yy += 5
conv(yy, f'<line x1="{bx+1}" y1="{yy+2}" x2="{bx+1}" y2="{yy-3}" stroke="{TINTA}" stroke-width="0.35"/><path d="M{bx+1},{yy-3} A5,5 0 0 1 {bx+6},{yy+2}" fill="none" stroke="{TINTA}" stroke-width="0.15"/>', 'Puerta (el arco indica hacia dónde abre)')
yy += 5
conv(yy, f'<rect x="{bx}" y="{yy}" width="6" height=".8" fill="#fff" stroke="{TINTA}" stroke-width="0.2"/><rect x="{bx+4}" y="{yy+1.1}" width="6" height=".8" fill="#fff" stroke="{TINTA}" stroke-width="0.2"/>', 'Puerta corrediza')
yy += 5
conv(yy, f'<rect x="{bx}" y="{yy-.5}" width="10" height="3" fill="url(#jardin)" stroke="{TINTA}" stroke-width="0.15"/>', 'Patio o jardinera (sin techo)')
yy += 5
conv(yy, f'<rect x="{bx}" y="{yy-.5}" width="10" height="3" fill="#fff" stroke="{TINTA}" stroke-width="0.2"/><path d="M{bx},{yy-.5} l10,3 M{bx},{yy+2.5} l10,-3" stroke="{TINTA}" stroke-width="0.1"/>', 'Clóset o mueble fijo')
yy += 5
add(f'<text x="{bx+5}" y="{yy+1.6}" font-size="2" text-anchor="middle" fill="#a0412d">0,80</text>'); T(yy + 1.3, 'Ancho de la puerta', 2.4, x=bx + 14)
# notas
yy += 11
T(yy, 'NOTAS', 2.0, 700, '#4a5361')
notas = [
    ['Las cadenas de cotas exteriores son las del', 'plano original (20,30 · 19,10 · 18,00 m).'],
    ['Lo que el original no acota (puertas, aparatos,', 'muebles fijos) se midió sobre el dibujo: ±5 cm.'],
    ['Ancho de puerta = vano libre en el muro.'],
    ['La puerta principal da del porche a la Entrada;', 'los escalones bajan al jardín del este.'],
    ['La escalera de Ropas sube a otro piso que no', 'está en este plano.'],
    ['Patio oeste hasta el lindero: 10,55 m arriba y', '11,75 m abajo. Patio este: 5,00 m. No se dibujan.'],
    ['Verificar medidas en obra antes de construir.'],
]
for n_ in notas:
    yy += 1.2
    for j, ln in enumerate(n_):
        yy += 3.3
        T(yy, ln, 2.2, x=bx + 2.5)
        if j == 0:
            T(yy, '•', 2.2)
# cuadro de áreas
util = sum(area(p_) for n_, p_, m_, q_, piso_ in ESPACIOS if piso_ is None)
yy += 9
T(yy, 'ÁREAS (APROXIMADAS)', 2.0, 700, '#4a5361')
for k, v in [('Espacios interiores', util),
             ('Patios 1 y 2', sum(area(p_) for n_, p_, m_, q_, piso_ in ESPACIOS if piso_ == 'jardin')),
             ('Terraza de madera', sum(area(p_) for n_, p_, m_, q_, piso_ in ESPACIOS if piso_ == 'deck'))]:
    yy += 3.6
    T(yy, k, 2.3)
    add(f'<text x="{bx+bw}" y="{yy}" font-size="2.3" text-anchor="end" font-weight="600">{v:.1f} m²</text>'.replace('.', ',', 1) if False else
        f'<text x="{bx+bw}" y="{yy}" font-size="2.3" text-anchor="end" font-weight="600">{f"{v:.1f}".replace(".", ",")} m²</text>')
T(HOJA[1] - 12, 'Redibujado por Claude para Revelco a partir del', 2.0, 400, '#6b7380')
T(HOJA[1] - 9, 'escaneo del plano en papel azul.', 2.0, 400, '#6b7380')

add('</svg>')
destino = sys.argv[1] if len(sys.argv) > 1 else os.path.join(AQUI, 'plano-acotado.svg')
open(destino, 'w').write('\n'.join(out))
print('ok', destino)
