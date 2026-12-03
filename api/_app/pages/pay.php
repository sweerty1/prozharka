<?php
// Учебный эмулятор платёжного шлюза (ФТ-6). Реальные деньги не списываются, данные карты не запрашиваются.
$orderId = (int)($_GET['order'] ?? 0);
if (!hash_equals(order_token($orderId), (string)($_GET['t'] ?? ''))) { http_response_code(404); require __DIR__ . '/404.php'; return; }
$o = order($orderId);
if (!$o) { http_response_code(404); require __DIR__ . '/404.php'; return; }
if ((int)$o['status_id'] !== ST_NEW) { header('Location: ' . order_link($orderId)); exit; }

$failed = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $pid = start_payment($orderId, (string)($_POST['method'] ?? 'card'));
    $ok = ($_POST['result'] ?? '') === 'success';
    finish_payment($pid, $ok);
    if ($ok) {
        flash('Оплата прошла. Заказ передан на кухню');
        header('Location: ' . order_link($orderId) . '&paid=1');
        exit;
    }
    $failed = true; // сообщение 21 диаграммы последовательности: ошибка, можно повторить
}
page_head('Оплата заказа №' . $orderId);
?>
<div class="paybox">
  <p class="eyebrow">Учебный платёжный шлюз</p>
  <h2 style="font-size:36px">Заказ №<?= $orderId ?></h2>
  <?php if ($failed): ?><p class="builder-errors" role="alert">Платёж отклонён банком. Попробуйте ещё раз или выберите другой способ.</p><?php endif; ?>
  <div class="card-visual"><span>ПРОЖАРКА · PAY</span><span style="font-size:22px;letter-spacing:.2em">•••• •••• •••• 2026</span><span style="font-size:30px"><?= money($o['total_amount']) ?></span></div>
  <form method="post">
    <?= csrf_field() ?>
    <div class="seg">
      <input type="radio" name="method" id="m1" value="card" checked><label for="m1">Карта</label>
      <input type="radio" name="method" id="m2" value="sbp"><label for="m2">СБП</label>
    </div>
    <p class="small muted">Это демонстрация оплаты для курсового проекта: данные карты не вводятся и не хранятся, деньги не списываются.</p>
    <button class="btn" name="result" value="success" style="width:100%">Оплатить <?= money($o['total_amount']) ?></button>
    <button class="btn btn-ghost btn-sm" name="result" value="fail" style="width:100%;margin-top:10px">Смоделировать отказ банка</button>
  </form>
</div>
<script>document.addEventListener('DOMContentLoaded', () => { if (new URLSearchParams(location.search).get('order')) PZ.cart.clear(); });</script>
<?php page_foot();
