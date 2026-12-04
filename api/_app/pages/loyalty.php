<?php
// Система лояльности: как начисляются и списываются бонусы.
$c = client();
page_head('Система лояльности', 'Бонусная программа бургерной «Прожарка»: ' . BONUS_ACCRUE_PERCENT . '% от заказа возвращается бонусами, бонусами можно оплатить до ' . BONUS_MAX_PERCENT . '% следующего заказа.', ['active' => 'loyalty']);
?>
<section class="wrap page-head">
  <p class="eyebrow">Бонусы</p>
  <h1 class="reveal">Система <span class="gold">лояльности</span></h1>
  <p class="muted" style="font-size:18px;max-width:720px">Заказывайте в «Прожарке» и получайте часть суммы обратно бонусами. 11 бонус = 1 ₽ скидки.nbsp;бонус1 бонус = 1 ₽ скидки.nbsp;=1 бонус = 1 ₽ скидки.nbsp;11 бонус = 1 ₽ скидки.nbsp;₽ скидки.</p>
</section>
<section class="wrap section" style="padding-top:20px">
  <div class="steps">
    <div class="step reveal"><b>+100</b><p class="muted">приветственных бонусов сразу после регистрации в личном кабинете.</p></div>
    <div class="step reveal" data-delay=".1"><b><?= BONUS_ACCRUE_PERCENT ?>%</b><p class="muted">от суммы каждого заказа возвращается бонусами.</p></div>
    <div class="step reveal" data-delay=".2"><b>до <?= BONUS_MAX_PERCENT ?>%</b><p class="muted">суммы заказа можно оплатить бонусами.</p></div>
  </div>
</section>
<section class="wrap" style="padding-bottom:90px">
  <div class="two-col">
    <div class="panel reveal">
      <h3>Как начисляются бонусы</h3>
      <ul class="loyalty-list">
        <li>Бонусы получают только зарегистрированные гости — войдите в кабинет перед оформлением заказа.</li>
        <li>Начисляем <?= BONUS_ACCRUE_PERCENT ?>% от суммы, оплаченной деньгами (после списания бонусов), с округлением вниз.</li>
        <li>Бонусы приходят на счёт, когда заказ получает статус «Выдан».</li>
        <li>За отменённый заказ бонусы не начисляются.</li>
      </ul>
    </div>
    <div class="panel reveal" data-delay=".1">
      <h3>Как списываются бонусы</h3>
      <ul class="loyalty-list">
        <li>При оформлении заказа включите переключатель «Списать бонусы».</li>
        <li>Спишется столько бонусов, сколько есть на счёте, но не больше <?= BONUS_MAX_PERCENT ?>% стоимости блюд (доставка бонусами не оплачивается).</li>
        <li>Бонусы списываются в момент оформления заказа; итог к оплате сразу пересчитывается.</li>
        <li>Если заказ отменён, списанные бонусы возвращаются на счёт.</li>
      </ul>
    </div>
  </div>
  <div class="panel reveal" style="margin-top:30px">
    <h3>Пример</h3>
    <p>Заказ на 1 000 ₽, на счёте 500 бонусов. Списать можно не больше <?= BONUS_MAX_PERCENT ?>% — <?= 1000 * BONUS_MAX_PERCENT / 100 ?> бонусов, к оплате <?= 1000 - 1000 * BONUS_MAX_PERCENT / 100 ?> ₽. После выдачи заказа начислим <?= (int)floor((1000 - 1000 * BONUS_MAX_PERCENT / 100) * BONUS_ACCRUE_PERCENT / 100) ?> бонусов.</p>
    <?php if ($c): ?>
      <p class="muted">Сейчас на вашем счёте: <b class="gold"><?= (int)$c['bonus_balance'] ?></b> бонусов.</p>
      <a class="btn" href="/menu">Перейти в меню</a>
    <?php else: ?>
      <a class="btn" href="/account?next=/loyalty">Зарегистрироваться и получить 100 бонусов</a>
    <?php endif; ?>
  </div>
</section>
<?php page_foot();
