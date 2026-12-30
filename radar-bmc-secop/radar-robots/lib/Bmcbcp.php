<?php
/**
 * Cliente de la BMC · Mercado de Compras Públicas (Entidades Compradoras Actuales).
 * La página es un formulario ASP.NET (WebForms) con __VIEWSTATE. El flujo es:
 *   1) GET   → obtener cookies + __VIEWSTATE / __VIEWSTATEGENERATOR / __EVENTVALIDATION
 *   2) POST  → enviar esos tokens + rango de fechas + botón de búsqueda
 *   3) Parsear la tabla de resultados del HTML devuelto.
 * Solo lectura. Sin librerías externas (cURL + DOMDocument de PHP).
 */
class Bmc {
  private array $cfg;
  private string $cookieFile;
  public int $lastStatus = 0;

  public function __construct(array $cfg) {
    $this->cfg = $cfg['bmc'];
    $this->cookieFile = sys_get_temp_dir() . '/bmc_cookies_' . md5($this->cfg['url']) . '.txt';
  }

  private function curl(string $url, ?array $post = null): string {
    $ch = curl_init($url);
    $opts = [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT        => 90,
      CURLOPT_CONNECTTIMEOUT => 20,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_SSL_VERIFYPEER => true,
      CURLOPT_COOKIEJAR      => $this->cookieFile,
      CURLOPT_COOKIEFILE     => $this->cookieFile,
      CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) RadarBMC/1.0 (revelco.com.co)',
      CURLOPT_HTTPHEADER     => ['Accept: text/html,application/xhtml+xml', 'Accept-Language: es-CO,es'],
    ];
    if ($post !== null) {
      $opts[CURLOPT_POST] = true;
      $opts[CURLOPT_POSTFIELDS] = http_build_query($post);
    }
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $this->lastStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
	 file_put_contents(
    __DIR__ . '/../bmc_curl_info.txt',
    print_r([
        'url_final' => curl_getinfo($ch, CURLINFO_EFFECTIVE_URL),
        'http_code' => curl_getinfo($ch, CURLINFO_HTTP_CODE),
        'content_type' => curl_getinfo($ch, CURLINFO_CONTENT_TYPE),
        'redirect_count' => curl_getinfo($ch, CURLINFO_REDIRECT_COUNT),
    ], true)
); 
    if ($body === false) { $e = curl_error($ch); curl_close($ch); throw new RuntimeException("Error de conexión BMC: $e"); }
    curl_close($ch);
    return $body;
  }

  /** Extrae todos los <input type=hidden> (viewstate y demás) de un HTML. */
  public function camposOcultos(string $html): array {
    $out = [];
    if (preg_match_all('/<input[^>]+type=["\']hidden["\'][^>]*>/i', $html, $ms)) {
      foreach ($ms[0] as $tag) {
        if (preg_match('/name=["\']([^"\']+)["\']/i', $tag, $n) &&
            preg_match('/value=["\']([^"\']*)["\']/is', $tag, $v)) {
          $out[html_entity_decode($n[1])] = html_entity_decode($v[1]);
        } elseif (preg_match('/name=["\']([^"\']+)["\']/i', $tag, $n)) {
          $out[html_entity_decode($n[1])] = '';
        }
      }
    }
    return $out;
  }

  /** Consulta procesos publicados en el rango [hoy - dias_atras, hoy]. */
  public function traerRecientes(): array {
    $c = $this->cfg;
    // 1) GET inicial
    $html = $this->curl($c['url']);
    if ($this->lastStatus !== 200) throw new RuntimeException("BMC GET inició HTTP {$this->lastStatus}");
    $hidden = $this->camposOcultos($html);
    if (!isset($hidden['__VIEWSTATE'])) throw new RuntimeException('No se encontró __VIEWSTATE (¿cambió la página?). Corre descubrir_bmc.php.');

    // 2) Armar POST: tokens + fechas + botón
    if (empty($c['campo_fecha_desde']) || empty($c['campo_fecha_hasta'])) {
      throw new RuntimeException('Faltan nombres de campos de fecha en config.php › bmc. Corre descubrir_bmc.php.');
    }
    $desde = (new DateTime("-{$c['dias_atras']} days"))->format($c['formato_fecha']);
    $hasta = (new DateTime('today'))->format($c['formato_fecha']);

$post = $hidden;

/*
 * Conservar los valores seleccionados de los <select>
 * del formulario ASP.NET.
 */
$prev = libxml_use_internal_errors(true);
$dom = new DOMDocument();
$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
libxml_clear_errors();
libxml_use_internal_errors($prev);

$xp = new DOMXPath($dom);

foreach ($xp->query('//select[@name]') as $select) {
  $name = $select->getAttribute('name');

  $option = $xp->query('./option[@selected]', $select)->item(0);

  if (!$option) {
    $option = $xp->query('./option', $select)->item(0);
  }

  if ($option) {
    $post[$name] = $option->getAttribute('value');
  }
}

$post[$c['campo_fecha_desde']] = $desde;
$post[$c['campo_fecha_hasta']] = $hasta;
    if (!empty($c['event_target'])) {
      $post['__EVENTTARGET'] = $c['event_target'];
      $post['__EVENTARGUMENT'] = '';
    }
    if (!empty($c['boton_name'])) {
      $post[$c['boton_name']] = $c['boton_value'] !== '' ? $c['boton_value'] : 'Buscar';
    }

    // 3) POST y parseo
	  
	 $res = $this->curl($c['url'], $post);

file_put_contents(__DIR__ . '/../bmc_post_debug.txt', $res);

if ($this->lastStatus !== 200) {
    throw new RuntimeException("BMC POST respondió HTTP {$this->lastStatus}");
}

  return $this->parseTabla($res);
  }

  /** Extrae filas de la tabla de resultados. Devuelve arrays crudos por columna. */
    public function parseTabla(string $html): array {
    $prev = libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);

    $xp = new DOMXPath($dom);

	   $tabla = null;

	if (!empty($this->cfg['tabla_id'])) {
	  $tabla = $xp->query(
		"//table[@id='{$this->cfg['tabla_id']}']"
	  )->item(0);
	}

	if (!$tabla) {
	  return [];
	}

	$filas = [];
    foreach ($xp->query('.//tr', $tabla) as $tr) {

      $celdas = $xp->query('./td', $tr);

      if ($celdas->length === 0) {
        continue;
      }

      $cols = [];
      $link = '';

      foreach ($celdas as $td) {

        $texto = trim(
          preg_replace('/\s+/', ' ', $td->textContent)
        );

        $cols[] = $texto;

        if ($link === '') {
          $a = $xp->query('.//a[@href]', $td)->item(0);

          if ($a) {
            $link = trim($a->getAttribute('href'));
          }
        }
      }

      /*
       * BMC presenta una publicación en varias filas.
       * Solo la primera fila tiene información en col 0.
       * Las siguientes contienen FTN, FTP, ANEXOS, etc.
       *
       * Por tanto, solo consideramos como proceso
       * las filas cuyo col 0 contiene el encabezado.
       */
      if (
        !isset($cols[0]) ||
        trim($cols[0]) === ''
      ) {
        continue;
      }

      $filas[] = [
        'cols' => $cols,
        'link' => $link,
      ];
    }

    return $filas;
  }

  /** Normaliza una fila cruda al formato de la tabla `procesos`. */
  public function normalizar(array $fila): ?array {
    $col = $this->cfg['col'];
    $cols = $fila['cols'];
    $get = function($k) use ($col, $cols, $fila) {
      $i = $col[$k] ?? null;
      if ($i === null) return null;
      if ($i === -1) return $k === 'url' ? ($fila['link'] ?: null) : null;
      return isset($cols[$i]) && $cols[$i] !== '' ? $cols[$i] : null;
    };

        /*
     * En BMC el encabezado completo de la publicación
     * está en la columna 0.
     *
     * Ejemplo:
     * CORREAGRO S.A. - 11/08/2025 FTN, FTP SERVICIO DE TRANSPORTE
     */

        $encabezado = isset($cols[0])
      ? trim($cols[0])
      : '';

    if ($encabezado === '') {
      return null;
    }

			$entidad = null;
    $fechaPublicacion = null;
    $objeto = $encabezado;

    /*
     * Formato observado en BMC:
     *
     * ENTIDAD - DD/MM/YYYY descripción
     */

    if (
      preg_match(
        '/^(.*?)\s*-\s*(\d{2}\/\d{2}\/\d{4})\s*(.*)$/',
        $encabezado,
        $m
      )
    ) {
      $entidad = trim($m[1]);

      $dt = DateTime::createFromFormat('d/m/Y', $m[2]);

      if ($dt) {
        $fechaPublicacion = $dt->format('Y-m-d');
      }

      $objeto = trim($m[3]);
    }

    $cat = null;

    $cierreRaw = $get('fecha_cierre');
    $cierre = null;
    if ($cierreRaw) {
      foreach (['d/m/Y', 'd/m/Y H:i', 'Y-m-d', 'd-m-Y'] as $fmt) {
        $dt = DateTime::createFromFormat($fmt, $cierreRaw);
        if ($dt) { $cierre = $dt->format('Y-m-d'); break; }
      }
    }
    $url = $get('url');
    if ($url && !preg_match('#^https?://#i', $url)) {
      $url = 'https://mcp.bolsamercantil.com.co/' . ltrim($url, '/');
    }

    $hash = hash('sha256', 'BMC|' . strtolower(($entidad ?? '') . '|' . ($cat ?? '') . '|' . ($cierre ?? '') . '|' . mb_substr($objeto ?? '', 0, 120)));

    return [
      'fuente'            => 'BMC',
      'hash_dedupe'       => $hash,
      'id_externo'        => null,
      'entidad'           => $entidad,
      'departamento'      => null,
      'ciudad'            => null,
      'objeto'            => $objeto,
      'categoria'         => $cat,
      'unspsc'            => null,
      'modalidad'         => 'Rueda BMC',
      'valor'             => null,
      'fecha_publicacion' => $fechaPublicacion,
      'fecha_cierre'      => $cierre,
      'url'               => $url ?: $this->cfg['url'],
      'raw_json'          => json_encode($fila, JSON_UNESCAPED_UNICODE),
    ];
  }
}
