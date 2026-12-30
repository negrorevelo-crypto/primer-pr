<?php
declare(strict_types=1);

/**
 * Administrador UNSPSC - Radar BMC/SECOP.
 * Instalar en: radar.revelco.com.co/httpdocs/admin_unspsc.php
 * La contraseña se define en config.php privado:
 * $cfg['radar']['unspsc_admin_password'] = 'una-clave-larga-y-unica';
 */
// Este archivo se instala en <home>/radar.revelco.com.co/,
// al mismo nivel que la carpeta api. radar-robots es carpeta hermana.
$configPath = realpath(__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'radar-robots' . DIRECTORY_SEPARATOR . 'config.php');
if ($configPath === false || !is_file($configPath)) {
    http_response_code(500); exit('No se encontró la configuración privada.');
}
$cfg = require $configPath;
require_once dirname($configPath) . DIRECTORY_SEPARATOR . 'db.php';
date_default_timezone_set($cfg['tz'] ?? 'America/Bogota');

$adminPassword = (string)($cfg['radar']['unspsc_admin_password'] ?? '');
if ($adminPassword === '') {
    http_response_code(503);
    exit('Falta configurar radar.unspsc_admin_password en config.php. Consulte el archivo LEEME.');
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']),'samesite'=>'Strict']);
    session_start();
}
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

function respond(array $data, int $status=200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}
function csrf_check(): void {
    $token=(string)($_POST['csrf'] ?? '');
    if (!hash_equals((string)($_SESSION['unspsc_csrf'] ?? ''),$token)) respond(['error'=>'Sesión vencida. Recargue la página.'],403);
}
function pdo_conn(array $cfg): PDO {
    return db($cfg);
}

if ((isset($_GET['action']) || isset($_POST['action'])) && (string)($_POST['action'] ?? $_GET['action'] ?? '') !== 'login') {
    $action=(string)($_POST['action'] ?? $_GET['action'] ?? '');
    if (empty($_SESSION['unspsc_admin'])) respond(['error'=>'No autorizado. Inicie sesión.'],401);
    try {
        $pdo=pdo_conn($cfg);
        if ($action==='stats') {
            $counts=$pdo->query('SELECT nivel,COUNT(*) total FROM unspsc_catalog WHERE activo=1 GROUP BY nivel')->fetchAll();
            $exclusions=(int)$pdo->query('SELECT COUNT(*) FROM unspsc_exclusiones WHERE activo=1')->fetchColumn();
            respond(['counts'=>$counts,'exclusions'=>$exclusions]);
        }
        if ($action==='search') {
            $q=trim((string)($_GET['q'] ?? ''));
            $level=(int)($_GET['nivel'] ?? 0);
            $limit=60;
            $where=['c.activo=1']; $params=[];
            if ($level>=1 && $level<=4) {$where[]='c.nivel=?';$params[]=$level;}
            if ($q!=='') {
                $where[]='(c.codigo LIKE ? OR c.descripcion LIKE ?)';
                $params[]='%'.$q.'%'; $params[]='%'.$q.'%';
            }
            $sql="SELECT c.codigo,c.nivel,c.codigo_padre,c.nivel_padre,c.descripcion,
                    e.id AS exclusion_id,e.alcance,e.activo AS exclusion_activa,e.motivo
                  FROM unspsc_catalog c
                  LEFT JOIN unspsc_exclusiones e
                    ON e.codigo=c.codigo AND e.nivel=c.nivel AND e.activo=1
                  WHERE ".implode(' AND ',$where)."
                  ORDER BY c.nivel,c.codigo LIMIT ".$limit;
            $st=$pdo->prepare($sql);$st->execute($params);
            respond(['results'=>$st->fetchAll(),'q'=>$q]);
        }
        if ($action==='children') {
            $code=trim((string)($_GET['codigo'] ?? ''));
            $level=(int)($_GET['nivel'] ?? 0);
            if ($level<1 || $level>3 || $code==='') respond(['error'=>'Nivel o código inválido.'],400);
            $st=$pdo->prepare("SELECT c.codigo,c.nivel,c.codigo_padre,c.nivel_padre,c.descripcion,
                    e.alcance,e.activo AS exclusion_activa
                FROM unspsc_catalog c
                LEFT JOIN unspsc_exclusiones e
                  ON e.codigo=c.codigo AND e.nivel=c.nivel AND e.activo=1
                WHERE c.codigo_padre=? AND c.nivel_padre=? AND c.nivel=?
                ORDER BY c.codigo");
            $st->execute([$code,$level,$level+1]);
            respond(['results'=>$st->fetchAll()]);
        }
        if ($action==='toggle') {
            csrf_check();
            $code=trim((string)($_POST['codigo'] ?? ''));
            $level=(int)($_POST['nivel'] ?? 0);
            $scope=(string)($_POST['alcance'] ?? 'ambas');
            $active=(int)($_POST['activo'] ?? 0);
            $reason=trim((string)($_POST['motivo'] ?? ''));
            if (!preg_match('/^\d{8}$/',$code) || $level<1 || $level>4 || !in_array($scope,['ambas','secop','bmc'],true) || !in_array($active,[0,1],true)) {
                respond(['error'=>'Datos de exclusión inválidos.'],400);
            }
            $check=$pdo->prepare('SELECT 1 FROM unspsc_catalog WHERE codigo=? AND nivel=?');
            $check->execute([$code,$level]);
            if (!$check->fetchColumn()) respond(['error'=>'El código no existe en el catálogo.'],404);
            if ($active===1) {
                $st=$pdo->prepare("INSERT INTO unspsc_exclusiones (codigo,nivel,alcance,activo,motivo,creado_en,actualizado_en)
                    VALUES (?,?,?,1,?,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
                    ON DUPLICATE KEY UPDATE activo=1,motivo=VALUES(motivo),actualizado_en=CURRENT_TIMESTAMP");
                $st->execute([$code,$level,$scope,$reason]);
            } else {
                $st=$pdo->prepare('UPDATE unspsc_exclusiones SET activo=0,actualizado_en=CURRENT_TIMESTAMP WHERE codigo=? AND nivel=? AND alcance=?');
                $st->execute([$code,$level,$scope]);
            }
            respond(['ok'=>true,'mensaje'=>$active?'Exclusión guardada.':'Exclusión desactivada.']);
        }
        if ($action==='logout') {
            csrf_check(); $_SESSION=[]; session_destroy(); respond(['ok'=>true]);
        }
        respond(['error'=>'Acción desconocida.'],400);
    } catch (Throwable $e) {
        error_log('UNSPSC admin: '.$e->getMessage());
        respond(['error'=>'Error interno al consultar el catálogo. Revise el registro de errores PHP.'],500);
    }
}

$error='';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '')==='login') {
    $given=(string)($_POST['password'] ?? '');
    if (hash_equals($adminPassword,$given)) {
        session_regenerate_id(true);
        $_SESSION['unspsc_admin']=true;
        $_SESSION['unspsc_csrf']=bin2hex(random_bytes(32));
        header('Location: '.$_SERVER['PHP_SELF']); exit;
    }
    $error='Contraseña incorrecta.';
}
if (empty($_SESSION['unspsc_admin'])):
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Administración UNSPSC</title>
<style>body{font-family:Segoe UI,Arial;background:#f3f6fa;display:grid;place-items:center;min-height:100vh;margin:0;color:#172033}.box{background:white;padding:30px;border:1px solid #dce4ef;border-radius:14px;width:min(390px,90vw);box-shadow:0 8px 30px #10233f12}h1{font-size:22px;margin-top:0}label{display:block;font-size:13px;margin:18px 0 6px}input{box-sizing:border-box;width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:8px}button{margin-top:16px;padding:12px 16px;border:0;border-radius:8px;background:#1769aa;color:white;font-weight:700;width:100%;cursor:pointer}.err{color:#b42318;font-size:13px}</style></head><body><form class="box" method="post"><h1>Administrador UNSPSC</h1><p>Radar BMC–SECOP</p><input type="hidden" name="action" value="login"><label>Contraseña de administración</label><input type="password" name="password" required autofocus><button>Ingresar</button><?php if($error):?><p class="err"><?=htmlspecialchars($error,ENT_QUOTES,'UTF-8')?></p><?php endif;?></form><script src="recorrido.js" defer></script></body></html>
<?php
exit;
endif;
if (empty($_SESSION['unspsc_csrf'])) $_SESSION['unspsc_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['unspsc_csrf'];
try {
    $pdo=pdo_conn($cfg);
    $counts=$pdo->query('SELECT nivel,COUNT(*) total FROM unspsc_catalog WHERE activo=1 GROUP BY nivel')->fetchAll();
    $exclusions=(int)$pdo->query('SELECT COUNT(*) FROM unspsc_exclusiones WHERE activo=1')->fetchColumn();
} catch(Throwable $e) { http_response_code(500); exit('No fue posible conectar con la base de datos.'); }
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Administrador UNSPSC - Radar</title>
<style>
:root{--navy:#10233f;--blue:#1769aa;--bg:#f4f7fb;--line:#dce4ef;--muted:#65738a;--danger:#b42318;--green:#16835b}
*{box-sizing:border-box}body{margin:0;background:var(--bg);font-family:Segoe UI,Arial,sans-serif;color:#172033}header{background:linear-gradient(135deg,var(--navy),#174b72);color:white;padding:22px}header .wrap,main{max-width:1250px;margin:auto}.wrap{padding:0 18px}h1{margin:0;font-size:24px}header p{margin:6px 0 0;color:#d8e8f5}.top{display:flex;justify-content:space-between;align-items:center;gap:12px}.top button{background:#e8eef5;color:var(--navy)}main{padding:20px 18px}.stats{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px}.stat,.panel{background:white;border:1px solid var(--line);border-radius:12px;padding:15px}.stat b{font-size:20px;display:block}.stat span{font-size:12px;color:var(--muted)}.panel{margin-bottom:16px}.search{display:grid;grid-template-columns:1fr 180px auto;gap:10px}input,select{padding:11px;border:1px solid var(--line);border-radius:8px;font-size:14px;width:100%}button{border:0;border-radius:8px;padding:10px 14px;background:var(--blue);color:white;font-weight:700;cursor:pointer}button.secondary{background:#e8eef5;color:var(--navy)}.crumb{font-size:13px;color:var(--muted);margin:12px 0}.results{overflow:auto}.row{display:grid;grid-template-columns:115px 1fr 130px 150px;gap:12px;align-items:center;padding:12px 8px;border-bottom:1px solid #edf1f6}.code{font-family:Consolas,monospace;font-weight:700}.desc{font-size:14px}.sub{font-size:11px;color:var(--muted);margin-top:4px}.tag{font-size:11px;padding:4px 7px;border-radius:20px;background:#eef3f8;color:#34445a;display:inline-block}.excluded{background:#fff3e8;color:#9a4b00}.actions{display:flex;gap:6px;flex-wrap:wrap}.actions button{font-size:12px;padding:8px}.message{padding:10px;border-radius:8px;margin:10px 0;font-size:13px;display:none}.message.ok{display:block;background:#e8f7ef;color:#176344}.message.bad{display:block;background:#fff2f0;color:#b42318}.empty{padding:25px;text-align:center;color:var(--muted)}.scope{font-size:12px;color:var(--muted)}@media(max-width:760px){.search{grid-template-columns:1fr}.row{grid-template-columns:90px 1fr}.row .scope,.row .actions{grid-column:2}.top{align-items:flex-start;flex-direction:column}}
</style></head><body>
<header><div class="wrap top"><div><h1>Administración de categorías UNSPSC</h1><p>Radar BMC–SECOP · Las exclusiones se guardan sin borrar procesos.</p></div><button id="logout" class="secondary">Cerrar sesión</button></div></header>
<main>
<div class="stats">
<?php $labels=[1=>'Segmentos',2=>'Familias',3=>'Clases',4=>'Productos'];foreach($labels as $n=>$label):$v=0;foreach($counts as $c)if((int)$c['nivel']===$n)$v=(int)$c['total'];?>
<div class="stat"><b><?=number_format($v,0,',','.')?></b><span><?=$label?></span></div><?php endforeach;?>
<div class="stat"><b><?=number_format($exclusions,0,',','.')?></b><span>Reglas de exclusión activas</span></div>
</div>
<section class="panel">
<form id="searchForm" class="search"><input id="q" placeholder="Buscar por código o descripción (ej. café, calzado, 5019)"><select id="nivel"><option value="0">Todos los niveles</option><option value="1">Segmentos</option><option value="2">Familias</option><option value="3">Clases</option><option value="4">Productos</option></select><button>Buscar</button></form>
<div class="crumb" id="crumb">Búsqueda en todo el catálogo. También puede explorar desde un segmento.</div>
<div id="message" class="message"></div><div id="results" class="results"><div class="empty">Escriba un término o código para consultar el catálogo.</div></div>
</section>
<section class="panel"><b>Exploración jerárquica</b><p class="scope">Busque un código y use «Ver contenido» para descender a familias, clases y productos.</p><div id="tree"></div></section>
</main>
<script>
const csrf=<?=json_encode($csrf)?>;
const $=s=>document.querySelector(s);
const labels={1:'Segmento',2:'Familia',3:'Clase',4:'Producto'};
let currentTree=null;
async function updateStats(){
    const j=await request(location.pathname+'?action=stats');
    const stats=document.querySelectorAll('.stats .stat b');
    const totals={};
    j.counts.forEach(x=>totals[Number(x.nivel)]=Number(x.total));
    [1,2,3,4].forEach((n,i)=>{if(stats[i])stats[i].textContent=(totals[n]||0).toLocaleString('es-CO');});
    if(stats[4])stats[4].textContent=Number(j.exclusions||0).toLocaleString('es-CO');
}
function esc(s){return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));}
function msg(t,ok=true){const e=$('#message');e.textContent=t;e.className='message '+(ok?'ok':'bad');}
async function request(url,opts={}){const r=await fetch(url,opts);const j=await r.json();if(!r.ok||j.error)throw new Error(j.error||'Error');return j;}
function rowHtml(x){const active=Number(x.exclusion_activa)===1;return `<div class="row"><div><div class="code">${esc(x.codigo)}</div><div class="sub">${labels[x.nivel]}</div></div><div><div class="desc">${esc(x.descripcion)}</div>${x.codigo_padre?`<div class="sub">Padre: ${esc(x.codigo_padre)}</div>`:''}</div><div class="scope">${active?`<span class="tag excluded">Excluido: ${esc(x.alcance)}</span>`:'<span class="tag">Sin exclusión</span>'}</div><div class="actions">${x.nivel<4?`<button class="secondary" data-expand="${esc(x.codigo)}" data-level="${x.nivel}">Ver contenido</button>`:''}<button data-toggle="${esc(x.codigo)}" data-level="${x.nivel}" data-active="${active?0:1}">${active?'Quitar exclusión':'Excluir'}</button></div></div>`;}
function bindRows(root){root.querySelectorAll('[data-toggle]').forEach(b=>b.onclick=async()=>{const scope=prompt('Alcance: ambas, secop o bmc','ambas');if(!scope)return;if(!['ambas','secop','bmc'].includes(scope)){msg('Alcance inválido.',false);return;}const motivo=prompt('Motivo (opcional):','')||'';const fd=new FormData();Object.entries({action:'toggle',csrf,codigo:b.dataset.toggle,nivel:b.dataset.level,activo:b.dataset.active,alcance:scope,motivo}).forEach(([k,v])=>fd.append(k,v));try{
    await request(location.pathname,{method:'POST',body:fd});
    msg('Regla actualizada.');
    await search();
    if(currentTree) await children(currentTree.code,currentTree.level);
    await updateStats();
}catch(e){msg(e.message,false);}});
root.querySelectorAll('[data-expand]').forEach(b=>b.onclick=()=>children(b.dataset.expand,Number(b.dataset.level)));}
async function search(){const q=$('#q').value.trim();const nivel=$('#nivel').value;$('#results').innerHTML='<div class="empty">Buscando…</div>';try{const j=await request(location.pathname+'?action=search&q='+encodeURIComponent(q)+'&nivel='+nivel);$('#results').innerHTML=j.results.length?j.results.map(rowHtml).join(''):'<div class="empty">No se encontraron coincidencias.</div>';bindRows($('#results'));}catch(e){msg(e.message,false);}}
async function children(code,level){currentTree={code,level};$('#tree').innerHTML='<div class="empty">Consultando…</div>';try{const j=await request(location.pathname+'?action=children&codigo='+encodeURIComponent(code)+'&nivel='+level);$('#crumb').textContent='Contenido de '+code+' · '+labels[level+1]+'s';$('#tree').innerHTML=j.results.length?j.results.map(rowHtml).join(''):'<div class="empty">No hay elementos dependientes.</div>';bindRows($('#tree'));}catch(e){msg(e.message,false);}}
$('#searchForm').onsubmit=e=>{e.preventDefault();search();};
updateStats().catch(e=>msg(e.message,false));
$('#logout').onclick=async()=>{const fd=new FormData();fd.append('action','logout');fd.append('csrf',csrf);try{await request(location.pathname,{method:'POST',body:fd});location.reload();}catch(e){msg(e.message,false);}};
</script><script src="recorrido.js" defer></script></body></html>
