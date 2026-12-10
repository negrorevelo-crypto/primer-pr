#!/usr/bin/env python3
"""Antes de un git commit/push: frena si hay secretos en el área de preparación (proyectos nuevos, 10-dic-2026)."""
import json, re, subprocess, sys
datos = json.load(sys.stdin)
comando = (datos.get('tool_input') or {}).get('command', '')
if not re.search(r'\bgit\b[^|;&]*\b(commit|push)\b', comando):
    sys.exit(0)
try:
    archivos = subprocess.run(['git', 'diff', '--cached', '--name-only'], capture_output=True, text=True, timeout=10).stdout.split()
except Exception:
    sys.exit(0)
patron = re.compile(r'(^|/)(\.env(\..*)?|config\.php|[^/]*-secrets\.php|conexion\.php|config-admin\.php|enviar-correo-smtp\.php)$')
malos = [a for a in archivos if patron.search(a) and not a.endswith('.example.php')]
if malos:
    print('Bloqueado: estos archivos tienen claves y no pueden subir a Git: ' + ', '.join(malos) + '. Sácalos con git restore --staged.', file=sys.stderr)
    sys.exit(2)
