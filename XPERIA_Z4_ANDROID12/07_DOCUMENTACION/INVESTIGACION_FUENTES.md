# Investigación y fuentes

Fecha de la investigación: 29/11/2026.

## Acceso desde el entorno de preparación

| Host | Resultado | Consecuencia |
|---|---|---|
| `xdaforums.com`, `forum.xda-developers.com` | No accesible (DNS / política de red) | No se leyó ningún hilo de XDA ni sus enlaces de descarga |
| `dl.google.com` | Bloqueado | Platform-Tools y el USB Driver los descarga el instalador en tu PC |
| `twrp.me`, `bitgapps.io`, `androidfilehost.com`, `developer.sony.com`, `wiki.lineageos.org` | No accesibles | Sin descargas ni hashes |
| `github.com` (páginas web) | Accesible solo para leer | Se revisaron los repositorios de Alex009988 |

**Por eso no hay ningún binario, tamaño ni SHA256 real en el paquete.** No se ha inventado ninguno.

## Clasificación de las compilaciones

| Compilación | Android | Tipo | Estado | ¿Se usa? |
|---|---|---|---|---|
| LineageOS 14.1 (oficial) | 7.1 | Oficial | **Abandonada** (la última oficial para karin/karin_windy) | No |
| LineageOS 17/18.1 no oficial (sabar_op y otros) | 10 / 11 | No oficial | Abandonadas | No |
| **LineageOS 19.1 no oficial (Alex009988)** | **12** | No oficial | **Estable para uso diario según el hilo; sin actualizaciones conocidas desde 03/2024** | **Sí** |
| LineageOS 20.0 no oficial | 13 | No oficial | **Experimental** (Bluetooth y cámara no funcionan; el propio hilo recomienda la 19.1) | No |
| LineageOS 21 no oficial | 14 | No oficial | **Alfa** | No |
| /e/OS-S no oficial (`e-2.5-s-20241123-UNOFFICIAL-karin_windy.zip`) | 12 | No oficial, otra ROM | Alternativa, no evaluada | No |
| TWRP 3.7.0 no oficial | — | No oficial | La que indica el hilo de 19.1 | Sí |
| TWRP 3.1.1 (2017) / TWRP 3.4 | — | Antiguas | Para ROMs antiguas | No |

## Datos obtenidos (con su origen)

* **Hilo de la ROM** (fragmentos de buscador): autor Alex009988; iniciado el 08/03/2024; registro de
  cambios 20240308 (inicial) y 20240309 (corrección de Bluetooth); funciona Wi-Fi, sonido, sensores,
  Bluetooth, SIM, GPS, microSD y cámara; recovery TWRP 3.7.0; "Karin goes with Sim card slot SGP771,
  Karin windy have only wifi SGP712"; usa las fuentes de dispositivo de LOS 18 y las de 19.1 para el
  árbol común; fallo: el altavoz derecho no funciona.
  https://xdaforums.com/t/rom-unofficial-12-s-lineageos-19-1-for-z4-tablet-sgp771-sgp712.4660787/
* **GitHub de Alex009988** (leído directamente): `android_device_sony_karin` (rama por defecto
  `lineage-18.1`, **sin releases**), `android_device_sony_karin_windy`,
  `android_device_sony_kitakami-common`, `proprietary_vendor_sony`, `android_kernel_sony_msm8994_new`.
  Ninguno publica builds descargables → la ROM solo se obtiene del hilo.
  https://github.com/Alex009988/android_device_sony_karin
* **Guía de la comunidad** "Sony Xperia Z4 Tablet Stock to Android 14" (fragmentos): comprobar SGP712 o
  SGP771 en *Información del tablet*; flashear el boot de la ROM y después TWRP; enlaza la 19.1 y
  BiTGApps como opcional.
  https://xdaforums.com/t/guide-tutorial-howto-sony-xperia-z4-tablet-stock-to-android-14.4567917/
* **TWRP 3.7.0**: https://xdaforums.com/t/recovery-unofficial-twrp-3-7-0-for-the-xperia-tablet-z4.4581169/
* **Mensajes del foro**: "if you don't flash boot.img, TWRP can't be started".
* **LineageOS wiki**: karin_windy solo tuvo soporte oficial hasta 14.1; recovery con VOL ABAJO + ENCENDIDO.
  https://wiki.lineageos.org/devices/karin_windy/ · https://wiki.lineageos.org/devices/karin
* **BiTGApps**: las builds publicadas están en https://bitgapps.io; la licencia prohíbe espejos.
  https://www.github.com/BiTGApps
* **Sony, desbloqueo del bootloader**: código según IMEI/ID; comprobar *Rooting status*; borra los datos;
  no se puede restaurar; desactivar My Xperia.
  https://opendevices.sony.net/aosp-on-xperia-open-devices/get-started/unlock-bootloader/ ·
  https://www.sony.co.th/en/electronics/support/articles/SX150401
* **/e/OS no oficial para karin/karin_windy**:
  https://community.e.foundation/t/unofficial-builds-sony-xperia-z4-tablet-karin-karin-windy-for-e-os-r/53855?page=2

## Primer mensaje del hilo (leído por el usuario el 29/11/2026)

* "There is Android 12 ROM for Xperia Tablet Z4. It's quite stable."
* Funciona: wifi, sound, sensors, bluetooth, simcard, livedisplay, gps, microsd, camera.
* Instalación: "1) use TWRP 3.7.0. 2) do factory reset (wipe) 3) Flash the firmware, nikgapps for
  android 12 (not 12.1), magisk and that's it."
* Changelog: 20240308 inicial … 20240409 "released version for karin_windy" … 20241030 "fixed error in
  common tree, updated los sources". Descargas: enlace "Last builds (mirror) are here".

## Datos NO verificados (hay que confirmarlos en el hilo)

1. Enlaces de descarga exactos, nombres de archivo, tamaños y hashes de la ROM y de TWRP.
2. Si TWRP 3.7.0 es una sola imagen para ambos modelos o hay una por modelo.
3. Firmware de Sony necesario antes de instalar.
4. Orden exacto de flasheo (la guía sigue: boot de la ROM → TWRP → formatear → ROM → GApps).
5. Versión exacta de BiTGApps recomendada (12.0.0 arm64 es la que corresponde a Android 12).
6. Si NFC funciona en la 19.1.
