/* Главная: 3D-бургер в первом экране и «анатомия» с разлётом слоёв при прокрутке */
import { createStage, classicBurger } from './burger3d.js';

const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
const mouse = { x: 0, y: 0 };
addEventListener('pointermove', (e) => { mouse.x = e.clientX / innerWidth - .5; mouse.y = e.clientY / innerHeight - .5; });

/* ---------- Первый экран ---------- */
const heroCanvas = document.getElementById('hero3d');
if (heroCanvas) {
  const st = createStage(heroCanvas, { camPos: [0, 3.6, 10.5] });
  const b = classicBurger();
  b.group.position.y = -b.height / 2 + .9;
  st.scene.add(b.group);
  // при загрузке слои падают сверху по очереди
  b.layers.forEach((l, i) => { l.drop = reduce ? 0 : 7; l.v = 0; l.delay = i * .13; });
  let t0 = performance.now();
  (function loop(now) {
    const t = (now - t0) / 1000;
    b.layers.forEach((l) => {
      if (t > l.delay && (l.drop > 0 || l.v !== 0)) {
        l.v += .022; l.drop -= l.v;
        if (l.drop <= 0) { l.drop = 0; l.v = l.v > .08 ? -l.v * .28 : 0; }
      }
      const wave = reduce ? 0 : Math.sin(t * 1.6 + l.base * 2) * .03;
      l.obj.position.y = l.base + l.drop + wave;
    });
    b.group.rotation.y = t * .35 + mouse.x * .8;
    b.group.rotation.x = .12 + mouse.y * .25;
    b.group.position.y = -b.height / 2 + .9 + Math.sin(t * 1.2) * .08;
    // на узком экране отодвигаем камеру, чтобы бургер помещался по ширине
    st.camera.position.set(0, 3.6, 10.5).multiplyScalar(1 / Math.min(1, st.camera.aspect * 1.1));
    st.camera.lookAt(0, 1.4, 0);
    st.fire.intensity = 16 + Math.sin(t * 9) * 3 + Math.random() * 3;
    st.renderer.render(st.scene, st.camera);
    requestAnimationFrame(loop);
  })(t0);
}

/* ---------- Анатомия: разлёт слоёв по прокрутке ---------- */
const anaCanvas = document.getElementById('anatomy3d');
if (anaCanvas) {
  const st = createStage(anaCanvas, { camPos: [6.5, 4.5, 9.5], fov: 36 });
  const b = classicBurger();
  st.scene.add(b.group);
  const items = [...document.querySelectorAll('.layer-list li')];
  let progress = 0;
  if (window.gsap && window.ScrollTrigger) {
    ScrollTrigger.create({
      trigger: '.anatomy', start: 'top top', end: 'bottom bottom', scrub: true,
      onUpdate: (s) => { progress = s.progress; }
    });
  }
  let cur = 0;
  (function loop(now) {
    cur += (progress - cur) * .08;
    // 0..0.5 — разлёт, 0.5..0.8 — пауза, 0.8..1 — сборка
    const spread = cur < .5 ? cur / .5 : cur < .8 ? 1 : 1 - (cur - .8) / .2;
    const ease = spread < .5 ? 2 * spread * spread : 1 - (-2 * spread + 2) ** 2 / 2;
    b.layers.forEach((l, i) => {
      l.obj.position.y = l.base + i * .5 * ease;
      l.obj.rotation.y = ease * (i % 2 ? .4 : -.4);
    });
    b.group.position.y = -(b.height + b.layers.length * .5 * ease) / 2 + 1.2;
    b.group.rotation.y = now / 4000 + cur * 2;
    const active = Math.min(items.length - 1, Math.floor(cur / .8 * items.length));
    items.forEach((li, i) => li.classList.toggle('on', i <= active));
    st.camera.position.set(6.5, 4.5, 9.5).multiplyScalar(1 / Math.min(1, st.camera.aspect * 1.1));
    st.camera.lookAt(0, 1.4, 0);
    st.fire.intensity = 14 + Math.sin(now / 90) * 3;
    st.renderer.render(st.scene, st.camera);
    requestAnimationFrame(loop);
  })(performance.now());
}
