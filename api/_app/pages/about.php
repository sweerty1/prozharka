<?php
// О заведении, рестораны и режим работы, контакты (ФТ-13).
$locations = rows('SELECT * FROM locations ORDER BY id');
page_head('О нас и рестораны', 'Бургерная «Прожарка»: история, принципы, адреса ресторанов в Москве и режим работы.', ['active' => 'about']);
?>
<section class="wrap two-col" style="align-items:center">
  <div>
    <p class="eyebrow">О нас</p>
    <h1 style="font-size:clamp(44px,6vw,84px)">Мы любим <span class="gold">огонь</span></h1>
    <p class="muted" style="font-size:18px">«Прожарка» — бургерная, где котлету жарят на дубовых углях, а булочки пекут каждое утро. Главная идея — гость сам решает, каким будет его бургер: в конструкторе можно собрать любое сочетание из 27 ингредиентов.</p>
  </div>
  <img src="/img/photo/interior.webp" alt="Зал ресторана" style="border-radius:28px;border:1px solid var(--line)" class="reveal" width="600" height="400">
</section>
<section class="wrap section" style="padding-top:20px">
  <div class="steps">
    <div class="step reveal"><b>Мясо</b><p class="muted">Мраморная говядина от фермерского поставщика, фарш крутим сами каждый день.</p></div>
    <div class="step reveal" data-delay=".1"><b>Хлеб</b><p class="muted">Бриошь, чёрная с кунжутом, цельнозерновая и без глютена — на выбор.</p></div>
    <div class="step reveal" data-delay=".2"><b>Скорость</b><p class="muted">15 минут от оплаты до выдачи, статус заказа виден онлайн.</p></div>
  </div>
</section>
<section class="wrap" style="padding-bottom:90px">
  <h2 class="reveal">Рестораны и <span class="gold">режим работы</span></h2>
  <div class="places" style="margin-top:26px">
    <?php foreach ($locations as $l): ?><div class="place reveal" data-tilt><h3><?= e($l['name']) ?></h3><p><?= e($l['address']) ?></p><p class="muted"><?= e($l['work_hours']) ?></p></div><?php endforeach; ?>
  </div>
  <div class="panel" style="margin-top:30px">
    <h3>Контакты</h3>
    <p>Телефон: <a href="tel:+74951234567">+7 495 123-45-67</a> · E-mail: <a href="mailto:hello@prozharka.example">hello@prozharka.example</a></p>
    <p class="muted small">Доставка — <?= DELIVERY_PRICE ?> ₽, бесплатно от <?= money(FREE_DELIVERY_FROM) ?>. Самовывоз из любого ресторана.</p>
  </div>
</section>
<?php page_foot();
