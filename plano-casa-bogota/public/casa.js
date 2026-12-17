// Plano Casa Bogotá · datos de la casa
// Todo va en PÍXELES del plano escaneado (public/plano.webp, 2000×1312).
// Escala medida con las cotas: 19,10 m = 1150 px de ancho; 18,00 m = 1108 px de alto.
export const ESCALA = { x: 19.10 / 1150, y: 18.00 / 1108 };
export const CENTRO = { x: 975, y: 615 };
export const ALTO = 2.5; // altura de muros (m)

// Muros: [x1, y1, x2, y2, tipo, aberturas]
// tipo: 'ext' (exterior, 20 cm) o 'int' (interior, 12 cm)
// aberturas: [desde, hasta, clase] medidas sobre el eje del muro, en píxeles
//   clase: 'puerta' (vano con dintel), 'ventana' (antepecho + vidrio), 'vidrio' (vidrio de piso a techo), 'vano' (abierto sin dintel)
export const MUROS = [
  // Fachada norte (arriba del plano)
  [362, 66, 1590, 66, 'ext', [[420, 560, 'ventana'], [650, 750, 'ventana'], [1050, 1180, 'ventana'], [1360, 1520, 'ventana']]],
  // Alcoba 1
  [362, 66, 362, 470, 'ext', [[120, 200, 'ventana'], [290, 405, 'ventana']]],
  [362, 470, 810, 470, 'ext', []],
  [620, 66, 620, 245, 'int', []],
  [620, 245, 620, 470, 'int', [[255, 320, 'puerta']]],
  // Baño 1
  [620, 245, 810, 245, 'int', [[670, 720, 'puerta']]],
  [770, 66, 770, 245, 'int', []],
  [620, 330, 810, 330, 'int', [[640, 700, 'puerta'], [725, 790, 'puerta']]],
  // Patio 1 (jardín interior) contra el estadero
  [770, 210, 1018, 210, 'ext', [[812, 1015, 'vidrio']]],
  // Costura
  [1018, 66, 1018, 215, 'int', [[85, 175, 'ventana']]],
  [1018, 215, 1310, 215, 'int', [[1150, 1205, 'puerta']]],
  [1215, 66, 1215, 215, 'int', []],
  // Alcobas 2 y 3
  [1310, 66, 1310, 545, 'int', [[230, 280, 'puerta'], [295, 330, 'puerta']]],
  [1310, 290, 1590, 290, 'int', []],
  [1590, 66, 1590, 545, 'ext', [[120, 250, 'ventana'], [340, 500, 'ventana']]],
  [1310, 545, 1590, 545, 'ext', [[1350, 1550, 'ventana']]],
  // Baño 2
  [1095, 335, 1310, 335, 'int', []],
  [1095, 335, 1095, 545, 'int', [[480, 535, 'puerta']]],
  [1095, 545, 1310, 545, 'int', []],
  // Estadero: muro de la chimenea y lado de la sala
  [810, 330, 810, 815, 'int', [[555, 715, 'ventana'], [735, 795, 'vano']]],
  [810, 548, 1030, 548, 'int', []],
  // Patio 2 (jardín interior)
  [1030, 548, 1030, 725, 'int', [[555, 720, 'vidrio']]],
  [810, 725, 1030, 725, 'int', [[815, 1025, 'vidrio']]],
  // Entrada (puerta principal)
  [1430, 545, 1430, 695, 'ext', [[565, 635, 'puerta']]],
  // Estudio
  [1185, 650, 1185, 815, 'int', [[700, 760, 'puerta']]],
  [1185, 650, 1340, 650, 'int', []],
  [1340, 650, 1440, 700, 'ext', []],
  [1440, 695, 1440, 815, 'ext', [[715, 795, 'ventana']]],
  // Sala: ventanal hacia la terraza
  [510, 470, 510, 815, 'ext', [[478, 808, 'vidrio']]],
  // Ala de servicio (abajo del plano)
  [445, 815, 1590, 815, 'int', [[515, 575, 'puerta'], [590, 690, 'vano'], [1050, 1100, 'puerta'], [1125, 1175, 'puerta'], [1460, 1570, 'ventana']]],
  [445, 815, 445, 1168, 'ext', [[860, 960, 'ventana'], [980, 1150, 'ventana']]],
  [445, 1168, 1590, 1168, 'ext', [[470, 680, 'ventana'], [710, 850, 'ventana'], [900, 1080, 'ventana'], [1200, 1400, 'ventana']]],
  [1590, 815, 1590, 1168, 'ext', [[880, 990, 'ventana']]],
  [695, 815, 695, 1168, 'int', [[835, 890, 'puerta']]],
  [860, 815, 860, 1168, 'int', [[835, 885, 'puerta']]],
  [1110, 815, 1110, 1168, 'int', [[840, 900, 'vano']]],
  [1415, 815, 1415, 1168, 'int', [[880, 940, 'puerta']]],
  [1415, 1090, 1590, 1090, 'int', [[1430, 1480, 'puerta']]],
];

// Pisos: [x1, y1, x2, y2, material, techo?, nombre]
export const PISOS = [
  [362, 66, 620, 470, 'madera', true, 'Alcoba 1'],      // Alcoba 1
  [620, 66, 770, 245, 'baldosa', true, 'Baño 1'],     // Baño 1
  [620, 245, 810, 470, 'madera', true, 'Vestier'],     // Vestier
  [770, 66, 1018, 210, 'jardin', false, 'Patio 1'],    // Patio 1
  [1018, 66, 1310, 215, 'madera', true, 'Costura'],    // Costura
  [1310, 66, 1590, 290, 'madera', true, 'Alcoba 2'],    // Alcoba 2
  [1310, 290, 1590, 545, 'madera', true, 'Alcoba 3'],   // Alcoba 3
  [810, 210, 1095, 548, 'piedra', true, 'Estadero'],    // Estadero
  [1095, 215, 1310, 335, 'piedra', true, 'Pasillo'],   // Pasillo
  [1095, 335, 1310, 545, 'baldosa', true, 'Baño 2'],  // Baño 2
  [1095, 545, 1430, 650, 'piedra', true, 'Hall de entrada'],   // Hall de entrada
  [1030, 548, 1185, 815, 'piedra', true, 'Galería'],   // Galería
  [810, 725, 1030, 815, 'piedra', true, 'Galería'],    // Galería
  [810, 548, 1030, 725, 'jardin', false, 'Patio 2'],   // Patio 2
  [510, 470, 810, 815, 'madera', true, 'Sala'],     // Sala
  [362, 470, 510, 815, 'deck', false, 'Terraza'],      // Terraza
  [1185, 650, 1440, 815, 'madera', true, 'Estudio'],   // Estudio
  [445, 815, 695, 1168, 'madera', true, 'Comedor'],    // Comedor
  [695, 815, 860, 1168, 'baldosa', true, 'Desayunos'],   // Desayunos
  [860, 815, 1110, 1168, 'baldosa', true, 'Cocina'],  // Cocina
  [1110, 815, 1415, 1168, 'baldosa', true, 'Ropas'], // Ropas
  [1415, 815, 1590, 1168, 'baldosa', true, 'Servicio'], // Servicio
];

// Nombres de los espacios (tal como están escritos en el plano) y punto de llegada
export const ESPACIOS = [
  { nombre: 'Sala', x: 560, y: 775, mira: 40 },
  { nombre: 'Comedor', x: 600, y: 1120, mira: 340 },
  { nombre: 'Estadero', x: 950, y: 255, mira: 180 },
  { nombre: 'Alcoba 1', x: 470, y: 300, mira: 0 },
  { nombre: 'Alcoba 2', x: 1450, y: 268, mira: 0 },
  { nombre: 'Alcoba 3', x: 1440, y: 318, mira: 180 },
  { nombre: 'Costura', x: 1110, y: 160, mira: 0 },
  { nombre: 'Estudio', x: 1415, y: 735, mira: 275 },
  { nombre: 'Desayunos', x: 780, y: 1085, mira: 0 },
  { nombre: 'Cocina', x: 985, y: 920, mira: 180 },
  { nombre: 'Ropas', x: 1270, y: 900, mira: 180 },
  { nombre: 'Servicio', x: 1500, y: 960, mira: 180 },
  { nombre: 'Entrada', x: 1370, y: 600, mira: 270 },
  { nombre: 'Terraza', x: 440, y: 640, mira: 90 },
];

// Etiquetas en la maqueta (incluye baños y patios)
export const ETIQUETAS = [
  ...ESPACIOS.map(e => [e.nombre, e.x, e.y]),
  ['Baño', 695, 160], ['Baño', 1200, 440], ['Patio', 895, 140], ['Patio', 920, 640], ['Vestier', 715, 400],
];

// Muebles: [tipo, x1, y1, x2, y2, alto (m), opciones]
// Opciones: o = hacia dónde queda la espalda del mueble ('n' arriba del plano, 's' abajo, 'e' derecha, 'o' izquierda)
//           y otras propias de cada mueble (lavaplatos, estufa, sencilla…). Para 'mata', 'lampara' y 'arbol' solo cuentan x1, y1.
export const MUEBLES = [
  // Alcoba 1
  ['cama', 430, 72, 527, 200, 0, { o: 'n' }],
  ['tapete', 410, 185, 550, 260],
  ['closet', 625, 335, 805, 465, 2.2, { o: 's' }],
  ['mata', 380, 445],
  // Alcoba 2
  ['cama', 1400, 72, 1497, 200, 0, { o: 'n', cobija: '#6f8a9c' }],
  ['tapete', 1385, 185, 1520, 255],
  ['closet', 1220, 70, 1305, 210, 2.2, { o: 's' }],
  ['mata', 1565, 270],
  // Alcoba 3
  ['cama', 1390, 415, 1487, 543, 0, { o: 's', cobija: '#8a6f9c' }],
  ['closet', 1545, 330, 1585, 445, 2.2, { o: 'e' }],
  ['tapete', 1370, 350, 1505, 425],
  // Costura
  ['maquina', 1060, 70, 1160, 105, 0.75, { o: 'n' }],
  ['mata', 1035, 195],
  // Sala
  ['tapete', 560, 535, 775, 705],
  ['sofa', 560, 478, 760, 530, 0, { o: 'n' }],
  ['sofa', 755, 560, 805, 720, 0, { o: 'e', color: '#b8ad9c' }],
  ['mesita', 610, 570, 700, 625, 0.42],
  ['sillon', 575, 640, 625, 690, 0, { o: 's' }],
  ['lampara', 778, 500],
  ['mata', 525, 490],
  ['mata', 528, 790],
  ['cuadro', 600, 471, 720, 473, 0.7, { o: 'n' }],
  // Estadero (frente a la chimenea)
  ['tapete', 860, 400, 1040, 520],
  ['sofa', 870, 385, 1010, 430, 0, { o: 'n', color: '#7a5a46' }],
  ['sillon', 825, 450, 870, 500, 0, { o: 'o', color: '#7a5a46' }],
  ['mesita', 905, 445, 975, 480, 0.42],
  ['lampara', 1080, 395],
  ['mata', 827, 228],
  ['cuadro', 811, 360, 813, 450, 0.8, { o: 'o' }],
  // Hall de entrada y galería
  ['mata', 1412, 560],
  ['mata', 1045, 790],
  ['consola', 1110, 552, 1200, 575, 0.8, { o: 'n' }],
  ['cuadro', 1125, 546, 1185, 548, 0.6, { o: 'n' }],
  // Estudio
  ['escritorio', 1290, 775, 1400, 812, 0.75, { o: 's' }],
  ['biblioteca', 1195, 653, 1330, 675, 2.0, { o: 'n' }],
  ['sillon', 1205, 770, 1250, 812, 0, { o: 's', color: '#7a5a46' }],
  // Comedor
  ['tapete', 505, 900, 635, 1085],
  ['mesa', 540, 930, 600, 1053, 0.76],
  ['bifet', 652, 900, 692, 1050, 0.85, { o: 'e' }],
  ['cuadro', 690, 940, 693, 1010, 0.6, { o: 'e' }],
  ['mata', 465, 1145],
  // Desayunos
  ['mesaRedonda', 750, 960, 812, 1022, 0.75],
  ['mata', 845, 830],
  // Cocina
  ['meson', 865, 1128, 1105, 1163, 0.9, { o: 's', lavaplatos: true }],
  ['meson', 1065, 880, 1105, 1120, 0.9, { o: 'e', estufa: true, alacenas: true }],
  ['meson', 905, 985, 1000, 1050, 0.9, { o: 'n', isla: true }],
  ['nevera', 865, 1080, 905, 1125, 1.8, { o: 'o' }],
  // Ropas
  ['meson', 1270, 1128, 1410, 1163, 0.9, { o: 's', lavaplatos: true }],
  ['lavadora', 1215, 1125, 1255, 1163, 0.9, { o: 's' }],
  ['lavadora', 1215, 1082, 1255, 1120, 0.9, { o: 's', secadora: true }],
  ['escalera', 1115, 935, 1180, 1165, 0],
  // Servicio
  ['cama', 1530, 830, 1586, 953, 0, { o: 'n', sencilla: true, cobija: '#a37b4f' }],
  ['closet', 1420, 1040, 1500, 1085, 2.0, { o: 's' }],
  // Baños
  ['ducha', 630, 70, 765, 110, 0, { o: 'n' }],
  ['sanitario', 728, 120, 766, 150, 0, { o: 'e' }],
  ['lavamanos', 728, 165, 766, 205, 0, { o: 'e' }],
  ['ducha', 1175, 340, 1240, 420, 0, { o: 'n' }],
  ['sanitario', 1262, 495, 1305, 530, 0, { o: 'e' }],
  ['lavamanos', 1100, 365, 1140, 415, 0, { o: 'o' }],
  ['sanitario', 1540, 1125, 1580, 1164, 0, { o: 's' }],
  ['lavamanos', 1500, 1130, 1532, 1164, 0, { o: 's' }],
  // Chimenea y jardines
  ['chimenea', 830, 505, 1025, 545, 1.2, { o: 's' }],
  ['arbol', 880, 140, 0, 0, 3.2],
  ['arbol', 920, 640, 0, 0, 2.6],
  ['arbol', 1720, 740, 0, 0, 3.5],
  ['arbol', 200, 300, 0, 0, 4.2],
  ['arbol', 180, 900, 0, 0, 3.8],
];

// Lámparas de techo que alumbran de verdad (las demás piezas del techo solo brillan): [x, y, intensidad]
export const LUCES = [
  [650, 620, 1], [570, 990, 1], [950, 350, 1], [985, 990, 1], [480, 200, .8],
  [1450, 180, .8], [1440, 420, .8], [1310, 730, .8], [1250, 600, .8], [1270, 960, .7], [777, 1000, .7],
];

// Lote: [x1, y1, x2, y2]
export const LOTE = [55, 66, 1900, 1170];
