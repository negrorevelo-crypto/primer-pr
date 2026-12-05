# 11. Estado de desarrollo

**Corte:** 2026-12-04  
**Versión:** 0.4, lista para subir  
**Estado general:** el flujo completo del MVP está implementado y probado en local con datos ficticios. El despliegue está autorizado (D-055), pero la subida a Plesk es manual y todavía no se ha hecho. El correo está pendiente (D-036).

## Cambios 0.4 (2026-12-04)
- MVP-SPEC-1.0 aprobada (D-054).
- Catálogo GeoNames cargado: 34 258 ciudades (D-056).
- Privacidad y condiciones pasan a versión piloto (D-057).
- Fuente cambiada a Schibsted Grotesk, con su licencia (D-058).
- Ciudades del formulario de planes (D-059).
- `migrate.php` acepta migraciones `.php`.
- Se volvió a correr la prueba completa: 65 de 65 comprobaciones pasaron con el catálogo GeoNames.

## Entorno donde se probó
- Contenedor de desarrollo en la nube (Linux): PHP 8.3 CLI con servidor integrado y MariaDB 10.11.
- Se incluye `compose.yaml` (PHP 8.4 + Apache y MariaDB 11.4) adaptado del prototipo 0.2, pero **no se ejecutó** en esta sesión.

## Implementado
- **Cuentas:**
  - Comprobación 18+ antes del registro, sin guardar la fecha (D-019, D-030).
  - Registro con antienumeración, verificación por correo (24 h) y reenvío.
  - Acceso con límite de intentos, recuperación de contraseña (1 h) y cambio de contraseña con cierre de otras sesiones.
  - Aceptación de condiciones versionada y cierre de cuenta con anonimización (D-046).
- **Perfil:**
  - Nombre repetible, ciudad del catálogo provisional con búsqueda y opción «prefiero no especificar».
  - Hasta 8 intereses, avatar de iniciales e interruptor de disponibilidad que exige ciudad.
- **Conocer gente:**
  - YO ELIJO: ronda de hasta 10 sugerencias, priorizando ciudad y luego intereses en común, sin directorio.
  - SORPRÉNDEME: una sugerencia al azar dentro de la mejor prioridad.
  - Las sugerencias excluyen bloqueos, conexiones abiertas, solicitudes pendientes y la espera de 30 días tras un rechazo.
- **Solicitudes:** vencen a las 24 h y se pueden retirar. El rechazo da avisos distintos a cada persona y activa la espera de 30 días.
- **Planes:**
  - Presenciales en lugar público, con detección básica de domicilios; o llamada por Zoom, Meet o Teams.
  - Se puede proponer, contraproponer, confirmar, rechazar, retirar y cancelar.
  - Los cambios requieren aceptación y el original se mantiene si vencen.
  - En una llamada, el enlace se añade tras aceptar y lleva las declaraciones de seguridad. Para cambiar una llamada hace falta un enlace nuevo y confirmar que se revocó el anterior; al cancelar, el enlace se oculta.
- **Después del plan:** respuesta privada durante 7 días (¿ocurrió?, ¿repetirías?), aviso 24 h antes del cierre y «ambos repetirían» solo al cerrar.
- **Avisos:** dentro de la app, más recordatorios de 24 h y 1 h. El correo es genérico, sin enlace y se puede desactivar; tiene reintentos.
- **Seguridad:**
  - Bloqueo y desbloqueo; denuncia por categorías sin adjuntos.
  - Panel de moderación con advertencia, suspensión de 1 a 90 días o cierre.
  - Apelación en 7 días, resuelta por otro moderador. Mientras dura la suspensión, la cuenta solo ve la medida y la apelación.
- **Páginas:** encuentros seguros, privacidad y condiciones (estas dos marcadas como **borrador pendiente de revisión jurídica**).
- **Diseño:** paleta café, crema, cobre y mostaza; tipografía Schibsted Grotesk alojada en el sitio; el «tiquete de comanda» como pieza visual; navegación inferior en móvil.
- **Operación:** migraciones, cron, asignación de moderadores, datos de demostración (solo local), importador GeoNames en modo simulación y empaquetado para Plesk.

## Pruebas ejecutadas
Ver `07_plan_pruebas.md`: 65 de 65 comprobaciones de extremo a extremo pasaron (2026-12-04) en el entorno local descrito.

## Pendiente
- Revisar las propuestas técnicas D-041 a D-053.
- Validar el SMTP del hosting (D-036, D-052). Sin él no se puede verificar el correo en el servidor.
- Revisión jurídica de privacidad, condiciones, edad y retención de datos (se publica con el borrador, D-057).
- Carga de foto (D-047), suscripción premium (D-040) y pagos: fuera de esta versión.
- Mockups: no venían en el paquete recibido. El diseño se hizo desde `05_diseno_ux.md`.
- Subir a Plesk y hacer el recorrido de humo descrito en `README.md` (autorizado, D-055).

## Límites
- No se ha accedido a hosting, Plesk, DNS ni bases remotas.
- Solo datos ficticios.
- `config/config.php` y `storage/` no se suben al repositorio.
