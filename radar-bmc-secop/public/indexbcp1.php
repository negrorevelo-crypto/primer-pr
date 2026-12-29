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
header .wrap{max-width:1400px;margin:auto} h1{margin:0;font-size:27px} header p{margin:7px 0 0;color:#d8e8f5}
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
.profile-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:14px}.profile-form .full{grid-column:1/-1}.profile-form label{margin-bottom:5px}.profile-form input,.profile-form select,.profile-form textarea{width:100%;padding:10px;border:1px solid var(--line);border-radius:8px;font:inherit;font-size:13px}.profile-form textarea{min-height:76px;resize:vertical}.actions{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.tabs{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.tabs button.active{background:var(--navy)}.profile-message{padding:10px;border-radius:8px;margin:10px 0;font-size:13px}.profile-message.ok{background:#e8f7ef;color:#176344}.profile-message.bad{background:#fff2f0;color:#b42318}@media(max-width:600px){.profile-form{grid-template-columns:1fr}.profile-form .full{grid-column:auto}}
@media(max-width:900px){.layout{grid-template-columns:1fr}.list{max-height:450px}.kpis{grid-template-columns:repeat(2,1fr)}} 
</style>
</head>
<body>
<header><div class="wrap"><h1>Radar BMC–SECOP</h1><p>Oportunidades BMC → necesidad → proveedores con antecedentes en SECOP II</p></div></header>
<main class="wrap">
  <div class="toolbar">
    <div class="field small"><label>Estado BMC</label><select id="state"><option value="">Cargando…</option></select></div>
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

<script>
const $ = s => document.querySelector(s);
let bmcRows = [];
let currentCompanyContext = null;
let selectedBmc = null;

function esc(v){return String(v ?? '').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));}
function money(v){if(v===null||v===undefined||v==='') return '—'; return new Intl.NumberFormat('es-CO',{style:'currency',currency:'COP',maximumFractionDigits:0}).format(Number(v));}
function date(v){if(!v) return '—'; const d=new Date(v); return isNaN(d)?esc(v):d.toLocaleDateString('es-CO');}
function setStatus(t){$('#status').textContent=t||'';}
function showError(t){$('#error').style.display=t?'block':'none';$('#error').textContent=t||'';}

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
  const term=$('#search').value.trim().toLowerCase();
  const rows=bmcRows.filter(r=>{
    if(!term) return true;
    return [r.consecutivo,r.id_bmc,r.entidad,r.producto,r.estado].join(' ').toLowerCase().includes(term);
  });
  $('#bmcCount').textContent=rows.length+' oportunidades';
  const el=$('#bmcList');
  if(!rows.length){el.innerHTML='<div class="empty">No hay oportunidades para este filtro.</div>';return;}
  el.innerHTML=rows.map((r,i)=>`
    <div class="item ${selectedBmc && String(selectedBmc.id_bmc)===String(r.id_bmc)?'active':''}" data-i="${i}">
      <div class="title">${esc(r.producto||'Sin producto')}</div>
      <div class="meta">
        <span class="badge">${esc(r.estado||'Sin estado')}</span>
        ${esc(r.entidad||'Entidad no disponible')} · Presupuesto: <b>${money(r.presupuesto)}</b>
      </div>
      <div class="meta">BMC ${esc(r.consecutivo||r.id_bmc||'—')} · Apertura ${date(r.fecha_apertura)}</div>
    </div>`).join('');
  [...el.querySelectorAll('.item')].forEach((node,idx)=>node.onclick=()=>selectBmc(rows[idx]));
}

async function loadBmc(){
  setStatus('Consultando BMC…'); showError('');
  $('#bmcList').innerHTML='<div class="empty">Cargando…</div>';
  try{
    const data=await api('bmc_full');
    populateStates(data.estados_disponibles||[]);
    bmcRows=data.procesos||[];
    renderBmc();
    setStatus('BMC actualizado');
  }catch(e){showError(e.message);$('#bmcList').innerHTML='<div class="empty">No fue posible cargar BMC.</div>';setStatus('');}
}

async function loadCompanies(bmc){
  selectedBmc=bmc; renderBmc();
  $('#rightTitle').textContent='Empresas con antecedentes SECOP II';
  $('#rightCount').textContent='';
  $('#rightPanel').innerHTML='<div class="empty">Consultando SECOP II para la necesidad seleccionada…</div>';
  showError(''); setStatus('Consultando SECOP II…');
  try{
    const data=await api('suppliers',{modo:'resumen',necesidad:bmc.producto||''});
    $('#rightCount').textContent=(data.empresas_encontradas||0)+' empresas';
    const note=(data.calidad_datos?.empresas_sin_nit||0)>0
      ? `<div class="notice">${data.calidad_datos.empresas_sin_nit} empresas del resultado no tienen NIT disponible en SECOP. El Radar puede abrirlas por nombre cuando sea necesario.</div>`:'';
    const rows=data.empresas||[];
    $('#rightPanel').innerHTML=`
      <div class="need">${esc(bmc.producto||'Necesidad no disponible')}</div>
      <div class="sub"><b>${esc(bmc.entidad||'')}</b> · Presupuesto BMC: <b>${money(bmc.presupuesto)}</b> · Estado: ${esc(bmc.estado||'')}</div>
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
      </tr>`).join('')}</tbody></table></div>`;
    [...document.querySelectorAll('.company')].forEach((n,i)=>n.onclick=()=>loadDetail(bmc,rows[i]));
    setStatus('SECOP actualizado');
  }catch(e){showError(e.message);$('#rightPanel').innerHTML='<div class="empty">No fue posible consultar proveedores.</div>';setStatus('');}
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
      <div class="sub">NIT: <b>${esc(data.nit||company.nit||'No disponible')}</b> · Código proveedor: ${esc(data.codigo_proveedor||company.codigo_proveedor||'No disponible')}</div>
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
  if(!hasNit){root.innerHTML='<div class="notice">Esta empresa no tiene un NIT válido disponible. Para guardar una ficha, primero se debe verificar su identificación.</div>';return;}
  try{
    const data=await api('company_profile',{nit});
    const empresa=data.encontrado?data.empresa:{};
    const values={...empresa,nit,razon_social:empresa.razon_social||company.empresa||''};
    root.innerHTML=`<div class="need">Perfil empresarial</div><div class="sub">Los datos se guardan en el Radar. Registra la fuente y deja en estado pendiente la información que aún no esté verificada.</div>
      <div id="profileMessage" aria-live="polite"></div>
      <form id="companyProfileForm"><div class="profile-form">
      <div><label for="pf_nit">NIT</label><input id="pf_nit" name="nit" value="${esc(nit)}" readonly></div>
      ${profileFields.map(f=>profileInput(f,values[f[0]])).join('')}
      </div><div class="actions"><button type="submit" id="saveProfile">Guardar ficha</button><button type="button" class="secondary" id="cancelProfile">Volver al historial</button></div></form>`;
    $('#cancelProfile').onclick=()=>$('#showHistory').click();
    $('#companyProfileForm').onsubmit=async ev=>{
      ev.preventDefault(); const button=$('#saveProfile'); button.disabled=true; button.textContent='Guardando…';
      const form=new FormData(ev.currentTarget); const payload={nit};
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
async function apiPost(path,body){
  const r=await fetch('api_proxy.php?endpoint='+encodeURIComponent(path),{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
  const j=await r.json().catch(()=>({error:'Respuesta no válida del servidor'}));
  if(!r.ok||j.error) throw new Error(j.error||'Error al guardar');
  return j;
}

async function selectBmc(r){await loadCompanies(r);}
$('#state').onchange=async()=>{selectedBmc=null;const state=$('#state').value;setStatus('Consultando BMC…');try{const d=await api('bmc_full',{state});bmcRows=d.procesos||[];renderBmc();$('#rightPanel').innerHTML='<div class="empty">Seleccione una oportunidad BMC.</div>';$('#rightTitle').textContent='Resultado Radar';$('#rightCount').textContent='';setStatus('BMC actualizado')}catch(e){showError(e.message);setStatus('')}};
$('#search').oninput=renderBmc;
$('#reload').onclick=loadBmc;
loadBmc();
</script>
</body>
</html>