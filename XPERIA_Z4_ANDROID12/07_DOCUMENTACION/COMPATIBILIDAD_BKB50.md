# Teclado Sony BKB50 con LineageOS 19.1 (Android 12)

**Conclusión: compatibilidad básica probable, compatibilidad completa NO garantizada.**
No se ha encontrado **ningún informe** de un usuario que use el BKB50 con LineageOS 19.1 en la Z4
Tablet. Lo que hay son informes con ROMs más antiguas (CM13, Resurrection Remix, LineageOS 14.1 y 18.1).

## Qué es el BKB50

Teclado Bluetooth con panel táctil y teclas de navegación dedicadas, emparejamiento por NFC y una
base que sujeta la tableta. Se comunica como un dispositivo Bluetooth HID estándar (teclado + ratón),
así que Android lo reconoce sin la aplicación de Sony. Las funciones "extra" (barra de tareas al estilo
Windows, ajustes del teclado, nivel de batería) eran **de la ROM de Sony, no del teclado**.

## Evidencia encontrada

| Función | Evidencia | Valoración para LineageOS 19.1 |
|---|---|---|
| Escritura (teclas normales) | XDA: "funciona normalmente con CM13 o RR" | **Probable** |
| Emparejamiento Bluetooth | El hilo de 19.1 dice que el Bluetooth funciona (con una corrección el 20240309). Un usuario de **LOS 18.1** no conseguía que el emparejamiento viera el BKB50 | **Probable, con riesgo** |
| Emparejamiento por NFC (tocar la tableta) | El NFC no aparece en la lista de cosas que funcionan del hilo | **Desconocido**: usa el emparejamiento manual |
| Panel táctil: puntero y clic | Un panel HID estándar funciona como ratón en Android | **Probable** (sin informe específico) |
| Panel táctil: desplazamiento con dos dedos | Preguntado en el hilo de LOS 10, sin respuesta confirmada | **Dudoso** |
| Tecla de aplicaciones recientes (cuadrado) | Con LOS 14.1 **no funcionaba** | **Probablemente no funciona** |
| Inicio / Atrás / búsqueda / multimedia | Sin informes | **Desconocido** |
| Barra de tareas estilo Windows | Era una función de la ROM de Sony | **No disponible** |
| App de ajustes y nivel de batería del teclado | Era de Sony; no existe en LineageOS | **No disponible** (Android puede no mostrar la batería) |
| Distribución española | Android 12 permite elegir la distribución del teclado físico | **Configurable** |

**No es posible conservar todas las funciones originales**: como mínimo se pierden la barra de tareas
y la aplicación de Sony.

## Emparejamiento manual

1. En la tableta: *Ajustes → Dispositivos conectados → Vincular nuevo dispositivo*.
2. En el BKB50: enciéndelo y ponlo en modo de emparejamiento (botón de emparejamiento / LED
   parpadeando; consulta el manual del BKB50).
3. Elige "BKB50". Si pide un código, escríbelo **en el teclado** y pulsa Intro.
4. Si no aparece: *Ajustes → Bluetooth → olvidar cualquier BKB50 anterior*, apaga y enciende el teclado
   y el Bluetooth y repite. (Este truco también lo daban los usuarios con el Android original.)

## Distribución del teclado

*Ajustes → Sistema → Idiomas y entrada → Teclado físico → BKB50 → Configurar distribuciones* →
**Español** (o *Español (Latinoamérica)* según las teclas impresas). Comprueba `ñ`, `ç`, acentos
(tecla muerta `´`), `¿`, `¡`, `@`, `€`.

## Lista de comprobación tras instalar (rellénala)

| Prueba | Resultado (OK / Falla / Parcial) | Notas |
|---|---|---|
| Emparejamiento manual | | |
| Reconexión automática tras suspender | | |
| Emparejamiento por NFC | | |
| Letras, números, `ñ`, acentos | | |
| Mayúsculas, Ctrl+C / Ctrl+V, Alt+Tab | | |
| Teclas Inicio / Atrás / Recientes | | |
| Teclas multimedia y brillo | | |
| Panel: mover puntero y clic | | |
| Panel: clic derecho / dos dedos | | |
| Panel: desplazamiento con dos dedos | | |
| Batería del teclado visible | | |

Si una función importante falla, coméntalo en el hilo de XDA de la ROM: es la única vía para que se
corrija en una compilación no oficial.

## Fuentes

* XDA, "What do people think of the BKB50 Bluetooth Keyboard?" — https://forum.xda-developers.com/t/what-do-people-think-of-the-bkb50-bluetooth-keyboard.3156545/page-2
* XDA, LineageOS 7.1.2 para la Z4 Tablet (tecla de recientes) — https://xdaforums.com/t/rom-7-1-2-lineageos-z4tablet-sgp712-771.3608294/page-7
* XDA, LineageOS 10 para la Z4 Tablet (desplazamiento con dos dedos) — https://xdaforums.com/t/rom-10-lineageos-z4tablet-sgp712-771.4122607/page-5
* XDA, LineageOS 18/18.1 para la Z4 Tablet (fallo de emparejamiento) — https://xdaforums.com/t/rom-11-lineageos-18-18-1-z4tablet-sgp712-771.4199169/page-7
* Comunidad Sony, "BKB50 keyboard and CM13" — https://community.sony.ba/t5/tablets/bkb50-keyboard-and-cm13/m-p/3513372
* Comunidad Sony, "BKB50 keyboard problems" (volver a emparejar) — https://community.sony.hr/t5/tablets/bkb50-keyboard-problems/td-p/3392607/page/4
* Sony, especificaciones del BKB50 — https://www.sony.com.au/electronics/support/mobile-phone-tablet-accessories-other-mobile-accessories/bkb50/specifications

Nota: los foros de XDA no se pudieron abrir desde el entorno de preparación; las citas proceden de los
fragmentos que muestran los buscadores.
