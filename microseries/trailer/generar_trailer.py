#!/usr/bin/env python3
"""Tráiler vertical (1080x1920, 30 fps) de Vértigo Studios.

Uso: python3 generar_trailer.py <carpeta_fuentes> <salida.mp4>
La carpeta de fuentes debe tener PlayfairDisplay-BoldItalic.ttf y BebasNeue.ttf
(Google Fonts). Inter Display viene del sistema.
Cifras (escena 3): las dos son ESTIMACIÓN de Omdia citadas en el estudio
(capítulo 2, fuentes F1 y F11); la pantalla lo dice. No usar cifras HIPÓTESIS.
"""
import math, os, subprocess, sys, wave
import numpy as np
from PIL import Image, ImageDraw, ImageFont, ImageFilter

W, H, FPS = 1080, 1920, 30
FUENTES, SALIDA = sys.argv[1], sys.argv[2]
INTER = '/usr/share/fonts/opentype/inter/'

NEGRO = (8, 7, 12)
BLANCO = (246, 240, 230)
ROJO = (255, 45, 85)
GRIS = (150, 146, 160)

def fuente(nombre, tam):
    ruta = os.path.join(FUENTES, nombre) if not nombre.startswith('/') else nombre
    return ImageFont.truetype(ruta, tam)

F = {
    'black': lambda s: fuente(INTER + 'InterDisplay-Black.otf', s),
    'medium': lambda s: fuente(INTER + 'InterDisplay-Medium.otf', s),
    'serif': lambda s: fuente('PlayfairDisplay-BoldItalic.ttf', s),
    'bebas': lambda s: fuente('BebasNeue.ttf', s),
}

def clamp(x, a=0.0, b=1.0):
    return max(a, min(b, x))

def ease_out(x):
    x = clamp(x)
    return 1 - (1 - x) ** 3

def ease_in_out(x):
    x = clamp(x)
    return 4 * x ** 3 if x < 0.5 else 1 - (-2 * x + 2) ** 3 / 2

# ---------- dibujo ----------

def texto(capa, t, inicio, cad, fnt, y, color=BLANCO, dur=0.45, sube=50, x=None, escala_desde=None):
    """Dibuja un texto que aparece (fundido + subida) a partir de `inicio`."""
    p = ease_out((t - inicio) / dur)
    if p <= 0:
        return
    d = ImageDraw.Draw(capa)
    bbox = d.textbbox((0, 0), cad, font=fnt)
    w = bbox[2] - bbox[0]
    xx = (W - w) / 2 - bbox[0] if x is None else x
    yy = y + (1 - p) * sube
    a = int(255 * p)
    if escala_desde:
        # golpe: empieza grande y se asienta
        s = escala_desde + (1 - escala_desde) * p
        tmp = Image.new('RGBA', (w + 40, bbox[3] + 40), (0, 0, 0, 0))
        ImageDraw.Draw(tmp).text((20 - bbox[0], 20), cad, font=fnt, fill=color + (a,))
        tmp = tmp.resize((int(tmp.width * s), int(tmp.height * s)), Image.LANCZOS)
        capa.alpha_composite(tmp, (int(W / 2 - tmp.width / 2), int(y + 20 - tmp.height / 2 + (bbox[3]) / 2 - 20)))
        return
    d.text((xx, yy), cad, font=fnt, fill=color + (a,))

def ancho(cad, fnt):
    b = ImageDraw.Draw(Image.new('RGB', (1, 1))).textbbox((0, 0), cad, font=fnt)
    return b[2] - b[0]

def lienzo():
    return Image.new('RGBA', (W, H), NEGRO + (255,))

def resplandor(capa, cx, cy, r, color, alfa):
    g = Image.new('RGBA', (W, H), (0, 0, 0, 0))
    ImageDraw.Draw(g).ellipse((cx - r, cy - r, cx + r, cy + r), fill=color + (alfa,))
    g = g.filter(ImageFilter.GaussianBlur(r * 0.6))
    capa.alpha_composite(g)

# ---------- escenas (t local en segundos) ----------

def escena_1(t):  # Un episodio. Un minuto. Un final...
    c = lienzo()
    latido = 0.5 + 0.5 * math.sin(t * 2 * math.pi * 1.1)
    resplandor(c, W // 2, 980, 420, ROJO, int(28 + 30 * latido * clamp(t / 1.5)))
    texto(c, t, 0.4, 'Un episodio.', F['black'](118), 700)
    texto(c, t, 1.3, 'Un minuto.', F['black'](118), 850)
    texto(c, t, 2.4, 'Un final que', F['serif'](104), 1060, ROJO)
    texto(c, t, 2.7, 'no te deja ir.', F['serif'](104), 1190, ROJO)
    return c

def telefono(c, t, cx, cy, w, h):
    """Teléfono con tarjetas que se deslizan hacia arriba, como un feed."""
    d = ImageDraw.Draw(c)
    x0, y0 = cx - w // 2, cy - h // 2
    pant = Image.new('RGBA', (w, h), (18, 16, 26, 255))
    dp = ImageDraw.Draw(pant)
    paso = h
    desp = (t * 0.9 % 1)
    desp = ease_in_out(clamp((desp - 0.55) / 0.45)) * paso
    colores = [((120, 20, 50), (255, 45, 85)), ((30, 40, 90), (90, 120, 255)), ((70, 30, 90), (200, 90, 255)), ((90, 50, 20), (255, 170, 60))]
    base = int(t * 0.9)
    for k in range(3):
        top = k * paso - desp
        a, b = colores[(base + k) % len(colores)]
        for yy in range(0, paso, 6):
            f = yy / paso
            col = tuple(int(a[i] * (1 - f) + b[i] * f * 0.55) for i in range(3))
            dp.rectangle((0, top + yy, w, top + yy + 6), fill=col + (255,))
        # silueta de personajes
        dp.ellipse((w * 0.30, top + h * 0.30, w * 0.52, top + h * 0.44), fill=(10, 8, 14, 200))
        dp.rounded_rectangle((w * 0.22, top + h * 0.44, w * 0.60, top + h * 0.80), 60, fill=(10, 8, 14, 200))
        dp.ellipse((w * 0.55, top + h * 0.36, w * 0.74, top + h * 0.48), fill=(10, 8, 14, 150))
        dp.rounded_rectangle((w * 0.50, top + h * 0.48, w * 0.82, top + h * 0.82), 60, fill=(10, 8, 14, 150))
        dp.rectangle((40, top + h - 90, w - 40, top + h - 82), fill=(255, 255, 255, 60))
        dp.rectangle((40, top + h - 90, 40 + (w - 80) * 0.35, top + h - 82), fill=BLANCO + (220,))
        dp.text((40, top + h - 170), 'EP. %d' % (base + k + 1), font=F['bebas'](56), fill=BLANCO + (230,))
    mask = Image.new('L', (w, h), 0)
    ImageDraw.Draw(mask).rounded_rectangle((0, 0, w, h), 54, fill=255)
    c.paste(pant, (x0, y0), mask)
    d.rounded_rectangle((x0 - 14, y0 - 14, x0 + w + 14, y0 + h + 14), 66, outline=(70, 66, 84, 255), width=10)

def escena_2(t):  # El mundo ya ve historias en vertical
    c = lienzo()
    resplandor(c, W // 2, 1250, 380, (90, 60, 200), 40)
    texto(c, t, 0.2, 'El mundo ya ve', F['black'](96), 250)
    texto(c, t, 0.5, 'historias', F['black'](96), 360)
    texto(c, t, 0.8, 'EN VERTICAL', F['bebas'](190), 470, ROJO)
    p = ease_out((t - 0.6) / 0.8)
    if p > 0:
        capa = lienzo(); capa.putalpha(0)
        telefono(capa, t, W // 2, 1290, 470, 836)
        capa = capa.transform((W, H), Image.AFFINE, (1, 0, 0, 0, 1, -(1 - p) * 160))
        r, g, b, a = capa.split(); a = a.point(lambda v: int(v * p))
        capa.putalpha(a)
        c.alpha_composite(capa)
    return c

def escena_cifras(t):  # Dos cifras del estudio (Omdia, estimaciones)
    c = lienzo()
    resplandor(c, W // 2, 700, 360, ROJO, int(40 * ease_out(t / 1.0)))
    p = ease_out((t - 0.3) / 1.4)
    if p > 0:
        valor = int(round(11000 * p, -2)) if p < 1 else 11000
        cad = 'USD ' + f'{valor:,}'.replace(',', '.')
        texto(c, t, 0.3, cad, F['bebas'](210), 500, BLANCO, dur=0.3, sube=0)
    texto(c, t, 0.9, 'millones al año', F['serif'](84), 750, ROJO)
    texto(c, t, 1.2, 'mueven los microdramas en el mundo', F['medium'](50), 870, GRIS)
    d = ImageDraw.Draw(c)
    q = ease_out((t - 2.1) / 0.5)
    if q > 0:
        d.line((W / 2 - 180 * q, 1010, W / 2 + 180 * q, 1010), fill=(80, 76, 94, 255), width=4)
    texto(c, t, 2.4, '35,7 MINUTOS', F['bebas'](190), 1080, BLANCO, dur=0.25, sube=0, escala_desde=1.5)
    texto(c, t, 2.9, 'al día ve cada usuario', F['serif'](80), 1310)
    texto(c, t, 3.1, 'de ReelShort en EE. UU.', F['serif'](80), 1405)
    texto(c, t, 3.6, 'Más que Netflix (24,8 min).', F['medium'](58), 1540, ROJO)
    texto(c, t, 4.0, 'Fuente: Omdia, 2025–2026 · estimaciones', F['medium'](38), 1740, GRIS, sube=10)
    return c

def escena_3(t):  # Romance. Venganza. Secretos.
    c = lienzo()
    palabras = [('ROMANCE.', 0.15), ('VENGANZA.', 0.75), ('SECRETOS.', 1.35)]
    for i, (p_, ini) in enumerate(palabras):
        if t >= ini:
            flash = clamp(1 - (t - ini) / 0.25)
            if flash > 0 and i == len([x for x in palabras if t >= x[1]]) - 1:
                resplandor(c, W // 2, 560 + i * 250, 330, ROJO, int(90 * flash))
        texto(c, t, ini, p_, F['bebas'](260), 450 + i * 250, ROJO if i == 1 else BLANCO, dur=0.22, sube=0, escala_desde=1.6)
    texto(c, t, 2.3, 'Historias cortas', F['serif'](92), 1340)
    texto(c, t, 2.55, 'que enganchan.', F['serif'](92), 1450)
    return c

def escena_4(t):  # IA, sin grandes rodajes
    c = lienzo()
    d = ImageDraw.Draw(c)
    # rejilla sutil tipo "render"
    for x in range(0, W, 90):
        d.line((x, 0, x, H), fill=(22, 20, 30, 255), width=2)
    for y in range(0, H, 90):
        d.line((0, y, W, y), fill=(22, 20, 30, 255), width=2)
    barrido = ease_in_out(t / 1.6) * H
    d.rectangle((0, barrido - 6, W, barrido), fill=ROJO + (255,))
    texto(c, t, 0.3, 'Producidas con', F['black'](100), 620)
    texto(c, t, 0.6, 'INTELIGENCIA', F['bebas'](200), 740, ROJO)
    texto(c, t, 0.8, 'ARTIFICIAL', F['bebas'](200), 920, ROJO)
    texto(c, t, 1.8, 'Sin grandes rodajes.', F['medium'](70), 1200, GRIS)
    texto(c, t, 2.4, 'Sin grandes costos.', F['medium'](70), 1300, GRIS)
    return c

def escena_5(t):  # Talento por historia + tecnología
    c = lienzo()
    resplandor(c, 260, 600, 260, ROJO, 35)
    resplandor(c, 820, 1300, 260, (90, 120, 255), 35)
    texto(c, t, 0.2, 'Talento creativo', F['black'](100), 520)
    texto(c, t, 0.45, 'por historia.', F['serif'](110), 650, ROJO)
    d = ImageDraw.Draw(c)
    p = ease_out((t - 1.0) / 0.6)
    if p > 0:
        d.line((W / 2 - 200 * p, 935, W / 2 + 200 * p, 935), fill=(80, 76, 94, 255), width=4)
    texto(c, t, 1.4, 'Tecnología', F['black'](100), 1060)
    texto(c, t, 1.65, 'para todo lo demás.', F['serif'](100), 1190, (130, 150, 255))
    return c

def escena_6(t):  # Desde Colombia para el mundo
    c = lienzo()
    d = ImageDraw.Draw(c)
    # meridianos de un globo
    cx, cy, r = W // 2, 1400, 330
    giro = t * 0.6
    p = ease_out((t - 0.2) / 0.8)
    for k in range(7):
        fase = (k / 7 + giro / (2 * math.pi)) % 1
        rx = abs(math.cos(fase * math.pi)) * r
        d.ellipse((cx - rx, cy - r, cx + rx, cy + r), outline=(60, 56, 74, int(255 * p)), width=3)
    for k in range(1, 4):
        yy = cy - r + k * r / 2
        hw = math.sqrt(max(r * r - (yy - cy) ** 2, 0))
        d.line((cx - hw, yy, cx + hw, yy), fill=(60, 56, 74, int(255 * p)), width=3)
    d.ellipse((cx - r, cy - r, cx + r, cy + r), outline=(110, 104, 128, int(255 * p)), width=4)
    # punto en Colombia
    pulso = (t * 1.2) % 1
    px, py = cx - 60, cy + 40
    if p > 0.5:
        d.ellipse((px - 14, py - 14, px + 14, py + 14), fill=ROJO + (255,))
        rr = 14 + pulso * 70
        d.ellipse((px - rr, py - rr, px + rr, py + rr), outline=ROJO + (int(255 * (1 - pulso)),), width=4)
    texto(c, t, 0.2, 'Desde Colombia', F['black'](108), 380)
    texto(c, t, 0.5, 'para el mundo.', F['serif'](112), 510, ROJO)
    chips = ['ESPAÑOL', 'ENGLISH', 'PORTUGUÊS']
    fch = F['bebas'](64)
    total = sum(ancho(s, fch) + 70 for s in chips) + 30 * (len(chips) - 1)
    x = (W - total) / 2
    for i, s in enumerate(chips):
        q = ease_out((t - 1.1 - i * 0.25) / 0.4)
        w = ancho(s, fch) + 70
        if q > 0:
            capa = Image.new('RGBA', (W, H), (0, 0, 0, 0))
            dc = ImageDraw.Draw(capa)
            y = 740 + (1 - q) * 40
            dc.rounded_rectangle((x, y, x + w, y + 96), 48, outline=BLANCO + (int(220 * q),), width=3)
            dc.text((x + 35, y + 16), s, font=fch, fill=BLANCO + (int(255 * q),))
            c.alpha_composite(capa)
        x += w + 30
    return c

def logo(c, t, cx, cy, escala=1.0, alfa=255):
    """Marca: pantalla vertical 9:16 con una V que cae."""
    w, h = 150 * escala, 266 * escala
    d = ImageDraw.Draw(c)
    d.rounded_rectangle((cx - w / 2, cy - h / 2, cx + w / 2, cy + h / 2), 26 * escala, outline=BLANCO + (alfa,), width=int(9 * escala))
    v = [(cx - 42 * escala, cy - 52 * escala), (cx, cy + 50 * escala), (cx + 42 * escala, cy - 52 * escala)]
    d.line(v, fill=ROJO + (alfa,), width=int(16 * escala), joint='curve')

def escena_7(t):  # Marca
    c = lienzo()
    resplandor(c, W // 2, 820, 430, ROJO, int(45 * ease_out(t / 1.0)))
    p = ease_out((t - 0.1) / 0.7)
    if p > 0:
        logo(c, t, W // 2, 560 + (1 - p) * 60, 1.0, int(255 * p))
    # VÉRTIGO con corte vertical (vértigo)
    f = F['bebas'](300)
    q = ease_out((t - 0.5) / 0.7)
    if q > 0:
        cap = Image.new('RGBA', (W, 340), (0, 0, 0, 0))
        dc = ImageDraw.Draw(cap)
        cad = 'VÉRTIGO'
        b = dc.textbbox((0, 0), cad, font=f)
        dc.text(((W - (b[2] - b[0])) / 2 - b[0], 0), cad, font=f, fill=BLANCO + (255,))
        # franjas que se asientan desde alturas distintas
        tiras = 9
        out = Image.new('RGBA', (W, 340), (0, 0, 0, 0))
        for i in range(tiras):
            x0 = int(i * W / tiras); x1 = int((i + 1) * W / tiras)
            dy = int((1 - q) * (140 if i % 2 else -140))
            out.alpha_composite(cap.crop((x0, 0, x1, 340)), (x0, dy) if dy >= 0 else (x0, 0), (0, 0) if dy >= 0 else (0, -dy))
        r, g, bb, a = out.split(); out.putalpha(a.point(lambda v: int(v * q)))
        c.alpha_composite(out, (0, 800))
    texto(c, t, 1.2, 'S  T  U  D  I  O  S', F['medium'](58), 1150, GRIS, sube=20)
    texto(c, t, 2.0, 'Microseries que no se', F['serif'](76), 1330)
    texto(c, t, 2.2, 'pueden dejar de ver.', F['serif'](76), 1425)
    texto(c, t, 3.3, 'Estudio de prefactibilidad · 2027', F['medium'](44), 1640, GRIS, sube=10)
    return c

def escena_8(t):  # Continuará…
    c = lienzo()
    texto(c, t, 0.3, 'Continuará…', F['serif'](120), 860, ROJO, dur=0.8, sube=0)
    return c

ESCENAS = [(escena_1, 5.2), (escena_2, 4.6), (escena_cifras, 6.0), (escena_3, 4.6), (escena_4, 4.4), (escena_5, 4.2), (escena_6, 4.6), (escena_7, 6.2), (escena_8, 2.6)]
TRANS = 0.38  # deslizar hacia arriba entre escenas
INICIOS = []
acc = 0.0
for _, dur in ESCENAS:
    INICIOS.append(acc); acc += dur
TOTAL = acc

# ---------- capas fijas ----------
yy, xx = np.mgrid[0:H, 0:W]
dist = np.sqrt(((xx - W / 2) / (W / 2)) ** 2 + ((yy - H / 2) / (H / 2)) ** 2)
VIÑETA = np.clip(1.15 - 0.55 * dist ** 2, 0.35, 1.0)[..., None].astype(np.float32)
rng = np.random.default_rng(7)
GRANO = [rng.normal(0, 7, (H, W, 1)).astype(np.float32) for _ in range(6)]

def barra_progreso(arr, t):
    """Barra de episodios arriba, como en las apps de historias."""
    n = len(ESCENAS)
    m, g = 40, 10
    ancho_seg = (W - 2 * m - g * (n - 1)) / n
    for i in range(n):
        x0 = int(m + i * (ancho_seg + g)); x1 = int(x0 + ancho_seg)
        arr[70:78, x0:x1] = arr[70:78, x0:x1] * 0.5 + 0.5 * np.array([70, 66, 80])
        ini, dur = INICIOS[i], ESCENAS[i][1]
        f = clamp((t - ini) / dur)
        if f > 0:
            arr[70:78, x0:x0 + int((x1 - x0) * f)] = BLANCO

def cuadro(n):
    t = n / FPS
    i = max(k for k in range(len(ESCENAS)) if INICIOS[k] <= t)
    tl = t - INICIOS[i]
    img = ESCENAS[i][0](tl)
    # transición: la escena siguiente entra desde abajo al final de esta
    if i + 1 < len(ESCENAS) and tl > ESCENAS[i][1] - TRANS:
        p = ease_in_out((tl - (ESCENAS[i][1] - TRANS)) / TRANS)
        sig = ESCENAS[i + 1][0](0.0)
        base = Image.new('RGBA', (W, H), NEGRO + (255,))
        base.alpha_composite(img.crop((0, int(p * H), W, H)), (0, 0))
        off = int((1 - p) * H)
        if off < H:
            base.alpha_composite(sig.crop((0, 0, W, H - off)), (0, off))
        img = base
    arr = np.asarray(img.convert('RGB')).astype(np.float32)
    arr = arr * VIÑETA + GRANO[n % len(GRANO)]
    # fundido de entrada y salida
    arr *= clamp(t / 0.6) * clamp((TOTAL - t) / 0.8)
    arr = np.clip(arr, 0, 255)
    barra_progreso(arr, t)
    return arr.astype(np.uint8)

# ---------- sonido ----------

def sonido(ruta):
    sr = 44100
    n = int(TOTAL * sr)
    tt = np.arange(n) / sr
    out = np.zeros(n, np.float32)
    # dron grave que crece hacia la marca
    crec = np.clip(tt / INICIOS[7], 0, 1) ** 1.5
    dron = (np.sin(2 * np.pi * 55 * tt) + 0.6 * np.sin(2 * np.pi * 82.4 * tt) + 0.3 * np.sin(2 * np.pi * 110.3 * tt))
    dron *= (0.5 + 0.5 * np.sin(2 * np.pi * 0.25 * tt)) * 0.06 * (0.4 + 0.6 * crec)
    dron[tt >= INICIOS[7]] *= np.exp(-(tt[tt >= INICIOS[7]] - INICIOS[7]) * 0.25)
    out += dron
    rng = np.random.default_rng(3)

    def golpe(t0, f0=58, dur=0.5, vol=0.6):
        i0 = int(t0 * sr); m = int(dur * sr)
        if i0 >= n: return
        m = min(m, n - i0)
        k = np.arange(m) / sr
        f = f0 * (1 + 1.5 * np.exp(-k * 30))
        fase = 2 * np.pi * np.cumsum(f) / sr
        out[i0:i0 + m] += vol * np.sin(fase) * np.exp(-k * 7)

    def barrido(t0, dur=0.45, vol=0.25):
        i0 = int(t0 * sr); m = min(int(dur * sr), n - i0)
        if m <= 0: return
        ruido = rng.normal(0, 1, m).astype(np.float32)
        # filtro paso bajo con corte que sube
        y = np.zeros(m, np.float32); prev = 0.0
        a = np.linspace(0.02, 0.35, m)
        for j in range(m):
            prev += a[j] * (ruido[j] - prev); y[j] = prev
        env = np.sin(np.linspace(0, np.pi, m)) ** 2
        out[i0:i0 + m] += vol * y * env * 3

    # latidos en la escena 1
    for b in np.arange(0.4, 5.0, 0.9):
        golpe(b, 52, 0.35, 0.55); golpe(b + 0.22, 48, 0.35, 0.35)
    # deslizar entre escenas
    for k in range(1, len(ESCENAS)):
        barrido(INICIOS[k] - TRANS - 0.05)
    # golpes de ROMANCE / VENGANZA / SECRETOS
    for d in (0.15, 0.75, 1.35):
        golpe(INICIOS[3] + d, 70, 0.6, 0.7)
    # cifras: golpe al cerrar el contador y al aparecer los minutos
    golpe(INICIOS[2] + 1.7, 62, 0.6, 0.6)
    golpe(INICIOS[2] + 2.4, 66, 0.6, 0.7)
    # marca
    golpe(INICIOS[7] + 0.5, 40, 2.5, 0.9)
    golpe(INICIOS[8] + 0.3, 36, 2.0, 0.5)
    # nota alta sostenida en la marca
    m0 = tt >= INICIOS[7] + 0.5
    out[m0] += 0.035 * np.sin(2 * np.pi * 440 * tt[m0]) * np.exp(-(tt[m0] - INICIOS[7] - 0.5) * 0.6)
    # fundidos
    out *= np.clip(tt / 0.5, 0, 1) * np.clip((TOTAL - tt) / 1.0, 0, 1)
    out /= max(1e-6, np.abs(out).max()) / 0.85
    pcm = (out * 32767).astype('<i2')
    with wave.open(ruta, 'wb') as w:
        w.setnchannels(1); w.setsampwidth(2); w.setframerate(sr)
        w.writeframes(pcm.tobytes())

if __name__ == '__main__':
    wav = SALIDA + '.wav'
    sonido(wav)
    total = int(TOTAL * FPS)
    proc = subprocess.Popen(['ffmpeg', '-y', '-loglevel', 'error', '-f', 'rawvideo', '-pix_fmt', 'rgb24', '-s', f'{W}x{H}', '-r', str(FPS), '-i', '-',
                             '-i', wav, '-c:v', 'libx264', '-preset', 'slow', '-crf', '28', '-tune', 'grain', '-maxrate', '6M', '-bufsize', '12M', '-pix_fmt', 'yuv420p',
                             '-c:a', 'aac', '-b:a', '160k', '-shortest', '-movflags', '+faststart', SALIDA], stdin=subprocess.PIPE)
    solo = os.environ.get('SOLO_CUADROS')
    for n in range(total):
        proc.stdin.write(cuadro(n).tobytes())
        if n % 150 == 0:
            print(f'cuadro {n}/{total}', flush=True)
    proc.stdin.close(); proc.wait()
    os.remove(wav)
    print('listo', SALIDA, f'{TOTAL:.1f} s')
