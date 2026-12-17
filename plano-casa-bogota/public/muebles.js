// Plano Casa Bogotá · muebles y objetos
// Cada mueble se arma "mirando al frente" (+z) con la espalda en -z, y después se gira según la opción o.
// Al final todas las piezas se juntan por material para que el celular dibuje rápido.
import * as THREE from './vendor/three.min.js';
import { RoundedBoxGeometry, mergeGeometries } from './vendor/three.min.js';

const GIRO = { n: 0, s: Math.PI, e: -Math.PI / 2, o: Math.PI / 2 };

// ---------- Texturas dibujadas ----------
function lienzo(tam, dibujar, rep = 1) {
  const c = document.createElement('canvas');
  c.width = c.height = tam;
  dibujar(c.getContext('2d'), tam);
  const t = new THREE.CanvasTexture(c);
  t.wrapS = t.wrapT = THREE.RepeatWrapping;
  t.repeat.set(rep, rep);
  t.colorSpace = THREE.SRGBColorSpace;
  t.anisotropy = 4;
  return t;
}
const azar = (() => { let s = 7; return () => (s = (s * 16807) % 2147483647) / 2147483647; })();

const TEX = {
  tela: lienzo(128, (g, s) => {
    g.fillStyle = '#ffffff'; g.fillRect(0, 0, s, s);
    for (let y = 0; y < s; y += 2) { g.fillStyle = `rgba(0,0,0,${.04 + azar() * .05})`; g.fillRect(0, y, s, 1); }
    for (let x = 0; x < s; x += 2) { g.fillStyle = `rgba(0,0,0,${.03 + azar() * .04})`; g.fillRect(x, 0, 1, s); }
  }, 3),
  madera: lienzo(256, (g, s) => {
    g.fillStyle = '#ffffff'; g.fillRect(0, 0, s, s);
    for (let i = 0; i < 90; i++) {
      const x = azar() * s, a = .05 + azar() * .1;
      g.strokeStyle = `rgba(70,40,15,${a})`; g.lineWidth = .6 + azar() * 1.6;
      g.beginPath(); g.moveTo(x, 0);
      for (let y = 0; y <= s; y += 16) g.lineTo(x + Math.sin(y / 40 + i) * 3, y);
      g.stroke();
    }
  }, 1),
  piedra: lienzo(256, (g, s) => {
    g.fillStyle = '#9a9184'; g.fillRect(0, 0, s, s);
    const tonos = ['#8b8275', '#a69d90', '#7f776b', '#b1a89a', '#948b7e'];
    let y = 0;
    while (y < s) {
      const h = 22 + azar() * 22; let x = -azar() * 30;
      while (x < s) {
        const w = 30 + azar() * 40;
        g.fillStyle = tonos[Math.floor(azar() * tonos.length)];
        g.beginPath(); g.roundRect(x + 2, y + 2, w - 4, h - 4, 6); g.fill();
        x += w;
      }
      y += h;
    }
  }, 1),
  granito: lienzo(256, (g, s) => {
    g.fillStyle = '#2f2e2c'; g.fillRect(0, 0, s, s);
    for (let i = 0; i < 2500; i++) {
      g.fillStyle = ['#4a4844', '#1d1c1b', '#6b665e', '#8c857a'][i % 4];
      g.fillRect(azar() * s, azar() * s, 1 + azar() * 2, 1 + azar() * 2);
    }
  }, 2),
};
const TAPETES = ['#8c3b2e', '#3d5a73', '#6b7b4f', '#a6845c'].map((base, n) => lienzo(256, (g, s) => {
  g.fillStyle = base; g.fillRect(0, 0, s, s);
  g.strokeStyle = 'rgba(245,235,215,.75)'; g.lineWidth = 6; g.strokeRect(14, 14, s - 28, s - 28);
  g.lineWidth = 2; g.strokeRect(26, 26, s - 52, s - 52);
  g.fillStyle = 'rgba(245,235,215,.35)';
  for (let i = 0; i < 6; i++) for (let k = 0; k < 6; k++) {
    if (n % 2) { g.beginPath(); g.arc(48 + i * 32, 48 + k * 32, 6, 0, Math.PI * 2); g.fill(); }
    else { g.save(); g.translate(48 + i * 32, 48 + k * 32); g.rotate(Math.PI / 4); g.fillRect(-6, -6, 12, 12); g.restore(); }
  }
  for (let i = 0; i < 3000; i++) { g.fillStyle = `rgba(0,0,0,${azar() * .08})`; g.fillRect(azar() * s, azar() * s, 1, 2); }
}));
const ARTE = [
  ['#e8dcc6', '#c6553a', '#2f5d6b', '#e3b04b'],
  ['#20313f', '#d98c5f', '#e9e0cf', '#5d8a74'],
  ['#efe7da', '#355c7d', '#c06c84', '#f6b26b'],
].map(p => lienzo(256, (g, s) => {
  g.fillStyle = p[0]; g.fillRect(0, 0, s, s);
  for (let i = 0; i < 7; i++) {
    g.fillStyle = p[1 + (i % 3)]; g.globalAlpha = .55 + azar() * .4;
    if (i % 2) { g.beginPath(); g.arc(azar() * s, azar() * s, 20 + azar() * 70, 0, Math.PI * 2); g.fill(); }
    else g.fillRect(azar() * s, azar() * s, 30 + azar() * 120, 12 + azar() * 60);
  }
  g.globalAlpha = 1;
}));
const SOMBRA = (() => {
  const c = document.createElement('canvas'); c.width = c.height = 128;
  const g = c.getContext('2d');
  g.shadowColor = '#000'; g.shadowBlur = 22; g.shadowOffsetX = 1000;
  g.fillStyle = '#000'; g.fillRect(-1000 + 26, 26, 76, 76);
  return new THREE.CanvasTexture(c);
})();

// ---------- Materiales ----------
const est = (o) => new THREE.MeshStandardMaterial(o);
const MAT = {
  madera: est({ map: TEX.madera, color: '#8a5a36', roughness: .55 }),
  maderaClara: est({ map: TEX.madera, color: '#c8a27a', roughness: .6 }),
  maderaOscura: est({ map: TEX.madera, color: '#4e3424', roughness: .5 }),
  blanco: est({ color: '#f4f2ee', roughness: .35 }),
  lacado: est({ color: '#ece8e0', roughness: .4 }),
  porcelana: est({ color: '#fbfbf9', roughness: .12 }),
  sabana: est({ map: TEX.tela, color: '#f3efe6', roughness: 1 }),
  metal: est({ color: '#b9bcc0', roughness: .25, metalness: .9 }),
  negro: est({ color: '#1b1b1d', roughness: .3, metalness: .2 }),
  acero: est({ color: '#d4d6d8', roughness: .3, metalness: .7 }),
  granito: est({ map: TEX.granito, roughness: .25 }),
  piedra: est({ map: TEX.piedra, roughness: .95 }),
  hollin: est({ color: '#171412', roughness: 1 }),
  espejo: est({ color: '#dfe7ec', roughness: .02, metalness: 1 }),
  vidrio: est({ color: '#cfe3ea', roughness: .05, metalness: .2, transparent: true, opacity: .25, depthWrite: false }),
  pantalla: est({ color: '#1c2633', roughness: .2, emissive: '#2d4a66', emissiveIntensity: .6 }),
  luz: est({ color: '#fff3dc', emissive: '#ffd59a', emissiveIntensity: 1.4, roughness: 1, side: THREE.DoubleSide }),
  fuego: est({ color: '#ff9b3d', emissive: '#ff7a1a', emissiveIntensity: 2.5 }),
  terracota: est({ color: '#b5603b', roughness: .85 }),
  tierra: est({ color: '#3b2a1e', roughness: 1 }),
  hoja: est({ color: '#4f7a3a', roughness: .8, side: THREE.DoubleSide }),
  hojaArbol: est({ color: '#4f7a3a', roughness: 1, flatShading: true }),
  tronco: est({ color: '#6b4f34', roughness: 1 }),
  sombra: new THREE.MeshBasicMaterial({ color: '#000', alphaMap: SOMBRA, transparent: true, opacity: .5, depthWrite: false }),
};
const telas = new Map();
const tela = (color) => {
  if (!telas.has(color)) telas.set(color, est({ map: TEX.tela, color, roughness: .95 }));
  return telas.get(color);
};
const lisos = new Map();
const liso = (color, r = .7) => {
  const k = color + r;
  if (!lisos.has(k)) lisos.set(k, est({ color, roughness: r }));
  return lisos.get(k);
};
const tapetes = TAPETES.map(t => est({ map: t, roughness: 1 }));
const artes = ARTE.map(t => est({ map: t, roughness: .8 }));

// ---------- Geometrías ----------
const rb = (w, h, d, r = .03) => new RoundedBoxGeometry(w, h, d, 2, Math.max(.001, Math.min(r, w / 2 - .001, h / 2 - .001, d / 2 - .001)));
const bx = (w, h, d) => new THREE.BoxGeometry(w, h, d);
const cil = (a, b, h, n = 16, abierto = false) => new THREE.CylinderGeometry(a, b, h, n, 1, abierto);

export function crearMuebles({ W, MUEBLES, cajas, solidos }) {
  const todo = new THREE.Group();
  const luces = [];
  let g = todo;
  const pon = (geo, mat, x, y, z, rx = 0, ry = 0, rz = 0) => {
    const m = new THREE.Mesh(geo, mat);
    m.position.set(x, y, z); m.rotation.set(rx, ry, rz);
    g.add(m);
    return m;
  };
  // Sub-grupo con su propia posición y giro (sillas, hojas…)
  const sub = (x, y, z, ry, armar) => {
    const prev = g, s = new THREE.Group();
    s.position.set(x, y, z); s.rotation.y = ry;
    g = s; armar(); g = prev; g.add(s);
    return s;
  };
  // Choque: rectángulo local → caja en el mundo
  let grupoActual;
  const choque = (x, z, w, d) => {
    grupoActual.updateMatrix();
    const pts = [[x - w / 2, z - d / 2], [x + w / 2, z - d / 2], [x - w / 2, z + d / 2], [x + w / 2, z + d / 2]]
      .map(([a, b]) => new THREE.Vector3(a, 0, b).applyMatrix4(grupoActual.matrix));
    cajas.push({
      x1: Math.min(...pts.map(p => p.x)), x2: Math.max(...pts.map(p => p.x)),
      z1: Math.min(...pts.map(p => p.z)), z2: Math.max(...pts.map(p => p.z)),
    });
  };
  const sombra = (x, z, w, d) => { pon(new THREE.PlaneGeometry(w, d), MAT.sombra, x, .014, z, -Math.PI / 2); };

  // ---------- Piezas ----------
  function silla(x, z, ry) {
    sub(x, 0, z, ry, () => {
      for (const sx of [-1, 1]) for (const sz of [-1, 1]) pon(bx(.035, .45, .035), MAT.madera, sx * .19, .225, sz * .19);
      pon(rb(.44, .04, .44, .012), MAT.madera, 0, .46, 0);
      pon(rb(.4, .05, .38, .02), tela('#d8cbb3'), 0, .5, .01);
      pon(rb(.42, .4, .035, .012), MAT.madera, 0, .72, -.2, -.08);
      for (const sx of [-1, 1]) pon(bx(.035, .5, .035), MAT.madera, sx * .19, .7, -.2);
    });
  }
  function lamparaMesa(x, y, z) {
    pon(cil(.06, .08, .04), MAT.metal, x, y + .02, z);
    pon(cil(.01, .01, .22, 8), MAT.metal, x, y + .15, z);
    pon(cil(.09, .12, .17, 20, true), MAT.luz, x, y + .3, z);
  }
  function florero(x, y, z, alto = .25) {
    pon(cil(.05, .07, alto, 14), liso('#2f5d6b', .3), x, y + alto / 2, z);
    for (let i = 0; i < 4; i++) pon(new THREE.SphereGeometry(.05, 8, 6), MAT.hoja, x + (azar() - .5) * .08, y + alto + .05 + azar() * .06, z + (azar() - .5) * .08);
  }
  function puertas(w, h, y0, zFrente, ancho = .5, manijaY) {
    const n = Math.max(1, Math.round(w / ancho));
    for (let i = 1; i < n; i++) pon(bx(.006, h - .02, .006), MAT.negro, -w / 2 + i * w / n, y0 + h / 2, zFrente);
    for (let i = 0; i < n; i++) {
      const cx = -w / 2 + (i + .5) * w / n, lado = n === 1 ? 0 : (i % 2 ? -1 : 1);
      pon(bx(.015, .12, .02), MAT.metal, cx + lado * (w / n / 2 - .05), manijaY ?? y0 + h / 2, zFrente + .012);
    }
  }

  const ARMAR = {
    sofa(w, d, op, esSillon = false) {
      const t = tela(op.color || '#4a6f6c'), brazo = .16, sw = w - brazo * 2;
      for (const sx of [-1, 1]) for (const sz of [-1, 1]) pon(cil(.025, .018, .1, 8), MAT.maderaOscura, sx * (w / 2 - .08), .05, sz * (d / 2 - .08));
      pon(rb(w, .22, d, .04), t, 0, .21, 0);
      for (const sx of [-1, 1]) pon(rb(brazo, .5, d, .06), t, sx * (w / 2 - brazo / 2), .37, 0);
      pon(rb(sw + .02, .46, .18, .05), t, 0, .55, -d / 2 + .09);
      const n = Math.max(1, Math.round(sw / .7));
      for (let i = 0; i < n; i++) {
        const cx = -sw / 2 + (i + .5) * sw / n;
        pon(rb(sw / n - .015, .14, d - .2, .05), t, cx, .39, .1);
        pon(rb(sw / n - .03, .42, .15, .06), t, cx, .6, -d / 2 + .25, -.14);
      }
      if (!esSillon) for (const sx of [-1, 1])
        pon(rb(.38, .36, .11, .05), tela(sx < 0 ? '#e2c27c' : '#d9cdb8'), sx * (sw / 2 - .25), .62, -d / 2 + .38, -.3, 0, sx * .15);
    },
    sillon(w, d, op) { ARMAR.sofa(w, d, { color: op.color || '#c9b89c' }, true); },
    cama(w, d, op) {
      const sencilla = !!op.sencilla;
      for (const sx of [-1, 1]) for (const sz of [-1, 1]) pon(bx(.06, .1, .06), MAT.madera, sx * (w / 2 - .06), .05, sz * (d / 2 - .06));
      pon(rb(w, .26, d, .03), MAT.madera, 0, .23, 0);
      pon(rb(w - .04, .22, d - .06, .07), MAT.sabana, 0, .47, .02);
      pon(rb(w + .04, .1, d * .7, .04), tela(op.cobija || '#b5654a'), 0, .55, d / 2 - d * .35 + .01);
      pon(rb(w + .05, .06, .24, .03), MAT.sabana, 0, .6, d / 2 - d * .7 + .12);
      const np = sencilla ? 1 : 2, pw = (w - .14) / np;
      for (let i = 0; i < np; i++) pon(rb(pw - .04, .13, .34, .06), MAT.sabana, -w / 2 + .07 + (i + .5) * pw, .64, -d / 2 + .26, .2);
      pon(rb(w + .12, 1.05, .1, .04), tela('#d6cab6'), 0, .53, -d / 2 - .02);
      for (const sx of sencilla ? [-1] : [-1, 1]) {
        const x = sx * (w / 2 + .3);
        pon(rb(.44, .5, .4, .02), MAT.maderaClara, x, .25, -d / 2 + .21);
        pon(bx(.4, .006, .005), MAT.negro, x, .32, -d / 2 + .41);
        pon(bx(.1, .015, .02), MAT.metal, x, .4, -d / 2 + .42);
        lamparaMesa(x, .5, -d / 2 + .16);
        choque(x, -d / 2 + .21, .44, .4);
        sombra(x, -d / 2 + .21, .6, .55);
      }
    },
    closet(w, d, op, h) {
      pon(rb(w, h, d, .01), MAT.maderaClara, 0, h / 2, 0);
      pon(bx(w - .02, .08, .006), MAT.maderaOscura, 0, .04, d / 2 + .003);
      puertas(w, h - .1, .1, d / 2 + .003, .5, h * .48);
    },
    mesita(w, d, op, h) {
      pon(rb(w, .045, d, .015), MAT.madera, 0, h - .022, 0);
      pon(bx(w - .1, .02, d - .1), MAT.madera, 0, .12, 0);
      for (const sx of [-1, 1]) for (const sz of [-1, 1]) pon(bx(.04, h - .045, .04), MAT.maderaOscura, sx * (w / 2 - .05), (h - .045) / 2, sz * (d / 2 - .05));
      florero(0, h, 0, .18);
      pon(rb(.25, .04, .18, .01), liso('#c6553a', .8), w / 4, h + .02, -d / 6);
    },
    mesa(w, d, op, h) {
      pon(rb(w, .05, d, .015), MAT.madera, 0, h - .025, 0);
      for (const sx of [-1, 1]) for (const sz of [-1, 1]) pon(cil(.028, .018, h - .05, 10), MAT.maderaOscura, sx * (w / 2 - .08), (h - .05) / 2, sz * (d / 2 - .1));
      const n = Math.max(1, Math.floor(d / .62));
      for (let i = 0; i < n; i++) {
        const z = -d / 2 + (i + .5) * d / n;
        silla(-w / 2 - .22, z, Math.PI / 2);
        silla(w / 2 + .22, z, -Math.PI / 2);
      }
      if (d > 1.6) { silla(0, -d / 2 - .22, 0); silla(0, d / 2 + .22, Math.PI); }
      florero(0, h, 0, .22);
      choque(0, 0, w + .7, d + (d > 1.6 ? .7 : .1));
      sombra(0, 0, w + 1, d + 1);
      return 'sinChoque';
    },
    mesaRedonda(w, d, op, h) {
      const r = Math.min(w, d) / 2;
      pon(cil(r, r, .04, 40), MAT.madera, 0, h - .02, 0);
      pon(cil(.05, .06, h - .06, 12), MAT.maderaOscura, 0, (h - .06) / 2 + .03, 0);
      pon(cil(.25, .28, .03, 24), MAT.maderaOscura, 0, .015, 0);
      for (let i = 0; i < 4; i++) {
        const a = Math.PI / 4 + i * Math.PI / 2, R = r + .2;
        silla(Math.cos(a) * R, Math.sin(a) * R, Math.atan2(-Math.cos(a), -Math.sin(a)));
      }
      florero(0, h, 0, .16);
      choque(0, 0, (r + .4) * 2, (r + .4) * 2);
      sombra(0, 0, (r + .6) * 2, (r + .6) * 2);
      return 'sinChoque';
    },
    meson(w, d, op, h) {
      const fondo = d / 2 - .03;
      pon(bx(w, .1, d - .1), MAT.negro, 0, .05, -.05);
      pon(bx(w, h - .14, d - .04), MAT.lacado, 0, .1 + (h - .14) / 2, -.02);
      puertas(w, h - .18, .12, fondo, .6, h - .2);
      pon(rb(w + .02, .04, d + .02, .008), MAT.granito, 0, h - .02, 0);
      if (op.lavaplatos) {
        const x = op.estufa ? -w / 4 : 0;
        pon(bx(.56, .012, .42), MAT.acero, x, h + .004, .02);
        pon(bx(.48, .014, .34), MAT.negro, x, h + .006, .02);
        pon(cil(.015, .015, .26, 10), MAT.acero, x, h + .13, -d / 2 + .08);
        pon(cil(.012, .012, .2, 10), MAT.acero, x, h + .25, -d / 2 + .17, Math.PI / 2);
      }
      if (op.estufa) {
        const x = op.lavaplatos ? w / 4 : 0;
        pon(bx(.62, .012, .52), MAT.negro, x, h + .006, 0);
        for (const sx of [-1, 1]) for (const sz of [-1, 1]) {
          pon(cil(.075, .075, .008, 20), MAT.metal, x + sx * .15, h + .014, sz * .13);
          pon(cil(.045, .045, .01, 16), MAT.negro, x + sx * .15, h + .016, sz * .13);
        }
        if (op.alacenas) pon(bx(.7, .35, .45), MAT.acero, x, 1.95, -d / 2 + .23);
      }
      if (op.alacenas) {
        const ancho = op.estufa ? (w - .7) / 2 : w;
        const tramos = op.estufa ? [[-w / 2 + ancho / 2, ancho], [w / 2 - ancho / 2, ancho]] : [[0, w]];
        for (const [cx, aw] of tramos) {
          if (aw < .2) continue;
          sub(cx, 0, 0, 0, () => {
            pon(bx(aw, .72, .34), MAT.lacado, 0, 1.86, -d / 2 + .17);
            puertas(aw, .7, 1.51, -d / 2 + .345, .5, 1.58);
          });
        }
      }
      if (op.isla) { florero(-w / 4, h, 0, .2); pon(cil(.12, .1, .08, 20), MAT.maderaClara, w / 4, h + .04, 0); }
    },
    nevera(w, d, op, h) {
      pon(rb(w, h, d, .03), MAT.acero, 0, h / 2, 0);
      pon(bx(w - .02, .006, .006), MAT.negro, 0, h * .62, d / 2 + .001);
      for (const y of [h * .8, h * .4]) pon(rb(.025, .32, .035, .01), MAT.metal, w / 2 - .07, y, d / 2 + .02);
    },
    lavadora(w, d, op, h) {
      pon(rb(w, h, d, .02), MAT.blanco, 0, h / 2, 0);
      pon(bx(w - .04, .08, .01), liso('#c9ccd0', .4), 0, h - .07, d / 2 + .003);
      pon(cil(.16, .16, .02, 28), MAT.metal, 0, h * .45, d / 2 + .008, Math.PI / 2);
      pon(cil(.12, .12, .025, 28), op.secadora ? MAT.negro : liso('#3c4a55', .1), 0, h * .45, d / 2 + .012, Math.PI / 2);
    },
    escritorio(w, d, op, h) {
      pon(rb(w, .035, d, .01), MAT.maderaClara, 0, h - .018, 0);
      for (const sx of [-1, 1]) pon(bx(.03, h - .035, d - .04), MAT.maderaClara, sx * (w / 2 - .03), (h - .035) / 2, 0);
      pon(bx(w - .08, .35, .02), MAT.maderaClara, 0, h - .21, -d / 2 + .04);
      pon(bx(.33, .015, .23), MAT.metal, -.1, h + .008, .02);
      pon(bx(.33, .22, .01), MAT.pantalla, -.1, h + .12, -.1, -.25);
      lamparaMesa(w / 2 - .15, h, -d / 2 + .12);
      // Silla de oficina
      sub(0, 0, d / 2 + .35, Math.PI, () => {
        for (let i = 0; i < 5; i++) pon(bx(.3, .03, .04), MAT.negro, Math.cos(i * 1.2566) * .15, .03, Math.sin(i * 1.2566) * .15, 0, -i * 1.2566);
        pon(cil(.025, .025, .4, 10), MAT.metal, 0, .24, 0);
        pon(rb(.48, .08, .46, .03), tela('#3a3f45'), 0, .47, 0);
        pon(rb(.46, .52, .06, .03), tela('#3a3f45'), 0, .82, -.22, .08);
      });
      choque(0, d / 2 + .35, .55, .55);
      sombra(0, d / 2 + .35, .7, .7);
    },
    biblioteca(w, d, op, h) {
      for (const sx of [-1, 1]) pon(bx(.025, h, d), MAT.maderaOscura, sx * (w / 2 - .0125), h / 2, 0);
      pon(bx(w, h, .01), MAT.maderaOscura, 0, h / 2, -d / 2 + .005);
      const filas = 5;
      for (let i = 0; i <= filas; i++) pon(bx(w, .025, d), MAT.maderaOscura, 0, .02 + i * (h - .04) / filas, 0);
      const colores = ['#7d2f2a', '#2f4f6b', '#d1b37a', '#3f5d3a', '#e6dfd1', '#5a3a5e', '#b85c38'];
      for (let i = 0; i < filas; i++) {
        let x = -w / 2 + .04; const y0 = .035 + i * (h - .04) / filas, alto = (h - .04) / filas - .05;
        while (x < w / 2 - .12) {
          if (azar() < .12) { x += .08 + azar() * .1; continue; }
          const bw = .025 + azar() * .03, bh = alto * (.65 + azar() * .3);
          pon(bx(bw, bh, d * .75), liso(colores[Math.floor(azar() * colores.length)], .8), x + bw / 2, y0 + bh / 2, .02);
          x += bw + .003;
        }
      }
    },
    consola(w, d, op, h) {
      pon(rb(w, .035, d, .01), MAT.maderaOscura, 0, h - .018, 0);
      for (const sx of [-1, 1]) for (const sz of [-1, 1]) pon(cil(.012, .012, h - .035, 8), MAT.metal, sx * (w / 2 - .05), (h - .035) / 2, sz * (d / 2 - .04));
      florero(-w / 4, h, 0, .3);
      lamparaMesa(w / 3, h, 0);
    },
    bifet(w, d, op, h) {
      for (const sx of [-1, 1]) for (const sz of [-1, 1]) pon(cil(.02, .015, .12, 8), MAT.maderaOscura, sx * (w / 2 - .06), .06, sz * (d / 2 - .06));
      pon(rb(w, h - .12, d, .015), MAT.madera, 0, .12 + (h - .12) / 2, 0);
      puertas(w, h - .16, .14, d / 2 + .003, .45);
      florero(-w / 4, h, 0, .3);
      pon(cil(.14, .14, .02, 24), MAT.porcelana, w / 4, h + .01, 0);
    },
    sanitario(w, d) {
      const z0 = -d / 2;
      pon(rb(.38, .36, .17, .03), MAT.porcelana, 0, .6, z0 + .09);
      pon(rb(.4, .03, .19, .01), MAT.porcelana, 0, .795, z0 + .09);
      const taza = pon(cil(.18, .13, .38, 24), MAT.porcelana, 0, .19, z0 + .37);
      taza.scale.z = 1.25;
      const asiento = pon(cil(.19, .19, .035, 24), MAT.porcelana, 0, .4, z0 + .38);
      asiento.scale.z = 1.3;
    },
    lavamanos(w, d) {
      pon(bx(w, .78, d - .04), MAT.maderaClara, 0, .39, -.02);
      puertas(w, .66, .08, d / 2 - .04 + .003, .4);
      pon(rb(w + .02, .04, d, .01), MAT.porcelana, 0, .8, 0);
      pon(cil(.18, .14, .1, 28), MAT.porcelana, 0, .87, .02);
      pon(cil(.14, .12, .101, 28), liso('#e4e8ea', .15), 0, .871, .02);
      pon(cil(.012, .012, .22, 10), MAT.acero, 0, .93, -d / 2 + .06);
      pon(cil(.01, .01, .12, 10), MAT.acero, 0, 1.03, -d / 2 + .11, Math.PI / 2);
      pon(rb(Math.min(w, .65), .8, .02, .01), MAT.espejo, 0, 1.55, -d / 2 + .01);
      return 'sinChoque';
    },
    ducha(w, d) {
      pon(rb(w, .05, d, .01), MAT.porcelana, 0, .025, 0);
      pon(bx(w * .55, 1.9, .012), MAT.vidrio, -w * .225, 1.0, d / 2 - .01);
      pon(bx(.02, 1.9, .03), MAT.acero, -w / 2 + .01, 1.0, d / 2 - .01);
      pon(cil(.012, .012, .3, 8), MAT.acero, 0, 2.05, -d / 2 + .15, Math.PI / 2);
      pon(cil(.09, .07, .03, 20), MAT.acero, 0, 2.02, -d / 2 + .3);
      return 'sinChoque';
    },
    tina(w, d, op, h) {
      const e = .07, alto = h || .55;
      pon(rb(w, .06, d, .01), MAT.porcelana, 0, .03, 0);
      for (const sx of [-1, 1]) pon(rb(e, alto, d, .02), MAT.porcelana, sx * (w / 2 - e / 2), alto / 2, 0);
      for (const sz of [-1, 1]) pon(rb(w, alto, e, .02), MAT.porcelana, 0, alto / 2, sz * (d / 2 - e / 2));
      pon(cil(.012, .012, .18, 8), MAT.acero, -w / 2 + .2, alto + .09, -d / 2 + .05);
    },
    chimenea(w, d, op, h, ALTO) {
      pon(rb(w, h, d, .02), MAT.piedra, 0, h / 2, 0);
      pon(bx(w * .45, .6, .1), MAT.hollin, 0, .42, d / 2 - .04);
      pon(rb(w * .7, .08, .35, .01), liso('#5d574f', .9), 0, .04, d / 2 + .15);
      pon(rb(w + .1, .07, d + .1, .01), MAT.maderaOscura, 0, h + .035, 0);
      for (const r of [-.25, .25]) pon(cil(.05, .05, .42, 10), MAT.tronco, 0, .18, d / 2 - .1, 0, r, Math.PI / 2);
      for (const [x, s] of [[-.1, .9], [.06, 1.2], [.18, .8]]) pon(new THREE.ConeGeometry(.07 * s, .28 * s, 10), MAT.fuego, x, .26 + .14 * s, d / 2 - .1);
      pon(bx(w * .42, ALTO - h - .07, d * .7), MAT.piedra, 0, h + .07 + (ALTO - h - .07) / 2, -d * .1);
      for (const x of [-w * .32, w * .3]) florero(x, h + .07, 0, .2);
      luces.push({ x: 0, y: .5, z: d / 2 + .4, color: '#ff8a3a', intensidad: 2.2, distancia: 4 });
    },
    escalera(w, d, op, h, ALTO) {
      const pasos = 13;
      for (let i = 0; i < pasos; i++) {
        const alto = (i + 1) * (ALTO - .2) / pasos, z = d / 2 - (i + .5) * d / pasos;
        pon(bx(w, alto - .03, d / pasos), MAT.lacado, 0, (alto - .03) / 2, z);
        pon(rb(w, .035, d / pasos + .02, .008), MAT.madera, 0, alto - .015, z + .01);
      }
    },
    tapete(w, d, op, h, ALTO, n) {
      const m = pon(new THREE.PlaneGeometry(w, d), tapetes[n % tapetes.length], 0, .012, 0, -Math.PI / 2);
      m.userData.sinSombra = true;
      return 'nada';
    },
    cuadro(w, d, op, alto, ALTO, n) {
      pon(rb(w, alto, .04, .006), MAT.maderaOscura, 0, 1.55, -d / 2 + .02);
      pon(bx(w - .08, alto - .08, .012), artes[n % artes.length], 0, 1.55, -d / 2 + .045);
      return 'nada';
    },
  };
  ARMAR.maquina = (w, d, op, h) => {
    pon(rb(w, .035, d, .01), MAT.maderaClara, 0, h - .018, 0);
    for (const sx of [-1, 1]) pon(bx(.03, h - .035, d - .04), MAT.maderaClara, sx * (w / 2 - .03), (h - .035) / 2, 0);
    pon(rb(.42, .1, .2, .03), MAT.blanco, 0, h + .05, 0);
    pon(rb(.09, .24, .17, .03), MAT.blanco, .16, h + .2, 0);
    pon(rb(.42, .09, .16, .03), MAT.blanco, 0, h + .32, 0);
    pon(rb(.06, .16, .1, .02), MAT.blanco, -.18, h + .2, 0);
    pon(cil(.03, .03, .04, 12), liso('#c6553a', .6), .05, h + .39, 0);
    silla(0, d / 2 + .3, Math.PI);
    choque(0, d / 2 + .3, .5, .5);
    sombra(0, d / 2 + .3, .7, .7);
  };

  // ---------- Objetos de un solo punto ----------
  function mata(x, z) {
    sub(x, 0, z, azar() * 6, () => {
      pon(cil(.17, .13, .36, 18), MAT.terracota, 0, .18, 0);
      pon(cil(.16, .16, .02, 18), MAT.tierra, 0, .35, 0);
      for (let i = 0; i < 9; i++) {
        sub(0, .35, 0, i * 2.4 + azar(), () => {
          const hoja = pon(new THREE.SphereGeometry(.1, 10, 6), MAT.hoja, 0, .22 + azar() * .15, .12, .35 + azar() * .45);
          hoja.scale.set(.55, 2.2 + azar() * .8, .12);
        });
      }
    });
    cajas.push({ x1: x - .18, x2: x + .18, z1: z - .18, z2: z + .18 });
    sombra(x, z, .55, .55);
  }
  function lamparaPie(x, z) {
    pon(cil(.15, .16, .03, 24), MAT.negro, x, .015, z);
    pon(cil(.012, .012, 1.45, 8), MAT.negro, x, .74, z);
    pon(cil(.17, .22, .3, 24, true), MAT.luz, x, 1.55, z);
    luces.push({ x, y: 1.45, z, color: '#ffcf8f', intensidad: 1.2, distancia: 4, mundo: true });
    cajas.push({ x1: x - .16, x2: x + .16, z1: z - .16, z2: z + .16 });
    sombra(x, z, .45, .45);
  }
  function arbol(x, z, alto) {
    pon(cil(.08, .14, alto * .45, 8), MAT.tronco, x, alto * .225, z);
    for (let i = 0; i < 4; i++) {
      const r = alto * (.22 + azar() * .1);
      pon(new THREE.IcosahedronGeometry(r, 1), MAT.hojaArbol, x + (azar() - .5) * alto * .3, alto * (.55 + azar() * .3), z + (azar() - .5) * alto * .3);
    }
    solidos.push({ a: new THREE.Vector2(x, z), b: new THREE.Vector2(x, z + .001), r: .15 });
  }

  // ---------- Armar la lista ----------
  MUEBLES.forEach(([tipo, x1, y1, x2, y2, alto = 0, op = {}], n) => {
    g = todo;
    if (tipo === 'mata') { const p = W(x1, y1); mata(p.x, p.y); return; }
    if (tipo === 'lampara') { const p = W(x1, y1); lamparaPie(p.x, p.y); return; }
    if (tipo === 'arbol') { const p = W(x1, y1); arbol(p.x, p.y, alto); return; }
    const a = W(x1, y1), b = W(x2, y2);
    const ancho = Math.abs(b.x - a.x), fondo = Math.abs(b.y - a.y);
    const o = op.o || 'n', lateral = o === 'e' || o === 'o';
    const w = lateral ? fondo : ancho, d = lateral ? ancho : fondo;
    grupoActual = new THREE.Group();
    grupoActual.position.set((a.x + b.x) / 2, 0, (a.y + b.y) / 2);
    grupoActual.rotation.y = GIRO[o];
    todo.add(grupoActual);
    g = grupoActual;
    const armar = ARMAR[tipo];
    if (!armar) return;
    const r = armar(w, d, op, alto, 2.5, n);
    if (!r) { choque(0, 0, w, d); sombra(0, 0, w + .3, d + .3); }
    else if (r === 'sinChoque' && tipo !== 'mesa' && tipo !== 'mesaRedonda') sombra(0, 0, w + .2, d + .2);
    // las luces de la chimenea van en coordenadas del mueble
    for (const l of luces) if (!l.mundo && !l.listo) {
      grupoActual.updateMatrix();
      const v = new THREE.Vector3(l.x, l.y, l.z).applyMatrix4(grupoActual.matrix);
      Object.assign(l, { x: v.x, y: v.y, z: v.z, listo: true });
    }
  });

  // ---------- Juntar por material ----------
  todo.updateMatrixWorld(true);
  const porMaterial = new Map();
  todo.traverse(m => {
    if (!m.isMesh) return;
    let geo = m.geometry.clone().applyMatrix4(m.matrixWorld);
    if (geo.index) geo = geo.toNonIndexed();
    for (const k of Object.keys(geo.attributes)) if (!['position', 'normal', 'uv'].includes(k)) geo.deleteAttribute(k);
    if (!porMaterial.has(m.material)) porMaterial.set(m.material, []);
    porMaterial.get(m.material).push(geo);
  });
  const final = new THREE.Group();
  for (const [material, geos] of porMaterial) {
    const mesh = new THREE.Mesh(mergeGeometries(geos), material);
    const plano = material === MAT.sombra || tapetes.includes(material);
    mesh.castShadow = !plano && material !== MAT.vidrio && material !== MAT.luz;
    mesh.receiveShadow = material !== MAT.sombra;
    if (material === MAT.sombra) mesh.renderOrder = 1;
    if (material === MAT.vidrio) mesh.renderOrder = 2;
    final.add(mesh);
    geos.forEach(x => x.dispose());
  }
  return { grupo: final, luces, MAT };
}
