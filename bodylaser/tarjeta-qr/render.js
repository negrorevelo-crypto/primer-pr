// Regenera qr-celular.png, ../public/tarjeta/vista-previa.jpg y las capturas.
// Correr desde esta carpeta:  node render.js
const { chromium, devices } = require('playwright');
const path = require('path');
const url = (f) => 'file://' + path.resolve(__dirname, f);
(async () => {
  const b = await chromium.launch();
  let p = await b.newPage({ viewport: { width: 1080, height: 1920 } });
  await p.goto(url('celular.html')); await p.waitForTimeout(600);
  await p.screenshot({ path: path.join(__dirname, 'qr-celular.png') });
  p = await b.newPage({ viewport: { width: 1200, height: 630 } });
  await p.goto(url('vista-previa.html')); await p.waitForTimeout(600);
  await p.screenshot({ path: path.join(__dirname, '../public/tarjeta/vista-previa.jpg'), type: 'jpeg', quality: 86 });
  const cel = await b.newContext({ ...devices['iPhone 13'] });
  p = await cel.newPage(); await p.goto(url('../public/tarjeta/index.html')); await p.waitForTimeout(700);
  await p.screenshot({ path: path.join(__dirname, 'captura-celular.png'), fullPage: true });
  const pc = await b.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 });
  p = await pc.newPage(); await p.goto(url('../public/tarjeta/index.html')); await p.waitForTimeout(700);
  await p.screenshot({ path: path.join(__dirname, 'captura-computador.png') });
  await b.close();
})();
