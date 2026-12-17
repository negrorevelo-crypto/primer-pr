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
  { nombre: 'Estadero', x: 950, y: 420, mira: 0 },
  { nombre: 'Alcoba 1', x: 470, y: 300, mira: 0 },
  { nombre: 'Alcoba 2', x: 1420, y: 200, mira: 0 },
  { nombre: 'Alcoba 3', x: 1430, y: 440, mira: 180 },
  { nombre: 'Costura', x: 1110, y: 160, mira: 0 },
  { nombre: 'Estudio', x: 1290, y: 740, mira: 90 },
  { nombre: 'Desayunos', x: 775, y: 1000, mira: 180 },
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

// Muebles: [tipo, x1, y1, x2, y2, alto (m)]
export const MUEBLES = [
  ['cama', 430, 120, 560, 230, 0.55],
  ['cama', 1380, 110, 1520, 220, 0.55],
  ['cama', 1380, 360, 1510, 470, 0.55],
  ['closet', 625, 335, 805, 465, 2.2],
  ['closet', 1220, 70, 1305, 210, 2.2],
  ['closet', 1545, 330, 1585, 445, 2.2],
  ['closet', 1270, 1100, 1410, 1163, 0.9],
  ['sofa', 560, 500, 760, 545, 0.8],
  ['sofa', 720, 560, 765, 720, 0.8],
  ['mesita', 600, 590, 690, 660, 0.4],
  ['mesa', 510, 920, 630, 1060, 0.75],
  ['mesa', 735, 960, 820, 1050, 0.75],
  ['meson', 865, 1125, 1105, 1163, 0.9],
  ['meson', 1050, 880, 1105, 1100, 0.9],
  ['meson', 905, 985, 1000, 1060, 0.9],
  ['escritorio', 1300, 700, 1420, 735, 0.75],
  ['chimenea', 830, 505, 1025, 545, 1.2],
  ['sanitario', 720, 120, 760, 150, 0.45],
  ['lavamanos', 720, 170, 760, 200, 0.85],
  ['ducha', 630, 70, 765, 110, 0.05],
  ['sanitario', 1250, 500, 1295, 535, 0.45],
  ['lavamanos', 1105, 370, 1150, 410, 0.85],
  ['ducha', 1175, 340, 1240, 420, 0.05],
  ['sanitario', 1530, 1120, 1580, 1160, 0.45],
  ['cama', 1430, 960, 1520, 1080, 0.5],
  ['escalera', 1115, 935, 1180, 1165, 0],
  ['arbol', 880, 140, 0, 0, 3.2],
  ['arbol', 920, 640, 0, 0, 2.6],
  ['arbol', 1720, 740, 0, 0, 3.5],
  ['arbol', 200, 300, 0, 0, 4.2],
  ['arbol', 180, 900, 0, 0, 3.8],
];

// Lote: [x1, y1, x2, y2]
export const LOTE = [55, 66, 1900, 1170];
