# Procedimiento que funcionó en una SGP712 (30/11/2026)

Resultado: **LineageOS 19.1 (20241030) + NikGApps core instalados y arrancando.**
Este documento corrige la guía general donde la realidad fue distinta.

## Lo que NO funcionó (y por qué)

| Intento | Resultado | Causa |
|---|---|---|
| `boot.img` de LOS 19.1 + TWRP 3.7.0 en `recovery` + botones | Pantalla negra | Firmware de Sony antiguo (28.0.A.8.260, bootloader `LA1.2_110`) |
| TWRP 3.7.0 en `boot` | Vibra, pantalla negra, acaba en "S1 Service" | Mismo motivo |
| `fastboot boot <imagen>` | `dtb not found` con **cualquier** imagen | El bootloader de Sony no admite `fastboot boot`; no es un fallo de la imagen |

## Requisito clave

**Firmware de Sony 32.4.A.1.54** antes de desbloquear/instalar (lo exige la guía de djibe).
Comprobación en Fastboot: `fastboot getvar version-baseband` (debe ser 32.4.A.1.54; la tableta tenía 28.0.A.8.260)
y `fastboot getvar version-bootloader` (pasó de `LA1.2_110` a `LA1.2.3_47`).

## Pasos que funcionaron

1. **Firmware oficial 32.4.A.1.54** con XperiFirm 5.8.1 (adjunto oficial del hilo XDA de IgorEisberg):
   Tablet → Xperia Z4 Tablet → SGP712 → CID 1295-9724 *Generic LAM / Customized GEL* → `32.4.A.1.54-R2E`.
2. **Flashtool 0.9.36** (GitHub Androxyde/Flashtool; flashtool.net daba "Forbidden"):
   - `C:\Flashtool\drivers\Flashtool-drivers.exe` → Flashmode + Fastboot + Xperia Z4 Tablet (queda "Sony (WinUSB) sa0112").
   - Tools → Bundles → Create (Device SGP712, Branding Customized GEL, Version 32.4.A.1.54, todos los archivos → derecha).
   - Rayo → Flashmode → Wipe: solo APPS_LOG y USERDATA; Exclude: nada (BOOT_DELIVERY sin excluir); Misc TA: nada.
   - Tableta apagada + VOL ABAJO + USB (LED verde) → "Flashing finished".
   - Defender detectó `iovyroot` (Trojan:AndroidOS/Lotoor) en `.flashTool\devices\root`: exploit Android que no se usa; dejarlo quitado.
3. Arrancar Android de Sony, activar Depuración USB. "Desbloqueo de OEM" en gris = **ya desbloqueado**
   (con el bootloader nuevo, `fastboot oem unlock` responde *Command not allowed* si ya lo está).
4. `adb reboot bootloader` (LED azul) y, del pack de djibe:
   - `fastboot flash:raw boot boot-windy.img` (boot de LineageOS **18.1**, no el de 19.1)
   - `fastboot flash recovery TWRP-3.5.0_9-0-karin_windy-20210122.img`
5. Sin cable: **ENCENDIDO + VOL ABAJO** juntos hasta que vibra una vez → TWRP.
6. TWRP: Swipe to Allow Modifications → Wipe → Format Data (`yes`) → Reboot → Recovery.
7. Sin microSD: con TWRP abierto, copiar por MTP a la raíz de *Internal Storage* la ROM y NikGApps.
8. Install → `lineage-19.1-20241030-UNOFFICIAL-karin_windy.zip` → luego `NikGapps-core-arm64-12-20241231-signed.zip`
   (SourceForge, Releases/Android-12; la web nikgapps.com ya solo ofrece 16/17) → Wipe cache/dalvik → Reboot System.

## Notas

- Los avisos `Fetching super … FAILED` y `skip copying … avb footer` de fastboot moderno son inofensivos en este equipo.
- Flashtool trae su propio `adb` (v40); cerrarlo para evitar el aviso de versiones con Platform-Tools (v41).
