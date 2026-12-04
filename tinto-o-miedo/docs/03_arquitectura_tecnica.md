# 03. Arquitectura técnica

## Restricciones conocidas
El alojamiento objetivo es `tinto-o-miedo.revelco.com.co`, creado en Plesk según la captura compartida. El entorno reportado usa Windows Server 2022 Standard e IIS, con MariaDB 11.8.8 y PHP 8.4.25/FastCGI. La captura del panel muestra PHP 8.4.26; confirmar la versión efectiva para el subdominio. Según la información compartida, hay HTTPS saliente, SMTP autenticado, tareas programadas (recomendación inicial: cada 5–15 minutos; mínimo razonable 5 minutos), límite inicial de 120 segundos por tarea, `memory_limit` inicial de 256 MB y `max_execution_time` inicial de 120 segundos. El soporte confirmó que el subdominio apunta al servidor Plesk y puede estar propagándose. Para el correo de la app, indicó que no hace falta habilitar correo separado en el subdominio y que se puede usar un buzón `@revelco.com.co` con `revelco.com.co` o `mail.revelco.com.co` como servidor SMTP; recomienda dejar los demás detalles predeterminados. La ficha Mail Client Setup del buzón muestra autenticación requerida y SMTP/465, pero la respuesta de soporte no precisa TLS ni cuotas. El «Unlimited» visible es almacenamiento del buzón y no confirma una cuota de envío ilimitada. Mail Settings muestra correo activo para `revelco.com.co`, pero `charlieandco.revelco.com.co` y `radar.revelco.com.co` como «Not configured». En una vista de configuración de `charlieandco.revelco.com.co`, la opción DKIM está desmarcada; esto solo describe ese subdominio y no permite inferir SPF/DKIM del dominio principal. La captura de SSL/TLS muestra un certificado Let’s Encrypt asignado a `tinto-o-miedo.revelco.com.co`, válido hasta el 16 de enero de 2027 con renovación automática y redirección HTTP→HTTPS activa; Plesk advertía que el DNS no resolvía en ese momento. `www.tinto-o-miedo.revelco.com.co` no está asegurado y no se ha solicitado.

Estos datos proceden del propietario y de una captura del panel; no se han verificado mediante acceso remoto. En el entorno local se detectó PHP CLI 8.4.24 y Git, y no se detectó cliente `mysql`/`mariadb`. La diferencia de versiones locales y de hosting no demuestra por sí sola incompatibilidad.

## Propuesta técnica, pendiente de validación en el subdominio
- Aplicación PHP modular y monolítica; no microservicios.
- MySQL/MariaDB independiente.
- Usuario de base de datos con privilegios mínimos.
- Configuración y secretos fuera del directorio público.
- Migraciones versionadas y reproducibles.
- Plantillas HTML con JavaScript progresivo y diseño adaptable.
- Almacenamiento de imágenes fuera de ejecución pública, con nombres aleatorios y validación.
- Al cerrar cuentas, ocultar el perfil de inmediato y tramitar borrado/anonimización en hasta 30 días; si hay un caso activo, mantener solo datos imprescindibles con acceso restringido hasta su cierre, sujeto a revisión jurídica.
- Correo de aplicación mediante el SMTP autenticado del hosting, usando un buzón dedicado propuesto como `notificaciones@revelco.com.co` (sin habilitar un buzón separado para el subdominio); confirmar límites, TLS, autenticación del dominio y entregabilidad. Evaluar un proveedor externo si el SMTP no cumple los requisitos. Mantener las credenciales fuera del código y del repositorio.
- Pagos de suscripción mediante checkout alojado de un proveedor externo. Mercado Pago Suscripciones y Wompi son candidatos, no decisiones aprobadas. No procesar ni almacenar datos de tarjeta en la app; otorgar acceso solo tras verificar el estado en el backend y procesar webhooks autenticados de forma idempotente.
- Mantener planes versionados, consentimiento de renovación, suscripciones, periodos de cobertura, pagos/reembolsos/disputas y referencias de facturación enlazados mediante IDs del proveedor. Guardar importes en unidades menores enteras y moneda. No almacenar PAN/CVV ni secretos de API en código o repositorio.
- Conciliar periódicamente el estado local con el proveedor. La emisión de factura/documento fiscal se integrará o conciliará según el flujo aprobado con contador y requisitos DIAN; no presumir que el recibo del proveedor de pagos es factura tributaria.
- No construir ni integrar audio/video en la app para el MVP; usar enlaces externos, con Zoom como opción inicial recomendada y Meet/Teams como alternativas. Al aceptar la propuesta, quien la propuso crea un enlace nuevo en el proveedor y lo añade en ese mismo paso para confirmar la llamada; aceptar solo enlaces HTTPS cuyos dominios estén en una lista aprobada de Zoom, Google Meet o Teams. Antes de confirmar, debe declarar que el enlace es único, tiene sala de espera o contraseña y que la grabación está desactivada; la app no puede comprobar esos ajustes en el proveedor. La app muestra el enlace solo a ambas personas tras iniciar sesión. No incluirlo en correos de recordatorio.
- Las llamadas confirmadas podrán cancelarse por cualquiera de sus participantes, con aviso a la otra persona. Al cancelar, ocultar el enlace en la app para ambas personas y pedir a quien lo creó que lo revoque en el proveedor, ya que la app no puede revocarlo. Los cambios de fecha u hora serán propuestas pendientes de aceptación; si no se aceptan en 24 horas, se mantiene la programación original. El cambio solo entra en vigor después de la aceptación, de que el creador del enlace anterior añada uno nuevo y confirme la revocación manual del anterior; entonces reemplazar el enlace visible.
- Programar los recordatorios respecto a la zona horaria del lugar o ciudad de la cita; almacenar el instante de forma inequívoca y conservar la zona horaria para presentarlo correctamente.
- Importar el catálogo mundial de ciudades GeoNames a la base local, mantener la atribución exigida y mostrar la variante de nombre según idioma de interfaz cuando esté disponible, con nombre local/principal como alternativa. Revisar mensualmente las actualizaciones y aplicarlas tras validación.
- Ante fallos temporales de entrega de correo, hacer hasta 2 reintentos adicionales a los 15 y 60 minutos; no reintentar errores permanentes y mantener el aviso dentro de la app. Validar el SMTP del hosting antes del piloto; evaluar un proveedor externo si los límites o la entregabilidad no son adecuados.
- HTTPS obligatorio en entornos publicados.

## Antes de elegir librerías o dependencias
En `tinto-o-miedo.revelco.com.co`, comprobar la versión PHP efectiva y sus extensiones, Composer, límites y permisos, ejecución real de tareas programadas y propagación DNS. Crear en Plesk el buzón dedicado `notificaciones@revelco.com.co`; usar uno de los hostnames SMTP indicados por soporte y confirmar los parámetros exactos desde Mail Client Setup (cifrado, puerto y autenticación), cuotas de envío y autenticación SPF/DKIM/DMARC del remitente. No habilitar un servicio de correo separado en el subdominio salvo indicación posterior del proveedor. Verificar entregabilidad y cómo se configuran en Plesk los directorios públicos y los secretos fuera de ellos. No guardar credenciales SMTP en el repositorio. Para pagos, validar compatibilidad de la pasarela elegida con HTTPS saliente, webhooks entrantes y las tareas programadas disponibles; alojar credenciales del comercio en configuración privada del servidor. Instalar solo dependencias justificadas.

## Controles mínimos
- PDO y consultas preparadas.
- Validación en servidor.
- Escape contextual de salida.
- Protección CSRF.
- Hash de contraseñas con `password_hash` y verificación con `password_verify`.
- Limitación de intentos y respuestas que no permitan enumerar cuentas.
- Tokens de verificación/recuperación aleatorios, de un solo uso y con expiración; almacenar hashes de tokens.
- Cookies de sesión `HttpOnly`, `Secure` en HTTPS y `SameSite`.
- Regenerar ID de sesión tras autenticación.
- Control de acceso por propietario de recurso.
- Logs sin secretos ni contenido innecesario.

## Límite de acceso
No hay evidencia de acceso a hosting, Plesk, DNS o base de datos remota desde esta sesión. Las características del alojamiento se recibieron del propietario y no se verificaron directamente. No se han cambiado sistemas de producción.

## Implementación v0.3 (2026-12-04)
- PHP 8 sin framework ni dependencias de Composer: controlador frontal `public/index.php`, librerías por dominio en `app/lib/` (Accounts, Profiles, Matching, Requests, Plans, Safety, Moderation, Notifications, Mailer, Housekeeping), controladores en `app/controllers/` y plantillas en `app/views/`.
- PDO con preparaciones nativas; toda fecha se guarda en UTC y cada plan conserva su zona horaria.
- Sesión `tom_sesion` (HttpOnly, SameSite=Lax, Secure con HTTPS), caducidad por inactividad de 2 horas y `session_version` para cerrar todas las sesiones tras cambiar la contraseña.
- CSRF en todo POST, CSP sin estilos ni scripts en línea, cabeceras de seguridad y `noindex`.
- Correo con tres modos: `log` (solo local), `smtp` (cliente propio, 465 SSL o 587 STARTTLS) y `disabled` (por defecto fuera del entorno local, D-052). Cola `email_outbox` con 2 reintentos a los 15 y 60 minutos.
- Tarea programada `bin/cron.php` cada 5 minutos: vencimientos, recordatorios de 24 h y 1 h, aviso de cierre de respuestas y denuncias vencidas. Los vencimientos también se aplican en cada petición de una persona con sesión.
- Raíz pública `public/`; `app/`, `config/`, `database/`, `bin/` y `storage/` quedan fuera y tienen `web.config`/`.htaccess` de denegación (D-053).
