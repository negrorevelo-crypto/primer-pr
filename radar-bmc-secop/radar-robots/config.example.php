<?php
/**
 * Configuración del Radar BMC/SECOP.
 * 1) Copia este archivo como  config.php
 * 2) Rellena los datos de tu base MariaDB (Plesk › Databases)
 * 3) NO subas config.php a repositorios públicos.
 *
 * Un solo config.php sirve a los DOS robots (SECOP y BMC).
 */

return [

  // --- Base de datos MariaDB (Plesk › Databases) ---
  'db' => [
    'host' => 'localhost',
    'name' => 'revelco_radar',      // nombre de la base que creaste
    'user' => 'revelco_radar',      // usuario de la base
    'pass' => 'CAMBIA_ESTA_CLAVE',
    'charset' => 'utf8mb4',
  ],

  // --- Zona horaria ---
  'tz' => 'America/Bogota',

  // =========================================================
  //  FUENTE 1 · SECOP II (datos abiertos, Socrata/SODA)
  // =========================================================
  'secop' => [
    'endpoint'   => 'https://www.datos.gov.co/resource/p6dx-8zbt.json',
    'app_token'  => '',            // regístrate gratis en datos.gov.co (opcional, recomendado)
    'dias_atras' => 3,
    'limite'     => 800,
    'solo_vigentes' => true,
    'campos' => [
      'id_externo'        => 'id_del_proceso',
      'entidad'           => 'entidad',
      'departamento'      => 'departamento_entidad',
      'ciudad'            => 'ciudad_entidad',
      'objeto'            => 'descripci_n_del_procedimiento',
      'modalidad'         => 'modalidad_de_contratacion',
      'valor'             => 'precio_base',
      'fecha_publicacion' => 'fecha_de_publicacion_del',
      'fecha_cierre'      => 'fecha_de_recepci_n_de',
      'url'               => 'urlproceso',
      'unspsc'            => 'codigo_principal_de_categoria',
    ],
  ],

  // =========================================================
  //  FUENTE 2 · BMC · Mercado de Compras Públicas
  //  (formulario ASP.NET; requiere confirmar campos con
  //   descubrir_bmc.php ANTES de la primera corrida)
  // =========================================================
  'bmc' => [
    'url'         => 'https://mcp.bolsamercantil.com.co/Administracion.aspx?Opcion=CON_C',
    'dias_atras'  => 3,
    'formato_fecha' => 'd/m/Y',   // formato que el formulario espera (confírmalo)

    // Nombres REALES de los controles del formulario.
    // Déjalos vacíos y córrelos con descubrir_bmc.php; ese script te dirá
    // los 'name' exactos (tipo ctl00$...$txtFechaDesde) para pegarlos aquí.
    'campo_fecha_desde' => '',
    'campo_fecha_hasta' => '',
    'boton_name'        => '',    // name del botón de búsqueda (o vacío si usa __EVENTTARGET)
    'boton_value'       => '',    // value del botón (texto), si aplica
    'event_target'      => '',    // __EVENTTARGET si el botón dispara postback (alternativa a boton_name)

    // Parseo de la tabla de resultados.
    // Si la tabla tiene id, ponlo; si no, el robot toma la tabla con más filas.
    'tabla_id' => '',
    // Índice de columna (empezando en 0) de cada dato en la fila de resultados.
    // Confírmalos con descubrir_bmc.php (muestra las columnas de la 1a fila).
    'col' => [
      'entidad'      => 0,
      'objeto'       => 1,
      'categoria'    => 2,
      'fecha_cierre' => 3,
      'url'          => -1,   // -1 = tomar el primer enlace <a href> de la fila
    ],
  ],
];
