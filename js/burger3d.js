/* 3D-модель бургера: слои строятся процедурно средствами Three.js (без внешних моделей) */
import * as THREE from './vendor/three.module.min.js';

export { THREE };

const wrap = (m) => { const g = new THREE.Group(); g.add(m); return g; };
const mat = (color, o = {}) => new THREE.MeshStandardMaterial({ color, roughness: .62, metalness: 0, ...o });

function noisy(geo, amount, seed = 1) {
  const p = geo.attributes.position, v = new THREE.Vector3();
  for (let i = 0; i < p.count; i++) {
    v.fromBufferAttribute(p, i);
    const n = Math.sin(v.x * 7.1 * seed + v.z * 5.3) * Math.cos(v.z * 6.7 - v.x * 3.1 * seed);
    const r = Math.hypot(v.x, v.z);
    if (r > 0.01) { const k = 1 + n * amount; v.x *= k; v.z *= k; }
    v.y += n * amount * .4;
    p.setXYZ(i, v.x, v.y, v.z);
  }
  geo.computeVertexNormals();
  return geo;
}

// ---------- булочки ----------
function bun(top, color = 0xc8833a, seeds = true) {
  const g = new THREE.Group();
  const pts = [];
  if (top) {
    for (let i = 0; i <= 24; i++) { const a = i / 24 * Math.PI / 2; pts.push(new THREE.Vector2(Math.cos(a) * 1.75 + .001, Math.sin(a) * 1.05)); }
    pts.reverse(); pts.push(new THREE.Vector2(1.75, -.05)); pts.push(new THREE.Vector2(0, -.05));
  } else {
    pts.push(new THREE.Vector2(0, 0), new THREE.Vector2(1.6, 0), new THREE.Vector2(1.74, .12), new THREE.Vector2(1.76, .3), new THREE.Vector2(1.7, .42), new THREE.Vector2(0, .42));
  }
  const geo = new THREE.LatheGeometry(pts.map(p => new THREE.Vector2(Math.max(p.x, 0), p.y)), 64);
  const m = new THREE.Mesh(geo, mat(color, { roughness: .55, side: THREE.DoubleSide }));
  // светлая мякоть на срезе
  const crumb = new THREE.Mesh(new THREE.CircleGeometry(1.68, 64), mat(0xf1d7a2, { roughness: .9 }));
  crumb.rotation.x = top ? Math.PI / 2 : -Math.PI / 2;
  crumb.position.y = top ? -.051 : .421;
  g.add(m, crumb);
  if (top && seeds) {
    const sg = new THREE.SphereGeometry(.045, 8, 6); sg.scale(1, .45, 2.1);
    const inst = new THREE.InstancedMesh(sg, mat(0xf6ead0, { roughness: .4 }), 90);
    const d = new THREE.Object3D();
    for (let i = 0; i < 90; i++) {
      const a = Math.random() * Math.PI * 2, r = Math.sqrt(Math.random()) * 1.45, h = Math.sqrt(Math.max(0, 1 - (r / 1.75) ** 2)) * 1.05;
      d.position.set(Math.cos(a) * r, h + .01, Math.sin(a) * r);
      d.lookAt(0, -3, 0); d.rotateZ(Math.random() * 3);
      d.updateMatrix(); inst.setMatrixAt(i, d.matrix);
    }
    g.add(inst);
  }
  return { obj: g, h: top ? 1.1 : .42 };
}

// ---------- котлета ----------
function patty(color = 0x4a2614) {
  const geo = noisy(new THREE.CylinderGeometry(1.62, 1.62, .42, 64, 4), .045, 1.3);
  const m = new THREE.Mesh(geo, mat(color, { roughness: .85 }));
  m.position.y = .21;
  const g = new THREE.Group(); g.add(m);
  // следы гриля
  for (let i = -2; i <= 2; i++) {
    const s = new THREE.Mesh(new THREE.BoxGeometry(2.6 - Math.abs(i) * .4, .01, .09), mat(0x1c0e06, { roughness: 1 }));
    s.position.set(0, .425, i * .5); s.rotation.y = .5; g.add(s);
  }
  return { obj: g, h: .42 };
}

// ---------- сыр: квадрат со свисающими углами ----------
function cheese(color = 0xf2a81d) {
  const geo = new THREE.PlaneGeometry(3.3, 3.3, 30, 30); geo.rotateX(-Math.PI / 2); geo.rotateY(Math.PI / 4);
  const p = geo.attributes.position;
  for (let i = 0; i < p.count; i++) {
    const x = p.getX(i), z = p.getZ(i), r = Math.hypot(x, z);
    if (r > 1.55) p.setY(i, -((r - 1.55) ** 1.6) * .75);
  }
  geo.computeVertexNormals();
  const m = new THREE.Mesh(geo, mat(color, { roughness: .35, side: THREE.DoubleSide, emissive: color, emissiveIntensity: .05 }));
  m.position.y = .03;
  return { obj: wrap(m), h: .06 };
}

// ---------- салат: волнистый лист ----------
function lettuce(color = 0x6aa53a) {
  const geo = new THREE.CircleGeometry(1.95, 80, 0, Math.PI * 2); geo.rotateX(-Math.PI / 2);
  const p = geo.attributes.position;
  for (let i = 0; i < p.count; i++) {
    const x = p.getX(i), z = p.getZ(i), r = Math.hypot(x, z), a = Math.atan2(z, x);
    const k = r / 1.95;
    p.setY(i, Math.sin(a * 11) * .1 * k + Math.cos(a * 5) * .05 * k - k * k * .18);
    const w = 1 + Math.sin(a * 9) * .06 * k; p.setX(i, x * w); p.setZ(i, z * w);
  }
  geo.computeVertexNormals();
  const m = new THREE.Mesh(geo, mat(color, { roughness: .5, side: THREE.DoubleSide }));
  m.position.y = .2;
  return { obj: wrap(m), h: .12 };
}

// ---------- кружочки (томат, огурец, халапеньо, шампиньоны) ----------
function slices(kind) {
  const g = new THREE.Group();
  const cfg = {
    tomato: { r: .72, h: .16, c: 0xc9301d, inner: 0xe5583e, n: 3, d: .82 },
    pickle: { r: .42, h: .07, c: 0x4f7a26, inner: 0xa9c36a, n: 6, d: 1.0 },
    jalapeno: { r: .26, h: .06, c: 0x2f7a2a, inner: 0xcfe08a, n: 8, d: 1.05, ring: true },
    mushroom: { r: .45, h: .12, c: 0x8a6a4a, inner: 0xd9c4a4, n: 6, d: 1.0 },
  }[kind];
  for (let i = 0; i < cfg.n; i++) {
    const a = i / cfg.n * Math.PI * 2 + .3;
    const s = new THREE.Group();
    const side = new THREE.Mesh(cfg.ring ? new THREE.TorusGeometry(cfg.r, .07, 10, 24) : new THREE.CylinderGeometry(cfg.r, cfg.r, cfg.h, 32), mat(cfg.c, { roughness: .4 }));
    if (cfg.ring) side.rotation.x = Math.PI / 2;
    s.add(side);
    if (!cfg.ring) {
      const top = new THREE.Mesh(new THREE.CircleGeometry(cfg.r * .9, 32), mat(cfg.inner, { roughness: .45 }));
      top.rotation.x = -Math.PI / 2; top.position.y = cfg.h / 2 + .002; s.add(top);
    }
    s.position.set(Math.cos(a) * cfg.d, cfg.h / 2, Math.sin(a) * cfg.d);
    s.rotation.set((Math.random() - .5) * .1, Math.random() * 3, (Math.random() - .5) * .1);
    g.add(s);
  }
  return { obj: g, h: cfg.ring ? .14 : cfg.h };
}

// ---------- кольца лука ----------
function onion(kind) {
  const g = new THREE.Group();
  const cfg = {
    red: { c: 0x9c4f8f, tube: .05, n: 5, r: [.35, .5] },
    caramel: { c: 0x8a4e1c, tube: .06, n: 9, r: [.25, .45] },
    rings: { c: 0xd49a3a, tube: .16, n: 3, r: [.45, .55] },
  }[kind];
  for (let i = 0; i < cfg.n; i++) {
    const r = cfg.r[0] + Math.random() * (cfg.r[1] - cfg.r[0]);
    const t = new THREE.Mesh(noisy(new THREE.TorusGeometry(r, cfg.tube, 12, 40), kind === 'rings' ? .05 : .02), mat(cfg.c, { roughness: kind === 'rings' ? .8 : .45 }));
    const a = i / cfg.n * Math.PI * 2;
    const d = kind === 'rings' ? 1.0 : Math.random() * 1.1;
    t.rotation.x = Math.PI / 2 + (Math.random() - .5) * .3;
    t.position.set(Math.cos(a) * d, cfg.tube, Math.sin(a) * d);
    g.add(t);
  }
  return { obj: g, h: cfg.tube * 2 };
}

// ---------- бекон: волнистые полоски ----------
function bacon() {
  const g = new THREE.Group();
  for (let k = 0; k < 2; k++) {
    const geo = new THREE.PlaneGeometry(3.2, .55, 40, 4); geo.rotateX(-Math.PI / 2);
    const p = geo.attributes.position;
    for (let i = 0; i < p.count; i++) p.setY(i, Math.sin(p.getX(i) * 4) * .07);
    geo.computeVertexNormals();
    const m = new THREE.Mesh(geo, mat(0x8e2f1c, { roughness: .5, side: THREE.DoubleSide }));
    m.position.set(0, .08, (k - .5) * .7); m.rotation.y = k * .25;
    g.add(m);
  }
  return { obj: g, h: .16 };
}

// ---------- яйцо ----------
function egg() {
  const g = new THREE.Group();
  const w = new THREE.Mesh(noisy(new THREE.CylinderGeometry(1.5, 1.5, .08, 48), .08), mat(0xfaf6ec, { roughness: .4 }));
  const y = new THREE.Mesh(new THREE.SphereGeometry(.5, 32, 16, 0, Math.PI * 2, 0, Math.PI / 2), mat(0xf6a90f, { roughness: .25 }));
  y.scale.y = .45; y.position.y = .04; w.position.y = .04;
  g.add(w, y);
  return { obj: g, h: .16 };
}

// ---------- соус: растекающаяся капля ----------
function sauce(color) {
  const geo = new THREE.CircleGeometry(1.55, 64); geo.rotateX(-Math.PI / 2);
  const p = geo.attributes.position;
  for (let i = 0; i < p.count; i++) {
    const x = p.getX(i), z = p.getZ(i), a = Math.atan2(z, x), r = Math.hypot(x, z);
    const k = 1 + Math.sin(a * 7) * .08 + Math.sin(a * 3) * .06;
    p.setX(i, x * k); p.setZ(i, z * k); p.setY(i, -((r / 1.55) ** 4) * .05);
  }
  geo.computeVertexNormals();
  const m = new THREE.Mesh(geo, mat(color, { roughness: .15, metalness: .05 }));
  m.position.y = .045;
  return { obj: wrap(m), h: .04 };
}

/* Вид ингредиента по названию (названия совпадают с таблицей ingredients) */
export function layerFor(name, group) {
  const n = (name || '').toLowerCase();
  if (group === 'Булочка') {
    const c = n.includes('чёрн') ? 0x2a2520 : n.includes('цельно') ? 0x9a6a3a : n.includes('глютен') ? 0xd8a860 : 0xc8833a;
    return { bottom: () => bun(false, c), top: () => bun(true, c, !n.includes('глютен')) };
  }
  if (group === 'Котлета') return () => patty(n.includes('кур') ? 0xb07a3a : n.includes('растит') ? 0x5a3a22 : n.includes('смэш') ? 0x3d1f10 : 0x4a2614);
  if (group === 'Сыр') return () => cheese(n.includes('дор') ? 0xe9e4d4 : n.includes('моцар') ? 0xf5f0e2 : n.includes('сулугун') ? 0xd9a64a : 0xf2a81d);
  if (n.includes('салат')) return () => lettuce();
  if (n.includes('томат')) return () => slices('tomato');
  if (n.includes('огур')) return () => slices('pickle');
  if (n.includes('халап')) return () => slices('jalapeno');
  if (n.includes('шампин')) return () => slices('mushroom');
  if (n.includes('карамел')) return () => onion('caramel');
  if (n.includes('кольц')) return () => onion('rings');
  if (n.includes('лук')) return () => onion('red');
  if (n.includes('бекон')) return () => bacon();
  if (n.includes('яйц')) return () => egg();
  if (group === 'Соус') {
    const c = n.includes('барбек') ? 0x5a1c0c : n.includes('трюф') ? 0xeee2c2 : n.includes('сыр') ? 0xf0b43a : n.includes('чили') ? 0xb8240f : 0xe8873a;
    return () => sauce(c);
  }
  return () => sauce(0xccaa66);
}

/* Порядок слоёв снизу вверх */
const ORDER = { 'Соус': 1, 'салат': 2, 'Котлета': 3, 'Сыр': 4, 'Добавки': 5, 'Овощи': 6 };
export function stackOrder(item) {
  if (item.group === 'Овощи' && item.name.toLowerCase().includes('салат')) return ORDER['салат'];
  return ORDER[item.group] ?? 6;
}

/* Сцена с освещением «золотой час» */
export function createStage(canvas, { fov = 32, camPos = [0, 3.2, 11] } = {}) {
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
  renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.15;
  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(fov, 1, .1, 100);
  camera.position.set(...camPos); camera.lookAt(0, 1.4, 0);

  scene.add(new THREE.HemisphereLight(0xffe7c2, 0x1a1208, 1.1));
  const key = new THREE.DirectionalLight(0xffd9a0, 2.6); key.position.set(4, 8, 6); scene.add(key);
  const rim = new THREE.PointLight(0xd6aa55, 40, 30); rim.position.set(-5, 3, -4); scene.add(rim);
  const fire = new THREE.PointLight(0xff6a2a, 18, 14); fire.position.set(0, -1.5, 3); scene.add(fire);

  // мягкая тень-пятно
  const c = document.createElement('canvas'); c.width = c.height = 128;
  const g = c.getContext('2d'); const gr = g.createRadialGradient(64, 64, 0, 64, 64, 64);
  gr.addColorStop(0, 'rgba(0,0,0,.65)'); gr.addColorStop(1, 'rgba(0,0,0,0)'); g.fillStyle = gr; g.fillRect(0, 0, 128, 128);
  const shadow = new THREE.Mesh(new THREE.PlaneGeometry(6, 6), new THREE.MeshBasicMaterial({ map: new THREE.CanvasTexture(c), transparent: true, depthWrite: false }));
  shadow.rotation.x = -Math.PI / 2; shadow.position.y = -.01; scene.add(shadow);

  function resize() {
    const w = canvas.clientWidth, h = canvas.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false); camera.aspect = w / h; camera.updateProjectionMatrix();
  }
  resize(); new ResizeObserver(resize).observe(canvas);
  return { renderer, scene, camera, fire, rim, shadow };
}

/* Классический бургер для главной страницы */
export function classicBurger() {
  const parts = [
    ['Нижняя булочка', bun(false)], ['Соус', sauce(0xe8873a)], ['Салат', lettuce()], ['Котлета', patty()],
    ['Сыр', cheese()], ['Бекон', bacon()], ['Томат', slices('tomato')], ['Лук', onion('red')],
    ['Огурец', slices('pickle')], ['Верхняя булочка', bun(true)],
  ];
  const group = new THREE.Group(); let y = 0; const layers = [];
  for (const [label, p] of parts) {
    p.obj.position.y = y; p.base = y; group.add(p.obj); layers.push({ label, ...p }); y += p.h;
  }
  return { group, layers, height: y };
}
