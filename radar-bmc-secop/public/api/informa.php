<?php
declare(strict_types=1);

/**
 * Piloto Informa Colombia (API SEIYA) para la ficha de empresa del Radar.
 *
 * Credenciales en radar-robots/config.php (nunca en este archivo):
 *   'informa' => [
 *     'url'      => 'https://www.informacolombia.com/seiya',   // pruebas y preproducción
 *                   // producción: 'https://www.informacolombia.com/apiseiya'
 *     'user'     => '...',
 *     'password' => '...',
 *     'ambiente' => 'demo',   // demo | preproduccion | produccion
 *   ],
 *
 * Acciones (siempre a través de api_proxy.php?endpoint=informa):
 *   GET  accion=estado                     ambiente y productos del usuario
 *   GET  accion=buscar&q=<NIT o nombre>    empresas que coinciden (ICI)
 *   GET  accion=disponibles&ici=<ICI>      informes que se pueden pedir
 *   GET  accion=guardado&nit=<NIT>         último informe guardado en el Radar
 *   GET  accion=tablero[&refrescar=1]       cifras del tablero comparativo (5 empresas de prueba)
 *   POST {"accion":"informe","ici":"…","nit":"…","producto":"IA-01"}
 *        pide el informe a Informa (puede gastar consultas del plan) y lo guarda.
 */
require __DIR__ . '/common.php';
require __DIR__ . '/informa_ficha.php';

$inf = $cfg['informa'] ?? [];
$base = rtrim((string)($inf['url'] ?? 'https://www.informacolombia.com/seiya'), '/') . '/generalaccess';
$ambiente = (string)($inf['ambiente'] ?? 'demo');
$esPrueba = $ambiente !== 'produccion';
$aviso = $esPrueba
    ? 'Datos de PRUEBA de Informa (' . $ambiente . '): base desactualizada, solo para probar la conexión. No usar para tomar decisiones.'
    : '';

if (empty($inf['user']) || empty($inf['password'])) {
    json_out(['error' => 'Falta configurar informa.user e informa.password en config.php.'], 500);
}

function informa_tabla(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS informa_consultas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nit VARCHAR(20) NULL,
        ici VARCHAR(20) NOT NULL,
        producto VARCHAR(20) NOT NULL,
        ambiente VARCHAR(20) NOT NULL,
        respuesta MEDIUMTEXT NOT NULL,
        creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_nit (nit),
        KEY idx_ici (ici)
    ) DEFAULT CHARSET=utf8mb4");
}

/** Llama a Informa. Devuelve [estado HTTP, cuerpo decodificado o null]. */
function informa_llamar(string $url, array $inf, ?array $body = null): array {
    $cred = json_encode(['user' => (string)$inf['user'], 'password' => (string)$inf['password']], JSON_UNESCAPED_UNICODE);
    $headers = ['Accept: application/json', 'inf-col-credentials: ' . $cred];
    $ch = curl_init($url);
    $opt = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        $opt[CURLOPT_POST] = true;
        $opt[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
    }
    $opt[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opt);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) {
        return [0, null];
    }
    return [$status, $raw === '' ? null : json_decode((string)$raw, true)];
}

/** Traduce los errores de Informa a un mensaje claro. */
function informa_error(int $status, $j): never {
    $codigo = is_array($j) ? (string)($j['messageCode'] ?? '') : '';
    $mensajes = [
        '01-04-028' => 'El usuario de Informa no está activado para este servicio. Hay que pedirle a Informa que lo active.',
        '01-04-034' => 'El usuario de prueba de Informa solo puede ver 5 empresas fijas (Ecopetrol, Alpina, Informa Colombia, Éxito y Avianca). Para las demás se necesita el usuario de preproducción.',
    ];
    $msg = $mensajes[$codigo] ?? ($status === 0
        ? 'No fue posible comunicarse con Informa.'
        : 'Informa respondió con un error (' . $status . ($codigo ? ', ' . $codigo : '') . ').');
    json_out(['error' => $msg, 'codigo_informa' => $codigo], $status >= 400 && $status < 600 ? $status : 502);
}

/** Datos para el panel de la ficha: campos del Radar y algunos extra. */
function informa_resumen(array $informe): array {
    $f = informa_ficha($informe);
    $extra = [];
    foreach ($f['secciones'] as $sec) {
        if (in_array($sec['titulo'], ['Evaluación de riesgo', 'Identificación', 'Actividad', 'Actividad y tamaño'], true)) {
            foreach ($sec['filas'] as [$k, $v]) if ($k !== 'Razón social') $extra[$k] = $v;
        }
    }
    return ['campos' => $f['campos'], 'extra' => $extra];
}

$metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$entrada = $metodo === 'POST' ? (json_decode((string)file_get_contents('php://input'), true) ?: []) : $_GET;
$accion = (string)($entrada['accion'] ?? 'estado');
$soloDigitos = static fn($v) => preg_replace('/\D/', '', (string)$v);

switch ($accion) {
    case 'estado':
        [$st, $j] = informa_llamar($base . '/productosAsignados/', $inf);
        if ($st !== 200) informa_error($st, $j);
        json_out(['ambiente' => $ambiente, 'aviso' => $aviso, 'productos' => $j]);

    case 'buscar':
        $q = trim((string)($entrada['q'] ?? ''));
        if (mb_strlen($q) < 3) json_out(['error' => 'Escribe un NIT o un nombre de al menos 3 letras.'], 400);
        // Según el instructivo (v2.1), el NIT va en «nitEmpresa» (sirve con o sin
        // dígito de verificación) y el nombre en «nombreEmpresa».
        if (preg_match('/^[\d.\s]+(-\d)?$/', $q)) {
            $cuerpo = ['nitEmpresa' => $soloDigitos($q)];
        } else {
            $cuerpo = ['nombreEmpresa' => $q];
        }
        [$st, $j] = informa_llamar($base . '/empresas/buscador/', $inf, $cuerpo);
        if ($st === 204) $j = [];
        elseif ($st !== 200) informa_error($st, $j);
        $res = [];
        foreach ((array)$j as $e) {
            $res[] = ['ici' => (string)($e['ici'] ?? ''), 'razon_social' => (string)($e['razonSocial'] ?? '')];
        }
        json_out(['ambiente' => $ambiente, 'aviso' => $aviso, 'resultados' => $res]);

    case 'disponibles':
        $ici = $soloDigitos($entrada['ici'] ?? '');
        if ($ici === '') json_out(['error' => 'Falta el ICI de la empresa.'], 400);
        [$st, $j] = informa_llamar($base . '/empresas/productosDisponibles/' . $ici, $inf);
        if ($st !== 200) informa_error($st, $j);
        $res = [];
        foreach ((array)$j as $p) {
            $res[] = ['codigo' => (string)($p['productCode'] ?? ''), 'nombre' => (string)($p['productName'] ?? '')];
        }
        json_out(['ambiente' => $ambiente, 'aviso' => $aviso, 'productos' => $res]);

    case 'guardado':
        $nit = $soloDigitos(preg_replace('/-\d$/', '', (string)($entrada['nit'] ?? '')));
        if ($nit === '') json_out(['error' => 'Falta el NIT.'], 400);
        informa_tabla($pdo);
        $q = $pdo->prepare('SELECT ici, producto, ambiente, respuesta, creado FROM informa_consultas WHERE nit = ? ORDER BY id DESC LIMIT 1');
        $q->execute([$nit]);
        $fila = $q->fetch(PDO::FETCH_ASSOC);
        if (!$fila) json_out(['encontrado' => false, 'ambiente' => $ambiente, 'aviso' => $aviso]);
        $esPruebaGuardado = $fila['ambiente'] !== 'produccion';
        json_out([
            'encontrado' => true,
            'ici' => $fila['ici'],
            'producto' => $fila['producto'],
            'ambiente' => $fila['ambiente'],
            'fecha' => $fila['creado'],
            'aviso' => $esPruebaGuardado ? 'Informe obtenido con datos de PRUEBA (' . $fila['ambiente'] . '). No usar para tomar decisiones.' : '',
            'resumen' => informa_resumen(json_decode($fila['respuesta'], true) ?: []),
        ]);

    case 'informe':
        if ($metodo !== 'POST') json_out(['error' => 'El informe se pide con POST, para que no se gaste por accidente.'], 405);
        $ici = $soloDigitos($entrada['ici'] ?? '');
        $nit = $soloDigitos(preg_replace('/-\d$/', '', (string)($entrada['nit'] ?? '')));
        $producto = (string)($entrada['producto'] ?? 'IA-01');
        if (!in_array($producto, ['IA-01', 'IC-01', 'IF-01'], true)) json_out(['error' => 'Informe no permitido en el piloto.'], 400);
        if ($ici === '') json_out(['error' => 'Falta el ICI de la empresa.'], 400);
        $t0 = microtime(true);
        [$st, $j] = informa_llamar($base . '/empresas/obtenerProducto/', $inf, [
            'ici' => $ici,
            'codigoProducto' => $producto,
            'informeJson' => ['habilitar' => true, 'codificarBase64' => false],
            'informeXml' => ['habilitar' => false, 'codificarBase64' => false],
            'informePdf' => ['habilitar' => false, 'codificarBase64' => false],
        ]);
        if ($st !== 200 || !is_array($j)) informa_error($st, $j);
        informa_tabla($pdo);
        $pdo->prepare('INSERT INTO informa_consultas (nit, ici, producto, ambiente, respuesta) VALUES (?, ?, ?, ?, ?)')
            ->execute([$nit ?: null, $ici, $producto, $ambiente, json_encode($j, JSON_UNESCAPED_UNICODE)]);
        json_out([
            'ambiente' => $ambiente,
            'aviso' => $aviso,
            'ici' => $ici,
            'producto' => $producto,
            'fecha' => date('Y-m-d H:i:s'),
            'resumen' => informa_resumen($j),
            'ficha' => !empty($entrada['completo']) ? informa_ficha($j) : null,
            'segundos' => round(microtime(true) - $t0, 1),
        ]);

    case 'tablero':
        // Tablero comparativo del piloto: las 5 empresas del usuario de pruebas
        // (instructivo IN-PS-980 v2.1). Usa el informe financiero guardado si
        // tiene menos de 30 días; solo consulta a Informa los que falten.
        $empresas = [
            '1700019257800000' => '8999990681',
            '1700010714900000' => '8600259002',
            '1700012976500000' => '8300209150',
            '1700041862000000' => '8909006089',
            '1700038248100000' => '8901005776',
        ];
        $refrescar = !empty($entrada['refrescar']);
        informa_tabla($pdo);
        $buscar = $pdo->prepare("SELECT respuesta, creado FROM informa_consultas WHERE ici = ? AND producto = 'IF-01' AND ambiente = ? AND creado >= (NOW() - INTERVAL 30 DAY) ORDER BY id DESC LIMIT 1");
        $guardar = $pdo->prepare("INSERT INTO informa_consultas (nit, ici, producto, ambiente, respuesta) VALUES (?, ?, 'IF-01', ?, ?)");
        $t0 = microtime(true);
        $salida = [];
        $consultadas = 0;
        foreach ($empresas as $ici => $nit) {
            $j = null;
            $fecha = '';
            if (!$refrescar) {
                $buscar->execute([(string)$ici, $ambiente]);
                if ($fila = $buscar->fetch(PDO::FETCH_ASSOC)) {
                    $j = json_decode($fila['respuesta'], true);
                    $fecha = $fila['creado'];
                }
            }
            if (!is_array($j)) {
                [$st, $j] = informa_llamar($base . '/empresas/obtenerProducto/', $inf, [
                    'ici' => (string)$ici,
                    'codigoProducto' => 'IF-01',
                    'informeJson' => ['habilitar' => true, 'codificarBase64' => false],
                    'informeXml' => ['habilitar' => false, 'codificarBase64' => false],
                    'informePdf' => ['habilitar' => false, 'codificarBase64' => false],
                ]);
                $consultadas++;
                if ($st !== 200 || !is_array($j)) {
                    $salida[] = ['ici' => (string)$ici, 'error' => 'Informa no entregó el informe (' . $st . ').'];
                    continue;
                }
                $guardar->execute([substr($nit, 0, -1), (string)$ici, $ambiente, json_encode($j, JSON_UNESCAPED_UNICODE)]);
                $fecha = date('Y-m-d H:i:s');
            }
            $salida[] = ['ici' => (string)$ici, 'fecha' => $fecha] + informa_metricas($j);
        }
        json_out([
            'ambiente' => $ambiente,
            'aviso' => $aviso,
            'empresas' => $salida,
            'consultadas_ahora' => $consultadas,
            'segundos' => round(microtime(true) - $t0, 1),
        ]);

    default:
        json_out(['error' => 'Acción no reconocida.'], 400);
}
