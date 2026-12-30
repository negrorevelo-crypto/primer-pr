<?php
/**
 * Cliente del SECOP II (datos abiertos Socrata / SODA).
 * Solo lectura HTTPS. No requiere librerías externas (usa cURL de PHP).
 */
class Secop {
  private array $cfg;
  public int $lastStatus = 0;

  public function __construct(array $cfg) { $this->cfg = $cfg['secop']; }

  /** Trae procesos recientes. Devuelve array de registros crudos (asociativos). */
  public function traerRecientes(): array {
    $c = $this->cfg;
    $campos = $c['campos'];
    $desde = (new DateTime("-{$c['dias_atras']} days"))->format('Y-m-d\T00:00:00');
    $hoy   = (new DateTime('today'))->format('Y-m-d\T00:00:00');

    // Cláusula SoQL: publicados desde 'desde'; y (opcional) cierre >= hoy.
    $fpub = $campos['fecha_publicacion'];
    $fcie = $campos['fecha_cierre'];
    $where = "$fpub >= '$desde'";
    if (!empty($c['solo_vigentes'])) {
      $where = "($fpub >= '$desde') AND ($fcie >= '$hoy')";
    }

    $params = [
      '$where' => $where,
      '$order' => "$fpub DESC",
      '$limit' => (string)$c['limite'],
    ];
    $url = $c['endpoint'] . '?' . http_build_query($params);

    $headers = ['Accept: application/json'];
    if (!empty($c['app_token'])) $headers[] = 'X-App-Token: ' . $c['app_token'];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_HTTPHEADER     => $headers,
      CURLOPT_TIMEOUT        => 90,
      CURLOPT_CONNECTTIMEOUT => 20,
      CURLOPT_USERAGENT      => 'RadarBMC/1.0 (revelco.com.co; contacto tecnico)',
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $body = curl_exec($ch);
    $this->lastStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($body === false) {
      $err = curl_error($ch); curl_close($ch);
      throw new RuntimeException("Error de conexión SECOP: $err");
    }
    curl_close($ch);
    if ($this->lastStatus !== 200) {
      throw new RuntimeException("SECOP respondió HTTP {$this->lastStatus}: " . substr($body, 0, 300));
    }
    $data = json_decode($body, true);
    if (!is_array($data)) throw new RuntimeException('Respuesta SECOP no es JSON válido.');
    return $data;
  }

  /**
   * Normaliza el UNSPSC recibido desde SECOP.
   * Ejemplos: V1.53111600 -> 53111600; UNSPECIFIED -> null.
   * Solo acepta un código inequívoco de ocho dígitos.
   */
  private function normalizarUnspsc($valor): ?string {
    if ($valor === null || is_array($valor) || is_object($valor)) return null;
    $texto = strtoupper(trim((string)$valor));
    if ($texto === '' || str_contains($texto, 'UNSPECIFIED')) return null;

    // El prefijo V1. identifica la versión del catálogo, no hace parte del código.
    $texto = preg_replace('/^V[0-9]+\s*\.?\s*/i', '', $texto);
    preg_match_all('/(?<![0-9])[0-9]{8}(?![0-9])/', $texto, $coincidencias);
    $codigos = array_values(array_unique($coincidencias[0] ?? []));

    // La columna procesos.unspsc admite un solo código. Si hay varios, no elegir arbitrariamente.
    return count($codigos) === 1 ? $codigos[0] : null;
  }

  /** Normaliza un registro crudo al formato de la tabla `procesos`. */
  public function normalizar(array $r): array {
    $m = $this->cfg['campos'];
		$get = function($k) use ($m, $r) {
    if (!isset($m[$k]) || !array_key_exists($m[$k], $r)) {
        return null;
    }

    $v = $r[$m[$k]];

    // SECOP devuelve urlproceso como objeto/array: {"url":"https://..."}
    if ($k === 'url' && is_array($v)) {
        if (isset($v['url']) && is_scalar($v['url'])) {
            return trim((string)$v['url']);
        }
        return null;
    }

    if (is_array($v)) {
        return json_encode(
            $v,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    if (is_object($v)) {
        return json_encode(
            $v,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    return trim((string)$v);
};
    
    $fecha = function($k) use ($get) {
      $v = $get($k); if (!$v) return null;
      try { return (new DateTime($v))->format('Y-m-d'); } catch (Exception $e) { return null; }
    };
    $valor = null;
    $vraw = $get('valor');
    if ($vraw !== null && $vraw !== '') $valor = (float)preg_replace('/[^0-9.]/', '', $vraw);

    $entidad = $get('entidad');
    $objeto  = $get('objeto');
    $idext   = $get('id_externo');
    $cierre  = $fecha('fecha_cierre');

    $hash = hash('sha256', 'SECOP|'.strtolower(($idext ?? '').'|'.($entidad ?? '').'|'.($cierre ?? '').'|'.mb_substr($objeto ?? '', 0, 120)));

    return [
      'fuente'            => 'SECOP',
      'hash_dedupe'       => $hash,
      'id_externo'        => $idext,
      'entidad'           => $entidad,
      'departamento'      => $get('departamento'),
      'ciudad'            => $get('ciudad'),
      'objeto'            => $objeto,
      'categoria'         => null,
      'unspsc'            => $this->normalizarUnspsc($get('unspsc')),
      'modalidad'         => $get('modalidad'),
      'valor'             => $valor,
      'fecha_publicacion' => $fecha('fecha_publicacion'),
      'fecha_cierre'      => $cierre,
      'url'               => $get('url'),
      'raw_json'          => json_encode($r, JSON_UNESCAPED_UNICODE),
    ];
  }
}
