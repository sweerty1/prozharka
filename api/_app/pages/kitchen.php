<?php
// Панель кухни (ФТ-14): очередь оплаченных заказов и смена статусов.
$s = require_staff(['kitchen', 'admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        change_status((int)$_POST['order_id'], (int)$_POST['to'], (int)$s['id']);
        flash('Статус заказа №' . (int)$_POST['order_id'] . ' изменён');
    } catch (RuntimeException $ex) { flash($ex->getMessage(), 'err'); }
    redirect('kitchen');
}
$cols = [ST_PAID => ['Новые (оплачены)', ST_COOKING, 'Начать готовить'], ST_COOKING => ['Готовятся', ST_READY, 'Готово'], ST_READY => ['Ждут выдачи', ST_DONE, 'Выдан']];
$orders = rows('SELECT o.*, l.name AS location FROM orders o JOIN locations l ON l.id = o.location_id WHERE o.status_id IN (2, 3, 4) ORDER BY o.id');
page_head('Кухня', '', ['body' => 'staff']);
?>
<section class="wrap page-head">
  <p class="eyebrow">Панель кухни · <?= e($s['full_name']) ?> · <a href="/logout?staff=1">выйти</a><?= $s['role'] === 'admin' ? ' · <a href="/admin">админка</a>' : '' ?></p>
  <h1 style="font-size:56px">Очередь <span class="gold">заказов</span></h1>
</section>
<section class="wrap kitchen-board" style="padding-bottom:80px">
  <?php foreach ($cols as $st => [$title, $to, $btn]): $list = array_filter($orders, fn($o) => (int)$o['status_id'] === $st); ?>
    <div class="kcol">
      <h3><?= $title ?> <span class="badge"><?= count($list) ?></span></h3>
      <?php foreach ($list as $o): $mins = (int)((time() - strtotime($o['created_at'])) / 60); ?>
        <div class="kcard">
          <div class="sum-row" style="padding:0"><b>№<?= (int)$o['id'] ?></b><span class="badge <?= $mins > 15 ? 'red' : '' ?>"><?= $mins ?> мин</span></div>
          <p class="small muted" style="margin:4px 0 8px"><?= $o['receive_type'] === 'delivery' ? 'Доставка' : 'Самовывоз' ?> · <?= e($o['location']) ?></p>
          <?php foreach (order_lines((int)$o['id']) as $l): ?>
            <div class="small"><b><?= e($l['name']) ?> × <?= (int)$l['quantity'] ?></b><?php if ($l['composition']): ?><br><span class="muted"><?= e($l['composition']) ?></span><?php endif; ?></div>
          <?php endforeach; ?>
          <form method="post" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="to" value="<?= $to ?>"><button class="btn btn-sm"><?= $btn ?></button></form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</section>
<script>setTimeout(() => location.reload(), 20000);</script>
<?php page_foot();
