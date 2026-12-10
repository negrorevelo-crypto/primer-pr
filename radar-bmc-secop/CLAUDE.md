# Radar BMC–SECOP · ficha del proyecto

**Qué es:** herramienta privada que reúne oportunidades de contratación pública (SECOP) para BMC. **Iniciativa de Alejandro Acuña** (crédito aprobado el 7-dic-2026; va en el sitio y en todo lo que se publique sobre el Radar).
**Dirección:** https://radar.revelco.com.co (publicado) · **Plesk:** Document root `radar.revelco.com.co\public`.
**Carpeta creada:** 10-dic-2026. El código publicado todavía **no** está aquí: hay que traerlo (zip descargado de Plesk) antes de cambiar nada.

## Reglas
- Es **privado**: en Revelco Digital e Instagram se muestra sin enlace.
- Lo publicado hoy usa azul marino `#10233f`, azul `#1769aa` y cian `#1aa6a6` (tomado del sitio en vivo el 10-dic-2026).
- Zips de entrega en `entregas/radar-*.zip`, con todo bajo `public/`. El hook `.claude/hooks/revisar-zip.py` lo revisa.
- Secretos (`config/*-secrets.php`, `config/config.php`, `.env`) nunca a Git. El hook `.claude/hooks/bloquear-secretos.py` frena el `git commit` si alguno está en el área de preparación.

## Forma de trabajar (proyecto nuevo, ver «Para proyectos nuevos» en el `CLAUDE.md` raíz)
- Empezar simple: un solo agente, pocas herramientas.
- Entrega en orden fijo: armar el zip → revisar rutas → capturas de computador y celular → guardar en `entregas/`. Si un paso falla, se detiene.
- Lista fija de pruebas (completar cuando llegue el código): carga la portada, la lista de oportunidades se ve, el acceso de administración pide clave, se ve bien en celular.

## Pendientes
- Traer el código publicado (zip de Plesk) o definir si se reconstruye.
