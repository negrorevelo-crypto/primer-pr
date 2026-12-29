#!/usr/bin/env python3
"""Genera el HTML con todas las piezas de Instagram de Revelco Digital.

Uso (desde la raíz del repositorio):
    python3 revelco/instagram/fuente/generar.py
    node revelco/instagram/fuente/render.js
Las imágenes quedan en revelco/instagram/publicaciones, destacadas y perfil.
"""
import html, json, os

AQUI = os.path.dirname(os.path.abspath(__file__))
PUB = os.path.normpath(os.path.join(AQUI, '..', '..', 'public'))
WORK = 'file://' + os.path.join(PUB, 'assets', 'img', 'work') + '/'
FONTS = 'file://' + os.path.join(PUB, 'assets', 'fonts') + '/'
HANDLE = '@revelco.digital'
WEB = 'digital.revelco.com.co'

ICON = {
    'monitor': '<rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M8 20h8M12 16v4"/>',
    'code': '<path d="m8 8-4 4 4 4M16 8l4 4-4 4M13.5 5l-3 14"/>',
    'cart': '<path d="M3 4h2.5l2.2 10.5a1.5 1.5 0 0 0 1.5 1.2h8.3a1.5 1.5 0 0 0 1.5-1.1L21 8H6.3"/><circle cx="10" cy="19.5" r="1.2"/><circle cx="17" cy="19.5" r="1.2"/>',
    'layers': '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
    'chart': '<path d="M4 20V4M4 20h16"/><path d="m7 15 4-4 3 3 5-6"/>',
    'bolt': '<path d="M13 3 5 13.5h6L10 21l8-10.5h-6z"/>',
    'pen': '<path d="M12 19l7-7-3-3-7 7-1 4z"/><path d="m16 9 3 3M5 21h6"/>',
    'chat': '<path d="M4 5.5A1.5 1.5 0 0 1 5.5 4h13A1.5 1.5 0 0 1 20 5.5v9a1.5 1.5 0 0 1-1.5 1.5H10l-4.5 4v-4h0A1.5 1.5 0 0 1 4 14.5z"/>',
    'globe': '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.7 5.6 3.7 9s-1.2 6.4-3.7 9c-2.5-2.6-3.7-5.6-3.7-9S9.5 5.6 12 3z"/>',
    'clock': '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'team': '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><path d="M16 4.8a3.2 3.2 0 0 1 0 6.4M18 14.4c1.8.9 3 2.9 3 5.6"/>',
    'shield': '<path d="M12 3 4.5 6v5.5c0 4.6 3.1 8.2 7.5 9.5 4.4-1.3 7.5-4.9 7.5-9.5V6z"/><path d="m8.8 12 2.3 2.3 4.2-4.6"/>',
    'check': '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
    'arrow': '<path d="M5 12h14M13 6l6 6-6 6"/>',
    'grid': '<rect x="4" y="4" width="7" height="7" rx="1"/><rect x="13" y="4" width="7" height="7" rx="1"/><rect x="4" y="13" width="7" height="7" rx="1"/><rect x="13" y="13" width="7" height="7" rx="1"/>',
    'steps': '<path d="M4 18h5v-4h5v-4h6"/><circle cx="20" cy="6" r="2"/>',
}

def ico(name, cls='ico'):
    return f'<svg class="{cls}" viewBox="0 0 24 24" aria-hidden="true">{ICON[name]}</svg>'

MARK = ('<svg class="mark" viewBox="271 264 978 978" aria-hidden="true">'
        '<circle cx="538" cy="534" r="233" fill="#7C8387"/><circle cx="1003" cy="516" r="246" fill="#7C8387"/><circle cx="516" cy="991" r="245" fill="#7C8387"/><circle cx="980" cy="978" r="233" fill="#7C8387"/><circle cx="540" cy="536" r="203" fill="#002541"/><circle cx="982" cy="982" r="205" fill="#002541"/><path d="M753.0 536.9A193 193 0 1 1 962.1 753.0A227 227 0 0 0 747.2 966.2A195 195 0 1 1 538.0 748.5A226 226 0 0 0 753.0 536.9Z" fill="#24BFDA"/></svg>')

def e(t):
    return html.escape(t, quote=False)

# ---------- proyectos (orden del sitio) ----------
PROY = [
    dict(k='chelart', name='Chelart Construction', kind='Página web bilingüe · Florida, EE. UU.',
         body='Cotizador guiado de 4 pasos y panel privado para revisar cada solicitud.', d='chelart-desktop', m='chelart-mobile', tag='En línea'),
    dict(k='revelco-sas', name='Revelco S.A.S.', kind='Sitio corporativo · Villavicencio',
         body='Obras con galerías, cotización de materiales, mapa del título minero y administrador propio.', d='revelco-sas-desktop', m='revelco-sas-mobile', tag='En línea'),
    dict(k='akkos', name='Akkos Arquitectura', kind='Página web de arquitectura · Bogotá',
         body='Portafolio de proyectos, servicios inmobiliarios y cotización a un toque.', d='akkos-desktop', m='akkos-mobile', tag='En línea'),
    dict(k='tinto-o-miedo', name='Tinto o Miedo', kind='Aplicación web · Colombia',
         body='Un tinto con alguien nuevo, en un café o por videollamada. Con aceptación mutua.', d='tinto-o-miedo-desktop', m='tinto-o-miedo-mobile', tag='En desarrollo'),
    dict(k='charlieandco', name='Charlie & Co.', kind='Tienda en línea · Colombia',
         body='Catálogo por categorías, ingredientes de cada producto y pedido desde el celular.', d='charlieandco-desktop', m='charlieandco-mobile', tag='En línea'),
    dict(k='aturitmo', name='ATuRitmo', kind='App de bienestar · Colombia',
         body='Deporte, sueño, comida y ánimo, con una sugerencia diaria y su porqué.', d='aturitmo-desktop', m='aturitmo-mobile', tag='En línea'),
    dict(k='radar', name='Radar BMC–SECOP', kind='Aplicación privada · Colombia',
         body='Cruza oportunidades de la Bolsa Mercantil con proveedores con antecedentes en SECOP II.', d='radar-desktop', m='radar-mobile', tag='Privado'),
    dict(k='portal', name='Portal de entrenamiento', kind='Plataforma privada · Colombia',
         body='Simulador para corredores de bolsa, con calibración de pantalla, licencias y resultados.', d='calibrador', m='portal-login', tag='Privado', mcrop=True),
]

SERV = [
    ('monitor', 'Diseño web', 'Páginas corporativas, landing pages y sitios comerciales que explican lo que haces y generan contactos.'),
    ('code', 'Aplicaciones', 'Aplicaciones web y móviles, y sistemas empresariales hechos a la medida de tu operación.'),
    ('cart', 'E-commerce', 'Tiendas virtuales, catálogos y pasarelas de pago para vender y gestionar tu negocio en línea.'),
    ('layers', 'Software empresarial', 'ERP, CRM y plataformas administrativas con usuarios, roles y reportes.'),
    ('chart', 'Inteligencia de negocios', 'Tableros, análisis de datos y sistemas de información para decidir con cifras claras.'),
    ('bolt', 'Automatización', 'Integraciones entre sistemas, agentes de IA y automatización de procesos para ahorrar tiempo.'),
    ('pen', 'Diseño UX/UI', 'Interfaces y experiencia de usuario, con prototipos que apruebas antes de desarrollar.'),
]
ETAPAS = [
    ('Descubrimiento', 'Conocemos tu negocio, tus clientes y lo que la solución debe lograr.'),
    ('Diseño', 'Prototipos en computador y celular. Nada se desarrolla sin tu visto bueno.'),
    ('Desarrollo', 'Construimos y te compartimos avances reales que puedes probar.'),
    ('Lanzamiento y soporte', 'Publicamos, verificamos que todo funcione y seguimos a tu lado.'),
]

frames = []  # (ruta_salida, ancho, alto, html)

def frame(out, w, h, inner, cls=''):
    frames.append((out, w, h, f'<div class="frame {cls}" data-out="{out}" style="width:{w}px;height:{h}px">{inner}</div>'))

def chrome(n=None, total=None, dark=True):
    num = f'<span class="num">{n}/{total}</span>' if n else ''
    return (f'<div class="brand">{MARK}<span class="wm">Revelco<b>DIGITAL</b></span></div>'
            f'<div class="foot"><span>{HANDLE}</span>{num}</div>')

def devices(p, size='lg'):
    crop = ' crop' if p.get('mcrop') else ''
    return (f'<div class="dev {size}"><div class="lap"><div class="scr"><img src="{WORK}{p["d"]}.webp"></div><div class="base"></div></div>'
            f'<div class="pho"><img class="{crop.strip()}" src="{WORK}{p["m"]}.webp"></div></div>')

def tag(t):
    cls = {'En línea': 'on', 'En desarrollo': 'wip', 'Privado': 'priv'}[t]
    return f'<span class="tag {cls}">{e(t)}</span>'

# ---------- 01 · Proyectos (carrusel, 10) ----------
D = 'publicaciones/01-proyectos'
T = 10
mos = ''.join(f'<div class="tile t{i}"><img src="{WORK}{p["d"]}.webp"></div>' for i, p in enumerate(PROY[:6]))
frame(f'{D}/01.png', 1080, 1350, chrome(1, T) + f'''
<div class="cover"><p class="kick">Proyectos reales</p>
<h1 class="xl"><em>8</em> proyectos<br>reales</h1>
<p class="sub">De una tienda de mermeladas a un simulador para corredores de bolsa.</p></div>
<div class="mosaic">{mos}</div><p class="swipe">Desliza {ico('arrow')}</p>''', 'dark')
for i, p in enumerate(PROY):
    frame(f'{D}/{i+2:02d}.png', 1080, 1350, chrome(i + 2, T) + f'''
<div class="proj"><div class="ph">{tag(p['tag'])}<p class="kick">{e(p['kind'])}</p><h2>{e(p['name'])}</h2><p class="body">{e(p['body'])}</p></div>
{devices(p)}</div>''', 'light' if i % 2 == 0 else 'dark')
frame(f'{D}/10.png', 1080, 1350, chrome(10, T) + f'''
<div class="cta"><p class="kick">¿El tuyo es el próximo?</p><h1>Hagamos tu<br><em>proyecto</em></h1>
<p class="pill">{ico('chat')} Escríbenos <b>WEB</b> por mensaje directo</p>
<p class="url">{ico('globe')} {WEB}</p></div>''', 'dark')

# ---------- 02 · Servicios (carrusel, 10) ----------
D = 'publicaciones/02-servicios'
chips = ''.join(f'<span class="chip">{ico(i)}{e(t)}</span>' for i, t, _ in SERV)
frame(f'{D}/01.png', 1080, 1350, chrome(1, T) + f'''
<div class="cover"><p class="kick">Qué hacemos</p>
<h1 class="xl"><em>7</em> cosas que<br>construimos<br>para empresas</h1>
<p class="sub">La número 8 la propones tú.</p></div><div class="chips">{chips}</div>
<p class="swipe">Desliza {ico('arrow')}</p>''', 'dark')
for n, (i, t, d) in enumerate(SERV):
    frame(f'{D}/{n+2:02d}.png', 1080, 1350, chrome(n + 2, T) + f'''
<div class="serv"><span class="bignum">0{n+1}</span>{ico(i, 'ico big')}<h2>{e(t)}</h2><p class="body">{e(d)}</p></div>''', 'light' if n % 2 == 0 else 'dark')
lst = ''.join(f'<li>{ico(i)}<span>{e(t)}</span></li>' for i, t, _ in SERV)
frame(f'{D}/09.png', 1080, 1350, chrome(9, T) + f'''
<div class="recap"><p class="kick">Todo en una lista</p><h2>Lo que hacemos</h2><ul>{lst}<li class="more">{ico('chat')}<span>¿Otra idea? Cuéntanos</span></li></ul>
<p class="note">En español y en inglés · 4 etapas con avances que puedes probar</p></div>''', 'light')
frame(f'{D}/10.png', 1080, 1350, chrome(10, T) + f'''
<div class="cta"><p class="kick">¿No está en la lista?</p><h1>Lo revisamos<br><em>contigo</em></h1>
<p class="pill">{ico('chat')} Escríbenos <b>WEB</b> por mensaje directo</p>
<p class="url">{ico('globe')} {WEB}</p></div>''', 'dark')

# ---------- 03 · Nosotros (carrusel, 7) ----------
D = 'publicaciones/03-nosotros'
T = 7
frame(f'{D}/01.png', 1080, 1350, chrome(1, T) + f'''
<div class="cover"><p class="kick">Quiénes somos</p>
<h1 class="xl">La división<br>digital de una<br><em>constructora</em></h1>
<p class="sub">Revelco S.A.S. · Villavicencio, Meta, Colombia</p></div>
<div class="bigmark">{MARK}</div><p class="swipe">Desliza {ico('arrow')}</p>''', 'dark')
frame(f'{D}/02.png', 1080, 1350, chrome(2, T) + f'''
<div class="serv">{ico('shield', 'ico big')}<h2>Respaldo empresarial</h2><p class="body">Revelco Digital es la división de soluciones digitales de Revelco S.A.S., empresa colombiana de construcción y explotación de agregados.</p></div>''', 'light')
trio = ''.join(f'<li><b>{w}</b><span>{d}</span></li>' for w, d in [('Planeación', 'Sabemos qué se construye antes de empezar.'), ('Cumplimiento', 'Fechas claras y avances que puedes probar.'), ('Responsabilidad', 'Seguimos contigo después del lanzamiento.')])
frame(f'{D}/03.png', 1080, 1350, chrome(3, T) + f'''
<div class="recap"><p class="kick">Lo que traemos de la obra</p><h2>La disciplina<br>de una obra</h2><ol class="trio">{trio}</ol></div>''', 'dark')
frame(f'{D}/04.png', 1080, 1350, chrome(4, T) + f'''
<div class="serv">{ico('globe', 'ico big')}<h2>Español e inglés</h2><p class="body">Tus páginas y aplicaciones pueden salir en los dos idiomas. Atendemos clientes en Colombia, Latinoamérica y Estados Unidos.</p></div>''', 'light')
frame(f'{D}/05.png', 1080, 1350, chrome(5, T) + f'''
<div class="serv">{ico('clock', 'ico big')}<h2>En tu horario</h2><p class="body">Colombia está en UTC-5 todo el año: el mismo horario de buena parte de Estados Unidos.</p></div>''', 'dark')
et = ''.join(f'<li><span class="n">{n+1}</span><div><b>{e(t)}</b><span>{e(d)}</span></div></li>' for n, (t, d) in enumerate(ETAPAS))
frame(f'{D}/06.png', 1080, 1350, chrome(6, T) + f'''
<div class="recap"><p class="kick">Cómo trabajamos</p><h2>4 etapas, con<br>tu aprobación</h2><ol class="steps">{et}</ol></div>''', 'light')
frame(f'{D}/07.png', 1080, 1350, chrome(7, T) + f'''
<div class="cta"><p class="kick">Lo que viene</p><h1>Síguenos para<br>ver los <em>próximos</em></h1>
<p class="pill">{ico('team')} Sigue a <b>{HANDLE}</b></p>
<p class="url">{ico('globe')} {WEB}</p></div>''', 'dark')

# ---------- 04-09 · publicaciones de un proyecto ----------
UNO = [('04-chelart', 0, 'Cotizaciones,<br><em>no solo visitas</em>'),
       ('05-revelco-sas', 1, 'Obras, materiales<br>y <em>un mapa</em>'),
       ('06-akkos', 2, 'Arquitectura desde<br><em>2003</em>, en la web'),
       ('07-charlie', 4, 'Una tienda con<br><em>carácter</em>'),
       ('08-tinto', 3, 'No es una cita.<br><em>Es un tinto.</em>'),
       ('09-aturitmo', 5, 'Tu única competencia<br><em>eres tú</em>')]
for slug, idx, head in UNO:
    p = PROY[idx]
    frame(f'publicaciones/{slug}/01.png', 1080, 1350, chrome() + f'''
<div class="single"><div class="ph">{tag(p['tag'])}<p class="kick">{e(p['name'])} · {e(p['kind'].split(' · ')[0])}</p><h1>{head}</h1></div>
{devices(p, 'xl')}</div>''', 'light' if idx % 2 == 0 else 'dark')

# ---------- Historias destacadas: portadas y una historia por destacada ----------
HL = [('proyectos', 'grid', 'Proyectos'), ('servicios', 'layers', 'Servicios'), ('como', 'steps', 'Cómo trabajamos'),
      ('nosotros', 'team', 'Nosotros'), ('contacto', 'chat', 'Contacto')]
for k, i, t in HL:
    frame(f'destacadas/portada-{k}.png', 1080, 1920, f'<div class="hlc"><div class="ring">{ico(i)}</div></div>', 'hl')
# historias
frame('destacadas/historia-proyectos.png', 1080, 1920, f'''<div class="story"><div class="brand">{MARK}<span class="wm">Revelco<b>DIGITAL</b></span></div>
<p class="kick">Proyectos</p><h1>8 proyectos<br><em>reales</em></h1>
<div class="sgrid">{''.join(f'<figure><img src="{WORK}{p["d"]}.webp"><figcaption>{e(p["name"])}</figcaption></figure>' for p in PROY[:6])}</div>
<p class="pill">Míralos en {WEB}</p></div>''', 'dark')
frame('destacadas/historia-servicios.png', 1080, 1920, f'''<div class="story"><div class="brand">{MARK}<span class="wm">Revelco<b>DIGITAL</b></span></div>
<p class="kick">Servicios</p><h1>Lo que<br><em>construimos</em></h1><ul class="slist">{lst}</ul>
<p class="pill">Escríbenos WEB por mensaje directo</p></div>''', 'dark')
frame('destacadas/historia-como.png', 1080, 1920, f'''<div class="story"><div class="brand">{MARK}<span class="wm">Revelco<b>DIGITAL</b></span></div>
<p class="kick">Cómo trabajamos</p><h1>4 etapas,<br><em>con tu visto bueno</em></h1><ol class="steps">{et}</ol></div>''', 'dark')
frame('destacadas/historia-nosotros.png', 1080, 1920, f'''<div class="story"><div class="brand">{MARK}<span class="wm">Revelco<b>DIGITAL</b></span></div>
<p class="kick">Nosotros</p><h1>Una empresa<br>de <em>Revelco S.A.S.</em></h1>
<p class="lede">Llevamos a cada proyecto digital la disciplina de una obra: planeación, cumplimiento y responsabilidad.</p>
<ul class="slist"><li>{ico('globe')}<span>Español e inglés</span></li><li>{ico('clock')}<span>Horario de Colombia (UTC-5)</span></li><li>{ico('shield')}<span>Respaldo empresarial</span></li></ul></div>''', 'dark')
frame('destacadas/historia-contacto.png', 1080, 1920, f'''<div class="story"><div class="brand">{MARK}<span class="wm">Revelco<b>DIGITAL</b></span></div>
<p class="kick">Contacto</p><h1>Hablemos de<br>tu <em>proyecto</em></h1>
<ul class="slist"><li>{ico('chat')}<span>Mensaje directo: escribe WEB</span></li><li>{ico('globe')}<span>{WEB}</span></li><li>{ico('arrow')}<span>info@digital.revelco.com.co</span></li></ul>
<div class="linkzone">Pega aquí el sticker de <b>Enlace</b></div></div>''', 'dark')

# ---------- Foto de perfil ----------
frame('perfil/foto-perfil.png', 1080, 1080, f'<div class="pfp">{MARK}</div>', 'pfp-bg')

CSS = f'''
@font-face{{font-family:Montserrat;font-weight:100 900;src:url("{FONTS}montserrat-latin.woff2") format("woff2")}}
@font-face{{font-family:Montserrat;font-weight:100 900;src:url("{FONTS}montserrat-latin-ext.woff2") format("woff2");unicode-range:U+0100-02BA,U+1E00-1E9F}}
@font-face{{font-family:Inter;font-weight:100 900;src:url("{FONTS}inter-latin.woff2") format("woff2")}}
*{{box-sizing:border-box;margin:0;padding:0}}
body{{background:#666;font-family:Inter,sans-serif}}
.frame{{position:relative;overflow:hidden;margin:20px;--ink:#1d2127;--ink2:#525a66;--acc:#0a7690}}
.dark{{background:#001a2f;color:#f2f3f5;--ink:#fff;--ink2:#bcd3df;--acc:#24bfda;
 background-image:linear-gradient(rgba(255,255,255,.045) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.045) 1px,transparent 1px);background-size:54px 54px}}
.light{{background:#f4f5f7;color:#1d2127;
 background-image:linear-gradient(rgba(0,37,65,.05) 1px,transparent 1px),linear-gradient(90deg,rgba(0,37,65,.05) 1px,transparent 1px);background-size:54px 54px}}
.brand{{position:absolute;left:96px;top:84px;display:flex;align-items:center;gap:16px}}
.brand .mark{{width:58px;height:58px}}
.wm{{font:300 40px/1 Montserrat;letter-spacing:-1px;color:var(--ink);display:flex;flex-direction:column}}
.wm b{{font:700 15px/1 Montserrat;letter-spacing:7px;color:var(--acc);margin-top:6px}}
.dark .wm{{color:#fff}}
.foot{{position:absolute;left:96px;right:96px;bottom:70px;display:flex;justify-content:space-between;font:600 26px Montserrat;color:var(--ink2)}}
.kick{{font:700 26px Montserrat;letter-spacing:5px;text-transform:uppercase;color:var(--acc)}}
h1,h2{{font-family:Montserrat;font-weight:800;letter-spacing:-.035em;color:var(--ink)}}
h1{{font-size:92px;line-height:1}} h1.xl{{font-size:112px}} h2{{font-size:76px;line-height:1.02}}
h1 em,h2 em{{font-style:normal;color:var(--acc)}}
.sub,.body,.lede{{font-size:38px;line-height:1.38;color:var(--ink2)}}
.cover{{position:absolute;left:96px;right:96px;top:250px}}
.cover .kick{{margin-bottom:26px}} .cover .sub{{margin-top:30px;max-width:820px}}
.swipe{{position:absolute;right:96px;bottom:130px;font:700 28px Montserrat;color:var(--ink);display:flex;gap:10px;align-items:center}}
.swipe .ico{{width:34px;height:34px}}
.ico{{fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;width:40px;height:40px;flex:none}}
.mosaic{{position:absolute;left:96px;right:96px;bottom:210px;height:330px;display:grid;grid-template-columns:repeat(3,1fr);gap:18px}}
.tile{{border-radius:12px;overflow:hidden;background:#1b1e23;padding:6px;transform:rotate(-1.5deg)}}
.tile:nth-child(even){{transform:rotate(1.5deg)}}
.tile img{{width:100%;height:100%;object-fit:cover;object-position:top;border-radius:6px;display:block}}
.proj{{position:absolute;inset:0}}
.proj .ph{{position:absolute;left:96px;right:96px;top:210px}}
.proj .kick{{margin-top:22px;font-size:24px;letter-spacing:3px}}
.proj h2{{margin-top:14px}} .proj .body{{margin-top:20px;max-width:860px;font-size:34px}}
.tag{{display:inline-block;font:800 22px Montserrat;letter-spacing:3px;text-transform:uppercase;padding:10px 18px;border-radius:999px}}
.tag.on{{background:#e3f2fc;color:#0f6fae}} .tag.wip{{background:#fff4d6;color:#7a5a00}} .tag.priv{{background:#e9ebee;color:#3a3f48}}
.dev{{position:absolute;left:96px;right:96px;bottom:150px;height:520px}}
.dev.xl{{height:640px;bottom:140px}}
.lap{{position:absolute;left:0;right:110px;bottom:20px}}
.scr{{background:#1b1e23;border-radius:22px 22px 6px 6px;padding:16px;aspect-ratio:16/10.3;box-shadow:0 30px 60px -30px rgba(0,0,0,.6)}}
.scr img{{width:100%;height:100%;object-fit:cover;object-position:top;border-radius:6px;display:block}}
.base{{height:22px;margin:0 -36px;background:linear-gradient(#c9cdd3,#9aa1ab);border-radius:0 0 22px 22px}}
.pho{{position:absolute;right:0;bottom:0;width:240px;aspect-ratio:600/1240;background:#1b1e23;border-radius:38px;padding:11px;box-shadow:0 30px 60px -20px rgba(0,0,0,.55)}}
.dev.xl .pho{{width:270px}}
.pho img{{width:100%;height:100%;object-fit:cover;object-position:top;border-radius:28px;display:block}}
.pho img.crop{{object-position:22% 50%}}
.single .ph{{position:absolute;left:96px;right:96px;top:210px}}
.single .kick{{margin:24px 0 18px;font-size:24px;letter-spacing:3px}}
.serv{{position:absolute;left:96px;right:96px;top:300px}}
.serv .bignum{{position:absolute;right:0;top:-60px;font:800 260px/1 Montserrat;color:var(--acc);opacity:.14}}
.ico.big{{width:120px;height:120px;color:var(--acc);stroke-width:1.4;margin-bottom:50px}}
.serv h2{{font-size:88px}} .serv .body{{margin-top:34px;font-size:44px;max-width:860px}}
.recap{{position:absolute;left:96px;right:96px;top:230px}}
.recap h2{{margin:18px 0 44px}}
.recap ul{{list-style:none;display:grid;gap:22px}}
.recap ul li{{display:flex;gap:24px;align-items:center;font:700 40px Montserrat;color:var(--ink)}}
.recap ul li .ico{{width:48px;height:48px;color:var(--acc)}}
.recap ul li.more{{color:var(--acc)}}
.note{{margin-top:44px;font-size:30px;color:var(--ink2)}}
.trio{{list-style:none;display:grid;gap:40px}}
.trio li{{border-top:3px solid var(--acc);padding-top:22px}}
.trio b{{display:block;font:800 52px Montserrat;color:var(--ink)}} .trio span{{font-size:36px;color:var(--ink2)}}
.steps{{list-style:none;display:grid;gap:34px}}
.steps li{{display:flex;gap:30px;align-items:flex-start}}
.steps .n{{flex:none;width:72px;height:72px;border-radius:50%;background:#002541;color:#fff;font:800 34px/72px Montserrat;text-align:center}}
.dark .steps .n{{background:#0e8eab}}
.steps b{{display:block;font:800 42px Montserrat;color:var(--ink)}} .steps div span{{font-size:32px;line-height:1.35;color:var(--ink2)}}
.cta{{position:absolute;left:96px;right:96px;top:320px}}
.cta h1{{font-size:110px;margin:24px 0 70px}}
.pill{{display:inline-flex;gap:18px;align-items:center;background:#0a7690;color:#fff;font:600 36px Montserrat;padding:28px 40px;border-radius:999px}}
.pill .ico{{width:44px;height:44px}}
.url{{margin-top:40px;display:flex;gap:16px;align-items:center;font:600 36px Montserrat;color:var(--ink2)}}
.chips{{position:absolute;left:96px;right:96px;bottom:220px;display:flex;flex-wrap:wrap;gap:16px}}
.chip{{display:inline-flex;gap:12px;align-items:center;border:2px solid rgba(255,255,255,.25);border-radius:999px;padding:14px 24px;font:600 28px Montserrat;color:#fff}}
.chip .ico{{width:32px;height:32px;color:#24bfda}}
.bigmark{{position:absolute;right:60px;bottom:120px;width:520px;opacity:.95}}
.bigmark .mark{{width:100%;height:auto}}
.hl{{background:#001a2f}}
.hlc{{position:absolute;inset:0;display:grid;place-items:center}}
.ring{{width:620px;height:620px;border-radius:50%;background:#002541;display:grid;place-items:center;box-shadow:inset 0 0 0 14px #24bfda}}
.ring .ico{{width:300px;height:300px;color:#fff;stroke-width:1.5}}
.story{{position:absolute;inset:0;padding:240px 96px 200px;display:flex;flex-direction:column;justify-content:center;align-items:flex-start}}
.story .brand{{top:110px}}
.story h1{{font-size:120px;margin:24px 0 60px}}
.sgrid{{display:grid;grid-template-columns:1fr 1fr;gap:26px}}
.sgrid figure{{background:#1b1e23;border-radius:14px;padding:8px}}
.sgrid img{{width:100%;aspect-ratio:16/10;object-fit:cover;object-position:top;border-radius:8px;display:block}}
.sgrid figcaption{{font:700 26px Montserrat;color:#fff;padding:12px 6px 4px}}
.story .pill{{margin-top:60px}}
.slist{{list-style:none;display:grid;gap:34px;margin-top:20px}}
.slist li{{display:flex;gap:26px;align-items:center;font:700 46px Montserrat;color:#fff}}
.slist .ico{{width:58px;height:58px;color:#24bfda}}
.story .lede{{font-size:44px;margin-bottom:60px}}
.story .steps b{{font-size:48px}} .story .steps div span{{font-size:36px}}
.linkzone{{margin-top:80px;align-self:stretch;height:200px;border:4px dashed rgba(255,255,255,.35);border-radius:24px;display:flex;justify-content:center;align-items:center;gap:12px;font:600 34px Montserrat;color:#bcd3df}}
.pfp-bg{{background:#fff}}
.pfp{{position:absolute;inset:0;display:grid;place-items:center}}
.pfp .mark{{width:700px;height:auto}}
'''

if __name__ == '__main__':
    doc = f'<!doctype html><html lang="es"><head><meta charset="utf-8"><style>{CSS}</style></head><body>' + ''.join(f[3] for f in frames) + '</body></html>'
    open(os.path.join(AQUI, 'piezas.html'), 'w', encoding='utf-8').write(doc)
    print(len(frames), 'piezas')
