<?php
declare(strict_types=1);
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tablero comparativo · Piloto Informa · Radar BMC–SECOP</title>
<meta name="robots" content="noindex,nofollow">
<style>
:root{--navy:#10233f;--blue:#1769aa;--cyan:#1aa6a6;--bg:#f4f7fb;--card:#fff;--text:#172033;--muted:#65738a;--line:#dce4ef;
  --grid:#e7e7e7;--axis:#c2c2c2;
  --s1:#257de0;--s2:#f47230;--s3:#00b894;--pos:#257de0;--neg:#ec4647;
  --good:#0aac23;--warning:#fbb315;--serious:#f18a59;--critical:#dc3c3d}
*{box-sizing:border-box}body{margin:0;background:var(--bg);font-family:Inter,Segoe UI,system-ui,Arial,sans-serif;color:var(--text)}
header{background:linear-gradient(135deg,var(--navy),#174b72);color:#fff;padding:24px 28px 0}
.header-row{max-width:1200px;margin:auto;display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap}
header h1{margin:0;font-size:26px}header p{margin:7px 0 0;color:#d8e8f5}
.header-credit{margin:9px 0 0!important;font-size:12px;color:#b9d5e8!important}.header-credit strong{color:#fff}
.back-link{display:inline-flex;padding:11px 16px;border-radius:9px;background:#fff;color:var(--navy);font-size:13px;font-weight:800;text-decoration:none}
nav.tabs{max-width:1200px;margin:18px auto 0;display:flex;gap:4px}
nav.tabs a{padding:11px 16px;border-radius:10px 10px 0 0;color:#d8e8f5;text-decoration:none;font-size:14px;font-weight:700}
nav.tabs a[aria-current]{background:var(--bg);color:var(--navy)}
.wrap{max-width:1200px;margin:0 auto;padding:20px}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:18px;margin-bottom:18px;box-shadow:0 2px 10px rgba(16,35,63,.04)}
h2{font-size:16px;margin:0 0 3px}.sub{color:var(--muted);font-size:12.5px;line-height:1.5;margin:0 0 12px}
.warn{background:#fff7e0;border:1px solid #e9c46a;color:#6b4e00;padding:11px 13px;border-radius:10px;font-size:13px;line-height:1.5;margin-bottom:18px}
.tiles{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:18px}
.tile{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:15px 16px}
.tile span{display:block;font-size:12.5px;color:var(--muted)}.tile b{display:block;font-size:28px;font-weight:650;margin-top:4px;color:var(--navy)}
.tile small{display:block;font-size:12px;color:var(--muted);margin-top:2px}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:18px}
.grid2 .card{margin-bottom:0}.grid2{margin-bottom:18px}
.chart{width:100%}.chart svg{display:block;width:100%;height:auto;overflow:visible}
.chart text{font-family:inherit}
.leyenda{display:flex;gap:14px;flex-wrap:wrap;font-size:12px;color:var(--muted);margin:2px 0 8px}
.leyenda i{display:inline-block;width:10px;height:10px;border-radius:2px;margin-right:5px;vertical-align:-1px}
.estado{display:inline-flex;align-items:center;gap:6px;white-space:nowrap}
.estado i{width:9px;height:9px;border-radius:50%;flex:0 0 auto}
.estado.good i{background:var(--good)}.estado.warning i{background:var(--warning)}.estado.serious i{background:var(--serious)}.estado.critical i{background:var(--critical)}.estado.none i{background:#c2c2c2}
.tabla{overflow-x:auto}table{width:100%;border-collapse:collapse;font-size:12.5px}
th,td{padding:9px 8px;border-bottom:1px solid #edf1f6;text-align:left;vertical-align:middle}
th{font-size:11px;text-transform:uppercase;color:var(--muted);background:#f8fafc;letter-spacing:.02em}
td.num,th.num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
tbody tr{cursor:pointer}tbody tr:hover{background:#f6faff}tbody tr[aria-selected="true"]{background:#eef7ff}
td small{display:block;color:var(--muted);font-size:11.5px;margin-top:2px}td small.oficial{max-width:150px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.desliza{display:none}@media(max-width:900px){.desliza{display:inline}}
.pie{font-size:12px;color:var(--muted);margin:10px 0 0;line-height:1.5}
.chips{display:flex;gap:7px;flex-wrap:wrap;margin-bottom:14px}
.chip{border:1.5px solid var(--line);background:#fff;border-radius:20px;padding:7px 12px;font-size:13px;font-weight:700;color:var(--navy);cursor:pointer}
.chip[aria-pressed="true"]{border-color:var(--blue);background:#eef7ff}
.detalle-datos{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:14px}
.dato{background:#f7f9fc;border:1px solid var(--line);border-radius:10px;padding:10px 12px;font-size:13px}
.dato .lbl{display:block;color:var(--muted);font-size:12px;margin-bottom:5px}.dato small{display:block;color:var(--muted);font-size:11.5px;margin-top:4px}
.acciones{display:flex;gap:10px;align-items:center;flex-wrap:wrap;font-size:12.5px;color:var(--muted)}
button.sec{border:0;border-radius:9px;padding:10px 14px;font-weight:700;cursor:pointer;background:#e9eef5;color:var(--navy)}
button.sec:disabled{opacity:.6;cursor:wait}
details summary{cursor:pointer;color:var(--blue);font-weight:700;font-size:13px;margin-top:10px}
#tip{position:fixed;pointer-events:none;background:#fff;border:1px solid rgba(11,11,11,.12);box-shadow:0 6px 20px rgba(16,35,63,.14);border-radius:9px;padding:9px 11px;font-size:12.5px;line-height:1.45;display:none;z-index:10;max-width:260px}
#tip b{display:block;font-size:15px;color:var(--text)}#tip span{color:var(--muted)}
.cargando{padding:60px 20px;text-align:center;color:var(--muted)}
.error{background:#fff2f0;border:1px solid #f5c2c0;color:var(--critical);padding:12px;border-radius:9px;font-size:13px}
.site-credit{text-align:center;color:var(--muted);font-size:12px;padding:8px 20px 26px}.site-credit strong{color:var(--navy)}
.bar{transition:opacity .12s}.bar:hover,.bar:focus{opacity:.8;outline:none}
@media(max-width:900px){.tiles{grid-template-columns:1fr 1fr}.grid2{grid-template-columns:1fr}.detalle-datos{grid-template-columns:1fr}}
@media(max-width:600px){header{padding:20px 20px 0}.back-link{width:100%;justify-content:center}.tile b{font-size:24px}nav.tabs a{padding:10px 12px;font-size:13px}}
</style>
</head>
<body>
<header>
  <div class="header-row">
    <div>
      <h1>Piloto Informa Colombia</h1>
      <p>Consulta de empresas por API desde el Radar BMC–SECOP</p>
      <p class="header-credit">Una iniciativa de <strong>Alejandro Acuña</strong> · Tecnología desarrollada por <strong>Revelco</strong></p>
    </div>
    <a class="back-link" href="index.php">← Volver al Radar</a>
  </div>
  <nav class="tabs" aria-label="Piloto Informa">
    <a href="piloto-informa.php">Consulta por empresa</a>
    <a href="tablero-informa.php" aria-current="page">Tablero comparativo</a>
  </nav>
</header>

<main class="wrap">
  <div class="warn" id="aviso"><strong>Ambiente de pruebas.</strong> Datos de prueba de Informa para 5 empresas fijas. Sirven para mostrar cómo funcionaría el tablero; no se deben usar para tomar decisiones.</div>
  <div id="contenido"><div class="card cargando">Cargando los informes financieros de Informa…</div></div>
</main>
<footer class="site-credit">Una iniciativa de <strong>Alejandro Acuña</strong> | Desarrollo tecnológico: <strong>Revelco</strong> | Datos: Informa Colombia (API SEIYA)</footer>
<div id="tip" role="status"></div>

<script>
const NOMBRES={'1700019257800000':'Ecopetrol','1700010714900000':'Alpina','1700012976500000':'Informa Colombia','1700041862000000':'Éxito','1700038248100000':'Avianca'};
const NIVELES={bajo:['good','Bajo'],medio_bajo:['warning','Medio bajo'],medio_alto:['serious','Medio alto'],alto:['critical','Alto']};
const $=s=>document.querySelector(s);
const esc=v=>String(v??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
const fmt=(v,d=0)=>v===null||v===undefined||isNaN(v)?'—':new Intl.NumberFormat('es-CO',{maximumFractionDigits:d,minimumFractionDigits:d}).format(v);
const milesMillones=v=>v===null||v===undefined?null:v/1000; // de millones a miles de millones de pesos
const SVGNS='http://www.w3.org/2000/svg';
let datos=null, elegida=null;

/* ---------- Semáforo (referencia general, no criterio de Informa) ---------- */
function est(clase,texto){return `<span class="estado ${clase}"><i aria-hidden="true"></i>${esc(texto)}</span>`;}
function nivelRiesgo(e){const n=NIVELES[e.nivel];return n?est(n[0],n[1]):est('none','Sin dato');}
function sLiquidez(v){if(v==null)return est('none','—');return est(v>=1.2?'good':v>=1?'warning':'critical',fmt(v,2));}
function sDeuda(v){if(v==null)return est('none','—');return est(v<=60?'good':v<=80?'warning':'critical',fmt(v,1)+' %');}
function sRent(v){if(v==null)return est('none','—');return est(v>=10?'good':v>=0?'warning':'critical',fmt(v,1)+' %');}
function sJudic(e){const c=/relevant|grave/i.test(e.incidentes)?'serious':e.judiciales>0?'warning':'good';return est(c,e.judiciales?fmt(e.judiciales):'Ninguno')+(e.incidentes?`<small>${esc(e.incidentes.toLowerCase())}</small>`:'');}
function sListas(e){return e.listas==='no_aparece'?est('good','No aparece'):e.listas==='revisar'?est('critical','Revisar'):est('none','—');}
function sMatricula(e){const m=(e.matricula||'').match(/^(\d{4})/);const anio=m?+m[1]:0;const hoy=new Date().getFullYear();if(!anio)return est('none','—');return anio>=hoy-1?est('good','Al día')+`<small>Renovada ${anio}</small>`:est('warning','Atrasada')+`<small>Última: ${anio}</small>`;}

/* ---------- Tooltip ---------- */
const tip=$('#tip');
function mostrarTip(ev,valor,etiqueta,extra){
  tip.replaceChildren();
  const b=document.createElement('b');b.textContent=valor;tip.append(b);
  const s=document.createElement('span');s.textContent=etiqueta;tip.append(s);
  if(extra){const x=document.createElement('div');x.textContent=extra;x.style.marginTop='3px';tip.append(x);}
  tip.style.display='block';
  const r=ev.target.getBoundingClientRect?.()||{};const px=ev.clientX??(r.left+r.width/2),py=ev.clientY??r.top;
  const w=tip.offsetWidth,h=tip.offsetHeight;
  tip.style.left=Math.min(window.innerWidth-w-8,Math.max(8,px+12))+'px';
  tip.style.top=Math.max(8,py-h-12)+'px';
}
function ocultarTip(){tip.style.display='none';}
function conTip(el,valor,etiqueta,extra){
  el.setAttribute('tabindex','0');el.classList.add('bar');
  el.setAttribute('aria-label',`${etiqueta}: ${valor}`);
  el.addEventListener('pointermove',ev=>mostrarTip(ev,valor,etiqueta,extra));
  el.addEventListener('pointerleave',ocultarTip);
  el.addEventListener('focus',ev=>mostrarTip(ev,valor,etiqueta,extra));
  el.addEventListener('blur',ocultarTip);
}
function svgEl(tag,attrs){const e=document.createElementNS(SVGNS,tag);for(const k in attrs)e.setAttribute(k,attrs[k]);return e;}
function texto(x,y,t,attrs={}){const e=svgEl('text',{x,y,'font-size':12,fill:'#172033',...attrs});e.textContent=t;return e;}
/** Barra con punta redondeada (4px) y base recta. */
function barraH(x0,x1,y,h,color){
  const r=Math.min(4,Math.abs(x1-x0)/2,h/2);
  const d=x1>=x0
    ?`M${x0},${y}H${x1-r}Q${x1},${y} ${x1},${y+r}V${y+h-r}Q${x1},${y+h} ${x1-r},${y+h}H${x0}Z`
    :`M${x0},${y}H${x1+r}Q${x1},${y} ${x1},${y+r}V${y+h-r}Q${x1},${y+h} ${x1+r},${y+h}H${x0}Z`;
  return svgEl('path',{d,fill:color});
}
function barraV(x,w,y0,y1,color){
  const r=Math.min(4,Math.abs(y1-y0)/2,w/2);
  const d=y1<=y0
    ?`M${x},${y0}V${y1+r}Q${x},${y1} ${x+r},${y1}H${x+w-r}Q${x+w},${y1} ${x+w},${y1+r}V${y0}Z`
    :`M${x},${y0}V${y1-r}Q${x},${y1} ${x+r},${y1}H${x+w-r}Q${x+w},${y1} ${x+w},${y1-r}V${y0}Z`;
  return svgEl('path',{d,fill:color});
}

/* ---------- Gráfica de barras horizontales (una serie) ---------- */
function barrasH(cont,filas,{max,color,formato,etiquetaValor,colorDe,extraDe}){
  const W=Math.max(300,cont.clientWidth), etiq=W<420?96:128, fila=40, alto=filas.length*fila+8;
  const x0=etiq, x1=W-62; const esc_=v=>x0+(x1-x0)*(v/max);
  const svg=svgEl('svg',{viewBox:`0 0 ${W} ${alto}`,role:'img'});
  svg.append(svgEl('line',{x1:x0,x2:x0,y1:0,y2:alto-4,stroke:'#c2c2c2','stroke-width':1}));
  filas.forEach((f,i)=>{
    const y=i*fila+6, h=18, v=f.valor;
    svg.append(texto(x0-10,y+h/2+4,f.nombre,{'text-anchor':'end','font-weight':600}));
    if(f.sub) svg.append(texto(x0-10,y+h/2+18,f.sub,{'text-anchor':'end','font-size':10.5,fill:'#65738a'}));
    if(v==null){svg.append(texto(x0+6,y+h/2+4,'Sin dato',{fill:'#65738a'}));return;}
    const b=barraH(x0,Math.max(x0+2,esc_(v)),y,h,colorDe?colorDe(f):color);
    conTip(b,formato(v),f.nombre+' · '+etiquetaValor,extraDe?extraDe(f):'');
    svg.append(b);
    svg.append(texto(Math.max(x0+2,esc_(v))+6,y+h/2+4,formato(v),{'font-weight':650}));
  });
  cont.replaceChildren(svg);
}

/* ---------- Columnas agrupadas por año (detalle de una empresa) ---------- */
function columnas(cont,grupos,series,{formato}){
  const W=Math.max(300,cont.clientWidth), H=230, izq=56, der=8, arr=14, ab=28;
  let min=0,max=0;
  grupos.forEach(g=>series.forEach(s=>{const v=g[s.campo];if(v!=null){min=Math.min(min,v);max=Math.max(max,v);}}));
  if(max===min) max=min+1;
  const paso=ticks(min,max), lo=Math.floor(min/paso)*paso, hi=Math.ceil(max/paso)*paso;
  const y=v=>arr+(H-arr-ab)*(1-(v-lo)/(hi-lo));
  const svg=svgEl('svg',{viewBox:`0 0 ${W} ${H}`,role:'img'});
  for(let t=lo;t<=hi+1e-9;t+=paso){
    svg.append(svgEl('line',{x1:izq,x2:W-der,y1:y(t),y2:y(t),stroke:t===0?'#c2c2c2':'#e7e7e7','stroke-width':1}));
    svg.append(texto(izq-8,y(t)+4,fmt(t),{'text-anchor':'end','font-size':11,fill:'#65738a'}));
  }
  const banda=(W-izq-der)/grupos.length, bw=Math.min(24,(banda*0.7-(series.length-1)*2)/series.length), total=bw*series.length+(series.length-1)*2;
  grupos.forEach((g,i)=>{
    const cx=izq+banda*i+banda/2;
    svg.append(texto(cx,H-8,String(g.anio),{'text-anchor':'middle','font-size':12,fill:'#65738a'}));
    series.forEach((s,j)=>{
      const v=g[s.campo]; if(v==null) return;
      const x=cx-total/2+j*(bw+2);
      const color=typeof s.color==='function'?s.color(v):s.color;
      const b=barraV(x,bw,y(0),y(v),color);
      conTip(b,formato(v),`${s.nombre} ${g.anio}`);
      svg.append(b);
    });
  });
  cont.replaceChildren(svg);
}
function ticks(min,max){const r=(max-min)/4;const p=Math.pow(10,Math.floor(Math.log10(r)));const n=r/p;return (n<=1?1:n<=2?2:n<=5?5:10)*p;}

/* ---------- Página ---------- */
function pintar(){
  const empresas=datos.empresas.filter(e=>!e.error);
  const orden=[...empresas].sort((a,b)=>(b.nota??-1)-(a.nota??-1));
  const notas=empresas.map(e=>e.nota).filter(v=>v!=null);
  const promedio=notas.length?notas.reduce((a,b)=>a+b,0)/notas.length:null;
  const riesgosas=empresas.filter(e=>e.nivel==='alto'||e.nivel==='medio_alto').length;
  const judic=empresas.reduce((a,e)=>a+(e.judiciales||0),0);
  const fechas=empresas.map(e=>e.fecha).filter(Boolean).sort();
  const fechaTxt=fechas.length?new Date(fechas[fechas.length-1].replace(' ','T')).toLocaleDateString('es-CO',{day:'numeric',month:'long',year:'numeric'}):'';
  const errores=datos.empresas.filter(e=>e.error);

  $('#contenido').innerHTML=`
    <div class="tiles">
      <div class="tile"><span>Empresas analizadas</span><b>${empresas.length}</b><small>Informe financiero de Informa</small></div>
      <div class="tile"><span>Nota de riesgo promedio</span><b>${fmt(promedio)} <small style="display:inline;font-size:14px">/ 100</small></b><small>Más alto es menos riesgo</small></div>
      <div class="tile"><span>Riesgo alto o medio alto</span><b>${riesgosas} de ${empresas.length}</b><small>Según la evaluación de Informa</small></div>
      <div class="tile"><span>Procesos judiciales vigentes</span><b>${fmt(judic)}</b><small>Suma de las ${empresas.length} empresas</small></div>
    </div>
    ${errores.length?`<div class="error" style="margin-bottom:18px">No se pudo traer el informe de: ${errores.map(e=>esc(NOMBRES[e.ici]||e.ici)).join(', ')}.</div>`:''}
    <div class="grid2">
      <section class="card"><h2>Nota de riesgo de Informa</h2><p class="sub">De 0 a 100; más alto es menos riesgo. El color indica el nivel que asigna Informa.</p>
        <div class="leyenda">${Object.values(NIVELES).map(([c,t])=>est(c,t)).join('')}</div>
        <div class="chart" id="gRiesgo"></div></section>
      <section class="card"><h2>Ingresos del último año</h2><p class="sub">Ingresos operacionales en miles de millones de pesos, último año completo reportado.</p>
        <div class="chart" id="gIngresos"></div></section>
    </div>
    <section class="card"><h2>Semáforo financiero</h2><p class="sub">Toca una empresa para ver su evolución abajo.<span class="desliza"> Desliza la tabla hacia los lados para ver todas las columnas.</span></p>
      <div class="tabla"><table><thead><tr>
        <th>Empresa</th><th>Riesgo Informa</th><th>Situación financiera</th><th class="num">Ingresos (miles de millones)</th>
        <th>Liquidez</th><th>Endeudamiento</th><th>Margen operacional</th><th>Rentab. patrimonio</th>
        <th>Procesos judiciales</th><th>Listas restrictivas</th><th>Matrícula</th></tr></thead>
        <tbody>${orden.map(e=>`<tr data-ici="${esc(e.ici)}" tabindex="0" aria-selected="false">
          <td><strong>${esc(NOMBRES[e.ici]||e.nombre)}</strong><small class="oficial" title="${esc(e.nombre)}">${esc(e.nombre)}</small></td>
          <td>${nivelRiesgo(e)}<small>Nota ${fmt(e.nota)}</small></td>
          <td>${esc((e.situacion_financiera||'—').toLowerCase().replace(/^./,c=>c.toUpperCase()))}</td>
          <td class="num">${fmt(milesMillones(e.ultimo?.ingresos),1)}<small>${esc(e.ultimo?.anio||'')}</small></td>
          <td>${sLiquidez(e.ratios.razon_corriente)}</td>
          <td>${sDeuda(e.ratios.endeudamiento)}</td>
          <td>${sRent(e.ratios.margen_operacional)}</td>
          <td>${sRent(e.ratios.rentabilidad_patrimonio)}</td>
          <td>${sJudic(e)}</td><td>${sListas(e)}</td><td>${sMatricula(e)}</td></tr>`).join('')}</tbody></table></div>
      <p class="pie">Liquidez = activo corriente ÷ pasivo corriente (verde desde 1,2). Endeudamiento = pasivo ÷ activo (verde hasta 60 %). Rentabilidades en verde desde 10 %. Estos cortes son una referencia general del Radar, no una calificación de Informa; cada sector tiene sus propios rangos.</p>
    </section>
    <section class="card" id="detalle"></section>
    <div class="acciones">
      <span>Datos de Informa del ${esc(fechaTxt)}${datos.consultadas_ahora?` · ${datos.consultadas_ahora} informe(s) consultados ahora`:' · tomados de los informes guardados en el Radar'} · ${esc(datos.segundos)} s</span>
      <button class="sec" id="refrescar" type="button">Volver a consultar en Informa</button>
    </div>`;

  if(!elegida) elegida=orden[0]?.ici;
  const dibujar=()=>{
    barrasH($('#gRiesgo'),orden.map(e=>({nombre:NOMBRES[e.ici]||e.nombre,valor:e.nota,nivel:e.nivel,riesgo:e.riesgo})),
      {max:100,formato:v=>fmt(v),etiquetaValor:'nota de riesgo',colorDe:f=>{const n=NIVELES[f.nivel];return n?`var(--${n[0]})`:'#c2c2c2';},extraDe:f=>f.riesgo});
    const ing=orden.map(e=>({nombre:NOMBRES[e.ici]||e.nombre,valor:milesMillones(e.ultimo?.ingresos),sub:e.ultimo?.anio?String(e.ultimo.anio):''}));
    barrasH($('#gIngresos'),ing,{max:Math.max(...ing.map(f=>f.valor||0)),color:'#1769aa',formato:v=>fmt(v,v<100?1:0),etiquetaValor:'ingresos (miles de millones de pesos)'});
    pintarDetalle();
  };
  dibujar();
  let t;window.onresize=()=>{clearTimeout(t);t=setTimeout(dibujar,150);};

  document.querySelectorAll('tbody tr').forEach(tr=>{
    const elegir=()=>{elegida=tr.dataset.ici;pintarDetalle();$('#detalle').scrollIntoView({behavior:'smooth',block:'start'});};
    tr.onclick=elegir;tr.onkeydown=ev=>{if(ev.key==='Enter'||ev.key===' '){ev.preventDefault();elegir();}};
  });
  $('#refrescar').onclick=()=>cargar(true);
  }

function pintarDetalle(){
  const empresas=datos.empresas.filter(e=>!e.error);
  const e=empresas.find(x=>String(x.ici)===String(elegida))||empresas[0]; if(!e) return;
  document.querySelectorAll('tbody tr').forEach(tr=>tr.setAttribute('aria-selected',String(tr.dataset.ici===e.ici)));
  const anios=e.anios.map(a=>({anio:a.anio,activo:milesMillones(a.activo),pasivo:milesMillones(a.pasivo),patrimonio:milesMillones(a.patrimonio),ingresos:milesMillones(a.ingresos),resultado:milesMillones(a.resultado)}));
  $('#detalle').innerHTML=`
    <h2>Evolución de ${esc(NOMBRES[e.ici]||e.nombre)}</h2>
    <p class="sub">${esc(e.nombre)} · NIT ${esc(e.nit)} · ${esc(e.ciudad)} · cifras en miles de millones de pesos.</p>
    <div class="chips">${empresas.map(x=>`<button type="button" class="chip" data-ici="${esc(x.ici)}" aria-pressed="${x.ici===e.ici}">${esc(NOMBRES[x.ici]||x.nombre)}</button>`).join('')}</div>
    <div class="detalle-datos">
      <div class="dato"><span class="lbl">Riesgo según Informa</span>${nivelRiesgo(e)} · nota ${fmt(e.nota)}<br><small>${esc(e.riesgo)}</small></div>
      <div class="dato"><span class="lbl">Opinión de crédito</span>${esc((e.opinion_credito||'—').replace(/^Opinión de Crédito:\s*/i,''))}</div>
      <div class="dato"><span class="lbl">Tamaño</span>${esc(e.tipo||'—')}${e.empleados?` · ${fmt(e.empleados)} empleados`:''}</div>
    </div>
    <div class="grid2" style="margin-bottom:0">
      <div><h2>Activo, pasivo y patrimonio</h2><p class="sub">Por año, en miles de millones de pesos.</p>
        <div class="leyenda"><span><i style="background:var(--s1)"></i>Activo</span><span><i style="background:var(--s2)"></i>Pasivo</span><span><i style="background:var(--s3)"></i>Patrimonio</span></div>
        <div class="chart" id="gBalance"></div></div>
      <div><h2>Utilidad o pérdida del año</h2><p class="sub">Resultado del ejercicio, en miles de millones de pesos.</p>
        <div class="leyenda"><span><i style="background:var(--pos)"></i>Utilidad</span><span><i style="background:var(--neg)"></i>Pérdida</span></div>
        <div class="chart" id="gResultado"></div></div>
    </div>
    ${anios.length<2?`<p class="pie">Informa trae ${anios.length} año completo para esta empresa; con más años se ve la tendencia.</p>`:''}
    <details><summary>Ver las cifras en tabla</summary><div class="tabla"><table><thead><tr><th>Año</th><th class="num">Activo</th><th class="num">Pasivo</th><th class="num">Patrimonio</th><th class="num">Ingresos</th><th class="num">Resultado</th></tr></thead>
      <tbody>${anios.map(a=>`<tr><td>${a.anio}</td><td class="num">${fmt(a.activo,1)}</td><td class="num">${fmt(a.pasivo,1)}</td><td class="num">${fmt(a.patrimonio,1)}</td><td class="num">${fmt(a.ingresos,1)}</td><td class="num">${fmt(a.resultado,1)}</td></tr>`).join('')}</tbody></table></div></details>`;
  const f=v=>fmt(v,Math.abs(v)<100?1:0);
  columnas($('#gBalance'),anios,[{campo:'activo',nombre:'Activo',color:'var(--s1)'},{campo:'pasivo',nombre:'Pasivo',color:'var(--s2)'},{campo:'patrimonio',nombre:'Patrimonio',color:'var(--s3)'}],{formato:f});
  columnas($('#gResultado'),anios,[{campo:'resultado',nombre:'Resultado',color:v=>v>=0?'var(--pos)':'var(--neg)'}],{formato:f});
  document.querySelectorAll('#detalle .chip').forEach(b=>b.onclick=()=>{elegida=b.dataset.ici;pintarDetalle();});
}

async function cargar(refrescar=false){
  const btn=$('#refrescar'); if(btn){btn.disabled=true;btn.textContent='Consultando…';}
  if(!datos) $('#contenido').innerHTML='<div class="card cargando">Cargando los informes financieros de Informa…</div>';
  try{
    const r=await fetch('api_proxy.php?endpoint=informa&accion=tablero'+(refrescar?'&refrescar=1':''));
    const j=await r.json().catch(()=>({error:'Respuesta no válida del servidor.'}));
    if(!r.ok||j.error) throw new Error(j.error||'No fue posible cargar el tablero.');
    datos=j;
    if(j.aviso) $('#aviso').innerHTML=`<strong>Ambiente de pruebas.</strong> ${esc(j.aviso)}`;
    pintar();
  }catch(err){$('#contenido').innerHTML=`<div class="error">${esc(err.message)}</div>`;}
}
cargar();
</script>
<script src="recorrido.js" defer></script></body>
</html>
