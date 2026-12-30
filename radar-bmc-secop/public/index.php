<?php
declare(strict_types=1);
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Radar BMC–SECOP</title>
<style>
:root{--navy:#10233f;--blue:#1769aa;--cyan:#1aa6a6;--bg:#f4f7fb;--card:#fff;--text:#172033;--muted:#65738a;--line:#dce4ef;--ok:#16835b;--warn:#b7791f;--danger:#b42318}
*{box-sizing:border-box} body{margin:0;background:var(--bg);font-family:Inter,Segoe UI,Arial,sans-serif;color:var(--text)}
/* ---------- Encabezado y menú ---------- */
header{background:linear-gradient(135deg,var(--navy),#174b72);color:#fff}
.head-top{max-width:1400px;margin:auto;padding:20px 20px 14px;display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap}
.head-top h1{margin:0;font-size:25px}
.head-top p{margin:6px 0 0;color:#d8e8f5;font-size:14px}
.header-credit{margin:7px 0 0!important;font-size:12px!important;color:#b9d5e8!important}
.header-credit strong{color:#fff}
.ext-links{display:flex;gap:6px 14px;flex-wrap:wrap;font-size:12px}
.ext-links span{color:#b9d5e8}
.ext-links a{color:#fff;text-decoration:none;border-bottom:1px solid rgba(255,255,255,.35)}
.ext-links a:hover{border-bottom-color:#fff}
.mainnav{max-width:1400px;margin:auto;padding:0 20px;display:flex;gap:4px;overflow-x:auto}
.mainnav a{padding:11px 15px;border-radius:9px 9px 0 0;color:#d8e8f5;text-decoration:none;font-size:14px;font-weight:700;white-space:nowrap}
.mainnav a:hover{background:rgba(255,255,255,.1);color:#fff}
.mainnav a[aria-current="page"]{background:var(--bg);color:var(--navy)}
.site-credit{max-width:1400px;margin:0 auto;padding:14px 20px 22px;text-align:center;color:var(--muted);font-size:12px}
.site-credit strong{color:var(--navy)}
/* ---------- Controles ---------- */
.wrap{max-width:1400px;margin:0 auto;padding:18px 20px}
.toolbar{display:flex;gap:12px;align-items:end;flex-wrap:wrap;background:var(--card);border:1px solid var(--line);border-radius:14px;padding:14px 16px;margin-bottom:16px}
.field{min-width:220px;flex:1}.field.small{flex:0 0 240px}
label{display:block;font-size:12px;font-weight:700;color:var(--muted);margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em}
select,input{width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:9px;background:#fff;font-size:14px;color:var(--text)}
button{border:0;border-radius:9px;padding:10px 15px;font-weight:700;cursor:pointer;background:var(--blue);color:#fff;font-size:14px}
button.secondary{background:#e9eef5;color:var(--navy)}button:disabled{opacity:.55;cursor:not-allowed}
:focus-visible{outline:3px solid #7cc4f5;outline-offset:2px}
.status{font-size:12px;color:var(--muted);margin-left:auto;align-self:center}
.error{background:#fff2f0;border:1px solid #f5c2c0;color:var(--danger);padding:12px;border-radius:9px;margin:12px 0;font-size:13px}
.notice{background:#fff9e8;border:1px solid #f1d38a;color:#7a5613;padding:10px 12px;border-radius:9px;font-size:12px;margin:10px 0}
/* ---------- Dos columnas ---------- */
.layout{display:grid;grid-template-columns:minmax(360px,.85fr) minmax(460px,1.15fr);gap:16px;align-items:start}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;overflow:hidden;box-shadow:0 2px 10px rgba(16,35,63,.04)}
.cardhead{padding:13px 16px;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;gap:12px;align-items:center}
.cardhead h2{font-size:16px;margin:0}.count{font-size:12px;color:var(--muted)}
.layout>.card{height:var(--avail,calc(100vh - 24px))}
#listCard{display:flex;flex-direction:column}
.list{flex:1;min-height:0;overflow-y:auto}
.item{display:block;width:100%;text-align:left;background:#fff;color:var(--text);border:0;border-bottom:1px solid #edf1f6;border-radius:0;padding:12px 16px;font-weight:400;cursor:pointer}
.item:hover{background:#f8fbff}
.item.active{background:#eef7ff;box-shadow:inset 4px 0 0 var(--blue)}
.item .title{font-weight:750;font-size:14px;line-height:1.35}
.item .ent{font-size:12px;color:var(--muted);margin-top:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.item .row{display:flex;flex-wrap:wrap;gap:5px;align-items:center;margin-top:7px;font-size:12px;color:var(--muted)}
.item .row b{color:var(--text)}
.badge{display:inline-block;padding:3px 8px;border-radius:20px;background:#eaf4ff;color:#15558b;font-size:11px;font-weight:700}
.badge.int-interesa{background:#e7f5ee;color:#176344}.badge.int-no_interesa{background:#f1f3f6;color:#65738a}.badge.int-pendiente{background:#fff4df;color:#875b10}
.badge.stage{background:#10233f;color:#fff}.badge.stage.unknown{background:#fff4df;color:#875b10}
.empty{padding:45px 25px;text-align:center;color:var(--muted)}
/* Panel derecho: se queda a la vista mientras se recorre la lista */
.detailcard{display:flex;flex-direction:column}
.summary{padding:14px 18px 0}
.mobile-back{display:none;margin-bottom:10px}
.need{font-size:19px;font-weight:800;line-height:1.3}
.sub{color:var(--muted);font-size:13px;line-height:1.5}
.facts{display:flex;flex-wrap:wrap;gap:6px 18px;margin-top:8px;font-size:13px;color:var(--muted)}
.facts b{color:var(--text)}
/* Línea de etapas BMC */
.stepper{display:flex;gap:0;margin:14px 0 4px;padding:0;list-style:none;overflow-x:auto}
.stepper li{flex:1;min-width:78px;position:relative;text-align:center;font-size:11px;color:var(--muted);padding-top:22px}
.stepper li::before{content:"";position:absolute;top:6px;left:50%;width:12px;height:12px;margin-left:-6px;border-radius:50%;background:#fff;border:2px solid #c6d2e1;z-index:1}
.stepper li::after{content:"";position:absolute;top:11px;left:-50%;width:100%;height:2px;background:#dce4ef}
.stepper li:first-child::after{display:none}
.stepper li.done{color:#31516f}.stepper li.done::before{background:var(--cyan);border-color:var(--cyan)}.stepper li.done::after,.stepper li.current::after{background:var(--cyan)}
.stepper li.current{color:var(--navy);font-weight:800}.stepper li.current::before{background:var(--blue);border-color:var(--blue);box-shadow:0 0 0 4px #cfe5f7;width:14px;height:14px;margin-left:-7px;top:5px}
.stepper li.pre::before{border-style:dashed}
/* Pestañas del panel */
.ptabs{display:flex;gap:4px;padding:10px 18px 0;border-bottom:1px solid var(--line);overflow-x:auto}
.ptabs button{background:none;color:var(--muted);border-radius:8px 8px 0 0;padding:10px 13px;border-bottom:3px solid transparent;white-space:nowrap}
@media(hover:hover){.ptabs button:hover{color:var(--navy);background:#f4f7fb}}
.ptabs button[aria-selected="true"]{color:var(--navy);border-bottom-color:var(--blue)}
.ptabs .n{display:inline-block;min-width:20px;padding:1px 6px;margin-left:5px;border-radius:10px;background:#e9eef5;font-size:11px}
#rightPanel{display:flex;flex-direction:column;flex:1;min-height:0}
.pbody{padding:16px 18px;overflow-y:auto;flex:1;min-height:0}
.pbody h3{font-size:14px;margin:18px 0 8px;color:var(--navy)}.pbody h3:first-child{margin-top:0}
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:9px;margin:0 0 14px}.kpi{background:#f7f9fc;border:1px solid var(--line);border-radius:10px;padding:9px 10px}.kpi b{display:block;font-size:17px}.kpi span{font-size:11px;color:var(--muted)}
.dl{display:grid;grid-template-columns:minmax(140px,34%) 1fr;gap:6px 12px;font-size:13px;margin:0}.dl dt{color:var(--muted)}.dl dd{margin:0}
table{width:100%;border-collapse:collapse;font-size:12px}th,td{padding:9px 8px;border-bottom:1px solid #edf1f6;text-align:left;vertical-align:top}th{font-size:11px;text-transform:uppercase;color:var(--muted);background:#f8fafc;position:sticky;top:0}td.num{text-align:right;white-space:nowrap}
tr.current td{background:#eef7ff;font-weight:700}
.company{cursor:pointer}.company:hover td{background:#f8fbff}.company strong{font-size:13px;color:var(--blue)}.company small{display:block;color:var(--muted);margin-top:3px}
.tablewrap{overflow:auto;border:1px solid var(--line);border-radius:10px}
.filterrow{display:flex;gap:8px;align-items:center;margin:0 0 10px}.filterrow input{max-width:320px}
.more{margin-top:10px}
.process{border:1px solid var(--line);border-radius:11px;padding:12px;margin-bottom:10px}.process h4{font-size:14px;margin:0 0 6px}.process .grid{display:grid;grid-template-columns:1fr 1fr;gap:5px 15px;font-size:12px;color:var(--muted)}.process .value{font-weight:800;color:var(--text)}
a.link{color:var(--blue);font-weight:700;text-decoration:none}a.link:hover{text-decoration:underline}
.featured-docs{border:1px solid var(--line);border-radius:10px;padding:12px 14px;margin:0 0 14px;background:#f8fbff}.featured-docs h4{margin:0 0 8px;font-size:13px;color:var(--navy)}.featured-group{margin:8px 0}.featured-label{display:block;margin:0 0 4px;font-size:12px;font-weight:600;color:#42536b}.featured-docs a{display:block;margin:4px 0;font-size:12px;line-height:1.45;font-weight:500}
.doc-family{margin:5px 0;padding:5px 8px;border-left:2px solid #dce7f3;background:#fff;border-radius:5px}.doc-family summary{cursor:pointer;color:#31516f;font-size:12px;font-weight:550}.doc-family summary span{color:var(--muted);font-size:11px;font-weight:400;margin-left:5px}.doc-family-files{padding:5px 0 2px 10px}
.stagegroup{margin-bottom:12px}.stagegroup summary{cursor:pointer;font-weight:700;font-size:13px;color:var(--navy);padding:8px 0}.stagegroup summary span{color:var(--muted);font-weight:400;font-size:12px}
.back{margin-bottom:12px}
.tabs{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.tabs button.active{background:var(--navy)}
.profile-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:14px}.profile-form .full{grid-column:1/-1}.profile-form label{margin-bottom:5px}.profile-form input,.profile-form select,.profile-form textarea{width:100%;padding:10px;border:1px solid var(--line);border-radius:8px;font:inherit;font-size:13px}.profile-form textarea{min-height:76px;resize:vertical}.actions{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.profile-message{padding:10px;border-radius:8px;margin:10px 0;font-size:13px}.profile-message.ok{background:#e8f7ef;color:#176344}.profile-message.bad{background:#fff2f0;color:#b42318}
.informa-box{margin-top:18px;padding:14px;border:1px solid var(--line);border-radius:10px;background:#f7fbfc}.informa-box h3{margin:0 0 8px;font-size:15px;color:var(--navy)}.informa-box .pill{font-size:11px;background:#1aa6a6;color:#fff;border-radius:10px;padding:2px 8px;vertical-align:middle}.informa-warn{background:#fff7e0;border:1px solid #e9c46a;color:#6b4e00;padding:10px;border-radius:8px;margin:8px 0;font-size:13px}.informa-data{display:grid;grid-template-columns:minmax(120px,30%) 1fr;gap:4px 12px;font-size:13px;margin:10px 0}.informa-data dt{color:#5b6b7f}.informa-data dd{margin:0;word-break:break-word}
@media(max-width:900px){
  .layout{grid-template-columns:1fr}
  .layout>.card{height:auto}
  .list{max-height:60vh}
  .detailcard{display:block}
  #rightPanel{display:block}
  .pbody{overflow:visible}
  .mobile-back{display:inline-block}
  .kpis{grid-template-columns:repeat(2,1fr)}
  .field.small{flex:1 1 100%}
}
@media(max-width:600px){
  .head-top h1{font-size:21px}
  .profile-form{grid-template-columns:1fr}.profile-form .full{grid-column:auto}
  .informa-data,.dl{grid-template-columns:1fr}.informa-data dd,.dl dd{margin-bottom:6px}
  .process .grid{grid-template-columns:1fr}
  .head-top{padding:14px 16px 10px}.head-top .lead{display:none}
  .ext-links{font-size:11px}
  .mainnav{flex-wrap:wrap;padding:0 10px;gap:2px}
  .mainnav a{padding:9px 10px;font-size:13px}
  .wrap{padding:12px}
  .ptabs{flex-wrap:wrap;padding:8px 12px 0}
  .ptabs button{padding:8px 9px;font-size:13px}
  .summary{padding:12px 14px 0}.pbody{padding:14px}
  .stepper li{min-width:0;font-size:0}
  .stepper li.current{font-size:11px;white-space:nowrap}
  .stagetable .opt{display:none}
}
</style>
</head>
<body>
<header>
  <div class="head-top">
    <div>
      <h1>Radar BMC–SECOP</h1>
      <p class="lead">Oportunidades BMC → necesidad → proveedores con antecedentes en SECOP II</p>
      <p class="header-credit">Una iniciativa de <strong>Alejandro Acuña</strong> · Tecnología desarrollada por <strong>Revelco</strong></p>
    </div>
    <div class="ext-links">
      <span>Sitios de la BMC:</span>
      <a href="https://www.bolsamercantil.com.co/negociaciones-en-el-mcp" target="_blank" rel="noopener">Estado de las negociaciones ↗</a>
      <a href="https://bpmapps.bolsamercantil.com.co/transparencia/Transparencia.aspx" target="_blank" rel="noopener">Portal de transparencia ↗</a>
    </div>
  </div>
  <nav class="mainnav" aria-label="Menú del Radar">
    <a href="index.php" aria-current="page">Oportunidades</a>
    <a href="piloto-informa.php">Piloto Informa</a>
    <a href="tablero-informa.php">Tablero Informa</a>
    <a href="categorias.php">Configurar intereses</a>
  </nav>
</header>
<main class="wrap">
  <div class="toolbar">
    <div class="field"><label for="search">Buscar oportunidad</label><input id="search" type="search" placeholder="Entidad, producto, consecutivo…"></div>
    <div class="field small"><label for="state">Estado BMC</label><select id="state"><option value="">Cargando…</option></select></div>
    <div class="field small"><label for="interest">Interés comercial</label><select id="interest"><option value="">Todas las categorías</option><option value="interesa">Me interesa</option><option value="no_interesa">No me interesa</option><option value="pendiente">Pendiente de definir</option></select></div>
    <button id="reload" class="secondary" type="button">Actualizar</button>
    <span id="status" class="status" aria-live="polite"></span>
  </div>

  <div id="error" class="error" style="display:none"></div>

  <div class="layout">
    <section class="card" id="listCard">
      <div class="cardhead"><h2>Oportunidades BMC</h2><span id="bmcCount" class="count"></span></div>
      <div id="bmcList" class="list"><div class="empty">Cargando oportunidades…</div></div>
    </section>

    <section class="card detailcard" id="detailCard" aria-live="polite">
      <div id="rightPanel"><div class="empty">Seleccione una oportunidad de la lista para ver la negociación, los documentos y las empresas con antecedentes en SECOP II.</div></div>
    </section>
  </div>
</main>
<footer class="site-credit">Una iniciativa de <strong>Alejandro Acuña</strong> <span aria-hidden="true">|</span> Desarrollo tecnológico: <strong>Revelco</strong></footer>

<script>
const $ = s => document.querySelector(s);
let bmcRows = [];
let currentCompanyContext = null;
let selectedBmc = null;
let selectionRequestId = 0;
let activeTab = 'negociacion';
const cache = {suppliers:new Map(), detalle:new Map()};
let panelState = null; // {bmc, suppliers, detalle, errSuppliers, errDetalle}

const ETAPAS = [
  ['estudios_entidad','Estudios de la Entidad','Estudios'],
  ['manifestacion_interes','Manifestación de Interés','Manifestación'],
  ['rueda_seleccion','Rueda de Selección','Selección'],
  ['respuesta_observaciones','Respuesta de Observaciones','Observaciones'],
  ['convocatoria_negociacion','Convocatoria Rueda de Negociación','Convocatoria'],
  ['rueda_negociacion','Rueda de Negociación','Rueda'],
  ['seguimiento_negociacion','Seguimiento de la Negociación','Seguimiento']
];
const etapaNombre = Object.fromEntries(ETAPAS.map(e=>[e[0],e[1]]));
const etapaOrden = Object.fromEntries(ETAPAS.map((e,i)=>[e[0],i]));

function bmcKey(r){return String(r?.consecutivo || r?.id_bmc || '');}
function esc(v){return String(v ?? '').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));}
function money(v){if(v===null||v===undefined||v==='') return '—'; return new Intl.NumberFormat('es-CO',{style:'currency',currency:'COP',maximumFractionDigits:0}).format(Number(v));}
function date(v){if(!v) return '—'; const s=String(v); const d=/^\d{4}-\d{2}-\d{2}$/.test(s)?new Date(s+'T12:00:00'):new Date(s); return isNaN(d)?esc(v):d.toLocaleDateString('es-CO');}
function setStatus(t){$('#status').textContent=t||'';}
function showError(t){$('#error').style.display=t?'block':'none';$('#error').textContent=t||'';fitLayout();}
// En computador, las dos columnas ocupan justo el alto que queda visible en la pantalla:
// cada una baja con su propia barra y nada queda cortado por debajo.
function fitLayout(){
  const lay=document.querySelector('.layout'); if(!lay) return;
  if(window.matchMedia('(max-width:900px)').matches){lay.style.removeProperty('--avail');return;}
  const top=lay.getBoundingClientRect().top+window.scrollY;
  lay.style.setProperty('--avail',Math.max(480,window.innerHeight-top-16)+'px');
}
window.addEventListener('resize',fitLayout);
function interestLabel(v){return ({interesa:'Me interesa',no_interesa:'No me interesa',pendiente:'Pendiente de definir'})[v] || 'Pendiente de definir';}
function radarClassification(r){const cat=r.categoria_radar||'';const sub=r.subcategoria_radar||'';return cat?(cat+(sub?' / '+sub:'')):'Pendiente de clasificación';}
function isMobile(){return window.matchMedia('(max-width:900px)').matches;}

async function api(path, params={}){
  const q=new URLSearchParams(params);
  const r=await fetch('api_proxy.php?endpoint='+encodeURIComponent(path)+(q.toString()?'&'+q:''));
  const j=await r.json().catch(()=>({error:'Respuesta no válida del servidor'}));
  if(!r.ok || j.error) throw new Error(j.error || 'Error de consulta');
  return j;
}
async function apiPost(path,body){
  const r=await fetch('api_proxy.php?endpoint='+encodeURIComponent(path),{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const j=await r.json().catch(()=>({error:'Respuesta no válida del servidor'}));
  if(!r.ok||j.error) throw new Error(j.error||'Error al guardar');
  return j;
}

/* ---------- Lista de oportunidades ---------- */
function filteredBmcRows(){
  const term=$('#search').value.trim().toLowerCase();
  return bmcRows.filter(r=>!term || [r.consecutivo,r.id_bmc,r.entidad,r.producto,r.estado,r.categoria_origen,r.categoria_radar,r.subcategoria_radar].join(' ').toLowerCase().includes(term));
}
function clearSelectionPanel(message='Seleccione una oportunidad de la lista para ver la negociación, los documentos y las empresas con antecedentes en SECOP II.'){
  selectionRequestId++; selectedBmc=null; currentCompanyContext=null; panelState=null;
  $('#rightPanel').innerHTML=`<div class="empty">${esc(message)}</div>`;
}
function handleSearchChange(){
  const visible=filteredBmcRows();
  if(selectedBmc && !visible.some(r=>bmcKey(r)===bmcKey(selectedBmc))) clearSelectionPanel('La oportunidad seleccionada no coincide con la búsqueda actual. Seleccione otra de la lista.');
  renderBmc();
}
function populateStates(states){
  const s=$('#state'); const actual=s.value; s.innerHTML='<option value="">Todos</option>';
  (states||[]).forEach(x=>{const o=document.createElement('option');o.value=x.estado||'';o.textContent=(x.estado||'Sin estado')+' ('+x.total+')';s.appendChild(o);});
  s.value=actual;
}
function renderBmc(){
  const rows=filteredBmcRows();
  $('#bmcCount').textContent=rows.length+' oportunidades';
  const el=$('#bmcList');
  if(!rows.length){el.innerHTML='<div class="empty">No hay oportunidades para este filtro.</div>';return;}
  el.innerHTML=rows.map((r,i)=>{
    const identificada=Number(r.etapa_identificada)===1;
    return `<button type="button" class="item ${selectedBmc && bmcKey(selectedBmc)===bmcKey(r)?'active':''}" data-i="${i}">
      <div class="title">${esc(r.producto||'Sin producto')}</div>
      <div class="ent">${esc(r.entidad||'Entidad no disponible')}</div>
      <div class="row"><span class="badge stage ${identificada?'':'unknown'}">${esc(r.estado_negociacion||'Etapa no identificada')}</span><span class="badge int-${esc(r.interes_comercial||'pendiente')}">${esc(interestLabel(r.interes_comercial))}</span></div>
      <div class="row"><b>${money(r.presupuesto)}</b> · N.º ${esc(r.consecutivo||r.id_bmc||'—')} · Apertura ${date(r.fecha_apertura)}</div>
    </button>`;}).join('');
  [...el.querySelectorAll('.item')].forEach((node,idx)=>node.onclick=()=>selectBmc(rows[idx]));
}
async function loadBmc(){
  setStatus('Consultando BMC…'); showError('');
  $('#bmcList').innerHTML='<div class="empty">Cargando…</div>';
  try{
    const data=await api('bmc_full',{state:$('#state').value,interes:$('#interest').value});
    populateStates(data.estados_disponibles||[]);
    bmcRows=data.procesos||[];
    renderBmc();
    setStatus('Actualizado '+new Date().toLocaleTimeString('es-CO',{hour:'2-digit',minute:'2-digit'}));
  }catch(e){showError(e.message);$('#bmcList').innerHTML='<div class="empty">No fue posible cargar las oportunidades BMC.</div>';setStatus('');}
}

/* ---------- Panel de la oportunidad ---------- */
function etapaActual(bmc,detalle){
  const cod=detalle?.estado_negociacion?.codigo || bmc?.etapa_codigo_vigente || '';
  return cod in etapaOrden ? cod : '';
}
function stepperHtml(bmc,detalle){
  const actual=etapaActual(bmc,detalle); const idx=actual?etapaOrden[actual]:-1;
  return `<ol class="stepper" aria-label="Etapas de la negociación BMC">${ETAPAS.map(([cod,nombre,corto],i)=>{
    const cls=[i===0?'pre':'', i<idx?'done':'', i===idx?'current':''].join(' ');
    return `<li class="${cls}" title="${esc(nombre)}" ${i===idx?'aria-current="step"':''}>${esc(corto)}</li>`;}).join('')}</ol>
    ${idx<0?'<div class="sub">Etapa actual no identificada todavía.</div>':''}`;
}
function tabCount(n){return n===null||n===undefined?'':`<span class="n">${n}</span>`;}
function renderPanel(){
  const st=panelState; if(!st) return;
  const {bmc,suppliers,detalle}=st;
  const docs=Array.isArray(detalle?.documentos)?detalle.documentos.length:null;
  const emp=suppliers?Number(suppliers.empresas_encontradas||0):null;
  const estado=detalle?.estado_negociacion?.nombre||bmc.estado_negociacion||'Etapa no identificada';
  $('#rightPanel').innerHTML=`
    <div class="summary">
      <button type="button" class="secondary mobile-back" id="mobileBack">← Volver a la lista</button>
      <div class="need">${esc(bmc.producto||'Necesidad no disponible')}</div>
      <div class="sub">${esc(bmc.entidad||'')}</div>
      <div class="facts"><span>Presupuesto <b>${money(bmc.presupuesto)}</b></span><span>N.º <b>${esc(bmc.consecutivo||bmc.id_bmc||'—')}</b></span><span>Apertura <b>${date(bmc.fecha_apertura)}</b></span><span>Etapa <b>${esc(estado)}</b></span></div>
      ${stepperHtml(bmc,detalle)}
    </div>
    <div class="ptabs" role="tablist">
      <button type="button" role="tab" data-tab="negociacion" aria-selected="${activeTab==='negociacion'}">Negociación</button>
      <button type="button" role="tab" data-tab="documentos" aria-selected="${activeTab==='documentos'}">Documentos${tabCount(docs)}</button>
      <button type="button" role="tab" data-tab="empresas" aria-selected="${activeTab==='empresas'}">Empresas SECOP II${tabCount(emp)}</button>
      <button type="button" role="tab" data-tab="ficha" aria-selected="${activeTab==='ficha'}">Clasificación</button>
    </div>
    <div class="pbody" id="pbody" role="tabpanel"></div>`;
  [...document.querySelectorAll('.ptabs button')].forEach(b=>b.onclick=()=>{activeTab=b.dataset.tab;currentCompanyContext=null;renderPanel();});
  $('#mobileBack').onclick=()=>{const it=document.querySelector('.item.active');($('#listCard')).scrollIntoView({behavior:'smooth'});if(it)setTimeout(()=>it.focus({preventScroll:true}),400);};
  renderTab();
}
function renderTab(){
  const st=panelState; const body=$('#pbody'); if(!st||!body) return;
  body.scrollTop=0;
  if(activeTab==='negociacion') body.innerHTML=negociacionHtml(st);
  else if(activeTab==='documentos') body.innerHTML=documentosHtml(st);
  else if(activeTab==='ficha') body.innerHTML=fichaHtml(st.bmc);
  else renderEmpresas(st);
}
function cargando(err,que){return err?`<div class="error">No fue posible cargar ${que}: ${esc(err)}</div>`:`<div class="empty">Cargando ${que}…</div>`;}

function negociacionHtml(st){
  const {detalle,errDetalle,bmc}=st;
  if(!detalle) return cargando(errDetalle,'la negociación');
  const etapas=(Array.isArray(detalle.etapas)?detalle.etapas:[]).slice().sort((a,b)=>(etapaOrden[a.etapa_codigo]??99)-(etapaOrden[b.etapa_codigo]??99));
  const lotes=Array.isArray(detalle.lotes)?detalle.lotes:[];
  const neg=Array.isArray(detalle.negociaciones)?detalle.negociaciones:[];
  const actual=etapaActual(bmc,detalle);
  const filas=etapas.length?etapas.map(e=>`<tr class="${e.etapa_codigo===actual?'current':''}"><td>${esc(e.etapa_nombre||etapaNombre[e.etapa_codigo]||e.etapa_codigo||'Etapa')}</td><td>${date(e.fecha_etapa)}</td><td>${esc(e.numero_boletin||'—')}</td><td class="opt">${date(e.fecha_publicacion)}</td><td class="opt">${esc(e.estado_boletin||'—')}</td></tr>`).join(''):'<tr><td colspan="5">No hay etapas registradas.</td></tr>';
  const negHtml=neg.length?neg.map(n=>`<tr><td>${esc(n.numero_operacion||'—')}</td><td>${date(n.fecha_entrega_final)}</td><td>${esc(n.porcentaje_avance??'—')}</td><td>${esc(n.adiciones??'—')}</td><td>${esc(n.incumplimiento??'—')}</td></tr>`).join(''):'<tr><td colspan="5">Aún no hay datos de seguimiento.</td></tr>';
  const lotesHtml=lotes.length?lotes.map(l=>`<tr><td>${esc(l.numero_lote||'—')}</td><td>${esc(l.descripcion||'—')}</td><td>${esc(l.estado_lote||'—')}</td><td>${esc(l.codigo_operacion||'—')}</td></tr>`).join(''):'<tr><td colspan="4">No hay lotes registrados.</td></tr>';
  return `<h3>Cronología de etapas</h3>
    <div class="tablewrap"><table class="stagetable"><thead><tr><th>Etapa</th><th>Fecha</th><th>Boletín</th><th class="opt">Publicación</th><th class="opt">Estado del boletín</th></tr></thead><tbody>${filas}</tbody></table></div>
    <div class="notice">Los Estudios de la Entidad son antecedentes; la negociación empieza con la Manifestación de Interés.</div>
    <h3>Seguimiento de la negociación</h3>
    <div class="tablewrap"><table><thead><tr><th>Operación</th><th>Entrega final</th><th>Avance</th><th>Adiciones</th><th>Incumplimiento</th></tr></thead><tbody>${negHtml}</tbody></table></div>
    <h3>Lotes</h3>
    <div class="tablewrap"><table><thead><tr><th>Lote</th><th>Descripción</th><th>Estado</th><th>Operación</th></tr></thead><tbody>${lotesHtml}</tbody></table></div>`;
}

function enlaceDoc(d,texto){
  const href=String(d.url_descarga||'');
  const safe=/^https:\/\/bpmapps\.bolsamercantil\.com\.co\//i.test(href)?href:'';
  return safe?`<a class="link" href="${esc(safe)}" target="_blank" rel="noopener">${esc(texto)} ↗</a>`:`<span class="sub">${esc(texto)} (enlace no disponible)</span>`;
}
function documentosHtml(st){
  const {detalle,errDetalle}=st;
  if(!detalle) return cargando(errDetalle,'los documentos');
  const documentos=Array.isArray(detalle.documentos)?detalle.documentos:[];
  if(!documentos.length) return '<div class="empty">No hay documentos registrados para esta oportunidad.</div>';
  const clasificar=d=>{
    const t=(String(d.nombre_documento||'')+' '+String(d.nombre_archivo||'')+' '+String(d.tipo_documento||'')).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
    if(d.etapa_codigo==='estudios_entidad') return 'estudios';
    if(/ficha tecnica.*(bien|producto|servicio)|(bien|producto|servicio).*ficha tecnica/.test(t)) return 'ficha_bienes';
    if(/ficha tecnica.*negociacion|negociacion.*ficha tecnica/.test(t)) return 'ficha_negociacion';
    return '';
  };
  // Agrupa archivos de una misma familia documental y conserva cada versión descargable.
  const nombre=d=>String(d.nombre_documento||d.nombre_archivo||'Documento').replace(/\.[a-z0-9]{2,5}$/i,'').trim();
  const familia=d=>nombre(d).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'')
    .replace(/\b(v\.?\s*)?(segunda\s+)?version(es)?\s+(definitiva|provisional)\b/g,' ').replace(/\bversion\s+(definitiva|provisional)\b/g,' ')
    .replace(/\bv\.?\s*definitiva\b/g,' ').replace(/\banexos?\b/g,' ').replace(/[\s_-]+/g,' ').trim();
  const destacados=[['estudios','Estudios previos y del sector'],['ficha_bienes','Ficha técnica de bienes, productos o servicios'],['ficha_negociacion','Ficha técnica de negociación']].map(([tipo,titulo])=>{
    const enc=documentos.filter(d=>clasificar(d)===tipo); if(!enc.length) return '';
    const grupos=new Map(); enc.forEach(d=>{const k=familia(d)||titulo;if(!grupos.has(k))grupos.set(k,[]);grupos.get(k).push(d);});
    const html=[...grupos.values()].map(arch=>{
      const enlaces=arch.map(d=>enlaceDoc(d,nombre(d))).join('');
      if(arch.length===1) return enlaces;
      const base=nombre(arch[0]).replace(/\b(v\.?\s*)?(segunda\s+)?version(es)?\s+(definitiva|provisional)\b/ig,'').replace(/\banexos?\b/ig,'').replace(/[\s_-]+/g,' ').trim();
      return `<details class="doc-family"><summary>${esc(base||titulo)} <span>${arch.length} archivos / versiones</span></summary><div class="doc-family-files">${enlaces}</div></details>`;
    }).join('');
    return `<div class="featured-group"><span class="featured-label">${titulo}</span>${html}</div>`;
  }).join('');
  // Todos los documentos, agrupados por etapa y del más reciente al más antiguo.
  const porEtapa=new Map();
  documentos.forEach(d=>{const k=d.etapa_codigo||'otros';if(!porEtapa.has(k))porEtapa.set(k,[]);porEtapa.get(k).push(d);});
  const orden=[...porEtapa.keys()].sort((a,b)=>(etapaOrden[b]??-1)-(etapaOrden[a]??-1));
  const grupos=orden.map((k,gi)=>{
    const lista=porEtapa.get(k).slice().sort((a,b)=>String(b.fecha_publicacion||'').localeCompare(String(a.fecha_publicacion||'')));
    return `<details class="stagegroup" ${gi===0?'open':''}><summary>${esc(etapaNombre[k]||'Otros documentos')} <span>(${lista.length})</span></summary>
      <div class="tablewrap"><table><thead><tr><th>Documento</th><th>Publicación</th><th>Archivo</th></tr></thead><tbody>
      ${lista.map(d=>`<tr><td>${esc(d.nombre_documento||d.nombre_archivo||'Documento')}</td><td>${date(d.fecha_publicacion)}</td><td>${enlaceDoc(d,'Descargar')}</td></tr>`).join('')}
      </tbody></table></div></details>`;
  }).join('');
  return `${destacados?`<div class="featured-docs"><h4>Documentos clave</h4>${destacados}</div>`:''}<h3>Todos los documentos por etapa</h3>${grupos}`;
}

function fichaHtml(bmc){
  return `<h3>Clasificación de la oportunidad</h3><dl class="dl">
    <dt>Estado BMC</dt><dd>${esc(bmc.estado||'—')}</dd>
    <dt>Etapa de la negociación</dt><dd>${esc(bmc.estado_negociacion||'Etapa no identificada')}</dd>
    <dt>Boletín actual</dt><dd>${esc(bmc.numero_boletin_actual||'—')} · publicado ${date(bmc.fecha_publicacion_actual)}</dd>
    <dt>Categoría original BMC</dt><dd>${esc(bmc.categoria_origen||'Sin categoría de origen')}</dd>
    <dt>Clasificación comercial Radar</dt><dd>${esc(radarClassification(bmc))}</dd>
    <dt>Interés comercial</dt><dd>${esc(interestLabel(bmc.interes_comercial))}</dd>
    <dt>Confianza de la clasificación</dt><dd>${bmc.confianza!==null&&bmc.confianza!==undefined?esc(bmc.confianza)+' %':'—'}</dd>
    <dt>Estado de la clasificación</dt><dd>${esc(bmc.estado_clasificacion||'Sin clasificar')}</dd>
    <dt>SCB compradora</dt><dd>${esc(bmc.scb_compradora||'—')}</dd>
  </dl><p class="sub" style="margin-top:14px">El interés comercial se cambia en <a class="link" href="categorias.php">Configurar intereses</a>.</p>`;
}

const EMP_PAGINA=50;
function renderEmpresas(st,filtro='',limite=EMP_PAGINA){
  const body=$('#pbody'); const {suppliers:data,errSuppliers,bmc}=st;
  if(!data){body.innerHTML=cargando(errSuppliers,'las empresas de SECOP II');return;}
  const todas=data.empresas||[];
  const term=filtro.trim().toLowerCase();
  const rows=term?todas.filter(c=>[c.empresa,c.nit,c.codigo_proveedor].join(' ').toLowerCase().includes(term)):todas;
  const note=(data.calidad_datos?.empresas_sin_nit||0)>0?`<div class="notice">${data.calidad_datos.empresas_sin_nit} empresas no tienen NIT en SECOP. El Radar puede buscarlas por nombre desde su perfil.</div>`:'';
  body.innerHTML=`<div class="kpis">
      <div class="kpi"><b>${data.empresas_encontradas||0}</b><span>Empresas</span></div>
      <div class="kpi"><b>${data.procesos_unicos||0}</b><span>Procesos SECOP</span></div>
      <div class="kpi"><b>${data.adjudicaciones_unicas||0}</b><span>Adjudicaciones</span></div>
      <div class="kpi"><b>${Number(data.calidad_datos?.empresas_sin_nit||0)}</b><span>Sin NIT</span></div>
    </div>${note}
    <div class="filterrow"><input id="empFiltro" type="search" placeholder="Filtrar por nombre o NIT" value="${esc(filtro)}" aria-label="Filtrar empresas"><span class="count">${rows.length} de ${todas.length}</span></div>
    <div class="sub" style="margin-bottom:8px">Toque una empresa para ver su historial en SECOP II y su perfil.</div>
    <div class="tablewrap"><table><thead><tr><th>Empresa</th><th>NIT</th><th>Procesos</th><th>Valor acumulado</th><th>Última adjudicación</th></tr></thead>
    <tbody>${rows.slice(0,limite).map((c,i)=>`<tr class="company" data-i="${i}" tabindex="0">
      <td><strong>${esc(c.empresa)}</strong><small>${esc(c.codigo_proveedor||'Código no disponible')}</small></td>
      <td>${esc(c.nit||'No disponible')}</td><td>${c.procesos_unicos||0}</td>
      <td class="num">${money(c.valor_total)}</td><td>${date(c.ultima_adjudicacion)}</td></tr>`).join('')||'<tr><td colspan="5">Ninguna empresa coincide con el filtro.</td></tr>'}</tbody></table></div>
    ${rows.length>limite?`<button type="button" class="secondary more" id="empMas">Ver ${Math.min(EMP_PAGINA,rows.length-limite)} más (quedan ${rows.length-limite})</button>`:''}`;
  const inp=$('#empFiltro');
  inp.oninput=()=>{const pos=inp.selectionStart;renderEmpresas(st,inp.value);const n=$('#empFiltro');n.focus();n.setSelectionRange(pos,pos);};
  if($('#empMas')) $('#empMas').onclick=()=>renderEmpresas(st,filtro,limite+EMP_PAGINA);
  [...body.querySelectorAll('.company')].forEach((n,i)=>{
    const abrir=()=>loadDetail(bmc,rows[i],{filtro,limite});
    n.onclick=abrir; n.onkeydown=e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();abrir();}};
  });
}

async function loadCompanies(bmc){
  const requestId=++selectionRequestId;
  const key=bmcKey(bmc);
  const vigente=()=>requestId===selectionRequestId && selectedBmc && bmcKey(selectedBmc)===key;
  selectedBmc=bmc; currentCompanyContext=null; renderBmc();
  activeTab='negociacion';
  panelState={bmc,suppliers:cache.suppliers.get(key)||null,detalle:cache.detalle.get(key)||null,errSuppliers:'',errDetalle:''};
  renderPanel();
  showError('');
  if(isMobile()) $('#detailCard').scrollIntoView({behavior:'smooth'});
  const consecutivo=String(bmc?.consecutivo||'').trim();
  const pDetalle=panelState.detalle?Promise.resolve():(consecutivo
    ? api('bmc_full',{consecutivo}).then(d=>{const det=d.detalle_complementario||d; if(d.estado_negociacion && !det.estado_negociacion) det.estado_negociacion=d.estado_negociacion; cache.detalle.set(key,det); if(vigente()){panelState.detalle=det;renderPanel();}})
      .catch(e=>{if(vigente()){panelState.errDetalle=e.message||'Error de consulta';renderPanel();}})
    : Promise.resolve().then(()=>{panelState.errDetalle='este registro no tiene consecutivo BMC';renderPanel();}));
  const pSup=panelState.suppliers?Promise.resolve():api('suppliers',{modo:'resumen',necesidad:bmc.producto||''})
    .then(d=>{cache.suppliers.set(key,d); if(vigente()){panelState.suppliers=d; if(!currentCompanyContext) renderPanel(); else updateEmpCount();}})
    .catch(e=>{if(vigente()){panelState.errSuppliers=e.message||'Error de consulta'; if(!currentCompanyContext) renderPanel();}});
  setStatus('Consultando BMC y SECOP II…');
  await Promise.all([pDetalle,pSup]);
  if(vigente()) setStatus('Oportunidad cargada');
}
function updateEmpCount(){const b=document.querySelector('.ptabs button[data-tab="empresas"]');if(b&&panelState?.suppliers)b.innerHTML='Empresas SECOP II'+tabCount(Number(panelState.suppliers.empresas_encontradas||0));}

/* ---------- Empresa: historial SECOP II y perfil ---------- */
async function loadDetail(bmc,company,volver={}){
  currentCompanyContext={bmc,company};
  const body=$('#pbody');
  body.innerHTML='<div class="empty">Consultando procesos de la empresa…</div>';
  setStatus('Cargando empresa…');
  try{
    const p={modo:'detalle',necesidad:bmc.producto||''};
    if(company.nit) p.nit=company.nit; else if(company.codigo_proveedor) p.codigo_proveedor=company.codigo_proveedor; else p.empresa=company.empresa;
    const data=await api('suppliers',p);
    if(!currentCompanyContext || currentCompanyContext.company!==company) return;
    currentCompanyContext={bmc,company:{...company,nit:data.nit||company.nit,empresa:data.empresa||company.empresa,codigo_proveedor:data.codigo_proveedor||company.codigo_proveedor}};
    const procs=data.procesos||[];
    body.innerHTML=`
      <button class="secondary back" id="backCompanies" type="button">← Volver a la lista de empresas</button>
      <div class="need">${esc(data.empresa||company.empresa)}</div>
      <div class="sub">NIT: <b id="historyCompanyNit">${esc(data.nit||company.nit||'No disponible')}</b> · Código proveedor: ${esc(data.codigo_proveedor||company.codigo_proveedor||'No disponible')}</div>
      <div class="tabs"><button id="showHistory" class="active" type="button">Historial SECOP II (${data.procesos_unicos||0})</button><button id="showProfile" class="secondary" type="button">Perfil empresarial</button></div>
      <div id="detailContent"><div class="kpis"><div class="kpi"><b>${data.procesos_unicos||0}</b><span>Procesos únicos</span></div><div class="kpi"><b>${money(data.valor_total)}</b><span>Valor sumado según regla del API</span></div><div class="kpi"><b>${data.contratos_sin_fecha_adjudicacion||0}</b><span>Sin fecha de adjudicación</span></div><div class="kpi"><b>${data.contratos_encontrados||0}</b><span>Procesos encontrados</span></div></div>
      ${procs.length?procs.map(p=>`<div class="process">
        <h4>${esc(p.procedimiento||'Proceso SECOP')}</h4>
        <div class="grid">
          <div>Entidad<br><span class="value">${esc(p.entidad||'—')}</span></div>
          <div>Adjudicación<br><span class="value">${date(p.fecha_adjudicacion)}</span></div>
          <div>ID proceso<br><span class="value">${esc(p.id_proceso||p.referencia||'—')}</span></div>
          <div>Valor adjudicación<br><span class="value">${p.valor_adjudicacion!==null?money(p.valor_adjudicacion):'Varios valores / no consolidado'}</span></div>
        </div>
        ${p.objeto?`<div class="sub" style="margin-top:7px">${esc(p.objeto)}</div>`:''}
        ${p.url?`<div style="margin-top:8px"><a class="link" href="${esc(p.url)}" target="_blank" rel="noopener">Ver proceso en SECOP ↗</a></div>`:''}
      </div>`).join(''):'<div class="empty">No se encontraron procesos.</div>'}</div>`;
    const historyHtml=$('#detailContent').innerHTML;
    $('#backCompanies').onclick=()=>{currentCompanyContext=null;renderEmpresas(panelState,volver.filtro||'',volver.limite||EMP_PAGINA);};
    $('#showHistory').onclick=()=>{
      $('#showHistory').classList.add('active'); $('#showHistory').classList.remove('secondary');
      $('#showProfile').classList.remove('active'); $('#showProfile').classList.add('secondary');
      $('#detailContent').innerHTML=historyHtml;
      const nitHeader=$('#historyCompanyNit'); const nitGuardado=String(currentCompanyContext?.company?.nit||'').trim();
      if(nitHeader && nitGuardado) nitHeader.textContent=nitGuardado;
    };
    $('#showProfile').onclick=()=>showCompanyProfile(currentCompanyContext.company);
    body.scrollTop=0;
    setStatus('Empresa cargada');
  }catch(e){body.innerHTML=`<div class="error">No fue posible cargar la empresa: ${esc(e.message)}</div><button type="button" class="secondary" id="backCompanies">← Volver a la lista de empresas</button>`;$('#backCompanies').onclick=()=>{currentCompanyContext=null;renderEmpresas(panelState);};setStatus('');}
}

const profileFields=[
  ['razon_social','Razón social','text'],['representante_legal','Representante legal','text'],
  ['correo_contacto','Correo de contacto','email'],['telefono_contacto','Teléfono de contacto','text'],
  ['direccion','Dirección','text'],['sitio_web','Sitio web','url'],
  ['camara_comercio','Cámara de Comercio','text'],['matricula_mercantil','Matrícula mercantil','text'],
  ['estado_registro','Estado de registro','text'],['fuente_datos','Fuente de los datos','text'],
  ['estado_verificacion','Estado de verificación','select',['pendiente','verificado','requiere_revision']],
  ['estado_comercial','Estado comercial','select',['identificada','contacto_pendiente','contactada','en_negociacion','descartada']],
  ['observaciones','Observaciones','textarea']
];
function profileInput(field,value){
  const [key,label,type,options]=field; const val=esc(value??'');
  if(type==='select') return `<div><label for="pf_${key}">${label}</label><select id="pf_${key}" name="${key}">${options.map(o=>`<option value="${o}" ${String(value|| (key==='estado_verificacion'?'pendiente':'identificada'))===o?'selected':''}>${({'pendiente':'Pendiente','verificado':'Verificado','requiere_revision':'Requiere revisión','identificada':'Identificada','contacto_pendiente':'Contacto pendiente','contactada':'Contactada','en_negociacion':'En negociación','descartada':'Descartada'})[o]||o}</option>`).join('')}</select></div>`;
  if(type==='textarea') return `<div class="full"><label for="pf_${key}">${label}</label><textarea id="pf_${key}" name="${key}">${val}</textarea></div>`;
  return `<div class="${key==='fuente_datos'?'full':''}"><label for="pf_${key}">${label}</label><input id="pf_${key}" name="${key}" type="${type}" value="${val}" ${key==='razon_social'?'required':''}></div>`;
}
async function showCompanyProfile(company){
  $('#showHistory')?.classList.remove('active'); $('#showHistory')?.classList.add('secondary');
  $('#showProfile')?.classList.add('active'); $('#showProfile')?.classList.remove('secondary');
  const rawNit=String(company.nit||'').trim();
  const nit=rawNit.replace(/[.\s]/g,'');
  const hasNit=/^\d{5,15}(-\d)?$/.test(nit) && !/no disponible/i.test(nit);
  const root=$('#detailContent');
  if(!root) return;
  root.innerHTML='<div class="empty">Consultando ficha empresarial…</div>';
  if(!hasNit){
    const nombreInicial=String(company.empresa||'').trim();
    root.innerHTML=`<div class="need">Identificar empresa</div>
      <div class="notice">Esta empresa no tiene un NIT disponible en los antecedentes consultados. Buscaremos posibles coincidencias en SECOP II por razón social. Los resultados no se asociarán automáticamente: debes seleccionar la empresa correcta.</div>
      <form id="searchCompanyByName"><div class="profile-form">
        <div class="full"><label for="companyNameSearch">Razón social para buscar</label><input id="companyNameSearch" name="nombre" type="text" value="${esc(nombreInicial)}" minlength="4" required></div>
      </div><div class="actions"><button id="searchCompanyButton" type="submit">Buscar en proveedores SECOP II</button><button type="button" class="secondary" id="cancelNameSearch">Volver al historial</button></div></form>
      <div id="nameSearchResults" aria-live="polite"></div>`;
    $('#cancelNameSearch').onclick=()=>$('#showHistory').click();
    $('#searchCompanyByName').onsubmit=async ev=>{
      ev.preventDefault();
      const button=$('#searchCompanyButton'); const nombre=$('#companyNameSearch').value.trim();
      if(nombre.length<4) return;
      button.disabled=true; button.textContent='Buscando…';
      const results=$('#nameSearchResults');
      results.innerHTML='<div class="empty">Consultando proveedores registrados…</div>';
      try{
        const found=await api('company_profile',{nombre});
        const candidates=found.resultados||[];
        if(!candidates.length){results.innerHTML='<div class="notice">No encontramos coincidencias suficientes en el registro de proveedores. No se creó ninguna ficha ni se asignó un NIT.</div>';return;}
        results.innerHTML=`<div class="sub" style="margin:12px 0">Se encontraron ${candidates.length} posible(s) coincidencia(s). Verifica razón social y NIT antes de continuar.</div>
          <div class="tablewrap"><table><thead><tr><th>Razón social registrada</th><th>NIT</th><th>Representante legal</th><th>Municipio / departamento</th><th>Acción</th></tr></thead><tbody>
          ${candidates.map((c,i)=>`<tr><td><strong>${esc(c.razon_social)}</strong><small>Código: ${esc(c.codigo_proveedor||'No disponible')}</small></td>
          <td>${esc(c.nit||'No disponible')}</td><td>${esc(c.representante_legal||'No disponible')}</td><td>${esc(c.direccion||'No disponible')}</td>
          <td><button type="button" class="chooseNameCandidate" data-i="${i}">Seleccionar</button></td></tr>`).join('')}
          </tbody></table></div>`;
        [...results.querySelectorAll('.chooseNameCandidate')].forEach((btn,i)=>btn.onclick=()=>{
          const c=candidates[i];
          // Conservar la empresa identificada en el contexto actual, para que
          // al volver a «Perfil empresarial» no se use el objeto original sin NIT.
          const empresaIdentificada={...(currentCompanyContext?.company||{}),nit:c.nit,empresa:c.razon_social,codigo_proveedor:c.codigo_proveedor||currentCompanyContext?.company?.codigo_proveedor||''};
          if(currentCompanyContext) currentCompanyContext={...currentCompanyContext,company:{...currentCompanyContext.company,...empresaIdentificada}};
          showCompanyProfile(empresaIdentificada);
        });
      }catch(err){results.innerHTML=`<div class="error">${esc(err.message||'No fue posible buscar la empresa.')}</div>`;}
      finally{button.disabled=false;button.textContent='Buscar en proveedores SECOP II';}
    };
    return;
  }
  try{
    const data=await api('company_profile',{nit});
    const empresa=data.encontrado?data.empresa:{};
    const values={...empresa,nit,razon_social:empresa.razon_social||company.empresa||''};
    root.innerHTML=`<div class="need">Perfil empresarial</div><div class="sub">Los datos se guardan en el Radar. Registra la fuente y deja en estado pendiente la información que aún no esté verificada.</div>
      <div id="profileMessage" aria-live="polite"></div>
      <form id="companyProfileForm"><div class="profile-form">
      <div><label for="pf_nit">NIT</label><input id="pf_nit" name="nit" value="${esc(nit)}" readonly></div>
      ${profileFields.map(f=>profileInput(f,values[f[0]])).join('')}
      </div><div class="actions"><button type="submit" id="saveProfile">Guardar ficha</button><button type="button" class="secondary" id="cancelProfile">Volver al historial</button></div></form>
      <section class="informa-box" id="informaBox" aria-live="polite"></section>`;
    $('#cancelProfile').onclick=()=>$('#showHistory').click();
    initInforma(nit);
    $('#companyProfileForm').onsubmit=async ev=>{
      ev.preventDefault(); const button=$('#saveProfile'); button.disabled=true; button.textContent='Guardando…';
      const form=new FormData(ev.currentTarget); const payload={nit, codigo_proveedor:String(company.codigo_proveedor||currentCompanyContext?.company?.codigo_proveedor||'').trim()};
      for(const f of profileFields) payload[f[0]]=String(form.get(f[0])||'').trim();
      try{
        const result=await apiPost('company_profile',payload);
        const msg=$('#profileMessage'); msg.className='profile-message ok'; msg.textContent=result.mensaje||'Ficha guardada correctamente.';
        setStatus('Perfil empresarial guardado');
      }catch(err){const msg=$('#profileMessage');msg.className='profile-message bad';msg.textContent=err.message||'No fue posible guardar la ficha.';}
      finally{button.disabled=false;button.textContent='Guardar ficha';}
    };
  }catch(e){root.innerHTML=`<div class="error">No fue posible consultar el perfil: ${esc(e.message)}</div><button type="button" class="secondary" id="retryProfile">Reintentar</button>`;$('#retryProfile').onclick=()=>showCompanyProfile(company);}
}
/* ---------- Piloto Informa Colombia ---------- */
const informaEtiquetas={razon_social:'Razón social',representante_legal:'Representante legal',correo_contacto:'Correo',telefono_contacto:'Teléfono',direccion:'Dirección',sitio_web:'Sitio web',camara_comercio:'Cámara de Comercio',matricula_mercantil:'Matrícula mercantil',estado_registro:'Estado de registro'};
function informaAviso(t){return t?`<div class="informa-warn"><strong>Solo para pruebas.</strong> ${esc(t)}</div>`:'';}
function informaResumen(data){
  const r=data.resumen||{}; const campos=r.campos||{}; const extra=r.extra||{};
  const filas=[...Object.entries(campos).map(([k,v])=>[informaEtiquetas[k]||k,v]),...Object.entries(extra)];
  if(!filas.length) return '<div class="notice">El informe no trajo datos de identificación.</div>';
  return `${informaAviso(data.aviso)}<div class="sub">Informe ${esc(data.producto||'')} · ${esc(data.fecha||'')} · ambiente: ${esc(data.ambiente||'')}</div>
    <dl class="informa-data">${filas.map(([k,v])=>`<dt>${esc(k)}</dt><dd>${esc(v)}</dd>`).join('')}</dl>
    <div class="actions"><button type="button" id="informaUsar">Usar estos datos en los campos vacíos</button></div>`;
}
function informaConectarUsar(data){
  const b=$('#informaUsar'); if(!b) return;
  b.onclick=()=>{
    const campos=data.resumen?.campos||{}; let n=0;
    for(const [k,v] of Object.entries(campos)){const el=$('#pf_'+k); if(el && !el.value.trim()){el.value=v;n++;}}
    const f=$('#pf_fuente_datos'); const fuente=data.ambiente==='produccion'?'Informa Colombia':'Informa Colombia (prueba, no verificar con esto)';
    if(f && !f.value.includes('Informa')) f.value=f.value.trim()?f.value.trim()+' · '+fuente:fuente;
    const ev=$('#pf_estado_verificacion'); if(ev && data.ambiente!=='produccion') ev.value='pendiente';
    b.textContent=n?`Listo: se llenaron ${n} campo(s). Revisa y pulsa «Guardar ficha».`:'No había campos vacíos para llenar.'; b.disabled=true;
  };
}
async function initInforma(nit){
  const box=$('#informaBox'); if(!box) return;
  box.innerHTML='<h3>Informa Colombia <span class="pill">piloto</span></h3><div id="informaBody"><div class="empty">Revisando si ya hay un informe guardado…</div></div>';
  const body=$('#informaBody');
  const buscarBtn='<div class="actions"><button type="button" class="secondary" id="informaBuscar">Buscar esta empresa en Informa</button></div><div id="informaResultados"></div>';
  try{
    const g=await api('informa',{accion:'guardado',nit});
    body.innerHTML=g.encontrado?informaResumen(g)+buscarBtn:`${informaAviso(g.aviso)}<div class="sub">Aún no hay informe de Informa para este NIT.</div>`+buscarBtn;
    if(g.encontrado) informaConectarUsar(g);
  }catch(e){body.innerHTML=`<div class="notice">${esc(e.message)}</div>`;return;}
  $('#informaBuscar').onclick=async ()=>{
    const out=$('#informaResultados'); out.innerHTML='<div class="empty">Buscando en Informa…</div>';
    try{
      const r=await api('informa',{accion:'buscar',q:nit});
      const lista=r.resultados||[];
      if(!lista.length){out.innerHTML='<div class="notice">Informa no encontró empresas con este NIT.</div>';return;}
      out.innerHTML=`<table><thead><tr><th>Empresa en Informa</th><th>Código ICI</th><th>Acción</th></tr></thead><tbody>${lista.map((c,i)=>`<tr><td><strong>${esc(c.razon_social)}</strong></td><td>${esc(c.ici)}</td><td><button type="button" class="informaPedir" data-i="${i}">Pedir informe abreviado</button></td></tr>`).join('')}</tbody></table>`;
      [...out.querySelectorAll('.informaPedir')].forEach(btn=>btn.onclick=async ()=>{
        const c=lista[btn.dataset.i];
        if(!confirm(`¿Pedir a Informa el informe abreviado de ${c.razon_social}?\n\nPuede gastar una consulta del plan de Informa.`)) return;
        btn.disabled=true; btn.textContent='Pidiendo…';
        try{
          const inf=await apiPost('informa',{accion:'informe',ici:c.ici,nit,producto:'IA-01'});
          body.innerHTML=informaResumen(inf); informaConectarUsar(inf);
        }catch(err){btn.disabled=false;btn.textContent='Pedir informe abreviado';out.insertAdjacentHTML('beforeend',`<div class="error">${esc(err.message)}</div>`);}
      });
    }catch(e){out.innerHTML=`<div class="error">${esc(e.message)}</div>`;}
  };
}

async function selectBmc(r){await loadCompanies(r);}
async function refreshBmc(){clearSelectionPanel();await loadBmc();}
$('#state').onchange=refreshBmc;
$('#interest').onchange=refreshBmc;
$('#search').oninput=handleSearchChange;
$('#reload').onclick=()=>{cache.suppliers.clear();cache.detalle.clear();loadBmc();};
fitLayout();
loadBmc();
</script>
<script src="recorrido.js" defer></script></body>
</html>
