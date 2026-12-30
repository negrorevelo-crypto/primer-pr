<?php
/** Cliente de datos de Transparencia BMC. Consume el servicio JSON /Procesos. */
class Bmc {
  private array $cfg;
  public int $lastStatus = 0;
  public string $lastContentType = '';
  public string $lastError = '';

  public function __construct(array $cfg) { $this->cfg = $cfg['bmc']; }

  private function curlJson(string $url, array $payload): string {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT => 90,
      CURLOPT_CONNECTTIMEOUT => 20,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_SSL_VERIFYPEER => true,
      CURLOPT_POST => true,
      CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
      CURLOPT_HTTPHEADER => [
        'Accept: application/json, text/javascript, */*; q=0.01',
        'Content-Type: application/json; charset=UTF-8',
        'X-Requested-With: XMLHttpRequest',
        'Origin: https://bpmapps.bolsamercantil.com.co',
        'Referer: https://bpmapps.bolsamercantil.com.co/transparencia/transparencia.aspx',
        'Accept-Language: es-CO,es;q=0.9',
      ],
      CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0 Safari/537.36',
    ]);
    $body = curl_exec($ch);
    $this->lastStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $this->lastContentType = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    if ($body === false) {
      $this->lastError = curl_error($ch); curl_close($ch);
      throw new RuntimeException('Error de conexión con Transparencia BMC: '.$this->lastError);
    }
    curl_close($ch);
    // Diagnóstico sin cookies ni credenciales; limita tamaño y evita exponer datos innecesarios.
    @file_put_contents(__DIR__ . '/../bmc_curl_info.txt', print_r([
      'url' => $url, 'http_code' => $this->lastStatus,
      'content_type' => $this->lastContentType, 'bytes' => strlen($body),
    ], true));
    @file_put_contents(__DIR__ . '/../bmc_post_debug.txt', $body);
    if ($this->lastStatus !== 200) throw new RuntimeException("Transparencia BMC respondió HTTP {$this->lastStatus}");
    return $body;
  }

  /** Obtiene procesos. Por defecto consulta todos los estados y, si se configura, añade manifestación de interés. */
  public function traerRecientes(): array {
    $c = $this->cfg;
    $url = $c['url'] ?? 'https://bpmapps.bolsamercantil.com.co/transparencia/Transparencia.aspx/Procesos';
    $base = [
      'Entidad'=>null, 'Sociedad'=>null, 'Consecutivo'=>null,
      'FechaInicial'=>null, 'FechaFinal'=>null, 'Producto'=>null,
      'PresupuestoMin'=>null, 'PresupuestoMax'=>null, 'Estado'=>null,
      'PrimerCarga'=>0, 'boletinSeleccion'=>null, 'boletinNegociacion'=>null,
      'estadoProceso'=>null, 'estadoRuedaSeleccion'=>null,
      'estadoConvocatoriaRueda'=>null,
    ];
    $desde = (new DateTime('-'.(int)($c['dias_atras'] ?? 3).' days'))->format('Y-m-d');
    $hasta = (new DateTime('today'))->format('Y-m-d');
    // El servicio admite filtros de fecha; se envían solo si la configuración los activa.
    if (!empty($c['filtrar_fechas'])) { $base['FechaInicial']=$desde; $base['FechaFinal']=$hasta; }

    $estados = !empty($c['consultar_manifestacion']) ? [null, 'Manifestación de interés'] : [null];
    $out = []; $seen = [];
    foreach ($estados as $estado) {
      $payload = $base; $payload['estadoProceso'] = $estado;
      $body = $this->curlJson($url, $payload);
      $json = json_decode($body, true);
      if (json_last_error() !== JSON_ERROR_NONE) throw new RuntimeException('La respuesta de Transparencia BMC no es JSON válido: '.json_last_error_msg());
      // Algunos servicios ASP.NET envuelven la respuesta en la propiedad d.
      if (isset($json['d'])) {
        $d = $json['d'];
        if (is_string($d)) { $decoded = json_decode($d, true); if (json_last_error() === JSON_ERROR_NONE) $d=$decoded; }
        $json = $d;
      }
      $records = $this->findRecords($json);
      foreach ($records as $record) {
        if (!is_array($record)) continue;
        $id = (string)($record['Id'] ?? $record['Consecutivo'] ?? '');
        $key = $id !== '' ? $id : hash('sha256', json_encode($record, JSON_UNESCAPED_UNICODE));
        if (!isset($seen[$key])) { $seen[$key]=true; $out[]=['record'=>$record]; }
      }
    }
    return $out;
  }

  private function findRecords($data): array {
    if (!is_array($data)) return [];
    if (array_is_list($data)) return $data;
    foreach (['Procesos','data','Data','Items','items','Rows','rows','resultado','Resultado'] as $k) {
      if (isset($data[$k]) && is_array($data[$k])) return $this->findRecords($data[$k]);
    }
    // Respuesta única tipo registro.
    if (isset($data['Id']) || isset($data['Consecutivo'])) return [$data];
    // Buscar recursivamente contenedores comunes sin confundir metadatos con filas.
    foreach ($data as $v) if (is_array($v) && array_is_list($v) && isset($v[0]) && is_array($v[0])) return $v;
    return [];
  }

  /** Convierte un registro JSON de BMC al esquema compartido de procesos. */
  public function normalizar(array $fila): ?array {
    $r = $fila['record'] ?? null;
    if (!is_array($r)) return null;
    $id = $r['Id'] ?? $r['Consecutivo'] ?? null;
    $entidad = $r['Entidad'] ?? $r['Sociedad'] ?? null;
    $objeto = $r['Producto'] ?? $r['Objeto'] ?? $r['Descripcion'] ?? null;
    $fecha = $this->dateValue($r['FechaApertura'] ?? $r['FechaAperturaString'] ?? $r['FechaPublicacion'] ?? null);
    $cierre = $this->dateValue($r['FechaCierre'] ?? $r['FechaFinal'] ?? null);
    $valorRaw = $r['Presupuesto'] ?? $r['Valor'] ?? null;
    $valor = is_numeric($valorRaw) ? (float)$valorRaw : null;
    if ($valor === null && is_string($valorRaw)) {
      $num = preg_replace('/[^0-9,.-]/', '', $valorRaw);
      if ($num !== '') { $num = str_replace('.', '', $num); $num = str_replace(',', '.', $num); if (is_numeric($num)) $valor=(float)$num; }
    }
    if (!$entidad && !$objeto && !$id) return null;
    $estado = $r['EstadoProceso'] ?? $r['Estado'] ?? null;
    $url = $r['Url'] ?? $r['URL'] ?? $r['url'] ?? $r['Enlace'] ?? null;
    if (is_array($url)) $url = $url['url'] ?? null;
    if ($url && !preg_match('#^https?://#i', (string)$url)) $url = 'https://bpmapps.bolsamercantil.com.co/'.ltrim((string)$url,'/');
    $raw = json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $hash = hash('sha256', 'BMC|'.($id ?? '').'|'.mb_strtolower((string)$entidad).'|'.mb_strtolower((string)$objeto));
    return [
      'fuente'=>'BMC', 'hash_dedupe'=>$hash, 'id_externo'=>$id !== null ? (string)$id : null,
      'entidad'=>$entidad, 'departamento'=>null, 'ciudad'=>null, 'objeto'=>$objeto,
      'categoria'=>$r['Categoria'] ?? $r['Producto'] ?? null, 'unspsc'=>null,
      'modalidad'=>$estado ?: 'Mercado de Compras Públicas BMC', 'valor'=>$valor,
      'fecha_publicacion'=>$fecha, 'fecha_cierre'=>$cierre,
      'url'=>$url ?: $this->cfg['url'], 'raw_json'=>$raw,
    ];
  }

  private function dateValue($value): ?string {
    if (!$value || !is_string($value)) return null;
    $value = trim($value);
    foreach (['Y-m-d','Y-m-d\TH:i:s','d/m/Y','d-m-Y','Y-m-d\TH:i:s.u'] as $fmt) {
      $dt = DateTime::createFromFormat($fmt, $value);
      if ($dt instanceof DateTime) return $dt->format('Y-m-d');
    }
    $ts = strtotime($value); return $ts !== false ? date('Y-m-d',$ts) : null;
  }
}
