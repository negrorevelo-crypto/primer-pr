(() => {
  "use strict";
  // Réplica de la subasta descendente de la rueda.
  // Pantalla construida en HTML real (tablas, textos y controles), con la distribución de la página de muestra.
  // Secuencia: pre-apertura → apertura → aparece "Lanzar Oferta" → Colocación (precio + captcha + Lanzar) →
  // Atención (Aceptar) → calce o superado por otro operador.
  const cfg = JSON.parse(document.getElementById("cfg").textContent);
  const $ = (s, r = document) => r.querySelector(s);
  const escena = $("#escena"), centro = $("#centro"), tarjeta = $("#tarjeta"), juego = $("#juego");
  const banda = $("#banda"), rellenoB = banda.querySelector(".banda-relleno"), reloj = $("#reloj");
  const LIMITE_MS = 60000;
  // Tiempo propio (sin la plataforma) del operador simulado
  const DIFICULTAD = { normal: { t: "Normal", media: 2700, desv: 600 }, exigente: { t: "Exigente", media: 2000, desv: 450 }, experto: { t: "Experto", media: 1500, desv: 300 } };
  let dificultad = "normal";
  try { const d = localStorage.getItem("rp-dificultad"); if (DIFICULTAD[d]) dificultad = d; } catch (e) {}

  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const rnd = (a, b) => a + Math.random() * (b - a);
  const normal = (m, d) => { let u = 0, v = 0; while (!u) u = Math.random(); while (!v) v = Math.random(); return m + d * Math.sqrt(-2 * Math.log(u)) * Math.cos(2 * Math.PI * v); };
  // Triangular: casi siempre cerca del valor típico, a veces más rápido o más lento
  const tri = ([a, c, b]) => { const u = Math.random(), f = (c - a) / (b - a); return Math.round(u < f ? a + Math.sqrt(u * (b - a) * (c - a)) : b - Math.sqrt((1 - u) * (b - a) * (b - c))); };
  const fmtS = (ms) => (ms / 1000).toFixed(3).replace(".", ",") + " s";
  const fmtCorto = (ms) => String(Math.round(ms / 10) / 100).replace(".", ",");
  const fmtCOP = (n) => "$ " + Math.round(n).toLocaleString("es-CO");
  const hora = (d) => d.toLocaleTimeString("en-US", { hour: "numeric", minute: "2-digit", second: "2-digit" });
  const fecha = (d) => `${d.getMonth() + 1}/${d.getDate()}/${String(d.getFullYear()).slice(2)}, ${hora(d)}`;
  const dia = (d) => `${String(d.getDate()).padStart(2, "0")}/${String(d.getMonth() + 1).padStart(2, "0")}/${d.getFullYear()}`;
  const hms = (ms) => { const s = Math.max(0, Math.ceil(ms / 1000)); return [Math.floor(s / 3600), Math.floor(s / 60) % 60, s % 60].map((x) => String(x).padStart(2, "0")).join(":"); };

  // ---------- Sonidos de la rueda ----------
  // Sintetizados con el navegador, con los tonos y tiempos medidos en el audio de la grabación
  let sonidoOn = true;
  try { sonidoOn = localStorage.getItem("rp-sonido") !== "no"; } catch (e) {}
  let actx = null;
  const audio = () => { if (!actx) { try { actx = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) { actx = null; } } if (actx && actx.state === "suspended") actx.resume(); return actx; };
  function tono(f, t0, dur, { tipo = "sine", vol = 0.22, armonico = 0 } = {}) {
    const c = audio(); if (!c || !sonidoOn) return;
    const t = c.currentTime + t0;
    const g = c.createGain(); g.connect(c.destination);
    g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(vol, t + 0.006); g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    [[f, 1], ...(armonico ? [[f * 2, armonico]] : [])].forEach(([fr, a]) => {
      const o = c.createOscillator(), ga = c.createGain();
      o.type = tipo; o.frequency.setValueAtTime(fr, t); ga.gain.value = a;
      o.connect(ga).connect(g); o.start(t); o.stop(t + dur + 0.02);
    });
  }
  const sonar = {
    colocacion: () => { tono(2093, 0, 0.07); tono(2637, 0.25, 0.22); },
    atencion: () => { tono(1690, 0, 0.07, { vol: 0.2 }); tono(1110, 0.1, 0.1, { vol: 0.2 }); },
    otro: () => [[370, 0, 0.5], [277, 0.5, 0.3], [466, 0.7, 0.12], [277, 0.82, 0.18], [370, 1.0, 0.12], [554, 1.1, 0.4]]
      .forEach(([f, t0, d]) => tono(f, t0, d, { tipo: "triangle", vol: 0.3, armonico: 0.35 })),
  };

  // ---------- Tiempos de la plataforma ----------
  let T = Object.assign({}, cfg.tiempos);
  let mis = cfg.misTiempos || { perfil: "oficial", tiempos: cfg.oficiales };

  const W = 1920, H = 1020;
  const fmtUS = (n) => "$ " + Math.round(n).toLocaleString("en-US");
  // ---------- Construcción de la pantalla ----------
  const num = Math.floor(rnd(20000, 29999)), ident = Math.floor(rnd(400000000, 499999999)), idProd = Math.floor(rnd(77000000, 77999999));
  const PRECIO_BASE = 500000000;
  function pantalla() {
    const cols = (arr, y) => arr.map(([t, x]) => `<span class="abs" style="left:${x}px;top:${y}px">${t}</span>`).join("");
    const campo = (l, v, x, id = "") => `<div class="abs rp-campo" style="left:${x}px;top:479px"><b>${l}</b><span${id ? ` id="${id}"` : ""}>${v}</span></div>`;
    return `<div class="rp" id="rp">
      <div class="abs rp-nav"></div>
      <div class="abs rp-pestanas"></div>
      <div class="abs rp-pestana"><i></i>Rueda de entrenamiento</div>
      <div class="abs rp-url">entrenamiento.revelco.com.co/simulador/subasta</div>
      <div class="abs rp-marcadores">Simulación de entrenamiento · no es la plataforma real</div>
      <div class="abs rp-cab"></div>
      <div class="abs rp-logo">SIM</div>
      <div class="abs rp-reloj" id="rpReloj">--:--:-- --</div>
      <div class="abs rp-usuario"><span class="av"></span>${esc(cfg.nombreCorto)} <span>⌄</span></div>
      <div class="abs rp-con">Conectado</div>
      <div class="abs rp-lado"></div><div class="abs rp-lado-raya"></div><div class="abs rp-lado-act"></div>
      <div class="abs rp-tabs">
        <span class="abs rp-tab sel" style="left:0">SUBASTAS ABIERTAS ×</span>
        <span class="abs rp-tab gris" style="left:212px">HISTÓRICO SUBASTAS ×</span>
        <span class="abs rp-tab" style="left:936px">ADJUDICACIÓN ×</span>
      </div>
      <div class="abs rp-filtros">
        ${cols([["Id", 8], ["Fecha Inicio", 201], ["Fecha Fin", 395], ["Seleccione una Rueda *", 589]], 9)}
        <span class="abs" style="left:589px;top:33px;font-size:19px">Todas ▾</span>
        <span class="abs" style="left:783px;top:38px;width:24px;height:24px;border:2px solid #c9ced6;border-radius:2px"></span>
        <span class="abs" style="left:817px;top:39px;font-size:19px">Habilitado</span>
        <div class="abs rp-linea" style="left:8px;top:64px;width:160px"></div><div class="abs rp-linea" style="left:201px;top:64px;width:160px"></div><div class="abs rp-linea" style="left:395px;top:64px;width:160px"></div><div class="abs rp-linea" style="left:589px;top:64px;width:160px"></div>
        <div class="abs rp-scroll" style="left:2px;top:92px;width:696px"></div>
        ${cols([["Id", 12], ["Entrar", 137], ["Nombre", 237], ["Fecha Inicio", 390], ["Hora Inicio ↑", 518], ["Rueda", 652]], 133)}
      </div>
      <div class="abs rp-adj">${cols([["Código de Bolsa", 14], ["Subasta", 176], ["Subyacente", 282], ["Operador", 412], ["Código de Operador", 529], ["Precio", 720], ["Cantidad", 814]], 24)}
        <div class="abs rp-scroll" style="left:3px;top:156px;width:825px;height:12px;background:#264c6b"></div></div>
      <div class="abs rp-sub-tab">SUBASTA ×</div>
      <div class="abs rp-banda"></div>
      ${campo("Número de Subasta", num, 226)}${campo("Identificador de Subasta", ident, 486)}${campo("Descripción", "VIGILANCIA-4", 747)}${campo("Metodología", "Descendente", 1008)}${campo("Fecha Inicio", "", 1268, "rpIni")}${campo("Fecha Fin", "", 1529, "rpFin")}
      <div class="abs rp-prod-cab">Productos</div>
      <div class="abs rp-col-cab">${cols([["Id", 16], ["Precio Base", 126], ["Oferta", 282], ["Postura", 683], ["Subyacente", 932], ["Posici...", 1127], ["Temporizador", 1211]], 10)}</div>
      <div class="abs rp-fila" id="rpFila">
        <span class="abs rp-c" style="left:16px">${idProd}</span>
        <span class="abs rp-c rp-pb" id="rpPB">${PRECIO_BASE.toLocaleString("en-US")}</span>
        <span class="abs rp-c rp-of">Precio</span>
        <span class="abs rp-c rp-roj"></span>
        <span class="abs rp-ofertar">OFERTAR <em>$</em></span>
        <span class="abs rp-ico-mas">+</span><span class="abs rp-ico-bote"></span>
        <span id="rpPostura"></span>
        <span class="abs rp-c rp-subya">VIGILANCIA</span>
        <span class="abs rp-c rp-pos" id="rpPos"></span>
        <span class="abs rp-c rp-temp" id="rpTemp"></span>
      </div>
      <div class="abs rp-scroll" style="left:84px;top:955px;width:1222px;height:12px;background:#264c6b"></div>
      <div class="abs rp-pie"></div>
      <div class="abs rp-chat"></div>
      <div class="abs rp-toast" id="rpToast"><span class="ti">i</span><span id="rpToastTxt"></span><span class="tx">X</span></div>
      <div id="rpCapa"></div>
      <div class="abs rp-anticipo" id="rpAnticipo">Anticipado: espere a que aparezca Lanzar Oferta</div>
    </div>`;
  }

  function ajustar() {
    const rp = $("#rp");
    if (!rp) return;
    const r = escena.getBoundingClientRect();
    const k = Math.min(r.width / W, r.height / H);
    // Pegado arriba, como un navegador maximizado; centrado horizontalmente
    rp.style.transform = `translate(${(r.width - W * k) / 2}px, 0) scale(${k})`;
  }
  window.addEventListener("resize", ajustar);
  document.addEventListener("fullscreenchange", ajustar);

  // ---------- Avisos ----------
  let toastT = 0;
  function aviso(tipo, txt, ms = 5000) {
    const t = $("#rpToast");
    t.className = "abs rp-toast ver " + tipo;
    $(".ti", t).textContent = tipo === "error" ? "!" : "i";
    $("#rpToastTxt").textContent = txt;
    clearTimeout(toastT);
    toastT = setTimeout(() => t.classList.remove("ver"), ms);
  }

  // ---------- Estado ----------
  let fase = "listo", tIni = 0, demora = 0, apertura = null, tApert = 0, tBoton = 0, rivalHumano = 0, rivalTotal = 0, rivalHecho = false;
  let marcas = {}, demoras = {}, errores = 0, timers = [], rafId = 0, valor = PRECIO_BASE, token = cfg.token, esperando = false;
  const eventos = [];
  const programar = (fn, ms) => { const id = setTimeout(fn, ms); timers.push(id); return id; };
  const limpiar = () => { timers.forEach(clearTimeout); timers = []; cancelAnimationFrame(rafId); };
  const ahoraSim = () => new Date(apertura.getTime() - demora + (performance.now() - tIni));
  const fila = () => $("#rpFila");

  function ponerBanda(f) {
    banda.dataset.fase = f;
    banda.querySelectorAll(".banda-fases li").forEach((li) => li.toggleAttribute("aria-current", li.dataset.f === f));
    rellenoB.style.setProperty("--avance", f === "pre" ? 0 : 1);
  }

  function tic() {
    $("#rpReloj").textContent = hora(ahoraSim());
    if (fase === "pre") $("#rpTemp").textContent = `Siguiente Ronda # 1 de 1 (${fecha(apertura)})`;
    else if (fase === "abierta") $("#rpTemp").textContent = `Ronda # 1 de 1 ( ${hms(180000 - (performance.now() - tApert))})`;
    rafId = requestAnimationFrame(tic);
  }

  function montar() {
    const viejo = $("#rp"); if (viejo) viejo.remove();
    escena.insertAdjacentHTML("afterbegin", pantalla());
    ajustar();
  }

  async function iniciar() {
    audio();
    try { if (!document.fullscreenElement) await document.documentElement.requestFullscreen(); } catch (e) { /* sigue en la ventana */ }
    limpiar();
    juego.classList.remove("en-pausa");
    centro.hidden = true;
    montar();
    esperando = false; errores = 0; marcas = {}; rivalHecho = false; valor = PRECIO_BASE; eventos.length = 0;
    // Demoras de la plataforma para esta partida, sorteadas desde ya para que el otro operador enfrente las mismas
    demoras = { boton: tri(T.boton_tras_apertura), colocacion: tri(T.ventana_colocacion), carga: tri(T.captcha_carga || [0, 400, 1500]), captcha: tri(T.captcha), atencion: tri(T.ventana_atencion) };
    // La apertura cae en un minuto exacto del reloj simulado, como en la rueda
    demora = Math.round(rnd(6000, 15000));
    const base = new Date(Date.now() + demora + 60000);
    base.setSeconds(0, 0);
    apertura = base;
    $("#rpIni").textContent = fecha(apertura);
    $("#rpFin").textContent = fecha(new Date(apertura.getTime() + 180000));
    tIni = performance.now();
    fase = "pre";
    ponerBanda("pre");
    reloj.textContent = "0,000 s";
    rafId = requestAnimationFrame(tic);
    programar(abrir, demora);
  }

  function abrir() {
    fase = "abierta";
    tApert = performance.now();
    ponerBanda("abierta");
    fila().className = "abs rp-fila naranja";
    $("#rpPos").textContent = "0";
    aviso("info", `SUBASTA CON ID ${ident} INICIADA`);
    programar(() => {
      tBoton = performance.now();
      $("#rpPostura").innerHTML = `<button class="abs rp-lanzar" id="rpLanzar" type="button">Lanzar Oferta</button>`;
      programar(() => { if (fase === "abierta" && !rivalHecho) fila().className = "abs rp-fila verdosa"; }, 700);
      programar(() => { if (fase === "abierta") fila().className = "abs rp-fila azul"; }, 1300);
      $("#rpLanzar").addEventListener("click", (e) => abrirColocacion(e.timeStamp || performance.now()));
      const d = DIFICULTAD[dificultad];
      rivalHumano = Math.round(Math.min(7000, Math.max(900, normal(d.media, d.desv))));
      rivalTotal = rivalHumano + demoras.colocacion + demoras.carga + demoras.captcha + demoras.atencion;
      programar(rival, rivalTotal);
    }, demoras.boton);
    programar(() => terminar("agotada"), LIMITE_MS);
  }

  function rival() {
    if (fase !== "abierta" || marcas.aceptar) return;
    rivalHecho = true;
    eventos.push(["rival", rivalTotal]);
    fila().className = "abs rp-fila naranja";
    aviso("otro", "Otro Operador - Ha realizado una oferta.");
    sonar.otro();
    programar(() => { if (fase === "abierta") fila().className = "abs rp-fila azul"; }, 600);
  }

  const desdeBoton = (t) => Math.round(t - tBoton);

  function abrirColocacion(t) {
    if (fase !== "abierta" || $("#rpColoc") || esperando) return;
    if (marcas.lanzar === undefined) marcas.lanzar = desdeBoton(t);
    eventos.push(["lanzar_oferta", desdeBoton(t)]);
    esperando = true;
    programar(() => { esperando = false; if (fase === "abierta") mostrarColocacion(); }, demoras.colocacion);
  }

  function mostrarColocacion() {
    sonar.colocacion();
    $("#rpCapa").innerHTML = `<div class="abs rp-velo"></div>
      <div class="abs rp-modal rp-coloc entra" id="rpColoc" role="dialog" aria-label="Colocación">
        <h3>Colocación</h3><h4>Mercados Fisicos</h4>
        <span class="abs rp-pblbl">Precio Base</span>
        <input class="abs rp-pbin" id="rpValor" type="text" inputmode="numeric" autocomplete="off" value="${fmtUS(valor)}">
        <div class="abs rp-cap cargando" id="rpCap" role="checkbox" aria-checked="false" tabindex="0">
          <span class="abs rp-cap-caja"></span><span class="abs rp-cap-txt">Soy humano</span>
          <span class="abs rp-cap-marca"><i></i>Captcha<br>simulado</span>
        </div>
        <button class="abs rp-btn rp-blanzar" id="rpBLanzar" type="button" disabled>Lanzar</button>
      </div>`;
    const inp = $("#rpValor");
    inp.addEventListener("input", () => { const n = parseInt(inp.value.replace(/\D/g, ""), 10) || 0; valor = n; inp.value = n ? fmtUS(n) : ""; });
    const cap = $("#rpCap");
    // La casilla del captcha aparece un momento después de abrir la ventana
    programar(() => cap.classList.remove("cargando"), demoras.carga);
    const verificar = (e) => {
      if (cap.classList.contains("cargando") || cap.classList.contains("girando") || cap.classList.contains("ok")) return;
      marcas.captcha_clic = desdeBoton(e.timeStamp || performance.now());
      cap.classList.add("girando");
      programar(() => {
        cap.classList.remove("girando"); cap.classList.add("ok"); cap.setAttribute("aria-checked", "true");
        marcas.captcha_ok = desdeBoton(performance.now());
        const b = $("#rpBLanzar"); b.disabled = false; b.focus({ preventScroll: true });
      }, demoras.captcha);
    };
    cap.addEventListener("click", verificar);
    cap.addEventListener("keydown", (e) => { if (e.key === " " || e.key === "Enter") { e.preventDefault(); verificar(e); } });
    $("#rpBLanzar").addEventListener("click", (e) => {
      if (esperando) return;
      if (valor < 1) { errores++; eventos.push(["valor_invalido", desdeBoton(performance.now())]); inp.focus(); return; }
      marcas.colocar = desdeBoton(e.timeStamp || performance.now());
      $("#rpCapa").innerHTML = "";
      esperando = true;
      programar(() => { esperando = false; if (fase === "abierta") atencion(); }, demoras.atencion);
    });
  }

  function atencion() {
    sonar.atencion();
    $("#rpCapa").innerHTML = `<div class="abs rp-velo"></div>
      <div class="abs rp-modal rp-aten entra" id="rpAten" role="alertdialog" aria-label="Atención">
        <button class="abs rp-aten-x" id="rpX" type="button" aria-label="Cerrar">x</button>
        <h3>Atención</h3><p>¿Está de acuerdo con el lanzamiento de la oferta?</p>
        <button class="abs rp-btn rp-bacep" id="rpAceptar" type="button">Aceptar</button>
        <button class="abs rp-btn rp-bcanc" id="rpCancelar" type="button">Cancelar</button>
      </div>`;
    if (!rivalHecho) {
      aviso("info", "Se realizó el calce del producto");
      // Como en la plataforma: la fila se pone naranja y el precio base pasa a verde en ≈1 s
      fila().className = "abs rp-fila naranja";
      programar(() => { if (fase === "abierta") $("#rpPB").classList.add("verde"); }, 500);
    }
    $("#rpAceptar").focus({ preventScroll: true });
    $("#rpAceptar").addEventListener("click", (e) => { marcas.aceptar = desdeBoton(e.timeStamp || performance.now()); terminar("lanzada"); });
    $("#rpCancelar").addEventListener("click", () => terminar("cancelada"));
    $("#rpX").addEventListener("click", () => { errores++; eventos.push(["cerro_confirmacion", desdeBoton(performance.now())]); $("#rpCapa").innerHTML = ""; });
  }

  async function terminar(resultado) {
    if (fase !== "abierta") return;
    fase = "cierre";
    limpiar();
    $("#rpCapa").innerHTML = "";
    const total = resultado === "lanzada" ? marcas.aceptar : null;
    const espera = demoras.colocacion + demoras.carga + demoras.captcha + demoras.atencion;
    const propio = total !== null ? total - espera : null;
    const gano = resultado === "lanzada" && !rivalHecho && total < rivalTotal;
    if (resultado === "lanzada") {
      if (gano) { $("#rpPB").classList.add("verde"); fila().className = "abs rp-fila azul"; }
      else { $("#rpPB").classList.remove("verde"); fila().className = "abs rp-fila azul"; aviso("error", "Algo salió mal al lanzar la postura."); }
    }
    ponerBanda("cierre");
    reloj.textContent = propio !== null ? fmtS(propio) : "—";
    const datos = {
      token, resultado, errores, escenario: cfg.escenario,
      tiempo_reaccion_ms: marcas.lanzar ?? null,
      tiempo_total_ms: total,
      valor_inicial: PRECIO_BASE,
      valor_lanzado: resultado === "lanzada" ? valor : null,
      detalle: { gano, rival_ms: rivalTotal, rival_propio_ms: rivalHumano, dificultad, marcas, demoras, perfil_tiempos: mis.perfil, eventos, pantalla: { w: innerWidth, h: innerHeight, dpr: devicePixelRatio } },
    };
    let resp = null, fallo = "";
    try {
      const r = await fetch(cfg.guardar, { method: "POST", headers: { "Content-Type": "application/json", "X-CSRF": cfg.csrf }, body: JSON.stringify(datos) });
      resp = await r.json();
      if (!resp.ok) fallo = resp.error || "No se pudo guardar.";
      if (resp.token) token = resp.token;
    } catch (e) { fallo = "Sin conexión: esta partida no se guardó."; }
    setTimeout(() => resultadoCard(resultado, total, propio, gano, resp, fallo), 1400);
  }

  const rombo = '<svg class="ico rombo" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5 21.5 12 12 21.5 2.5 12Z" fill="currentColor"/></svg>';
  function resultadoCard(resultado, total, propio, gano, resp, fallo) {
    juego.classList.add("en-pausa");
    ajustar();
    const rec = resultado === "lanzada" && resp && resp.es_record;
    let titulo, linea = "";
    if (resultado === "lanzada") {
      titulo = gano ? (rec ? "Calce logrado · nuevo récord" : "Calce logrado") : "Otro operador calzó primero";
      linea = gano ? `Le ganó al otro operador por ${fmtS(rivalHumano - propio)}.` : `El otro operador tardó ${fmtS(rivalHumano)} propios; usted, ${fmtS(propio)}.`;
    } else {
      titulo = resultado === "cancelada" ? "Oferta cancelada" : "Se agotó el tiempo";
    }
    let comparar = "";
    if (resultado === "lanzada" && resp && resp.ok) {
      if (rec && resp.mejor_anterior) comparar = `<span class="record">${rombo}Mejoró ${fmtS(resp.mejor_anterior - propio)} su marca anterior</span>`;
      else if (rec) comparar = `<span class="record">${rombo}Primera marca registrada</span>`;
      else if (resp.mejor) comparar = `<span class="tenue">Su récord: ${fmtS(resp.mejor)}</span>`;
    }
    const m = marcas, d = demoras;
    const tramo = (v) => (Number.isFinite(v) ? fmtS(Math.max(0, v)) : "—");
    tarjeta.innerHTML = `
      <h2>${titulo}</h2>
      <div><span class="cifra">${propio !== null ? fmtS(propio) : "—"}</span>
        <p class="tenue" style="margin-top:8px">${propio !== null ? `Tiempo propio. Total con la plataforma: ${fmtS(total)}.` : "Sin tiempo registrado."} ${linea}</p>
        <div style="margin-top:8px">${comparar}</div></div>
      <div class="res-datos">
        <div><b>${tramo(m.lanzar)}</b><span>Reacción a Lanzar Oferta</span></div>
        <div><b>${tramo(m.captcha_clic - m.lanzar - d.colocacion - d.carga)}</b><span>Hasta marcar el captcha</span></div>
        <div><b>${tramo(m.colocar - m.captcha_ok)}</b><span>De verificado a Lanzar</span></div>
        <div><b>${tramo(m.aceptar - m.colocar - d.atencion)}</b><span>Confirmación (Aceptar)</span></div>
        <div><b>${errores}</b><span>Errores</span></div>
        <div><b>${resp && resp.posicion ? resp.posicion + " de " + resp.total_ranking : "—"}</b><span>Puesto en la firma</span></div>
      </div>
      <p class="tenue" style="font-size:13px">Esta vez la plataforma tardó: ventana Colocación ${fmtS(d.colocacion)} · aparición del captcha ${fmtS(d.carga)} · verificación del captcha ${fmtS(d.captcha)} · ventana Atención ${fmtS(d.atencion)}</p>
      ${fallo ? `<div class="aviso aviso-error" style="margin:0"><span>${esc(fallo)}</span></div>` : ""}
      ${selectorDificultad()}
      <div id="misTiempos"></div>
      <div class="fila">
        <button class="btn btn-rojo btn-grande" id="btnOtra" type="button">Jugar otra vez</button>
        <a class="btn" href="${cfg.resultados}">Ver resultados</a>
        <a class="btn btn-sutil" href="${cfg.inicio}">Salir</a>
      </div>
      <p class="tenue" style="font-size:13px">Presione Enter para jugar otra vez.</p>`;
    centro.hidden = false;
    conectarDificultad();
    pintarMisTiempos($("#misTiempos"));
    $("#btnOtra").addEventListener("click", iniciar);
    $("#btnOtra").focus({ preventScroll: true });
  }

  // ---------- Velocidad del otro operador ----------
  function selectorDificultad() {
    return `<div class="opciones-juego"><span class="etiqueta">Velocidad del otro operador (tiempo propio)</span><div class="seg" role="group" aria-label="Velocidad del otro operador">${Object.entries(DIFICULTAD)
      .map(([k, d]) => `<a data-dif="${k}"${k === dificultad ? ' aria-current="true"' : ""}>${d.t} · ${fmtCorto(d.media)} s</a>`).join("")}</div>
      <label class="radio" style="margin:4px 0 0;padding:8px 12px"><input type="checkbox" data-sonido${sonidoOn ? " checked" : ""}><span>Sonidos de la rueda<small>Avisos sonoros como en la plataforma: ventana Colocación, ventana Atención y oferta de otro operador.</small></span></label>
      <div><button class="btn btn-sutil btn-chico" type="button" data-probar>Probar sonidos</button></div></div>`;
  }
  function conectarDificultad() {
    const chk = tarjeta.querySelector("[data-sonido]");
    if (chk) chk.addEventListener("change", () => { sonidoOn = chk.checked; try { localStorage.setItem("rp-sonido", sonidoOn ? "si" : "no"); } catch (e) {} });
    const pr = tarjeta.querySelector("[data-probar]");
    if (pr) pr.addEventListener("click", () => { const antes = sonidoOn; sonidoOn = true; sonar.colocacion(); setTimeout(sonar.atencion, 900); setTimeout(() => { sonar.otro(); setTimeout(() => { sonidoOn = antes; }, 1700); }, 1700); });
    tarjeta.querySelectorAll("[data-dif]").forEach((a) => a.addEventListener("click", () => {
      dificultad = a.dataset.dif;
      try { localStorage.setItem("rp-dificultad", dificultad); } catch (e) {}
      tarjeta.querySelectorAll("[data-dif]").forEach((b) => b.toggleAttribute("aria-current", b === a));
    }));
  }

  // ---------- Mis tiempos de la plataforma ----------
  const PERFILES = Object.assign({ oficial: { nombre: "Oficiales", tiempos: cfg.oficiales } }, cfg.perfiles, { personalizado: { nombre: "Personalizados", tiempos: null } });
  function pintarMisTiempos(cont) {
    if (!cont) return;
    const abierto = mis.perfil === "personalizado" || !!(cont.querySelector("details") && cont.querySelector("details").open);
    const valores = mis.perfil === "personalizado" ? mis.tiempos : (PERFILES[mis.perfil] || PERFILES.oficial).tiempos;
    const filas = Object.entries(cfg.momentos).map(([k, m]) => `<tr>
        <td><b>${esc(m.nombre)}</b><br><small>${esc(m.desc)} · mínimo ${fmtCorto(cfg.minimos[k])} s</small></td>
        ${[0, 1, 2].map((i) => `<td><input type="text" inputmode="decimal" data-k="${k}" data-i="${i}" value="${fmtCorto(valores[k][i])}" aria-label="${esc(m.nombre)} · ${["mínimo", "típico", "máximo"][i]}"></td>`).join("")}
      </tr>`).join("");
    cont.innerHTML = `<details class="mis-tiempos"${abierto ? " open" : ""}>
        <summary>Mis tiempos de la plataforma: <b>${esc((PERFILES[mis.perfil] || PERFILES.oficial).nombre)}</b></summary>
        <div class="seg" role="group" aria-label="Perfil de tiempos" style="margin-top:10px">${Object.entries(PERFILES).map(([k, p]) => `<a data-perfil="${k}"${k === mis.perfil ? ' aria-current="true"' : ""}>${esc(p.nombre)}</a>`).join("")}</div>
        <div class="tabla-envoltura"><table class="tabla mt-tabla"><thead><tr><th>Momento</th><th>Mínimo (s)</th><th>Típico (s)</th><th>Máximo (s)</th></tr></thead><tbody>${filas}</tbody></table></div>
        <div class="fila" style="margin-top:10px"><button class="btn btn-tinta btn-chico" type="button" data-guardar ${mis.perfil === "personalizado" ? "" : "hidden"}>Guardar mis tiempos</button><span class="tenue mt-msg" style="font-size:13px">En cada partida se sortea un valor entre el mínimo y el máximo. El ranking usa su tiempo propio, así que estos tiempos no cambian su posición.</span></div>
      </details>`;
    cont.querySelectorAll("[data-perfil]").forEach((a) => a.addEventListener("click", () => {
      const p = a.dataset.perfil;
      if (p === "personalizado") {
        mis = { perfil: "personalizado", tiempos: JSON.parse(JSON.stringify(valores)) };
        pintarMisTiempos(cont);
        cont.querySelector("details").open = true;
        return;
      }
      guardarMisTiempos(cont, { perfil: p });
    }));
    cont.querySelectorAll("input[data-k]").forEach((inp) => inp.addEventListener("input", () => {
      if (mis.perfil === "personalizado") return;
      mis = { perfil: "personalizado", tiempos: JSON.parse(JSON.stringify(valores)) };
      cont.querySelectorAll("[data-perfil]").forEach((a) => a.toggleAttribute("aria-current", a.dataset.perfil === "personalizado"));
      cont.querySelector("summary b").textContent = PERFILES.personalizado.nombre;
      cont.querySelector("[data-guardar]").hidden = false;
      const msg = cont.querySelector(".mt-msg"); msg.textContent = "Cambió un valor: presione Guardar mis tiempos para usarlos."; msg.style.color = "";
    }));
    const g = cont.querySelector("[data-guardar]");
    if (g) g.addEventListener("click", () => {
      const t = {};
      cont.querySelectorAll("input[data-k]").forEach((inp) => {
        const k = inp.dataset.k, i = +inp.dataset.i;
        (t[k] = t[k] || [0, 0, 0])[i] = Math.round(parseFloat(inp.value.replace(",", ".")) * 1000);
      });
      guardarMisTiempos(cont, { perfil: "personalizado", tiempos: t });
    });
  }
  async function guardarMisTiempos(cont, datos) {
    const msg = () => cont.querySelector(".mt-msg");
    try {
      const r = await fetch(cfg.guardarAjustes, { method: "POST", headers: { "Content-Type": "application/json", "X-CSRF": cfg.csrf }, body: JSON.stringify(datos) });
      const j = await r.json();
      if (!j.ok) { msg().textContent = j.error || "No se pudo guardar."; msg().style.color = "var(--rojo-hondo)"; return; }
      T = Object.assign({}, j.tiempos);
      mis = { perfil: j.perfil, tiempos: j.tiempos };
      pintarMisTiempos(cont);
      msg().textContent = "Guardado. Se aplica desde la próxima partida.";
      msg().style.color = "var(--verde)";
    } catch (e) { msg().textContent = "Sin conexión: no se guardó."; }
  }

  // Clics antes de que aparezca "Lanzar Oferta" = anticipado
  escena.addEventListener("pointerdown", () => {
    const antes = fase === "pre" || (fase === "abierta" && !$("#rpLanzar"));
    if (!antes || !centro.hidden) return;
    errores++;
    eventos.push(["anticipado", Math.round(performance.now() - tIni)]);
    const p = $("#rpAnticipo");
    if (p) { p.classList.add("ver"); clearTimeout(p._t); p._t = setTimeout(() => p.classList.remove("ver"), 1200); }
  });

  // La pantalla queda visible detrás de la tarjeta inicial
  montar();
  $("#rpReloj").textContent = hora(new Date());
  $("#rpTemp").textContent = "Siguiente Ronda # 1 de 1";
  const inicial = $("#selectorInicial");
  if (inicial) { inicial.innerHTML = selectorDificultad(); conectarDificultad(); }
  pintarMisTiempos($("#misTiempos"));
  juego.classList.add("replica", "en-pausa");
  $("#btnIniciar").addEventListener("click", iniciar);
})();
