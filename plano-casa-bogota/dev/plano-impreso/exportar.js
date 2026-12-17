// Saca del SVG del plano acotado: el PDF para imprimir, el PNG de vista previa
// y el mini mapa del recorrido 3D (public/plano.webp, recortado a la casa).
// Uso: node dev/plano-impreso/exportar.js   (necesita Playwright con Chromium)
// Después: python3 -c "from PIL import Image; Image.open('dev/plano-impreso/mini.png').convert('RGB').save('public/plano.webp', quality=82)" y borrar mini.png
const { chromium } = require('playwright');
const fs = require('fs'), path = require('path');
const aqui = __dirname, svg = fs.readFileSync(path.join(aqui, 'plano-acotado.svg'), 'utf8');
// Debe coincidir con plano.py (ESC, OX, OY) y con RECORTE en public/app.js
const ESC = 1000 / 75, OX = 43.5, OY = 31.5, R = { x: -.8, y: -.45, w: 21.4, h: 18.8 };
(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1587, height: 1123 }, deviceScaleFactor: 2 });
  await p.setContent(`<!doctype html><style>@page{size:420mm 297mm;margin:0}html,body{margin:0}svg{display:block;width:420mm;height:297mm}</style>${svg}`);
  await p.screenshot({ path: path.join(aqui, 'plano-acotado.png') });
  await p.pdf({ path: path.join(aqui, 'plano-acotado.pdf'), width: '420mm', height: '297mm', printBackground: true });
  const ancho = 1100, alto = Math.round(ancho * R.h / R.w);
  const vb = `${OX + R.x * ESC} ${OY + R.y * ESC} ${R.w * ESC} ${R.h * ESC}`;
  const mini = svg.replace(/width="420mm" height="297mm" viewBox="[^"]*"/, `width="${ancho}" height="${alto}" viewBox="${vb}"`);
  await p.setViewportSize({ width: ancho, height: alto });
  await p.setContent(`<!doctype html><style>html,body{margin:0}svg{display:block}</style>${mini}`);
  await p.screenshot({ path: path.join(aqui, 'mini.png') });
  await b.close();
})();
