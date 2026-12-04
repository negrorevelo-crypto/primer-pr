# 06. Seguridad y privacidad

## Marco de trabajo
El producto debe diseñarse considerando la legislación colombiana aplicable en protección de datos, incluida la Ley 1581 de 2012 y sus normas reglamentarias. Este documento no sustituye revisión jurídica.

## Principios de datos
- Minimización y finalidad explícita.
- Aviso de privacidad comprensible.
- Consentimientos separados cuando corresponda.
- Acceso, corrección y solicitud de eliminación.
- Plazos de conservación definidos.
- Control de acceso administrativo y auditoría mínima.
- No vender datos personales.
- No usar conversaciones para publicidad.
- No grabar ni analizar audio/video.
- No exponer favoritos, retroalimentación ni ubicación precisa.
- No compartir datos con terceros sin finalidad y base de tratamiento adecuadas.

## Amenazas a evaluar
- Apropiación de cuentas y abuso de recuperación.
- Enumeración de correos/nombres.
- Suplantación o carga de archivos peligrosos.
- Acceso horizontal a perfiles, fotos, encuentros y comunidades.
- SQL injection, XSS, CSRF y manipulación de identificadores.
- Spam, invitaciones abusivas y propuestas repetidas.
- Acoso, denuncias falsas y represalias.
- Exposición accidental por logs, backups o configuración.
- Acceso indebido por administradores.

## Medidas mínimas
- HTTPS.
- Contraseñas con algoritmo de hash adecuado.
- Tokens aleatorios, de un solo uso y con expiración.
- Sesiones seguras.
- Consultas preparadas y escape de salida.
- Validación de cada autorización en servidor.
- Rate limiting en autenticación, invitaciones y denuncias.
- Validación de MIME y contenido de imágenes, límite de tamaño y almacenamiento no ejecutable.
- Copias de seguridad protegidas y prueba de restauración.
- Separación de entornos y credenciales.
- Pruebas de autorización por objeto y de acceso entre usuarios.

## Riesgos residuales
Hasta que exista implementación y se ejecuten pruebas, no puede afirmarse que el producto sea seguro. Se requiere definir retención, gestión de denuncias, respuesta a incidentes, derechos de titulares y procesos administrativos.
