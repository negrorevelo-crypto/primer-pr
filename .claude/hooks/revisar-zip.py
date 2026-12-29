#!/usr/bin/env python3
"""Después de armar un zip del Radar en entregas/ (proyectos nuevos, 10-dic-2026).
En el servidor la carpeta pública del Radar es la del dominio (radar.revelco.com.co\\), así que el zip va
con index.php y api/ en su raíz: nada bajo public/ y nunca config.php ni db.php (van en radar-robots\\)."""
import glob, json, os, sys, time, zipfile
datos = json.load(sys.stdin)
comando = (datos.get('tool_input') or {}).get('command', '')
if 'zip' not in comando:
    sys.exit(0)
raiz = os.environ.get('CLAUDE_PROJECT_DIR', '.')
problemas = []
for ruta in glob.glob(os.path.join(raiz, 'entregas', 'radar*.zip')):
    if time.time() - os.path.getmtime(ruta) > 120:
        continue
    with zipfile.ZipFile(ruta) as z:
        nombres = z.namelist()
    mal = [n for n in nombres if n.startswith('public/') or os.path.basename(n) in ('config.php', 'db.php', '.env') or n.endswith('-secrets.php')]
    if mal:
        problemas.append(f'{os.path.basename(ruta)}: {", ".join(mal[:5])}')
# Radar Amazon (amazon-radar, 19-dic-2026): rutas desde la carpeta del dominio (public/, app/...), sin claves ni datos.
for ruta in glob.glob(os.path.join(raiz, 'entregas', 'amazon-radar*.zip')):
    if time.time() - os.path.getmtime(ruta) > 120:
        continue
    with zipfile.ZipFile(ruta) as z:
        nombres = z.namelist()
    mal = [n for n in nombres if os.path.basename(n) in ('config.php', '.env') or n.endswith(('-secrets.php', '.sqlite', '.log')) or n.startswith(('amazon-radar/', 'public/public/'))]
    if 'public/index.php' not in nombres:
        mal.append('falta public/index.php')
    if mal:
        problemas.append(f'{os.path.basename(ruta)}: {", ".join(mal[:5])}')
if problemas:
    print('Zip del Radar mal armado (no debe llevar public/ ni claves): ' + ' | '.join(problemas), file=sys.stderr)
    sys.exit(2)
