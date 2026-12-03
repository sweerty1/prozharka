<?php
// Статус заказа (ФТ-7), уведомления о смене статуса (ФТ-8), отзыв (ФТ-11), повтор заказа (ФТ-16).
$id = (int)($_GET['id'] ?? 0);
$c = client();
$o = order($id);
$own = $o && $c && (int)$o['client_id'] === (int)$c['id'];
if (!$o || (!$own && !hash_equals(order_token($id), (string)($_GET['t'] ?? '')))) { http_response_code(404); require __DIR__ . '/404.php'; return; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $own) {
    check_csrf();
    try {
        add_review($c, $id, (int)($_POST['rating'] ?? 0), (string)($_POST['comment'] ?? ''));
        flash('Спасибо за отзыв!');
        redirect('order?id=' . $id . '&t=' . order_token($id));
    } catch (RuntimeException $ex) { $error = $ex->getMessage(); }
}
$lines = order_lines($id);
$history = order_history($id);
$review = row('SELECT * FROM reviews WHERE order_id = ?', [$id]);
$steps = [ST_NEW => 'Новый', ST_PAID => 'Оплачен', ST_COOKING => 'Готовится', ST_READY => 'Готов', ST_DONE => 'Выдан'];
$sid = (int)$o['status_id'];
page_head('Заказ №' . $id);
?>
<section class="wrap page-head">
  <p class="eyebrow">Заказ №<?= $id ?> · <?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></p>
  <h1 style="font-size:clamp(40px,5vw,70px)">Статус: <span class="gold" id="stName"><?= e($o['status']) ?></span></h1>
</section>
<section class="wrap two-col" style="padding-top:10px">
  <div class="panel">
    <?php if ($sid === ST_CANCEL): ?><p class="badge red">Заказ отменён</p>
    <?php else: ?>
      <ol class="timeline" id="timeline">
        <?php foreach ($steps as $k => $v): ?><li class="<?= $k <= $sid ? 'done' : '' ?> <?= $k === $sid ? 'now' : '' ?>" data-step="<?= $k ?>"><?= $v ?></li><?php endforeach; ?>
      </ol>
    <?php endif; ?>
    <?php if ($sid === ST_NEW): ?><p><a class="btn" href="/pay?order=<?= $id ?>&t=<?= order_token($id) ?>">Оплатить заказ</a></p><?php endif; ?>
    <h3>Состав</h3>
    <?php foreach ($lines as $l): ?>
      <div class="sum-row"><span><?= e($l['name']) ?> × <?= (int)$l['quantity'] ?><?php if ($l['composition']): ?><br><span class="small muted"><?= e($l['composition']) ?></span><?php endif; ?></span><b><?= money($l['unit_price'] * $l['quantity']) ?></b></div>
    <?php endforeach; ?>
    <?php if ($o['bonus_used']): ?><div class="sum-row muted"><span>Оплачено бонусами</span><span>−<?= (int)$o['bonus_used'] ?> ₽</span></div><?php endif; ?>
    <div class="sum-total">Итого <?= money($o['total_amount']) ?></div>
    <h3 style="margin-top:30px">История</h3>
    <table class="table"><?php foreach ($history as $h): ?><tr><td><?= date('d.m H:i', strtotime($h['changed_at'])) ?></td><td><?= e($h['status']) ?></td><td class="muted"><?= e($h['comment'] ?? '') ?><?= $h['full_name'] ? ' · ' . e($h['full_name']) : '' ?></td></tr><?php endforeach; ?></table>
  </div>
  <aside class="panel">
    <h3><?= $o['receive_type'] === 'delivery' ? 'Доставка' : 'Самовывоз' ?></h3>
    <p><?= $o['receive_type'] === 'delivery' ? e($o['delivery_address']) : e($o['location'] . ', ' . $o['location_address']) ?></p>
    <p class="muted small">Телефон: <?= e($o['contact_phone']) ?></p>
    <p class="small muted">Страница обновляет статус автоматически. Сохраните ссылку, чтобы вернуться к заказу.</p>
    <button class="btn btn-ghost btn-sm" data-repeat="<?= $id ?>">Повторить заказ</button>
    <?php if ($own && $sid === ST_DONE && !$review): ?>
      <form method="post" style="margin-top:26px">
        <?= csrf_field() ?>
        <h3>Оцените заказ</h3>
        <?php if ($error): ?><p class="builder-errors"><?= e($error) ?></p><?php endif; ?>
        <div class="rating"><?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" name="rating" id="r<?= $i ?>" value="<?= $i ?>" required><label for="r<?= $i ?>">★</label><?php endfor; ?></div>
        <textarea name="comment" rows="3" maxlength="1000" placeholder="Что понравилось?"></textarea>
        <button class="btn btn-sm" style="margin-top:12px">Отправить отзыв</button>
      </form>
    <?php elseif ($review): ?>
      <p style="margin-top:20px"><span class="stars"><?= str_repeat('★', (int)$review['rating']) ?></span><br><span class="muted"><?= e($review['comment']) ?></span></p>
    <?php endif; ?>
  </aside>
</section>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const id = <?= $id ?>, t = '<?= order_token($id) ?>'; let cur = <?= $sid ?>;
  document.querySelector('[data-repeat]').addEventListener('click', async () => {
    const r = await PZ.api('repeat', { id, t });
    if (r.ok) { PZ.cart.set(r.cart); location.href = '/cart'; } else PZ.toast(r.error);
  });
  if (cur >= 5) return;
  setInterval(async () => {
    const r = await fetch(`/api?action=status&id=${id}&t=${t}`).then(x => x.json()).catch(() => null);
    if (!r || !r.ok || r.status_id === cur) return;
    cur = r.status_id;
    document.getElementById('stName').textContent = r.status;
    document.querySelectorAll('#timeline li').forEach(li => { const s = +li.dataset.step; li.classList.toggle('done', s <= cur); li.classList.toggle('now', s === cur); });
    PZ.toast('Статус заказа: ' + r.status);
    if ('Notification' in window && Notification.permission === 'granted') new Notification('Прожарка', { body: 'Заказ №' + id + ': ' + r.status });
    if (cur >= 5) setTimeout(() => location.reload(), 1500);
  }, 8000);
  if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission();
});
</script>
<?php page_foot();
