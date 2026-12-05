#!/usr/bin/env sh
# Arma el paquete para subir a Plesk: sin config/config.php, sin .env, sin logs, sin Docker ni docs.
# Uso (desde la raíz del repositorio): sh tinto-o-miedo/bin/package.sh  ->  entregas/tinto-o-miedo-plesk.zip
set -e
ROOT=$(cd "$(dirname "$0")/.." && pwd)
OUT=$(cd "$ROOT/.." && pwd)/entregas
mkdir -p "$OUT"
rm -f "$OUT/tinto-o-miedo-plesk.zip"
cd "$ROOT"
zip -rq "$OUT/tinto-o-miedo-plesk.zip" app bin config database public storage \
  -x 'config/config.php' 'storage/logs/*.log' 'storage/cron.lock' 'bin/seed-demo.php' 'bin/package.sh' '*.DS_Store'
echo "Paquete listo: $OUT/tinto-o-miedo-plesk.zip"
