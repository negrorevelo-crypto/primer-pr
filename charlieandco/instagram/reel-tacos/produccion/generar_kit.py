"""Kit de producción de fotos del Reel de tacos: referencias, plantilla de encuadre, ficha PDF y zip.
Uso: python3 generar_kit.py   (deja el zip en charlieandco/entregas/)"""
import json, pathlib, subprocess, zipfile, html
from PIL import Image, ImageDraw, ImageFont

AQUI = pathlib.Path(__file__).resolve().parent
REEL = AQUI.parent
RAIZ = REEL.parent.parent            # charlieandco/
OUT = pathlib.Path('/tmp/kit-reel-tacos') if False else AQUI / '_kit'
ZIP = RAIZ / 'entregas' / 'Reel_Tacos_kit_fotos_12dic2026.zip'
FOTOS = json.loads((AQUI / 'fotos.json').read_text(encoding='utf-8'))

W, H = 2400, 1875          # tamaño ideal de entrega (proporción del recuadro del video, 1,28:1)
SEG = 0.12                 # margen de seguridad por lado (zoom lento + recorte)
FUENTE = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'

def guias(im, foto, ancho_linea):
    """Dibuja sobre la imagen la zona segura (dorado) y, si aplica, los recortes extra del cierre."""
    d = ImageDraw.Draw(im); w, h = im.size
    def rect(box, color, dash):
        x1, y1, x2, y2 = box
        for (a, b) in [((x1, y1), (x2, y1)), ((x2, y1), (x2, y2)), ((x2, y2), (x1, y2)), ((x1, y2), (x1, y1))]:
            n = 28; 
            for k in range(0, n, 2 if dash else 1):
                p = (a[0] + (b[0]-a[0])*k/n, a[1] + (b[1]-a[1])*k/n); q = (a[0] + (b[0]-a[0])*(k+1)/n, a[1] + (b[1]-a[1])*(k+1)/n)
                d.line([p, q], fill=color, width=ancho_linea)
    rect((w*SEG, h*SEG, w*(1-SEG), h*(1-SEG)), (226, 184, 79), True)
    if foto.get('cierre') == 'panoramica':      # el cierre la recorta a 16:9
        hh = w*9/16; rect((0, (h-hh)/2, w-1, (h+hh)/2), (230, 90, 70), False)
    if foto.get('cierre') == 'cuadrada':        # el cierre la recorta cuadrada
        rect(((w-h)/2, 0, (w+h)/2, h-1), (230, 90, 70), False)
    return im

def cubrir(im, w, h):
    r = max(w/im.width, h/im.height); im = im.resize((round(im.width*r), round(im.height*r)), Image.LANCZOS)
    x, y = (im.width-w)//2, (im.height-h)//2; return im.crop((x, y, x+w, y+h))

def main():
    OUT.mkdir(exist_ok=True); (OUT/'referencias').mkdir(exist_ok=True)
    # 1. referencias: boceto con guías
    for f in FOTOS:
        if not f.get('boceto'): continue
        im = cubrir(Image.open(REEL/'fotos'/'boceto'/f['boceto']).convert('RGB'), 960, 750)
        guias(im, f, 5).save(OUT/'referencias'/f"{f['n']}_{f['archivo']}_REFERENCIA.jpg", quality=90)
    # 2. plantilla de encuadre 2400x1875
    p = Image.new('RGB', (W, H), (30, 26, 21)); guias(p, {'cierre': None}, 10)
    d = ImageDraw.Draw(p); fnt = ImageFont.truetype(FUENTE, 54); fs = ImageFont.truetype(FUENTE, 40)
    d.text((W/2, H/2-60), 'ZONA SEGURA: aquí va todo lo importante', fill=(226,184,79), font=fnt, anchor='mm')
    d.text((W/2, H/2+20), f'Foto completa {W} x {H} px (horizontal) · margen {int(SEG*100)} % por lado', fill=(240,230,215), font=fs, anchor='mm')
    d.text((W/2, H/2+80), 'Lo que quede fuera de la línea dorada puede no verse en el video', fill=(240,230,215), font=fs, anchor='mm')
    p.save(OUT/'PLANTILLA_ENCUADRE_2400x1875.png')
    # 3. ficha PDF
    filas = ''
    for f in FOTOS:
        img = f"referencias/{f['n']}_{f['archivo']}_REFERENCIA.jpg" if f.get('boceto') else ''
        filas += f"""<section><div class=num>{f['n']}</div><div class=cuerpo>
<h2>{html.escape(f['titulo'])}</h2><p class=archivo>Nombre del archivo: <b>{f['n']}_{f['archivo']}.jpg</b> · En el video: {f['tiempo']}</p>
{f'<img src="{img}">' if img else ''}
<table><tr><th>Tamaño</th><td>{html.escape(f.get('tamano', 'Horizontal, 2400 × 1875 px (mínimo 1200 × 940 px)'))}</td></tr>
<tr><th>Encuadre</th><td>{html.escape(f['encuadre'])}</td></tr>
<tr><th>Qué debe verse</th><td>{html.escape(f['detalle'])}</td></tr>
<tr><th>¿Recortada?</th><td>{html.escape(f['recorte'])}</td></tr></table></div></section>"""
    pagina = (AQUI/'ficha.html').read_text(encoding='utf-8').replace('<!--FILAS-->', filas)
    (OUT/'ficha.html').write_text(pagina, encoding='utf-8')
    subprocess.run(['node', '-e', f"""const {{chromium}}=require('playwright');(async()=>{{const b=await chromium.launch();const p=await b.newPage();
await p.goto('file://{OUT}/ficha.html');await p.pdf({{path:'{OUT}/FICHA_PRODUCCION_FOTOS.pdf',format:'A4',printBackground:true,margin:{{top:'14mm',bottom:'14mm',left:'12mm',right:'12mm'}}}});await b.close();}})();"""], check=True)
    # 4. zip
    ZIP.parent.mkdir(exist_ok=True)
    with zipfile.ZipFile(ZIP, 'w', zipfile.ZIP_DEFLATED) as z:
        z.write(OUT/'FICHA_PRODUCCION_FOTOS.pdf', 'FICHA_PRODUCCION_FOTOS.pdf')
        z.write(OUT/'PLANTILLA_ENCUADRE_2400x1875.png', 'PLANTILLA_ENCUADRE_2400x1875.png')
        z.write(AQUI/'LEEME.txt', 'LEEME.txt')
        for r in sorted((OUT/'referencias').glob('*.jpg')): z.write(r, f'referencias_boceto/{r.name}')
    print(ZIP, ZIP.stat().st_size//1024, 'KB')

main()
