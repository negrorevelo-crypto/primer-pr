# Plano Casa Bogotá · ficha del proyecto

**Qué es:** recorrido 3D interactivo de una casa de Bogotá, armado a partir del plano original en papel azul (`dev/originales/plano.jpg`). Se camina por dentro como en un videojuego (celular y computador) y se ve como maqueta desde arriba. Arrancó el 17-dic-2026.
**Dirección:** aún sin dominio (propuesta: `plano-casa.revelco.com.co`). **Document root:** `plano-casa-bogota/public`.

## Técnica
- Página estática, sin PHP ni base de datos: `public/index.html` (interfaz y estilos), `app.js` (escena 3D, luces, controles, choques), `casa.js` (los datos de la casa), `muebles.js` (cómo se arma cada mueble), `plano.webp` (mini mapa: el plano acotado recortado a la casa), `vendor/three.min.js` (Three.js 0.187 + OrbitControls, RoundedBoxGeometry, RoomEnvironment, GTAOPass y mergeGeometries en un solo archivo, hecho con esbuild), `web.config` (IIS).
- **`casa.js` va en metros**, con el mismo origen del plano acotado (X = 0 en la cara de afuera del muro oeste de la Alcoba 1, Y = 0 en la cara de afuera del muro norte). Ahí se editan pisos (material, si llevan techo y nombre), losa, espacios del menú «Ir a…», etiquetas, muebles y luces.
- **Los muros NO se editan a mano:** se cambian en `dev/plano-impreso/plano.py` (`MUROS` y `ABERTURAS`) y se corre `python3 dev/plano-impreso/casa3d.py`, que los escribe en `casa.js` entre `// <muros>` y `// </muros>`. Así el plano impreso y el 3D son siempre iguales. Después, `node dev/plano-impreso/exportar.js` saca el PDF, el PNG y el mini mapa (luego convertir `dev/plano-impreso/mini.png` a `public/plano.webp`; ver el final del script).
- Altura de muros 2,50 m; dinteles a 2,10 m; antepecho de ventanas a 0,90 m. Muros exteriores 20 cm (cara de afuera en ladrillo), interiores 12 cm.
- Si cambias `app.js`, `casa.js` o `muebles.js`, sube el `?v=` en `index.html` y en los `import` de `app.js` (van en `v=4`).

## Muebles y luz (17-dic-2026)
- Muebles en `casa.js` (`MUEBLES`): `[tipo, x1, y1, x2, y2, alto, { o: 'n'|'s'|'e'|'o', … }]`; `o` dice hacia dónde queda la espalda del mueble. Tipos: cama (`sencilla`, `cobija`), sofa, sillon (`color`), mesa, mesaRedonda, mesita, closet, meson (`lavaplatos`, `estufa`, `alacenas`, `isla`), nevera, lavadora (`secadora`), escritorio, biblioteca, maquina, consola, bifet, sanitario, lavamanos, ducha, chimenea, escalera, tapete, cuadro; y de un solo punto: mata, lampara, arbol.
- Todo se arma con código (sin modelos descargados): bordes redondeados, cojines, texturas de tela, madera y granito dibujadas en el navegador, sombras suaves bajo cada mueble, zócalos. Las piezas se juntan por material para que el celular dibuje rápido.
- Luz: reflejos de cuarto (RoomEnvironment), lámparas de techo con luz cálida (`LUCES` en `casa.js`), luz del fuego en la chimenea y lámparas de pie. En computador además van sombras de contacto en esquinas (GTAO); en celular no, para que no se pegue. `?liviano` las apaga en computador.
- Al mover un mueble, revisar que el punto de llegada de `ESPACIOS` no quede encima.
- Direcciones útiles para probar: `?maqueta`, `?sin-bienvenida`, `?ir=sala` (cualquier nombre del menú).

## Interpretación del plano
- Desde el 17-dic-2026 muros, puertas, ventanas, clósets, mesones, aparatos de baño, chimenea y escalera salen del plano acotado (revisado encima del escaneo). Sofás, camas, mesas, tapetes y matas son ilustrativos.
- Única licencia: entre la sala y la galería el plano muestra vidriera; en 3D la última hoja (0,85 m) queda abierta para poder pasar.
- Prueba de puertas: con radio de persona 0,22 m, todas las puertas dejan pasar (revisado 17-dic-2026).
- Patios interiores (jardines) sin techo. La «Terraza» al lado de la sala es el rayado de tablas del plano.
- La escalera de «Ropas» lleva a otro piso que no está en este plano.

## Plano acotado para imprimir (17-dic-2026)
- `dev/plano-impreso/`: redibujo limpio del plano original, en metros, escala 1:75 en A3 horizontal. `plano.py` genera `plano-acotado.svg`; el PDF y el PNG se sacan del SVG con Chromium (Playwright, `page.pdf` a 420×297 mm).
- Origen: X = 0 en la cara de afuera del muro oeste de la Alcoba 1, Y = 0 en la cara de afuera del muro norte. Cadenas exteriores copiadas del original (20,30 arriba, 19,10 abajo, 18,00 a los lados). Puertas, aparatos y muebles fijos se midieron sobre el escaneo y se revisaron superponiendo el redibujo sobre `dev/originales/plano.jpg`.
- Lecturas corregidas respecto al primer 3D (ya aplicadas al 3D): la puerta principal va del porche a la Entrada (muro en X ≈ 15,0); el baño social (al lado del estadero) tiene su entrada por el sur, desde la Entrada; la cocina se comunica con el descanso de la escalera; la galería tiene puerta al descanso de la escalera; el Ropas se abre al descanso.

## Capturas
`dev/capturas/` (computador y celular, 17-dic-2026, con muros y puertas corregidos según el plano acotado).

## Pendientes
- Definir dominio y crear el sitio en Plesk.
- Confirmar con el usuario las puertas dudosas y si hay segundo piso o sótano.
- Opción 1 pendiente: cambiar los muebles más vistos por modelos 3D descargados (sofá, comedor, camas, cocina).
