# Tinto o Miedo · v0.3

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

## Subir a Plesk (cuando esté autorizado)
1. Genere el paquete desde la raíz del repositorio. Queda en `entregas/tinto-o-miedo-plesk.zip`, sin configuración real ni logs:
```bash
sh tinto-o-miedo/bin/package.sh
```
2. Descomprímalo en una carpeta del dominio, por ejemplo `httpdocs/tinto-o-miedo`, y ponga como **raíz del documento** `tinto-o-miedo\public`.
3. En PHP (8.1 o superior) active `pdo_mysql`, `mbstring`, `iconv` y `openssl`.
4. Cree una base y un usuario propios, con privilegios mínimos.
5. Copie `config/config.example.php` a `config/config.php` en el servidor y rellene la base de datos y `base_url` (con HTTPS). Deje `mail_driver => 'disabled'` hasta validar el SMTP.
6. Dé permiso de escritura en `storage/` al usuario del sitio (IIS_IUSRS / usuario del pool).
7. Ejecute `php bin/migrate.php` desde la consola o una tarea programada de un solo uso.
8. Programe `php bin/cron.php` **cada 5 minutos** en las tareas programadas de Plesk.
9. Revise que HTTPS esté activo, que `https://…/config/config.php` y `https://…/../storage` no respondan, y que `robots.txt` bloquee la indexación mientras sea piloto.
10. Asigne la moderación con `php bin/make-moderator.php correo@…`.

**Correo:** sin SMTP configurado (`mail_driver => 'smtp'` y sus credenciales en `config.php`, nunca en el repositorio) nadie puede verificar su cuenta. Validar el SMTP es requisito para el piloto.

**Ciudades:** el catálogo actual es provisional (30 ciudades de Colombia). Para cargar GeoNames hay que descargar y revisar los archivos y luego ejecutar:
```bash
php bin/import-geonames.php --dir=RUTA --alternates
```
Este comando es una simulación. Después repítalo con `--aplicar`.
