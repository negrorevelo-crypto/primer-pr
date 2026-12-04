# Tinto o Miedo · v0.4

Microapp para conocer a alguien y tomar un tinto, en persona o por videollamada. Es PHP 8 sin dependencias, usa MariaDB y está pensada para Plesk sobre Windows/IIS.

> **No desplegar sin autorización expresa.** Antes de subir hay que completar `docs/08_plan_despliegue.md`. Solo se usan datos ficticios.

El estado del proyecto está en `docs/11_estado_desarrollo.md` y las decisiones en `docs/10_registro_decisiones.md`.

## Estructura
```
public/      raíz del documento (index.php, assets, web.config)
app/         librerías, controladores y vistas (fuera de la web)
config/      config.example.php → copiar a config.php (no se sube al repo)
database/    migraciones SQL
bin/         migrate, cron, make-moderator, seed-demo (solo local), import-geonames, package.sh
storage/     logs y archivo de bloqueo del cron (escribible, sin acceso web)
docs/        especificación y decisiones
```

## Ejecutar en local
### Con Docker
```bash
cp .env.example .env
```
Cambie las contraseñas de `.env` y luego:
```bash
docker compose up --build -d
```
```bash
docker compose exec app php bin/migrate.php
```
```bash
docker compose exec app php bin/seed-demo.php
```
Abra http://localhost:8080.

### Sin Docker
Necesita PHP 8.1+ con `pdo_mysql` e `iconv`, y MariaDB.
1. Cree la base y el usuario.
2. Copie `config/config.example.php` a `config/config.php` y ponga `'app_env' => 'local'` y `'mail_driver' => 'log'`.
3. Ejecute las migraciones y los datos de demostración:
```bash
php bin/migrate.php && php bin/seed-demo.php
```
4. Inicie el servidor:
```bash
php -S 127.0.0.1:8090 -t public dev/router.php
```

En local, los correos se escriben en `storage/logs/mail.log`, de donde salen los enlaces de verificación. Las personas de demostración van de `demo1@ejemplo.test` a `demo12@ejemplo.test`, con contraseña `tinto-de-prueba-2026`.

Para tener una cuenta de moderación:
```bash
php bin/make-moderator.php demo1@ejemplo.test
```

## Subir a Plesk (autorizado, D-055)
Dominio: `tinto-o-miedo.revelco.com.co`, con PHP 8.4.28 en Plesk sobre Windows.

### 1. Preparar el paquete
Desde la raíz del repositorio:
```bash
sh tinto-o-miedo/bin/package.sh
```
Queda en `entregas/tinto-o-miedo-plesk.zip` e incluye el catálogo de ciudades. No lleva `config/config.php`, `.env`, logs ni datos de demostración.

### 2. Base de datos
**Databases → Add Database.** Use MariaDB/MySQL, por ejemplo `tinto_omiedo` con el usuario `tinto_app` y una contraseña nueva. Anote los datos.

### 3. Archivos
1. Abra **Files** y entre a la carpeta raíz del dominio (la que contiene `httpdocs`).
2. Suba el zip y extráigalo en una carpeta nueva llamada `tinto-o-miedo`. Deben quedar `app`, `bin`, `config`, `database`, `public` y `storage` lado a lado.
3. Vaya a **Hosting & DNS → Hosting**. En **Document root** escriba `tinto-o-miedo/public` y guarde.
4. Sobre `tinto-o-miedo/storage`, en **Change Permissions**, dé escritura al usuario del sitio.

### 4. Configuración
1. En `tinto-o-miedo/config`, copie `config.example.php` con el nombre `config.php`.
2. Edite `config.php`: ponga los datos de la base y deje `app_env => 'production'` y `base_url => 'https://tinto-o-miedo.revelco.com.co'`.
3. **Deje `mail_driver => 'disabled'`** hasta que el correo esté validado (D-036).

Este archivo es privado: no lo suba al repositorio.

### 5. Migraciones (crea las tablas y carga las 34 258 ciudades)
1. Vaya a **Scheduled Tasks → Add Task**.
2. Elija el tipo **Run a PHP script**, la ruta `tinto-o-miedo/bin/migrate.php` y PHP 8.4.
3. Guárdela y pulse **Run Now**.
4. En el resultado deben aparecer las 5 líneas «Aplicada: …». Luego puede desactivar la tarea. Ejecutarla otra vez no hace nada, porque solo aplica lo pendiente.

### 6. Tarea periódica
**Scheduled Tasks → Add Task** con el tipo **Run a PHP script**:
- Ruta: `tinto-o-miedo/bin/cron.php`
- Frecuencia: cada 5 minutos (`*/5 * * * *`)

Esta tarea vence solicitudes y planes, y envía los recordatorios.

### 7. Seguridad y HTTPS
- En **SSL/TLS Certificates**, compruebe que el certificado cubre `tinto-o-miedo.revelco.com.co` y que la redirección a HTTPS está activa.
- `https://tinto-o-miedo.revelco.com.co/config/config.php` debe dar «no encontrado», porque la configuración está fuera de `public`.
- `https://tinto-o-miedo.revelco.com.co/robots.txt` debe decir `Disallow: /` mientras sea piloto.

### 8. Recorrido de humo
1. Abra la portada. Deben verse el tiquete y las tipografías.
2. Abra `/registro`, `/entrar`, `/privacidad` y `/condiciones`.
3. Mientras no haya correo, el registro llega hasta «Revisa tu correo», pero el enlace de verificación no se envía. Es lo esperado.
4. Moderación, cuando exista una cuenta verificada: cree otra tarea **Run a PHP script** con `tinto-o-miedo/bin/make-moderator.php` y el correo como argumento.

### Si algo falla
- Los errores de la app quedan en `tinto-o-miedo/storage/logs/`, y los de IIS en **Logs**.
- Para volver atrás: restaure el respaldo de **Backup & Restore** o vacíe el Document root.

### Pendiente para abrir el registro: correo (D-036)
Cuando el buzón esté validado, edite `config.php` con `mail_driver => 'smtp'`, `smtp_host`, `smtp_port` (465 o 587), `smtp_user`, `smtp_password` y `mail_from`.

### Actualizar el catálogo de ciudades
1. Descargue `cities15000.zip`, `admin1CodesASCII.txt`, `countryInfo.txt` y `alternateNamesV2.zip` de https://download.geonames.org/export/dump/ y descomprímalos.
2. Regenere el archivo de ciudades:
```bash
php bin/import-geonames.php --dir=RUTA
```
3. Revise el cambio en `database/data/geonames-ciudades.tsv`.
4. Publíquelo con una migración nueva (copia de `005_geonames_ciudades.php` con otro número).
