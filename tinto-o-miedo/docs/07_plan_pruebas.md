# 07. Plan de pruebas

## Estrategia
Pruebas unitarias y de integración cuando sea viable, más pruebas manuales reproducibles. No se considera terminado un flujo porque una página cargue.

## Casos mínimos

### Registro y acceso
- Registro válido.
- Email duplicado y variantes de mayúsculas.
- Nombre duplicado y variantes de mayúsculas/espacios.
- Datos faltantes o inválidos.
- Correo sin verificar.
- Token vencido, reutilizado o inválido.
- Recuperación válida e inválida.
- Rate limiting y respuesta anti-enumeración.

### Perfil y archivos
- Edición de perfil propio.
- Intento de editar perfil ajeno.
- Formatos permitidos y archivos inválidos.
- Archivo excesivo, MIME falso y nombre malicioso.
- Foto no accesible sin permiso.

### Conexiones
- Aceptación mutua.
- Rechazo y expiración.
- Cancelación.
- Propuestas duplicadas y carreras concurrentes.
- Bloqueo previo y posterior.
- Usuarios pausados/inactivos excluidos.
- Motivos privados nunca expuestos.

### Comunidades
- Crear, invitar, unirse, salir.
- Enlace inválido/vencido/reutilizado.
- Acceso de no miembros.
- Consentimiento de disponibilidad.
- Administrador sin acceso a historial o valoraciones privadas.

### Seguridad
- CSRF, SQL injection, XSS.
- Manipulación de IDs.
- Control de acceso por objeto.
- Sesión después de logout y expiración.
- Intentos repetidos de autenticación.
- Filtración de secretos en errores y logs.

### Experiencia
- Registro completo en móvil.
- Uso en escritorio.
- Flujo de encuentro completo.
- Feedback privado.
- Reencuentro basado en interés mutuo.

## Evidencia requerida por ejecución
Registrar fecha, versión/commit, entorno, datos ficticios, pasos, resultado esperado, resultado real, captura/log sanitizado y estado (pasa/falla/bloqueado).

## Estado actual
**2026-12-04, v0.3:** se ejecutó una prueba de extremo a extremo con Playwright (Chromium) contra el sitio local (`php -S` con PHP 8.3 CLI y MariaDB 10.11 dentro del contenedor de desarrollo) usando solo personas ficticias `@ejemplo.test`. Resultado: **65 de 65 comprobaciones pasaron** sobre una base recién creada.

Cubre:
- Edad menor de 18, registro, verificación, reutilización de token y antienumeración.
- Perfil y ciudad, disponibilidad, prioridad de ciudad e intereses en YO ELIJO, solicitud y aceptación.
- Rechazo de domicilio privado, plan presencial confirmado, cambio aceptado, recordatorios vía cron, respuesta privada y «ambos repetirían» tras el cierre.
- SORPRÉNDEME, llamada con validación de dominio, cambio con revocación y cancelación que oculta el enlace.
- Rechazo con espera de 30 días, denuncia, suspensión, apelación resuelta por otro moderador y restablecimiento del acceso.
- Recuperación de contraseña que cierra otras sesiones, bloqueo, bloqueo de acceso por intentos, cierre de cuenta y rechazo CSRF (403).

Además se revisaron capturas en móvil (390 px) y escritorio (1280 px) de bienvenida, inicio y plan.

**2026-12-04, v0.4:** misma prueba sobre una base nueva con el catálogo GeoNames cargado por migración: 65 de 65 pasaron.

No se ejecutó: prueba en Plesk/IIS, envío SMTP real, pruebas de carga, auditoría de accesibilidad con lector de pantalla, ni revisión de seguridad externa. El script de prueba queda fuera del repositorio (área temporal de la sesión).
