// Convierte los HTML de la lista de precios en PDF A4 (lo llama generar.py).
const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');
(async () => {
  const aqui = __dirname;
  fs.mkdirSync(path.join(aqui, 'pdf'), { recursive: true });
  const b = await chromium.launch();
  const pg = await b.newPage();
  for (const [html, pdf] of [
    ['lista-precios.html', 'Charlie-and-Co-lista-de-precios.pdf'],
    ['lista-precios-fotos.html', 'Charlie-and-Co-lista-de-precios-con-fotos.pdf'],
  ]) {
    await pg.goto('file://' + path.join(aqui, html));
    await pg.evaluate(() => document.fonts.ready);
    const salida = path.join(aqui, 'pdf', pdf);
    await pg.pdf({ path: salida, format: 'A4', printBackground: true, preferCSSPageSize: true });
    console.log('PDF:', salida);
  }
  await b.close();
})();
