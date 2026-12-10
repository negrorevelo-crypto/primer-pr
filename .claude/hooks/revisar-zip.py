#!/usr/bin/env python3
"""Después de armar un zip del Radar en entregas/: todo debe ir bajo public/ (proyectos nuevos, 10-dic-2026)."""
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
        fuera = [n for n in z.namelist() if not n.startswith('public/')]
    if fuera:
        problemas.append(f'{os.path.basename(ruta)}: {", ".join(fuera[:5])}')
if problemas:
    print('Zip mal armado: estos archivos no van bajo public/ → ' + ' | '.join(problemas), file=sys.stderr)
    sys.exit(2)
