# XPERIA_Z4_ANDROID12

Paquete de actualización de una **Sony Xperia Z4 Tablet** (Snapdragon 810, 3 GB RAM, 32 GB, teclado
Sony BKB50) a **Android 12 mediante LineageOS 19.1 no oficial**.

> **Estado del paquete: PREPARADO, PERO SIN LOS ARCHIVOS GRANDES.**
> El entorno donde se preparó este paquete no tenía acceso a `xdaforums.com`, `dl.google.com`,
> `twrp.me`, `bitgapps.io` ni a las descargas de GitHub. Por eso **no se ha descargado ningún binario
> y no se ha calculado ningún hash**. No se ha sustituido nada por archivos de procedencia dudosa:
> cada carpeta explica qué falta y de dónde sacarlo. El instalador (`Instalador_Z4.ps1`) descarga
> en tu PC las herramientas oficiales de Google, calcula los SHA256 y completa `inventario.csv`.

> **Instalación probada con éxito en una SGP712 el 30/11/2026.** El procedimiento real (firmware
> 32.4.A.1.54 con Flashtool, boot de LOS 18.1 + TWRP 3.5.0 de la guía de djibe) está en
> `07_DOCUMENTACION/PROCEDIMIENTO_REAL_SGP712.md` y **prevalece** sobre la guía general.

## Antes de nada: ¿qué modelo tienes?

| Modelo | Conectividad | Nombre en código | ROM que necesitas |
|---|---|---|---|
| **SGP712** | Solo Wi-Fi | `karin_windy` | `lineage-19.1-…-karin_windy.zip` |
| **SGP771** | Wi-Fi + LTE (bandeja SIM) | `karin` | `lineage-19.1-…-karin.zip` |

**Los archivos NO son intercambiables.** Mira el modelo en *Ajustes → Información del tablet* o en la
etiqueta de la bandeja de la tarjeta. El instalador lo comprueba por ADB y Fastboot y se detiene si no
coincide con la ROM.

## Cómo usarlo (resumen)

1. Copia la carpeta `XPERIA_Z4_ANDROID12` a tu PC con Windows (por ejemplo, `C:\XPERIA_Z4_ANDROID12`;
   mejor una ruta sin espacios).
2. Lee `07_DOCUMENTACION\GUIA_INSTALACION.md` **completa**.
3. Descarga a mano la ROM, TWRP y (opcionalmente) BiTGApps desde los enlaces originales indicados en
   el `LEEME.txt` de cada carpeta.
4. Si el desarrollador publica un hash, anótalo en `08_VERIFICACION\hashes_esperados.csv`.
5. Haz doble clic en `INICIAR_INSTALADOR.bat` y sigue el menú en orden: 1 → 2 → 3 → 4 → 6 → 7 → 8 → 9 → 10.

## Contenido

| Carpeta / archivo | Contenido | Procedencia | Estado |
|---|---|---|---|
| `01_ROM_ANDROID12/` | LineageOS 19.1 **no oficial** (Android 12) para `karin` o `karin_windy` | Hilo XDA de **Alex009988**: [ROM][UNOFFICIAL][12][S] LineageOS 19.1 for Z4 Tablet [SGP771/SGP712] — https://xdaforums.com/t/rom-unofficial-12-s-lineageos-19-1-for-z4-tablet-sgp771-sgp712.4660787/ | **No descargado** (host inaccesible) |
| `02_TWRP_RECOVERY/` | TWRP 3.7.0 no oficial para la Z4 Tablet (el recovery que indica el hilo de la ROM) | Hilo XDA: [RECOVERY][UNOFFICIAL] TWRP 3.7.0 for the Xperia Tablet Z4 — https://xdaforums.com/t/recovery-unofficial-twrp-3-7-0-for-the-xperia-tablet-z4.4581169/ | **No descargado** |
| `02_TWRP_RECOVERY/` (boot) | `boot.img` **de la propia ROM**: el instalador lo extrae del ZIP; no se descarga aparte | Dentro del ZIP de la ROM | Se genera al instalar |
| `03_ADB_FASTBOOT/` | Android SDK Platform-Tools (ADB + Fastboot) para Windows | Google: https://dl.google.com/android/repository/platform-tools-latest-windows.zip | Lo descarga la opción 2 |
| `04_DRIVERS_SONY/` | Google USB Driver (ADB/Fastboot) y driver Fastboot de Sony / Xperia Companion | Google: https://dl.google.com/android/repository/usb_driver_r13-windows.zip · Sony: ver `LEEME.txt` | Google: opción 2 · Sony: manual |
| `05_GAPPS/` | BiTGApps **arm64**, **Android 12** (opcional) | https://bitgapps.io (la licencia prohíbe redistribuirlo desde otros sitios) | **No descargado** |
| `06_BACKUP/` | Copias de seguridad creadas por el instalador (opción 8) | Tu tableta | Vacía |
| `07_DOCUMENTACION/` | Guía paso a paso, compatibilidad del BKB50 y fuentes de la investigación | Este paquete | Completa |
| `08_VERIFICACION/` | Hashes esperados, hashes calculados y registros de cada sesión | Generado en tu PC | Plantilla |
| `inventario.csv` | Inventario de todos los archivos (nombre, versión, tamaño, modelo, URL, SHA256, estado) | Generado/actualizado por la opción 7 | Con filas *PENDIENTE* |
| `Instalador_Z4.ps1` | Instalador asistido (PowerShell 5.1, incluido en Windows 10/11) | Este paquete | Listo (no probado en un Windows real; ver más abajo) |
| `INICIAR_INSTALADOR.bat` | Lanzador del instalador | Este paquete | Listo |

### Herramientas complementarias

* **SHA256:** no hace falta instalar nada. El instalador usa `Get-FileHash` (incluido en Windows).
  A mano: `certutil -hashfile ARCHIVO SHA256` o `Get-FileHash ARCHIVO -Algorithm SHA256`.
* **Copia de seguridad:** el propio instalador (opción 8) con `adb pull` y, opcionalmente, `adb backup`.
* **Magisk:** **no hace falta** para instalar LineageOS ni para usar el teclado. Solo tendría sentido si
  quieres root después. No se incluye. Si algún día lo quieres, la única fuente fiable es el repositorio
  oficial de su autor (`github.com/topjohnwu/Magisk/releases`).

## Qué hace y qué NO hace el instalador

Hace por su cuenta (sin tocar la tableta): detecta la tableta por USB (VID Sony `0FCE`), revisa los
controladores, comprueba ADB y Fastboot, identifica el modelo (`ro.product.model`, `ro.product.device`,
`fastboot getvar product`), comprueba que la CPU sea `arm64-v8a`, valida que la ROM sea LineageOS 19.1
para **tu** dispositivo leyendo el `updater-script` del ZIP, comprueba que TWRP sea una imagen Android
válida, prueba la integridad de los ZIP, calcula SHA256, actualiza el inventario y hace copia de los datos
accesibles.

**No hace nunca sin que escribas una frase de confirmación exacta** (por ejemplo `FLASHEAR TWRP SGP712`):
desbloquear el bootloader, flashear `boot`, flashear `recovery`, enviar la ROM o las GApps por sideload.
El borrado/formateo de datos **no lo ejecuta nunca**: lo haces tú en la pantalla de TWRP.
Antes de cada una de esas operaciones vuelve a comprobar el modelo; si algo no cuadra, se detiene e
invalida la validación hecha hasta ese momento.

## Limitaciones conocidas de esta preparación

* **No se pudo leer el hilo de XDA** (ni el de la ROM, ni el de TWRP, ni la guía "Stock to Android 14").
  Los datos que figuran aquí salen de resúmenes de buscadores y de GitHub, y están marcados como tales en
  `07_DOCUMENTACION\INVESTIGACION_FUENTES.md`. **El primer mensaje del hilo manda**: si su orden de pasos
  difiere del de la guía, sigue el hilo.
* La compilación es **no oficial** y de un único desarrollador. LineageOS solo soportó oficialmente estas
  tabletas hasta la versión 14.1 (Android 7.1).
* El instalador se ha revisado a mano, pero **no se ha podido ejecutar en Windows** desde el entorno de
  preparación. Prueba primero las opciones de diagnóstico (1 a 7), que no modifican la tableta.
