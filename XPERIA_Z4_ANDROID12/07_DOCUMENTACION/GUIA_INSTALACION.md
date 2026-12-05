# Guía paso a paso: Xperia Z4 Tablet → LineageOS 19.1 (Android 12)

Válida para **SGP712** (Wi-Fi, `karin_windy`) y **SGP771** (LTE, `karin`). Lee la guía entera antes
de empezar. Si algo de esta guía contradice el **primer mensaje del hilo de XDA de la ROM**, haz caso
al hilo: esta guía no pudo contrastarse con él (ver `INVESTIGACION_FUENTES.md`).

---

## 0. Riesgos y decisiones previas

* **Se borra todo** dos veces: al desbloquear el bootloader y al formatear datos en TWRP.
* **Claves DRM (partición TA):** al desbloquear se pierden de forma irreversible. Consecuencias
  habituales en Xperia: Widevine baja de L1 a L3 (Netflix y similares en baja resolución) y se
  pierden algunos procesados de imagen de Sony. En LineageOS el efecto práctico es menor, pero
  **no tiene vuelta atrás** si no respaldas la TA antes (sección 7).
* **Garantía y actualizaciones oficiales:** Sony indica que se pierden y que no hay forma oficial de
  restaurar el dispositivo.
* **ROM no oficial**, de un solo desarrollador, sin mantenimiento conocido desde 2024. Fallo
  comunicado: el altavoz derecho no suena.
* Batería: tableta al **80 % o más**. PC con alimentación conectada.
* Tiempo estimado: 1 h 30 min la primera vez.

---

## 1. Preparación de Windows

1. Windows 10 o 11 (64 bits). Comprueba que tienes PowerShell 5.1 o superior:
   *Inicio → escribe* `PowerShell` *→ abre "Windows PowerShell"* y ejecuta:
   ```powershell
   $PSVersionTable.PSVersion
   ```
2. Copia la carpeta del paquete a una ruta corta, sin espacios ni acentos:
   `C:\XPERIA_Z4_ANDROID12`.
3. Si Windows marcó los archivos como "descargados de Internet", desbloquéalos (en PowerShell):
   ```powershell
   Get-ChildItem C:\XPERIA_Z4_ANDROID12 -Recurse | Unblock-File
   ```
4. Libera al menos **10 GB** en el disco (ROM ≈ 1 GB, más la copia de seguridad).
5. Usa un **cable USB de datos** (el original si lo tienes) y un puerto **trasero** del PC, sin hubs.
6. Cierra programas que usen el USB del móvil (Xperia Companion, otras suites, emuladores Android).
7. Abre el instalador: doble clic en `INICIAR_INSTALADOR.bat`.
   Elige la **opción 2** para descargar ADB/Fastboot y el Google USB Driver (fuente oficial de Google),
   y después la **opción 3** para comprobar que `adb.exe` y `fastboot.exe` funcionan.

---

## 2. Descarga de los archivos de la tableta

Coloca **un archivo por carpeta** (el instalador se detiene si hay varios):

| Carpeta | Archivo | De dónde |
|---|---|---|
| `01_ROM_ANDROID12` | `lineage-19.1-…-karin_windy.zip` (SGP712) **o** `…-karin.zip` (SGP771) | Primer mensaje del hilo XDA de LineageOS 19.1 (Alex009988) |
| `02_TWRP_RECOVERY` | `twrp-3.7.0-….img` | Hilo XDA de TWRP 3.7.0 para la Z4 Tablet |
| `05_GAPPS` (opcional) | `BiTGApps-arm64-12.0.0-….zip` | https://bitgapps.io |

Si el hilo publica un hash (MD5 o SHA256), anótalo en `08_VERIFICACION\hashes_esperados.csv`.

---

## 3. Instalación de controladores

Necesitas que Windows reconozca la tableta en **tres** estados: Android encendido (ADB), Fastboot y
recovery (TWRP/sideload).

### 3.1 Modo normal (ADB)
1. Instala **Xperia Companion** desde la web de soporte de Sony (instala los controladores de Sony),
   **o** usa el Google USB Driver del paso siguiente.
2. Conecta la tableta encendida. Si aparece "¿Permitir depuración USB?", marca *Permitir siempre desde
   este ordenador* y pulsa *Permitir* (primero tienes que activar la depuración, sección 5).

### 3.2 Modo Fastboot (bootloader)
1. Apaga la tableta por completo.
2. Mantén pulsado **VOLUMEN ARRIBA** y, sin soltarlo, conecta el cable USB. El LED se pone **azul**.
3. Abre el *Administrador de dispositivos* (`Win + X` → *Administrador de dispositivos*).
4. Si aparece "S1 Boot Fastboot", "Android" o un dispositivo desconocido con un signo amarillo:
   clic derecho → *Actualizar controlador* → *Buscar controladores en mi equipo* →
   *Elegir en una lista* → *Usar disco* → selecciona
   `C:\XPERIA_Z4_ANDROID12\04_DRIVERS_SONY\usb_driver\android_winusb.inf` →
   **Android Bootloader Interface**.
   Alternativa: el driver Fastboot oficial de Sony (ver `04_DRIVERS_SONY\LEEME.txt`).
5. En el instalador, **opción 1**: debe mostrar el dispositivo con `Estado=OK`; **opción 5**: debe
   mostrar `fastboot getvar product` con tu modelo.

### 3.3 Modo recovery / sideload
Con TWRP abierto, Windows puede pedir de nuevo el controlador: repite el *Usar disco* y elige
**Android ADB Interface** (o *Android Composite ADB Interface*).

### 3.4 Modos de la tableta (referencia rápida)

| Modo | Cómo entrar (tableta apagada) | LED |
|---|---|---|
| Fastboot | Mantener **VOL ARRIBA** y conectar el USB | Azul |
| Flash (Flashmode, para el firmware de Sony) | Mantener **VOL ABAJO** y conectar el USB | Verde |
| Recovery (TWRP) | **VOL ABAJO + ENCENDIDO** | — |
| Forzar apagado | **VOL ARRIBA + ENCENDIDO** varios segundos (vibra) | — |

---

## 4. Identificación del modelo

Hazlo de **tres** maneras; las tres deben coincidir.

1. **Etiqueta física:** saca la bandeja de la tarjeta; el modelo (SGP712 / SGP771) está impreso.
   Si hay ranura para SIM, es SGP771.
2. **Ajustes:** *Ajustes → Información del tablet → Modelo*.
3. **ADB** (instalador, **opción 4**): lee `ro.product.model`, `ro.product.device`, la versión de
   Android y la arquitectura (`arm64-v8a`). En Fastboot (**opción 5**) lo vuelve a comprobar.
   A mano:
   ```powershell
   .\03_ADB_FASTBOOT\platform-tools\adb.exe shell getprop ro.product.model
   ```
   ```powershell
   .\03_ADB_FASTBOOT\platform-tools\fastboot.exe getvar product
   ```

| Resultado | Código | ROM |
|---|---|---|
| SGP712 | `karin_windy` | `…karin_windy.zip` |
| SGP771 | `karin` | `…karin.zip` |

Si no coinciden, **detente**.

Anota también el **firmware** (*Información del tablet → Número de compilación*). Lo habitual en ROMs
para esta plataforma (kitakami) es partir del último firmware oficial de Sony (Android 7.0); el hilo
puede pedir uno concreto. **Ese requisito no se ha podido verificar para esta ROM**: compruébalo en el
primer mensaje del hilo antes de desbloquear, porque después actualizar el firmware de Sony es más
complicado.

---

## 5. Activación de las opciones de desarrollador

1. *Ajustes → Información del tablet*.
2. Pulsa **7 veces** sobre **Número de compilación** hasta ver "¡Ya eres desarrollador!".
3. Vuelve a *Ajustes → Opciones de desarrollador* y activa:
   * **Depuración USB**.
   * **Desbloqueo OEM** (si aparece; en algunos firmwares de Sony no existe y no hace falta).
4. Conecta la tableta y acepta **Permitir depuración USB** con *Permitir siempre desde este ordenador*.
5. En el instalador, **opción 4**: debe identificar el modelo sin errores.
6. Desactiva **My Xperia / Protección de Xperia** y quita la cuenta de Google si vas a desbloquear
   (evita bloqueos de protección de restablecimiento de fábrica).

---

## 6. Verificar archivos y hashes

1. Instalador, **opción 6**: valida la ROM contra tu modelo (nombre, integridad del ZIP y
   `updater-script`), la imagen TWRP (cabecera `ANDROID!`) y BiTGApps (`arm64` + Android 12).
2. **Opción 7**: calcula el SHA256 de todo, lo compara con `hashes_esperados.csv` y actualiza
   `inventario.csv`. Si un hash **no coincide**, borra el archivo y vuelve a descargarlo.

---

## 7. Copia de seguridad

1. Instalador, **opción 8** (tableta encendida, ADB autorizado): guarda las propiedades del sistema, la
   lista de apps y las carpetas del almacenamiento interno que elijas (`DCIM`, `Download`, …), y
   opcionalmente un `adb backup`.
2. Comprueba que tus fotos estén también en la nube y anota cuentas y contraseñas.
3. **Partición TA (opcional, avanzado):** solo se puede respaldar con permisos de root **antes** de
   desbloquear, mediante herramientas de la comunidad para tu versión de firmware exacta. Este paquete
   **no las incluye**, porque no se ha podido verificar ninguna para el firmware de la Z4 Tablet. Si la
   pérdida del DRM te importa, investiga esto en el foro de la Z4 Tablet antes de seguir; si no, asume
   la pérdida.

---

## 8. Desbloqueo del bootloader

El instalador muestra estas instrucciones en la **opción 9** y solo envía el comando si escribes
`DESBLOQUEAR SGP712` (o `SGP771`).

1. **¿Está permitido?** Abre el marcador o la calculadora e introduce `*#*#7378423#*#*` →
   *Service info → Configuration → Rooting status*. Tiene que decir
   **Bootloader unlock allowed: Yes**. Si dice *No*, **no se puede desbloquear**: fin del proceso.
2. Anota el **IMEI** (SGP771) o el identificador del dispositivo (SGP712): *Ajustes → Información del
   tablet → Estado*.
3. Pide el código en la web oficial de Sony Open Devices (*Unlock bootloader*), elige tu modelo,
   acepta las condiciones e introduce el IMEI/ID. Recibirás un código de 16 caracteres.
4. Entra en Fastboot (VOL ARRIBA + USB, LED azul).
5. En el instalador, **opción 9** → introduce el código → escribe la frase de confirmación.
   Comando que se ejecuta: `fastboot oem unlock 0x<CÓDIGO>`.
6. **Opción 5** para comprobar que ahora figura como desbloqueado.

---

## 9. Instalación de TWRP y LineageOS

Instalador, **opción 10**. Requisitos que comprueba: modelo validado, archivos validados y hashes
calculados (si falta un hash publicado para la ROM o TWRP, te pide escribir `ACEPTO SIN HASH`).

| Paso | Qué ocurre | Quién lo hace | Confirmación |
|---|---|---|---|
| A | Comprueba Fastboot y el desbloqueo | Programa | — |
| B | `fastboot flash boot boot.img` (extraído de la ROM) | Programa | `FLASHEAR BOOT <MODELO>` |
| C | `fastboot flash recovery twrp.img` | Programa | `FLASHEAR TWRP <MODELO>` |
| D | Arrancar TWRP: desconectar, apagar, **VOL ABAJO + ENCENDIDO** | Tú | — |
| E | TWRP: *Wipe → Format Data → yes* y *Advanced Wipe* (Dalvik/ART, System, Data, Cache) | **Tú, en la tableta** | — |
| F | TWRP: *Advanced → ADB Sideload* → el programa envía la ROM | Programa | `INSTALAR ROM <MODELO>` |
| G | (Opcional) otro *ADB Sideload* para BiTGApps | Programa | `INSTALAR GAPPS <MODELO>` |
| H | *Reboot → System*. Primer arranque: 5-15 min | Tú | — |

Antes del paso F, el programa vuelve a leer el modelo desde TWRP; si no coincide, se detiene.

Notas:
* `adb sideload` puede terminar en el PC con "Total xfer: 1.00x" y código de error aunque haya ido bien:
  lo que cuenta es el mensaje de TWRP en la tableta.
* Si TWRP ofrece instalar la "TWRP app", responde **Do not install**.

---

## 10. Primer arranque y teclado BKB50

1. Completa el asistente de LineageOS (Wi-Fi, idioma **Español**).
2. Empareja el teclado: *Ajustes → Dispositivos conectados → Vincular nuevo dispositivo*, y pon el
   BKB50 en modo de emparejamiento (ver `COMPATIBILIDAD_BKB50.md`).
3. Distribución: *Ajustes → Sistema → Idiomas y entrada → Teclado físico → BKB50 → Español*.
4. Recorre la lista de comprobación de `COMPATIBILIDAD_BKB50.md` y anota el resultado.

---

## 11. Problemas frecuentes

| Síntoma | Qué hacer |
|---|---|
| Opción 1 no ve nada | Otro cable u otro puerto; tableta desbloqueada (pantalla) y en modo de transferencia de archivos |
| `unauthorized` en ADB | Acepta el aviso en la tableta; si no aparece: *Opciones de desarrollador → Revocar autorizaciones* y reconecta |
| Fastboot `< waiting for any device >` | Controlador del paso 3.2; LED azul encendido |
| `fastboot oem unlock` falla | Código incorrecto o *Rooting status* = No |
| TWRP no arranca (vuelve a Sony) | Repite el paso B (boot de la ROM) y C; entra con VOL ABAJO + ENCENDIDO |
| Error 7 en TWRP al instalar | La ROM no es de tu modelo o TWRP es demasiado antiguo: **detente** y revisa |
| Bootloop > 20 min | Vuelve a TWRP, formatea datos otra vez e instala de nuevo ROM (+ GApps antes de arrancar) |
| El BKB50 no aparece al vincular | Borra emparejamientos antiguos, apaga y enciende el teclado, reinicia el Bluetooth |
| Volver al Android original | Firmware oficial de Sony con Flashtool/Newflasher desde modo Flash (LED verde). El bootloader sigue desbloqueado y las claves DRM no vuelven |
