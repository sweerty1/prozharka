/* 3D-конструктор бургера (ФТ-3, ФТ-9) */
import { THREE, createStage, layerFor, stackOrder } from './burger3d.js';

const DATA = window.PZ_BUILDER;            // группы и ингредиенты из БД
const PZ = window.PZ;
const sel = new Map(Object.entries(DATA.preset || {}).map(([k, v]) => [+k, +v])); // id -> количество
const ingById = new Map();
DATA.groups.forEach(g => g.items.forEach(i => ingById.set(+i.id, { ...i, group: g.name, groupId: +g.id })));

const $ = (s) => document.querySelector(s);
const fmt = (n) => Math.round(n).toLocaleString('ru-RU') + ' ₽';

/* ---------- Список ингредиентов ---------- */
const box = $('#ingGroups');
box.innerHTML = DATA.groups.map(g => `
  <div class="group" data-group="${g.id}">
    <div class="group-head"><h3>${g.name}</h3><span class="rule" data-rule="${g.id}"></span></div>
    <div class="ing-list">${g.items.map(i => `
      <div class="ing ${i.available ? '' : 'off'}" data-ing="${i.id}">
        <div><div class="ing-name">${i.name}</div><div class="ing-meta">${Math.round(i.price)} ₽ · ${i.weight_g} г · ${i.calories} ккал${i.available ? '' : ' · нет в наличии'}</div></div>
        <div class="qty"><button type="button" data-d="-1" aria-label="Убрать">−</button><span>0</span><button type="button" data-d="1" aria-label="Добавить">+</button></div>
      </div>`).join('')}</div>
  </div>`).join('');

box.addEventListener('click', (e) => {
  const b = e.target.closest('button[data-d]'); if (!b) return;
  const card = b.closest('[data-ing]'); const id = +card.dataset.ing; const ing = ingById.get(id);
  const g = DATA.groups.find(x => +x.id === ing.groupId);
  let q = (sel.get(id) || 0) + +b.dataset.d;
  const groupCount = [...sel].filter(([k]) => ingById.get(k).groupId === ing.groupId).reduce((s, [, v]) => s + v, 0);
  if (+b.dataset.d > 0) {
    if (+g.max_select === 1) { // одиночный выбор — заменить
      [...sel.keys()].forEach(k => { if (ingById.get(k).groupId === ing.groupId) sel.delete(k); });
      q = 1;
    } else if (groupCount >= +g.max_select) { PZ.toast(`«${g.name}»: не больше ${g.max_select}`); return; }
    if (q > 3) { PZ.toast('Не больше 3 порций одного ингредиента'); return; }
  }
  if (q <= 0) sel.delete(id); else sel.set(id, q);
  update();
});

function check() {
  const errs = []; let price = DATA.base, cal = 0, weight = 0;
  for (const g of DATA.groups) {
    const n = [...sel].filter(([k]) => ingById.get(k).groupId === +g.id).reduce((s, [, v]) => s + v, 0);
    const rule = document.querySelector(`[data-rule="${g.id}"]`);
    rule.textContent = (+g.min_select ? `обязательно, ` : '') + `до ${g.max_select} · выбрано ${n}`;
    rule.classList.toggle('bad', n < +g.min_select);
    if (n < +g.min_select) errs.push(`Выберите: ${g.name.toLowerCase()}`);
  }
  for (const [id, q] of sel) { const i = ingById.get(id); price += i.price * q; cal += i.calories * q; weight += i.weight_g * q; }
  return { errs, price, cal, weight };
}

function update() {
  document.querySelectorAll('[data-ing]').forEach(c => {
    const q = sel.get(+c.dataset.ing) || 0;
    c.querySelector('.qty span').textContent = q; c.classList.toggle('on', q > 0);
  });
  const r = check();
  $('#bPrice').textContent = fmt(r.price);
  $('#bMeta').textContent = `${r.weight} г · ${r.cal} ккал`;
  $('#bErrors').textContent = r.errs.join(' · ');
  document.querySelectorAll('[data-need-valid]').forEach(b => b.disabled = r.errs.length > 0);
  rebuild();
}

/* ---------- 3D-сцена ---------- */
const canvas = $('#builder3d');
const st = createStage(canvas, { camPos: [0, 4.2, 12], fov: 34 });
const root = new THREE.Group(); st.scene.add(root);
const placed = new Map(); // ключ -> {obj, h, y, v, target, leaving}

function desired() {
  const list = [];
  const bunId = [...sel.keys()].find(k => ingById.get(k).group === 'Булочка');
  const bunMaker = bunId ? layerFor(ingById.get(bunId).name, 'Булочка') : null;
  if (bunMaker) list.push({ key: 'bun-bottom-' + bunId, make: bunMaker.bottom });
  const rest = [...sel].filter(([k]) => k !== bunId).map(([k, q]) => ({ ...ingById.get(k), q }))
    .sort((a, b) => stackOrder(a) - stackOrder(b) || a.id - b.id);
  for (const i of rest) for (let n = 0; n < i.q; n++) list.push({ key: `${i.id}#${n}`, make: layerFor(i.name, i.group) });
  if (bunMaker) list.push({ key: 'bun-top-' + bunId, make: bunMaker.top });
  return list;
}

function rebuild() {
  const want = desired(); const keys = new Set(want.map(w => w.key));
  for (const [k, p] of placed) if (!keys.has(k) && !p.leaving) p.leaving = true;
  let y = 0;
  for (const w of want) {
    let p = placed.get(w.key);
    if (!p || p.leaving) {
      if (p) { root.remove(p.obj); }
      const made = w.make();
      p = { obj: made.obj, h: made.h, y: y + 6, v: 0, leaving: false };
      root.add(p.obj); placed.set(w.key, p);
    }
    p.target = y; y += p.h;
  }
  root.userData.height = y;
}

// вращение мышью / пальцем
let rotY = .5, rotX = .15, drag = null, autoRot = true;
canvas.addEventListener('pointerdown', (e) => { drag = { x: e.clientX, y: e.clientY, ry: rotY, rx: rotX }; autoRot = false; canvas.setPointerCapture(e.pointerId); canvas.style.cursor = 'grabbing'; });
canvas.addEventListener('pointermove', (e) => { if (!drag) return; rotY = drag.ry + (e.clientX - drag.x) / 120; rotX = Math.max(-.2, Math.min(.7, drag.rx + (e.clientY - drag.y) / 300)); });
canvas.addEventListener('pointerup', () => { drag = null; canvas.style.cursor = 'grab'; setTimeout(() => autoRot = true, 2500); });

(function loop(now) {
  for (const [k, p] of placed) {
    if (p.leaving) {
      p.obj.position.y += .25; p.obj.scale.multiplyScalar(.9);
      if (p.obj.scale.x < .05) { root.remove(p.obj); placed.delete(k); }
      continue;
    }
    if (p.y > p.target) { p.v += .03; p.y = Math.max(p.target, p.y - p.v); if (p.y === p.target) { p.bounce = p.v > .15 ? .25 : 0; p.v = 0; } }
    else p.y += (p.target - p.y) * .2;
    if (p.bounce) { p.bounce *= .85; if (p.bounce < .01) p.bounce = 0; }
    p.obj.position.y = p.y + (p.bounce ? Math.sin(now / 40) * p.bounce * .2 : 0);
    p.obj.scale.setScalar(1);
  }
  const h = root.userData.height || 0;
  root.position.y = -h / 2 + 1.3;
  if (autoRot) rotY += .004;
  root.rotation.y = rotY; root.rotation.x = rotX;
  // в узком (вертикальном) окне отодвигаем камеру, чтобы бургер помещался по ширине
  st.camera.position.z = (11 + Math.max(0, h - 3) * 1.2) / Math.min(1, st.camera.aspect * 1.05);
  st.fire.intensity = 14 + Math.sin(now / 80) * 3;
  st.renderer.render(st.scene, st.camera);
  requestAnimationFrame(loop);
})(performance.now());

/* ---------- Действия ---------- */
const items = () => Object.fromEntries(sel);
$('#bToCart').addEventListener('click', () => {
  PZ.cart.addCustom($('#bName').value.trim() || 'Мой бургер', items());
  PZ.toast('Ваш бургер в корзине');
});
$('#bSave')?.addEventListener('click', async () => {
  const r = await PZ.api('save_recipe', { name: $('#bName').value.trim(), items: items() });
  if (!r.ok) { PZ.toast(r.error || 'Ошибка'); return; }
  const link = location.origin + '/builder?r=' + r.token;
  $('#bShare').innerHTML = `Рецепт сохранён. Ссылка: <a href="${link}">${link}</a>`;
  try { await navigator.clipboard.writeText(link); PZ.toast('Ссылка скопирована'); } catch { PZ.toast('Рецепт сохранён'); }
});
$('#bReset').addEventListener('click', () => { sel.clear(); update(); });

update();
