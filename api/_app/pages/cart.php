<?php
// Корзина (ФТ-4): состав хранится в браузере, цены пересчитывает сервер через API.
page_head('Корзина', 'Корзина бургерной «Прожарка».', ['active' => 'cart']);
?>
<section class="wrap page-head"><p class="eyebrow">Заказ</p><h1>Корзина</h1></section>
<section class="wrap two-col" style="padding-top:20px">
  <div class="panel" id="cartLines"><p class="muted">Загрузка…</p></div>
  <aside class="panel">
    <h3>Итого</h3>
    <div class="sum-row"><span>Блюда</span><b id="cSum">—</b></div>
    <p class="small muted">Доставка <?= DELIVERY_PRICE ?> ₽, бесплатно от <?= money(FREE_DELIVERY_FROM) ?>. Бонусы списываются при оформлении.</p>
    <div class="sum-total" id="cTotal">—</div>
    <p style="margin-top:20px"><a class="btn" href="/checkout" id="cGo">Оформить заказ</a></p>
  </aside>
</section>
<script>
document.addEventListener('DOMContentLoaded', async () => {
  const box = document.getElementById('cartLines');
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const render = async () => {
    const cart = PZ.cart.get();
    if (!cart.length) { box.innerHTML = '<p class="empty">Корзина пуста. <a href="/menu">Выберите блюда</a> или <a href="/builder">соберите бургер</a>.</p>'; document.getElementById('cGo').setAttribute('disabled', ''); document.getElementById('cSum').textContent = document.getElementById('cTotal').textContent = '0 ₽'; return; }
    const r = await PZ.api('price', { cart });
    const fmt = n => Math.round(n).toLocaleString('ru-RU') + ' ₽';
    box.innerHTML = r.lines.map((l, i) => `
      <div class="cart-line">
        ${l.type === 'dish' ? `<img src="/${l.image}" alt="">` : '<div class="thumb">✦</div>'}
        <div><b>${esc(l.name)}</b>${l.composition ? `<div class="small muted">${esc(l.composition)}</div>` : ''}<div class="small muted">${fmt(l.price)} за шт.</div></div>
        <div class="qty"><button data-i="${i}" data-d="-1" aria-label="Меньше">−</button><span>${l.qty}</span><button data-i="${i}" data-d="1" aria-label="Больше">+</button></div>
        <b>${fmt(l.price * l.qty)}</b>
      </div>`).join('') + (r.errors.length ? `<p class="builder-errors">${r.errors.join('; ')}</p>` : '') + '<p style="margin-top:16px"><button class="btn btn-ghost btn-sm" data-clear>Очистить корзину</button></p>';
    document.getElementById('cSum').textContent = fmt(r.sum);
    document.getElementById('cTotal').textContent = fmt(r.sum);
  };
  box.addEventListener('click', (e) => {
    const b = e.target.closest('button'); if (!b) return;
    const c = PZ.cart.get();
    if (b.hasAttribute('data-clear')) { PZ.cart.clear(); render(); return; }
    const i = +b.dataset.i; c[i].qty = (c[i].qty || 1) + +b.dataset.d;
    if (c[i].qty <= 0) c.splice(i, 1);
    PZ.cart.set(c); render();
  });
  render();
});
</script>
<?php page_foot();
