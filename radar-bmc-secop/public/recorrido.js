/*
 * Radar BMC–SECOP · Modo presentación (recorrido guiado)
 * ------------------------------------------------------
 * Se enciende abriendo el Radar con ?recorrido=1 (por ejemplo https://radar.revelco.com.co/?recorrido=1).
 * Sin ese parámetro, y sin un recorrido en curso, este archivo no hace nada.
 *
 * Sigue el «Guion del recorrido de entrega» (30-dic-2026): en cada paso muestra qué decir,
 * resalta la parte de la pantalla y hace la acción (buscar, abrir, cambiar de pestaña…).
 * Se puede pausar, retroceder, avanzar, minimizar y salir. Teclas: → siguiente, ← anterior,
 * espacio pausa/sigue, M minimiza.
 *
 * Seguridad: el recorrido nunca guarda datos ni pide informes a Informa. Esos pasos los hace
 * el presentador a mano (el recorrido espera y lo indica).
 */
(function () {
  'use strict';
  var CLAVE = 'radarRecorrido.v1';
  var params = new URLSearchParams(location.search);
  var guardado = null;
  try { guardado = JSON.parse(localStorage.getItem(CLAVE) || 'null'); } catch (e) { guardado = null; }
  if (!params.has('recorrido') && !(guardado && guardado.activo)) return;

  var aqui = (location.pathname.split('/').pop() || 'index.php').toLowerCase();
  var sleep = function (ms) { return new Promise(function (r) { setTimeout(r, ms); }); };
  var $ = function (s) { return document.querySelector(s); };
  var $$ = function (s) { return Array.prototype.slice.call(document.querySelectorAll(s)); };

  /* ---------- Ayudas para los pasos ---------- */
  var turno = 0; // cambia en cada paso; una acción vieja se detiene sola
  function vivo(t) { if (t !== turno) throw new Error('paso-cambiado'); }

  async function esperar(t, prueba, ms) {
    var fin = Date.now() + (ms || 15000);
    while (Date.now() < fin) {
      vivo(t);
      var r = typeof prueba === 'string' ? $(prueba) : prueba();
      if (r) return r;
      await sleep(150);
    }
    return null;
  }
  function visible(el) { return el && el.offsetParent !== null; }
  async function tocar(t, sel) {
    var el = typeof sel === 'string' ? await esperar(t, sel) : sel;
    if (!el) return null;
    el.scrollIntoView({ block: 'center', behavior: 'smooth' });
    resaltar(el); await sleep(700); vivo(t);
    el.click(); await sleep(400);
    return el;
  }
  async function escribir(t, sel, texto) {
    var el = await esperar(t, sel); if (!el) return;
    el.scrollIntoView({ block: 'center', behavior: 'smooth' });
    resaltar(sel);
    el = $(sel); el.focus(); el.value = ''; el.dispatchEvent(new Event('input', { bubbles: true }));
    for (var i = 0; i < texto.length; i++) {
      await sleep(110); vivo(t);
      el = $(sel); if (!el) return;
      el.value = texto.slice(0, i + 1);
      el.dispatchEvent(new Event('input', { bubbles: true }));
    }
    await sleep(300);
  }
  async function elegir(t, sel, valor) {
    var el = await esperar(t, sel); if (!el) return;
    el.scrollIntoView({ block: 'center', behavior: 'smooth' });
    resaltar(el); await sleep(600); vivo(t);
    el.value = valor; el.dispatchEvent(new Event('change', { bubbles: true }));
    await sleep(300);
  }
  async function mostrar(t, sel) {
    var el = typeof sel === 'string' ? await esperar(t, sel, 8000) : sel;
    if (!el) return null;
    el.scrollIntoView({ block: 'center', behavior: 'smooth' });
    resaltar(typeof sel === 'string' ? sel : el);
    return el;
  }
  function porTexto(sel, re) { return $$(sel).filter(function (n) { return re.test(n.textContent || ''); })[0] || null; }

  /* Pasos del Radar (index.php) */
  async function abrirEjemplo(t) {
    var activa = $('.item.active');
    if (activa && /N\.º 564\b/.test(activa.textContent) && $('.ptabs')) return;
    await esperar(t, '.item', 20000);
    var s = $('#state'), i = $('#interest');
    if ((s && s.value) || (i && i.value)) {
      if (s) s.value = ''; if (i) i.value = '';
      if (s) s.dispatchEvent(new Event('change', { bubbles: true }));
      await sleep(400); await esperar(t, '.item', 20000);
    }
    await escribir(t, '#search', '564');
    var item = await esperar(t, function () { return porTexto('.item', /N\.º 564\b/) || $('.item'); });
    if (item) await tocar(t, item);
    await esperar(t, '.ptabs', 15000);
  }
  async function pestana(t, nombre) {
    await abrirEjemplo(t);
    var b = await esperar(t, '.ptabs button[data-tab="' + nombre + '"]');
    if (b && b.getAttribute('aria-selected') !== 'true') await tocar(t, b);
    await esperar(t, '#pbody > *', 15000);
  }
  async function empresas(t) {
    if ($('#backCompanies')) { await tocar(t, '#backCompanies'); }
    await pestana(t, 'empresas');
    await esperar(t, '.company', 20000);
  }
  async function abrirEmpresa(t, conNit) {
    await empresas(t);
    var f = $('#empFiltro');
    if (f && f.value) { await escribir(t, '#empFiltro', ''); }
    var fila = await esperar(t, function () {
      return $$('.company').filter(function (r) {
        var nit = (r.children[1] && r.children[1].textContent) || '';
        return conNit ? /\d{6,}/.test(nit) : /no disponible/i.test(nit);
      })[0];
    });
    if (fila) { await tocar(t, fila); await esperar(t, '#showProfile', 20000); }
  }

  /* ---------- El guion ---------- */
  var P1 = 'Parte 1 · Oportunidades · 6 min', P2 = 'Parte 2 · Ficha de la oportunidad · 8 min',
      P3 = 'Parte 3 · Empresas SECOP II · 8 min', P4 = 'Parte 4 · Informa Colombia · 7 min',
      P5 = 'Parte 5 · Administración · 5 min', P6 = 'Cierre · 6 min';

  var PASOS = [
    { parte: 'Bienvenida', pag: 'index.php', decir: 'Hoy les entrego el Radar BMC–SECOP, una iniciativa de Alejandro Acuña. El Radar encuentra oportunidades en la Bolsa Mercantil, muestra en qué va cada negociación y qué empresas ya le venden eso al Estado.',
      hacer: async function (t) { window.scrollTo({ top: 0, behavior: 'smooth' }); await mostrar(t, 'header'); } },
    { parte: P1, pag: 'index.php', decir: 'Arriba está el menú con las cuatro partes de la aplicación: Oportunidades, Piloto Informa, Tablero Informa y Configurar intereses.',
      hacer: async function (t) { await mostrar(t, '.mainnav'); } },
    { parte: P1, pag: 'index.php', decir: 'Al lado hay accesos directos a dos páginas de la BMC: el estado de las negociaciones y el portal de transparencia.',
      hacer: async function (t) { await mostrar(t, '.ext-links'); } },
    { parte: P1, pag: 'index.php', decir: 'Esta es la lista de oportunidades que publica la BMC; el contador dice cuántas hay. Los datos los recoge un robot automático en el servidor: nadie los carga a mano.',
      hacer: async function (t) { await esperar(t, '.item', 20000); await mostrar(t, '#listCard .cardhead'); } },
    { parte: P1, pag: 'index.php', decir: 'Cada tarjeta trae qué se compra, qué entidad compra, en qué etapa va la negociación (la etiqueta oscura), si nos interesa (la de color), el presupuesto, el número BMC y la fecha de apertura.',
      hacer: async function (t) { var it = await esperar(t, '.item', 20000); if (it) await mostrar(t, it); } },
    { parte: P1, pag: 'index.php', decir: 'Los colores del interés: verde es «Me interesa», gris «No me interesa» y amarillo «Pendiente de definir». Salen de la configuración de intereses, que veremos al final.',
      hacer: async function (t) { var b = await esperar(t, '.item .badge[class*="int-"]', 20000); if (b) await mostrar(t, b); } },
    { parte: P1, pag: 'index.php', decir: 'El buscador filtra mientras se escribe: por producto, entidad, número o categoría.',
      hacer: async function (t) { await escribir(t, '#search', 'vigilancia'); await sleep(1500); vivo(t); await escribir(t, '#search', ''); } },
    { parte: P1, pag: 'index.php', decir: 'El filtro de Estado BMC muestra cuántos procesos hay en cada estado. Con «Manifestación de interés» quedan los que todavía están abiertos para entrar.',
      hacer: async function (t) {
        var s = await esperar(t, '#state option:nth-child(2)', 20000); if (!s) return;
        var op = $$('#state option').filter(function (o) { return /manifestaci/i.test(o.textContent); })[0];
        if (op) await elegir(t, '#state', op.value);
        await sleep(900); await mostrar(t, '#listCard');
      } },
    { parte: P1, pag: 'index.php', decir: 'Si sumamos «Me interesa», queda la lista de trabajo del día: lo abierto que nos interesa.',
      hacer: async function (t) { await elegir(t, '#interest', 'interesa'); await sleep(900); await mostrar(t, '#listCard'); } },
    { parte: P1, pag: 'index.php', decir: 'Vuelvo los filtros a «Todos». El botón Actualizar trae de nuevo los datos del servidor, y al lado se ve la hora de la última actualización.',
      hacer: async function (t) {
        await elegir(t, '#interest', ''); await elegir(t, '#state', ''); await sleep(500);
        await mostrar(t, '#reload');
      } },

    { parte: P2, pag: 'index.php', decir: 'Abramos un ejemplo: la oportunidad 564, «Servicio de vigilancia» del ICBF, por unos 20.000 millones de pesos. La ventana de la derecha se queda quieta mientras recorro la lista; cada columna baja con su propia barra.',
      hacer: async function (t) { await abrirEjemplo(t); await mostrar(t, '#detailCard'); } },
    { parte: P2, pag: 'index.php', decir: 'Arriba, el resumen: entidad, presupuesto, número, fecha de apertura y etapa actual.',
      hacer: async function (t) { await abrirEjemplo(t); await mostrar(t, '.summary .facts'); } },
    { parte: P2, pag: 'index.php', decir: 'Esta línea es el ciclo de la BMC en siete pasos. En verde lo que ya pasó, en azul la etapa actual. Los Estudios de la Entidad son antecedentes: la negociación empieza con la Manifestación de Interés.',
      hacer: async function (t) { await abrirEjemplo(t); await mostrar(t, '.stepper'); } },
    { parte: P2, pag: 'index.php', decir: 'La pestaña Negociación abre primero: la cronología de etapas, con la etapa actual resaltada, su fecha, boletín y estado.',
      hacer: async function (t) { await pestana(t, 'negociacion'); await mostrar(t, '#pbody table'); } },
    { parte: P2, pag: 'index.php', decir: 'Más abajo, el seguimiento de la negociación: por cada operación, la fecha de entrega final, el avance, las adiciones y si hubo incumplimiento. Y los lotes que se negociaron. Este ejemplo ya tiene operaciones en seguimiento.',
      hacer: async function (t) { await pestana(t, 'negociacion'); var tb = $$('#pbody .tablewrap'); await mostrar(t, tb[1] || '#pbody'); } },
    { parte: P2, pag: 'index.php', decir: 'Documentos: el número de la pestaña dice cuántos hay. Arriba, los documentos clave: estudios previos, ficha técnica de bienes y ficha técnica de negociación.',
      hacer: async function (t) { await pestana(t, 'documentos'); await mostrar(t, $('.featured-docs') || '#pbody'); } },
    { parte: P2, pag: 'index.php', decir: 'Debajo, todos los documentos agrupados por etapa, del más reciente al más antiguo. «Descargar» abre el archivo oficial en la BMC.',
      hacer: async function (t) { await pestana(t, 'documentos'); await mostrar(t, $('.stagegroup') || '#pbody'); } },
    { parte: P2, pag: 'index.php', decir: 'Clasificación: la BMC trae su propia categoría; el Radar la traduce a nuestro catálogo comercial, dice si nos interesa y qué tan seguro está de la clasificación.',
      hacer: async function (t) { await pestana(t, 'ficha'); await mostrar(t, '#pbody .dl'); } },

    { parte: P3, pag: 'index.php', decir: 'Empresas SECOP II: el Radar toma la necesidad y busca en SECOP II los contratos ya adjudicados que se parecen. Arriba, cuántas empresas, procesos y adjudicaciones encontró.',
      hacer: async function (t) { await empresas(t); await mostrar(t, '#pbody .kpis'); } },
    { parte: P3, pag: 'index.php', decir: 'La tabla trae empresa, NIT, procesos, valor acumulado y última adjudicación, de mayor a menor actividad. Se ven de a 50, con «Ver más» al final.',
      hacer: async function (t) { await empresas(t); await mostrar(t, '#pbody .tablewrap'); } },
    { parte: P3, pag: 'index.php', decir: 'Con el filtro se encuentra rápido una empresa que ya conocemos.',
      hacer: async function (t) {
        await empresas(t);
        var fila = $$('.company').filter(function (r) { return /\d{6,}/.test((r.children[1] || {}).textContent || ''); })[0];
        var palabra = fila ? (fila.querySelector('strong').textContent.split(/\s+/).filter(function (w) { return w.length > 4; })[0] || 'sas') : 'sas';
        await escribir(t, '#empFiltro', palabra.toLowerCase()); await sleep(1500); vivo(t); await escribir(t, '#empFiltro', '');
      } },
    { parte: P3, pag: 'index.php', decir: 'Abro una empresa con NIT: su historial en SECOP II, con cada proceso, la entidad, la fecha, el valor y el enlace al proceso. Si un proceso trae varios valores, no se suman, para no inflar la cifra.',
      hacer: async function (t) { await abrirEmpresa(t, true); await mostrar(t, '#detailContent'); } },
    { parte: P3, pag: 'index.php', decir: 'En «Perfil empresarial» la empresa se vuelve un contacto nuestro: datos de contacto, Cámara de Comercio, estado de verificación y estado comercial. El Radar llena solo lo que encuentra en SECOP II.',
      hacer: async function (t) {
        if (!$('#showProfile')) await abrirEmpresa(t, true);
        if (!$('#companyProfileForm') && !$('#searchCompanyByName')) await tocar(t, '#showProfile');
        await mostrar(t, await esperar(t, '#companyProfileForm, #searchCompanyByName', 15000));
      } },
    { parte: P3, pag: 'index.php', decir: '«Guardar ficha» lo deja guardado en el Radar para todo el equipo. (Si quiere mostrarlo, escriba una observación de prueba y guarde usted; el recorrido no guarda nada.)',
      hacer: async function (t) { await mostrar(t, await esperar(t, '#saveProfile, #searchCompanyButton', 15000)); } },
    { parte: P3, pag: 'index.php', decir: 'Aquí abajo, el recuadro de Informa: si ya hay un informe guardado, sus datos se copian a los campos vacíos sin borrar lo que escribimos. Hoy no pedimos informes nuevos.',
      hacer: async function (t) { await mostrar(t, await esperar(t, '#informaBox', 8000) || '#detailContent'); } },
    { parte: P3, pag: 'index.php', decir: 'Una empresa sin NIT: el Radar la busca por razón social en el registro de proveedores y nos deja elegir la coincidencia correcta. Nunca asigna un NIT por su cuenta.',
      hacer: async function (t) {
        await abrirEmpresa(t, false); await tocar(t, '#showProfile');
        await mostrar(t, await esperar(t, '#searchCompanyByName, #companyProfileForm', 15000));
      } },
    { parte: P3, pag: 'index.php', decir: 'Estas empresas no participaron necesariamente en esta negociación: tienen antecedentes en contratos parecidos. Son candidatas a aliadas o competidoras.',
      hacer: async function (t) { await empresas(t); await mostrar(t, '#pbody .tablewrap'); } },

    { parte: P4, pag: 'piloto-informa.php', decir: 'El Radar ya está conectado con Informa Colombia. Con el usuario de pruebas, Informa solo deja consultar cinco empresas: Ecopetrol, Alpina, Informa, Éxito y Avianca.',
      hacer: async function (t) { await mostrar(t, await esperar(t, '#empresas .opcion', 10000) ? '#empresas' : 'main'); } },
    { parte: P4, pag: 'piloto-informa.php', decir: 'Hay tres informes, y cada uno trae más que el anterior: Abreviado, Comercial y Financiero. Elijo Ecopetrol y el Abreviado.',
      hacer: async function (t) {
        var e = await esperar(t, '#empresas input[type=radio]', 10000); if (e) { e.checked = true; }
        var ab = $('input[name=producto][value="IA-01"]'); if (ab) { ab.checked = true; }
        await mostrar(t, ab ? ab.closest('section,div') : 'main');
      } },
    { parte: P4, pag: 'piloto-informa.php', manual: 'Toque «Consultar en Informa». El recorrido sigue cuando aparezca el informe.', espera: '#resultado *',
      decir: 'Consulto en Informa. Fíjense en el tiempo de respuesta: menos de un segundo.',
      hacer: async function (t) { await mostrar(t, '#consultar'); } },
    { parte: P4, pag: 'piloto-informa.php', decir: 'El informe viene por secciones: riesgo, identificación, contacto, actividad, capital, estados financieros, indicadores, administradores, relaciones, referencias, procesos judiciales, matrícula y objeto social. Las cédulas de personas no se muestran.',
      hacer: async function (t) { await mostrar(t, $('#resultado') && $('#resultado').children.length ? '#resultado' : '#formPiloto'); } },
    { parte: P4, pag: 'piloto-informa.php', decir: 'Este aviso de «Ambiente de pruebas» lo exige Informa mientras no estemos en producción. En pruebas algunos nombres salen cambiados: son datos de prueba de Informa.',
      hacer: async function (t) { await mostrar(t, '#aviso'); } },
    { parte: P4, pag: 'tablero-informa.php', decir: 'El Tablero compara las cinco empresas con el informe financiero. Arriba, las cifras clave: empresas, nota promedio, riesgo alto o medio alto y procesos judiciales.',
      hacer: async function (t) { await esperar(t, '#contenido section.card', 20000); await mostrar(t, '#contenido'); window.scrollTo({ top: 0, behavior: 'smooth' }); } },
    { parte: P4, pag: 'tablero-informa.php', decir: 'Nota de riesgo de 0 a 100: más alto es menos riesgo, y el color es el nivel que asigna Informa. Al lado, los ingresos del último año.',
      hacer: async function (t) { var s = await esperar(t, '#gRiesgo', 20000); await mostrar(t, s ? s.closest('section') : '#contenido'); } },
    { parte: P4, pag: 'tablero-informa.php', decir: 'El semáforo financiero: liquidez, endeudamiento, margen, rentabilidad, procesos, listas y matrícula. Los cortes son una referencia general del Radar, no una calificación de Informa.',
      hacer: async function (t) { await esperar(t, '#contenido section.card', 20000); var s = porTexto('#contenido section.card', /Semáforo/); await mostrar(t, s || '#contenido'); } },
    { parte: P4, pag: 'tablero-informa.php', decir: 'Abajo, la evolución de cada empresa por año: activo, pasivo, patrimonio y utilidad. Tocando otra empresa cambia la gráfica.',
      hacer: async function (t) { var c = await esperar(t, '#detalle .chip:not([aria-pressed="true"])', 20000); if (c) await tocar(t, c); await mostrar(t, '#detalle'); } },
    { parte: P4, pag: 'tablero-informa.php', decir: 'El tablero reutiliza los informes guardados de los últimos 30 días, para no gastar consultas. Por eso hoy no tocamos «Volver a consultar en Informa».',
      hacer: async function (t) { await mostrar(t, '#refrescar'); } },

    { parte: P5, pag: 'categorias.php', manual: 'Escriba la clave sin mostrarla en pantalla y toque «Ingresar».', espera: function () { return visible($('#app')); },
      decir: 'Ahora la administración. Esta página pide clave: solo la persona responsable la tiene.',
      hacer: async function (t) { if (!visible($('#app'))) await mostrar(t, '#loginPanel'); } },
    { parte: P5, pag: 'categorias.php', decir: 'Este es el catálogo: cada categoría principal con sus subcategorías. Arriba, el resumen de cómo vamos.',
      hacer: async function (t) { await mostrar(t, await esperar(t, '#tree .group', 15000) || '#app'); } },
    { parte: P5, pag: 'categorias.php', decir: 'Cada categoría y subcategoría tiene su estado: Me interesa, No me interesa o Pendiente. Al cambiarlo se guarda solo, sin botón. Con la casilla, el estado se aplica a todas las subcategorías.',
      hacer: async function (t) {
        await esperar(t, '#tree .group', 15000);
        var b = $('#tree .group .toggleKids[aria-expanded="false"]'); if (b) await tocar(t, b);
        await mostrar(t, '#tree .group');
      } },
    { parte: P5, pag: 'categorias.php', decir: 'Con el buscador y el filtro «Pendiente» se encuentra rápido lo que falta por definir.',
      hacer: async function (t) { await elegir(t, '#filter', 'pendiente'); await sleep(1500); vivo(t); await elegir(t, '#filter', ''); await mostrar(t, '#search'); } },
    { parte: P5, pag: 'admin_unspsc.php', manual: 'Si pide clave, escriba la de categorías UNSPSC (es otra) y toque «Ingresar».', espera: '#searchForm',
      decir: 'UNSPSC es el código internacional de productos y servicios que usan la BMC y SECOP. Esta página no está en el menú y tiene su propia clave.',
      hacer: async function (t) { await mostrar(t, $('#searchForm') || 'form'); } },
    { parte: P5, pag: 'admin_unspsc.php', decir: 'Busco un producto, por ejemplo calzado, y con «Ver contenido» bajo de segmento a familia, clase y producto.',
      hacer: async function (t) {
        await escribir(t, '#q', 'calzado'); var f = $('#searchForm');
        if (f) { if (f.requestSubmit) f.requestSubmit(); else f.dispatchEvent(new Event('submit', { cancelable: true })); }
        await mostrar(t, await esperar(t, '#results [data-expand], #results tr, #results .item', 15000) || '#results');
      } },
    { parte: P5, pag: 'admin_unspsc.php', decir: '«Excluir» marca lo que no es de nuestro negocio. El robot revisa el código y sus grupos; si alguno está excluido, el proceso queda como «no de interés». No se borra nada y se puede deshacer.',
      hacer: async function (t) { await mostrar(t, await esperar(t, '#results [data-toggle]', 8000) || '#results'); } },

    { parte: P6, pag: 'index.php', manual: 'Si quiere, muestre el Radar en el celular: al tocar una oportunidad la página baja sola a la ficha.',
      decir: 'Todo funciona también en el celular: los filtros quedan uno debajo del otro y el botón «Volver a la lista» regresa.',
      hacer: async function (t) { window.scrollTo({ top: 0, behavior: 'smooth' }); await mostrar(t, '#listCard'); } },
    { parte: P6, pag: 'index.php', decir: 'En una frase: el Radar encuentra la oportunidad en la BMC, muestra en qué va la negociación y sus documentos, dice qué empresas ya le venden eso al Estado y permite guardarlas como contactos, con datos de Informa cuando haga falta.',
      hacer: async function (t) { await mostrar(t, 'header'); } },
    { parte: P6, pag: 'index.php', decir: 'Lo que viene: acceso con clave a todo el Radar, Informa en producción, avisos de cambios en los procesos y lectura automática de documentos. ¿Preguntas?',
      hacer: async function (t) { await mostrar(t, '.mainnav'); } }
  ];

  /* ---------- Estado ---------- */
  var st = guardado && guardado.activo ? guardado : { activo: true, i: 0, sonando: false, min: false, ensayoMs: 0 };
  st.activo = true;
  if (params.get('recorrido') === 'inicio') { st.i = 0; st.ensayoMs = 0; }
  var marcaReloj = Date.now();
  function guardar() {
    st.ensayoMs += Date.now() - marcaReloj; marcaReloj = Date.now();
    try { localStorage.setItem(CLAVE, JSON.stringify(st)); } catch (e) { /* sin almacenamiento: sigue en memoria */ }
  }

  /* ---------- Interfaz ---------- */
  var css = document.createElement('style');
  css.textContent =
    '#rec-anillo{position:fixed;z-index:2147483000;pointer-events:none;border:3px solid #1aa6a6;border-radius:12px;box-shadow:0 0 0 9999px rgba(16,35,63,.28),0 0 0 6px rgba(26,166,166,.35);transition:all .35s ease;display:none}' +
    '#rec-panel{position:fixed;z-index:2147483001;right:16px;bottom:16px;width:400px;max-width:calc(100vw - 32px);background:#fff;color:#172033;border-radius:16px;box-shadow:0 18px 50px rgba(16,35,63,.35);font-family:Inter,Segoe UI,Arial,sans-serif;overflow:hidden}' +
    '#rec-panel *{box-sizing:border-box}#rec-panel button{width:auto;min-width:0;height:auto;margin:0;box-shadow:none;text-transform:none;letter-spacing:normal;line-height:1.2;font-family:inherit;transform:none}' +
    '#rec-panel.izq{right:auto;left:16px}#rec-panel.arriba{bottom:auto;top:16px}' +
    '#rec-panel .rh{background:#10233f;color:#fff;padding:10px 14px;display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:12px}' +
    '#rec-panel .rh b{font-size:13px}#rec-panel .rh button{background:none;border:0;color:#d8e8f5;font-size:16px;cursor:pointer;padding:2px 6px}' +
    '#rec-panel .barra{height:4px;background:#dce4ef}#rec-panel .barra i{display:block;height:100%;background:#1aa6a6;width:0;transition:width .3s}' +
    '#rec-panel .cuerpo{padding:14px 16px 6px;max-height:45vh;overflow:auto}' +
    '#rec-panel .decir{font-size:17px;line-height:1.45;margin:0 0 10px}' +
    '#rec-panel .manual{background:#fff4df;color:#6b4e00;border-radius:9px;padding:9px 11px;font-size:13px;margin:0 0 10px}' +
    '#rec-panel .cuenta{height:3px;background:#eef2f7;margin:0 16px;border-radius:3px;overflow:hidden}#rec-panel .cuenta i{display:block;height:100%;background:#1769aa;width:0}' +
    '#rec-panel .botones{display:flex;gap:6px;padding:10px 12px 12px}' +
    '#rec-panel .botones button{flex:1;border:0;border-radius:9px;padding:10px 6px;font-weight:700;font-size:14px;cursor:pointer;background:#e9eef5;color:#10233f}' +
    '#rec-panel .botones button.pri{background:#1769aa;color:#fff}' +
    '#rec-panel .pie{display:flex;justify-content:space-between;padding:0 16px 10px;font-size:11px;color:#65738a}' +
    '#rec-panel .pie a{color:#65738a;cursor:pointer;text-decoration:underline}' +
    '#rec-mini{position:fixed;z-index:2147483001;right:16px;bottom:16px;background:#10233f;color:#fff;border:0;border-radius:22px;padding:10px 16px;font:700 13px Segoe UI,Arial,sans-serif;box-shadow:0 8px 24px rgba(16,35,63,.35);cursor:pointer;display:none}' +
    '@media(max-width:700px){#rec-panel{right:8px;left:8px;bottom:8px;width:auto;max-width:none}#rec-panel.izq{left:8px}#rec-panel .decir{font-size:15px}#rec-panel .cuerpo{max-height:32vh}}';
  document.head.appendChild(css);

  var anillo = document.createElement('div'); anillo.id = 'rec-anillo';
  var panel = document.createElement('div'); panel.id = 'rec-panel'; panel.setAttribute('role', 'dialog'); panel.setAttribute('aria-label', 'Recorrido guiado del Radar');
  panel.innerHTML =
    '<div class="rh"><div><b id="rec-parte"></b><div id="rec-num"></div></div><div><button id="rec-min" title="Minimizar (M)" aria-label="Minimizar">–</button><button id="rec-salir" title="Salir del recorrido" aria-label="Salir">✕</button></div></div>' +
    '<div class="barra"><i id="rec-avance"></i></div>' +
    '<div class="cuerpo"><p class="manual" id="rec-manual" hidden></p><p class="decir" id="rec-decir"></p></div>' +
    '<div class="cuenta"><i id="rec-cuenta"></i></div>' +
    '<div class="botones"><button id="rec-ant" title="Anterior (←)">← Anterior</button><button id="rec-play" class="pri" title="Pausar o seguir (espacio)"></button><button id="rec-sig" title="Siguiente (→)">Siguiente →</button></div>' +
    '<div class="pie"><span id="rec-reloj"></span><a id="rec-reini">Empezar de nuevo</a></div>';
  var mini = document.createElement('button'); mini.id = 'rec-mini';
  document.body.appendChild(anillo); document.body.appendChild(panel); document.body.appendChild(mini);

  var objetivo = null;
  // Se guarda el selector (no el elemento) para seguirlo aunque la página redibuje esa parte.
  function resaltar(sel) { objetivo = sel; }
  function seguirAnillo() {
    var el = typeof objetivo === 'string' ? $(objetivo) : objetivo;
    if (el && el.isConnected && visible(el) && !st.min) {
      var r = el.getBoundingClientRect();
      var pad = 6;
      anillo.style.display = 'block';
      anillo.style.left = (r.left - pad) + 'px'; anillo.style.top = (r.top - pad) + 'px';
      anillo.style.width = (r.width + pad * 2) + 'px'; anillo.style.height = Math.min(r.height + pad * 2, innerHeight) + 'px';
      // El panel busca una esquina donde no tape lo resaltado.
      if (innerWidth > 700) acomodarPanel(r);
    } else { anillo.style.display = 'none'; }
    requestAnimationFrame(seguirAnillo);
  }
  requestAnimationFrame(seguirAnillo);

  var esquinas = [['', ''], ['izq', ''], ['', 'arriba'], ['izq', 'arriba']];
  function acomodarPanel(r) {
    var w = panel.offsetWidth, h = panel.offsetHeight, m = 16;
    for (var k = 0; k < esquinas.length; k++) {
      var izq = esquinas[k][0], arriba = esquinas[k][1];
      var x0 = izq ? m : innerWidth - m - w, y0 = arriba ? m : innerHeight - m - h;
      var choca = !(r.right < x0 || r.left > x0 + w || r.bottom < y0 || r.top > y0 + h);
      if (!choca) { panel.classList.toggle('izq', !!izq); panel.classList.toggle('arriba', !!arriba); return; }
    }
    panel.classList.remove('izq'); panel.classList.remove('arriba');
  }
  function mmss(ms) { var s = Math.floor(ms / 1000); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); }
  setInterval(function () {
    var total = st.ensayoMs + (Date.now() - marcaReloj);
    $('#rec-reloj').textContent = 'Ensayo ' + mmss(total) + ' · meta 40:00';
  }, 1000);

  /* ---------- Motor ---------- */
  var cuentaFin = 0, cuentaDur = 0, esperando = false, timer = null;
  function duracion(p) { return Math.max(7000, Math.round(p.decir.length / 13 * 1000)); }

  function pintar() {
    var p = PASOS[st.i];
    $('#rec-parte').textContent = p.parte;
    $('#rec-num').textContent = 'Paso ' + (st.i + 1) + ' de ' + PASOS.length;
    $('#rec-avance').style.width = ((st.i + 1) / PASOS.length * 100) + '%';
    $('#rec-decir').textContent = '«' + p.decir + '»';
    var m = $('#rec-manual'); m.hidden = !p.manual; m.textContent = p.manual ? 'Usted: ' + p.manual : '';
    $('#rec-play').textContent = st.sonando ? '❚❚ Pausar' : '▶ Seguir solo';
    $('#rec-ant').disabled = st.i === 0;
    $('#rec-sig').textContent = st.i === PASOS.length - 1 ? 'Terminar ✓' : 'Siguiente →';
    panel.style.display = st.min ? 'none' : 'block';
    mini.style.display = st.min ? 'block' : 'none';
    mini.textContent = '▶ Recorrido ' + (st.i + 1) + '/' + PASOS.length;
  }

  async function irA(i) {
    clearTimeout(timer); esperando = false; cuentaFin = 0;
    st.i = Math.max(0, Math.min(PASOS.length - 1, i));
    guardar();
    var p = PASOS[st.i];
    if (p.pag !== aqui) { location.href = p.pag; return; }
    pintar();
    var t = ++turno;
    objetivo = null;
    try {
      await p.hacer(t);
      if (p.espera) {
        esperando = true; pintar();
        var listo = await esperar(t, p.espera, 30 * 60 * 1000);
        esperando = false;
        if (!listo) return;
        $('#rec-manual').hidden = true;
      }
    } catch (e) {
      if (e && e.message === 'paso-cambiado') return;
      console.warn('Recorrido: paso ' + (st.i + 1) + ' no se pudo hacer completo', e);
    }
    if (t !== turno) return;
    programar();
  }
  function programar() {
    clearTimeout(timer);
    if (!st.sonando || esperando) { cuentaFin = 0; return; }
    cuentaDur = duracion(PASOS[st.i]); cuentaFin = Date.now() + cuentaDur;
    timer = setTimeout(function () { if (st.i < PASOS.length - 1) irA(st.i + 1); else { st.sonando = false; pintar(); } }, cuentaDur);
  }
  (function animarCuenta() {
    var w = 0;
    if (cuentaFin && st.sonando) w = Math.min(100, (1 - (cuentaFin - Date.now()) / cuentaDur) * 100);
    $('#rec-cuenta').style.width = w + '%';
    requestAnimationFrame(animarCuenta);
  })();

  function siguiente() { if (st.i < PASOS.length - 1) irA(st.i + 1); else salir(true); }
  function anterior() { if (st.i > 0) irA(st.i - 1); }
  function alternar() { st.sonando = !st.sonando; guardar(); pintar(); programar(); }
  function minimizar(v) { st.min = v; guardar(); pintar(); }
  function salir(fin) {
    if (!fin && !confirm('¿Salir del recorrido? Se puede volver a empezar con ?recorrido=1')) return;
    clearTimeout(timer); turno++;
    try { localStorage.removeItem(CLAVE); } catch (e) { /* nada */ }
    panel.remove(); anillo.remove(); mini.remove();
    if (params.has('recorrido')) { params.delete('recorrido'); history.replaceState(null, '', location.pathname + (params.toString() ? '?' + params : '')); }
    if (fin) alert('Recorrido terminado. Tiempo de ensayo: ' + mmss(st.ensayoMs + (Date.now() - marcaReloj)) + '.');
  }

  $('#rec-sig').onclick = siguiente;
  $('#rec-ant').onclick = anterior;
  $('#rec-play').onclick = alternar;
  $('#rec-min').onclick = function () { minimizar(true); };
  mini.onclick = function () { minimizar(false); };
  $('#rec-salir').onclick = function () { salir(false); };
  $('#rec-reini').onclick = function () { if (confirm('¿Empezar el recorrido desde el primer paso?')) { st.ensayoMs = 0; marcaReloj = Date.now(); irA(0); } };
  document.addEventListener('keydown', function (e) {
    var tag = (document.activeElement && document.activeElement.tagName) || '';
    if (/INPUT|TEXTAREA|SELECT/.test(tag) || e.ctrlKey || e.metaKey || e.altKey) return;
    if (e.key === 'ArrowRight') { e.preventDefault(); siguiente(); }
    else if (e.key === 'ArrowLeft') { e.preventDefault(); anterior(); }
    else if (e.key === ' ') { e.preventDefault(); alternar(); }
    else if (e.key === 'm' || e.key === 'M') { minimizar(!st.min); }
  });
  window.addEventListener('beforeunload', guardar);

  pintar();
  // Si la página no es la del paso guardado (por ejemplo, se tocó el menú), el recorrido sigue desde esta página.
  if (PASOS[st.i].pag !== aqui) {
    var j = PASOS.findIndex(function (p) { return p.pag === aqui; });
    if (j >= 0) st.i = j;
  }
  irA(st.i);
})();
