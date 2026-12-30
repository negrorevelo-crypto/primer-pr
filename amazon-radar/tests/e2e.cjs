// Recorrido completo en el navegador (Playwright + Chromium) contra el servidor local.
// Uso: php -S 127.0.0.1:8090 -t public  (con config.php de SQLite y base vacía)
//      node tests/e2e.cjs [carpeta-capturas]
const { chromium, devices } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const BASE = process.env.RADAR_URL || 'http://127.0.0.1:8090/index.php';
const SHOTS = process.argv[2] || path.join(__dirname, '..', '..', '.impeccable', 'review', 'amazon-radar');
fs.mkdirSync(SHOTS, { recursive: true });
const TOKEN = 'prueba-local-larga-123';
let fails = 0, count = 0;
const check = (name, ok, detail = '') => { count++; if (!ok) fails++; console.log((ok ? 'ok     ' : 'FALLA  ') + name + (!ok && detail ? ' → ' + detail : '')); };
const u = (q) => BASE + (q ? '?' + q : '');

(async () => {
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 1366, height: 900 }, deviceScaleFactor: 2, locale: 'es-CO' });
  const page = await ctx.newPage();
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));
  page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });

  // 1. Instalación
  await page.goto(u('r=instalar'));
  await page.fill('input[name=token]', 'clave-equivocada');
  await page.fill('input[name=name]', 'Carla Creadora');
  await page.fill('input[name=email]', 'carla@example.com');
  await page.fill('input[name=password]', 'una-clave-muy-larga');
  await page.fill('input[name=password2]', 'una-clave-muy-larga');
  await page.click('button[type=submit]');
  check('instalador rechaza clave equivocada', (await page.content()).includes('no coincide'));
  await page.fill('input[name=token]', TOKEN);
  await page.fill('input[name=password]', 'una-clave-muy-larga');
  await page.fill('input[name=password2]', 'una-clave-muy-larga');
  await page.click('button[type=submit]');
  await page.waitForURL(/r=panel/);
  check('instalación crea cuenta y entra al radar', (await page.textContent('h1')).includes('Radar'));
  check('radar vacío explica cómo empezar', (await page.content()).includes('Tu radar está vacío'));
  await page.screenshot({ path: path.join(SHOTS, 'escritorio-radar-vacio.png'), fullPage: true });

  // 2. Muestra demo separada
  await page.click('text=Ver con la muestra demo');
  await page.waitForURL(/datos=demo/);
  const demoLabels = await page.locator('.label.is-demo').count();
  check('muestra demo: 5 etiquetas con sello DEMO', demoLabels === 5 && (await page.locator('.stamp').count()) === 5, String(demoLabels));
  check('demo sin enlace a Amazon', (await page.locator('.label a[href*="amazon."]').count()) === 0);
  await page.screenshot({ path: path.join(SHOTS, 'escritorio-radar-demo.png'), fullPage: false });

  // 3. Guardar sin salir del radar (fetch)
  const firstSave = page.locator('.label .btn-save').first();
  await firstSave.click();
  await page.waitForFunction(() => document.querySelector('.label .btn-save').getAttribute('aria-pressed') === 'true');
  check('guardar sin recargar marca la etiqueta', await page.locator('.label').first().evaluate((el) => el.classList.contains('is-saved')));
  await page.locator('.label .btn-save').nth(1).click();
  await page.waitForFunction(() => document.querySelectorAll('.label .btn-save')[1].getAttribute('aria-pressed') === 'true');
  await page.reload();
  check('el guardado persiste al recargar', (await page.locator('.label .btn-save[aria-pressed=true]').count()) === 2);

  // 4. Importar enlaces (datos de prueba en la sección real de esta base local de pruebas)
  await page.goto(u('r=importar&modo=enlaces'));
  await page.fill('textarea[name=enlaces]', [
    'https://www.amazon.com/Termo-Prueba/dp/B0TESTE2E1/ref=sr_1_1?tag=otro-20',
    'https://www.amazon.es/gp/product/B0TESTE2E2?th=1',
    'https://amzn.to/3corto',
    'https://www.amazon.com/s?k=termo',
  ].join('\n'));
  await page.fill('input[name=fuente]', 'Prueba automática e2e');
  await page.fill('input[name=fecha_consulta]', '2026-12-01');
  await page.click('button:has-text("Ver vista previa")');
  await page.waitForSelector('.preview-table');
  const st = await page.locator('.preview-table tbody tr').evaluateAll((rows) => rows.map((r) => r.className));
  check('vista previa: 2 nuevos y 2 con error', st.filter((c) => c === 'st-nuevo').length === 2 && st.filter((c) => c === 'st-error').length === 2, st.join(','));
  check('enlace corto explicado', (await page.content()).includes('enlace corto'));
  await page.fill('input[name="filas[0][title]"]', 'Termo de prueba e2e 1 L');
  await page.fill('input[name="filas[0][rank_position]"]', '12');
  await page.screenshot({ path: path.join(SHOTS, 'escritorio-importar-vista-previa.png'), fullPage: true });
  await page.click('button:has-text("Guardar en el radar")');
  await page.waitForURL(/r=radar/);
  check('importación confirma 2 nuevos', (await page.textContent('.notice')).includes('2 productos nuevos'));

  // 5. Pegar filas de hoja: duplicado (captura nueva), repetida en lote, error
  await page.goto(u('r=importar&modo=hoja'));
  await page.fill('textarea[name=filas]', [
    'asin\tmarketplace\ttitulo\ttipo_ranking\tcategoria_ranking\tpuesto\tvaloracion\tnum_resenas\tfecha_consulta',
    'B0TESTE2E1\tamazon.com\tTermo de prueba e2e 1 L\tmas_vendidos\tCocina\t20\t4,5\t1.234\t2026-12-12',
    'B0TESTE2E1\tamazon.com\tTermo de prueba e2e 1 L\tmas_vendidos\tCocina\t8\t4,6\t1.300\t2026-12-18',
    'B0TESTE2E1\tamazon.com\tTermo de prueba e2e 1 L\tmas_vendidos\tCocina\t8\t4,6\t1.300\t2026-12-18',
    'MALO\tamazon.com\tFila con error\t\t\t\t\t\t2026-12-18',
  ].join('\n'));
  await page.click('button:has-text("Ver vista previa")');
  await page.waitForSelector('.preview-table');
  const st2 = await page.locator('.preview-table tbody tr').evaluateAll((rows) => rows.map((r) => r.className));
  check('hoja: existente, existente, repetida, error', st2.join(',') === 'st-existente,st-existente,st-repetida,st-error', st2.join(','));
  await page.click('button:has-text("Guardar en el radar")');
  await page.waitForURL(/r=radar/);
  check('hoja: 2 capturas, 2 omitidas', (await page.textContent('.notice')).includes('2 capturas guardadas, 2 filas omitidas'));

  // Panel de control con datos reales
  await page.goto(u('r=panel'));
  check('panel: 4 indicadores con cifras reales', (await page.locator('.kpi').count()) === 4 && (await page.locator('.kpi-blue .kpi-value').textContent()).trim() === '2', await page.locator('.kpi-blue .kpi-value').textContent());
  check('panel: gráfica de evolución del puesto', (await page.locator('.chart-wide .chart-dot').count()) >= 2);
  check('panel: dona por mercado y tabla de últimas capturas', (await page.locator('.donut .donut-slice').count()) >= 1 && (await page.locator('.capture-table tbody tr').count()) >= 3);
  check('panel: sin datos demo mezclados', !(await page.content()).includes('DEMO000'));
  await page.screenshot({ path: path.join(SHOTS, 'escritorio-panel.png'), fullPage: false });
  await page.screenshot({ path: path.join(SHOTS, 'escritorio-panel-completo.png'), fullPage: true });

  // 6. CSV: la plantilla tal cual no importa nada
  const tpl = await page.request.get(u('r=plantilla'));
  const tplPath = path.join(SHOTS, '..', 'plantilla-e2e.csv');
  fs.writeFileSync(tplPath, await tpl.body());
  await page.goto(u('r=importar&modo=csv'));
  await page.setInputFiles('input[name=archivo]', tplPath);
  await page.click('button:has-text("Ver vista previa")');
  await page.waitForSelector('.preview-table');
  check('plantilla sin llenar: la fila de ejemplo sale con error', (await page.locator('.preview-table tr.st-error').count()) === 1 && (await page.locator('button:has-text("Guardar en el radar")').isDisabled()));
  fs.unlinkSync(tplPath);

  // 7. Radar real: orden por puesto, cambio de puesto con capturas reales
  await page.goto(u('r=radar'));
  const realCount = await page.locator('.label').count();
  check('radar real muestra 2 productos (sin demo)', realCount === 2 && (await page.locator('.label.is-demo').count()) === 0, String(realCount));
  const change = await page.locator('.rank-change').first().textContent().catch(() => '');
  check('cambio de puesto: subió 12 (20 → 8) desde 12 dic', /subió 12/.test(change || '') && /12 dic/.test(change || ''), change);
  await page.fill('input[name=q]', 'B0TESTE2E2').catch(async () => { await page.click('.filters summary'); await page.fill('input[name=q]', 'B0TESTE2E2'); });
  await page.click('.filters-form button[type=submit]');
  check('búsqueda por ASIN', (await page.locator('.label').count()) === 1);

  // 8. Ficha y afiliación
  await page.goto(u('r=radar'));
  await page.click('.label-title a >> nth=0');
  await page.waitForURL(/r=producto/);
  check('ficha: ventas no disponibles', (await page.content()).includes('Amazon no publica unidades vendidas'));
  check('ficha: afiliación pendiente', (await page.content()).includes('Afiliación pendiente'));
  const productUrl = page.url();
  const addHref = await page.locator('a:has-text("captura")').filter({ hasText: /Añadir|Agregar|nueva/i }).first().getAttribute('href');
  check('añadir captura: la dirección no lleva enlaces (ModSecurity)', !!addHref && !/https?%3A|https?:\/\//i.test(addHref), addHref);
  await page.goto(u(addHref.replace(/^.*\?/, '')));
  check('añadir captura: llega con el ASIN y el mercado', (await page.inputValue('input[name=url]')) === 'B0TESTE2E1' && (await page.inputValue('select[name=mercado]')) === 'amazon.com', await page.inputValue('input[name=url]'));
  await page.goto(productUrl);
  const capsBefore = await page.locator('.table tbody tr').count();
  await page.click('.label-fix a');
  await page.waitForURL(/r=captura/);
  await page.fill('input[name=precio]', '19,90');
  await page.fill('input[name=moneda]', 'USD');
  await page.click('button:has-text("Guardar corrección")');
  await page.waitForURL(/r=producto/);
  check('corregir captura: guarda el precio', (await page.textContent('.notice')).includes('Captura corregida') && (await page.textContent('.label-detail .label-fields')).includes('19,90 USD'));
  check('corregir captura: no crea capturas nuevas', (await page.locator('.table tbody tr').count()) === capsBefore, capsBefore + ' → ' + String(await page.locator('.table tbody tr').count()));
  const badObs = await page.request.get(u('r=captura&id=' + new URL(productUrl).searchParams.get('id') + '&obs=999999'));
  check('corregir captura inexistente: 404', badObs.status() === 404, String(badObs.status()));
  await page.screenshot({ path: path.join(SHOTS, 'escritorio-ficha.png'), fullPage: true });
  await page.goto(u('r=afiliacion'));
  await page.selectOption('select[name=marketplace]', 'amazon.com');
  await page.fill('input[name=tag]', 'mal tag');
  await page.click('button:has-text("Guardar identificador")');
  check('identificador con espacio rechazado', (await page.content()).includes('solo admite'));
  await page.selectOption('select[name=marketplace]', 'amazon.com');
  await page.fill('input[name=tag]', 'carlaprueba-20');
  await page.click('button:has-text("Guardar identificador")');
  await page.goto(productUrl);
  const link = await page.locator('.linkline a').first().getAttribute('href');
  check('enlace con ?tag= del usuario y sin el tag ajeno', link === 'https://www.amazon.com/dp/B0TESTE2E1?tag=carlaprueba-20', link);

  // 9. Comparar
  await page.goto(u('r=radar'));
  for (let i = 0; i < 10 && (await page.locator('.label .btn-save[aria-pressed=false]').count()) > 0; i++) {
    await page.locator('.label .btn-save[aria-pressed=false]').first().click();
    await page.waitForTimeout(300);
  }
  await page.waitForFunction(() => document.querySelectorAll('.label .btn-save[aria-pressed=false]').length === 0);
  await page.goto(u('r=comparar'));
  check('comparar muestra 2 reales sin mezclar demo', (await page.locator('.compare-table thead th').count()) === 3 && !(await page.content()).includes('Estás comparando datos reales con datos demo'));
  await page.screenshot({ path: path.join(SHOTS, 'escritorio-comparar.png'), fullPage: true });

  // 10. Publicación con imagen y perfil público
  const img = path.join(SHOTS, '..', 'foto-prueba.png');
  execSync(`php -r '$i=imagecreatetruecolor(400,300);imagefill($i,0,0,imagecolorallocate($i,168,119,74));imagepng($i,"${img}");'`);
  await page.goto(productUrl);
  await page.click('a:has-text("Crear publicación")');
  await page.waitForURL(/r=publicacion/);
  await page.fill('textarea[name=body]', 'Lo uso todos los días. Como afiliado de Amazon, gano comisión por compras que cumplen los requisitos.');
  await page.selectOption('select[name=status]', 'publicado');
  await page.check('input[name=show_on_profile]');
  await page.setInputFiles('input[name="imagenes[]"]', img);
  await page.click('button:has-text("Guardar")');
  await page.waitForSelector('.notice-ok');
  check('publicación guardada con imagen', (await page.locator('.media-grid img').count()) === 1);
  await page.screenshot({ path: path.join(SHOTS, 'escritorio-publicacion.png'), fullPage: true });
  await page.setInputFiles('input[name="imagenes[]"]', { name: 'falsa.png', mimeType: 'image/png', buffer: Buffer.from('<?php echo 1; ?>') });
  await page.click('button:has-text("Guardar")');
  check('archivo falso rechazado como imagen', (await page.content()).includes('Solo se aceptan imágenes'));
  await page.goto(u('r=mi_perfil'));
  await page.fill('textarea[name=bio]', 'Pruebo productos de cocina y te cuento cuáles valen la pena.');
  await page.check('input[name=public_enabled]');
  await page.click('button:has-text("Guardar perfil")');
  const slug = await page.inputValue('input[name=slug]');
  await page.goto(u('r=ayuda'));
  check('ayuda: abre desde el menú con el enlace de la página pública', (await page.textContent('h1')).includes('Ayuda') && (await page.locator('.rail a[aria-current=page]').textContent()).includes('Guía del radar') && (await page.locator('.help .copy[data-copy*="r=perfil&u=' + slug + '"]').count()) === 1);
  const railTitles = await page.locator('.rail-title').allTextContents();
  check('menú: ordenado por etapas (encontrar, elegir, recomendar)', ['1 · Encontrar', '2 · Elegir', '3 · Recomendar', 'Tu cuenta'].every((w, i) => (railTitles[i] || '').includes(w)));
  check('menú: cada sección dice para qué sirve', (await page.locator('.rail nav a').count()) === (await page.locator('.rail nav a .rail-desc').count()));
  check('menú: «Mi página pública» lleva a la página pública', (await page.locator('.rail a:has-text("Mi página pública")').getAttribute('href')).includes('r=perfil&u=' + slug));
  check('ayuda: el mapa del radar explica cada sección del menú', (await page.locator('#mapa dt').count()) >= 9 && (await page.locator('#mapa dd').count()) === (await page.locator('#mapa dt').count()));
  await page.goto(u('r=ayuda&lang=en-US'));
  check('ayuda en inglés: mapa del radar', (await page.textContent('#mapa h2')).includes('Radar map') && (await page.locator('.rail-title').first().textContent()).includes('Find products'));
  await page.goto(u('r=ayuda&lang=es-CO'));
  check('ayuda: afiliación lista tras guardar identificador', (await page.locator('#empezar .badge').first().textContent()).includes('Listo'));
  await page.screenshot({ path: path.join(SHOTS, 'escritorio-ayuda.png'), fullPage: false });
  const anon = await browser.newContext({ viewport: { width: 1366, height: 900 }, deviceScaleFactor: 2 });
  const pub = await anon.newPage();
  await pub.goto(u('r=perfil&u=' + slug));
  check('perfil público visible sin sesión', (await pub.textContent('h1')).includes('Carla Creadora'));
  check('perfil público: el aviso del dueño no lo ve el público', (await pub.locator('.owner-note').count()) === 0);
  await page.goto(u('r=perfil&u=' + slug));
  const ownerNote = (await page.locator('.owner-note').count()) ? await page.textContent('.owner-note') : '';
  check('perfil público: el dueño ve qué falta publicar', /sin publicación|borrador|Mostrar en mi perfil/.test(ownerNote), ownerNote.slice(0, 160));
  await page.screenshot({ path: path.join(SHOTS, 'escritorio-perfil-publico-dueno.png'), fullPage: true });
  check('perfil público: aviso de afiliado y enlace con tag', (await pub.content()).includes('gano una comisión') && (await pub.locator('a[href*="tag=carlaprueba-20"]').count()) === 1);
  check('perfil público sin precios ni estrellas', !(await pub.content()).match(/USD|de 5/));
  check('imagen de la publicación visible en público', (await pub.locator('.pub-img').count()) === 1);
  await pub.screenshot({ path: path.join(SHOTS, 'escritorio-perfil-publico.png'), fullPage: true });

  // 11. Seguridad: CSRF, otro usuario, intentos de entrada
  const csrfRes = await pub.request.post(u('r=guardar'), { form: { id: '1', accion: 'guardar' } });
  check('sin sesión no se puede guardar', csrfRes.url().includes('r=entrar') || csrfRes.status() === 401);
  const badCsrf = await page.request.post(u('r=guardar'), { form: { id: '1', accion: 'guardar', _csrf: 'falso' }, headers: { Accept: 'application/json' } });
  check('token CSRF falso rechazado (419)', badCsrf.status() === 419);
  await page.goto(u('r=invitaciones'));
  await page.fill('input[name=nota]', 'Segunda cuenta de prueba');
  await page.click('button:has-text("Crear código")');
  const code = (await page.textContent('.code-big code')).trim();
  const other = await anon.newPage();
  await other.goto(u('r=registro&codigo=' + code));
  await other.fill('input[name=name]', 'Otro Creador');
  await other.fill('input[name=email]', 'otro@example.com');
  await other.fill('input[name=password]', 'otra-clave-muy-larga');
  await other.fill('input[name=password2]', 'otra-clave-muy-larga');
  await other.click('button[type=submit]');
  await other.waitForURL(/r=panel/);
  check('registro con invitación', (await other.content()).includes('Tu radar está vacío'));
  const pid = new URL(productUrl).searchParams.get('id');
  const res = await other.goto(u('r=producto&id=' + pid));
  check('otro usuario no ve productos ajenos (404)', res.status() === 404);
  await other.goto(u('r=registro&codigo=' + code));
  await other.context().clearCookies();
  await other.goto(u('r=registro&codigo=' + code));
  await other.fill('input[name=name]', 'Tercero');
  await other.fill('input[name=email]', 'tercero@example.com');
  await other.fill('input[name=password]', 'otra-clave-muy-larga');
  await other.fill('input[name=password2]', 'otra-clave-muy-larga');
  await other.click('button[type=submit]');
  check('código de invitación usado no sirve dos veces', (await other.content()).includes('ya se usó'));
  for (let i = 0; i < 5; i++) {
    await other.goto(u('r=entrar'));
    await other.fill('input[name=email]', 'carla@example.com');
    await other.fill('input[name=password]', 'equivocada-' + i);
    await other.click('button[type=submit]');
  }
  await other.goto(u('r=entrar'));
  await other.fill('input[name=email]', 'carla@example.com');
  await other.fill('input[name=password]', 'una-clave-muy-larga');
  await other.click('button[type=submit]');
  check('tras 5 intentos fallidos se bloquea la entrada', (await other.content()).includes('Demasiados intentos'));

  // Recuperar la cuenta de administración con la clave de instalación
  const rec = await (await browser.newContext({ viewport: { width: 1366, height: 900 } })).newPage();
  const recFill = async (tok) => {
    await rec.goto(u('r=instalar'));
    const f = rec.locator('form:has(input[name=accion][value=recuperar])');
    await f.locator('input[name=token]').fill(tok);
    await f.locator('input[name=password]').fill('clave-recuperada-123');
    await f.locator('input[name=password2]').fill('clave-recuperada-123');
    await f.locator('button[type=submit]').click();
  };
  await recFill('clave-equivocada');
  check('recuperar: rechaza la clave equivocada', (await rec.content()).includes('no coincide'));
  await recFill(TOKEN);
  await rec.waitForURL(/r=panel/);
  check('recuperar: entra y muestra el correo de administración', (await rec.textContent('.notice')).includes('carla@example.com'));
  await rec.context().clearCookies();
  await rec.goto(u('r=entrar'));
  await rec.fill('input[name=email]', 'carla@example.com');
  await rec.fill('input[name=password]', 'clave-recuperada-123');
  await rec.click('form button[type=submit] >> nth=-1');
  await rec.waitForURL(/r=panel/);
  check('recuperar: la contraseña nueva sirve para entrar', rec.url().includes('r=panel'));
  const xss = await page.request.get(u('r=radar&q=%3Cscript%3Ealert(1)%3C/script%3E'));
  check('búsqueda escapa HTML', !(await xss.text()).includes('<script>alert(1)</script>'));
  for (const p of ['../app/bootstrap.php', '../config/config.php']) {
    const r = await page.request.get(BASE.replace('index.php', '') + p);
    check('no se sirve ' + p, r.status() >= 400 || !(await r.text()).includes('<?php'));
  }

  // 12. Celular
  const phone = await browser.newContext({ ...devices['iPhone 13'], locale: 'es-CO' });
  await phone.addCookies(await ctx.cookies());
  const m = await phone.newPage();
  m.on('pageerror', (e) => errors.push(e.message));
  await m.goto(u('r=panel'));
  check('celular: panel sin desborde', !(await m.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1)));
  await m.screenshot({ path: path.join(SHOTS, 'celular-panel.png'), fullPage: true });
  await m.goto(u('r=radar&datos=demo'));
  const overflow = await m.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
  check('celular: sin desbordes horizontales en el radar', !overflow);
  await m.screenshot({ path: path.join(SHOTS, 'celular-radar-demo.png') });
  await m.click('.menu-toggle');
  await m.waitForTimeout(300);
  check('celular: el menú abre', await m.locator('.rail.is-open').isVisible());
  await m.screenshot({ path: path.join(SHOTS, 'celular-menu.png') });
  await m.goto(productUrl);
  await m.screenshot({ path: path.join(SHOTS, 'celular-ficha.png'), fullPage: true });
  await m.goto(u('r=importar&modo=enlaces'));
  check('celular: campos a 16 px (sin zoom al escribir)', (await m.$eval('textarea', (t) => getComputedStyle(t).fontSize)) === '16px');
  await m.screenshot({ path: path.join(SHOTS, 'celular-importar.png'), fullPage: true });
  await m.goto(u('r=comparar'));
  check('celular: comparar sin desborde de página', !(await m.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1)));
  await m.screenshot({ path: path.join(SHOTS, 'celular-comparar.png'), fullPage: true });
  await m.goto(u('r=ayuda'));
  check('celular: ayuda sin desborde', !(await m.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1)));
  await m.screenshot({ path: path.join(SHOTS, 'celular-ayuda.png'), fullPage: false });
  const pm = await (await browser.newContext({ ...devices['iPhone 13'] })).newPage();
  await pm.goto(u('r=perfil&u=' + slug));
  await pm.screenshot({ path: path.join(SHOTS, 'celular-perfil-publico.png'), fullPage: true });

  // 13. Inglés (manual de imagen, sección 13)
  const ES_WORDS = /\b(Guardar|Guardados|Importar|Publicaciones|Comparar|Ayuda|Sin dato|Afiliación|Mi perfil|Salir|Borrador|Buscar|Filtrar|Mercado|Desarrollado por|Panel de control|Productos|Capturar|Un producto de|Últimas capturas)\b/;
  const leaks = async (pg) => {
    const txt = await pg.evaluate(() => {
      const c = document.body.cloneNode(true);
      // Los títulos, notas y fuentes de los productos se conservan como vinieron (no se traducen).
      c.querySelectorAll('.cell-product, .chart-pick, .chart-product, .card-sub, .toolbar-select select, .label-title, .label h2, .label h3, .cmp-title, .prod-title, h1.product-name, .source, .notes, td.note, .pub-text p, script').forEach((n) => n.remove());
      return c.innerText;
    });
    const m = txt.match(ES_WORDS);
    return m ? m[0] : '';
  };
  await page.goto(u('r=radar&datos=demo&orden=puesto&q=a'));
  await page.click('.lang-pop summary');
  await page.click('.lang-pop a[hreflang="en-US"]');
  await page.waitForLoadState('load');
  const enUrl = new URL(page.url());
  check('inglés: el selector conserva página y filtros', enUrl.searchParams.get('r') === 'radar' && enUrl.searchParams.get('datos') === 'demo' && enUrl.searchParams.get('q') === 'a', page.url());
  check('inglés: idioma declarado en la página', (await page.getAttribute('html', 'lang')) === 'en-US');
  check('inglés: el selector muestra el nombre, sin banderas', (await page.locator('.lang-pop .lang-current .lang-name').textContent()).trim() === 'English' && (await page.locator('.lang-switch img').count()) === 0);
  await page.goto(u('r=radar&datos=demo'));
  check('inglés: la preferencia queda guardada', (await page.getAttribute('html', 'lang')) === 'en-US');
  await page.screenshot({ path: path.join(SHOTS, 'en-escritorio-radar-demo.png'), fullPage: false });
  await page.goto(u('r=panel'));
  await page.screenshot({ path: path.join(SHOTS, 'en-escritorio-panel.png'), fullPage: false });
  for (const r of ['panel', 'radar', 'radar&datos=demo', 'importar', 'importar&modo=enlaces', 'importar&modo=hoja', 'importar&modo=csv', 'importar&modo=manual', 'comparar', 'publicaciones', 'publicacion', 'mi_perfil', 'afiliacion', 'invitaciones', 'ayuda']) {
    await page.goto(u('r=' + r));
    const leak = await leaks(page);
    check('inglés: sin textos en español en ' + r, leak === '', leak);
  }
  await page.goto(productUrl);
  check('inglés: sin textos en español en la ficha', (await leaks(page)) === '', await leaks(page));
  check('inglés: etiqueta OBSERVED en la ficha', /Observed/i.test(await page.content()));
  await page.screenshot({ path: path.join(SHOTS, 'en-escritorio-ficha.png'), fullPage: false });
  await page.goto(u('r=ayuda'));
  await page.screenshot({ path: path.join(SHOTS, 'en-escritorio-ayuda.png'), fullPage: false });
  const csvEn = await page.request.get(u('r=plantilla'));
  check('inglés: plantilla CSV con columnas en inglés', (await csvEn.text()).replace(/^\uFEFF/, '').startsWith('marketplace'), (await csvEn.text()).slice(0, 40));
  // Lo escrito y sin guardar sobrevive al cambio de idioma.
  await page.goto(u('r=publicacion'));
  await page.fill('textarea[name=body]', 'Texto sin guardar 123');
  await page.click('.lang-pop summary');
  await page.click('.lang-pop a[hreflang="es-CO"]');
  await page.waitForLoadState('load');
  check('cambiar de idioma conserva lo escrito', (await page.getAttribute('html', 'lang')) === 'es-CO' && (await page.inputValue('textarea[name=body]')) === 'Texto sin guardar 123');
  await page.goto(u('r=panel'));
  await page.screenshot({ path: path.join(SHOTS, 'escritorio-panel-final.png'), fullPage: false });
  await page.screenshot({ path: path.join(SHOTS, 'escritorio-panel-final-completo.png'), fullPage: true });
  await page.click('.lang-pop summary');
  await page.click('.lang-pop a[hreflang="en-US"]');
  await page.waitForLoadState('load');
  check('crédito de Revelco Digital en la app', (await page.locator('.rail a.credit[href="https://digital.revelco.com.co/"] img[alt="Revelco Digital"]').count()) === 1);

  // Página pública: una URL estable por idioma, hreflang y canónica.
  const pubEn = await anon.newPage();
  await pubEn.goto(u('r=perfil&u=' + slug + '&lang=en-US'));
  check('público en inglés: idioma, aviso y título', (await pubEn.getAttribute('html', 'lang')) === 'en-US' && (await pubEn.content()).includes('qualifying purchases') && !(await pubEn.title()).includes('Recomendaciones'));
  check('público en inglés: sin textos en español', (await leaks(pubEn)) === '', await leaks(pubEn));
  check('público: canónica de su idioma', ((await pubEn.getAttribute('link[rel=canonical]', 'href')) || '').includes('lang=en-US'));
  const alts = await pubEn.$$eval('link[rel=alternate][hreflang]', (ls) => ls.map((l) => l.hreflang + ' ' + l.href));
  check('público: hreflang es-CO, en-US y x-default', ['es-CO', 'en-US', 'x-default'].every((h) => alts.some((a) => a.startsWith(h + ' '))), alts.join(' | '));
  check('público: enlace visible a la versión en español', (await pubEn.locator('.pub-top .lang-switch a[hreflang="es-CO"]').count()) === 1);
  check('crédito de Revelco Digital en la página pública', (await pubEn.locator('.pub-foot a.credit').count()) === 1);
  await pubEn.screenshot({ path: path.join(SHOTS, 'en-escritorio-perfil-publico.png'), fullPage: true });
  await anon.addCookies([{ name: 'radar_lang', value: 'en-US', url: BASE }]);
  await pubEn.goto(u('r=perfil&u=' + slug));
  check('público: la URL sin idioma no cambia por la cookie', (await pubEn.getAttribute('html', 'lang')) === 'es-CO');
  const loginEn = await (await browser.newContext({ viewport: { width: 1366, height: 900 }, deviceScaleFactor: 2 })).newPage();
  await loginEn.goto(u('r=entrar&lang=en-US'));
  check('entrar en inglés con selector y crédito', (await loginEn.getAttribute('html', 'lang')) === 'en-US' && (await leaks(loginEn)) === '' && (await loginEn.locator('.plain-foot a.credit').count()) === 1);
  await loginEn.screenshot({ path: path.join(SHOTS, 'en-escritorio-entrar.png'), fullPage: false });

  // Celular en inglés: sin desbordes
  const phoneEn = await browser.newContext({ ...devices['iPhone 13'], locale: 'en-US' });
  await phoneEn.addCookies(await ctx.cookies());
  const me = await phoneEn.newPage();
  me.on('pageerror', (e) => errors.push(e.message));
  for (const [r, shot] of [['panel', 'en-celular-panel'], ['radar&datos=demo', 'en-celular-radar-demo'], ['importar&modo=enlaces', 'en-celular-importar'], ['publicaciones', ''], ['afiliacion', ''], ['mi_perfil', ''], ['ayuda', 'en-celular-ayuda']]) {
    await me.goto(u('r=' + r));
    check('celular en inglés sin desborde: ' + r, !(await me.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1)));
    if (shot) await me.screenshot({ path: path.join(SHOTS, shot + '.png'), fullPage: false });
  }
  await me.goto(u('r=radar'));
  await me.click('.menu-toggle');
  await me.waitForTimeout(300);
  await me.screenshot({ path: path.join(SHOTS, 'en-celular-menu.png') });
  const pmEn = await (await browser.newContext({ ...devices['iPhone 13'] })).newPage();
  await pmEn.goto(u('r=perfil&u=' + slug + '&lang=en-US'));
  check('celular: perfil público en inglés sin desborde', !(await pmEn.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1)));
  await pmEn.screenshot({ path: path.join(SHOTS, 'en-celular-perfil-publico.png'), fullPage: true });

  // 14. El código de barras se puede leer
  await page.goto(u('r=radar'));
  // Se copia el SVG tal como lo entrega el radar a una página limpia, a escala entera (la etiqueta lo recorta).
  const svgHtml = await page.locator('.label .barcode').first().evaluate((el) => el.outerHTML);
  const bcPath = path.join(SHOTS, '..', 'barcode-e2e.png');
  const bcPage = await (await browser.newContext()).newPage();
  await bcPage.setContent('<body style="margin:0;padding:30px;background:#fff">' + svgHtml + '<style>svg{fill:#000}</style></body>');
  await bcPage.locator('svg').evaluate((el) => { el.style.width = (el.viewBox.baseVal.width * 3) + 'px'; el.style.height = '90px'; });
  await bcPage.screenshot({ path: bcPath });
  let decoded = '';
  try { decoded = execSync(`zbarimg -q --raw "${bcPath}"`).toString().trim(); } catch (e) { decoded = 'no-leido'; }
  check('el código de barras se lee como el ASIN', decoded === 'B0TESTE2E1' || decoded === 'B0TESTE2E2', decoded);
  fs.unlinkSync(bcPath);
  fs.unlinkSync(img);

  check('sin errores de JavaScript', errors.length === 0, errors.join(' | '));
  await browser.close();
  console.log(`\n${count} pruebas, ${fails} fallas · capturas en ${SHOTS}`);
  process.exit(fails ? 1 : 0);
})().catch((e) => { console.error(e); process.exit(1); });
