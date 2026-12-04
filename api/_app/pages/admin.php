<?php
// Админ-панель (ФТ-15): отчёты, меню, ингредиенты и остатки, поставки, заказы, отзывы, сотрудники.
$s = require_staff(['admin']);
$tab = preg_replace('/[^a-z]/', '', (string)($_GET['tab'] ?? 'reports')) ?: 'reports';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = (string)($_POST['a'] ?? '');
    try {
        switch ($a) {
            case 'dish_save':
                $id = (int)($_POST['id'] ?? 0);
                $price = (float)$_POST['price'];
                if ($price <= 0) throw new RuntimeException('Цена должна быть больше 0');
                if ($id) q('UPDATE dishes SET price = ?, is_available = ? WHERE id = ?', [$price, !empty($_POST['is_available']) ? 1 : 0, $id]);
                else {
                    $name = trim((string)$_POST['name']);
                    if (mb_strlen($name) < 2) throw new RuntimeException('Укажите название');
                    q('INSERT INTO dishes(category_id, name, description, price, weight_g, image_url) VALUES(?, ?, ?, ?, ?, ?)',
                        [(int)$_POST['category_id'], $name, trim((string)$_POST['description']), $price, (int)$_POST['weight_g'], 'img/dishes/custom.webp']);
                }
                break;
            case 'ing_save':
                q('UPDATE ingredients SET price = ?, stock_qty = ?, is_available = ? WHERE id = ?',
                    [max(0, (float)$_POST['price']), max(0, (float)$_POST['stock_qty']), !empty($_POST['is_available']) ? 1 : 0, (int)$_POST['id']]);
                break;
            case 'supply_add':
                $ing = (int)$_POST['ingredient_id']; $qty = (float)$_POST['quantity']; $pp = (float)$_POST['purchase_price'];
                if ($qty <= 0 || $pp <= 0) throw new RuntimeException('Количество и цена должны быть больше 0');
                db()->beginTransaction();
                q("INSERT INTO supplies(supplier_id, delivered_at, status) VALUES(?, ?, 'ожидается')", [(int)$_POST['supplier_id'], $_POST['delivered_at'] ?: date('Y-m-d')]);
                q('INSERT INTO supply_items(supply_id, ingredient_id, quantity, purchase_price) VALUES(?, ?, ?, ?)', [(int)db()->lastInsertId(), $ing, $qty, $pp]);
                db()->commit();
                break;
            case 'supply_accept':
                // приёмка поставки: остатки увеличиваются на количество из позиций поставки
                db()->beginTransaction();
                $sup = row('SELECT * FROM supplies WHERE id = ? FOR UPDATE', [(int)$_POST['id']]);
                if (!$sup || $sup['status'] !== 'ожидается') { db()->rollBack(); throw new RuntimeException('Поставка уже принята'); }
                q('UPDATE ingredients i JOIN supply_items si ON si.ingredient_id = i.id SET i.stock_qty = i.stock_qty + si.quantity, i.is_available = 1 WHERE si.supply_id = ?', [$sup['id']]);
                q("UPDATE supplies SET status = 'принята', delivered_at = CURDATE() WHERE id = ?", [$sup['id']]);
                db()->commit();
                break;
            case 'order_cancel':
                change_status((int)$_POST['id'], ST_CANCEL, (int)$s['id'], 'Отменён администратором');
                break;
            case 'dish_review_delete':
                q('DELETE FROM dish_reviews WHERE id = ?', [(int)$_POST['id']]);
                break;
            case 'review_delete':
                q('DELETE FROM reviews WHERE id = ?', [(int)$_POST['id']]);
                break;
            case 'emp_add':
                $login = trim((string)$_POST['login']); $pw = (string)$_POST['password'];
                if (!preg_match('/^[a-z0-9_]{3,50}$/i', $login) || strlen($pw) < 8) throw new RuntimeException('Логин 3–50 латинских символов, пароль от 8 символов');
                q('INSERT INTO employees(full_name, login, password_hash, role) VALUES(?, ?, ?, ?)',
                    [trim((string)$_POST['full_name']), $login, password_hash($pw, PASSWORD_DEFAULT), $_POST['role'] === 'admin' ? 'admin' : 'kitchen']);
                break;
            case 'emp_toggle':
                if ((int)$_POST['id'] === (int)$s['id']) throw new RuntimeException('Нельзя отключить себя');
                q('UPDATE employees SET is_active = 1 - is_active WHERE id = ?', [(int)$_POST['id']]);
                break;
        }
        flash('Сохранено');
    } catch (RuntimeException | PDOException $ex) {
        if (db()->inTransaction()) db()->rollBack();
        flash($ex instanceof PDOException ? 'Ошибка базы данных' : $ex->getMessage(), 'err');
    }
    redirect('admin?tab=' . $tab);
}

$tabs = ['reports' => 'Отчёты', 'orders' => 'Заказы', 'dishes' => 'Меню', 'ingredients' => 'Ингредиенты', 'supplies' => 'Поставки', 'reviews' => 'Отзывы', 'staff' => 'Сотрудники'];
page_head('Админ-панель', '', ['body' => 'staff']);
?>
<section class="wrap page-head">
  <p class="eyebrow">Администратор · <?= e($s['full_name']) ?> · <a href="/kitchen">кухня</a> · <a href="/logout?staff=1">выйти</a></p>
  <h1 style="font-size:56px">Админ-<span class="gold">панель</span></h1>
  <nav class="tabs"><?php foreach ($tabs as $k => $v): ?><a class="chip <?= $tab === $k ? 'is-active' : '' ?>" href="/admin?tab=<?= $k ?>"><?= $v ?></a><?php endforeach; ?></nav>
</section>
<section class="wrap" style="padding-bottom:90px">
<?php if ($tab === 'reports'):
    $paid = 'o.status_id IN (2,3,4,5)';
    $today = row("SELECT COUNT(*) n, COALESCE(SUM(total_amount),0) s FROM orders o WHERE $paid AND DATE(created_at) = CURDATE()");
    $month = row("SELECT COUNT(*) n, COALESCE(SUM(total_amount),0) s FROM orders o WHERE $paid AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
    $avg = (float)val('SELECT COALESCE(AVG(rating),0) FROM reviews');
    $custom = (int)val("SELECT COUNT(*) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE $paid AND oi.custom_burger_id IS NOT NULL");
    $top = rows("SELECT d.name, SUM(oi.quantity) q, SUM(oi.quantity * oi.unit_price) s FROM order_items oi JOIN orders o ON o.id = oi.order_id JOIN dishes d ON d.id = oi.dish_id WHERE $paid GROUP BY d.id, d.name ORDER BY q DESC LIMIT 8");
    $topIng = rows("SELECT i.name, SUM(cbi.quantity * oi.quantity) q FROM order_items oi JOIN orders o ON o.id = oi.order_id JOIN custom_burger_items cbi ON cbi.burger_id = oi.custom_burger_id JOIN ingredients i ON i.id = cbi.ingredient_id WHERE $paid GROUP BY i.id, i.name ORDER BY q DESC LIMIT 8");
    $low = rows('SELECT name, stock_qty FROM ingredients WHERE stock_qty < 50 ORDER BY stock_qty');
    $maxQ = max(1, ...array_map(fn($r) => (int)$r['q'], $top ?: [['q' => 1]]));
    $maxI = max(1, ...array_map(fn($r) => (int)$r['q'], $topIng ?: [['q' => 1]]));
?>
  <div class="stat-grid">
    <div class="stat"><b><?= money($today['s']) ?></b><span class="muted">выручка сегодня · <?= (int)$today['n'] ?> зак.</span></div>
    <div class="stat"><b><?= money($month['s']) ?></b><span class="muted">за месяц · <?= (int)$month['n'] ?> зак.</span></div>
    <div class="stat"><b><?= $custom ?></b><span class="muted">собственных бургеров продано</span></div>
    <div class="stat"><b><?= number_format($avg, 1, ',', '') ?> ★</b><span class="muted">средняя оценка</span></div>
  </div>
  <div class="two-col" style="padding:0">
    <div class="panel"><h3>Популярные блюда</h3>
      <?php foreach ($top as $r): ?><div class="sum-row"><span><?= e($r['name']) ?></span><span><?= (int)$r['q'] ?> шт · <?= money($r['s']) ?></span></div><div class="bar"><i style="width:<?= round($r['q'] / $maxQ * 100) ?>%"></i></div><?php endforeach; ?>
      <?php if (!$top): ?><p class="muted">Продаж пока нет</p><?php endif; ?>
    </div>
    <div class="panel"><h3>Ингредиенты в конструкторе</h3>
      <?php foreach ($topIng as $r): ?><div class="sum-row"><span><?= e($r['name']) ?></span><span><?= (int)$r['q'] ?></span></div><div class="bar"><i style="width:<?= round($r['q'] / $maxI * 100) ?>%"></i></div><?php endforeach; ?>
      <?php if (!$topIng): ?><p class="muted">Данных пока нет</p><?php endif; ?>
      <h3 style="margin-top:24px">Заканчиваются</h3>
      <?php foreach ($low as $r): ?><div class="sum-row"><span><?= e($r['name']) ?></span><span class="badge red"><?= (float)$r['stock_qty'] ?></span></div><?php endforeach; ?>
      <?php if (!$low): ?><p class="muted">Все остатки в норме</p><?php endif; ?>
    </div>
  </div>
<?php elseif ($tab === 'orders'):
    $list = rows('SELECT o.*, s.name status, c.name client FROM orders o JOIN order_statuses s ON s.id = o.status_id LEFT JOIN clients c ON c.id = o.client_id ORDER BY o.id DESC LIMIT 100'); ?>
  <div class="panel"><table class="table"><tr><th>№</th><th>Дата</th><th>Клиент</th><th>Получение</th><th>Сумма</th><th>Статус</th><th></th></tr>
    <?php foreach ($list as $o): ?><tr><td><a href="<?= e(order_link((int)$o['id'])) ?>">№<?= (int)$o['id'] ?></a></td><td><?= date('d.m H:i', strtotime($o['created_at'])) ?></td><td><?= e($o['client'] ?? 'гость') ?><br><span class="muted small"><?= e($o['contact_phone']) ?></span></td><td><?= $o['receive_type'] === 'delivery' ? 'Доставка' : 'Самовывоз' ?></td><td><?= money($o['total_amount']) ?></td><td><span class="badge"><?= e($o['status']) ?></span></td>
      <td><?php if (in_array((int)$o['status_id'], [ST_NEW, ST_PAID], true)): ?><form method="post" onsubmit="return confirm('Отменить заказ?')"><?= csrf_field() ?><input type="hidden" name="a" value="order_cancel"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><button class="btn btn-ghost btn-sm">Отменить</button></form><?php endif; ?></td></tr><?php endforeach; ?>
  </table></div>
<?php elseif ($tab === 'dishes'):
    $list = rows('SELECT d.*, c.name cat FROM dishes d JOIN categories c ON c.id = d.category_id ORDER BY c.sort_order, d.id'); ?>
  <div class="panel"><table class="table"><tr><th>Блюдо</th><th>Категория</th><th>Цена и наличие</th></tr>
    <?php foreach ($list as $d): ?><tr><td><?= e($d['name']) ?></td><td><?= e($d['cat']) ?></td><td>
      <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="a" value="dish_save"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
        <input name="price" type="number" step="1" min="1" value="<?= (float)$d['price'] ?>" style="width:100px" aria-label="Цена">
        <label style="margin:0;display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_available" value="1" <?= $d['is_available'] ? 'checked' : '' ?> style="width:auto"> в меню</label>
        <button class="btn btn-sm">OK</button></form></td></tr><?php endforeach; ?>
  </table></div>
  <form method="post" class="panel" style="margin-top:20px"><?= csrf_field() ?><input type="hidden" name="a" value="dish_save"><h3>Новое блюдо</h3>
    <div class="field-row"><div><label>Название</label><input name="name" required></div><div><label>Категория</label><select name="category_id"><?php foreach (categories() as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div></div>
    <label>Описание</label><input name="description">
    <div class="field-row"><div><label>Цена, ₽</label><input name="price" type="number" min="1" required></div><div><label>Вес, г</label><input name="weight_g" type="number" min="0" value="250"></div></div>
    <button class="btn btn-sm" style="margin-top:14px">Добавить</button></form>
<?php elseif ($tab === 'ingredients'):
    $list = rows('SELECT i.*, g.name grp FROM ingredients i JOIN ingredient_groups g ON g.id = i.group_id ORDER BY g.sort_order, i.id'); ?>
  <div class="panel"><table class="table"><tr><th>Ингредиент</th><th>Группа</th><th>Цена · остаток · наличие</th></tr>
    <?php foreach ($list as $i): ?><tr><td><?= e($i['name']) ?> <?= (float)$i['stock_qty'] < 50 ? '<span class="badge red">мало</span>' : '' ?></td><td><?= e($i['grp']) ?></td><td>
      <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="a" value="ing_save"><input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
        <input name="price" type="number" min="0" value="<?= (float)$i['price'] ?>" style="width:80px" aria-label="Цена">
        <input name="stock_qty" type="number" min="0" step="0.01" value="<?= (float)$i['stock_qty'] ?>" style="width:90px" aria-label="Остаток">
        <label style="margin:0;display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_available" value="1" <?= $i['is_available'] ? 'checked' : '' ?> style="width:auto"> есть</label>
        <button class="btn btn-sm">OK</button></form></td></tr><?php endforeach; ?>
  </table></div>
<?php elseif ($tab === 'supplies'):
    $list = rows('SELECT s.*, p.name supplier, GROUP_CONCAT(CONCAT(i.name, " — ", si.quantity, " по ", si.purchase_price, " ₽") SEPARATOR "; ") items
                  FROM supplies s JOIN suppliers p ON p.id = s.supplier_id LEFT JOIN supply_items si ON si.supply_id = s.id LEFT JOIN ingredients i ON i.id = si.ingredient_id
                  GROUP BY s.id, s.supplier_id, s.delivered_at, s.status, p.name ORDER BY s.id DESC'); ?>
  <div class="panel"><table class="table"><tr><th>№</th><th>Поставщик</th><th>Позиции</th><th>Дата</th><th>Статус</th></tr>
    <?php foreach ($list as $p): ?><tr><td><?= (int)$p['id'] ?></td><td><?= e($p['supplier']) ?></td><td class="small"><?= e($p['items']) ?></td><td><?= date('d.m.Y', strtotime($p['delivered_at'])) ?></td><td>
      <?php if ($p['status'] === 'ожидается'): ?><span class="badge">ожидается</span> <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="a" value="supply_accept"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm">Принять</button></form>
      <?php else: ?><span class="badge green"><?= e($p['status']) ?></span><?php endif; ?></td></tr><?php endforeach; ?>
  </table></div>
  <form method="post" class="panel" style="margin-top:20px"><?= csrf_field() ?><input type="hidden" name="a" value="supply_add"><h3>Новая поставка</h3>
    <div class="field-row"><div><label>Поставщик</label><select name="supplier_id"><?php foreach (rows('SELECT * FROM suppliers ORDER BY name') as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?> (<?= e($p['product_type']) ?>)</option><?php endforeach; ?></select></div>
      <div><label>Ингредиент</label><select name="ingredient_id"><?php foreach (rows('SELECT id, name FROM ingredients ORDER BY name') as $i): ?><option value="<?= (int)$i['id'] ?>"><?= e($i['name']) ?></option><?php endforeach; ?></select></div></div>
    <div class="field-row"><div><label>Количество, порций</label><input name="quantity" type="number" min="1" step="0.01" required></div><div><label>Закупочная цена за порцию, ₽</label><input name="purchase_price" type="number" min="0.01" step="0.01" required></div></div>
    <label>Ожидаемая дата</label><input name="delivered_at" type="date" value="<?= date('Y-m-d') ?>">
    <button class="btn btn-sm" style="margin-top:14px">Создать поставку</button></form>
<?php elseif ($tab === 'reviews'):
    $list = rows('SELECT r.*, c.name FROM reviews r JOIN clients c ON c.id = r.client_id ORDER BY r.id DESC'); ?>
  <div class="panel"><table class="table"><tr><th>Дата</th><th>Клиент</th><th>Оценка</th><th>Отзыв</th><th></th></tr>
    <?php foreach ($list as $r): ?><tr><td><?= date('d.m.Y', strtotime($r['created_at'])) ?></td><td><?= e($r['name']) ?><br><span class="muted small">заказ №<?= (int)$r['order_id'] ?></span></td><td class="stars"><?= str_repeat('★', (int)$r['rating']) ?></td><td><?= e($r['comment']) ?></td>
      <td><form method="post" onsubmit="return confirm('Удалить отзыв?')"><?= csrf_field() ?><input type="hidden" name="a" value="review_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-ghost btn-sm">Удалить</button></form></td></tr><?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="5" class="muted">Отзывов пока нет</td></tr><?php endif; ?>
  </table></div>
  <?php ensure_dish_reviews(); $dl = rows('SELECT r.*, d.name AS dish FROM dish_reviews r JOIN dishes d ON d.id = r.dish_id ORDER BY r.created_at DESC, r.id DESC'); ?>
  <h3 style="margin-top:30px">Отзывы о блюдах</h3>
  <div class="panel"><table class="table"><tr><th>Дата</th><th>Гость</th><th>Блюдо</th><th>Оценка</th><th>Отзыв</th><th></th></tr>
    <?php foreach ($dl as $r): ?><tr><td><?= date('d.m.Y', strtotime($r['created_at'])) ?></td><td><?= e($r['author_name']) ?></td><td><a href="/dish?id=<?= (int)$r['dish_id'] ?>#reviews"><?= e($r['dish']) ?></a></td><td class="stars"><?= str_repeat('★', (int)$r['rating']) ?></td><td><?= e($r['comment']) ?></td>
      <td><form method="post" onsubmit="return confirm('Удалить отзыв?')"><?= csrf_field() ?><input type="hidden" name="a" value="dish_review_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-ghost btn-sm">Удалить</button></form></td></tr><?php endforeach; ?>
    <?php if (!$dl): ?><tr><td colspan="6" class="muted">Отзывов о блюдах пока нет</td></tr><?php endif; ?>
  </table></div>
<?php elseif ($tab === 'staff'):
    $list = rows('SELECT * FROM employees ORDER BY id'); ?>
  <div class="panel"><table class="table"><tr><th>ФИО</th><th>Логин</th><th>Роль</th><th>Статус</th></tr>
    <?php foreach ($list as $u): ?><tr><td><?= e($u['full_name']) ?></td><td><?= e($u['login']) ?></td><td><?= $u['role'] === 'admin' ? 'Администратор' : 'Кухня' ?></td>
      <td><form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="emp_toggle"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn-ghost btn-sm"><?= $u['is_active'] ? 'Активен — отключить' : 'Отключён — включить' ?></button></form></td></tr><?php endforeach; ?>
  </table></div>
  <form method="post" class="panel" style="margin-top:20px"><?= csrf_field() ?><input type="hidden" name="a" value="emp_add"><h3>Новый сотрудник</h3>
    <div class="field-row"><div><label>ФИО</label><input name="full_name" required></div><div><label>Роль</label><select name="role"><option value="kitchen">Кухня</option><option value="admin">Администратор</option></select></div></div>
    <div class="field-row"><div><label>Логин</label><input name="login" required pattern="[A-Za-z0-9_]{3,50}"></div><div><label>Пароль</label><input name="password" type="password" minlength="8" required></div></div>
    <button class="btn btn-sm" style="margin-top:14px">Добавить</button></form>
<?php endif; ?>
</section>
<?php page_foot();
