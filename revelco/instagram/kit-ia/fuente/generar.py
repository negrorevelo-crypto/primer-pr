#!/usr/bin/env python3
"""Kit de Instagram de Revelco Digital · enfoque de IA (desde el 7-dic-2026).

Usa la misma marca, fuentes y estilos del kit anterior (../../fuente/generar.py).
Uso (desde la raíz del repositorio):
    python3 revelco/instagram/kit-ia/fuente/generar.py
    node revelco/instagram/kit-ia/fuente/render.js
Las imágenes quedan en revelco/instagram/kit-ia/publicaciones, destacadas y perfil.
"""
import os, sys
sys.dont_write_bytecode = True

AQUI = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, os.path.normpath(os.path.join(AQUI, '..', '..', 'fuente')))
import generar as base  # noqa: E402  (solo se reutilizan marca, íconos y estilos)

e, MARK, WORK, HANDLE, WEB = base.e, base.MARK, base.WORK, base.HANDLE, base.WEB
base.ICON.update({
    'x': '<path d="M6 6l12 12M18 6 6 18"/>',
    'sparkle': '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6.3 6.3l2.5 2.5M15.2 15.2l2.5 2.5M6.3 17.7l2.5-2.5M15.2 8.8l2.5-2.5"/>',
    'doc': '<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M10 12h5M10 16h5"/>',
    'cog': '<circle cx="12" cy="12" r="3"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5.3 5.3l2.1 2.1M16.6 16.6l2.1 2.1M5.3 18.7l2.1-2.1M16.6 7.4l2.1-2.1"/>',
    'search': '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
    'down': '<path d="M12 5v14M6 13l6 6 6-6"/>',
})
ico = base.ico

frames = []

def frame(out, w, h, inner, cls=''):
    frames.append(f'<div class="frame {cls}" data-out="{out}" style="width:{w}px;height:{h}px">{inner}</div>')

def post(out, n, total, inner, cls):
    frame(out, 1080, 1350, base.chrome(n, total) + inner, cls)

def swipe():
    return f'<p class="swipe">Desliza {ico("arrow")}</p>'

def cta(kick, title, pill, cls_extra=''):
    return f'''<div class="cta {cls_extra}"><p class="kick">{kick}</p><h1>{title}</h1>
<p class="pill">{ico('chat')} {pill}</p><p class="url">{ico('globe')} {WEB}</p></div>'''

# ---------- contenido (mismos textos del sitio) ----------
VS = [
    ('Una página web', 'Un canal que te trae clientes', 'Un sitio que explica, convence y convierte visitas en solicitudes.'),
    ('Un chatbot', 'Atención que responde al instante', 'Por WhatsApp y en tu web, con la información de tu empresa, y una persona cuando hace falta.'),
    ('Horas de programación', 'Procesos que funcionan solos', 'Cotizaciones, documentos, facturas e informes sin trabajo repetitivo ni errores de digitación.'),
    ('Un informe más', 'Decisiones con cifras claras', 'Tableros y alertas con los datos que tu empresa ya tiene.'),
]
LINEAS = [
    ('chat', 'Ventas y atención con IA', 'Un equipo comercial que responde a cualquier hora.',
     ['Asistentes por WhatsApp y en tu web', 'Pedidos, citas y consultas sin esperas', 'Seguimiento de prospectos y cotizaciones', 'Sitios web y tiendas que generan clientes']),
    ('bolt', 'Automatización de la operación', 'Menos trabajo repetitivo, menos errores.',
     ['Lectura y clasificación de documentos', 'Cotizaciones e informes que se arman solos', 'Procesamiento de facturas', 'Conexión entre los sistemas que ya usas']),
    ('chart', 'Inteligencia de negocios', 'Decide con cifras, no con intuición.',
     ['Tableros de control de tu operación', 'Informes que llegan solos a tu correo', 'Ventas, rentabilidad e indicadores', 'Proyecciones y alertas de riesgo']),
    ('layers', 'Soluciones a la medida', 'Software construido alrededor de tu negocio.',
     ['Plataformas y sistemas de gestión', 'Aplicaciones web y para celular', 'Integración con tu CRM y tu ERP', 'Sistemas especializados por industria']),
]
ETAPAS = [
    ('search', 'Diagnóstico', 'Vemos dónde se te va el tiempo y dónde se te van los clientes. Elegimos qué resolver primero.'),
    ('pen', 'Diseño de la solución', 'Te mostramos cómo va a funcionar antes de construir. Nada avanza sin tu visto bueno.'),
    ('cog', 'Implementación', 'Lo conectamos con lo que ya usas y lo probamos con casos reales de tu empresa.'),
    ('chart', 'Operación y mejora', 'Lo medimos y lo ajustamos mes a mes. Respondemos por el resultado.'),
]
PARA = {  # proyectos contados por el problema que resolvieron (igual que en el sitio)
    'chelart': ('Para convertir visitas en clientes', 'Sitio bilingüe con cotizador guiado y un panel privado para dar seguimiento a cada solicitud.'),
    'revelco-sas': ('Para vender materiales y mostrar experiencia', 'Galerías de obras, cotización de materiales y un administrador para actualizarlo sin programar.'),
    'akkos': ('Para mostrar su trabajo y recibir encargos', 'Portafolio de arquitectura y negocios inmobiliarios con solicitud de cotización.'),
    'tinto-o-miedo': ('Para conectar personas con confianza', 'App para tomarse un tinto con alguien nuevo, con aceptación mutua y solo en lugares públicos.'),
    'charlieandco': ('Para vender sin intermediarios', 'Tienda que recibe pedidos en línea y los confirma por WhatsApp. Ahora le sumamos un asistente con IA.'),
    'aturitmo': ('Para cuidar la salud con constancia', 'App que registra deporte, sueño y alimentación, y da una sugerencia diaria con su motivo.'),
    'radar': ('Para no perder oportunidades de negocio', 'Reúne las oportunidades de la Bolsa Mercantil, las filtra y muestra proveedores con antecedentes en SECOP II.'),
    'portal': ('Para entrenar corredores de bolsa', 'Simulador con calibración de pantalla, licencias, pagos y resultados por firma.'),
}
TAG = {'chelart': 'En línea', 'revelco-sas': 'En línea', 'akkos': 'En línea', 'tinto-o-miedo': 'En desarrollo',
       'charlieandco': 'IA en camino', 'aturitmo': 'En línea', 'radar': 'Privado', 'portal': 'Privado'}

def tag(t):
    cls = {'En línea': 'on', 'En desarrollo': 'wip', 'Privado': 'priv', 'IA en camino': 'ai'}[t]
    return f'<span class="tag {cls}">{e(t)}</span>'

# ---------- 01 · Manifiesto (carrusel, 8) ----------
D, T = 'publicaciones/01-ia-que-trabaja', 8
post(f'{D}/01.png', 1, T, f'''<div class="cover"><p class="kick">Revelco Digital · Nuevo enfoque</p>
<h1 class="xl">IA que <em>trabaja</em><br>para tu<br>empresa</h1>
<p class="sub">No vendemos herramientas.<br>Entregamos resultados.</p></div>
<div class="bigmark">{MARK}</div>{swipe()}''', 'dark')
post(f'{D}/02.png', 2, T, '''<div class="serv"><h2>Tu empresa no necesita <em>otro programa</em>.</h2>
<p class="body">Necesita vender más, atender mejor y dejar de perder horas en tareas repetitivas.</p></div>''', 'light')
for i, (antes, ahora, d) in enumerate(VS):
    post(f'{D}/{i+3:02d}.png', i + 3, T, f'''<div class="vs">
<div class="vs-old"><p class="lbl">{ico('x')} Lo que suelen venderte</p><p class="old">{e(antes)}</p></div>
<div class="vs-arrow">{ico('down')}</div>
<div class="vs-new"><p class="lbl">{ico('check')} Lo que te entregamos</p><h2>{e(ahora)}</h2><p class="body">{e(d)}</p></div></div>''',
         'dark' if i % 2 == 0 else 'light')
filas = ''.join(f'<li><s>{e(a)}</s><b>{e(b)}</b></li>' for a, b, _ in VS)
post(f'{D}/07.png', 7, T, f'''<div class="recap"><p class="kick">Guárdalo</p><h2>Herramienta<br>vs. <em>resultado</em></h2>
<ul class="vslist">{filas}</ul></div>''', 'light')
post(f'{D}/08.png', 8, T, cta('Y no te dejamos solo', 'Lo ponemos a<br>funcionar y lo<br><em>mejoramos</em>', 'Escríbenos <b>IA</b> por mensaje directo'), 'dark')

# ---------- 02 · Cuatro líneas (carrusel, 8) ----------
D, T = 'publicaciones/02-cuatro-lineas', 8
chips = ''.join(f'<span class="chip">{ico(i)}{e(t)}</span>' for i, t, _, _ in LINEAS)
post(f'{D}/01.png', 1, T, f'''<div class="cover"><p class="kick">Lo que hacemos</p>
<h1 class="xl">4 formas<br>de poner la IA<br><em>a trabajar</em></h1>
<p class="sub">Para vender, atender, operar y decidir mejor.</p></div><div class="chips">{chips}</div>{swipe()}''', 'dark')
post(f'{D}/02.png', 2, T, '''<div class="serv"><h2>La pregunta no es qué <em>herramienta</em> usar.</h2>
<p class="body">Es qué problema de tu empresa conviene resolver primero. Por ahí empezamos.</p></div>''', 'light')
for n, (i, t, sub, items) in enumerate(LINEAS):
    lis = ''.join(f'<li>{ico("check")}<span>{e(x)}</span></li>' for x in items)
    post(f'{D}/{n+3:02d}.png', n + 3, T, f'''<div class="linea"><span class="bignum">0{n+1}</span>{ico(i, 'ico big')}
<h2>{e(t)}</h2><p class="tagline">{e(sub)}</p><ul class="checks">{lis}</ul></div>''', 'dark' if n % 2 == 0 else 'light')
lst = ''.join(f'<li>{ico(i)}<span>{e(t)}</span></li>' for i, t, _, _ in LINEAS)
post(f'{D}/07.png', 7, T, f'''<div class="recap"><p class="kick">Todo en una lista</p><h2>Cuatro líneas,<br>un <em>objetivo</em></h2><ul>{lst}</ul>
<p class="note">Que la tecnología produzca resultados que se noten en tu operación.</p></div>''', 'light')
post(f'{D}/08.png', 8, T, cta('¿No sabes por dónde empezar?', 'Te decimos qué<br>automatizar<br><em>primero</em>', 'Escríbenos <b>DIAGNÓSTICO</b>'), 'dark')

# ---------- 03 · Cómo trabajamos (carrusel, 8) ----------
D, T = 'publicaciones/03-como-trabajamos', 8
post(f'{D}/01.png', 1, T, f'''<div class="cover"><p class="kick">Cómo trabajamos</p>
<h1 class="xl">Instalar IA<br>es fácil.<br><em>Mantenerla</em><br>es el trabajo.</h1></div>
<div class="chips">{''.join(f'<span class="chip">{ico(i)}{n+1}. {e(t)}</span>' for n, (i, t, _) in enumerate(ETAPAS))}</div>{swipe()}''', 'dark')
post(f'{D}/02.png', 2, T, '''<div class="serv"><h2>Muchas soluciones <em>se apagan</em> al tercer mes.</h2>
<p class="body">Nadie las mide ni las ajusta. Por eso nuestro trabajo no termina cuando la entregamos.</p></div>''', 'light')
for n, (i, t, d) in enumerate(ETAPAS):
    post(f'{D}/{n+3:02d}.png', n + 3, T, f'''<div class="serv"><span class="bignum">{n+1}</span>{ico(i, 'ico big')}<p class="kick">Etapa {n+1} de 4</p><h2>{e(t)}</h2><p class="body">{e(d)}</p></div>''',
         'dark' if n % 2 == 0 else 'light')
et = ''.join(f'<li><span class="n">{n+1}</span><div><b>{e(t)}</b><span>{e(d)}</span></div></li>' for n, (_, t, d) in enumerate(ETAPAS))
post(f'{D}/07.png', 7, T, f'''<div class="recap"><p class="kick">Un solo responsable</p><h2>El mismo equipo,<br>de <em>principio a fin</em></h2><ol class="steps small">{et}</ol></div>''', 'light')
post(f'{D}/08.png', 8, T, cta('Respondemos por el resultado', 'Hablemos de<br>tu <em>empresa</em>', 'Escríbenos <b>DIAGNÓSTICO</b>'), 'dark')

# ---------- 04 a 07 · una publicación por línea ----------
def chat_mock():
    return f'''<div class="phone-chat"><p class="ex">Ejemplo</p>
<div class="b in">Hola, ¿mañana tienen entrega en el norte? <small>11:04 p. m.</small></div>
<div class="b out">¡Hola! Sí, desde las 9 a. m. ¿Te armo el pedido? <small>11:04 p. m.</small></div>
<div class="b in">Sí, por favor</div>
<p class="hand">{ico('team')} Si hace falta, te pasa con una persona</p></div>'''

def tasks_mock():
    filas = [('Cotizaciones', 'se arman solas'), ('Facturas', 'se leen y se registran'), ('Informe del lunes', 'llega solo al correo'), ('Vencimientos', 'avisan antes')]
    lis = ''.join(f'<li><b>{a}</b><span>{ico("check")} {b}</span></li>' for a, b in filas)
    return f'<ul class="tasks">{lis}</ul>'

def dash_mock():
    barras = ''.join(f'<i style="height:{h}%"></i>' for h in [38, 52, 47, 63, 58, 72, 80])
    return f'''<div class="dash"><div class="dh"><span>Ventas por semana</span><span class="alert">{ico('sparkle')} Alerta: inventario bajo</span></div>
<div class="bars">{barras}</div><div class="kpis"><span><b>Rentabilidad</b><i class="up"></i></span><span><b>Cartera</b><i class="flat"></i></span><span><b>Pedidos</b><i class="up"></i></span></div>
<p class="ex">Ilustración</p></div>'''

UNO = [
    ('04-ventas-y-atencion', 'Ventas y atención con IA', 'Tu negocio responde<br>a las <em>11 p. m.</em>', chat_mock(), 'dark'),
    ('05-automatizacion', 'Automatización de la operación', 'Ese informe del<br>lunes puede<br><em>hacerse solo</em>', tasks_mock(), 'light'),
    ('06-inteligencia-de-negocios', 'Inteligencia de negocios', 'Decide con cifras,<br><em>no con intuición</em>', dash_mock(), 'dark'),
]
for slug, kick, head, mock, cls in UNO:
    post(f'publicaciones/{slug}/01.png', None, None, f'''<div class="single"><div class="ph"><p class="kick">{kick}</p><h1>{head}</h1></div>{mock}</div>''', cls)

radar = next(p for p in base.PROY if p['k'] == 'radar')
post('publicaciones/07-a-la-medida/01.png', None, None, f'''<div class="single"><div class="ph">{tag('Privado')}<p class="kick">Radar BMC–SECOP · Iniciativa de Alejandro Acuña</p>
<h1>Software hecho<br><em>alrededor</em> de<br>tu negocio</h1></div>{base.devices(radar, 'xl')}</div>''', 'light')

# ---------- 08 · Proyectos por problema (carrusel, 10) ----------
D, T = 'publicaciones/08-problemas-reales', 10
mos = ''.join(f'<div class="tile t{i}"><img src="{WORK}{p["d"]}.webp"></div>' for i, p in enumerate(base.PROY[:6]))
post(f'{D}/01.png', 1, T, f'''<div class="cover"><p class="kick">Proyectos</p>
<h1 class="xl">8 problemas<br><em>reales</em>.<br>Así los resolvimos.</h1></div><div class="mosaic">{mos}</div>{swipe()}''', 'dark')
for i, p in enumerate(base.PROY):
    para, how = PARA[p['k']]
    post(f'{D}/{i+2:02d}.png', i + 2, T, f'''<div class="proj"><div class="ph">{tag(TAG[p['k']])}<p class="kick">{e(p['name'])}{' · Iniciativa de Alejandro Acuña' if p['k'] == 'radar' else ''}</p><h2 class="para">{e(para)}</h2><p class="body">{e(how)}</p></div>
{base.devices(p)}</div>''', 'light' if i % 2 == 0 else 'dark')
post(f'{D}/10.png', 10, T, cta('¿Cuál es el de tu empresa?', 'Cuéntanos tu<br><em>problema</em>', 'Escríbenos <b>IA</b> por mensaje directo'), 'dark')

# ---------- 09 · Charlie & Co., IA en camino ----------
charlie = next(p for p in base.PROY if p['k'] == 'charlieandco')
post('publicaciones/09-charlie-ia-en-camino/01.png', None, None, f'''<div class="single"><div class="ph">{tag('IA en camino')}<p class="kick">Próximo caso · Charlie &amp; Co.</p>
<h1>Una tienda que<br>pronto <em>atiende<br>con IA</em></h1></div>{base.devices(charlie, 'xl')}</div>''', 'dark')

# ---------- Historias destacadas ----------
HL = [('servicios', 'layers'), ('como', 'steps'), ('proyectos', 'grid'), ('nosotros', 'team'), ('contacto', 'chat')]
for k, i in HL:
    frame(f'destacadas/portada-{k}.png', 1080, 1920, f'<div class="hlc"><div class="ring">{ico(i)}</div></div>', 'hl')
BR = f'<div class="brand">{MARK}<span class="wm">Revelco<b>DIGITAL</b></span></div>'
lst4 = ''.join(f'<li>{ico(i)}<span>{e(t)}</span></li>' for i, t, _, _ in LINEAS)
frame('destacadas/historia-servicios.png', 1080, 1920, f'''<div class="story">{BR}<p class="kick">Servicios</p><h1>IA que <em>trabaja</em><br>para tu empresa</h1>
<ul class="slist">{lst4}</ul><p class="pill">Escríbenos DIAGNÓSTICO</p></div>''', 'dark')
et_s = ''.join(f'<li><span class="n">{n+1}</span><div><b>{e(t)}</b><span>{e(d)}</span></div></li>' for n, (_, t, d) in enumerate(ETAPAS))
frame('destacadas/historia-como.png', 1080, 1920, f'''<div class="story">{BR}<p class="kick">Cómo trabajamos</p><h1>4 etapas y<br><em>mejora mes a mes</em></h1><ol class="steps">{et_s}</ol></div>''', 'dark')
frame('destacadas/historia-proyectos.png', 1080, 1920, f'''<div class="story">{BR}<p class="kick">Proyectos</p><h1>Problemas<br><em>reales</em></h1>
<div class="sgrid">{''.join(f'<figure><img src="{WORK}{p["d"]}.webp"><figcaption>{e(PARA[p["k"]][0])}</figcaption></figure>' for p in base.PROY[:4])}</div>
<p class="pill">Míralos en {WEB}</p></div>''', 'dark')
frame('destacadas/historia-nosotros.png', 1080, 1920, f'''<div class="story">{BR}<p class="kick">Nosotros</p><h1>Una empresa<br>de <em>Revelco S.A.S.</em></h1>
<p class="lede">La división de tecnología de una empresa colombiana de construcción. Llevamos a cada solución la disciplina de una obra.</p>
<ul class="slist"><li>{ico('team')}<span>Un solo responsable</span></li><li>{ico('globe')}<span>Español e inglés</span></li><li>{ico('shield')}<span>Tus datos, protegidos</span></li></ul></div>''', 'dark')
frame('destacadas/historia-contacto.png', 1080, 1920, f'''<div class="story">{BR}<p class="kick">Contacto</p><h1>Cuéntanos qué te<br><em>quita más tiempo</em></h1>
<ul class="slist"><li>{ico('chat')}<span>Escribe DIAGNÓSTICO</span></li><li>{ico('globe')}<span>{WEB}</span></li><li>{ico('arrow')}<span>info@digital.revelco.com.co</span></li></ul>
<div class="linkzone">Pega aquí el sticker de <b>Enlace</b></div></div>''', 'dark')

# ---------- Plantillas para seguir publicando (texto editable en el plan) ----------
frame('plantillas/consejo.png', 1080, 1350, base.chrome() + f'''<div class="serv">{ico('bolt', 'ico big')}<p class="kick">Consejo de la semana</p>
<h2>Si lo haces <em>tres veces</em> por semana, se puede automatizar.</h2></div>''', 'dark')
frame('plantillas/pregunta.png', 1080, 1350, base.chrome() + '''<div class="serv"><p class="kick">Pregunta</p>
<h2>¿Qué tarea de tu empresa <em>odias repetir</em>?</h2><p class="body">Respóndenos en los comentarios. Elegimos una y te contamos cómo se automatiza.</p></div>''', 'light')

CSS = base.CSS + '''
.serv,.vs,.linea{top:180px !important;bottom:170px;display:flex;flex-direction:column;justify-content:center}
.serv .bignum,.linea .bignum{top:20px !important}
.recap .vslist li{display:grid;gap:4px;align-items:start}
.bigmark{width:440px;right:80px;bottom:190px}
.credit{margin-top:18px;font:italic 500 28px Inter;color:var(--ink2)}
.phone-chat{bottom:130px}
.phone-chat .b small{display:block;margin-top:6px;font-size:22px;opacity:.6;text-align:right}
.phone-chat .b.out{display:block}
.bigspark{position:absolute;right:70px;bottom:150px;color:#24bfda;opacity:.9}
.bigspark .ico{width:300px;height:300px;stroke-width:1}
.vs{position:absolute;left:96px;right:96px;top:220px}
.vs .lbl{display:flex;gap:12px;align-items:center;font:700 26px Montserrat;letter-spacing:4px;text-transform:uppercase;color:var(--ink2)}
.vs .lbl .ico{width:34px;height:34px}
.vs-old .old{margin-top:18px;font:700 64px/1.05 Montserrat;color:var(--ink2);text-decoration:line-through;text-decoration-thickness:5px;text-decoration-color:#c0392b;opacity:.8}
.vs-arrow{margin:46px 0;color:var(--acc)} .vs-arrow .ico{width:70px;height:70px}
.vs-new .lbl{color:var(--acc)} .vs-new h2{margin-top:18px;font-size:84px} .vs-new .body{margin-top:28px;font-size:40px;max-width:860px}
.vslist{list-style:none;display:grid;gap:26px}
.vslist li{display:grid;gap:4px;border-top:3px solid var(--acc);padding-top:16px}
.vslist s{font:600 30px Montserrat;color:var(--ink2);text-decoration-color:#c0392b;text-decoration-thickness:3px}
.vslist b{font:800 44px Montserrat;color:var(--ink)}
.linea{position:absolute;left:96px;right:96px;top:250px}
.linea .bignum{position:absolute;right:0;top:-80px;font:800 260px/1 Montserrat;color:var(--acc);opacity:.14}
.linea .ico.big{margin-bottom:40px}
.linea h2{font-size:84px} .tagline{margin-top:24px;font:600 40px/1.3 Montserrat;color:var(--acc)}
.checks{list-style:none;display:grid;gap:22px;margin-top:50px}
.checks li{display:flex;gap:20px;align-items:center;font-size:38px;color:var(--ink)}
.checks .ico{width:44px;height:44px;color:var(--acc);stroke-width:2.4}
.steps.small b{font-size:38px} .steps.small div span{font-size:29px}
.steps.small{gap:28px}
.tag.ai{background:#d9f6fb;color:#075a6e}
.para{font-size:66px !important}
.single .ph{position:absolute;left:96px;right:96px;top:210px}
.single .ph .tag+.kick{margin-top:24px}
.phone-chat{position:absolute;left:96px;right:96px;bottom:150px;background:rgba(255,255,255,.06);border:2px solid rgba(255,255,255,.14);border-radius:36px;padding:44px 40px 36px;display:flex;flex-direction:column;gap:20px}
.phone-chat .b{max-width:76%;padding:22px 28px;border-radius:28px;font-size:32px;line-height:1.3}
.phone-chat .in{align-self:flex-start;background:#fff;color:#1d2127;border-bottom-left-radius:8px}
.phone-chat .out{align-self:flex-end;background:#0a7690;color:#fff;border-bottom-right-radius:8px;display:flex;gap:10px;align-items:flex-end}
.phone-chat .out .ico{width:32px;height:32px}
.ex{font:700 20px Montserrat;letter-spacing:4px;text-transform:uppercase;color:var(--ink2);opacity:.75}
.phone-chat .ex{position:absolute;top:16px;right:32px}
.hand{margin-top:10px;display:flex;gap:14px;align-items:center;font:600 28px Montserrat;color:#bcd3df}
.hand .ico{width:36px;height:36px;color:#24bfda}
.tasks{position:absolute;left:96px;right:96px;bottom:160px;list-style:none;display:grid;gap:22px}
.tasks li{display:flex;justify-content:space-between;align-items:center;background:#fff;border:2px solid #dfe3e8;border-radius:24px;padding:34px 38px}
.tasks b{font:800 40px Montserrat;color:#1d2127}
.tasks span{display:flex;gap:10px;align-items:center;font:600 30px Montserrat;color:#0a7690}
.tasks .ico{width:36px;height:36px;stroke-width:2.4}
.dash{position:absolute;left:96px;right:96px;bottom:150px;background:#fff;border-radius:32px;padding:40px;color:#1d2127;box-shadow:0 30px 60px -30px rgba(0,0,0,.6)}
.dh{display:flex;justify-content:space-between;align-items:center;font:700 28px Montserrat}
.alert{display:flex;gap:8px;align-items:center;font:700 22px Montserrat;color:#a65b00;background:#fff4d6;padding:10px 16px;border-radius:999px}
.alert .ico{width:26px;height:26px}
.bars{height:280px;display:flex;align-items:flex-end;gap:22px;margin:36px 0 30px;border-bottom:3px solid #dfe3e8}
.bars i{flex:1;background:linear-gradient(#0e8eab,#002541);border-radius:10px 10px 0 0}
.bars i:last-child{background:linear-gradient(#24bfda,#0e8eab)}
.kpis{display:flex;gap:16px}
.kpis span{flex:1;background:#f4f5f7;border-radius:18px;padding:20px;display:flex;justify-content:space-between;align-items:center;font:700 26px Montserrat}
.kpis i{width:0;height:0;border-left:14px solid transparent;border-right:14px solid transparent}
.kpis i.up{border-bottom:22px solid #1a8f5a} .kpis i.flat{width:28px;height:6px;background:#8a929c;border:0;border-radius:3px}
.dash .ex{position:absolute;right:40px;bottom:-44px;color:#bcd3df}
'''

if __name__ == '__main__':
    doc = f'<!doctype html><html lang="es"><head><meta charset="utf-8"><style>{CSS}</style></head><body>' + ''.join(frames) + '</body></html>'
    open(os.path.join(AQUI, 'piezas.html'), 'w', encoding='utf-8').write(doc)
    print(len(frames), 'piezas')
