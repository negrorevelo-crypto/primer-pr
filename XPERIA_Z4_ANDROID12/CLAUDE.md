# Xperia Z4 a Android 12 · ficha del proyecto

**Qué es:** paquete para actualizar una tableta Sony Xperia Z4 (SGP712 solo Wi-Fi o SGP771 LTE) a Android 12 con LineageOS 19.1 no oficial, con un instalador asistido para Windows (`Instalador_Z4.ps1` y `INICIAR_INSTALADOR.bat`).
**Estado:** instalación probada con éxito en una SGP712 el 30-nov-2026.

## Lo importante
- El procedimiento real está en `07_DOCUMENTACION/PROCEDIMIENTO_REAL_SGP712.md` y **prevalece** sobre la guía general: firmware 32.4.A.1.54 con Flashtool y boot de LOS 18.1 con TWRP 3.5.0, según la guía de djibe.
- El repositorio no trae los archivos grandes (ROM, TWRP, GApps). Cada carpeta explica qué falta y de dónde sacarlo. Nunca reemplazarlos por archivos de origen dudoso.
- Las ROM de SGP712 (`karin_windy`) y SGP771 (`karin`) no son intercambiables.
- Este entorno en la nube no puede descargar de xdaforums, dl.google.com, twrp.me ni bitgapps.io.
