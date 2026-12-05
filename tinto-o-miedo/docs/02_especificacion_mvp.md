# 02. Especificación funcional — propuesta MVP-SPEC-1.0

**Estado:** propuesta derivada del brief; pendiente de aprobación del propietario.  
**Regla de control:** una vez aprobada, los cambios se registran como solicitudes de cambio y no se incorporan silenciosamente.

## Definición conversada del flujo principal

Las siguientes decisiones fueron elegidas en conversación para orientar el MVP. No equivalen a la aprobación formal de MVP-SPEC-1.0:
- Prioridad de la primera versión: facilitar que una persona conozca a otra.
- Antes de crear la cuenta se solicitará fecha de nacimiento para comprobar mayoría de edad; se conservará solo el resultado de elegibilidad 18+, no la fecha completa.
- Se ofrecerán las modalidades «YO ELIJO» y «SORPRÉNDEME».
- «YO ELIJO» mostrará hasta 10 perfiles sugeridos por ronda; no habrá un directorio público.
- La vista previa mostrará nombre, avatar, intereses y ciudad.
- La ciudad será obligatoria antes de activar la disponibilidad; no será requisito para crear la cuenta. Se podrá elegir «Prefiero no especificar la ciudad» y mantener el perfil sin ciudad, pero no activar disponibilidad.
- Si especifica la ciudad, la persona la elegirá desde un catálogo internacional normalizado de GeoNames, importado y consultado localmente, con país y subdivisión; estará disponible desde el inicio y no se usará geolocalización precisa. Se mostrará el nombre en el idioma de la interfaz cuando exista una variante; si no, se usará el nombre local o principal.
- Los intereses serán opcionales y servirán para priorizar coincidencias, no para excluir perfiles.
- La foto será opcional; si no se aporta, se mostrará un avatar predeterminado.
- «SORPRÉNDEME» priorizará coincidencias de ciudad e intereses; entre candidaturas con la misma prioridad, seleccionará al azar. Excluirá bloqueos y respetará la disponibilidad voluntaria.
- Cada propuesta de conexión estará vigente durante 24 horas. Sin respuesta, expirará; quien la envió podrá retirarla antes y dejará de estar visible para la otra persona.
- Si la persona receptora rechaza la solicitud, quien la envió no podrá enviar otra solicitud a esa misma persona durante 30 días. La persona que rechazó puede iniciar el contacto cuando quiera. La app avisará a ambas personas con mensajes distintos.
- Solo se confirma una conexión con aceptación mutua.
- Después de la aceptación mutua, las personas coordinarán mediante propuestas estructuradas en la app, sin chat en el MVP. Una propondrá fecha, hora y lugar; la otra podrá confirmar, sugerir cambios o rechazar la propuesta. Rechazar una propuesta no cierra la conexión; podrán proponer otra fecha o modalidad. No se compartirán teléfonos automáticamente.
- Una primera propuesta de encuentro presencial vencerá después de 24 horas sin respuesta; la conexión seguirá abierta.
- La modalidad podrá ser encuentro presencial o llamada voluntaria de audio/video mediante un servicio externo, sin desarrollar videoconferencia propia, mostrar teléfonos ni grabar llamadas. Zoom será la opción inicial recomendada para el piloto; se podrán usar Google Meet o Teams si ambas personas lo prefieren.
- Al aceptar la propuesta programada de llamada, quien la propuso creará un enlace nuevo, no público y no reutilizado, en el proveedor externo y lo añadirá en ese mismo paso para confirmar la llamada. Solo se aceptarán enlaces HTTPS de dominios aprobados de Zoom, Google Meet y Teams; otros proveedores se evaluarán antes de añadirse. La app solo mostrará el enlace a ambas personas tras iniciar sesión; no se incluirá en el correo de recordatorio.
- Para Zoom, se recomienda usar sala de espera y contraseña, permitir acceso de invitados desde navegador cuando sea viable, usar nombres visibles elegidos por las personas y desactivar grabación, transcripción y toma automática de notas. Antes de confirmar una llamada, quien agrega el enlace deberá confirmar que es único, que hay sala de espera o contraseña y que la grabación está desactivada. La app no puede verificar los ajustes en el proveedor.
- Una llamada se iniciará mediante propuesta programada después de la conexión mutua; la otra persona deberá aceptarla en un plazo de 24 horas. Si no responde, la propuesta vencerá y la conexión seguirá abierta para proponer otra llamada o un encuentro.
- Rechazar una propuesta de llamada no termina la conexión; las personas pueden proponer otra llamada o un encuentro presencial.
- Cualquiera de las dos personas podrá cancelar una llamada confirmada; la otra recibirá un aviso. La app ocultará el enlace para ambas y pedirá a quien lo creó que lo revoque manualmente en el proveedor; la app no lo puede revocar por sí misma.
- Un cambio de fecha u hora de una llamada confirmada quedará pendiente y solo entrará en vigor cuando la otra persona lo acepte, quien creó el enlace anterior añada un enlace nuevo y confirme que revocó el anterior en el proveedor. Si no responde en 24 horas, se mantiene el horario original. La app reemplazará el enlace visible cuando se complete el cambio.
- La app enviará recordatorios por correo y mostrará avisos dentro de la app, a ambas personas, 24 horas y 1 hora antes de cada encuentro o llamada confirmados, usando la zona horaria del lugar o ciudad de la cita. El correo será genérico; los detalles solo estarán disponibles al entrar en la app.
- Los correos automáticos usarán un buzón dedicado del dominio principal, propuesto como `notificaciones@revelco.com.co`; no se habilitará un buzón separado en el subdominio de la app. La cuenta deberá crearse en Plesk antes de configurar el envío.
- Si falla temporalmente la entrega de un correo de recordatorio, la app hará hasta 2 reintentos adicionales, a los 15 y 60 minutos; no reintentará errores permanentes como una dirección inexistente. El aviso dentro de la app se conservará.
- Cada persona podrá desactivar los recordatorios por correo; los avisos dentro de la app permanecerán activos.
- El lugar propuesto deberá ser público; no se permitirán domicilios privados como lugar de encuentro.
- Cualquiera de las dos personas podrá cancelar un encuentro confirmado sin aprobación de la otra; la otra persona recibirá un aviso.
- Un cambio de fecha, hora o lugar quedará pendiente y solo entrará en vigor cuando la otra persona lo acepte.
- Una solicitud de cambio sin respuesta expirará en 24 horas; mientras tanto, se mantiene el plan confirmado original.
- Se podrá bloquear a otra persona para ocultar perfiles y evitar nuevas propuestas entre ambas; denunciar no la bloqueará automáticamente y la app ofrecerá el bloqueo como acción separada y opcional. Las denuncias ofrecerán las categorías acoso/amenazas, suplantación, menor de edad, spam, conducta en un encuentro y otro; permitirán una descripción breve opcional, sin adjuntos. Tendrán revisión humana con objetivo de 48 horas y acceso restringido a moderadores autorizados; no se revelará quién denunció a la persona reportada y no habrá suspensión automática por el solo reporte. Quien denuncia recibirá confirmación de recepción y aviso al cerrarse la revisión, sin conocer medidas tomadas ni datos de terceros. Si se supera el objetivo de 48 horas, recibirá un aviso de que sigue en revisión y otro al cerrarse, sin detalles.
- Tras revisar un caso, moderación podrá emitir advertencia, suspensión temporal o cierre de cuenta de forma proporcional; la persona afectada podrá apelar dentro de los 7 días siguientes a la notificación. Las cuentas suspendidas o cerradas por moderación conservarán acceso limitado a la notificación y al formulario de apelación, sin acceso al resto de la app. Otro moderador revisará la apelación con objetivo de resolverla dentro de los 7 días desde su presentación. La suspensión permanecerá activa durante la revisión; la decisión del segundo moderador será final dentro del proceso de apelación de la app. Si se revierte una suspensión o cierre, el acceso se restablecerá de inmediato y se notificará a la persona afectada.
- Al cerrar una cuenta, se borrarán o anonimizarán sus datos; solo se conservarán datos estrictamente necesarios por seguridad u obligación aplicable, sujeto a revisión jurídica y a una política de retención definida. Si existe una denuncia o apelación activa, el perfil se oculta de inmediato y el caso puede continuar con los datos imprescindibles bajo acceso restringido.
- Si una persona cierra su cuenta, su vínculo identificable con encuentros pasados se eliminará; la otra persona podrá conservar únicamente una marca neutra de que hubo un encuentro, sin identidad, ciudad, fecha exacta ni respuestas privadas.
- Después del encuentro o llamada, cada persona tendrá 7 días desde la fecha programada para marcar en privado si ocurrió y si repetiría; podrá corregir su respuesta hasta el cierre y recibirá un aviso dentro de la app 24 horas antes si aún no respondió. Después se cerrará el registro. No habrá puntuación pública en el MVP.
- Solo se sugerirá un reencuentro si ambas personas indicaron en privado que quieren repetir; las respuestas individuales no se revelarán.

La coordinación dentro de la app no implica geolocalización continua: la ubicación exacta del usuario no se recopilará para descubrir perfiles. El lugar del encuentro lo propondrán las personas participantes.

## Objetivo
Permitir a adultos registrarse rápidamente, indicar disponibilidad, encontrar a otra persona para conversar, elegir entre un encuentro presencial o una llamada opcional de audio/video y registrar la experiencia de forma privada. Comunidades e invitaciones quedan fuera del MVP y se evaluarán para una versión posterior.

## Alcance funcional propuesto

### A. Cuenta y registro
- Antes de crear la cuenta, comprobar elegibilidad 18+; solicitar correo, contraseña y nombre de perfil. La ciudad, intereses y foto se completan después conforme a las reglas del perfil.
- Verificar correo electrónico.
- Iniciar/cerrar sesión y recuperar acceso de forma segura.
- Elegir nombre de perfil, normalizado con espacios; puede repetirse.
- Fotografía validada o avatar.
- Seleccionar intereses básicos.
- Aceptar condiciones y política de privacidad.
- Diseño mobile-first y formulario breve.

### B. Perfil y disponibilidad
- Identificador interno inmutable.
- Nombre de perfil (puede repetirse), foto/avatar, intereses, ciudad/zona, preferencias y estado.
- Estados: Disponible, En pausa, Inactivo.
- Estar registrado no implica estar disponible.

### C. Conexión
- «YO ELIJO»: propuestas limitadas; aceptar o rechazar.
- «SORPRÉNDEME»: selección mediante reglas mantenibles basadas en intereses, preferencias, disponibilidad, ciudad/zona, historial y preferencias privadas.
- Aceptación mutua obligatoria antes de confirmar encuentro.
- Estados: pendiente, aceptada, rechazada, expirada, cancelada y confirmada.
- Evitar propuestas simultáneas incompatibles y conexiones con usuarios bloqueados.
- No revelar motivos privados de rechazo.

### D. Coordinación e historial
- Acordar modalidad. Para encuentro presencial, acordar fecha/hora y lugar público; para llamada, acordar fecha/hora.
- Confirmar o cancelar.
- Tras el encuentro o llamada, cada parte puede indicar en privado, dentro de los 7 días desde la fecha programada, si ocurrió y si desea repetir; puede corregir la respuesta hasta el cierre. Si no ha respondido, recibe un aviso dentro de la app 24 horas antes del cierre. Después se cierra el registro. Solo habrá sugerencia de reencuentro si ambas respuestas son afirmativas; no habrá puntuaciones públicas ni se revelará la respuesta individual.
- Historial personal y favoritos privados.
- Favorito no implica emparejamiento automático: se exige disponibilidad y consentimiento mutuo.

### E. Comunidades — fuera del MVP
- Crear comunidad, nombre, descripción y administrador.
- Invitar mediante enlace, unirse y salir voluntariamente.
- Control básico de acceso.
- Mostrar miembros disponibles solo si autorizaron participar.
- Administradores no acceden al historial ni a valoraciones privadas.

### F. Invitaciones — fuera del MVP
- Enlaces y mensajes compartibles por WhatsApp; sin envío masivo ni importación automática de contactos.
- Descubrimiento inicial por ciudad, zona de preferencia y disponibilidad voluntaria.
- Sin rastreo continuo ni exposición de ubicación precisa.

### G. Seguridad y privacidad
- Bloqueo, denuncia, cancelación, control de visibilidad y eliminación de cuenta.
- Sesiones seguras, control de acceso y registros técnicos mínimos.
- Servicio dirigido a adultos; no habilitar participación de menores.

### H. Suscripciones y pagos — propuesta pendiente
- Modelo elegido en conversación, pendiente de aprobación formal del MVP: cuenta básica gratuita y suscripción premium opcional. Beneficio premium propuesto: más sugerencias y filtros de descubrimiento; falta definir cantidades, filtros concretos y límites. Las funciones de seguridad (bloqueo y denuncia), privacidad y controles de cuenta serán gratuitas para todas las cuentas.
- Antes del cobro se mostrarán el plan, precio, moneda, periodicidad, renovación automática y forma de cancelar; registrar la versión de condiciones aceptada y fecha/hora del consentimiento.
- El cobro se hará mediante checkout alojado por una pasarela. La app no recogerá ni almacenará número de tarjeta, CVV ni credenciales financieras.
- El acceso de pago solo cambiará tras verificar en el servidor el estado con la pasarela o recibir un webhook autenticado; el regreso del navegador no prueba el pago.
- Mantener historial por ciclo: cuenta, versión de plan, importe/moneda, estado, fechas, IDs externos de suscripción/pago, reembolso o disputa y referencia de documento tributario cuando aplique.
- Mantener localmente el estado de suscripción y la fecha hasta la que el servicio está cubierto. Definir reglas para pagos fallidos, cancelaciones, reembolsos y disputas.
- Los comprobantes de la pasarela y los documentos tributarios no se tratarán como equivalentes. Validar facturación e impuestos con contador/asesoría jurídica en Colombia.
- Mercado Pago Suscripciones y Wompi son candidatos a evaluar; no se han elegido ni se crearán cuentas de comercio o cobros reales en esta fase.

## Navegación principal
La pantalla principal del MVP facilita **CONOCER A ALGUIEN**, muestra el estado de disponibilidad y evita directorios públicos de usuarios. Comunidades e invitaciones no aparecerán como funciones activas en esta versión.

## Fuera de alcance de la primera versión
- Llamadas grupales o transmisiones en vivo.
- IA avanzada o análisis de conversaciones.
- Grabación de audio/video.
- Geolocalización continua.
- Clasificaciones públicas de usuarios.
- Publicidad personalizada basada en perfiles.
- Marketplace, pagos entre usuarios y monetización compleja. El modelo de planes de suscripción requiere definición y aprobación.
- Eventos grupales sofisticados.
- Envío masivo de mensajes.

## Criterios de aceptación generales
- Las acciones sensibles se validan en el servidor.
- No se confirma una conexión sin aceptación mutua.
- Datos privados no se muestran a otros usuarios ni administradores comunitarios sin autorización.
- La aplicación funciona en móvil y escritorio.
- Los flujos críticos tienen pruebas reproducibles.
- No se despliega públicamente hasta superar controles de seguridad y autorización.

## Decisiones pendientes antes de congelar
1. Convertir a diagramas y estados formales los flujos ya acordados: propuestas iniciales con vencimiento de 24 horas y conexión abierta; cambios sujetos a aceptación, con vencimiento de 24 horas y conservación del plan original; cancelación unilateral de encuentros confirmados con aviso.
2. Convertir a estados y flujo operativo las reglas de denuncias, bloqueos, moderación y apelaciones ya acordadas; validar el procedimiento antes del lanzamiento.
3. Documentar y comprobar operativamente los ajustes recomendados de Zoom para el piloto y las instrucciones para Meet/Teams. La app solicitará confirmaciones, pero no puede verificar los ajustes en esos proveedores.
4. Validar y configurar el SMTP autenticado del hosting: la ficha Mail Client Setup muestra `revelco.com.co`, puerto 465 y autenticación requerida. La lista Mail Settings muestra correo activo en el dominio principal, pero no configurado en otros subdominios; confirmar con el hosting si el relay puede usarse desde PHP del subdominio nuevo y si requiere activación. Confirmar modo TLS, cuotas, entregabilidad y SPF/DKIM/DMARC; el almacenamiento ilimitado del buzón no confirma envíos ilimitados. Recurrir a un proveedor externo si el SMTP del hosting no cumple los requisitos. Ya se acordaron hasta dos reintentos adicionales ante fallos temporales, a los 15 y 60 minutos, ninguno ante fallos permanentes, y la posibilidad de desactivar el correo sin apagar los avisos dentro de la app.
5. Definir el inventario de datos sujetos a borrado/anonimización y los plazos de retención de datos mínimos de seguridad, con revisión jurídica. El perfil se oculta de inmediato y el trámite se completa en hasta 30 días, salvo datos imprescindibles de casos activos bajo acceso restringido. El historial ajeno conserva solo una marca neutra del encuentro.
6. Crear en Plesk el buzón dedicado `notificaciones@revelco.com.co` y confirmar que el SMTP puede cubrir recordatorios, verificación y recuperación de cuenta, respetando límites y protección contra abuso. Mantener las credenciales fuera del repositorio.
7. Reglas de acceso, invitaciones y moderación de comunidades antes de incorporarlas en una versión posterior.
8. Incluir atribución visible de GeoNames y documentar la rutina mensual para revisar y validar actualizaciones antes de aplicarlas. El cambio de ciudad aplica de inmediato a nuevas coincidencias y no altera planes confirmados. El descubrimiento no usa geolocalización precisa.
9. Revisión jurídica y de privacidad del flujo de mayoría de edad y del tratamiento de datos asociado.
10. Aprobación formal de la versión MVP-SPEC-1.0.
11. Definir cantidad de sugerencias y filtros premium concretos, precio, periodicidad, prueba, renovación/cancelación, pagos fallidos y reembolsos. El modelo freemium y la propuesta de más sugerencias y filtros están elegidos en conversación, pero requieren aprobación formal. Mantener gratuitas las funciones de seguridad, privacidad y controles de cuenta.
12. Evaluar pasarela y cuenta de comercio, checkout alojado, webhooks autenticados, conciliación y facturación. Confirmar requisitos contables/jurídicos en Colombia antes de cobrar.
