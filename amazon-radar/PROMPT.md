# Prompt del proyecto · Radar de oportunidades de productos virales en Amazon

Prompt original del usuario (19-dic-2026), con la sección «Skills de diseño y herramientas» agregada a pedido del usuario.

Actúa como investigador de producto, arquitecto de software y desarrollador full stack senior. Diseña e implementa desde cero una aplicación web cuyo objetivo es ayudar a creadores a identificar productos populares de Amazon, elegir cuáles recomendar, preparar publicaciones para su perfil y, cuando tengan un enlace de afiliado válido, dirigir compradores a Amazon para recibir comisiones.

## Objetivo

Crear un radar práctico donde una persona pueda:

1. Consultar productos que estén teniendo buen desempeño en Amazon.
2. Revisar los datos disponibles para cada producto y entender su fuente y fecha.
3. Guardar, organizar y comparar productos.
4. Preparar contenido sobre los productos: texto, imágenes, video, canal y fecha de publicación.
5. Mantener un perfil público con sus recomendaciones.
6. Añadir enlaces de afiliado legítimos cuando tenga autorización e identificador para el mercado correspondiente.

El usuario desea que el desarrollo se apoye en alternativas gratuitas. No presupongas que debe contratar servicios, comprar créditos ni esperar una aprobación para avanzar con el resto de la aplicación.

## Empezar desde cero

Antes de diseñar o programar:

- Investiga el problema y las alternativas disponibles actualmente.
- Inspecciona el repositorio y el hosting solo para conocer el entorno técnico y proteger archivos o proyectos ajenos a este trabajo.
- No consideres vinculantes las decisiones, pantallas, datos de ejemplo, arquitectura, nombres de proveedores, código o propuestas creadas anteriormente.
- No presupongas que se usará Node.js, PHP, MySQL, una API concreta, una categoría determinada, Amazon.com ni un proveedor externo.
- Compara las opciones antes de elegir la arquitectura y explica brevemente por qué seleccionaste cada una.
- Si encuentras una implementación previa, úsala únicamente como información técnica del entorno. No la tomes como definición del producto ni la mantengas por inercia.
- No elimines ni modifiques otros proyectos o sitios del servidor.

## Investigación de fuentes de datos

Investiga de forma independiente cómo obtener información útil sobre productos de Amazon con coste cero para el usuario. Considera opciones oficiales, páginas públicas, datos exportables, fuentes abiertas y otros métodos legítimos que encuentres.

Para cada alternativa, determina:

- Qué campos entrega: nombre, ASIN, categoría, puesto, precio, imagen, valoración, reseñas, ventas u otros.
- Si es una fuente oficial o externa.
- Si es automatizable y si sus condiciones permiten ese uso.
- Si tiene límites, cuotas, expiración, tarjeta obligatoria, costos posteriores o requisitos de cuenta.
- Qué mercados de Amazon cubre.
- Qué campos son datos observados, estimaciones o simplemente no están disponibles.

No elijas un proveedor por haber sido mencionado antes. No dependas de un servicio que solo tenga una prueba temporal, que cobre después, que use créditos pagos o que solicite una tarjeta para que el radar funcione.

No eludas CAPTCHA, login, controles antibot, cuotas, restricciones técnicas ni condiciones de uso. No automatices la extracción de páginas si sus términos no la autorizan. No presentes scraping como una integración oficial.

Si no existe una vía automatizada que sea gratuita y permitida, no detengas el proyecto: elige la mejor alternativa gratuita de uso humano —por ejemplo, una importación por CSV, pegado de texto, URL o ASIN— y haz que guardar y organizar los productos dentro del radar sea rápido y útil. Explica claramente qué parte es manual y por qué.

## Calidad e integridad de los datos

- Nunca inventes unidades vendidas, ventas mensuales, búsquedas, márgenes, comisiones, precios ni calificaciones.
- Distingue entre ranking, ventas estimadas y ventas reales.
- Si solo hay una posición de ranking, muéstrala como posición relativa; no la conviertas en unidades vendidas.
- Registra fuente, mercado, categoría, tipo de ranking y fecha de consulta/importación.
- Indica cuándo un campo no está disponible.
- Separa en la interfaz los datos de demostración de los datos reales.
- Si se usa una muestra para desarrollo, identifícala siempre como “demo” y no la mezcles con resultados reales.
- Conserva el historial de cambios de posición solo cuando existan capturas reales fechadas que permitan calcularlo.

## Funcionalidades que debe evaluar y diseñar

### Radar

- Selección de marketplace y categoría.
- Filtros por fuente, posición, valoración y otros campos que realmente existan.
- Búsqueda por palabra clave, producto o ASIN si la fuente elegida lo permite.
- Tarjetas de producto con los datos disponibles y su procedencia.
- Guardado y eliminación de productos sin salir del radar.
- Comparación de productos guardados.
- Indicadores de carga, ausencia de resultados, datos incompletos y errores de fuente.
- Acceso a la ficha pública del producto cuando exista una URL fiable.

### Importación gratuita

Si la investigación concluye que hace falta un método manual o semimanual, diseña una importación clara y rápida. Evalúa:

- Pegado de URL de Amazon y extracción local del ASIN desde esa URL, sin rastrear la página.
- Alta manual de los campos disponibles.
- Importación CSV con plantilla descargable.
- Pegado de filas desde una hoja de cálculo.
- Validación y vista previa antes de guardar.
- Detección de duplicados por marketplace y ASIN.
- Edición de campos y registro de la fuente y fecha.

No limites la investigación a estas alternativas; elige la mejor opción gratuita que sea viable y permitida.

### Perfil y publicaciones

- Perfil de usuario con nombre, descripción e imagen.
- Biblioteca de productos guardados.
- Borradores de publicaciones asociados a productos.
- Campos para texto, imágenes, video, canal, fecha y estado.
- Estados como borrador, listo para revisar y publicado.
- Página pública de recomendaciones si encaja con la investigación del producto.
- No publiques automáticamente en Amazon ni en redes sociales sin integraciones válidas y autorización del usuario.

### Afiliación

- Investiga por separado qué se necesita para que una recomendación genere comisión.
- El desarrollo de perfiles y borradores no debe esperar a que el usuario tenga una cuenta de afiliado.
- No simules comisiones ni generes Partner Tags falsos.
- Cuando exista un identificador válido del usuario para el mercado, permite configurar enlaces de afiliado sin alterar parámetros de atribución exigidos por el programa.
- Si todavía no hay afiliación configurada, presenta el estado como pendiente y permite seguir preparando contenido.

## Infraestructura y Plesk

Inspecciona el servidor y la configuración real de Plesk antes de elegir tecnología:

- Comprueba los runtimes y versiones disponibles, acceso a base de datos, dominios/subdominios, almacenamiento, SSL y límites de recursos.
- Selecciona la arquitectura que mejor se adapte al entorno y documenta las razones.
- No asumas que Node.js, PHP, MariaDB/MySQL u otro componente están habilitados hasta verificarlo.
- Si el hosting no admite una parte de la arquitectura elegida, adapta la solución a lo que sí esté disponible sin exigir servicios pagos.
- Mantén las credenciales y secretos en variables de entorno o en el mecanismo seguro que ofrezca Plesk; nunca en el frontend ni en el repositorio.
- Antes de desplegar, crea respaldos de los archivos y la base de datos que se vayan a modificar.
- No reemplaces otros sitios ni carpetas del servidor.
- Documenta instalación, configuración, despliegue, verificación y reversión en Plesk.

## Seguridad y calidad

- Protege las contraseñas mediante hash seguro.
- Valida permisos para que cada usuario solo gestione su perfil, productos y publicaciones.
- Valida y limita los archivos que se puedan subir.
- Evita inyección SQL, XSS, CSRF y exposición de datos privados.
- Añade manejo legible de errores y registros que no incluyan claves ni contraseñas.
- Haz que la interfaz sea usable en móvil y escritorio.
- Usa etiquetas claras para distinguir datos, estimaciones, datos incompletos y contenido de demostración.

## Forma de trabajo

1. Inspecciona el entorno y resume los hechos comprobados.
2. Investiga y compara las fuentes gratuitas y sus condiciones.
3. Presenta la arquitectura elegida y sus límites.
4. Implementa el flujo principal sin esperar credenciales que no sean necesarias para desarrollarlo.
5. Integra una fuente automatizada solo si confirmas que es gratuita, permitida y estable; si no, implementa la alternativa gratuita de importación.
6. Despliega en un entorno seguro de Plesk sin tocar otros proyectos.
7. Verifica los recorridos principales con datos identificados correctamente.
8. No declares una integración real hasta que hayas comprobado que devuelve datos reales de la fuente.

No inventes resultados para que el radar parezca completo. No detengas todo el desarrollo por una limitación de datos: entrega la mejor experiencia gratuita y transparente que sea viable.

## Entregables

- Aplicación funcional desplegable en el Plesk disponible.
- Radar, perfiles, productos guardados y preparación de publicaciones.
- Método gratuito para introducir productos, elegido después de investigar las opciones.
- Plantilla CSV si forma parte de la solución.
- Esquema y migraciones de base de datos, si se necesitan.
- Guía de configuración y despliegue en Plesk.
- Guía de uso para encontrar, revisar, guardar y preparar recomendaciones.
- Resumen de las fuentes investigadas, costos, condiciones, campos disponibles y límites.
- Lista de funciones verificadas y pasos para probarlas.
- Resumen final de archivos modificados, decisiones técnicas y cualquier limitación real.
## Skills de diseño y herramientas

Usa las skills de diseño y las herramientas instaladas en este entorno (`.claude/skills/`) en lugar de diseñar a ojo:

- **`impeccable`**: para diseñar la interfaz desde cero (elegir el mundo visual, ficha de dirección en `.impeccable/surfaces/amazon-radar.md`), revisar con su detector (`impeccable detect`), tomar capturas (`impeccable shot` / `first-viewport`) y cerrar con la revisión final y el `DESIGN.md` del proyecto.
- **`mobile-native`**: que la app se sienta bien en el celular (teclado, zoom de campos, zonas seguras, toques).
- **`break-ui`**: probar las tarjetas y tablas con datos extremos (títulos larguísimos, campos vacíos, cifras enormes).
- **`emil-design-eng`** y **`animate`**: estados de botones, transiciones cortas y con propósito.
- **`dataviz`**: si se muestran gráficas del historial de puestos.
- **`ig-caption`**, **`ig-reel`**, **`ig-carousel`** y **`ig-human`**: como apoyo para redactar los textos de las publicaciones que se preparan en el radar (siempre los revisa y publica el usuario).
- Herramientas: PHP y Playwright (Chromium) para pruebas y capturas de computador y celular, `WebSearch` para investigar fuentes, y los hooks del repositorio (`bloquear-secretos.py`, revisión del zip) antes de subir o entregar.

Antes de entregar un cambio visual, muestra capturas de computador y celular.
