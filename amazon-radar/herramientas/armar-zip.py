#!/usr/bin/env python3
"""Arma el zip de entrega del Radar Amazon en entregas/ (carpeta que no va a Git).

Orden fijo: pruebas de lógica -> armar zip -> revisar rutas y secretos. Si un paso falla, se detiene.
Las rutas van como se ven desde la carpeta del dominio (public/index.php, app/..., etc.).
Uso: python3 amazon-radar/herramientas/armar-zip.py
"""
import datetime, os, subprocess, sys, zipfile

PROYECTO = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
REPO = os.path.dirname(PROYECTO)
ENTREGAS = os.path.join(REPO, 'entregas')

INCLUIR = ['public', 'app', 'database']
SUELTOS = ['config/config.example.php', 'config/web.config', 'storage/web.config',
           'storage/uploads/.gitkeep', 'storage/logs/.gitkeep', 'storage/data/.gitkeep']
PROHIBIDOS = ('config/config.php', '.env', '.sqlite', '.sqlite-wal', '.sqlite-shm', '.log')

# 1. Pruebas
r = subprocess.run(['php', os.path.join(PROYECTO, 'tests', 'unit.php')], capture_output=True, text=True)
print(r.stdout.strip().splitlines()[-1] if r.stdout else r.stderr)
if r.returncode != 0:
    sys.exit('Las pruebas fallaron: no se arma el zip.')

# 2. Zip
os.makedirs(ENTREGAS, exist_ok=True)
nombre = os.path.join(ENTREGAS, 'amazon-radar-%s.zip' % datetime.date.today().strftime('%Y%m%d'))
with zipfile.ZipFile(nombre, 'w', zipfile.ZIP_DEFLATED) as z:
    for carpeta in INCLUIR:
        for raiz, _, archivos in os.walk(os.path.join(PROYECTO, carpeta)):
            for a in sorted(archivos):
                ruta = os.path.join(raiz, a)
                z.write(ruta, os.path.relpath(ruta, PROYECTO).replace(os.sep, '/'))
    for s in SUELTOS:
        z.write(os.path.join(PROYECTO, s), s)

# 3. Revisión
with zipfile.ZipFile(nombre) as z:
    nombres = z.namelist()
problemas = [n for n in nombres if n.endswith(PROHIBIDOS) or n.endswith('-secrets.php')]
problemas += [n for n in nombres if n.startswith(('amazon-radar/', 'public/public/', 'tests/'))]
problemas += [n for n in nombres if n.startswith('storage/') and not n.endswith(('.gitkeep', 'web.config'))]
if 'public/index.php' not in nombres:
    problemas.append('falta public/index.php')
if problemas:
    os.remove(nombre)
    sys.exit('Zip mal armado, se borró: ' + ', '.join(problemas[:10]))
print('Zip listo: %s (%d archivos, %.0f KB)' % (os.path.relpath(nombre, REPO), len(nombres), os.path.getsize(nombre) / 1024))
