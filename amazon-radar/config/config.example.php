<?php
// Copia este archivo como config/config.php (que NUNCA va a Git) y llena los valores.
// En Plesk: sube config.php por el Administrador de archivos a la carpeta config/ del dominio.
return [
    // URL pública sin barra final. Se usa para enlaces absolutos (perfil público).
    'base_url' => 'https://amazon.revelco.com.co',

    // Base de datos. En Plesk: 'mysql' con una base creada en «Bases de datos».
    // Para pruebas locales sin MySQL: 'sqlite' (archivo en storage/data/).
    'db' => [
        'driver'   => 'mysql',
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'amazon_radar',
        'user'     => 'amazon_radar',
        'password' => 'CAMBIA-ESTA-CLAVE',
        'sqlite_path' => __DIR__ . '/../storage/data/radar.sqlite',
    ],

    // Clave de un solo uso para abrir el instalador (index.php?r=instalar).
    // Pon una frase larga al azar; después de instalar puedes borrarla.
    'setup_token' => 'CAMBIA-ESTO-POR-UNA-FRASE-LARGA-AL-AZAR',

    // true solo en pruebas locales: muestra el detalle de los errores.
    'debug' => false,

    // Zona horaria para fechas mostradas.
    'timezone' => 'America/Bogota',

    // Idiomas de la interfaz. El primero que ve quien llega es 'default_locale'
    // (decisión del producto: no se adivina por el país ni por la IP).
    // Para sumar portugués: copia la carpeta app/lang/en-US como app/lang/pt-BR,
    // traduce los textos y agrega 'pt-BR' a esta lista.
    'default_locale' => 'es-CO',
    'locales' => ['es-CO', 'en-US'],
];
