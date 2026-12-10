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
7. **Piloto con Informa** (datos y API de empresas para complementar `empresas_perfil`): en curso desde el 10-dic-2026.
8. Limpieza: en el servidor hay copias viejas que se pueden abrir desde internet (`indexbck.php`, `indexbckp1.php`, `indexbcp1.php`, `suppliersbckp.php`, `suppliers.php_v3_bckp`, `api/bckp/`, `api/bmc_fulbck.php`, `api/company_profilebcp.php`, `api/Radar_API_v1.zip`). Conviene borrarlas.
9. Traer `radar-robots` (sin `config.php`).

## Forma de trabajar (proyecto nuevo, ver «Para proyectos nuevos» en el `CLAUDE.md` raíz)
- Empezar simple: un solo agente, pocas herramientas.
- Entrega en orden fijo: armar el zip → revisar rutas → capturas de computador y celular → guardar en `entregas/`. Si un paso falla, se detiene.
- Lista fija de pruebas: la portada carga; la lista de oportunidades se ve; la ficha de empresa abre y guarda; las páginas de administración piden clave; se ve bien en celular.
