<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Configuración de categorías | Radar BMC–SECOP</title>
<style>
:root{--navy:#153d5c;--blue:#1672b8;--line:#dce5ee;--bg:#f3f6fa;--text:#183047;--muted:#64788c}
*{box-sizing:border-box}body{margin:0;background:var(--bg);font:14px Arial,sans-serif;color:var(--text)}header{background:linear-gradient(110deg,#102b47,#1c5278);color:#fff;padding:24px 20px}header .wrap,main{max-width:1100px;margin:auto}h1{margin:0 0 7px;font-size:23px}header p{margin:0;color:#dbe8f2}main{padding:22px 16px}.panel{background:#fff;border:1px solid var(--line);border-radius:12px;padding:18px;margin-bottom:16px;box-shadow:0 2px 8px #153d5c0a}.login{max-width:420px;margin:60px auto}.row{display:flex;gap:12px;align-items:center;flex-wrap:wrap}.row input,.row select{padding:10px;border:1px solid #cbd7e2;border-radius:7px;font:inherit}.row input{flex:1;min-width:220px}button{border:0;border-radius:7px;background:var(--blue);color:#fff;padding:10px 15px;font-weight:bold;cursor:pointer}button.secondary{background:#e9eff5;color:#24445f}button:disabled{opacity:.55;cursor:wait}.stats{color:var(--muted);font-size:13px;margin-top:10px}.toolbar{display:grid;grid-template-columns:1fr 220px 180px;gap:12px}.toolbar input,.toolbar select{width:100%}.group{border:1px solid var(--line);border-radius:10px;margin:12px 0;overflow:hidden;background:#fff}.parent{padding:13px 15px;background:#edf4fa;display:flex;gap:12px;align-items:center;flex-wrap:wrap}.parent strong{font-size:15px;flex:1;min-width:240px}.children{padding:0 15px}.child{display:flex;gap:12px;align-items:center;padding:10px 0;border-top:1px solid #edf1f5}.child span{flex:1}.child small{color:var(--muted)}select.status{min-width:165px;padding:7px;border:1px solid #cbd7e2;border-radius:7px;background:#fff}.state-interesa{color:#16734b;font-weight:bold}.state-no_interesa{color:#a33b36;font-weight:bold}.state-pendiente{color:#8a6412;font-weight:bold}.message{padding:10px;border-radius:7px;margin:10px 0;display:none}.message.ok{display:block;background:#e8f7ef;color:#176344}.message.err{display:block;background:#fff0ef;color:#a12b25}.hidden{display:none!important}.actions{display:flex;gap:8px;align-items:center}.parent select{min-width:165px;padding:7px;border:1px solid #cbd7e2;border-radius:7px}.hint{font-size:12px;color:var(--muted);margin-top:8px}@media(max-width:700px){.toolbar{grid-template-columns:1fr}.child{align-items:flex-start;flex-direction:column}.child select{width:100%}.parent strong{min-width:100%}}
</style></head>
<body>
<header><div class="wrap"><h1>Configuración de categorías</h1><p>Administración del interés comercial del Radar BMC–SECOP</p></div></header>
<main>
<section id="loginPanel" class="panel login"><h2>Acceso de administrador</h2><p>Ingresa la contraseña asignada a la persona responsable de mantener las categorías.</p><form id="loginForm"><div class="row"><input id="password" type="password" autocomplete="current-password" placeholder="Contraseña" required><button>Ingresar</button></div></form><div id="loginMsg" class="message"></div></section>
<section id="app" class="hidden">
 <div class="panel"><div class="row" style="justify-content:space-between"><div><strong>Catálogo completo de categorías</strong><div class="stats" id="stats">Cargando…</div></div><button class="secondary" id="logout">Cerrar sesión</button></div><div class="hint">Cada categoría principal y cada subcategoría se puede administrar por separado. Si cambias una categoría principal, puedes aplicar el mismo estado a todas sus subcategorías.</div></div>
 <div class="panel"><div class="toolbar"><input id="search" placeholder="Buscar categoría o subcategoría…"><select id="filter"><option value="">Todos los estados</option><option value="interesa">Me interesa</option><option value="no_interesa">No me interesa</option><option value="pendiente">Pendiente</option></select><button id="refresh" class="secondary">Actualizar lista</button></div><div id="msg" class="message"></div></div>
 <div id="tree"></div>
</section>
</main>
<script>
const $=s=>document.querySelector(s);let categories=[],csrf='';
const labels={interesa:'Me interesa',no_interesa:'No me interesa',pendiente:'Pendiente'};
function esc(v){return String(v??'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));}
function message(el,text,ok=true){el.className='message '+(ok?'ok':'err');el.textContent=text;}
async function call(action,data={}){const r=await fetch('api/categorias_admin.php?action='+encodeURIComponent(action),{method:data.method||'GET',headers:data.method==='POST'?{'Content-Type':'application/json'}:{},body:data.method==='POST'?JSON.stringify({...data,csrf}):undefined});const j=await r.json().catch(()=>({error:'Respuesta no válida del servidor'}));if(!r.ok||j.error)throw new Error(j.error||'Error de comunicación');return j;}
function statusSelect(id,value){return `<select class="status" data-id="${id}">${Object.entries(labels).map(([v,l])=>`<option value="${v}" ${value===v?'selected':''}>${l}</option>`).join('')}</select>`;}
function render(){
 const q=$('#search').value.trim().toLocaleLowerCase('es');
 const f=$('#filter').value;
 const parents=categories.filter(x=>Number(x.nivel)===1);
 let shown=0;
 $('#tree').innerHTML=parents.map(p=>{
   const kids=categories.filter(x=>Number(x.nivel)===2&&Number(x.categoria_padre_id)===Number(p.id));
   const matchingKids=kids.filter(k=>(!q||(p.nombre+' '+k.nombre).toLocaleLowerCase('es').includes(q))&&(!f||k.interes_comercial===f));
   const parentMatches=(!q||p.nombre.toLocaleLowerCase('es').includes(q))&&(!f||p.interes_comercial===f);
   const visibleKids=kids.filter(k=>(!q||(p.nombre+' '+k.nombre).toLocaleLowerCase('es').includes(q))&&(!f||k.interes_comercial===f));
   if(q||f){ if(!parentMatches&&!visibleKids.length)return ''; }
   shown++;
   shown+=visibleKids.length;
   const expanded=(q||f)?true:true;
   return `<section class="group" data-parent="${p.id}">
    <div class="parent">
      <button type="button" class="toggleKids secondary" data-id="${p.id}" aria-expanded="${expanded?'true':'false'}">${expanded?'Ocultar':'Ver'} subcategorías (${kids.length})</button>
      <strong>${esc(p.nombre)}</strong>
      ${statusSelect(p.id,p.interes_comercial)}
      <label class="hint"><input type="checkbox" class="applyKids" data-id="${p.id}"> Aplicar este estado a todas las subcategorías</label>
    </div>
    <div class="children" id="kids-${p.id}" style="display:${expanded?'block':'none'}">
      ${visibleKids.map(k=>`<div class="child"><span>${esc(k.nombre)} <small>(ID ${k.id})</small></span>${statusSelect(k.id,k.interes_comercial)}</div>`).join('')||'<div class="hint" style="padding:12px 0">No hay subcategorías que coincidan con el filtro.</div>'}
    </div>
   </section>`;
 }).join('')||'<div class="panel">No hay categorías para mostrar con este filtro.</div>';
 $('#stats').textContent=`${parents.length} categorías principales · ${categories.filter(x=>Number(x.nivel)===2).length} subcategorías · ${shown} elementos visibles`;
 document.querySelectorAll('select.status').forEach(sel=>sel.addEventListener('change',()=>{
   const parent=sel.closest('.parent');
   const apply=parent?.querySelector('.applyKids')?.checked||false;
   saveCategory(Number(sel.dataset.id),sel.value,apply);
 }));
 document.querySelectorAll('.toggleKids').forEach(btn=>btn.addEventListener('click',()=>{
   const box=$('#kids-'+btn.dataset.id); const open=box.style.display==='none';
   box.style.display=open?'block':'none'; btn.textContent=(open?'Ocultar':'Ver')+' subcategorías ('+categories.filter(x=>Number(x.nivel)===2&&Number(x.categoria_padre_id)===Number(btn.dataset.id)).length+')';
   btn.setAttribute('aria-expanded',open?'true':'false');
 }));
}
async function load(){const j=await call('list');categories=j.categorias||[];render();}
async function saveCategory(id,value,applyKids){const msg=$('#msg');try{const j=await call('save',{method:'POST',id,interes_comercial:value,aplicar_hijas:applyKids});categories=categories.map(c=>Number(c.id)===id|| (applyKids&&Number(c.categoria_padre_id)===id)?{...c,interes_comercial:value}:c);message(msg,`Guardado. ${j.subcategorias_actualizadas?j.subcategorias_actualizadas+' subcategorías actualizadas.':''}`);render();}catch(e){message(msg,e.message,false);}}
$('#loginForm').addEventListener('submit',async e=>{e.preventDefault();const b=e.submitter;b.disabled=true;try{const r=await fetch('api/categorias_admin.php?action=login',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({password:$('#password').value})});const j=await r.json();if(!r.ok||j.error)throw new Error(j.error||'No fue posible ingresar');csrf=j.csrf;$('#loginPanel').classList.add('hidden');$('#app').classList.remove('hidden');await load();}catch(err){message($('#loginMsg'),err.message,false);}finally{b.disabled=false;}});
$('#logout').onclick=async()=>{try{await call('logout',{method:'POST'});}catch(e){}location.reload();};$('#search').addEventListener('input',render);$('#filter').addEventListener('change',render);$('#refresh').onclick=()=>load().catch(e=>message($('#msg'),e.message,false));
</script><script src="recorrido.js" defer></script></body></html>
