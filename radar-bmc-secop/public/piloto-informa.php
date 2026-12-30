<?php
declare(strict_types=1);
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Piloto Informa Colombia · Radar BMC–SECOP</title>
<meta name="robots" content="noindex,nofollow">
<style>
:root{--navy:#10233f;--blue:#1769aa;--cyan:#1aa6a6;--bg:#f4f7fb;--card:#fff;--text:#172033;--muted:#65738a;--line:#dce4ef;--ok:#16835b;--warn:#b7791f;--danger:#b42318}
*{box-sizing:border-box}body{margin:0;background:var(--bg);font-family:Inter,Segoe UI,Arial,sans-serif;color:var(--text)}
header{background:linear-gradient(135deg,var(--navy),#174b72);color:#fff;padding:24px 28px 0}
nav.tabs{max-width:1200px;margin:18px auto 0;display:flex;gap:4px}nav.tabs a{padding:11px 16px;border-radius:10px 10px 0 0;color:#d8e8f5;text-decoration:none;font-size:14px;font-weight:700}nav.tabs a[aria-current]{background:var(--bg);color:var(--navy)}
.header-row{max-width:1200px;margin:auto;display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap}
header h1{margin:0;font-size:26px}header p{margin:7px 0 0;color:#d8e8f5}
.header-credit{margin:9px 0 0!important;font-size:12px;color:#b9d5e8!important}.header-credit strong{color:#fff}
.back-link{display:inline-flex;padding:11px 16px;border-radius:9px;background:#fff;color:var(--navy);font-size:13px;font-weight:800;text-decoration:none}
.wrap{max-width:1200px;margin:0 auto;padding:20px}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:18px;margin-bottom:18px;box-shadow:0 2px 10px rgba(16,35,63,.04)}
h2{font-size:17px;margin:0 0 4px}.sub{color:var(--muted);font-size:13px;line-height:1.5;margin:0}
.warn{background:#fff7e0;border:1px solid #e9c46a;color:#6b4e00;padding:11px 13px;border-radius:10px;font-size:13px;line-height:1.5;margin-bottom:18px}
.steps{display:grid;grid-template-columns:1.6fr 1fr;gap:18px}
.label{display:block;font-size:12px;font-weight:700;color:var(--muted);margin:14px 0 8px;text-transform:uppercase;letter-spacing:.04em}
.empresas{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:9px}
.opcion{position:relative;display:block;border:1.5px solid var(--line);border-radius:11px;padding:12px 13px;cursor:pointer;background:#fff;transition:border-color .15s,background .15s}
.opcion:hover{border-color:#9cc3e4}.opcion input{position:absolute;opacity:0}
.opcion strong{display:block;font-size:14px;line-height:1.3}.opcion small{display:block;color:var(--muted);font-size:12px;margin-top:4px}
.opcion:has(input:checked){border-color:var(--blue);background:#eef7ff;box-shadow:inset 0 0 0 1px var(--blue)}
.opcion:has(input:focus-visible){outline:3px solid #9cc3e4;outline-offset:2px}
.informes{display:grid;gap:9px}
button{border:0;border-radius:9px;padding:13px 18px;font-weight:800;cursor:pointer;background:var(--blue);color:#fff;font-size:15px;width:100%;margin-top:16px}
button:disabled{opacity:.6;cursor:wait}
.error{background:#fff2f0;border:1px solid #f5c2c0;color:var(--danger);padding:12px;border-radius:9px;font-size:13px}
.cargando{padding:40px 20px;text-align:center;color:var(--muted)}
.resumen{display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start}
.resumen h2{font-size:22px}.chips{display:flex;gap:7px;flex-wrap:wrap;margin-top:8px}
.chip{font-size:12px;font-weight:700;padding:4px 10px;border-radius:20px;background:#eaf4ff;color:#15558b}
.chip.ok{background:#e8f7ef;color:#176344}.chip.bad{background:#fff2f0;color:var(--danger)}
.tecnico{font-size:12px;color:var(--muted);text-align:right;line-height:1.6}
.nota{display:flex;gap:14px;align-items:center;background:#f7f9fc;border:1px solid var(--line);border-radius:11px;padding:12px 14px;margin-top:14px}
.nota b{font-size:30px;line-height:1;color:var(--navy)}.nota span{font-size:13px}
.secciones{columns:2 420px;column-gap:18px}
.seccion{break-inside:avoid;background:var(--card);border:1px solid var(--line);border-radius:14px;padding:16px 18px;margin:0 0 18px;display:inline-block;width:100%}
.seccion h3{margin:0 0 10px;font-size:15px;color:var(--navy)}
.seccion.ancha{column-span:all;display:block}
dl{display:grid;grid-template-columns:minmax(130px,38%) 1fr;gap:6px 12px;margin:0;font-size:13px}
dt{color:var(--muted)}dd{margin:0;word-break:break-word;font-weight:600}
.tabla{overflow-x:auto}table{width:100%;border-collapse:collapse;font-size:12px}
th,td{padding:8px;border-bottom:1px solid #edf1f6;text-align:left;vertical-align:top}th{font-size:11px;text-transform:uppercase;color:var(--muted);background:#f8fafc;white-space:nowrap}
td.num{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
.pie{font-size:12px;color:var(--muted);margin:8px 0 0}
.texto{font-size:13px;line-height:1.55;margin:0}
details{margin-top:4px}summary{cursor:pointer;font-weight:700;color:var(--blue);font-size:13px}
pre{max-height:420px;overflow:auto;background:#0f1b2d;color:#d6e4f5;padding:14px;border-radius:10px;font-size:11px}
.site-credit{text-align:center;color:var(--muted);font-size:12px;padding:8px 20px 26px}.site-credit strong{color:var(--navy)}
@media(max-width:800px){.steps{grid-template-columns:1fr}.tecnico{text-align:left}}
@media(max-width:600px){header{padding:20px 20px 0}nav.tabs a{padding:10px 12px;font-size:13px}dl{grid-template-columns:1fr}dd{margin-bottom:6px}.back-link{width:100%;justify-content:center}}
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
    <a href="piloto-informa.php" aria-current="page">Consulta por empresa</a>
    <a href="tablero-informa.php">Tablero comparativo</a>
  </nav>
</header>

<main class="wrap">
  <div class="warn" id="aviso"><strong>Ambiente de pruebas.</strong> Informa entrega datos de prueba para 5 empresas fijas. Sirven para comprobar que la integración funciona; no se deben usar para tomar decisiones.</div>

  <form class="card" id="formPiloto">
    <div class="steps">
      <div>
        <h2>1. Elige una empresa</h2>
        <p class="sub">Las empresas que Informa habilita para el usuario de pruebas.</p>
        <span class="label">Empresa</span>
        <div class="empresas" id="empresas"></div>
      </div>
      <div>
        <h2>2. Elige el informe</h2>
        <p class="sub">Cada informe trae más información que el anterior.</p>
        <span class="label">Informe</span>
        <div class="informes">
          <label class="opcion"><input type="radio" name="producto" value="IA-01"><strong>Abreviado</strong><small>Identificación, contacto, actividad y representantes.</small></label>
          <label class="opcion"><input type="radio" name="producto" value="IC-01" checked><strong>Comercial</strong><small>Más evaluación de riesgo, relaciones comerciales y procesos judiciales.</small></label>
          <label class="opcion"><input type="radio" name="producto" value="IF-01"><strong>Financiero</strong><small>Más estados financieros e indicadores.</small></label>
        </div>
        <button type="submit" id="consultar">Consultar en Informa</button>
      </div>
    </div>
  </form>

  <section id="resultado" aria-live="polite"></section>
</main>
<footer class="site-credit">Una iniciativa de <strong>Alejandro Acuña</strong> | Desarrollo tecnológico: <strong>Revelco</strong> | Datos: Informa Colombia (API SEIYA)</footer>

<script>
const EMPRESAS=[
  {ici:'1700019257800000',nombre:'Ecopetrol S.A.',nit:'899.999.068-1'},
  {ici:'1700010714900000',nombre:'Alpina Productos Alimenticios S.A. BIC',nit:'860.025.900-2'},
  {ici:'1700012976500000',nombre:'Informa Colombia S.A.',nit:'830.020.915-0'},
  {ici:'1700041862000000',nombre:'Almacenes Éxito S.A.',nit:'890.900.608-9'},
  {ici:'1700038248100000',nombre:'Avianca S.A.',nit:'890.100.577-6'}
];
const NOMBRES_INFORME={'IA-01':'Informe Abreviado','IC-01':'Informe Comercial','IF-01':'Informe Financiero'};
const $=s=>document.querySelector(s);
const esc=v=>String(v??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
const esNumero=v=>/^[$-]?[\d.]+(,\d+)?( %)?$/.test(String(v).trim());

$('#empresas').innerHTML=EMPRESAS.map((e,i)=>`<label class="opcion"><input type="radio" name="ici" value="${e.ici}" ${i===0?'checked':''}><strong>${esc(e.nombre)}</strong><small>NIT ${esc(e.nit)}</small></label>`).join('');

function seccionHtml(s){
  const ancha=s.tipo==='tabla' && s.columnas.length>5;
  let cuerpo='';
  if(s.tipo==='datos') cuerpo=`<dl>${s.filas.map(([k,v])=>`<dt>${esc(k)}</dt><dd>${esc(v)}</dd>`).join('')}</dl>`;
  else if(s.tipo==='tabla') cuerpo=`<div class="tabla"><table><thead><tr>${s.columnas.map(c=>`<th>${esc(c)}</th>`).join('')}</tr></thead><tbody>${s.filas.map(f=>`<tr>${f.map((v,i)=>`<td class="${i>0&&esNumero(v)?'num':''}">${esc(v||'—')}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`;
  else cuerpo=`<p class="texto">${esc(s.texto)}</p>`;
  return `<section class="seccion ${ancha?'ancha':''}"><h3>${esc(s.titulo)}</h3>${cuerpo}${s.nota?`<p class="pie">${esc(s.nota)}</p>`:''}</section>`;
}

function resultadoHtml(r){
  const f=r.ficha||{}; const e=f.empresa||{};
  const activa=/activ/i.test(e.estado||'');
  const nota=e.nota?`<div class="nota"><b>${esc(e.nota)}</b><span><strong>Nota de Informa (sobre 100)</strong><br>${esc(e.riesgo)}</span></div>`:'';
  return `<div class="card">
      <div class="resumen">
        <div>
          <h2>${esc(e.nombre||'Empresa')}</h2>
          <div class="chips">
            ${e.nit?`<span class="chip">NIT ${esc(e.nit)}</span>`:''}
            ${e.estado?`<span class="chip ${activa?'ok':'bad'}">${esc(e.estado)}</span>`:''}
            ${e.ciudad?`<span class="chip">${esc(e.ciudad)}</span>`:''}
            <span class="chip">${esc(NOMBRES_INFORME[r.producto]||r.producto)}</span>
          </div>
        </div>
        <div class="tecnico">Respuesta de la API en <strong>${esc(r.segundos)} s</strong><br>Consulta: ${esc(r.fecha)}<br>Ambiente: ${esc(r.ambiente)} · ICI ${esc(r.ici)}</div>
      </div>
      ${nota}
    </div>
    <div class="secciones">${(f.secciones||[]).map(seccionHtml).join('')}</div>
    <div class="card"><details><summary>Ver los mismos datos en formato técnico (JSON)</summary><pre id="json"></pre></details></div>`;
}

$('#formPiloto').onsubmit=async ev=>{
  ev.preventDefault();
  const datos=new FormData(ev.currentTarget);
  const ici=datos.get('ici'), producto=datos.get('producto');
  const btn=$('#consultar'); btn.disabled=true; btn.textContent='Consultando…';
  const out=$('#resultado');
  out.innerHTML='<div class="card cargando">Consultando a Informa Colombia… puede tardar unos segundos.</div>';
  out.scrollIntoView({behavior:'smooth',block:'start'});
  try{
    const res=await fetch('api_proxy.php?endpoint=informa',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({accion:'informe',ici,producto,completo:true})});
    const r=await res.json().catch(()=>({error:'Respuesta no válida del servidor.'}));
    if(!res.ok||r.error) throw new Error(r.error||'No fue posible consultar.');
    if(r.aviso) $('#aviso').innerHTML=`<strong>Ambiente de pruebas.</strong> ${esc(r.aviso)}`;
    out.innerHTML=resultadoHtml(r);
    $('#json').textContent=JSON.stringify(r.ficha,null,2);
  }catch(err){
    out.innerHTML=`<div class="error">${esc(err.message)}</div>`;
  }finally{btn.disabled=false;btn.textContent='Consultar en Informa';}
};
</script>
<script src="recorrido.js" defer></script></body>
</html>
