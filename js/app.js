/* Прожарка: общие эффекты и корзина */
(function () {
  'use strict';
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const PZ = window.PZ = window.PZ || {};
  PZ.csrf = document.querySelector('meta[name="csrf"]')?.content || '';

  /* ---------- Частицы: искры, угольки и дым ---------- */
  const cv = document.getElementById('embers');
  if (cv && !reduce) {
    const ctx = cv.getContext('2d');
    let W, H, parts = [];
    const dpr = Math.min(devicePixelRatio || 1, 2);
    const resize = () => { W = cv.width = innerWidth * dpr; H = cv.height = innerHeight * dpr; };
    resize(); addEventListener('resize', resize);
    const spawn = (smoke) => ({
      x: Math.random() * W, y: H + 20 * dpr,
      vx: (Math.random() - .5) * .4 * dpr, vy: -(smoke ? .3 + Math.random() * .4 : .6 + Math.random() * 1.6) * dpr,
      r: smoke ? (30 + Math.random() * 60) * dpr : (0.6 + Math.random() * 1.8) * dpr,
      life: 0, max: smoke ? 600 + Math.random() * 400 : 260 + Math.random() * 260, smoke,
      hue: 28 + Math.random() * 18, wob: Math.random() * 6.28
    });
    for (let i = 0; i < 70; i++) { const p = spawn(false); p.y = Math.random() * H; parts.push(p); }
    let scrollBoost = 0;
    addEventListener('scroll', () => { scrollBoost = Math.min(scrollBoost + 1.5, 12); }, { passive: true });
    (function tick() {
      ctx.clearRect(0, 0, W, H);
      if (parts.length < 110 + scrollBoost * 4) parts.push(spawn(Math.random() < .08));
      scrollBoost *= .96;
      for (let i = parts.length - 1; i >= 0; i--) {
        const p = parts[i];
        p.life++; p.wob += .03;
        p.x += p.vx + Math.sin(p.wob) * .3 * dpr; p.y += p.vy * (1 + scrollBoost * .05);
        const k = 1 - p.life / p.max;
        if (k <= 0 || p.y < -100) { parts.splice(i, 1); continue; }
        if (p.smoke) {
          const g = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r);
          g.addColorStop(0, `rgba(120,105,90,${.05 * k})`); g.addColorStop(1, 'rgba(120,105,90,0)');
          ctx.fillStyle = g; ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, 7); ctx.fill();
        } else {
          ctx.fillStyle = `hsla(${p.hue},95%,${55 + 20 * k}%,${k})`;
          ctx.shadowColor = `hsla(${p.hue},100%,60%,${k})`; ctx.shadowBlur = 12 * dpr;
          ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, 7); ctx.fill(); ctx.shadowBlur = 0;
        }
      }
      requestAnimationFrame(tick);
    })();
  }

  /* ---------- Свечение за курсором ---------- */
  const glow = document.querySelector('.cursor-glow');
  if (glow && matchMedia('(pointer:fine)').matches) {
    addEventListener('pointermove', (e) => { glow.style.left = e.clientX + 'px'; glow.style.top = e.clientY + 'px'; });
  }

  /* ---------- Мобильное меню ---------- */
  document.querySelector('[data-nav-toggle]')?.addEventListener('click', () => document.getElementById('mainNav').classList.toggle('open'));

  /* ---------- Уведомление ---------- */
  PZ.toast = (msg) => {
    let t = document.querySelector('.toast');
    if (!t) { t = document.createElement('div'); t.className = 'toast'; t.setAttribute('role', 'status'); document.body.appendChild(t); }
    t.textContent = msg; t.classList.add('show');
    clearTimeout(t._h); t._h = setTimeout(() => t.classList.remove('show'), 2600);
  };

  /* ---------- Корзина (хранится в браузере, цены считает сервер) ---------- */
  const KEY = 'pz_cart';
  const Cart = PZ.cart = {
    get() { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch { return []; } },
    set(c) { try { localStorage.setItem(KEY, JSON.stringify(c)); } catch {} Cart.badge(); },
    addDish(id, qty = 1) {
      const c = Cart.get(); const f = c.find(x => x.type === 'dish' && x.id === id);
      if (f) f.qty = Math.min(20, f.qty + qty); else c.push({ type: 'dish', id, qty });
      Cart.set(c);
    },
    addCustom(name, items, qty = 1) { const c = Cart.get(); c.push({ type: 'custom', name, items, qty }); Cart.set(c); },
    count() { return Cart.get().reduce((s, x) => s + (x.qty || 1), 0); },
    badge() { document.querySelectorAll('[data-cart-count]').forEach(b => { const n = Cart.count(); b.textContent = n || ''; b.toggleAttribute('data-zero', !n); }); },
    clear() { Cart.set([]); }
  };
  Cart.badge();

  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-add-dish]');
    if (!b) return;
    e.preventDefault();
    const qtyEl = document.querySelector('[data-qty-value]');
    const qty = b.hasAttribute('data-use-qty') && qtyEl ? +qtyEl.textContent : 1;
    Cart.addDish(+b.dataset.addDish, qty);
    PZ.toast('Добавлено в корзину');
    b.animate([{ transform: 'scale(1)' }, { transform: 'scale(.92)' }, { transform: 'scale(1)' }], { duration: 300 });
    flyToCart(b);
  });
  function flyToCart(from) {
    const to = document.querySelector('.cart-btn'); if (!to || reduce) return;
    const a = from.getBoundingClientRect(), z = to.getBoundingClientRect();
    const dot = document.createElement('div');
    dot.style.cssText = `position:fixed;z-index:80;left:${a.left + a.width / 2}px;top:${a.top}px;width:14px;height:14px;border-radius:50%;background:linear-gradient(135deg,#f6dc93,#b7862c);box-shadow:0 0 18px #d6aa55;pointer-events:none`;
    document.body.appendChild(dot);
    dot.animate([{ transform: 'translate(0,0) scale(1)' }, { transform: `translate(${z.left - a.left - a.width / 2 + 16}px,${z.top - a.top + 10}px) scale(.4)` }],
      { duration: 700, easing: 'cubic-bezier(.5,-0.4,.7,1)' }).onfinish = () => dot.remove();
  }

  /* количество на странице блюда */
  document.querySelectorAll('[data-qty]').forEach(box => {
    const v = box.querySelector('[data-qty-value]');
    box.addEventListener('click', (e) => {
      const d = e.target.closest('button')?.dataset.step; if (!d) return;
      v.textContent = Math.max(1, Math.min(20, +v.textContent + +d));
    });
  });

  /* ---------- 3D-наклон карточек ---------- */
  if (!reduce && matchMedia('(pointer:fine)').matches) {
    document.querySelectorAll('[data-tilt]').forEach(card => {
      if (!card.querySelector('.shine')) { const s = document.createElement('i'); s.className = 'shine'; card.appendChild(s); }
      card.addEventListener('pointermove', (e) => {
        const r = card.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
        card.style.transform = `perspective(900px) rotateX(${(0.5 - y) * 10}deg) rotateY(${(x - 0.5) * 12}deg) translateY(-6px)`;
        card.style.setProperty('--mx', x * 100 + '%'); card.style.setProperty('--my', y * 100 + '%');
      });
      card.addEventListener('pointerleave', () => { card.style.transform = ''; });
    });
  }

  /* ---------- Появление блоков при прокрутке ---------- */
  if (window.gsap && window.ScrollTrigger && !reduce) {
    gsap.registerPlugin(ScrollTrigger);
    gsap.utils.toArray('.reveal').forEach((el) => {
      gsap.to(el, { opacity: 1, y: 0, duration: 1, ease: 'power3.out', delay: (+el.dataset.delay || 0),
        scrollTrigger: { trigger: el, start: 'top 88%' } });
    });
    gsap.utils.toArray('[data-parallax]').forEach((el) => {
      gsap.to(el, { yPercent: +el.dataset.parallax || -15, ease: 'none', scrollTrigger: { trigger: el, scrub: true } });
    });
    gsap.utils.toArray('.split').forEach((el) => {
      const words = el.textContent.trim().split(/\s+/);
      el.innerHTML = words.map(w => `<span style="display:inline-block;overflow:hidden;vertical-align:top"><span class="w${el.classList.contains('gold') ? ' gold' : ''}" style="display:inline-block">${w}</span></span>`).join(' ');
      gsap.from(el.querySelectorAll('.w'), { yPercent: 110, duration: 1, ease: 'power4.out', stagger: .06, scrollTrigger: { trigger: el, start: 'top 90%' } });
    });
  } else {
    document.querySelectorAll('.reveal').forEach(el => { el.style.opacity = 1; el.style.transform = 'none'; });
  }

  /* ---------- Запрос к API ---------- */
  PZ.api = async (action, data = {}) => {
    const r = await fetch('/api?action=' + encodeURIComponent(action), {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': PZ.csrf }, body: JSON.stringify(data)
    });
    return r.json();
  };
})();
