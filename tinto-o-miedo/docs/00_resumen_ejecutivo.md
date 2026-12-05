# 00. Resumen ejecutivo

**Proyecto:** TINTO O MIEDO  
**Propietario:** por confirmar en el expediente formal  
**Versión documental:** 0.1 inicial  
**Estado:** definición inicial; desarrollo no iniciado/verificado en este entorno.

## Propósito
Facilitar encuentros reales, relajados y espontáneos entre adultos que desean conversar mientras toman un tinto. La propuesta de marca indicada es: **«Menos vueltas. Más tintos.»**

No es una aplicación de citas, un directorio público de perfiles ni una plataforma para generar contactos comerciales.

## Principios del producto
1. Registro breve y experiencia móvil prioritaria.
2. Disponibilidad voluntaria y controlable.
3. Conexiones mediante aceptación mutua.
4. Dos modalidades: «YO ELIJO» y «SORPRÉNDEME».
5. Historial, favoritos y retroalimentación privados.
6. Comunidades sencillas e invitaciones compartibles por WhatsApp.
7. Privacidad y seguridad incorporadas desde el diseño.
8. No publicar, invitar usuarios reales ni exponer el servicio sin autorización.

## Estado verificable inicial
- Se inspeccionó el directorio disponible en el entorno de trabajo: solo estaba el archivo con las instrucciones del proyecto.
- PHP CLI disponible: 8.4.24.
- Git disponible.
- No se detectaron ejecutables `mysql` o `mariadb` en PATH.
- No se encontró código existente del producto en el directorio inspeccionado.
- El alojamiento objetivo declarado es `tinto-o-miedo.revelco.com.co`, creado en Plesk según la captura compartida. El panel muestra certificado Let’s Encrypt asignado al dominio, válido hasta el 16 de enero de 2027 y con renovación automática; soporte confirmó que el subdominio apunta al servidor Plesk y que la propagación puede tardar. La variante `www` no está asegurada. El entorno reportado usa Windows Server 2022 Standard, IIS, MariaDB 11.8.8 y PHP 8.4.25/FastCGI; la captura del panel muestra PHP 8.4.26. Para SMTP, soporte indica que se puede usar un buzón `@revelco.com.co` con `revelco.com.co` o `mail.revelco.com.co`, sin habilitar correo separado para el subdominio. TLS, cuotas y versión PHP efectiva aún requieren confirmación. No se dispone aquí de credenciales ni evidencia de acceso remoto.
- Se generó este paquete inicial de documentación. No se ha implementado ni desplegado la aplicación.

## Próximos hitos
1. Colocar esta documentación en el repositorio privado autorizado.
2. Verificar las capacidades reales del subdominio desde el entorno con acceso autorizado.
3. Revisar y aprobar `MVP-SPEC-1.0`.
4. Verificar DNS/certificado del subdominio y validar el mecanismo de correo compatible con el hosting.
5. Implementar y probar primero registro, verificación de correo, sesión, recuperación de acceso y perfil.
