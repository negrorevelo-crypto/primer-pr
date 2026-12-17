# Plano Casa Bogotá · ficha del proyecto

**Qué es:** recorrido 3D interactivo de una casa de Bogotá, armado a partir del plano original en papel azul (`dev/originales/plano.jpg`). Se camina por dentro como en un videojuego (celular y computador) y se ve como maqueta desde arriba. Arrancó el 17-dic-2026.
**Dirección:** aún sin dominio (propuesta: `plano-casa.revelco.com.co`). **Document root:** `plano-casa-bogota/public`.

## Técnica
- Página estática, sin PHP ni base de datos: `public/index.html` (interfaz y estilos), `app.js` (escena 3D, controles, choques), `casa.js` (los datos de la casa), `plano.webp` (plano para el mini mapa), `vendor/three.min.js` (Three.js 0.187 + OrbitControls en un solo archivo, hecho con esbuild), `web.config` (IIS).
- **Todo se edita en `casa.js`**, en píxeles del plano escaneado (2000×1312). La escala sale de las cotas: 19,10 m = 1150 px de ancho y 18,00 m = 1108 px de alto. Muros con sus puertas/ventanas/vidrios, pisos (material, si llevan techo y nombre), espacios del menú «Ir a…», etiquetas de la maqueta y muebles.
- Altura de muros 2,50 m; dinteles a 2,10 m; antepecho de ventanas a 0,90 m. Muros exteriores 20 cm (cara de afuera en ladrillo), interiores 12 cm.
- Si cambias `app.js` o `casa.js`, sube el `?v=` en `index.html` y en el `import` de `casa.js` dentro de `app.js`.
- Direcciones útiles para probar: `?maqueta`, `?sin-bienvenida`, `?ir=sala` (cualquier nombre del menú).

## Interpretación del plano
- Los muebles son ilustrativos. Las puertas y ventanas se leyeron del dibujo (arcos = puertas, rayado = ventanas); algunas son supuestos, sobre todo en el pasillo de las alcobas 2 y 3, la entrada principal (al lado de la escalera exterior, a la derecha) y el ala de servicio.
- Patios interiores (jardines) sin techo. La «Terraza» al lado de la sala es el rayado de tablas del plano.
- La escalera de «Ropas» lleva a otro piso que no está en este plano.

## Capturas
`dev/capturas/` (computador y celular, 17-dic-2026).

## Pendientes
- Definir dominio y crear el sitio en Plesk.
- Confirmar con el usuario las puertas dudosas y si hay segundo piso o sótano.
