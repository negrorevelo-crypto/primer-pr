<?php
declare(strict_types=1);

/**
 * Ordena un informe de Informa Colombia (IA-01, IC-01 o IF-01) en secciones
 * listas para mostrar, y saca los campos que coinciden con la ficha del Radar.
 *
 * Devuelve:
 *   empresa   => nombre, nit, estado, ciudad
 *   campos    => campos de empresas_perfil (razon_social, correo_contacto…)
 *   secciones => [titulo, tipo: datos|tabla|texto, filas|columnas|texto, nota]
 *
 * No muestra cédulas de las personas (administradores).
 */

/** Convierte un objeto suelto en lista (el JSON viene de XML). */
function inf_lista($v): array {
    if ($v === null || $v === '' || $v === []) return [];
    if (is_array($v) && array_is_list($v)) return $v;
    return [$v];
}

/** Texto limpio; corrige letras que Informa manda mal codificadas. */
function inf_txt($v): string {
    if (is_array($v)) $v = $v['content'] ?? ($v['VALOR'] ?? ($v['DES'] ?? ''));
    if (is_array($v)) return '';
    $s = trim((string)$v);
    return strtr($s, ['µ' => 'Á', '¥' => 'Ñ']);
}

/** 20240331 → 31/03/2024 */
function inf_fecha($v): string {
    $s = inf_txt($v);
    if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $s, $m)) return "$m[3]/$m[2]/$m[1]";
    return $s;
}

function inf_numero($v, int $dec = 0): string {
    if ($v === null || $v === '' || !is_numeric($v)) return '';
    return number_format((float)$v, $dec, ',', '.');
}

function inf_pesos($v): string {
    $n = inf_numero($v);
    return $n === '' ? '' : '$' . $n;
}

/** El registro marcado ACTUAL=1, o el primero. */
function inf_actual($v): array {
    $l = inf_lista($v);
    foreach ($l as $x) if (is_array($x) && (string)($x['ACTUAL'] ?? '') === '1') return $x;
    return is_array($l[0] ?? null) ? $l[0] : [];
}

function inf_si_no($v): string {
    $s = strtolower(inf_txt($v));
    if ($s === '1' || $s === 'sí' || $s === 'si') return 'Sí';
    if ($s === '0' || $s === 'no') return 'No';
    return inf_txt($v);
}

/** Quita filas vacías de una sección de datos. */
function inf_datos(string $titulo, array $filas, string $nota = ''): ?array {
    $f = [];
    foreach ($filas as [$k, $v]) if (trim((string)$v) !== '') $f[] = [$k, (string)$v];
    return $f ? ['titulo' => $titulo, 'tipo' => 'datos', 'filas' => $f, 'nota' => $nota] : null;
}

function inf_tabla(string $titulo, array $columnas, array $filas, string $nota = ''): ?array {
    return $filas ? ['titulo' => $titulo, 'tipo' => 'tabla', 'columnas' => $columnas, 'filas' => $filas, 'nota' => $nota] : null;
}

function informa_ficha(array $informe): array {
    $j = $informe['informeJson'] ?? $informe;
    if (is_string($j)) $j = json_decode($j, true) ?: [];
    if (!is_array($j)) $j = [];
    return isset($j['ETIQUETA_EMPRESA_SINTESIS_INTERNACIONAL']) ? inf_ficha_abreviado($j) : inf_ficha_completo($j);
}

/* ---------- Informe Abreviado (IA-01) ---------- */
function inf_ficha_abreviado(array $j): array {
    $s = $j['ETIQUETA_EMPRESA_SINTESIS_INTERNACIONAL'];
    $adm = $j['ADMINISTRADORES_PRINCIPALES_INTERNACIONAL'] ?? [];
    $lista = $adm['LISTA_ADMINISTRADORES'] ?? [];

    $representantes = [];
    $repLegal = '';
    foreach (['ADMIN_FIRMA', 'ADMIN_FUNCION', 'ADMIN_CONSEJO', 'ADMIN_AUDITOR'] as $grupo) {
        foreach (inf_lista($lista[$grupo]['ADMINISTRADOR'] ?? null) as $a) {
            $cargo = inf_txt($a['CARGO'] ?? '');
            if ($repLegal === '' && strtoupper($cargo) === 'REPRESENTANTE LEGAL') $repLegal = inf_txt($a['NOMBRE'] ?? '');
            if (count($representantes) < 12) $representantes[] = [$cargo, inf_txt($a['NOMBRE'] ?? ''), inf_txt($a['FECHA_NOMBRAMIENTO'] ?? '')];
        }
    }

    $relacionadas = [];
    foreach (inf_lista($s['REL_EMPRESAS']['REL_EMPRESA_REGISTRO'] ?? null) as $r) {
        $tipo = ucfirst(strtolower(inf_txt($r['TIPO_RELACION'] ?? '')));
        foreach (array_slice(inf_lista($r['EMPRESA'] ?? null), 0, 8) as $e) $relacionadas[] = [$tipo, inf_txt($e)];
    }

    $secundarias = inf_txt($s['ACTIVIDADES_SECUNDARIAS']['REL_ACTIVIDADES_SECUNDARIAS'] ?? '');
    if (is_array($s['ACTIVIDADES_SECUNDARIAS']['REL_ACTIVIDADES_SECUNDARIAS'] ?? null)) {
        $secundarias = implode(' · ', array_map('inf_txt', $s['ACTIVIDADES_SECUNDARIAS']['REL_ACTIVIDADES_SECUNDARIAS']));
    }
    $web = inf_txt($s['URL'] ?? '');
    $estado = inf_txt($s['ESTADO_EMPRESA'] ?? '');
    $empleados = $s['NUMEMPLEADOS_FIJ'] ?? '';

    $secciones = array_values(array_filter([
        inf_datos('Identificación', [
            ['Razón social', inf_txt($s['DENOMINACION'] ?? '')],
            ['Nombre comercial', inf_txt($s['DENOMINACION_COMERCIAL'] ?? '')],
            ['Sigla', inf_txt($s['SIGLAS'] ?? '')],
            ['NIT', inf_txt($s['ID_FISCAL'] ?? '')],
            ['Matrícula mercantil', inf_txt($s['ID_MERCANTIL'] ?? '')],
            ['Número DUNS', inf_txt($s['ID_DUNS'] ?? '')],
            ['Forma jurídica', inf_txt($s['FORMA_JURIDICA'] ?? '')],
            ['Fecha de constitución', inf_txt($s['FECHA_CONSTITUCION'] ?? '')],
            ['Vigencia hasta', inf_txt($s['FECHA_VIGENCIA'] ?? '')],
            ['Estado', trim($estado . (inf_txt($s['FECHA_ESTADO'] ?? '') ? ' (desde ' . inf_txt($s['FECHA_ESTADO']) . ')' : ''))],
            ['Cámara de Comercio', inf_txt($s['CAMARA_REGISTRO_ACTUAL'] ?? '')],
            ['Nombre anterior', inf_txt($s['DENOMINACION_ANTIGUA'] ?? '')],
        ]),
        inf_datos('Contacto y ubicación', [
            ['Dirección', inf_txt($s['DOMICILIO_SOCIAL'] ?? '')],
            ['Ciudad', inf_txt($s['CIUDAD'] ?? '')],
            ['Teléfono', inf_txt($s['TELEFONO'] ?? '')],
            ['Correo', strtolower(inf_txt($s['EMAIL'] ?? ''))],
            ['Sitio web', strtolower($web)],
            ['Establecimientos', inf_txt($s['NUM_ESTABLECIMIENTOS'] ?? '')],
        ]),
        inf_datos('Actividad', [
            ['Actividad principal', inf_txt($s['ACTIVIDAD'] ?? '')],
            ['Actividades secundarias', $secundarias],
            ['Empleados', inf_numero($empleados)],
            ['Importa', inf_si_no($s['FLAG_IMPORT'] ?? '')],
            ['Exporta', inf_si_no($s['FLAG_EXPORT'] ?? '')],
            ['Cotiza en bolsa', inf_si_no($s['COTIZACION'] ?? '')],
        ]),
        inf_datos('Capital', [
            ['Capital social', inf_txt($s['CAPITAL_SOCIAL'] ?? '')],
            ['Capital pagado', inf_txt($s['CAPITAL_DESEMBOLSADO'] ?? '')],
        ]),
        inf_tabla('Representantes y administradores', ['Cargo', 'Nombre', 'Desde'], $representantes,
            ($adm['NUM_ADMINISTRADORES'] ?? '') !== '' ? 'Informa registra ' . inf_txt($adm['NUM_ADMINISTRADORES']) . ' administradores; se muestran los principales.' : ''),
        inf_tabla('Empresas relacionadas', ['Relación', 'Empresa'], $relacionadas),
        ($o = inf_txt($s['OBJETO_SOCIAL'] ?? '')) !== '' ? ['titulo' => 'Objeto social', 'tipo' => 'texto', 'texto' => $o] : null,
        ($l = inf_txt($j['INFORMACION_COMPLEMENTARIA_INTERNACIONAL']['DETALLE'] ?? '')) !== '' ? ['titulo' => 'Listas restrictivas', 'tipo' => 'texto', 'texto' => $l] : null,
    ]));

    return [
        'empresa' => [
            'nombre' => inf_txt($s['DENOMINACION'] ?? ''),
            'nit' => inf_txt($s['ID_FISCAL'] ?? ''),
            'estado' => $estado,
            'ciudad' => inf_txt($s['CIUDAD'] ?? ''),
            'nota' => '',
            'riesgo' => '',
        ],
        'campos' => array_filter([
            'razon_social' => inf_txt($s['DENOMINACION'] ?? ''),
            'representante_legal' => $repLegal,
            'correo_contacto' => strtolower(inf_txt($s['EMAIL'] ?? '')),
            'telefono_contacto' => inf_txt($s['TELEFONO'] ?? ''),
            'direccion' => inf_txt($s['DOMICILIO_SOCIAL'] ?? ''),
            'sitio_web' => inf_web($web),
            'camara_comercio' => inf_txt($s['CAMARA_REGISTRO_ACTUAL'] ?? ''),
            'matricula_mercantil' => inf_txt($s['ID_MERCANTIL'] ?? ''),
            'estado_registro' => $estado,
        ], static fn($v) => $v !== ''),
        'secciones' => $secciones,
    ];
}

function inf_web(string $web): string {
    if ($web === '') return '';
    return preg_match('#^https?://#i', $web) ? $web : 'https://' . strtolower($web);
}

/* ---------- Informes Comercial (IC-01) y Financiero (IF-01) ---------- */
function inf_ficha_completo(array $j): array {
    $den = $j['DENOMINACION'] ?? [];
    $razon = inf_txt(inf_actual($den['RAZONSOCIAL'] ?? null)['VALOR'] ?? '');
    $ids = $j['ID_ANEXA'] ?? [];
    $legal = $j['INFO_LEGAL'] ?? [];
    $estadoEmp = $j['ESTADOEMPRESA'] ?? [];
    $estado = inf_txt($estadoEmp['DESESTADO'] ?? '');

    // Dirección y contacto
    $sede = inf_actual($j['DIRECCION']['SEDESOCIAL'] ?? null);
    $direccion = trim(implode(' ', array_filter([inf_txt($sede['DESC_TIPOVIA'] ?? ''), inf_txt($sede['VIA'] ?? ''), inf_txt($sede['NUMEROVIA'] ?? '')])));
    $ciudad = inf_txt($sede['LOCALIDAD'] ?? '');
    $contacto = $j['CONTACTO'] ?? [];
    $tel = inf_actual($contacto['TELEFONO'] ?? null);
    $telefono = trim(inf_txt($tel['PREFIJOZONA'] ?? '') . ' ' . inf_txt($tel['VALOR'] ?? ''));
    $correo = strtolower(inf_txt(inf_actual($contacto['EMAIL'] ?? null)['VALOR'] ?? ''));
    $web = inf_txt(inf_actual($j['DIRECCION']['WEB'] ?? null)['VALOR'] ?? '');

    // Actividad
    $actividades = [];
    foreach (inf_lista(inf_actual($j['ACTIVIDADES']['CODIGO'] ?? null)['ACTIVIDAD'] ?? null) as $a) {
        $actividades[] = [inf_txt($a['CODIGO'] ?? ''), inf_txt($a['DESC_FORMATO_LOCAL'] ?? ''), !empty($a['PRINCIPAL']) ? 'Principal' : 'Secundaria'];
    }
    $objeto = inf_txt(inf_actual($j['ACTIVIDADES']['TEXTO']['ACTIVIDAD'] ?? null)['TEXTO'] ?? '');
    $emp = $j['EMPLEADOS']['ACTUAL'] ?? [];
    $ext = $j['ACTEXTERNA']['ACTUAL'] ?? [];

    // Administradores (sin cédulas)
    $admins = [];
    $repLegal = '';
    foreach (inf_lista($j['ADMINISTRADORES']['ADMINISTRADOR'] ?? null) as $a) {
        if ((string)($a['ACTUAL'] ?? '1') !== '1') continue;
        $nombre = trim(implode(' ', array_filter([inf_txt($a['NOMBRE'] ?? ''), inf_txt($a['APELLIDO1'] ?? ''), inf_txt($a['APELLIDO2'] ?? ''), inf_txt($a['RAZONSOCIAL'] ?? '')])));
        $cargo = inf_txt($a['DESC_CARGO'] ?? '');
        if ($repLegal === '' && strtoupper($cargo) === 'REPRESENTANTE LEGAL') $repLegal = $nombre;
        if (count($admins) < 15) $admins[] = [$cargo, $nombre, inf_fecha($a['FEC_EFECTO'] ?? '')];
    }

    // Evaluación de riesgo
    $ev = $j['EVALUACION'] ?? [];
    $nota = inf_txt($ev['NOTA'] ?? '');
    $riesgo = inf_txt($ev['TEXTO_NOTA'] ?? '');

    // Estados financieros
    $balances = [];
    $divisa = '';
    foreach (inf_lista($j['BALANCES']['PRIORITARIO'] ?? null) as $b) {
        $p = $b['PARTIDAS'] ?? [];
        $ingresos = $p['R']['RAIE']['VALOR'] ?? ($p['R']['RAIE']['RAIE4120']['VALOR'] ?? null);
        $divisa = $divisa ?: inf_txt($b['COD_DIVISA'] ?? '');
        $meses = (int)($b['DURACION'] ?? 12);
        $balances[] = [
            inf_txt($b['EJERCICIO'] ?? '') . ($meses && $meses !== 12 ? " ($meses meses)" : ''),
            inf_fecha($b['FEC_CIERRE'] ?? ''),
            inf_numero($p['AC']['VALOR'] ?? null),
            inf_numero($p['P']['PS']['VALOR'] ?? null),
            inf_numero($p['P']['PT']['VALOR'] ?? null),
            inf_numero($ingresos, 0),
            inf_numero($p['R']['VALOR'] ?? null),
            ucfirst(strtolower(inf_txt($b['DESC_FUENTE'] ?? ''))),
        ];
    }

    $ratios = [];
    $vistos = [];
    foreach (inf_lista($j['BALANCES']['RATIOS']['EJERCICIO'] ?? null) as $r) {
        $clave = json_encode($r);
        if (isset($vistos[$clave])) continue;
        $vistos[$clave] = true;
        $ratios[] = [
            inf_txt($r['ANYO'] ?? ''),
            inf_numero($r['LIQUIDEZ']['RAZON_CORRIENTE'] ?? null, 2),
            inf_numero($r['LIQUIDEZ']['PRUEBA_ACIDA'] ?? null, 2),
            ($x = inf_numero($r['ENDEUDAMIENTO']['ENDEUDAMIENTO'] ?? null, 1)) !== '' ? "$x %" : '',
            ($x = inf_numero($r['RENTABILIDAD']['OPERACIONAL'] ?? null, 1)) !== '' ? "$x %" : '',
            ($x = inf_numero($r['RENTABILIDAD']['PATRIMONIO'] ?? null, 1)) !== '' ? "$x %" : '',
            ($x = inf_numero($r['RENTABILIDAD']['ACTIVO'] ?? null, 1)) !== '' ? "$x %" : '',
        ];
    }

    // Relaciones comerciales
    $rel = [];
    $rt = $j['RELTERCEROS'] ?? [];
    foreach (['BANCOS' => ['BANCO', 'Banco'], 'ASEGURADORAS' => ['ASEGURADORA', 'Aseguradora'], 'CLIENTES' => ['CLIENTE', 'Cliente'], 'PROVEEDORES' => ['PROVEEDOR', 'Proveedor']] as $g => [$k, $tipo]) {
        foreach (array_slice(inf_lista($rt[$g][$k] ?? null), 0, 6) as $e) $rel[] = [$tipo, inf_txt($e['RAZONSOCIAL'] ?? ''), inf_txt($e['IDENT_EMPRESA'] ?? '')];
    }
    $refs = [];
    foreach (array_slice(inf_lista($j['REFCOMERCIAL']['COMERCIAL']['PROVEEDOR'] ?? null), 0, 8) as $r) {
        $refs[] = [inf_txt($r['RAZONSOCIAL'] ?? ''), inf_txt($r['PRODUCTO'] ?? ''), inf_txt($r['COMPOR_PAGO_LOCAL'] ?? ''), inf_txt($r['PLAZO_PAGO_LOCAL'] ?? ''), inf_pesos($r['IMPORTE'] ?? null)];
    }
    $particip = [];
    foreach (array_slice(inf_lista($j['VINCFINAN']['PARTICIPACIONES']['PARTICIPACION'] ?? null), 0, 10) as $p) {
        $particip[] = [inf_txt($p['RAZONSOCIAL'] ?? ''), inf_txt($p['IDENT_EMPRESA'] ?? '')];
    }

    // Procesos judiciales (solo resumen)
    $vig = $j['INCIDENCIAS']['JUDICIALES']['VIGENTES'] ?? [];
    $incid = [];
    foreach (array_slice(inf_lista($vig['INCIDENCIA'] ?? null), 0, 8) as $i) {
        $incid[] = [inf_fecha($i['FEC_EFECTO'] ?? ''), ucfirst(strtolower(inf_txt($i['DES_INCIDENCIA'] ?? '')))];
    }
    $totalInc = inf_txt($vig['NUMTOTAL'] ?? '');

    $oblig = [];
    foreach (array_slice(inf_lista($j['OBLIGACIONES']['OBLIGACION'] ?? null), 0, 5) as $o) {
        $oblig[] = [inf_txt($o['PERIODO'] ?? ''), ucfirst(strtolower(inf_txt($o['DES_TIPO'] ?? ''))), ucfirst(strtolower(inf_txt($o['DES_SITU'] ?? ''))), inf_fecha($o['FECHA_EJECUCION'] ?? '')];
    }

    $cap = $j['CAPITAL']['ACTUAL'] ?? [];
    $pol = $j['POLVENTAS'] ?? [];

    $secciones = array_values(array_filter([
        inf_datos('Evaluación de riesgo', [
            ['Nota de Informa', $nota !== '' ? "$nota / 100" : ''],
            ['Riesgo', $riesgo],
            ['Opinión de crédito', inf_txt($ev['NOTA_PRUDENCIA'] ?? '')],
            ['Situación financiera', inf_txt($ev['SINTESIS_SITUACION_FINANCIERA'] ?? '')],
            ['Trayectoria', inf_txt($ev['SINTESIS_TRAYECTORIA'] ?? '')],
            ['Procesos judiciales', inf_txt($ev['SINTESIS_INCIDENTES'] ?? '')],
            ['Tipo de empresa', inf_txt($ev['SINTESIS_TIPOLOGIA'] ?? '')],
            ['Listas restrictivas', inf_txt($ev['OPINION_CLIENTE'] ?? '')],
            ['Fecha de la evaluación', inf_fecha($ev['FEC_CALCULO'] ?? '')],
        ]),
        inf_datos('Identificación', [
            ['Razón social', $razon],
            ['Nombre comercial', inf_txt(inf_actual($den['DENOCOMERCIAL'] ?? null)['VALOR'] ?? '')],
            ['Sigla', inf_txt(inf_actual($den['SIGLAANAGRAMA'] ?? null)['VALOR'] ?? '')],
            ['NIT', inf_txt($ids['IDFISCAL']['VALOR'] ?? '')],
            ['Matrícula mercantil', inf_txt($ids['IDMERCANTIL']['VALOR'] ?? '')],
            ['Número DUNS', inf_txt($ids['DUNS']['VALOR'] ?? '')],
            ['Forma jurídica', inf_txt($j['FORJUR']['ACTUAL']['DES_TIPO'] ?? '')],
            ['Fecha de constitución', inf_fecha($legal['FEC_CONSTITUCION'] ?? '')],
            ['Vigencia hasta', inf_fecha($legal['FEC_VIGENCIA'] ?? '')],
            ['Estado', trim($estado . (($f = inf_fecha($estadoEmp['FEC_EFECTO'] ?? '')) ? " (desde $f)" : ''))],
            ['Límites del representante', inf_txt($legal['NO_ATRIBUCION'] ?? '')],
        ]),
        inf_datos('Contacto y ubicación', [
            ['Dirección', $direccion],
            ['Ciudad', $ciudad],
            ['Teléfono', $telefono],
            ['Correo', $correo],
            ['Sitio web', strtolower($web)],
            ['Sucursales registradas', ($n = count(inf_lista($j['SUCURSALES']['SUCURSAL'] ?? null))) ? (string)$n : ''],
        ]),
        inf_datos('Actividad y tamaño', [
            ['Empleados', ($e = inf_numero($emp['FIJOS'] ?? null)) !== '' ? $e . (($f = inf_fecha($emp['FEC_EFECTO'] ?? '')) ? " (a $f)" : '') : ''],
            ['Importa', inf_si_no($ext['IMPORTACION'] ?? '')],
            ['Exporta', inf_si_no($ext['EXPORTACION'] ?? '')],
            ['Productos de comercio exterior', inf_txt($ext['IMPORTA']['PRODUCTOS'] ?? ($ext['EXPORTA']['PRODUCTOS'] ?? ''))],
            ['Política de ventas', inf_txt($pol['VENTAS']['POLITICA'] ?? '')],
            ['Política de compras', inf_txt($pol['COMPRAS']['POLITICA'] ?? '')],
        ]),
        inf_tabla('Actividades económicas (CIIU)', ['Código', 'Actividad', 'Tipo'], $actividades),
        inf_datos('Capital', [
            ['Capital autorizado', inf_pesos($cap['AUTORIZADO']['IMPORTE'] ?? null)],
            ['Capital suscrito', inf_pesos($cap['SUSCRITO']['IMPORTE'] ?? null)],
            ['Capital pagado', inf_pesos($cap['DESEMBOLSADO']['IMPORTE'] ?? null)],
        ]),
        inf_tabla('Estados financieros', ['Ejercicio', 'Cierre', 'Activo total', 'Pasivo', 'Patrimonio', 'Ingresos operacionales', 'Resultado', 'Fuente'], $balances,
            stripos($divisa, 'MILLON') !== false ? 'Cifras en millones de pesos colombianos.' : ($divisa ? "Cifras en $divisa." : '')),
        inf_tabla('Indicadores financieros', ['Año', 'Razón corriente', 'Prueba ácida', 'Endeudamiento', 'Margen operacional', 'Rentab. patrimonio', 'Rentab. activo'], $ratios),
        inf_tabla('Administradores', ['Cargo', 'Nombre', 'Desde'], $admins),
        inf_tabla('Bancos, aseguradoras, clientes y proveedores', ['Relación', 'Empresa', 'NIT'], $rel),
        inf_tabla('Referencias comerciales', ['Proveedor', 'Producto', 'Pago', 'Plazo', 'Monto'], $refs),
        inf_tabla('Participación en otras empresas', ['Empresa', 'NIT'], $particip),
        inf_tabla('Procesos judiciales vigentes', ['Fecha', 'Tipo'], $incid, $totalInc !== '' ? "Total registrado por Informa: $totalInc. Se muestran los más recientes." : ''),
        inf_tabla('Renovación de matrícula', ['Periodo', 'Trámite', 'Situación', 'Fecha'], $oblig),
        $objeto !== '' ? ['titulo' => 'Objeto social', 'tipo' => 'texto', 'texto' => $objeto] : null,
    ]));

    return [
        'empresa' => ['nombre' => $razon, 'nit' => inf_txt($ids['IDFISCAL']['VALOR'] ?? ''), 'estado' => $estado, 'ciudad' => $ciudad, 'nota' => $nota, 'riesgo' => $riesgo],
        'campos' => array_filter([
            'razon_social' => $razon,
            'representante_legal' => $repLegal,
            'correo_contacto' => $correo,
            'telefono_contacto' => $telefono,
            'direccion' => trim($direccion . ($ciudad ? ", $ciudad" : '')),
            'sitio_web' => inf_web($web),
            'matricula_mercantil' => inf_txt($ids['IDMERCANTIL']['VALOR'] ?? ''),
            'estado_registro' => $estado,
        ], static fn($v) => $v !== ''),
        'secciones' => $secciones,
    ];
}

/* ---------- Cifras para el tablero comparativo (informes IC-01 / IF-01) ---------- */

/** Factor para llevar una cifra a millones de pesos según la divisa del balance. */
function inf_factor_millones(string $divisa): float {
    $d = strtoupper($divisa);
    if (str_contains($d, 'MILLON')) return 1.0;
    if (str_contains($d, 'MILES')) return 0.001;
    return 0.000001;
}

/** Nivel de riesgo a partir del texto de Informa: bajo, medio_bajo, medio_alto, alto. */
function inf_nivel_riesgo(string $texto): string {
    $t = strtoupper($texto);
    if (str_contains($t, 'MEDIO ALTO')) return 'medio_alto';
    if (str_contains($t, 'MEDIO BAJO')) return 'medio_bajo';
    if (str_contains($t, 'ALTO')) return 'alto';
    if (str_contains($t, 'BAJO')) return 'bajo';
    return '';
}

function informa_metricas(array $informe): array {
    $j = $informe['informeJson'] ?? $informe;
    if (!is_array($j)) $j = [];
    $f = informa_ficha($informe);
    $ev = $j['EVALUACION'] ?? [];
    $num = static fn($v) => ($v === null || $v === '' || !is_numeric($v)) ? null : (float)$v;

    // Balances anuales (12 meses), en millones de pesos, un registro por año.
    $anios = [];
    foreach (inf_lista($j['BALANCES']['PRIORITARIO'] ?? null) as $b) {
        if ((int)($b['DURACION'] ?? 12) !== 12) continue;
        $anio = (int)($b['EJERCICIO'] ?? 0);
        if (!$anio) continue;
        $k = inf_factor_millones((string)($b['COD_DIVISA'] ?? ''));
        $p = $b['PARTIDAS'] ?? [];
        $valores = [
            'activo' => $num($p['AC']['VALOR'] ?? null),
            'pasivo' => $num($p['P']['PS']['VALOR'] ?? null),
            'patrimonio' => $num($p['P']['PT']['VALOR'] ?? null),
            'ingresos' => $num($p['R']['RAIE']['VALOR'] ?? ($p['R']['RAIE']['RAIE4120']['VALOR'] ?? null)),
            'resultado' => $num($p['R']['VALOR'] ?? null),
        ];
        $anios[$anio] ??= ['anio' => $anio, 'activo' => null, 'pasivo' => null, 'patrimonio' => null, 'ingresos' => null, 'resultado' => null];
        foreach ($valores as $campo => $v) {
            if ($v !== null && $anios[$anio][$campo] === null) $anios[$anio][$campo] = round($v * $k, 1);
        }
    }
    ksort($anios);
    $anios = array_values($anios);
    $ultimo = [];
    foreach (array_reverse($anios) as $a) {
        if ($a['ingresos'] !== null || $a['activo'] !== null) { $ultimo = $a; break; }
    }

    // Indicadores del año más reciente
    $ratio = [];
    foreach (inf_lista($j['BALANCES']['RATIOS']['EJERCICIO'] ?? null) as $r) {
        if (!$ratio || (int)($r['ANYO'] ?? 0) > (int)($ratio['ANYO'] ?? 0)) $ratio = $r;
    }

    $listas = inf_txt($ev['OPINION_CLIENTE'] ?? '');
    $oblig = inf_lista($j['OBLIGACIONES']['OBLIGACION'] ?? null);
    usort($oblig, static fn($a, $b) => (int)($b['PERIODO'] ?? 0) <=> (int)($a['PERIODO'] ?? 0));
    $riesgoTexto = inf_txt($ev['TEXTO_NOTA'] ?? '');

    return [
        'nombre' => $f['empresa']['nombre'],
        'nit' => $f['empresa']['nit'],
        'ciudad' => $f['empresa']['ciudad'],
        'estado' => $f['empresa']['estado'],
        'nota' => $num($ev['NOTA'] ?? null),
        'riesgo' => $riesgoTexto,
        'nivel' => inf_nivel_riesgo($riesgoTexto),
        'situacion_financiera' => inf_txt($ev['SINTESIS_SITUACION_FINANCIERA'] ?? ''),
        'trayectoria' => inf_txt($ev['SINTESIS_TRAYECTORIA'] ?? ''),
        'opinion_credito' => inf_txt($ev['NOTA_PRUDENCIA'] ?? ''),
        'tipo' => inf_txt($ev['SINTESIS_TIPOLOGIA'] ?? ''),
        'empleados' => $num($j['EMPLEADOS']['ACTUAL']['FIJOS'] ?? null),
        'anios' => $anios,
        'ultimo' => $ultimo,
        'ratios' => [
            'anio' => $num($ratio['ANYO'] ?? null),
            'razon_corriente' => $num($ratio['LIQUIDEZ']['RAZON_CORRIENTE'] ?? null),
            'endeudamiento' => $num($ratio['ENDEUDAMIENTO']['ENDEUDAMIENTO'] ?? null),
            'margen_operacional' => $num($ratio['RENTABILIDAD']['OPERACIONAL'] ?? null),
            'rentabilidad_patrimonio' => $num($ratio['RENTABILIDAD']['PATRIMONIO'] ?? null),
        ],
        'incidentes' => inf_txt($ev['SINTESIS_INCIDENTES'] ?? ''),
        'judiciales' => (int)($j['INCIDENCIAS']['JUDICIALES']['VIGENTES']['NUMTOTAL'] ?? count(inf_lista($j['INCIDENCIAS']['JUDICIALES']['VIGENTES']['INCIDENCIA'] ?? null))),
        'listas' => $listas === '' ? '' : (preg_match('/no se encuentra/i', $listas) ? 'no_aparece' : 'revisar'),
        'listas_texto' => $listas,
        'matricula' => $oblig ? trim(inf_txt($oblig[0]['PERIODO'] ?? '') . ' · ' . ucfirst(strtolower(inf_txt($oblig[0]['DES_SITU'] ?? '')))) : '',
    ];
}
