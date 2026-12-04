<?php
// Оформление заказа (ФТ-5): способ получения, точка, телефон, адрес, бонусы.
$c = client();
$locations = rows('SELECT * FROM locations ORDER BY id');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $cart = json_decode((string)($_POST['cart'] ?? '[]'), true);
    try {
        $orderId = create_order(is_array($cart) ? $cart : [], $_POST, $c);
        header('Location: /pay?order=' . $orderId . '&t=' . order_token($orderId));
        exit;
    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
    }
}
page_head('Оформление заказа', '', ['active' => 'cart']);
?>
<section class="wrap page-head"><p class="eyebrow">Заказ</p><h1>Оформление</h1></section>
<form class="wrap two-col" method="post" id="coForm" style="padding-top:20px">
  <?= csrf_field() ?>
  <input type="hidden" name="cart" id="coCart">
  <div class="panel">
    <?php if ($error): ?><p class="builder-errors" role="alert"><?= e($error) ?></p><?php endif; ?>
    <h3>Как получить</h3>
    <div class="seg">
      <input type="radio" name="receive_type" id="rt1" value="pickup" <?= ($_POST['receive_type'] ?? 'pickup') === 'pickup' ? 'checked' : '' ?>><label for="rt1">Самовывоз</label>
      <input type="radio" name="receive_type" id="rt2" value="delivery" <?= ($_POST['receive_type'] ?? '') === 'delivery' ? 'checked' : '' ?>><label for="rt2">Доставка</label>
    </div>
    <label for="loc">Ресторан, который готовит заказ</label>
    <select name="location_id" id="loc" required>
      <?php foreach ($locations as $l): ?><option value="<?= (int)$l['id'] ?>"><?= e($l['name']) ?> — <?= e($l['address']) ?></option><?php endforeach; ?>
    </select>
    <div id="addrBox">
      <label for="addr">Адрес доставки</label>
      <input name="address" id="addr" maxlength="200" value="<?= e($_POST['address'] ?? '') ?>" placeholder="Улица, дом, квартира">
    </div>
    <label for="phone">Телефон для связи</label>
    <input name="phone" id="phone" type="tel" required value="<?= e($_POST['phone'] ?? ($c['phone'] ?? '')) ?>" placeholder="+7 999 123-45-67">
    <?php if ($c): ?>
      <label class="switch" for="useBonus">
        <input type="checkbox" name="use_bonus" id="useBonus" value="1" <?= !empty($_POST['use_bonus']) ? 'checked' : '' ?> <?= (int)$c['bonus_balance'] > 0 ? '' : 'disabled' ?>>
        <span class="switch-track" aria-hidden="true"></span>
        <span>Списать бонусы <span class="muted small" id="bonusHint">(у вас <?= (int)$c['bonus_balance'] ?>)</span></span>
      </label>
      <p class="small muted" style="margin:6px 0 0">Бонусами можно оплатить до <?= BONUS_MAX_PERCENT ?>% заказа. <a href="/loyalty">Как работают бонусы</a></p>
    <?php else: ?>
      <p class="small muted" style="margin-top:16px"><a href="/account?next=/checkout">Войдите</a>, чтобы копить бонусы (<?= BONUS_ACCRUE_PERCENT ?>% от заказа) и следить за заказами в кабинете. <a href="/loyalty">Подробнее о бонусах</a></p>
    <?php endif; ?>
  </div>
  <aside class="panel">
    <h3>Ваш заказ</h3>
    <div id="coLines" class="small"></div>
    <div class="sum-row"><span>Блюда</span><b id="coSum">—</b></div>
    <div class="sum-row"><span>Доставка</span><b id="coDel">—</b></div>
    <div class="sum-row"><span>Бонусы</span><b id="coBonus">—</b></div>
    <div class="sum-total" id="coTotal">—</div>
    <p class="small muted" id="coAccrue"></p>
    <button class="btn" style="width:100%;margin-top:16px" id="coSubmit">Перейти к оплате</button>
  </aside>
</form>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const f = document.getElementById('coForm'), fmt = n => Math.round(n).toLocaleString('ru-RU') + ' ₽';
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const recalc = async () => {
    const cart = PZ.cart.get();
    document.getElementById('coCart').value = JSON.stringify(cart);
    const receive = f.receive_type.value;
    document.getElementById('addrBox').style.display = receive === 'delivery' ? '' : 'none';
    document.getElementById('addr').required = receive === 'delivery';
    if (!cart.length) { document.getElementById('coLines').innerHTML = '<p>Корзина пуста — <a href="/menu">перейти в меню</a></p>'; document.getElementById('coSubmit').disabled = true; return; }
    const r = await PZ.api('price', { cart, receive, use_bonus: !!f.use_bonus?.checked });
    document.getElementById('coLines').innerHTML = r.lines.map(l => `<div class="sum-row"><span>${esc(l.name)} × ${l.qty}</span><span>${fmt(l.price * l.qty)}</span></div>`).join('');
    document.getElementById('coSum').textContent = fmt(r.sum);
    document.getElementById('coDel').textContent = r.delivery ? fmt(r.delivery) : 'бесплатно';
    document.getElementById('coBonus').textContent = r.bonus ? '−' + fmt(r.bonus) : '0 ₽';
    document.getElementById('coTotal').textContent = fmt(r.total);
    document.getElementById('coAccrue').textContent = r.accrue && <?= $c ? 'true' : 'false' ?> ? `После выдачи начислим ${r.accrue} бонусов` : '';
    const hint = document.getElementById('bonusHint');
    if (hint) hint.textContent = `(у вас <?= $c ? (int)$c['bonus_balance'] : 0 ?>, к списанию ${r.bonus_max})`;
  };
  f.addEventListener('change', recalc);
  recalc();
});
</script>
<?php page_foot();
