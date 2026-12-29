// Plano Casa Bogotá · datos de la casa
// Todo va en METROS, con el mismo origen del plano acotado (dev/plano-impreso):
// X = 0 en la cara de afuera del muro oeste de la Alcoba 1 (crece a la derecha del plano),
// Y = 0 en la cara de afuera del muro norte (arriba del plano; crece hacia abajo).
export const ESCALA = { x: 1, y: 1 };
export const CENTRO = { x: 10.15, y: 9.0 }; // mitad de la casa: queda en el origen de la escena 3D
export const ALTO = 2.5; // altura de muros (m)

// Muros: [x1, y1, x2, y2, tipo, aberturas, grosor]
// Es el eje del muro. tipo 'ext' = lleva ladrillo en la cara que da afuera (se decide solo, mirando los pisos).
// aberturas: [desde, hasta, clase] en coordenadas del plano sobre el eje del muro
//   clase: 'puerta' (vano con dintel), 'ventana' (antepecho + vidrio), 'vidrio' (vidrio de piso a techo), 'vano' (abierto sin dintel)
// NO SE EDITA A MANO: lo escribe dev/plano-impreso/casa3d.py a partir de plano.py (el plano acotado).
// <muros>
export const MUROS = [
  [0.125, 0.125, 20.175, 0.125, 'ext', [], 0.25],
  [0.075, 0.075, 0.075, 6.775, 'ext', [[2.75, 3.65, 'puerta'], [4.05, 5.65, 'ventana']], 0.15],
  [0.075, 6.775, 2.875, 6.775, 'ext', [], 0.15],
  [2.925, 6.075, 2.925, 6.775, 'ext', [], 0.15],
  [2.975, 6.125, 4.175, 6.125, 'ext', [], 0.25],
  [2.925, 6.775, 7.475, 6.775, 'ext', [], 0.15],
  [4.225, 0.075, 4.225, 3.075, 'ext', [], 0.15],
  [4.225, 4.425, 4.225, 6.775, 'ext', [], 0.15],
  [4.225, 3.075, 6.675, 3.075, 'ext', [[5.05, 5.85, 'puerta']], 0.15],
  [4.375, 1.475, 5.025, 1.475, 'ext', [], 0.15],
  [5.925, 1.475, 6.525, 1.475, 'ext', [], 0.15],
  [6.675, 0.075, 6.675, 6.775, 'ext', [[3.4, 4.2, 'puerta']], 0.15],
  [4.225, 4.425, 7.475, 4.425, 'ext', [[5.05, 5.85, 'puerta']], 0.15],
  [7.475, 4.425, 7.475, 12.125, 'ext', [[8.0, 9.45, 'ventana'], [10.6, 11.35, 'vidrio'], [11.35, 12.2, 'puerta']], 0.15],
  [6.835, 3.035, 7.315, 3.035, 'ext', [], 0.17],
  [10.825, 0.075, 10.825, 3.025, 'ext', [[0.25, 1.7, 'ventana'], [1.8, 2.6, 'ventana']], 0.15],
  [10.825, 3.025, 12.125, 3.025, 'ext', [], 0.15],
  [12.15, 2.65, 12.15, 3.05, 'ext', [], 0.1],
  [12.175, 2.675, 14.125, 2.675, 'ext', [[13.4, 14.2, 'puerta']], 0.15],
  [14.125, 0.075, 14.125, 2.675, 'ext', [], 0.15],
  [14.975, 0.075, 14.975, 2.525, 'ext', [], 0.15],
  [15.675, 0.075, 15.675, 7.875, 'ext', [[2.9, 3.7, 'puerta'], [4.2, 5.0, 'puerta']], 0.15],
  [15.725, 3.975, 20.175, 3.975, 'ext', [], 0.25],
  [19.925, 0.075, 19.925, 3.775, 'ext', [[2.45, 3.85, 'ventana']], 0.15],
  [20.225, 3.925, 20.225, 7.875, 'ext', [[6.3, 7.7, 'ventana']], 0.15],
  [15.725, 7.825, 20.175, 7.825, 'ext', [], 0.25],
  [12.125, 4.375, 12.125, 7.875, 'ext', [], 0.15],
  [13.575, 4.375, 13.575, 7.875, 'ext', [], 0.15],
  [12.25, 4.9, 13.45, 4.9, 'ext', [], 0.1],
  [12.265, 6.615, 13.435, 6.615, 'ext', [[12.85, 13.5, 'puerta']], 0.13],
  [14.8, 4.9, 14.8, 5.4, 'ext', [], 0.1],
  [13.71, 5.86, 14.04, 5.86, 'ext', [], 0.12],
  [14.8, 5.4, 15.55, 5.4, 'ext', [[14.85, 15.6, 'puerta']], 0.1],
  [7.475, 7.875, 15.675, 7.875, 'ext', [[11.2, 12.05, 'puerta'], [12.75, 13.5, 'puerta']], 0.15],
  [13.525, 9.475, 16.075, 9.475, 'ext', [], 0.15],
  [13.525, 9.475, 13.525, 12.375, 'ext', [[11.35, 12.2, 'puerta']], 0.15],
  [17.925, 10.625, 17.925, 12.375, 'ext', [[10.75, 12.2, 'ventana']], 0.15],
  [1.325, 12.325, 3.475, 12.325, 'ext', [], 0.25],
  [5.525, 12.325, 20.175, 12.325, 'ext', [[12.45, 13.35, 'puerta']], 0.25],
  [1.275, 12.275, 1.275, 17.925, 'ext', [[13.0, 14.7, 'ventana'], [15.5, 17.2, 'ventana']], 0.15],
  [5.475, 12.275, 5.475, 17.925, 'ext', [[13.0, 14.0, 'puerta']], 0.15],
  [8.125, 12.275, 8.125, 17.925, 'ext', [[13.0, 14.0, 'puerta']], 0.15],
  [12.275, 12.275, 12.275, 17.925, 'ext', [[13.05, 14.0, 'puerta']], 0.15],
  [13.525, 12.275, 13.525, 12.925, 'ext', [], 0.15],
  [13.525, 14.075, 13.525, 17.925, 'ext', [], 0.15],
  [17.375, 12.275, 17.375, 17.925, 'ext', [[13.15, 14.05, 'puerta']], 0.15],
  [17.525, 16.475, 20.075, 16.475, 'ext', [[17.55, 18.25, 'puerta']], 0.15],
  [20.225, 12.275, 20.225, 17.925, 'ext', [[13.0, 15.0, 'ventana'], [17.35, 17.75, 'ventana']], 0.15],
  [1.325, 17.875, 20.175, 17.875, 'ext', [], 0.25],
  [15.015, 8.015, 15.015, 9.385, 'ext', [[8.05, 8.95, 'puerta']], 0.13],
  [2.5, 6.9, 2.5, 12.15, 'ext', [[6.85, 11.35, 'vidrio'], [11.35, 12.2, 'puerta']], 0.1],
  [7.465, 3.035, 10.685, 3.035, 'ext', [[7.4, 10.75, 'vidrio']], 0.13],
  [7.59, 10.82, 11.01, 10.82, 'ext', [[7.55, 11.05, 'vidrio']], 0.08],
  [11.01, 7.99, 11.01, 10.74, 'ext', [[7.95, 10.78, 'vidrio']], 0.08],
  [5.625, 16.875, 7.975, 16.875, 'ext', [[5.55, 8.05, 'vidrio']], 0.15],
  [17.925, 10.625, 18.325, 10.625, 'ext', [], 0.15],
  [16.10, 9.475, 18.05, 10.40, 'ext', [], .15],
];
// </muros>

// Pisos: [x1, y1, x2, y2, material, techo?, nombre]
export const PISOS = [
  [.15, .25, 4.15, 6.70, 'madera', true, 'Alcoba 1'],
  [4.30, .25, 6.60, 3.00, 'baldosa', true, 'Baño 1'],
  [4.30, 3.15, 6.60, 4.35, 'madera', true, 'Alcoba 1'],       // paso de la suite
  [4.30, 4.50, 6.60, 6.70, 'madera', true, 'Vestier'],
  [6.75, .25, 10.75, 2.97, 'jardin', false, 'Patio 1'],
  [10.90, .25, 14.05, 2.95, 'madera', true, 'Costura'],
  [15.75, .25, 19.85, 3.85, 'madera', true, 'Alcoba 2'],
  [15.75, 4.10, 20.15, 7.70, 'madera', true, 'Alcoba 3'],
  [12.20, 2.75, 15.60, 4.30, 'piedra', true, 'Hall de alcobas'],
  [12.20, 4.30, 13.50, 4.85, 'piedra', true, 'Hall de alcobas'],
  [14.75, 4.30, 15.60, 5.35, 'piedra', true, 'Hall de alcobas'],
  [7.55, 3.10, 12.05, 7.80, 'piedra', true, 'Estadero'],
  [12.20, 4.95, 13.50, 7.80, 'baldosa', true, 'Baño social'],
  [13.65, 4.30, 14.75, 5.45, 'baldosa', true, 'Baño de alcobas'],
  [13.65, 5.45, 15.60, 7.80, 'baldosa', true, 'Baño de alcobas'],
  [.15, 6.85, 2.45, 12.20, 'deck', false, 'Terraza'],
  [2.55, 6.85, 7.40, 12.20, 'madera', true, 'Sala'],
  [7.55, 7.95, 10.97, 10.78, 'jardin', false, 'Patio 2'],
  [7.55, 10.86, 13.45, 12.20, 'piedra', true, 'Galería'],
  [11.05, 7.95, 13.45, 10.86, 'piedra', true, 'Galería'],
  [13.45, 7.95, 14.95, 9.40, 'piedra', true, 'Entrada'],
  [15.08, 7.95, 16.95, 9.40, 'piedra', true, 'Porche'],
  [13.60, 9.55, 17.85, 12.20, 'madera', true, 'Estudio'],
  [1.35, 12.45, 5.40, 17.75, 'madera', true, 'Comedor'],
  [5.55, 12.45, 8.05, 16.80, 'baldosa', true, 'Desayunos'],
  [5.55, 16.95, 8.05, 17.75, 'jardin', false, 'Jardinera'],
  [8.20, 12.45, 12.20, 17.75, 'baldosa', true, 'Cocina'],
  [12.35, 12.45, 13.45, 17.75, 'baldosa', true, 'Escalera'],
  [13.60, 12.45, 17.30, 17.75, 'baldosa', true, 'Ropas'],
  [17.45, 12.45, 20.15, 16.40, 'madera', true, 'Servicio'],
  [17.45, 16.55, 20.15, 17.75, 'baldosa', true, 'Baño de servicio'],
  [20.00, .25, 20.22, 3.85, 'jardin', false, 'Jardinera'],
  [18.00, 10.70, 18.40, 12.20, 'jardin', false, 'Jardinera'],
  [16.95, 7.95, 18.45, 10.50, 'piedra', false, 'Escalones'],
];

// Losa: piso de piedra debajo de muros y marcos de puertas, para que no se vea pasto en los vanos
export const LOSA = [
  [0, 0, 20.30, 7.95], [0, 6.70, 16.95, 12.45], [1.20, 12.20, 20.30, 18.00], [13.45, 9.40, 18.00, 12.45],
];

// Nombres de los espacios y punto de llegada (mira: 0 = arriba del plano, 90 = derecha, 180 = abajo, 270 = izquierda)
export const ESPACIOS = [
  { nombre: 'Entrada', x: 16.35, y: 8.50, mira: 270 },
  { nombre: 'Sala', x: 3.30, y: 11.40, mira: 40 },
  { nombre: 'Comedor', x: 2.00, y: 17.00, mira: 30 },
  { nombre: 'Estadero', x: 9.80, y: 3.70, mira: 180 },
  { nombre: 'Alcoba 1', x: 2.20, y: 4.70, mira: 0 },
  { nombre: 'Alcoba 2', x: 17.40, y: 3.30, mira: 0 },
  { nombre: 'Alcoba 3', x: 17.00, y: 4.70, mira: 180 },
  { nombre: 'Costura', x: 12.40, y: 1.90, mira: 0 },
  { nombre: 'Estudio', x: 16.90, y: 11.00, mira: 250 },
  { nombre: 'Desayunos', x: 6.80, y: 16.20, mira: 0 },
  { nombre: 'Cocina', x: 9.60, y: 13.60, mira: 180 },
  { nombre: 'Ropas', x: 15.40, y: 13.60, mira: 180 },
  { nombre: 'Servicio', x: 18.40, y: 14.40, mira: 180 },
  { nombre: 'Galería', x: 8.20, y: 11.50, mira: 90 },
  { nombre: 'Terraza', x: 1.30, y: 9.40, mira: 90 },
];

// Etiquetas en la maqueta (incluye baños y patios)
export const ETIQUETAS = [
  ...ESPACIOS.filter(e => e.nombre !== 'Entrada').map(e => [e.nombre, e.x, e.y]),
  ['Entrada', 14.20, 8.70], ['Porche', 16.00, 8.70],
  ['Baño', 5.45, 2.00], ['Baño', 12.85, 5.90], ['Baño', 14.60, 6.50], ['Baño', 18.80, 17.00],
  ['Patio', 8.75, 1.60], ['Patio', 9.25, 9.40], ['Vestier', 5.45, 5.60], ['Escalera', 12.90, 15.50],
];

// Muebles: [tipo, x1, y1, x2, y2, alto (m), opciones]
// Opciones: o = hacia dónde queda la espalda del mueble ('n' arriba del plano, 's' abajo, 'e' derecha, 'o' izquierda)
//           y otras propias de cada mueble (lavaplatos, estufa, sencilla…). Para 'mata', 'lampara' y 'arbol' solo cuentan x1, y1.
// Los clósets, mesones, aparatos de baño, chimenea y escalera son los del plano; lo demás es ilustrativo.
export const MUEBLES = [
  // Alcoba 1
  ['cama', 1.20, .27, 2.80, 2.35, 0, { o: 'n' }],
  ['tapete', .90, 2.15, 3.20, 3.35],
  ['closet', .15, 6.25, 2.85, 6.70, 2.2, { o: 's' }],
  ['mata', .50, 5.90],
  // Baño 1
  ['tina', 4.32, .27, 5.62, 1.38, .55],
  ['ducha', 5.95, .27, 6.58, 1.38, 0, { o: 'n' }],
  ['lavamanos', 4.31, 1.95, 4.80, 2.45, 0, { o: 'o' }],
  ['sanitario', 6.12, 1.68, 6.58, 2.20, 0, { o: 'e' }],
  // Vestier
  ['closet', 4.30, 4.50, 5.00, 6.70, 2.2, { o: 'o' }],
  ['closet', 5.95, 4.50, 6.60, 6.70, 2.2, { o: 'e' }],
  // Costura y hall de alcobas
  ['maquina', 11.60, .30, 13.20, .85, .75, { o: 'n' }],
  ['consola', 10.92, 2.52, 12.08, 2.94, .9, { o: 's' }],
  ['mata', 13.75, .60],
  ['closet', 14.20, .25, 14.90, 2.60, 2.2, { o: 'n' }],
  ['closet', 15.05, .25, 15.60, 2.60, 2.2, { o: 'n' }],
  ['closet', 12.20, 4.30, 13.50, 4.85, 2.2, { o: 's' }],
  // Alcoba 2
  ['cama', 17.00, .27, 18.60, 2.35, 0, { o: 'n', cobija: '#6f8a9c' }],
  ['tapete', 16.80, 2.15, 19.00, 3.25],
  ['biblioteca', 19.60, .27, 19.85, 2.15, 2.0, { o: 'e' }],
  ['mata', 19.45, 3.50],
  // Alcoba 3
  ['closet', 19.55, 4.10, 20.15, 6.15, 2.2, { o: 'e' }],
  ['cama', 16.90, 5.60, 18.50, 7.68, 0, { o: 's', cobija: '#8a6f9c' }],
  ['tapete', 16.70, 4.65, 18.90, 5.75],
  // Baño social y baño de alcobas
  ['sanitario', 12.22, 5.20, 12.80, 5.70, 0, { o: 'o' }],
  ['lavamanos', 12.22, 6.00, 12.75, 6.45, 0, { o: 'o' }],
  ['closet', 12.22, 6.90, 12.75, 7.78, 2.0, { o: 'o' }],
  ['ducha', 13.68, 4.35, 14.72, 5.78, 0, { o: 'n' }],
  ['lavamanos', 13.68, 6.50, 14.05, 7.35, 0, { o: 'o' }],
  ['sanitario', 14.95, 7.00, 15.58, 7.60, 0, { o: 'e' }],
  // Estadero (frente a la chimenea)
  ['chimenea', 7.95, 7.15, 9.65, 7.80, 1.2, { o: 's' }],
  ['consola', 9.65, 7.25, 10.95, 7.80, .45, { o: 's' }],
  ['sofa', 8.45, 4.90, 10.75, 5.65, 0, { o: 'n', color: '#7a5a46' }],
  ['tapete', 8.30, 5.55, 11.20, 6.95],
  ['mesita', 9.00, 5.95, 10.20, 6.55, .42],
  ['sillon', 7.75, 5.85, 8.50, 6.65, 0, { o: 'o', color: '#7a5a46' }],
  ['lampara', 11.70, 5.00],
  ['mata', 7.85, 3.45],
  ['cuadro', 7.55, 4.90, 7.58, 6.30, .8, { o: 'o' }],
  // Sala
  ['sofa', 3.30, 6.87, 6.60, 7.70, 0, { o: 'n' }],
  ['tapete', 3.30, 7.90, 6.60, 10.40],
  ['mesita', 4.30, 8.40, 5.60, 9.20, .42],
  ['sillon', 3.60, 9.60, 4.40, 10.40, 0, { o: 's' }],
  ['sillon', 5.40, 9.60, 6.20, 10.40, 0, { o: 's', color: '#b8ad9c' }],
  ['consola', 7.05, 9.50, 7.40, 10.55, .9, { o: 'e' }],
  ['lampara', 7.00, 7.20],
  ['mata', 2.85, 7.10],
  ['mata', 7.00, 10.85],
  ['cuadro', 4.00, 6.85, 6.00, 6.88, .7, { o: 'n' }],
  // Galería, entrada y porche
  ['consola', 10.60, 11.85, 11.90, 12.18, .8, { o: 's' }],
  ['mata', 9.00, 11.05],
  ['mata', 13.20, 10.60],
  ['mata', 16.70, 8.20],
  // Estudio
  ['escritorio', 15.40, 11.60, 17.20, 12.18, .75, { o: 's' }],
  ['biblioteca', 13.80, 9.57, 16.00, 9.92, 2.0, { o: 'n' }],
  ['sillon', 16.00, 10.35, 16.75, 11.10, 0, { o: 'n', color: '#7a5a46' }],
  // Comedor
  ['tapete', 2.30, 13.50, 4.50, 16.70],
  ['mesa', 2.90, 13.90, 3.90, 16.30, .76],
  ['bifet', 1.50, 17.30, 5.35, 17.75, .85, { o: 's' }],
  ['cuadro', 5.40, 14.60, 5.43, 15.80, .6, { o: 'e' }],
  ['mata', 1.70, 12.80],
  // Desayunos
  ['meson', 5.60, 12.45, 8.00, 13.05, .9, { o: 'n' }],
  ['mesaRedonda', 6.30, 14.40, 7.30, 15.40, .75],
  ['mata', 6.20, 17.35], ['mata', 7.40, 17.35],
  // Cocina
  ['meson', 8.20, 12.45, 12.20, 13.05, .9, { o: 'n', alacenas: true }],
  ['meson', 8.20, 13.95, 8.85, 17.10, .9, { o: 'o', lavaplatos: true }],
  ['meson', 8.85, 17.10, 11.05, 17.75, .9, { o: 's', estufa: true }],
  ['meson', 10.55, 13.95, 11.65, 14.85, .9, { o: 'n', isla: true }],
  ['nevera', 11.55, 15.30, 12.20, 16.05, 1.8, { o: 'e' }],
  ['meson', 11.55, 16.10, 12.20, 16.75, .9, { o: 'e' }],
  // Escalera (sube hacia arriba del plano)
  ['escalera', 12.35, 14.00, 13.45, 17.75, 0, { o: 'n' }],
  // Ropas
  ['meson', 13.60, 12.45, 14.65, 13.00, .9, { o: 'n' }],
  ['meson', 15.75, 12.45, 16.95, 12.90, .9, { o: 'n' }],
  ['lavadora', 13.65, 16.95, 14.30, 17.72, .9, { o: 's' }],
  ['lavadora', 14.40, 16.95, 15.05, 17.72, .9, { o: 's', secadora: true }],
  ['meson', 15.15, 16.95, 17.27, 17.72, .9, { o: 's', lavaplatos: true }],
  // Servicio
  ['closet', 17.90, 12.45, 20.15, 13.00, 2.0, { o: 'n' }],
  ['cama', 19.20, 13.40, 20.13, 15.40, 0, { o: 'e', sencilla: true, cobija: '#a37b4f' }],
  ['ducha', 19.40, 16.57, 20.13, 17.73, 0, { o: 'e' }],
  ['sanitario', 18.50, 17.15, 19.00, 17.73, 0, { o: 's' }],
  ['lavamanos', 17.70, 17.30, 18.20, 17.73, 0, { o: 's' }],
  // Jardines
  ['arbol', 8.75, 1.50, 0, 0, 3.2],
  ['arbol', 9.25, 9.30, 0, 0, 2.6],
  ['arbol', 22.40, 11.00, 0, 0, 3.5],
  ['arbol', -4.00, 3.90, 0, 0, 4.2],
  ['arbol', -4.50, 13.60, 0, 0, 3.8],
];

// Lámparas de techo que alumbran de verdad (las demás piezas del techo solo brillan): [x, y, intensidad]
export const LUCES = [
  [4.90, 9.50, 1], [3.40, 15.10, 1], [9.80, 5.00, 1], [10.20, 15.30, 1], [2.10, 2.80, .8],
  [17.80, 2.00, .8], [17.90, 5.90, .8], [15.70, 10.90, .8], [14.20, 8.70, .8], [15.40, 14.60, .7], [6.80, 15.20, .7],
];

// Lote: [x1, y1, x2, y2] (patio oeste de 10,55 m y patio este de 5,00 m según el plano)
export const LOTE = [-10.55, -.3, 25.30, 18.30];
