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
header{background:linear-gradient(135deg,var(--navy),#174b72);color:#fff;padding:24px 28px}
header .wrap{max-width:1400px;margin:auto}
.header-row{display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap}
.header-copy h1{margin:0;font-size:27px}
.header-copy p{margin:7px 0 0;color:#d8e8f5}
.header-credit{margin:9px 0 0!important;font-size:12px;color:#b9d5e8!important;letter-spacing:.02em}
.header-credit strong{color:#fff}
.site-credit{max-width:1400px;margin:0 auto;padding:14px 20px 22px;text-align:center;color:var(--muted);font-size:12px}
.site-credit strong{color:var(--navy)}
.admin-link{display:inline-flex;align-items:center;justify-content:center;padding:11px 16px;border:1px solid rgba(255,255,255,.45);border-radius:9px;background:#fff;color:var(--navy);font-size:13px;font-weight:800;text-decoration:none;white-space:nowrap}
.admin-link:hover{background:#eaf4ff}
.header-actions{display:flex;gap:9px;flex-wrap:wrap;align-items:center}.market-link{display:inline-flex;align-items:center;justify-content:center;padding:11px 14px;border:1px solid rgba(255,255,255,.42);border-radius:9px;background:rgba(255,255,255,.12);color:#fff;font-size:13px;font-weight:800;text-decoration:none;white-space:nowrap}.market-link:hover{background:rgba(255,255,255,.22)}.pilot-link{background:var(--cyan);border-color:var(--cyan)}.pilot-link:hover{background:#178f8f}.stage-badge{display:inline-block;padding:4px 9px;border-radius:7px;background:#e7f5f1;color:#12664b;font-size:11px;font-weight:800;margin-top:7px}.stage-unknown{background:#fff4df;color:#875b10}.featured-docs{border:1px solid var(--line);border-radius:10px;padding:13px 15px;margin:12px 0;background:#f8fbff}.featured-docs h4{margin:0 0 10px;font-size:13px;font-weight:650;color:var(--navy)}.featured-docs .featured-group{margin:10px 0 12px}.featured-docs .featured-group:last-child{margin-bottom:2px}.featured-docs .featured-label{display:block;margin:0 0 5px;font-size:12px;font-weight:600;color:#42536b}.featured-docs a{display:block;margin:5px 0;font-size:12px;line-height:1.45;font-weight:500;color:#1769aa}.section-note{font-size:11px;color:var(--muted);margin:5px 0 10px}.doc-family{margin:5px 0 7px;padding:5px 8px;border-left:2px solid #dce7f3;background:#fff;border-radius:5px}.doc-family summary{cursor:pointer;color:#31516f;font-size:12px;font-weight:550;line-height:1.45}.doc-family summary span{color:var(--muted);font-size:11px;font-weight:400;margin-left:5px}.doc-family-files{padding:5px 0 2px 10px}.doc-family-files a{margin:5px 0}
@media(max-width:600px){.header-row{align-items:flex-start}.admin-link{width:100%}}
.wrap{max-width:1400px;margin:0 auto;padding:20px}
.toolbar{display:flex;gap:12px;align-items:end;flex-wrap:wrap;background:var(--card);border:1px solid var(--line);border-radius:14px;padding:16px;margin-bottom:18px}
.field{min-width:250px;flex:1}.field.small{flex:0 0 260px} label{display:block;font-size:12px;font-weight:700;color:var(--muted);margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em}
select,input{width:100%;padding:11px 12px;border:1px solid var(--line);border-radius:9px;background:#fff;font-size:14px;color:var(--text)}
button{border:0;border-radius:9px;padding:11px 15px;font-weight:700;cursor:pointer;background:var(--blue);color:#fff}button.secondary{background:#e9eef5;color:var(--navy)}button:disabled{opacity:.55;cursor:not-allowed}
.layout{display:grid;grid-template-columns:minmax(430px,1fr) minmax(430px,1.15fr);gap:18px}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;overflow:hidden;box-shadow:0 2px 10px rgba(16,35,63,.04)}
.cardhead{padding:16px 18px;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;gap:12px;align-items:center}.cardhead h2{font-size:17px;margin:0}.count{font-size:12px;color:var(--muted)}
.list{max-height:670px;overflow:auto}.item{padding:15px 18px;border-bottom:1px solid #edf1f6;cursor:pointer}.item:hover{background:#f8fbff}.item.active{background:#eef7ff;border-left:4px solid var(--blue);padding-left:14px}
.item .title{font-weight:750;font-size:15px;line-height:1.35}.meta{font-size:12px;color:var(--muted);margin-top:5px;line-height:1.45}.badge{display:inline-block;padding:3px 8px;border-radius:20px;background:#eaf4ff;color:#15558b;font-size:11px;font-weight:700;margin-right:5px}
.detail{padding:18px}.empty{padding:55px 25px;text-align:center;color:var(--muted)}
.need{font-size:20px;font-weight:800;line-height:1.3;margin-bottom:8px}.sub{color:var(--muted);font-size:13px;line-height:1.5}
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:9px;margin:15px 0}.kpi{background:#f7f9fc;border:1px solid var(--line);border-radius:10px;padding:10px}.kpi b{display:block;font-size:18px}.kpi span{font-size:11px;color:var(--muted)}
table{width:100%;border-collapse:collapse;font-size:12px}th,td{padding:10px 8px;border-bottom:1px solid #edf1f6;text-align:left;vertical-align:top}th{font-size:11px;text-transform:uppercase;color:var(--muted);background:#f8fafc}td.num{text-align:right;white-space:nowrap}
.company{cursor:pointer}.company:hover{background:#f8fbff}.company strong{font-size:13px}.company small{display:block;color:var(--muted);margin-top:3px}
.back{margin-bottom:12px}.process{border:1px solid var(--line);border-radius:11px;padding:13px;margin-bottom:10px}.process h3{font-size:14px;margin:0 0 6px}.process .grid{display:grid;grid-template-columns:1fr 1fr;gap:5px 15px;font-size:12px;color:var(--muted)}.process .value{font-weight:800;color:var(--text)}a.link{color:var(--blue);font-weight:700;text-decoration:none}a.link:hover{text-decoration:underline}
.status{font-size:12px;color:var(--muted);margin-left:auto}.error{background:#fff2f0;border:1px solid #f5c2c0;color:var(--danger);padding:12px;border-radius:9px;margin:12px 0;font-size:13px}
.notice{background:#fff9e8;border:1px solid #f1d38a;color:#7a5613;padding:11px 12px;border-radius:9px;font-size:12px;margin-bottom:12px}
.profile-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:14px}.profile-form .full{grid-column:1/-1}.profile-form label{margin-bottom:5px}.profile-form input,.profile-form select,.profile-form textarea{width:100%;padding:10px;border:1px solid var(--line);border-radius:8px;font:inherit;font-size:13px}.profile-form textarea{min-height:76px;resize:vertical}.actions{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.tabs{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.tabs button.active{background:var(--navy)}.profile-message{padding:10px;border-radius:8px;margin:10px 0;font-size:13px}.profile-message.ok{background:#e8f7ef;color:#176344}.profile-message.bad{background:#fff2f0;color:#b42318}@media(max-width:600px){.profile-form{grid-template-columns:1fr}.profile-form .full{grid-column:auto}}.informa-box{margin-top:18px;padding:14px;border:1px solid var(--line);border-radius:10px;background:#f7fbfc}.informa-box h3{margin:0 0 8px;font-size:15px;color:var(--navy)}.informa-box .pill{font-size:11px;background:#1aa6a6;color:#fff;border-radius:10px;padding:2px 8px;vertical-align:middle}.informa-warn{background:#fff7e0;border:1px solid #e9c46a;color:#6b4e00;padding:10px;border-radius:8px;margin:8px 0;font-size:13px}.informa-data{display:grid;grid-template-columns:minmax(120px,30%) 1fr;gap:4px 12px;font-size:13px;margin:10px 0}.informa-data dt{color:#5b6b7f}.informa-data dd{margin:0;word-break:break-word}@media(max-width:600px){.informa-data{grid-template-columns:1fr}.informa-data dd{margin-bottom:6px}}
@media(max-width:900px){.layout{grid-template-columns:1fr}.list{max-height:450px}.kpis{grid-template-columns:repeat(2,1fr)}} 
</style>
</head>
<body>
<header>
  <div class="wrap header-row">
    <div class="header-copy">
      <h1>Radar BMC–SECOP</h1>
      <p>Oportunidades BMC → necesidad → proveedores con antecedentes en SECOP II</p>
      <p class="header-credit">Una iniciativa de <strong>Alejandro Acuña</strong> · Tecnología desarrollada por <strong>Revelco</strong></p>
    </div>
    <div class="header-actions">
      <a class="market-link" href="https://www.bolsamercantil.com.co/negociaciones-en-el-mcp" target="_blank" rel="noopener">Estado de las Negociaciones BMC ↗</a>
      <a class="market-link" href="https://bpmapps.bolsamercantil.com.co/transparencia/Transparencia.aspx" target="_blank" rel="noopener">Portal de Transparencia BMC ↗</a>
      <a class="market-link pilot-link" href="piloto-informa.php">Piloto Informa</a>
      <a class="admin-link" href="categorias.php">Configurar intereses comerciales</a>
    </div>
  </div>
</header>
<main class="wrap">
  <div class="toolbar">
    <div class="field small"><label>Estado BMC</label><select id="state"><option value="">Cargando…</option></select></div>
    <div class="field small"><label>Interés comercial</label><select id="interest"><option value="">Todas las categorías</option><option value="interesa">Me interesa</option><option value="no_interesa">No me interesa</option><option value="pendiente">Pendiente de definir</option></select></div>
    <div class="field"><label>Buscar oportunidad</label><input id="search" placeholder="Entidad, producto, consecutivo…"></div>
    <button id="reload">Actualizar</button>
    <span id="status" class="status"></span>
  </div>

  <div id="error" class="error" style="display:none"></div>

  <div class="layout">
    <section class="card">
      <div class="cardhead"><h2>Oportunidades BMC</h2><span id="bmcCount" class="count"></span></div>
      <div id="bmcList" class="list"><div class="empty">Cargando oportunidades…</div></div>
    </section>

    <section class="card">
      <div class="cardhead"><h2 id="rightTitle">Resultado Radar</h2><span id="rightCount" class="count"></span></div>
      <div id="rightPanel" class="detail"><div class="empty">Seleccione una oportunidad BMC para consultar empresas con antecedentes en SECOP II.</div></div>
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

function bmcKey(r){return String(r?.consecutivo || r?.id_bmc || '');}
function filteredBmcRows(){
  const term=$('#search').value.trim().toLowerCase();
  return bmcRows.filter(r=>{
    if(!term) return true;
    return [r.consecutivo,r.id_bmc,r.entidad,r.producto,r.estado,r.categoria_origen,r.categoria_radar,r.subcategoria_radar].join(' ').toLowerCase().includes(term);
  });
}
function clearSelectionPanel(message='Seleccione una oportunidad BMC para consultar empresas con antecedentes en SECOP II.'){
  selectionRequestId++;
  selectedBmc=null;
  currentCompanyContext=null;
  $('#rightTitle').textContent='Resultado Radar';
  $('#rightCount').textContent='';
  $('#rightPanel').innerHTML=`<div class="empty">${esc(message)}</div>`;
}
function handleSearchChange(){
  const visible=filteredBmcRows();
  if(selectedBmc && !visible.some(r=>bmcKey(r)===bmcKey(selectedBmc))) clearSelectionPanel('La oportunidad seleccionada no coincide con la búsqueda actual. Seleccione una oportunidad de la lista.');
  renderBmc();
}

function esc(v){return String(v ?? '').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));}
function money(v){if(v===null||v===undefined||v==='') return '—'; return new Intl.NumberFormat('es-CO',{style:'currency',currency:'COP',maximumFractionDigits:0}).format(Number(v));}
function date(v){if(!v) return '—'; const d=new Date(v); return isNaN(d)?esc(v):d.toLocaleDateString('es-CO');}
function setStatus(t){$('#status').textContent=t||'';}
function showError(t){$('#error').style.display=t?'block':'none';$('#error').textContent=t||'';}
function interestLabel(v){
  return ({interesa:'Me interesa',no_interesa:'No me interesa',pendiente:'Pendiente de definir'})[v] || 'Pendiente de definir';
}
function radarClassification(r){
  const cat=r.categoria_radar||'';
  const sub=r.subcategoria_radar||'';
  return cat ? (cat+(sub?' / '+sub:'')) : 'Pendiente de clasificación';
}

async function api(path, params={}){
  const q=new URLSearchParams(params);
  const r=await fetch('api_proxy.php?endpoint='+encodeURIComponent(path)+(q.toString()?'&'+q:''));
  const j=await r.json().catch(()=>({error:'Respuesta no válida del servidor'}));
  if(!r.ok || j.error) throw new Error(j.error || 'Error de consulta');
  return j;
}

function populateStates(states){
  const s=$('#state'); s.innerHTML='<option value="">Todos</option>';
  (states||[]).forEach(x=>{
    const o=document.createElement('option'); o.value=x.estado||''; o.textContent=(x.estado||'Sin estado')+' ('+x.total+')'; s.appendChild(o);
  });
}

function renderBmc(){
  const rows=filteredBmcRows();
  $('#bmcCount').textContent=rows.length+' oportunidades';
  const el=$('#bmcList');
  if(!rows.length){el.innerHTML='<div class="empty">No hay oportunidades para este filtro.</div>';return;}
  el.innerHTML=rows.map((r,i)=>`
    <div class="item ${selectedBmc && bmcKey(selectedBmc)===bmcKey(r)?'active':''}" data-i="${i}">
      <div class="title">${esc(r.producto||'Sin producto')}</div>
      <div class="meta">
        <span class="badge">${esc(r.estado||'Sin estado BMC')}</span>
        <span class="badge">${esc(interestLabel(r.interes_comercial))}</span>
        ${esc(r.entidad||'Entidad no disponible')} · Presupuesto: <b>${money(r.presupuesto)}</b>
      </div>
      <div class="stage-badge ${Number(r.etapa_identificada)===1?'':'stage-unknown'}">Estado de la negociación: ${esc(r.estado_negociacion||'Etapa no identificada')}</div>
      <div class="meta"><b>Consecutivo:</b> ${esc(r.consecutivo||r.id_bmc||'—')} · <b>Boletín:</b> ${esc(r.numero_boletin_actual||'—')} · <b>Publicación:</b> ${date(r.fecha_publicacion_actual)}</div>
      <div class="meta"><b>BMC · Categoría original:</b> ${esc(r.categoria_origen||'Sin categoría de origen')}</div>
      <div class="meta"><b>Radar · Clasificación comercial:</b> ${esc(radarClassification(r))}</div>
      <div class="meta">Apertura ${date(r.fecha_apertura)}</div>
    </div>`).join('');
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
    setStatus('BMC actualizado');
  }catch(e){showError(e.message);$('#bmcList').innerHTML='<div class="empty">No fue posible cargar BMC.</div>';setStatus('');}
}

async function loadCompanies(bmc){
  const requestId=++selectionRequestId;
  selectedBmc=bmc; currentCompanyContext=null; renderBmc();
  $('#rightTitle').textContent='Empresas con antecedentes SECOP II';
  $('#rightCount').textContent='';
  $('#rightPanel').innerHTML='<div class="empty">Consultando SECOP II para la necesidad seleccionada…</div>';
  showError(''); setStatus('Consultando SECOP II…');
  try{
    const data=await api('suppliers',{modo:'resumen',necesidad:bmc.producto||''});
    if(requestId!==selectionRequestId || !selectedBmc || bmcKey(selectedBmc)!==bmcKey(bmc)) return;
    $('#rightCount').textContent=(data.empresas_encontradas||0)+' empresas';
    const note=(data.calidad_datos?.empresas_sin_nit||0)>0
      ? `<div class="notice">${data.calidad_datos.empresas_sin_nit} empresas del resultado no tienen NIT disponible en SECOP. El Radar puede abrirlas por nombre cuando sea necesario.</div>`:'';
    const rows=data.empresas||[];
    $('#rightPanel').innerHTML=`
      <div class="need">${esc(bmc.producto||'Necesidad no disponible')}</div>
      <div class="sub"><b>${esc(bmc.entidad||'')}</b> · Presupuesto BMC: <b>${money(bmc.presupuesto)}</b> · Estado: ${esc(bmc.estado||'')}</div>
      <div class="sub" style="margin-top:7px">
        <b>BMC · Categoría original:</b> ${esc(bmc.categoria_origen||'Sin categoría de origen')}<br>
        <b>Radar · Clasificación comercial:</b> ${esc(radarClassification(bmc))}<br>
        <b>Interés comercial:</b> ${esc(interestLabel(bmc.interes_comercial))} ·
        <b>Confianza:</b> ${bmc.confianza!==null&&bmc.confianza!==undefined?esc(bmc.confianza)+'%':'—'} ·
        <b>Estado de clasificación:</b> ${esc(bmc.estado_clasificacion||'Sin clasificar')}
      </div>
      <div class="kpis">
        <div class="kpi"><b>${data.empresas_encontradas||0}</b><span>Empresas</span></div>
        <div class="kpi"><b>${data.procesos_unicos||0}</b><span>Procesos SECOP</span></div>
        <div class="kpi"><b>${data.adjudicaciones_unicas||0}</b><span>Adjudicaciones</span></div>
        <div class="kpi"><b>${Number(data.calidad_datos?.empresas_sin_nit||0)}</b><span>Sin NIT</span></div>
      </div>${note}
      <div style="overflow:auto"><table><thead><tr><th>Empresa</th><th>NIT</th><th>Procesos</th><th>Adjudicaciones</th><th>Valor acumulado consultado</th><th>Última adjudicación</th></tr></thead>
      <tbody>${rows.map((c,i)=>`<tr class="company" data-i="${i}">
        <td><strong>${esc(c.empresa)}</strong><small>${esc(c.codigo_proveedor||'Código no disponible')}</small></td>
        <td>${esc(c.nit||'No disponible')}</td><td>${c.procesos_unicos||0}</td><td>${c.adjudicaciones||0}</td>
        <td class="num">${money(c.valor_total)}</td><td>${date(c.ultima_adjudicacion)}</td>
      </tr>`).join('')}</tbody></table></div>
      <div id="bmcComplementario"><div class="empty">Cargando detalle complementario BMC…</div></div>`;
    [...document.querySelectorAll('.company')].forEach((n,i)=>n.onclick=()=>loadDetail(bmc,rows[i]));
    await loadBmcComplementario(bmc,requestId);
    if(requestId!==selectionRequestId || !selectedBmc || bmcKey(selectedBmc)!==bmcKey(bmc)) return;
    setStatus('SECOP y detalle BMC actualizados');
  }catch(e){if(requestId!==selectionRequestId) return; showError(e.message);$('#rightPanel').innerHTML='<div class="empty">No fue posible consultar proveedores.</div>';setStatus('');}
}


function renderBmcComplementario(detalle,bmc={}){
  const root=$('#bmcComplementario');
  if(!root) return;
  const etapas=Array.isArray(detalle?.etapas)?detalle.etapas:[];
  const documentos=Array.isArray(detalle?.documentos)?detalle.documentos:[];
  const lotes=Array.isArray(detalle?.lotes)?detalle.lotes:[];
  const negociaciones=Array.isArray(detalle?.negociaciones)?detalle.negociaciones:[];
  const etapaNombre={estudios_entidad:'Estudios de la Entidad',manifestacion_interes:'Manifestación de Interés',rueda_seleccion:'Rueda de Selección',respuesta_observaciones:'Respuesta de Observaciones',convocatoria_negociacion:'Convocatoria Rueda de Negociación',rueda_negociacion:'Rueda de Negociación',seguimiento_negociacion:'Seguimiento de la Negociación'};
  const etapaCards=etapas.map(e=>`<div class="process">
    <h3>${esc(e.etapa_nombre||etapaNombre[e.etapa_codigo]||e.etapa_codigo||'Etapa BMC')}</h3>
    <div class="grid">
      <div>Fecha de etapa<br><span class="value">${date(e.fecha_etapa)}</span></div>
      <div>Boletín<br><span class="value">${esc(e.numero_boletin||'—')}</span></div>
      <div>Fecha de publicación<br><span class="value">${date(e.fecha_publicacion)}</span></div>
      <div>Estado del boletín<br><span class="value">${esc(e.estado_boletin||'—')}</span></div>
    </div></div>`).join('');
  const clasificarDocumento=d=>{
    const texto=(String(d.nombre_documento||'')+' '+String(d.nombre_archivo||'')+' '+String(d.tipo_documento||'')).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
    if(d.etapa_codigo==='estudios_entidad') return 'estudios';
    if(/ficha tecnica.*(bien|producto|servicio)|(bien|producto|servicio).*ficha tecnica/.test(texto)) return 'ficha_bienes';
    if(/ficha tecnica.*negociacion|negociacion.*ficha tecnica/.test(texto)) return 'ficha_negociacion';
    return '';
  };
  // Agrupa archivos de una misma familia documental y conserva cada versión descargable.
  const nombreArchivo=d=>String(d.nombre_documento||d.nombre_archivo||'Documento').replace(/\.[a-z0-9]{2,5}$/i,'').trim();
  const familiaDocumento=d=>nombreArchivo(d).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'')
    .replace(/\b(v\.?\s*)?(segunda\s+)?version(es)?\s+(definitiva|provisional)\b/g,' ')
    .replace(/\bversion\s+(definitiva|provisional)\b/g,' ')
    .replace(/\bv\.?\s*definitiva\b/g,' ')
    .replace(/\banexos?\b/g,' ')
    .replace(/[\s_-]+/g,' ').replace(/\s+/g,' ').trim();
  const destacados=[
    ['estudios','Estudios previos y del sector'],
    ['ficha_bienes','Ficha técnica de bienes, productos o servicios'],
    ['ficha_negociacion','Ficha técnica de negociación']
  ].map(([tipo,titulo])=>{
    const encontrados=documentos.filter(d=>clasificarDocumento(d)===tipo);
    if(!encontrados.length) return '';
    const grupos=new Map();
    encontrados.forEach(d=>{
      const key=familiaDocumento(d)||titulo;
      if(!grupos.has(key)) grupos.set(key,[]);
      grupos.get(key).push(d);
    });
    const gruposHtml=[...grupos.values()].map(archivos=>{
      const enlaces=archivos.map(d=>{
        const href=String(d.url_descarga||'');
        const safeHref=/^https:\/\/bpmapps\.bolsamercantil\.com\.co\//i.test(href)?href:'';
        const nombre=nombreArchivo(d);
        return `<a class="link" href="${safeHref?esc(safeHref):'#'}" ${safeHref?'target="_blank" rel="noopener"':'aria-disabled="true"'}>${esc(nombre)} ${safeHref?'↗':'(enlace no disponible)'}</a>`;
      }).join('');
      if(archivos.length===1) return enlaces;
      const base=nombreArchivo(archivos[0]).replace(/\b(v\.?\s*)?(segunda\s+)?version(es)?\s+(definitiva|provisional)\b/ig,'').replace(/\banexos?\b/ig,'').replace(/[\s_-]+/g,' ').trim();
      return `<details class="doc-family"><summary>${esc(base||titulo)} <span>${archivos.length} archivos / versiones</span></summary><div class="doc-family-files">${enlaces}</div></details>`;
    }).join('');
    return `<div class="featured-group"><span class="featured-label">${titulo}</span>${gruposHtml}</div>`;
  }).join('');
  const docsHtml=documentos.length?documentos.map(d=>{
    const label=etapaNombre[d.etapa_codigo]||d.etapa_codigo||'Otros documentos';
    const href=String(d.url_descarga||'');
    const safeHref=/^https:\/\/bpmapps\.bolsamercantil\.com\.co\//i.test(href)?href:'';
    return `<tr><td>${esc(label)}</td><td>${esc(d.nombre_documento||d.nombre_archivo||'Documento')}</td><td>${esc(d.tipo_documento||'—')}</td><td>${date(d.fecha_publicacion)}</td><td>${safeHref?`<a class="link" href="${esc(safeHref)}" target="_blank" rel="noopener">Descargar ↗</a>`:'—'}</td></tr>`;
  }).join(''):'<tr><td colspan="5">No hay documentos registrados.</td></tr>';
  const lotesHtml=lotes.length?lotes.map(l=>`<tr><td>${esc(l.numero_lote||'—')}</td><td>${esc(l.descripcion||'—')}</td><td>${esc(l.estado_lote||'—')}</td><td>${esc(l.codigo_operacion||'—')}</td></tr>`).join(''):'<tr><td colspan="4">No hay lotes registrados.</td></tr>';
  const negHtml=negociaciones.length?negociaciones.map(n=>`<tr><td>${esc(n.numero_operacion||'—')}</td><td>${date(n.fecha_entrega_final)}</td><td>${esc(n.porcentaje_avance??'—')}</td><td>${esc(n.adiciones??'—')}</td><td>${esc(n.incumplimiento??'—')}</td></tr>`).join(''):'<tr><td colspan="5">No hay datos de seguimiento registrados.</td></tr>';
  const consecutivoVista=String(detalle?.consecutivo||bmc?.consecutivo||'');
  const estadoVista=detalle?.estado_negociacion?.nombre||bmc?.estado_negociacion||'Etapa no identificada';
  root.innerHTML=`<section style="margin-top:20px;border-top:2px solid var(--line);padding-top:18px">
    <div class="need">Detalle complementario BMC</div>
    <div class="sub">Consecutivo ${esc(consecutivoVista)} · Estado de la negociación: <b>${esc(estadoVista)}</b></div>
    <div class="notice" style="margin-top:10px">Los Estudios de la Entidad son antecedentes documentales previos; no constituyen un estado de la negociación. La negociación comienza con la Manifestación de Interés.</div>
    ${destacados?`<div class="featured-docs"><h4>Documentos clave de BMC</h4>${destacados}</div>`:''}
    <h3 style="font-size:15px;margin:18px 0 8px">Cronología de etapas</h3>
    ${etapaCards||'<div class="empty">No hay etapas registradas.</div>'}
    <h3 style="font-size:15px;margin:18px 0 8px">Documentos de BMC (${documentos.length})</h3>
    <div style="overflow:auto"><table><thead><tr><th>Etapa</th><th>Documento</th><th>Tipo</th><th>Publicación</th><th>Archivo</th></tr></thead><tbody>${docsHtml}</tbody></table></div>
    <h3 style="font-size:15px;margin:18px 0 8px">Lotes</h3>
    <div style="overflow:auto"><table><thead><tr><th>Lote</th><th>Descripción</th><th>Estado</th><th>Operación</th></tr></thead><tbody>${lotesHtml}</tbody></table></div>
    <h3 style="font-size:15px;margin:18px 0 8px">Seguimiento de negociación</h3>
    <div style="overflow:auto"><table><thead><tr><th>Operación</th><th>Entrega final</th><th>Avance</th><th>Adiciones</th><th>Incumplimiento</th></tr></thead><tbody>${negHtml}</tbody></table></div>
  </section>`;
}

async function loadBmcComplementario(bmc, requestId=null){
  const root=$('#bmcComplementario');
  if(!root) return;
  const consecutivo=String(bmc?.consecutivo||'').trim();
  if(!consecutivo){root.innerHTML='<div class="notice">Este registro no tiene consecutivo BMC para consultar su detalle.</div>';return;}
  root.innerHTML='<div class="empty">Consultando cronología y documentos BMC…</div>';
  try{
    const data=await api('bmc_full',{consecutivo});
    if(requestId!==null && (requestId!==selectionRequestId || !selectedBmc || bmcKey(selectedBmc)!==bmcKey(bmc))) return;
    const detalle=data.detalle_complementario||data;
    renderBmcComplementario(detalle,bmc);
  }catch(e){
    if(requestId!==null && (requestId!==selectionRequestId || !selectedBmc || bmcKey(selectedBmc)!==bmcKey(bmc))) return;
    root.innerHTML=`<div class="error">No fue posible cargar el detalle complementario BMC: ${esc(e.message||'Error de consulta')}</div>`;
  }
}

async function loadDetail(bmc,company){
  currentCompanyContext={bmc,company};
  $('#rightTitle').textContent='Historial SECOP II';
  $('#rightCount').textContent='';
  $('#rightPanel').innerHTML='<div class="empty">Consultando procesos de la empresa…</div>';
  setStatus('Cargando detalle…');
  try{
    const p={modo:'detalle',necesidad:bmc.producto||''};
    if(company.nit) p.nit=company.nit; else if(company.codigo_proveedor) p.codigo_proveedor=company.codigo_proveedor; else p.empresa=company.empresa;
    const data=await api('suppliers',p);
    currentCompanyContext={bmc,company:{...company,nit:data.nit||company.nit,empresa:data.empresa||company.empresa,codigo_proveedor:data.codigo_proveedor||company.codigo_proveedor}};
    $('#rightCount').textContent=(data.procesos_unicos||0)+' procesos';
    const procs=data.procesos||[];
    $('#rightPanel').innerHTML=`
      <button class="secondary back" id="backCompanies">← Volver a empresas</button>
      <div class="need">${esc(data.empresa||company.empresa)}</div>
      <div class="sub">NIT: <b id="historyCompanyNit">${esc(data.nit||company.nit||'No disponible')}</b> · Código proveedor: ${esc(data.codigo_proveedor||company.codigo_proveedor||'No disponible')}</div>
      <div class="tabs"><button id="showHistory" class="active" type="button">Historial SECOP II</button><button id="showProfile" class="secondary" type="button">Perfil empresarial</button></div>
      <div id="detailContent"><div class="kpis"><div class="kpi"><b>${data.procesos_unicos||0}</b><span>Procesos únicos</span></div><div class="kpi"><b>${money(data.valor_total)}</b><span>Valor sumado según regla del API</span></div><div class="kpi"><b>${data.contratos_sin_fecha_adjudicacion||0}</b><span>Sin fecha de adjudicación</span></div><div class="kpi"><b>${data.contratos_encontrados||0}</b><span>Procesos encontrados</span></div></div>
      ${procs.length?procs.map(p=>`<div class="process">
        <h3>${esc(p.procedimiento||'Proceso SECOP')}</h3>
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
        $('#backCompanies').onclick=()=>loadCompanies(bmc);
    $('#showHistory').onclick=()=>{
      $('#showHistory').classList.add('active'); $('#showHistory').classList.remove('secondary');
      $('#showProfile').classList.remove('active'); $('#showProfile').classList.add('secondary');
      $('#detailContent').innerHTML=historyHtml;
      $('#detailContent').style.display='block';
      const nitHeader=$('#historyCompanyNit');
      const nitGuardado=String(currentCompanyContext?.company?.nit||'').trim();
      if(nitHeader && nitGuardado) nitHeader.textContent=nitGuardado;
    };
    $('#showProfile').onclick=()=>showCompanyProfile(currentCompanyContext.company);
    setStatus('Detalle SECOP actualizado');
  }catch(e){showError(e.message);$('#rightPanel').innerHTML='<div class="empty">No fue posible cargar el detalle.</div>';setStatus('');}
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
  root.style.display='block'; root.innerHTML='<div class="empty">Consultando ficha empresarial…</div>';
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
      const button=$('#searchCompanyButton');
      const nombre=$('#companyNameSearch').value.trim();
      if(nombre.length<4) return;
      button.disabled=true; button.textContent='Buscando…';
      const results=$('#nameSearchResults');
      results.innerHTML='<div class="empty">Consultando proveedores registrados…</div>';
      try{
        const found=await api('company_profile',{nombre});
        const candidates=found.resultados||[];
        if(!candidates.length){
          results.innerHTML='<div class="notice">No encontramos coincidencias suficientes en el registro de proveedores. No se creó ninguna ficha ni se asignó un NIT.</div>';
          return;
        }
        results.innerHTML=`<div class="sub" style="margin:12px 0">Se encontraron ${candidates.length} posible(s) coincidencia(s). Verifica razón social y NIT antes de continuar.</div>
          <div style="overflow:auto"><table><thead><tr><th>Razón social registrada</th><th>NIT</th><th>Representante legal</th><th>Municipio / departamento</th><th>Acción</th></tr></thead><tbody>
          ${candidates.map((c,i)=>`<tr><td><strong>${esc(c.razon_social)}</strong><small>Código: ${esc(c.codigo_proveedor||'No disponible')}</small></td>
          <td>${esc(c.nit||'No disponible')}</td><td>${esc(c.representante_legal||'No disponible')}</td><td>${esc(c.direccion||'No disponible')}</td>
          <td><button type="button" class="chooseNameCandidate" data-i="${i}">Seleccionar</button></td></tr>`).join('')}
          </tbody></table></div>`;
        [...results.querySelectorAll('.chooseNameCandidate')].forEach((btn,i)=>btn.onclick=()=>{
          const c=candidates[i];
          // Conservar la empresa identificada en el contexto actual.
          // Si no se actualiza, al volver a pulsar "Perfil empresarial"
          // se usa el objeto original de SECOP, que puede no tener NIT.
          const empresaIdentificada = {
            ...(currentCompanyContext?.company || {}),
            nit: c.nit,
            empresa: c.razon_social,
            codigo_proveedor: c.codigo_proveedor || currentCompanyContext?.company?.codigo_proveedor || ''
          };
          if (currentCompanyContext) {
            currentCompanyContext = {
              ...currentCompanyContext,
              company: {
                ...currentCompanyContext.company,
                ...empresaIdentificada
              }
            };
          }
          showCompanyProfile(empresaIdentificada);
        });
      }catch(err){
        results.innerHTML=`<div class="error">${esc(err.message||'No fue posible buscar la empresa.')}</div>`;
      }finally{button.disabled=false;button.textContent='Buscar en proveedores SECOP II';}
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
      const form=new FormData(ev.currentTarget); const payload={nit, codigo_proveedor: String(company.codigo_proveedor || currentCompanyContext?.company?.codigo_proveedor || '').trim()};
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
async function apiPost(path,body){
  const r=await fetch('api_proxy.php?endpoint='+encodeURIComponent(path),{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const j=await r.json().catch(()=>({error:'Respuesta no válida del servidor'}));
  if(!r.ok||j.error) throw new Error(j.error||'Error al guardar');
  return j;
}

async function selectBmc(r){await loadCompanies(r);}
async function refreshBmc(){
  clearSelectionPanel();
  await loadBmc();
}
$('#state').onchange=refreshBmc;
$('#interest').onchange=refreshBmc;
$('#search').oninput=handleSearchChange;
$('#reload').onclick=loadBmc;
loadBmc();
</script>
</body>
</html>