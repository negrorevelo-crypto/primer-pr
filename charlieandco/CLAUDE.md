# Charlie & Co. · ficha del proyecto

**Qué es:** tienda en línea de Charlie & Co. (mermeladas, Charlie Churry, salsas, caldos, zumos y, desde dic-2026, productos gourmet de Navidad). El cliente arma su pedido, el sitio lo guarda, avisa por correo y abre WhatsApp para confirmar.
**Dirección:** https://charlieandco.revelco.com.co · **Document root:** la carpeta del dominio (equivale a `charlieandco/public`). Los zips llevan `index.html`, `admin/...` en su raíz.

## Técnica
- HTML estático (`index.html`, `styles.css`, `app.js`) que pide el catálogo a `cargar-productos.php` (JSON). Pedidos en `guardar-pedido.php`; consulta pública del estado en `pedido/`.
- PHP + MySQL por PDO. `catalogo-lib.php` es la librería común: agrega solas las columnas nuevas a `productos` (categoria, descripcion, ingredientes, tipo_precio, precio_gramo, peso_gramos, activo, vendido, orden) y crea la tabla `ajustes`.
- **Productos por peso:** cada paquete es una fila con su peso. Precio = precio por gramo × gramos, redondeado según `ajustes.redondeo` (100 = a la centena). Al venderse se marca `vendido=1` y sale de la tienda (transacción con `FOR UPDATE`).
- **Temporada:** `ajustes.navidad_hasta` (2027-01-06). Hasta esa fecha se ve la portada de Navidad (`.solo-navidad`) y la categoría «Navideño Gourmet»; después la categoría se muestra como «Gourmet» y vuelve la portada normal (`.sin-navidad`).
- **Administración:** `/admin/` (un solo `admin/index.php` + `admin.css` + `admin.js`). Usuario y clave; la clave inicial sale de `config-admin.php` y el primer ingreso obliga a cambiarla (queda en `ajustes`). Bloqueo tras 6 intentos en 15 min. Las fotos subidas se pasan a WebP (máx. 1200 px) en `uploads/`.
- **Ingredientes (8-dic-2026):** columna `ingredientes` (una línea por grupo, «Proteína: …»; lo que va antes de «:» sale en negrita). Se escribe en el admin; si está vacía, `app.js` usa la lista fija de `labelDetailsFor` (mermeladas, salsas, caldos). Al editar una pieza por peso, foto, categoría, descripción e ingredientes se copian a las demás piezas del mismo nombre.
- **Plantillas de piezas:** `PLANTILLAS_PIEZAS` en `admin/index.php` (hoy `queso`: Queso de cabeza artesanal, $500/g, orden 4). `?ver=piezas&plantilla=queso` abre el formulario lleno; el admin muestra una tarjeta «Nuevo: queso de cabeza» mientras no exista.
- `admin-productos.php` y `admin-pedidos.php` (viejos) solo redirigen a `/admin/`.
- `web.config` oculta archivos internos (conexión, logs, pruebas, .txt, .bak).

## Estados de pedido y avisos por WhatsApp (etapa 1, 18-dic-2026)
- Cada pedido tiene número `CH-0042` (sale del `id`: `ch_codigo_pedido`) y estado: recibido → confirmado → preparacion → en_camino → entregado, o cancelado (`CH_ESTADOS` en `catalogo-lib.php`). Columnas nuevas en `pedidos`: `estado`, `estado_fecha`, `nota_cliente`, `avisado_estado`; tablas `pedido_historial` (fecha de cada cambio) y `consulta_intentos`. `ch_asegurar_pedidos` las crea una sola vez (marca `ajustes.esquema_pedidos = 1`; súbelo si agregas otra columna). Al migrar, los pedidos de más de 5 días quedan «Entregado».
- Admin → Pedidos: filtros Pendientes/Entregados/Cancelados/Todos, cambio de estado con nota para el cliente y botón «Avisar por WhatsApp» (acción `avisar`: anota `avisado_estado` y redirige a `wa.me` con el mensaje de `ch_mensaje_estado`). Sin API de WhatsApp: el usuario solo le da enviar.
- Página pública `/pedido/` (`pedido/index.php` + `pedido.css`): número de pedido + WhatsApp con que se pidió (se comparan los últimos 10 dígitos). Muestra la línea de estados, la nota y lo pedido. 10 intentos fallidos por IP → 15 min de bloqueo. Enlace en el pie de la tienda, en la pantalla de «pedido registrado» y en cada aviso.
- `guardar-pedido.php` devuelve `codigo` y `consultaUrl`; el número va en el correo y en el WhatsApp del cliente.
- Etapas siguientes (propuestas, no hechas): 2) API oficial de WhatsApp de Meta con webhook en PHP: avisos automáticos al cambiar el estado y menú de respuestas («estado de mi pedido» busca por teléfono); necesita cuenta de Meta Business verificada y número. 3) Claude Haiku para preguntas libres con el catálogo y paso a una persona.
- **Aviso de pedido nuevo al dueño (18-dic-2026):** `guardar-pedido.php` llama `ch_avisar_dueno`, que manda por cada canal encendido el número del pedido, lo pedido, el total y el enlace `admin/?ver=pedidos#pID`. Se configura en Admin → Temporada y ajustes → «Aviso de pedidos nuevos» (`#aviso`). Si un canal falla, el pedido igual queda y el error va al log.
  - **Telegram (el que usa el dueño):** funcionando en el servidor desde el 18-dic-2026 con el bot @Pedidos_charlie_bot. Bot propio creado con @BotFather. `ajustes`: `telegram_token`, `telegram_chat`, `telegram_nombre`, `telegram_activo`. «Conectar y enviar prueba» busca el chat con `getUpdates` (el dueño debe tocar «Iniciar» en su bot antes) y manda la prueba. En https el mensaje lleva el botón «Abrir pedido».
  - **WhatsApp por CallMeBot:** `aviso_numero`, `aviso_clave`, `aviso_activo`. El 18-dic-2026 CallMeBot respondió «the bot is currently full» y no dio clave; queda listo para cuando tenga cupo.
  - Probado aquí con APIs falsas de Telegram y CallMeBot (la red de esta sesión no llega a esos servicios).
- Capturas: `dev/capturas/pedidos-*.webp`.

## Secretos (nunca a Git)
`conexion.php`, `enviar-correo-smtp.php`, `config-admin.php`, `PHPMailer/`, `uploads/` (salvo `uploads/web/`). Ya están en `.gitignore`. El `config-admin.php` de entrega se arma aparte y va solo en el zip.

## Prueba local
MariaDB con base `charlie` (usuario `charlie`), `conexion.php` local apuntando a ella, y `php -S 127.0.0.1:8400` desde `charlieandco/public`. Datos de ejemplo del catálogo en `dev/productos.json`.

## Diseño
- Crema `#f8efe4`, tinta `#1e1a15`, rojo `#a63826`; en Navidad, pino `#1f4634` y dorado `#d8b04c`. Tipos: Playfair Display y DM Sans (archivos en `fonts/`).
- Portada de Navidad según el mockup del 7-dic-2026: «Una Navidad para compartir.», franja verde con estrellas, sección «La mesa merece algo especial.» con tarjetas que llevan a cada producto.
- Foto de la portada de Navidad (desde el 9-dic-2026): `Images/navidad-caja-regalo-hero.webp` (1536×1024) y `-760.webp`: la caja de regalo con los 4 frascos, como se entrega el set. En computador se ancla a la izquierda (`object-position: 8% 50%`) para que no se corte la caja y el desvanecido es corto (12%); en celular se ve completa (3:2). La foto del set en el catálogo (`RESPONSIVE/*/set-mermeladas-charlie-co.webp`) es el recorte de la caja. **Si se reemplaza una foto de `Images/` con el mismo nombre, sube `IMAGES_VERSION` en `app.js`** (y la versión de `app.js` en `index.html`); si no, los navegadores siguen mostrando la vieja.
- Fotos de las secciones (desayuno, Charlie Churry, Charlie Mignon): bordes desvanecidos con `mask-image` (`--fx`/`--fy` en `.feature-media img`), sin esquinas cuadradas.

## Lista de precios para distribuidores (15-dic-2026)
- Carpeta `listas-precios/`: `python3 generar.py` arma `lista-precios.html` (1 página) y `lista-precios-fotos.html` (2 páginas) y sus PDF en `pdf/` (usa Playwright de Node, `pdf.js`).
- Precios = venta al público sugerida de la tienda. Los productos por peso muestran 250, 500 y 750 g según su precio por gramo (jamón y costilla $100/g, queso $60/g). Para cambiar precios, editar `CATEGORIAS`, `POR_PESO` y `SET_REGALO` en `generar.py`.

## Tarjeta digital (16-dic-2026)
- Página `public/tarjeta/` → https://charlieandco.revelco.com.co/tarjeta/ (Carlos Eduardo Revelo, Gerente): botones Guardar contacto (`contacto.vcf`), WhatsApp, tienda, Instagram @charliechurry y correo. `tarjeta/web.config` registra el tipo `.vcf` en IIS. `vista-previa.jpg` es la imagen que muestra WhatsApp al pegar el enlace.
- Carpeta `tarjeta-qr/` (no se publica): `qr.png`/`qr.svg` (llevan a la tarjeta), `qr-celular.png` (imagen para guardar en el celular) y `node render.js`, que regenera esa imagen, la vista previa y las capturas. Si cambian los datos, editar `index.html`, `contacto.vcf` y los dos HTML de `tarjeta-qr/`.

## Pendientes
- Precio del set de regalo. Pesos de los paquetes de queso de cabeza (los carga el usuario).
- Ingredientes de jamón Sellano y costilla ahumada (pedidos al usuario el 8-dic-2026).
- Borrar del servidor archivos viejos de prueba (ver README).
- WhatsApp etapas 2 y 3 (ver arriba): cuenta de Meta Business, número para la API y clave de IA.
