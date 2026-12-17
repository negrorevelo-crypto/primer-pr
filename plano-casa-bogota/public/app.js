// Plano Casa Bogotá · recorrido 3D
import * as THREE from './vendor/three.min.js';
import { OrbitControls } from './vendor/three.min.js';
import { ESCALA, CENTRO, ALTO, MUROS, PISOS, ESPACIOS, ETIQUETAS, MUEBLES, LOTE } from './casa.js?v=1';

const $ = s => document.querySelector(s);
const W = (px, py) => new THREE.Vector2((px - CENTRO.x) * ESCALA.x, (py - CENTRO.y) * ESCALA.y);
const OJOS = 1.6, RADIO = 0.22, DINTEL = 2.1, ANTEPECHO = 0.9;

// ---------- Escena ----------
const lienzo = $('#escena');
const render = new THREE.WebGLRenderer({ canvas: lienzo, antialias: true });
render.setPixelRatio(Math.min(devicePixelRatio, 2));
render.outputColorSpace = THREE.SRGBColorSpace;
render.toneMapping = THREE.ACESFilmicToneMapping;
render.toneMappingExposure = 1.05;
render.shadowMap.enabled = true;
render.shadowMap.type = THREE.PCFShadowMap;

const escena = new THREE.Scene();
escena.background = new THREE.Color('#cddfe9');
escena.fog = new THREE.Fog('#cddfe9', 45, 110);

const camara = new THREE.PerspectiveCamera(70, 1, 0.05, 300);
camara.rotation.order = 'YXZ';

escena.add(new THREE.HemisphereLight('#eef4fa', '#b8ab92', 1.5));
escena.add(new THREE.AmbientLight('#ffffff', .35));
const sol = new THREE.DirectionalLight('#fff3df', 2.2);
sol.position.set(-14, 26, -10);
sol.castShadow = true;
sol.shadow.mapSize.set(2048, 2048);
Object.assign(sol.shadow.camera, { left: -24, right: 24, top: 24, bottom: -24, near: 1, far: 70 });
sol.shadow.bias = -0.0004;
sol.shadow.normalBias = 0.03;
escena.add(sol);

// ---------- Texturas dibujadas (sin archivos de imagen) ----------
function textura(dibujar, rep = 1, tam = 256) {
  const c = document.createElement('canvas');
  c.width = c.height = tam;
  dibujar(c.getContext('2d'), tam);
  const t = new THREE.CanvasTexture(c);
  t.wrapS = t.wrapT = THREE.RepeatWrapping;
  t.colorSpace = THREE.SRGBColorSpace;
  t.anisotropy = 4;
  t.userData.rep = rep; // metros que cubre una repetición
  return t;
}
const ruido = (g, n, alfa, tam) => {
  for (let i = 0; i < n; i++) {
    g.fillStyle = `rgba(${Math.random() < .5 ? '0,0,0' : '255,255,255'},${Math.random() * alfa})`;
    g.fillRect(Math.random() * tam, Math.random() * tam, 2, 2);
  }
};
const TEX = {
  madera: textura((g, s) => {
    const tonos = ['#a8774a', '#b3814f', '#9c6d43', '#ad7b4b', '#a37249'];
    for (let i = 0; i < 8; i++) {
      g.fillStyle = tonos[i % tonos.length]; g.fillRect(0, i * s / 8, s, s / 8);
      g.fillStyle = 'rgba(60,35,15,.45)'; g.fillRect(0, i * s / 8, s, 1.5);
      g.fillRect(((i * 97) % s), i * s / 8, 1.5, s / 8);
      for (let k = 0; k < 6; k++) { g.fillStyle = 'rgba(80,45,20,.12)'; g.fillRect(0, i * s / 8 + 4 + k * 4, s, 1); }
    }
    ruido(g, 1500, .06, s);
  }, 1.6),
  baldosa: textura((g, s) => {
    g.fillStyle = '#e6e0d4'; g.fillRect(0, 0, s, s);
    g.fillStyle = '#d9d1c2'; g.fillRect(0, 0, s / 2, s / 2); g.fillRect(s / 2, s / 2, s / 2, s / 2);
    g.strokeStyle = '#b9ae9a'; g.lineWidth = 3;
    for (let i = 0; i <= 2; i++) { g.beginPath(); g.moveTo(i * s / 2, 0); g.lineTo(i * s / 2, s); g.moveTo(0, i * s / 2); g.lineTo(s, i * s / 2); g.stroke(); }
    ruido(g, 1200, .05, s);
  }, 0.6),
  piedra: textura((g, s) => {
    g.fillStyle = '#c9bca5'; g.fillRect(0, 0, s, s);
    const tonos = ['#c2b294', '#cfc3ab', '#b9a98b', '#d6cbb6'];
    for (let y = 0; y < 4; y++) for (let x = 0; x < 4; x++) {
      g.fillStyle = tonos[(x * 3 + y * 5) % 4]; g.fillRect(x * s / 4 + 2, y * s / 4 + 2, s / 4 - 4, s / 4 - 4);
    }
    ruido(g, 2500, .08, s);
  }, 1.2),
  jardin: textura((g, s) => {
    g.fillStyle = '#6f8f45'; g.fillRect(0, 0, s, s);
    for (let i = 0; i < 4000; i++) {
      g.fillStyle = ['#5f803a', '#7d9c50', '#678a3f', '#88a85a'][i % 4];
      g.fillRect(Math.random() * s, Math.random() * s, 1.5, 3);
    }
  }, 2),
  deck: textura((g, s) => {
    for (let i = 0; i < 6; i++) {
      g.fillStyle = i % 2 ? '#8d6a48' : '#7f5f40'; g.fillRect(0, i * s / 6, s, s / 6);
      g.fillStyle = 'rgba(40,25,10,.6)'; g.fillRect(0, i * s / 6, s, 3);
    }
    ruido(g, 1500, .08, s);
  }, 1.2),
  ladrillo: textura((g, s) => {
    g.fillStyle = '#d8cfc0'; g.fillRect(0, 0, s, s);
    const f = 8, h = s / f;
    for (let y = 0; y < f; y++) for (let x = -1; x < 4; x++) {
      g.fillStyle = ['#b45f3c', '#a9573a', '#bd6a45', '#a35036'][(x + y * 2 + 8) % 4];
      g.fillRect(x * s / 4 + (y % 2) * s / 8 + 2, y * h + 2, s / 4 - 4, h - 4);
    }
    ruido(g, 1800, .08, s);
  }, 1.0),
  pasto: textura((g, s) => {
    g.fillStyle = '#7d9a52'; g.fillRect(0, 0, s, s);
    for (let i = 0; i < 5000; i++) {
      g.fillStyle = ['#6f8d47', '#88a55c', '#75944b', '#92ad67'][i % 4];
      g.fillRect(Math.random() * s, Math.random() * s, 1.5, 3);
    }
  }, 3),
};
function mat(nombre, extra = {}) {
  return new THREE.MeshStandardMaterial({ map: TEX[nombre], roughness: .9, ...extra });
}
function conRepeticion(geo, ancho, largo, rep) {
  const uv = geo.attributes.uv;
  for (let i = 0; i < uv.count; i++) uv.setXY(i, uv.getX(i) * ancho / rep, uv.getY(i) * largo / rep);
  return geo;
}

const M = {
  muro: new THREE.MeshStandardMaterial({ color: '#f2ede4', roughness: .95 }),
  techo: new THREE.MeshStandardMaterial({ color: '#f7f4ee', emissive: '#8c877d', roughness: 1, side: THREE.DoubleSide }),
  vidrio: new THREE.MeshStandardMaterial({ color: '#bcd7e4', transparent: true, opacity: .28, roughness: .05, metalness: .1, depthWrite: false }),
  marco: new THREE.MeshStandardMaterial({ color: '#5b4632', roughness: .7 }),
  madera: new THREE.MeshStandardMaterial({ color: '#7a5233', roughness: .7 }),
  maderaClara: new THREE.MeshStandardMaterial({ color: '#b48a5e', roughness: .7 }),
  blanco: new THREE.MeshStandardMaterial({ color: '#f6f6f2', roughness: .4 }),
  tela: new THREE.MeshStandardMaterial({ color: '#3f6b6a', roughness: 1 }),
  cama: new THREE.MeshStandardMaterial({ color: '#efe9de', roughness: 1 }),
  cobija: new THREE.MeshStandardMaterial({ color: '#b5654a', roughness: 1 }),
  meson: new THREE.MeshStandardMaterial({ color: '#3b3a38', roughness: .4 }),
  piedra: new THREE.MeshStandardMaterial({ color: '#8d8478', roughness: 1 }),
  hollin: new THREE.MeshStandardMaterial({ color: '#1d1a18', roughness: 1 }),
  tronco: new THREE.MeshStandardMaterial({ color: '#6b4f34', roughness: 1 }),
  hoja: new THREE.MeshStandardMaterial({ color: '#4f7a3a', roughness: 1, flatShading: true }),
  seto: new THREE.MeshStandardMaterial({ color: '#56743b', roughness: 1, flatShading: true }),
};
const muroLadrillo = mat('ladrillo');

// ---------- Utilidades de construcción ----------
const solidos = []; // segmentos para choques: {a, b, r}
const cajas = [];   // rectángulos para choques: {x1, z1, x2, z2}
const techos = new THREE.Group();
const etiquetas = new THREE.Group();
escena.add(techos, etiquetas);

function caja(w, h, d, material, x, y, z, sombra = true) {
  const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), material);
  m.position.set(x, y, z);
  m.castShadow = sombra; m.receiveShadow = true;
  escena.add(m);
  return m;
}
const piso = (x1, y1, x2, y2) => PISOS.find(p => x1 >= p[0] && x1 <= p[2] && y1 >= p[1] && y1 <= p[3]);
const pxDe = v => ({ x: v.x / ESCALA.x + CENTRO.x, y: v.y / ESCALA.y + CENTRO.y });
const cubierto = v => { const p = pxDe(v); const f = piso(p.x, p.y); return !!(f && f[5]); };

// ---------- Pisos y techos ----------
for (const [x1, y1, x2, y2, material, techo] of PISOS) {
  const a = W(x1, y1), b = W(x2, y2), w = b.x - a.x, d = b.y - a.y;
  const t = TEX[material], geo = conRepeticion(new THREE.PlaneGeometry(w, d), w, d, t.userData.rep);
  const m = new THREE.Mesh(geo, mat(material, { roughness: material === 'baldosa' ? .5 : .9 }));
  m.rotation.x = -Math.PI / 2;
  m.position.set(a.x + w / 2, material === 'jardin' ? 0.005 : 0.01, a.y + d / 2);
  m.receiveShadow = true;
  escena.add(m);
  if (techo) {
    const c = new THREE.Mesh(new THREE.PlaneGeometry(w, d), M.techo);
    c.rotation.x = Math.PI / 2;
    c.position.set(a.x + w / 2, ALTO, a.y + d / 2);
    techos.add(c);
  }
}
// Lote con pasto y seto alrededor
{
  const a = W(LOTE[0], LOTE[1]), b = W(LOTE[2], LOTE[3]);
  const w = b.x - a.x, d = b.y - a.y, extra = 30;
  const geo = conRepeticion(new THREE.PlaneGeometry(w + extra * 2, d + extra * 2), w + extra * 2, d + extra * 2, TEX.pasto.userData.rep);
  const m = new THREE.Mesh(geo, mat('pasto'));
  m.rotation.x = -Math.PI / 2; m.position.set(a.x + w / 2, 0, a.y + d / 2); m.receiveShadow = true;
  escena.add(m);
  const lados = [[a.x, a.y, b.x, a.y], [b.x, a.y, b.x, b.y], [a.x, b.y, b.x, b.y], [a.x, a.y, a.x, b.y]];
  for (const [x1, z1, x2, z2] of lados) {
    const largo = Math.hypot(x2 - x1, z2 - z1);
    const s = caja(x1 === x2 ? .5 : largo + .5, 1.3, x1 === x2 ? largo + .5 : .5, M.seto, (x1 + x2) / 2, .65, (z1 + z2) / 2);
    solidos.push({ a: new THREE.Vector2(x1, z1), b: new THREE.Vector2(x2, z2), r: .25 });
    s.receiveShadow = true;
  }
}

// ---------- Muros ----------
function muro([x1, y1, x2, y2, tipo, aberturas]) {
  const a = W(x1, y1), b = W(x2, y2);
  const dir = b.clone().sub(a), largo = dir.length(); dir.normalize();
  const grosor = tipo === 'ext' ? 0.2 : 0.12;
  const horizontal = y1 === y2;
  const ang = -Math.atan2(dir.y, dir.x);
  const aMetros = v => (horizontal ? (v - x1) * ESCALA.x : (v - y1) * ESCALA.y);
  const huecos = (aberturas || []).map(([d, h, clase]) => [aMetros(d), aMetros(h), clase]).sort((p, q) => p[0] - q[0]);

  // Lado exterior (para ponerle ladrillo)
  const normal = new THREE.Vector2(-dir.y, dir.x);
  const medio = a.clone().add(b).multiplyScalar(.5);
  const ladoA = cubierto(medio.clone().addScaledVector(normal, .4));
  const ladoB = cubierto(medio.clone().addScaledVector(normal, -.4));
  let mats = M.muro;
  if (tipo === 'ext' && ladoA !== ladoB) {
    // caras de BoxGeometry: +x, -x, +y, -y, +z, -z ; +z local = +normal tras la rotación
    mats = [M.muro, M.muro, M.muro, M.muro, ladoA ? M.muro : muroLadrillo, ladoB ? M.muro : muroLadrillo];
    if (!ladoA && !ladoB) mats = muroLadrillo;
  } else if (tipo === 'ext' && !ladoA && !ladoB) mats = muroLadrillo;

  const tramo = (s0, s1, y0, y1, material = mats, choca = y0 < .5, g = grosor) => {
    if (s1 - s0 < 0.01 || y1 - y0 < 0.01) return;
    const ext = (s0 <= 0.001 ? g / 2 : 0) + (s1 >= largo - .001 ? g / 2 : 0);
    const ini = s0 - (s0 <= 0.001 ? g / 2 : 0);
    const l = s1 - s0 + ext, c = a.clone().addScaledVector(dir, ini + l / 2);
    const m = caja(l, y1 - y0, g, material, c.x, (y0 + y1) / 2, c.y, material !== M.vidrio);
    m.rotation.y = ang;
    if (material === M.vidrio) { m.receiveShadow = false; m.renderOrder = 2; }
    if (choca) solidos.push({ a: a.clone().addScaledVector(dir, s0), b: a.clone().addScaledVector(dir, s1), r: g / 2 });
  };

  let s = 0;
  for (const [d, h, clase] of huecos) {
    tramo(s, d, 0, ALTO);
    if (clase === 'puerta') {
      tramo(d, h, DINTEL, ALTO, mats, false);
      tramo(d, d + .04, 0, DINTEL, M.marco, false, grosor + .02);
      tramo(h - .04, h, 0, DINTEL, M.marco, false, grosor + .02);
    } else if (clase === 'ventana') {
      tramo(d, h, 0, ANTEPECHO);
      tramo(d, h, DINTEL, ALTO, mats, false);
      tramo(d, h, ANTEPECHO, DINTEL, M.vidrio, false, .02);
      tramo(d, h, ANTEPECHO - .03, ANTEPECHO, M.marco, false, grosor + .04);
    } else if (clase === 'vidrio') {
      tramo(d, h, 0, ALTO, M.vidrio, true, .02);
      tramo(d, h, 0, .06, M.marco, false, .08);
      const n = Math.max(1, Math.round((h - d) / 1.1));
      for (let i = 0; i <= n; i++) { const p = d + (h - d) * i / n; tramo(Math.max(d, p - .03), Math.min(h, p + .03), 0, ALTO, M.marco, false, .08); }
    }
    s = h;
  }
  tramo(s, largo, 0, ALTO);
}
MUROS.forEach(muro);

// ---------- Muebles ----------
function rect(x1, y1, x2, y2) {
  const a = W(x1, y1), b = W(x2, y2);
  return { x: (a.x + b.x) / 2, z: (a.y + b.y) / 2, w: b.x - a.x, d: b.y - a.y, a, b };
}
function patas(r, alto, material) {
  const t = .05;
  caja(r.w, .04, r.d, material, r.x, alto - .02, r.z);
  for (const [sx, sz] of [[-1, -1], [1, -1], [-1, 1], [1, 1]])
    caja(t, alto - .04, t, material, r.x + sx * (r.w / 2 - .08), (alto - .04) / 2, r.z + sz * (r.d / 2 - .08));
}
function arbol(x, z, alto) {
  const t = new THREE.Mesh(new THREE.CylinderGeometry(.08, .14, alto * .45, 8), M.tronco);
  t.position.set(x, alto * .225, z); t.castShadow = true; escena.add(t);
  for (let i = 0; i < 4; i++) {
    const r = alto * (.22 + Math.random() * .1);
    const h = new THREE.Mesh(new THREE.IcosahedronGeometry(r, 1), M.hoja);
    h.position.set(x + (Math.random() - .5) * alto * .3, alto * (.55 + Math.random() * .3), z + (Math.random() - .5) * alto * .3);
    h.castShadow = true; escena.add(h);
  }
  solidos.push({ a: new THREE.Vector2(x, z), b: new THREE.Vector2(x, z + .001), r: .15 });
}
for (const [tipo, x1, y1, x2, y2, alto] of MUEBLES) {
  if (tipo === 'arbol') { const p = W(x1, y1); arbol(p.x, p.y, alto); continue; }
  const r = rect(x1, y1, x2, y2);
  let choca = true;
  switch (tipo) {
    case 'cama':
      caja(r.w, .3, r.d, M.madera, r.x, .15, r.z);
      caja(r.w - .06, .2, r.d - .06, M.cama, r.x, .4, r.z);
      caja(r.w - .04, .06, r.d * .6, M.cobija, r.x, .52, r.z + r.d * .2);
      caja(r.w, 1.0, .06, M.madera, r.x, .5, r.a.y + .03);
      caja(r.w * .8, .12, .3, M.blanco, r.x, .56, r.a.y + .25);
      break;
    case 'closet':
      caja(r.w, alto, r.d, M.maderaClara, r.x, alto / 2, r.z);
      break;
    case 'sofa':
      caja(r.w, .42, r.d, M.tela, r.x, .21, r.z);
      if (r.w > r.d) caja(r.w, .4, .18, M.tela, r.x, .6, r.a.y + .09);
      else caja(.18, .4, r.d, M.tela, r.b.x - .09, .6, r.z);
      break;
    case 'mesita': patas(r, alto, M.madera); break;
    case 'mesa':
    case 'escritorio':
      patas(r, alto, M.madera);
      if (tipo === 'mesa') {
        const n = r.d > 1.6 ? 3 : 2;
        for (let i = 0; i < n; i++) {
          const z = r.a.y + r.d * (i + .5) / n;
          caja(.42, .45, .42, M.maderaClara, r.a.x - .3, .225, z);
          caja(.42, .45, .42, M.maderaClara, r.b.x + .3, .225, z);
        }
      }
      break;
    case 'meson':
      caja(r.w, alto - .04, r.d, M.blanco, r.x, (alto - .04) / 2, r.z);
      caja(r.w + .02, .04, r.d + .02, M.meson, r.x, alto - .02, r.z);
      break;
    case 'chimenea':
      caja(r.w, alto, r.d, M.piedra, r.x, alto / 2, r.z);
      caja(r.w * .5, .7, .1, M.hollin, r.x, .45, r.a.y - .01, false);
      caja(r.w * .4, ALTO - alto, r.d * .7, M.piedra, r.x, alto + (ALTO - alto) / 2, r.z + r.d * .1);
      break;
    case 'sanitario':
    case 'lavamanos':
      caja(r.w, alto, r.d, M.blanco, r.x, alto / 2, r.z);
      break;
    case 'ducha':
      caja(r.w, .05, r.d, M.blanco, r.x, .025, r.z, false);
      choca = false;
      break;
    case 'escalera': {
      const pasos = 13;
      for (let i = 0; i < pasos; i++) {
        const h = (i + 1) * (ALTO - .2) / pasos, z = r.b.y - (i + .5) * r.d / pasos;
        caja(r.w, h, r.d / pasos, M.maderaClara, r.x, h / 2, z);
      }
      break;
    }
  }
  if (choca) cajas.push({ x1: Math.min(r.a.x, r.b.x), z1: Math.min(r.a.y, r.b.y), x2: Math.max(r.a.x, r.b.x), z2: Math.max(r.a.y, r.b.y) });
}

// ---------- Etiquetas de la maqueta ----------
for (const [texto, x, y] of ETIQUETAS) {
  const c = document.createElement('canvas'), g = c.getContext('2d');
  c.width = 512; c.height = 128;
  g.font = '600 58px "Segoe UI", system-ui, sans-serif';
  const ancho = g.measureText(texto).width + 60;
  g.fillStyle = 'rgba(16,38,64,.82)';
  g.beginPath(); g.roundRect((512 - ancho) / 2, 20, ancho, 88, 44); g.fill();
  g.fillStyle = '#fff'; g.textAlign = 'center'; g.textBaseline = 'middle';
  g.fillText(texto, 256, 66);
  const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace;
  const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: t, depthTest: false }));
  const p = W(x, y);
  s.position.set(p.x, ALTO + 1.2, p.y);
  s.scale.set(3.2, .8, 1);
  s.renderOrder = 10;
  etiquetas.add(s);
}

// Marcador de la persona en la maqueta
const marcador = new THREE.Group();
{
  const cuerpo = new THREE.Mesh(new THREE.CapsuleGeometry(.2, 1.0, 4, 12), new THREE.MeshStandardMaterial({ color: '#e0572a' }));
  cuerpo.position.y = .7; cuerpo.castShadow = true;
  const flecha = new THREE.Mesh(new THREE.ConeGeometry(.18, .4, 12), new THREE.MeshStandardMaterial({ color: '#e0572a' }));
  flecha.rotation.x = -Math.PI / 2; flecha.position.set(0, 1.2, -.35);
  marcador.add(cuerpo, flecha);
  escena.add(marcador);
}

// ---------- Persona y choques ----------
const yo = { pos: new THREE.Vector2(), giro: 0, cabeceo: 0 };
function ir(espacio) {
  const p = W(espacio.x, espacio.y);
  yo.pos.copy(p);
  yo.giro = -espacio.mira * Math.PI / 180;
  yo.cabeceo = 0;
}
function empujar(p) {
  for (let vuelta = 0; vuelta < 3; vuelta++) {
    for (const s of solidos) {
      const ab = s.b.clone().sub(s.a), t = THREE.MathUtils.clamp(p.clone().sub(s.a).dot(ab) / ab.lengthSq(), 0, 1);
      const q = s.a.clone().addScaledVector(ab, t), dif = p.clone().sub(q), d = dif.length(), min = RADIO + s.r;
      if (d < min) {
        if (d < 1e-6) dif.set(-ab.y, ab.x).normalize(); else dif.divideScalar(d);
        p.addScaledVector(dif, min - d);
      }
    }
    for (const c of cajas) {
      const qx = THREE.MathUtils.clamp(p.x, c.x1, c.x2), qz = THREE.MathUtils.clamp(p.y, c.z1, c.z2);
      const dx = p.x - qx, dz = p.y - qz, d = Math.hypot(dx, dz);
      if (d < RADIO) {
        if (d < 1e-6) { // adentro: salir por el lado más cercano
          const op = [[p.x - c.x1, -1, 0], [c.x2 - p.x, 1, 0], [p.y - c.z1, 0, -1], [c.z2 - p.y, 0, 1]].sort((u, v) => u[0] - v[0])[0];
          p.x += op[1] * (op[0] + RADIO); p.y += op[2] * (op[0] + RADIO);
        } else { p.x += dx / d * (RADIO - d); p.y += dz / d * (RADIO - d); }
      }
    }
  }
}

// ---------- Modos: recorrido y maqueta ----------
const orbita = new OrbitControls(camara, lienzo);
orbita.enableDamping = true;
orbita.maxPolarAngle = Math.PI * .47;
orbita.minDistance = 6; orbita.maxDistance = 70;
orbita.target.set(0, 0, 0);
let modo = 'recorrido';

function ponerModo(nuevo) {
  modo = nuevo;
  document.body.dataset.modo = modo;
  const maqueta = modo === 'maqueta';
  orbita.enabled = maqueta;
  techos.visible = !maqueta;
  etiquetas.visible = maqueta;
  marcador.visible = maqueta;
  escena.fog.near = maqueta ? 80 : 45;
  $('#btn-modo').textContent = maqueta ? 'Entrar a la casa' : 'Ver maqueta';
  if (maqueta) {
    if (document.pointerLockElement) document.exitPointerLock();
    camara.position.set(4, 19, 17);
    orbita.target.set(0, 0, 0);
    orbita.update();
  }
}

// ---------- Controles: teclado, ratón y pantalla táctil ----------
const teclas = new Set();
addEventListener('keydown', e => {
  if (e.target.tagName === 'SELECT') return;
  teclas.add(e.code);
  if (e.code === 'KeyM') ponerModo(modo === 'maqueta' ? 'recorrido' : 'maqueta');
});
addEventListener('keyup', e => teclas.delete(e.code));
addEventListener('blur', () => teclas.clear());

const esTactil = matchMedia('(pointer: coarse)').matches;
lienzo.addEventListener('click', () => {
  if (modo === 'recorrido' && !esTactil && !document.pointerLockElement) lienzo.requestPointerLock?.();
});
document.addEventListener('pointerlockchange', () => document.body.classList.toggle('bloqueado', !!document.pointerLockElement));
addEventListener('mousemove', e => {
  if (modo !== 'recorrido' || !document.pointerLockElement) return;
  girar(e.movementX * .0022, e.movementY * .0022);
});
function girar(dx, dy) {
  yo.giro -= dx;
  yo.cabeceo = THREE.MathUtils.clamp(yo.cabeceo - dy, -1.2, 1.2);
}

// Mirar arrastrando (dedo o ratón sin bloqueo)
let mirando = null;
lienzo.addEventListener('pointerdown', e => {
  if (modo !== 'recorrido' || document.pointerLockElement) return;
  if (e.pointerType === 'mouse' && !esTactil) return;
  mirando = { id: e.pointerId, x: e.clientX, y: e.clientY };
  lienzo.setPointerCapture(e.pointerId);
});
lienzo.addEventListener('pointermove', e => {
  if (!mirando || e.pointerId !== mirando.id) return;
  girar((e.clientX - mirando.x) * .006, (e.clientY - mirando.y) * .006);
  mirando.x = e.clientX; mirando.y = e.clientY;
});
const soltar = e => { if (mirando && e.pointerId === mirando.id) mirando = null; };
lienzo.addEventListener('pointerup', soltar);
lienzo.addEventListener('pointercancel', soltar);

// Palanca para caminar
const palanca = $('#palanca'), perilla = $('#perilla');
const mando = { x: 0, y: 0, id: null };
palanca.addEventListener('pointerdown', e => { mando.id = e.pointerId; palanca.setPointerCapture(e.pointerId); moverPalanca(e); });
palanca.addEventListener('pointermove', e => { if (e.pointerId === mando.id) moverPalanca(e); });
const soltarPalanca = e => {
  if (e.pointerId !== mando.id) return;
  mando.id = null; mando.x = mando.y = 0; perilla.style.transform = '';
};
palanca.addEventListener('pointerup', soltarPalanca);
palanca.addEventListener('pointercancel', soltarPalanca);
function moverPalanca(e) {
  const r = palanca.getBoundingClientRect(), radio = r.width / 2;
  let x = (e.clientX - r.left - radio) / radio, y = (e.clientY - r.top - radio) / radio;
  const l = Math.hypot(x, y); if (l > 1) { x /= l; y /= l; }
  mando.x = x; mando.y = y;
  perilla.style.transform = `translate(${x * radio * .6}px, ${y * radio * .6}px)`;
}

// ---------- Interfaz ----------
const lista = $('#ir-a');
for (const [i, e] of ESPACIOS.entries()) lista.add(new Option(e.nombre, i));
lista.addEventListener('change', () => {
  if (lista.value === '') return;
  ir(ESPACIOS[+lista.value]);
  ponerModo('recorrido');
  lista.value = '';
  lista.blur();
});
$('#btn-modo').addEventListener('click', () => ponerModo(modo === 'maqueta' ? 'recorrido' : 'maqueta'));
$('#btn-ayuda').addEventListener('click', () => $('#ayuda').showModal());
$('#cerrar-ayuda').addEventListener('click', () => $('#ayuda').close());
$('#empezar').addEventListener('click', () => { $('#bienvenida').hidden = true; });

// Mini plano: el plano original con la posición de la persona
const mini = $('#mini'), gm = mini.getContext('2d');
const imgPlano = new Image();
imgPlano.src = 'plano.webp';
const RECORTE = { x: 300, y: 30, w: 1640, h: 1180 };
function dibujarMini() {
  const w = mini.clientWidth, h = mini.clientHeight, k = devicePixelRatio || 1;
  if (mini.width !== Math.round(w * k)) { mini.width = Math.round(w * k); mini.height = Math.round(h * k); }
  gm.setTransform(k, 0, 0, k, 0, 0);
  gm.clearRect(0, 0, w, h);
  if (imgPlano.complete) gm.drawImage(imgPlano, RECORTE.x, RECORTE.y, RECORTE.w, RECORTE.h, 0, 0, w, h);
  const p = pxDe(yo.pos), x = (p.x - RECORTE.x) / RECORTE.w * w, y = (p.y - RECORTE.y) / RECORTE.h * h;
  gm.save(); gm.translate(x, y); gm.rotate(-yo.giro);
  gm.fillStyle = 'rgba(224,87,42,.28)';
  gm.beginPath(); gm.moveTo(0, 0); gm.arc(0, 0, 26, -Math.PI / 2 - .55, -Math.PI / 2 + .55); gm.closePath(); gm.fill();
  gm.fillStyle = '#e0572a'; gm.strokeStyle = '#fff'; gm.lineWidth = 2;
  gm.beginPath(); gm.arc(0, 0, 5.5, 0, Math.PI * 2); gm.fill(); gm.stroke();
  gm.restore();
}
mini.addEventListener('click', e => {
  const r = mini.getBoundingClientRect();
  const px = RECORTE.x + (e.clientX - r.left) / r.width * RECORTE.w, py = RECORTE.y + (e.clientY - r.top) / r.height * RECORTE.h;
  const f = piso(px, py);
  if (!f || f[4] === 'jardin') return;
  yo.pos.copy(W(px, py)); empujar(yo.pos);
  ponerModo('recorrido');
});

// ---------- Bucle ----------
function ajustar() {
  const w = innerWidth, h = innerHeight;
  render.setSize(w, h, false);
  camara.aspect = w / h;
  camara.fov = w < h ? 80 : 70;
  camara.updateProjectionMatrix();
}
addEventListener('resize', ajustar);
ajustar();

const reloj = new THREE.Timer();
const lugar = $('#lugar');
let ultimoLugar = '';
function cuadro() {
  reloj.update();
  const dt = Math.min(reloj.getDelta(), .05);
  if (modo === 'recorrido') {
    let ade = 0, lado = 0;
    if (teclas.has('KeyW') || teclas.has('ArrowUp')) ade += 1;
    if (teclas.has('KeyS') || teclas.has('ArrowDown')) ade -= 1;
    if (teclas.has('KeyD')) lado += 1;
    if (teclas.has('KeyA')) lado -= 1;
    if (teclas.has('ArrowLeft')) yo.giro += 1.8 * dt;
    if (teclas.has('ArrowRight')) yo.giro -= 1.8 * dt;
    ade -= mando.y; lado += mando.x;
    const l = Math.hypot(ade, lado);
    if (l > 0.05) {
      const vel = (teclas.has('ShiftLeft') || teclas.has('ShiftRight') ? 3.2 : 1.6) * Math.min(l, 1) / l;
      const fx = -Math.sin(yo.giro), fz = -Math.cos(yo.giro);
      const paso = Math.max(1, Math.ceil(vel * dt / .08));
      for (let i = 0; i < paso; i++) {
        yo.pos.x += (fx * ade - fz * lado) * vel * dt / paso;
        yo.pos.y += (fz * ade + fx * lado) * vel * dt / paso;
        empujar(yo.pos);
      }
    }
    camara.position.set(yo.pos.x, OJOS, yo.pos.y);
    camara.rotation.set(yo.cabeceo, yo.giro, 0);
  } else {
    orbita.update();
  }
  marcador.position.set(yo.pos.x, 0, yo.pos.y);
  marcador.rotation.y = yo.giro;

  const p = pxDe(yo.pos), f = piso(p.x, p.y);
  const nombre = modo === 'maqueta' ? 'Maqueta' : (f ? f[6] : 'Jardín');
  if (nombre !== ultimoLugar) { lugar.textContent = nombre; ultimoLugar = nombre; }
  dibujarMini();
  render.render(escena, camara);
  requestAnimationFrame(cuadro);
}

// Arranque: entrada principal mirando hacia adentro (o lo que pida la dirección, ej. ?maqueta)
ir(ESPACIOS.find(e => e.nombre === 'Entrada'));
document.body.classList.toggle('tactil', esTactil);
ponerModo(location.search.includes('maqueta') ? 'maqueta' : 'recorrido');
if (location.search.includes('sin-bienvenida')) $('#bienvenida').hidden = true;
const pedido = new URLSearchParams(location.search).get('ir');
if (pedido) { const e = ESPACIOS.find(e => e.nombre.toLowerCase() === pedido.toLowerCase()); if (e) ir(e); }
cuadro();
