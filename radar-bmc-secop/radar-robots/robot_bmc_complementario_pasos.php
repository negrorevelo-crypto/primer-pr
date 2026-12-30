<?php
/**
 * Robot BMC complementario por pasos.
 * Una sola consulta remota por ejecución para evitar el timeout de IIS/FastCGI.
 * Solo modifica bmc_etapas, bmc_documentos, bmc_lotes, bmc_negociaciones
 * y la tabla de control bmc_complementario_control.
 */
require_once __DIR__ . '/bmc_lib.php';

if (PHP_SAPI !== 'cli') {
    if (!hash_equals((string)BMC_CLAVE, (string)($_GET['k'] ?? ''))) {
        http_response_code(403);
        exit('Clave incorrecta.');
    }
    header('Content-Type: text/plain; charset=utf-8');
}
set_time_limit(45);

const BMC_COMP_BASE = 'https://bpmapps.bolsamercantil.com.co/transparencia/Transparencia.aspx/';

function bc_peticion(string $servicio, array $payload): array {
    $cookie = tempnam(sys_get_temp_dir(), 'bmcp');
    try {
        $pagina = bmc_http(BMC_URL_PAGINA, 'GET', [], null, $cookie);
        if ($pagina['codigo'] !== 200) {
            throw new RuntimeException("Página BMC HTTP {$pagina['codigo']}");
        }
        sleep(max(2, (int)BMC_PAUSA));
        $headers = [
            'Accept: application/json, text/javascript, */*; q=0.01',
            'Content-Type: application/json; charset=UTF-8',
            'Origin: https://bpmapps.bolsamercantil.com.co',
            'Referer: ' . BMC_URL_PAGINA,
            'X-Requested-With: XMLHttpRequest'
        ];
        $r = bmc_http(BMC_COMP_BASE . $servicio, 'POST', $headers,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $cookie);
        if ($r['codigo'] !== 200) throw new RuntimeException("$servicio HTTP {$r['codigo']}");
        $j = json_decode($r['cuerpo'], true);
        if (!is_array($j)) throw new RuntimeException("$servicio no devolvió JSON válido");
        if (array_key_exists('d', $j)) {
            $d = $j['d'];
            if (is_string($d)) {
                $x = json_decode($d, true);
                if ($x !== null) $d = $x;
            }
            return $d;
        }
        return $j;
    } finally {
        @unlink($cookie);
    }
}

function bc_rows($x): array {
    if (!is_array($x)) return [];
    if (array_is_list($x)) return $x;
    foreach (['data','Data','Items','items','Lista','lista','Result','resultado'] as $k) {
        if (isset($x[$k]) && is_array($x[$k]) && array_is_list($x[$k])) return $x[$k];
    }
    return [];
}
function bc_normkey(string $s): string {
    return preg_replace('/[^a-z0-9]/', '', bmc_norm($s));
}
function bc_val(array $row, array $keys): ?string {
    $v = [];
    foreach ($row as $k => $x) if (!is_array($x) && $x !== null) $v[bc_normkey((string)$k)] = trim((string)$x);
    foreach ($keys as $k) {
        $k = bc_normkey($k);
        if (($v[$k] ?? '') !== '') return $v[$k];
    }
    return null;
}
function bc_date($v): ?string {
    return ($v === null || $v === '') ? null : bmc_fecha((string)$v);
}
function bc_dt($v): ?string {
    $d = bc_date($v);
    return $d ? $d . ' 00:00:00' : null;
}
function bc_json($v): string {
    return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
}
function bc_etapa(PDO $db, string $con, string $codigo, string $nombre, $fecha,
                  $boletin=null, $fechaPub=null, $fechaRueda=null, $estado=null, $raw=null): void {
    $sql = "INSERT INTO bmc_etapas
      (consecutivo,etapa_codigo,etapa_nombre,fecha_etapa,numero_boletin,fecha_publicacion,fecha_rueda,estado_boletin,datos_json,actualizado_en)
      VALUES (?,?,?,?,?,?,?,?,?,NOW())
      ON DUPLICATE KEY UPDATE etapa_nombre=VALUES(etapa_nombre),fecha_etapa=VALUES(fecha_etapa),
      numero_boletin=VALUES(numero_boletin),fecha_publicacion=VALUES(fecha_publicacion),
      fecha_rueda=VALUES(fecha_rueda),estado_boletin=VALUES(estado_boletin),datos_json=VALUES(datos_json),actualizado_en=NOW()";
    $db->prepare($sql)->execute([$con,$codigo,$nombre,bc_dt($fecha),$boletin,bc_dt($fechaPub),bc_dt($fechaRueda),$estado,bc_json($raw)]);
}
function bc_docs(PDO $db, string $con, string $etapa, string $servicio, $respuesta, ?string $boletin=null): int {
    $sql = "INSERT INTO bmc_documentos
      (consecutivo,etapa_codigo,servicio,documento_id,numero_boletin,nombre_documento,nombre_archivo,tipo_documento,fecha_publicacion,url_descarga,datos_json,actualizado_en)
      VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW())
      ON DUPLICATE KEY UPDATE numero_boletin=VALUES(numero_boletin),nombre_documento=VALUES(nombre_documento),
      nombre_archivo=VALUES(nombre_archivo),tipo_documento=VALUES(tipo_documento),fecha_publicacion=VALUES(fecha_publicacion),
      url_descarga=VALUES(url_descarga),datos_json=VALUES(datos_json),actualizado_en=NOW()";
    $q=$db->prepare($sql); $n=0;
    foreach (bc_rows($respuesta) as $r) {
        if (!is_array($r)) continue;
        $id=bc_val($r,['ID','IdDocumento','DocumentoId']); if (!$id) continue;
        $archivo=bc_val($r,['NameDocumento']);
        $url=$archivo ? 'https://bpmapps.bolsamercantil.com.co/transparencia/Descargar.aspx?Nombre='.rawurlencode($archivo).'&idDoc='.rawurlencode($id) : null;
        $q->execute([$con,$etapa,$servicio,$id,$boletin,bc_val($r,['NombreDocumento']),$archivo,
            bc_val($r,['TipoDocumento']),bc_dt(bc_val($r,['FechaPublicacion','FechaPublicacionString'])),$url,bc_json($r)]);
        $n++;
    }
    return $n;
}
function bc_control(PDO $db, string $con, string $paso, array $extra=[]): void {
    $campos = ['paso=?','ultimo_error=NULL'];
    $vals = [$paso];
    foreach (['boletin_seleccion','boletin_negociacion','operaciones_json','operacion_indice','estado'] as $k) {
        if (array_key_exists($k,$extra)) { $campos[]="$k=?"; $vals[]=$extra[$k]; }
    }
    $vals[]=$con;
    $db->prepare('UPDATE bmc_complementario_control SET '.implode(',',$campos).' WHERE consecutivo=?')->execute($vals);
}

$db=bmc_db();
if ((int)$db->query("SELECT GET_LOCK('radar_bmc_complementario_pasos',0)")->fetchColumn() !== 1) {
    exit("Ya hay una ejecución complementaria activa.\n");
}
try {
    // Crear automáticamente la cola de procesos aún no registrados en la tabla de control.
    $db->exec("INSERT IGNORE INTO bmc_complementario_control (consecutivo,paso,estado)
               SELECT p.consecutivo,'encabezado','pendiente' FROM bmc_proceso p");
    // Retomar primero el proceso que ya quedó en ejecución.
    $ctl=$db->query("SELECT * FROM bmc_complementario_control
                     WHERE estado='en_proceso'
                     ORDER BY actualizado_en ASC
                     LIMIT 1")->fetch(PDO::FETCH_ASSOC);

    // Si no hay ninguno en curso, tomar el pendiente más antiguo y reservarlo.
    if (!$ctl) {
        $ctl=$db->query("SELECT * FROM bmc_complementario_control
                         WHERE estado='pendiente'
                         ORDER BY actualizado_en ASC, CAST(consecutivo AS UNSIGNED) ASC
                         LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if ($ctl) {
            $q=$db->prepare("UPDATE bmc_complementario_control
                             SET estado='en_proceso', actualizado_en=NOW()
                             WHERE consecutivo=? AND estado='pendiente'");
            $q->execute([$ctl['consecutivo']]);
            $ctl['estado']='en_proceso';
        }
    }

    if (!$ctl) {
        echo "Todos los procesos de la cola están completos.\n";
        exit;
    }

    $con=(string)$ctl['consecutivo'];
    $paso=$ctl['paso'];
    echo "Consecutivo: $con\nPaso: $paso\n";

    try {
        switch ($paso) {
            case 'encabezado':
                $resp=bc_peticion('EncabezadoDetalle',['Consecutivo'=>$con]);
                $rows=bc_rows($resp);
                if (!$rows && is_array($resp) && isset($resp['Consecutivo'])) $rows=[$resp];
                if (!$rows || !is_array($rows[0])) throw new RuntimeException('EncabezadoDetalle sin detalle.');
                $e=$rows[0];
                $map=[
                    ['manifestacion_interes','Manifestación de Interés','Manifestacion',null],
                    ['rueda_seleccion','Rueda de Selección','RuedaSeleccion',$e['BoletinRuedaSeleccion']??null],
                    ['respuesta_observaciones','Respuesta de Observaciones','Respuesta',null],
                    ['convocatoria_negociacion','Convocatoria Rueda de Negociación','Convocatoria',$e['BoletinRuedaNegociacion']??null],
                    ['rueda_negociacion','Rueda de Negociación','RuedaNegociacion',$e['BoletinRuedaNegociacion']??null],
                    ['seguimiento_negociacion','Seguimiento de la Negociación','SeguimientoNegociacion',null]
                ];
                foreach($map as [$c,$n,$f,$b]) {
                    if ((string)$b==='0') $b=null;
                    bc_etapa($db,$con,$c,$n,$e[$f]??null,$b,null,null,null,['campo'=>$f,'detalle'=>$e]);
                }
                bc_control($db,$con,'docs_estudios');
                echo "Cronología guardada. Próximo paso: documentos de estudios.\n";
                break;

            case 'docs_estudios':
            case 'docs_manifestacion':
            case 'docs_respuesta':
                $cfg=[
                    'docs_estudios'=>['planeacion','estudios_entidad'],
                    'docs_manifestacion'=>['manifestacionintereses','manifestacion_interes'],
                    'docs_respuesta'=>['respuestaobservaciones','respuesta_observaciones']
                ][$paso];
                $r=bc_peticion('Documentos',['Consecutivo'=>$con,'Panel'=>$cfg[0]]);
                $n=bc_docs($db,$con,$cfg[1],'Documentos',$r);
                $next=['docs_estudios'=>'docs_manifestacion','docs_manifestacion'=>'docs_respuesta','docs_respuesta'=>'rueda_seleccion'][$paso];
                bc_control($db,$con,$next);
                echo "Documentos guardados: $n. Próximo paso: $next.\n";
                break;

            case 'rueda_seleccion':
                $r=bc_peticion('Rueda',['Consecutivo'=>$con,'Rueda'=>'Seleccion']);
                $rows=bc_rows($r); $boletin=null;
                foreach($rows as $x) if(is_array($x)) {
                    $boletin=bc_val($x,['NumBoletin','NumeroBoletin','Boletin']);
                    bc_etapa($db,$con,'rueda_seleccion','Rueda de Selección',
                        $x['FechaRueda']??null,$boletin,$x['FechaPublicacion']??null,
                        $x['FechaRueda']??null,$x['EstadoBoletin']??null,$x);
                }
                bc_control($db,$con,'docs_rueda_seleccion',['boletin_seleccion'=>$boletin]);
                echo "Rueda de selección consultada. Boletín: ".($boletin??'no disponible').".\n";
                break;

            case 'docs_rueda_seleccion':
                $b=$ctl['boletin_seleccion'];
                if($b) {
                    $r=bc_peticion('DocumentosRueda',['NumBoletin'=>(string)$b,'Rueda'=>'Seleccion','consecutivo'=>$con]);
                    $n=bc_docs($db,$con,'rueda_seleccion','DocumentosRueda',$r,(string)$b);
                } else $n=0;
                bc_control($db,$con,'rueda_negociacion');
                echo "Documentos de selección: $n.\n";
                break;

            case 'rueda_negociacion':
                $r=bc_peticion('Rueda',['Consecutivo'=>$con,'Rueda'=>'ConvocatoriaNegociacion']);
                $rows=bc_rows($r); $b=null;
                foreach($rows as $x) if(is_array($x)) {
                    $b=bc_val($x,['NumBoletin','NumeroBoletin','Boletin']);
                    bc_etapa($db,$con,'convocatoria_negociacion','Convocatoria Rueda de Negociación',
                        null,$b,$x['FechaPublicacion']??null,$x['FechaRueda']??null,$x['EstadoBoletin']??null,$x);
                }
                if(!$b && !empty($ctl['boletin_negociacion'])) $b=$ctl['boletin_negociacion'];
                bc_control($db,$con,$b?'docs_rueda_negociacion':'siguiente_proceso',['boletin_negociacion'=>$b]);
                echo "Convocatoria consultada. Boletín: ".($b??'no disponible').".\n";
                break;

            case 'docs_rueda_negociacion':
                $b=$ctl['boletin_negociacion'];
                $r=bc_peticion('DocumentosRueda',['NumBoletin'=>(string)$b,'Rueda'=>'ConvocatoriaNegociacion','consecutivo'=>$con]);
                $n=bc_docs($db,$con,'convocatoria_negociacion','DocumentosRueda',$r,(string)$b);
                bc_control($db,$con,'lotes');
                echo "Documentos de convocatoria: $n.\n";
                break;

            case 'lotes':
                $r=bc_peticion('RuedaLotes',['consecutivo'=>$con,'boletin'=>(string)$ctl['boletin_negociacion']]);
                $ops=[]; $n=0;
                $sql="INSERT INTO bmc_lotes (consecutivo,numero_boletin,numero_lote,descripcion,estado_lote,codigo_operacion,datos_json,actualizado_en)
                      VALUES (?,?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE descripcion=VALUES(descripcion),
                      estado_lote=VALUES(estado_lote),codigo_operacion=VALUES(codigo_operacion),datos_json=VALUES(datos_json),actualizado_en=NOW()";
                $q=$db->prepare($sql);
                foreach(bc_rows($r) as $x) if(is_array($x)) {
                    $l=bc_val($x,['NumeroLote','Lote']); if(!$l) continue;
                    $op=bc_val($x,['CodigoOperacion','NumeroOperacion']);
                    $q->execute([$con,$ctl['boletin_negociacion'],$l,bc_val($x,['Descripcion','NombreLote']),
                        bc_val($x,['EstadoLote','Estado']),$op,bc_json($x)]);
                    if($op) $ops[$op]=true; $n++;
                }
                $lista=array_keys($ops);
                bc_control($db,$con,$lista?'operaciones':'siguiente_proceso',['operaciones_json'=>bc_json($lista),'operacion_indice'=>0]);
                echo "Lotes guardados: $n. Operaciones: ".count($lista).".\n";
                break;

            case 'operaciones':
                $ops=json_decode((string)$ctl['operaciones_json'],true) ?: [];
                $i=(int)$ctl['operacion_indice'];
                if(!isset($ops[$i])) { bc_control($db,$con,'siguiente_proceso'); echo "Operaciones terminadas.\n"; break; }
                $op=(string)$ops[$i];
                $r=bc_peticion('NegociacionWS',['numeroOperacion'=>$op]);
                $rows=bc_rows($r);
                if(!$rows && is_array($r) && !array_is_list($r)) $rows=[$r];
                $sql="INSERT INTO bmc_negociaciones (numero_operacion,consecutivo,fecha_entrega_final,porcentaje_avance,adiciones,incumplimiento,datos_json,actualizado_en)
                      VALUES (?,?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE consecutivo=VALUES(consecutivo),
                      fecha_entrega_final=VALUES(fecha_entrega_final),porcentaje_avance=VALUES(porcentaje_avance),
                      adiciones=VALUES(adiciones),incumplimiento=VALUES(incumplimiento),datos_json=VALUES(datos_json),actualizado_en=NOW()";
                foreach($rows as $x) if(is_array($x)) {
                    $fecha=bc_val($x,['FechaEntregaFinal','FechaDeEntregaFinal','FechaEntrega']);
                    $av=bc_val($x,['PorcentajeAvance','PorcentajeDeAvanceDeLaOperacion','Avance']);
                    $av=$av===null?null:(float)str_replace(',','.',preg_replace('/[^0-9,.-]/','',$av));
                    $db->prepare($sql)->execute([$op,$con,bc_dt($fecha),$av,bc_val($x,['Adiciones','Adicion']),bc_val($x,['Incumplimiento']),bc_json($x)]);
                }
                $i++;
                bc_control($db,$con,$i<count($ops)?'operaciones':'siguiente_proceso',['operacion_indice'=>$i]);
                echo "Operación $op consultada.\n";
                break;

            case 'siguiente_proceso':
                bc_control($db,$con,'completo',['estado'=>'completo']);
                echo "Proceso $con completado. La siguiente ejecución tomará otro proceso.\n";
                break;

            default:
                throw new RuntimeException("Paso desconocido: $paso");
        }
    } catch(Throwable $e) {
        $db->prepare("UPDATE bmc_complementario_control SET ultimo_error=?,actualizado_en=NOW() WHERE consecutivo=?")
           ->execute([$e->getMessage(),$con]);
        throw $e;
    }
} finally {
    $db->query("SELECT RELEASE_LOCK('radar_bmc_complementario_pasos')");
}
