# Radar BMC–SECOP · ficha del proyecto

**Qué es:** herramienta privada para detectar oportunidades de negocio de la Bolsa Mercantil de Colombia (BMC) y relacionarlas con proveedores y antecedentes de SECOP II: encontrar una oportunidad, identificar empresas relacionadas y revisar su historial antes de decidir. **Iniciativa de Alejandro Acuña** (crédito aprobado el 7-dic-2026; va en el sitio y en todo lo que se publique sobre el Radar).
**Dirección:** https://radar.revelco.com.co (publicado, privado: nunca se enlaza desde Revelco Digital ni Instagram).
**Ciclo BMC que sigue:** Estudios de la Entidad → Manifestación de Interés → Selección → Observaciones → Convocatoria → Rueda de Negociación → Seguimiento.

## Dónde vive en el servidor (Plesk, Windows/IIS)
- `revelco.com.co\radar.revelco.com.co\` = **carpeta pública** (Document root). En el repo es `radar-bmc-secop/public/`.
- `revelco.com.co\radar-robots\` = carpeta **privada**, al lado: `config.php` (claves de MySQL, `radar.api_key`, `secop.app_token`, contraseñas de administración), `db.php` (función `db($cfg)`), los robots (`robot_bmc_complementario_pasos.php`, `bmc_lib.php`…). **Todavía no está en el repo** (10-dic-2026): pedirla sin `config.php`.
- **Zips de entrega:** `entregas/radar-*.zip` con `index.php`, `api/…` en su raíz (NO bajo `public/`, a diferencia de la regla general) y nunca `config.php` ni `db.php`. El hook `.claude/hooks/revisar-zip.py` lo revisa.

## Técnica (código traído de Plesk el 10-dic-2026)
- PHP + MySQL (PDO). Cada archivo de `api/` carga `../../radar-robots/config.php` (vía `api/common.php` o por su cuenta).
- `index.php`: el Radar (lista de oportunidades BMC, filtros, ficha de empresa). Llama a `api_proxy.php`, que agrega la clave de la API del lado del servidor (el navegador nunca la ve) y solo deja pasar `bmc_full`, `suppliers` y `company_profile`.
- `api/bmc_full.php`: oportunidades con etapas, documentos, lotes y negociaciones (`bmc_proceso`, `bmc_etapas`, `bmc_documentos`, `bmc_lotes`, `bmc_negociaciones`).
- `api/suppliers.php`: busca en SECOP II (datos abiertos, conjunto `p6dx-8zbt`) procesos con proveedor adjudicado y agrupa empresas.
- `api/company_profile.php`: ficha de empresa por NIT en `empresas_perfil`; GET consulta y completa campos vacíos desde SECOP II «Proveedores Registrados»; POST guarda cambios. **Aquí es donde se conectaría una fuente externa de datos de empresas** (piloto Informa).
- `categorias.php` + `api/categorias_admin.php` (tabla `radar_categorias`) y `admin_unspsc.php` (`unspsc_catalog`, `unspsc_exclusiones`): administración con contraseña de `config.php`.
- `suppliers.php` (raíz): versión de la búsqueda de proveedores para el navegador.
- Robot complementario (en `radar-robots`, no en el repo): procesa un paso por ejecución, tarea de Plesk cada minuto, bloqueo MySQL, cola en `bmc_complementario_control`. Corrección de colaciones: `BINARY p.consecutivo = BINARY c.consecutivo`.
- Colores del sitio: azul marino `#10233f`, azul `#1769aa`, cian `#1aa6a6`.

## Navegación nueva de `index.php` (30-dic-2026, zip `entregas/radar-navegacion.zip`, falta subirlo)
- Menú de pestañas fijo en el encabezado: Oportunidades · Piloto Informa · Tablero Informa · Configurar intereses. Los dos enlaces a la BMC quedaron como enlaces pequeños («Sitios de la BMC»).
- Lista más compacta: producto, entidad, etapa (etiqueta oscura), interés (color), presupuesto, N.º y apertura.
- Panel derecho **fijo a la vista** mientras se recorre la lista. Arriba: resumen y **línea de las 7 etapas** con la etapa actual resaltada. Debajo, pestañas: **Negociación** (cronología, seguimiento y lotes; abre primero), **Documentos (n)** (documentos clave + todos agrupados por etapa, del más reciente), **Empresas SECOP II (n)** (con filtro por nombre o NIT y de a 50) y **Clasificación**.
- Al abrir una empresa y volver, se conserva el filtro. Las consultas se guardan mientras la página está abierta («Actualizar» las borra).
- Celular: al tocar una oportunidad baja al panel; botón «Volver a la lista»; la línea de etapas solo muestra el nombre de la actual.
- 30-dic-2026, arreglo: la ventana derecha cortaba la lista de empresas sin barra para bajar. Ahora, en computador, las dos columnas miden justo el alto visible de la pantalla (`fitLayout()`) y cada una baja con su propia barra.
- Probado con datos reales copiados del servidor (consecutivo 572): sin errores en la consola, computador y celular (iPhone 13) sin desbordes. No se probó guardar la ficha de empresa (no se cambió esa parte).

## Guion de entrega (30-dic-2026)
Recorrido de unos 40 minutos para entregar el Radar a Alejandro Acuña, en Claude Docs: «Radar BMC–SECOP · Guion del recorrido de entrega», https://claude.ai/artifact/7Ptm9LNoiEFrm4FaNDPgUR. Preparación, mapa, 5 partes (oportunidades, ficha, empresas SECOP II, Informa, administración), cierre con lo que viene y lista de chequeo. Ejemplo: oportunidad **564** (Servicio de vigilancia, ICBF, ~$20.031 millones): tiene las 7 etapas, 26 documentos, 5 lotes y 5 operaciones en seguimiento. Se cambió de la 572 el 30-dic-2026 porque la 572 se quedó en Rueda de Selección en el Radar aunque la BMC ya la muestra en Convocatoria (ver hallazgo del pendiente 9).
- **Modo presentación** `recorrido.js` (30-dic-2026, zip `entregas/radar-recorrido.zip`, que también trae la navegación nueva): se enciende con `?recorrido=1` (o `?recorrido=inicio` para empezar de cero). 47 pasos en 6 partes que siguen el guion; en cada paso una ventanita dice qué decir, resalta la zona y hace la acción (buscar, filtrar, abrir la 564, cambiar de pestaña, abrir empresas, tablero, categorías, UNSPSC). Anterior / Pausar-Seguir solo / Siguiente / minimizar / salir; teclas ← → espacio M; reloj de ensayo contra 40 min; recuerda el paso al cambiar de página (`localStorage`). Nunca guarda datos ni pide informes a Informa: «Consultar en Informa» y las claves de administración los hace el presentador y el recorrido espera. Sin el parámetro, el archivo no hace nada. Se carga con `<script src="recorrido.js" defer>` en `index.php`, `piloto-informa.php`, `tablero-informa.php`, `categorias.php` y `admin_unspsc.php`. Probado de punta a punta con datos copiados y el sandbox de Informa (sin errores); `admin_unspsc.php` no se pudo probar aquí porque necesita la base de datos.

## Secretos (nunca a Git)
Todo lo de `radar-robots/config.php` y `db.php`. Si se trae esa carpeta, va a `radar-bmc-secop/radar-robots/` **sin** `config.php` (dejar un `config.example.php` con valores falsos). El hook `.claude/hooks/bloquear-secretos.py` frena el `git commit` si hay un `config.php`, `*-secrets.php` o `.env` preparado.

## Estado (traspaso técnico, 10-dic-2026)
- Última evidencia de operación: 12-nov-2026. Funcionaban: búsqueda de oportunidades BMC, antecedentes SECOP II y captura/actualización de procesos en MySQL. Se reportó resuelta la persistencia del NIT del proveedor al recargar.
- Cola del robot: consecutivos 573–575 completaron etapas y documentos; el 572 llegó a `rueda_seleccion` con 8 documentos.

## Pendientes
1. Revalidar producción: tarea de Plesk y cola, en especial el consecutivo 572.
2. Vigilancia incremental: volver a consultar procesos completados para detectar documentos nuevos, adendas y cambios de estado; historial sin duplicados y alertas.
3. Orden: fecha de apertura BMC descendente; documentos por fecha de publicación y agrupados por etapa.
4. Homologar categorías BMC al catálogo del Radar: automático solo lo claro, lo dudoso a revisión.
5. Análisis documental: necesidades, cantidades, presupuesto, fechas y empresas desde estudios y anexos, citando archivo y página. No afirmar que una empresa participó si el documento no lo demuestra.
6. Validar el piloto completo: de la búsqueda de una oportunidad a la revisión y guardado del perfil del proveedor.
7. **Piloto con Informa** (datos y API de empresas para complementar `empresas_perfil`): conexión construida el 10-dic-2026 (ver «Piloto Informa» abajo). Probado de punta a punta el 10-dic-2026 con el usuario sandbox. Falta: el usuario de preproducción de Informa.
8. Limpieza: en el servidor hay copias viejas que se pueden abrir desde internet (`indexbck.php`, `indexbckp1.php`, `indexbcp1.php`, `suppliersbckp.php`, `suppliers.php_v3_bckp`, `api/bckp/`, `api/bmc_fulbck.php`, `api/company_profilebcp.php`, `api/Radar_API_v1.zip`). Conviene borrarlas.
9. `radar-robots`: el 30-dic-2026 llegó `radar-robotsbcp.zip` y quedó en `radar-bmc-secop/radar-robots/` (sin `config.php`, `configbcp.php`, `db.php`, `.txt` de diagnóstico ni el zip UNSPSC; ver `LEEME-REPO.md`). Trae `run_bmc.php`, `run_secop.php` y `lib/`, y el 30-dic-2026 llegó aparte el robot complementario (`robot_bmc_complementario_pasos.php` + `bmc_lib.php`; `bmc_config.php` con las claves no va a Git).
   - Robot complementario, pasos por consecutivo: encabezado (cronología) → docs_estudios → docs_manifestacion → docs_respuesta → rueda_seleccion → docs_rueda_seleccion → rueda_negociacion (convocatoria) → docs_rueda_negociacion → lotes → operaciones (una por ejecución) → siguiente_proceso → `completo`. Una consulta a la BMC por ejecución, bloqueo `GET_LOCK`, errores en `ultimo_error`.
   - **Hallazgo (30-dic-2026):** un proceso marcado `completo` no se vuelve a consultar, y si al pasar todavía no tenía boletín de negociación salta directo a `siguiente_proceso`. Así, un proceso leído en Manifestación o Selección se queda con esa etapa en el Radar aunque la BMC avance. Es el pendiente 2 (vigilancia incremental): falta volver a poner en `pendiente` los procesos que no han llegado a Seguimiento, cada cierto tiempo.
   - Exclusiones UNSPSC (`lib/Interes.php`): el robot sube del producto a la clase, la familia y el segmento; si alguno está excluido y activo para esa fuente (`bmc`, `secop` o `ambas`), marca `de_interes = 0` aunque haya palabras clave. No borra el proceso.

## Piloto Informa (API SEIYA, 10-dic-2026)
- `api/informa.php` (pasa por `api_proxy.php`, endpoint `informa`). Acciones: `estado`, `buscar` (NIT en `nitEmpresa`, con o sin dígito de verificación; nombre en `nombreEmpresa`), `disponibles`, `guardado` y `informe` (solo POST y con confirmación: puede gastar consultas del plan; por ahora solo el abreviado IA-01).
- Los informes se guardan en la tabla `informa_consultas` (se crea sola). En la ficha de empresa aparece el panel «Informa Colombia (piloto)» con el botón «Usar estos datos en los campos vacíos» (no pisa lo que ya está escrito y deja la verificación en «pendiente»).
- Mientras el ambiente no sea `produccion`, se muestra el aviso «Solo para pruebas… No usar para tomar decisiones» (lo exige Informa).
- Configuración en `radar-robots/config.php` (nunca a Git): `'informa' => ['url' => 'https://www.informacolombia.com/seiya', 'user' => '…', 'password' => '…', 'ambiente' => 'demo']` (demo | preproduccion | produccion).
- URLs: pruebas y preproducción `https://www.informacolombia.com/seiya`; producción `https://www.informacolombia.com/apiseiya`. Estado del servicio: GET `/health/status`.
- Instructivo `IN-PS-980` v2.1 (16-jun-2026, llegó completo el 10-dic-2026): el usuario sandbox `UI_SEIYA_TEST_001` solo ve 5 empresas fijas: Ecopetrol (ICI 1700019257800000, NIT 8999990681), Alpina (1700010714900000, 8600259002), Informa Colombia (1700012976500000, 8300209150), Éxito (1700041862000000, 8909006089) y Avianca (1700038248100000, 8901005776). Con otras empresas responde 423 (01-04-034). LAFT no aplica a ese usuario. `IU2147` no está activado (401).
- Prueba del 10-dic-2026 con el sandbox: estado, buscador por NIT y por nombre, ficha e informe abreviado de Ecopetrol funcionan; el panel llena la ficha.
- **Página del piloto** `piloto-informa.php` (botón cian «Piloto Informa» en el encabezado del Radar, 10-dic-2026): para mostrarle a Alejandro que la integración es viable. Se elige una de las 5 empresas sandbox y el informe (Abreviado, Comercial o Financiero); muestra la información en secciones (riesgo, identificación, contacto, actividad, capital, estados financieros, indicadores, administradores, relaciones, referencias, procesos judiciales, matrícula, objeto social), el tiempo de respuesta y los datos en JSON. `api/informa_ficha.php` ordena los tres tipos de informe; no muestra cédulas de personas. Probadas las 15 combinaciones: todas responden en menos de 1 s. En el sandbox, Alpina sale como «CEDI ALPINA IBAGUE» e Informa como «INFORMA COLOMBIA PRUEBA FICHA 10» (son datos de prueba de Informa).
- **Tablero comparativo** `tablero-informa.php` (pestaña junto a «Consulta por empresa», 10-dic-2026): las 5 empresas sandbox con el informe financiero IF-01. Cifras clave arriba (empresas, nota promedio, riesgo alto/medio alto, procesos judiciales), barras de nota de riesgo (color = nivel de Informa: bajo/medio bajo/medio alto/alto) e ingresos del último año, semáforo financiero (liquidez, endeudamiento, margen, rentabilidad, procesos, listas, matrícula; cortes generales del Radar, no de Informa) y evolución por empresa (activo/pasivo/patrimonio y utilidad o pérdida). Gráficas en SVG sin librerías, con tooltip y tabla de cifras. API: `informa.php?accion=tablero` usa el informe guardado (< 30 días) y solo consulta lo que falte; `refrescar=1` fuerza la consulta. `informa_metricas()` lleva todo a millones de pesos (Informa reporta unas empresas en miles y otras en millones). Nota de Informa: 0–100, más alto = menos riesgo. **Publicado en el servidor el 17-dic-2026** (zip `radar-tablero-informa.zip`; el usuario confirmó que funciona).
- El Radar no tiene ingreso con clave (10-dic-2026): con usuario de preproducción o producción cualquiera con el enlace podría gastar consultas. Antes de eso, proteger el sitio (Plesk «Directorios protegidos con contraseña» o una pantalla de ingreso).
- El instructivo no dice si cada informe gasta consultas del plan, ni límites diarios, ni si hay que registrar la IP: preguntarlo a Informa.

## Forma de trabajar (proyecto nuevo, ver «Para proyectos nuevos» en el `CLAUDE.md` raíz)
- Empezar simple: un solo agente, pocas herramientas.
- Entrega en orden fijo: armar el zip → revisar rutas → capturas de computador y celular → guardar en `entregas/`. Si un paso falla, se detiene.
- Lista fija de pruebas: la portada carga; la lista de oportunidades se ve; la ficha de empresa abre y guarda; las páginas de administración piden clave; se ve bien en celular.
