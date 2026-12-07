// Toma cada .frame de piezas.html y lo guarda como PNG en revelco/instagram/<data-out>.
const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');

(async () => {
  const base = path.resolve(__dirname, '..');
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1200, height: 2000 }, deviceScaleFactor: 1 });
  await p.goto('file://' + path.join(__dirname, 'piezas.html'));
  await p.evaluate(() => document.fonts.ready);
  await p.waitForTimeout(800);
  const frames = await p.$$('.frame');
  for (const f of frames) {
    const out = path.join(base, await f.getAttribute('data-out'));
    fs.mkdirSync(path.dirname(out), { recursive: true });
    await f.screenshot({ path: out });
  }
  console.log(frames.length, 'imágenes listas');
  await b.close();
})();
