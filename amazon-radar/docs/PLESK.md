# Instalar y publicar el Radar en Plesk (Windows/IIS)

Guía paso a paso para `amazon.revelco.com.co`. Todo se hace desde el panel de Plesk; no hace falta terminal.

## Lo que se comprobó del servidor (19-dic-2026)

- `wp20.securedwebserver.net` responde con **Microsoft-IIS/10.0** y **PleskWin** (cabeceras de tinto-o-miedo, radar y revelco.com.co).
- Los otros proyectos del repositorio corren con **PHP 8 + MySQL/MariaDB** en ese mismo Plesk, así que PHP y MySQL están disponibles. La versión exacta de PHP de un subdominio nuevo se elige en el panel (paso 2).
- No hay acceso directo al panel desde aquí: los límites de recursos, el espacio y el SSL del subdominio nuevo **se revisan en el paso a paso**.

## Por qué esta tecnología

| Opción | Decisión | Razón |
|---|---|---|
| **PHP 8 sin framework** | Elegida | Plesk Windows lo trae listo (lo usan los demás proyectos), no requiere instalar nada ni procesos que queden corriendo, y un zip basta para publicar. |
| Node.js | Descartada | En Plesk Windows necesita iisnode y un proceso aparte; ningún proyecto del servidor lo usa. |
| **MySQL/MariaDB** | Elegida para el servidor | Ya está en Plesk, tiene copias de seguridad desde el panel y phpMyAdmin. |
| SQLite | Solo para pruebas locales | Funciona igual (las pruebas pasan con ambas), pero en IIS depende de permisos de escritura de un archivo; MySQL es más seguro de respaldar. |
| Rutas bonitas (URL Rewrite) | Descartada | Todo entra por `index.php?r=…`: no depende de que IIS tenga el módulo de reescritura. |

**Requisitos:** PHP **8.1 o superior** (recomendado 8.2 o 8.3) con `pdo_mysql`, `mbstring`, `fileinfo` e `iconv`. `gd` es opcional (si está, las imágenes subidas se vuelven a codificar para quitarles metadatos).

## Instalación (primera vez)

### 1. Crear el subdominio
1. Plesk → **Sitios web y dominios** → **Añadir subdominio**.
2. Nombre: `amazon` · dominio: `revelco.com.co`.
3. **Raíz del documento (Document root): `amazon.revelco.com.co/public`** ← importante: la carpeta `public`, no la del dominio.
4. Activa **SSL/TLS** con Let's Encrypt para el subdominio (botón «Proteger»). Marca «Redirigir de HTTP a HTTPS».

### 2. Configurar PHP
1. En el subdominio → **Configuración de PHP**.
2. Versión: **8.2 o 8.3** (FastCGI).
3. Revisa o ajusta:
   - `upload_max_filesize` = **8M**
   - `post_max_size` = **48M** (hasta 8 imágenes de 5 MB por publicación)
   - `memory_limit` = **128M** o más
   - `display_errors` = **Off**
4. En **Extensiones de PHP** (si tu plan lo muestra), confirma que estén `pdo_mysql`, `mbstring`, `fileinfo` y, si se puede, `gd`.

### 3. Crear la base de datos
1. **Bases de datos** → **Añadir base de datos**.
2. Nombre: `amazon_radar` (Plesk puede añadirle un prefijo; anota el nombre final).
3. Usuario: `amazon_radar` con una contraseña larga. Anótala.

### 4. Subir los archivos
1. Descarga el zip de `entregas/` (por ejemplo `amazon-radar-20261219.zip`).
2. **Administrador de archivos** → entra a la carpeta **`amazon.revelco.com.co`** (la del dominio, **no** a `public`).
3. Sube el zip y elige **Extraer**. Deben quedar las carpetas `app`, `config`, `database`, `public` y `storage` **lado a lado**. Si ves `public/public` o `amazon-radar/public`, el zip se extrajo en el lugar equivocado: borra y repite.

### 5. Crear `config/config.php` (las claves)
1. En `config/`, copia `config.example.php` y llama la copia **`config.php`**.
2. Edita `config.php` y llena:
   - `base_url` → `https://amazon.revelco.com.co`
   - `db.name`, `db.user`, `db.password` → los del paso 3
   - `setup_token` → una frase larga al azar (la usarás una vez en el paso 7)
3. Este archivo **nunca** va a Git ni dentro de un zip de entrega.

### 6. Dar permiso de escritura a `storage/`
1. Administrador de archivos → clic derecho en **`storage`** → **Cambiar permisos**.
2. Al usuario de la aplicación (el de IIS del sitio, suele verse como `IWPD_…` o el usuario del plan) dale **Modificar/Escribir**.
3. Ahí se guardan las imágenes subidas (`storage/uploads`) y el registro de errores (`storage/logs/app.log`). La carpeta está fuera de `public` y además tiene un `web.config` que bloquea el acceso por web.

### 7. Ejecutar el instalador
1. Abre `https://amazon.revelco.com.co/index.php?r=instalar`.
2. Escribe la clave `setup_token`, tu nombre, correo y contraseña (mínimo 10 caracteres).
3. Al terminar entras al radar como administración. Crea las tablas por ti; si ya había una cuenta, el instalador solo ofrece aplicar migraciones nuevas.

### 8. Verificar (lista corta)
- [ ] `https://amazon.revelco.com.co` muestra «Entrar al radar» con candado (SSL).
- [ ] Puedes entrar con tu cuenta.
- [ ] En el radar, «Ver con la muestra demo» carga 5 etiquetas con el sello DEMO, en la pestaña «Muestra demo».
- [ ] Importar → pegar un enlace de Amazon real → vista previa con el ASIN correcto → guardar.
- [ ] Guardar una etiqueta sin que la página se recargue.
- [ ] Crear una publicación y subir una foto JPG (si falla, revisa el paso 6).
- [ ] `https://amazon.revelco.com.co/../config/config.php` y `…/storage/logs/app.log` **no** se pueden abrir.
- [ ] Invitaciones → crear un código → abrir el enlace en otra ventana privada → crear cuenta.

## Actualizar a una versión nueva

1. **Respaldo antes de tocar nada:**
   - Plesk → **Copias de seguridad** → «Copia de seguridad del sitio» (archivos + base), **o**
   - phpMyAdmin → base `amazon_radar` → **Exportar** (SQL) y descarga la carpeta `storage/uploads`.
   - Guarda también una copia de `config/config.php`.
2. Sube el zip nuevo a la carpeta del dominio y **Extraer**, aceptando reemplazar. El zip **no** trae `config.php` ni nada de `storage/`, así que no borra tus claves, fotos ni registros.
3. Si la versión trae cambios de base de datos, abre `index.php?r=instalar` y pulsa **Aplicar migraciones pendientes** con tu `setup_token`. **La versión bilingüe (21-dic-2026) sí trae uno** (`002_idioma`: guarda el idioma de cada cuenta). Mientras no lo apliques el radar funciona, pero no recuerda el idioma en la cuenta, solo en el navegador.
   - Opcional: en `config/config.php` puedes agregar `'default_locale' => 'es-CO'` y `'locales' => ['es-CO', 'en-US']` (ver `config.example.php`). Si no los pones, se usan esos mismos valores.
4. Repite la lista de verificación.

## Volver atrás (reversión)

1. Sube y extrae el zip **anterior** (guarda siempre el último que funcionó en `entregas/`).
2. Si la versión nueva había aplicado migraciones, restaura la base: phpMyAdmin → **Importar** el SQL del respaldo (o restaura la copia de Plesk).
3. Comprueba con la lista de verificación.

## Seguridad que ya trae

- Contraseñas con hash Argon2id (o bcrypt si el PHP no trae Argon2). Bloqueo de 15 minutos tras 5 intentos fallidos.
- Cada consulta filtra por el dueño: nadie ve ni toca productos, publicaciones o fotos de otra cuenta.
- Token CSRF en todos los formularios; cookies `HttpOnly`, `SameSite=Lax` y `Secure` bajo HTTPS.
- Consultas preparadas (sin inyección SQL), todo el texto se escapa al mostrarse (sin XSS) y hay Content-Security-Policy.
- Subidas: solo JPG/PNG/WebP de hasta 5 MB, comprobando el tipo real, con nombre al azar, fuera de `public` y servidas por PHP.
- El código, la configuración y los datos están fuera de `public`; `public/web.config` además oculta esas carpetas y las extensiones `.sql`, `.sqlite`, `.log`, `.md`.
- El registro `storage/logs/app.log` no guarda contraseñas, claves ni identificadores de afiliado.

## Si algo falla

| Síntoma | Causa probable | Arreglo |
|---|---|---|
| «Falta config/config.php» | No se creó el archivo | Paso 5 |
| Error 500 al abrir | Datos de la base mal escritos o PHP < 8.1 | Revisa `config.php` y la versión de PHP; mira `storage/logs/app.log` |
| «El radar todavía no está instalado» | No se ejecutó el instalador | Paso 7 |
| La foto no se sube | `storage` sin permiso de escritura o límite de PHP | Pasos 6 y 2 |
| Se ve el listado de carpetas o un 403 en la raíz | Document root apunta a la carpeta del dominio | Paso 1.3: debe ser `…/public` |


## Si pierdes el acceso de administración

1. En Plesk, Administrador de archivos, abre `config/config.php` y copia el valor de `setup_token` (si lo borraste, escribe uno nuevo, largo y al azar, y guarda).
2. Entra a `https://amazon.revelco.com.co/index.php?r=instalar`.
3. En «¿Perdiste el acceso de administración?» pega la clave, escribe la contraseña nueva dos veces y toca «Poner contraseña nueva y entrar».
4. El radar te deja adentro y te muestra el correo con el que entras.
