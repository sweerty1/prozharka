<?php
// Бизнес-логика: меню, конструктор, корзина, заказы, оплата, статусы, бонусы, остатки.
declare(strict_types=1);

const ST_NEW = 1, ST_PAID = 2, ST_COOKING = 3, ST_READY = 4, ST_DONE = 5, ST_CANCEL = 6;

// ---------- Меню (ФТ-1, ФТ-2) ----------
function categories(): array { return rows('SELECT * FROM categories ORDER BY sort_order, id'); }

function dishes(?int $categoryId = null, string $search = ''): array
{
    $sql = 'SELECT d.*, c.name AS category FROM dishes d JOIN categories c ON c.id = d.category_id WHERE d.is_available = 1';
    $p = [];
    if ($categoryId) { $sql .= ' AND d.category_id = ?'; $p[] = $categoryId; }
    if ($search !== '') { $sql .= ' AND (d.name LIKE ? OR d.description LIKE ?)'; $p[] = "%$search%"; $p[] = "%$search%"; }
    return rows($sql . ' ORDER BY c.sort_order, d.id', $p);
}

function dish(int $id): ?array
{
    return row('SELECT d.*, c.name AS category FROM dishes d JOIN categories c ON c.id = d.category_id WHERE d.id = ?', [$id]);
}

function dish_composition(int $dishId): array
{
    return rows('SELECT i.id, i.name, i.calories, i.weight_g, g.name AS grp, di.quantity
                 FROM dish_ingredients di JOIN ingredients i ON i.id = di.ingredient_id
                 JOIN ingredient_groups g ON g.id = i.group_id WHERE di.dish_id = ? ORDER BY g.sort_order, i.id', [$dishId]);
}

function dish_calories(int $dishId): int
{
    return (int)val('SELECT COALESCE(SUM(i.calories * di.quantity), 0) FROM dish_ingredients di JOIN ingredients i ON i.id = di.ingredient_id WHERE di.dish_id = ?', [$dishId]);
}

// ---------- Конструктор (ФТ-3) ----------
const BUILDER_BASE_PRICE = 90; // сборка и упаковка

function builder_data(): array
{
    $groups = rows('SELECT * FROM ingredient_groups ORDER BY sort_order, id');
    $ings = rows('SELECT id, group_id, name, price, weight_g, calories, stock_qty, is_available FROM ingredients ORDER BY id');
    foreach ($groups as &$g) {
        $g['items'] = array_values(array_filter($ings, fn($i) => (int)$i['group_id'] === (int)$g['id']));
        foreach ($g['items'] as &$i) $i['available'] = $i['is_available'] && (float)$i['stock_qty'] >= 1;
        unset($i);
    }
    unset($g);
    return ['base' => BUILDER_BASE_PRICE, 'groups' => $groups];
}

/**
 * Проверяет состав собственного бургера по правилам групп и считает цену.
 * $items — [ingredient_id => количество]. Возвращает ['ok', 'errors', 'price', 'calories', 'weight', 'lines'].
 */
function builder_check(array $items): array
{
    $errors = []; $price = BUILDER_BASE_PRICE; $cal = 0; $weight = 0; $lines = [];
    $clean = [];
    foreach ($items as $id => $qty) {
        $id = (int)$id; $qty = (int)$qty;
        if ($id > 0 && $qty > 0) $clean[$id] = min($qty, 3);
    }
    if (!$clean) return ['ok' => false, 'errors' => ['Выберите ингредиенты'], 'price' => 0, 'calories' => 0, 'weight' => 0, 'lines' => []];

    $in = implode(',', array_fill(0, count($clean), '?'));
    $ings = rows("SELECT i.*, g.name AS grp FROM ingredients i JOIN ingredient_groups g ON g.id = i.group_id WHERE i.id IN ($in)", array_keys($clean));
    if (count($ings) !== count($clean)) $errors[] = 'Неизвестный ингредиент';

    $perGroup = [];
    foreach ($ings as $i) {
        $qty = $clean[(int)$i['id']];
        if (!$i['is_available'] || (float)$i['stock_qty'] < $qty) $errors[] = '«' . $i['name'] . '» сейчас нет в наличии';
        $perGroup[(int)$i['group_id']] = ($perGroup[(int)$i['group_id']] ?? 0) + $qty;
        $price += (float)$i['price'] * $qty;
        $cal += (int)$i['calories'] * $qty;
        $weight += (int)$i['weight_g'] * $qty;
        $lines[] = ['id' => (int)$i['id'], 'name' => $i['name'], 'group' => $i['grp'], 'qty' => $qty, 'price' => (float)$i['price']];
    }
    foreach (rows('SELECT * FROM ingredient_groups') as $g) {
        $n = $perGroup[(int)$g['id']] ?? 0;
        if ($n < (int)$g['min_select']) $errors[] = 'Группа «' . $g['name'] . '»: выберите минимум ' . $g['min_select'];
        if ($n > (int)$g['max_select']) $errors[] = 'Группа «' . $g['name'] . '»: не больше ' . $g['max_select'];
    }
    return ['ok' => !$errors, 'errors' => $errors, 'price' => $price, 'calories' => $cal, 'weight' => $weight, 'lines' => $lines];
}

function save_custom_burger(?int $clientId, string $name, array $items, bool $saved): array
{
    $chk = builder_check($items);
    if (!$chk['ok']) throw new RuntimeException(implode('; ', $chk['errors']));
    $name = mb_substr(trim($name) ?: 'Мой бургер', 0, 100);
    $token = $saved ? bin2hex(random_bytes(8)) : null;
    q('INSERT INTO custom_burgers(client_id, name, total_price, is_saved, share_token) VALUES(?, ?, ?, ?, ?)',
        [$clientId, $name, $chk['price'], $saved ? 1 : 0, $token]);
    $id = (int)db()->lastInsertId();
    foreach ($chk['lines'] as $l) q('INSERT INTO custom_burger_items(burger_id, ingredient_id, quantity) VALUES(?, ?, ?)', [$id, $l['id'], $l['qty']]);
    return ['id' => $id, 'token' => $token, 'price' => $chk['price']];
}

function custom_burger_items(int $burgerId): array
{
    $r = [];
    foreach (rows('SELECT ingredient_id, quantity FROM custom_burger_items WHERE burger_id = ?', [$burgerId]) as $x) $r[(int)$x['ingredient_id']] = (int)$x['quantity'];
    return $r;
}

// ---------- Корзина (ФТ-4) и бонусы (ФТ-10) ----------
/**
 * Пересчитывает корзину на сервере. Цены из браузера не используются.
 * $cart — [['type' => 'dish', 'id' => 1, 'qty' => 2], ['type' => 'custom', 'name' => '...', 'items' => [id => qty], 'qty' => 1]]
 */
function price_cart(array $cart, string $receive = 'pickup', int $bonusWanted = 0, ?array $client = null): array
{
    $lines = []; $errors = []; $sum = 0.0;
    foreach (array_slice($cart, 0, 30) as $pos) {
        $qty = max(1, min(20, (int)($pos['qty'] ?? 1)));
        if (($pos['type'] ?? '') === 'dish') {
            $d = dish((int)($pos['id'] ?? 0));
            if (!$d || !$d['is_available']) { $errors[] = 'Блюдо недоступно'; continue; }
            $lines[] = ['type' => 'dish', 'id' => (int)$d['id'], 'name' => $d['name'], 'qty' => $qty, 'price' => (float)$d['price'], 'image' => $d['image_url']];
            $sum += (float)$d['price'] * $qty;
        } elseif (($pos['type'] ?? '') === 'custom') {
            $items = is_array($pos['items'] ?? null) ? $pos['items'] : [];
            $chk = builder_check($items);
            if (!$chk['ok']) { $errors = array_merge($errors, $chk['errors']); continue; }
            $lines[] = ['type' => 'custom', 'name' => mb_substr((string)($pos['name'] ?? 'Мой бургер'), 0, 100), 'items' => $items,
                'qty' => $qty, 'price' => $chk['price'], 'composition' => implode(', ', array_map(fn($l) => $l['name'] . ($l['qty'] > 1 ? ' ×' . $l['qty'] : ''), $chk['lines']))];
            $sum += $chk['price'] * $qty;
        }
    }
    $delivery = ($receive === 'delivery' && $sum < FREE_DELIVERY_FROM && $sum > 0) ? DELIVERY_PRICE : 0;
    $maxBonus = (int)floor($sum * BONUS_MAX_PERCENT / 100);
    $bonus = $client ? max(0, min($bonusWanted, (int)$client['bonus_balance'], $maxBonus)) : 0;
    $total = $sum + $delivery - $bonus;
    return ['lines' => $lines, 'errors' => $errors, 'sum' => $sum, 'delivery' => $delivery, 'bonus' => $bonus,
        'bonus_max' => $client ? min((int)$client['bonus_balance'], $maxBonus) : 0, 'total' => $total,
        'accrue' => (int)floor($total * BONUS_ACCRUE_PERCENT / 100)];
}

// ---------- Оформление заказа (ФТ-5) ----------
function create_order(array $cart, array $form, ?array $client): int
{
    $receive = ($form['receive_type'] ?? '') === 'delivery' ? 'delivery' : 'pickup';
    $phone = trim((string)($form['phone'] ?? ''));
    $address = trim((string)($form['address'] ?? ''));
    $loc = (int)($form['location_id'] ?? 0);
    if (!phone_ok($phone)) throw new RuntimeException('Укажите телефон в формате +7 999 123-45-67');
    if ($receive === 'delivery' && mb_strlen($address) < 8) throw new RuntimeException('Укажите адрес доставки');
    if (!row('SELECT id FROM locations WHERE id = ?', [$loc])) throw new RuntimeException('Выберите точку');

    // переключатель «Списать бонусы» — списывается максимум доступного (не больше BONUS_MAX_PERCENT % заказа)
    $bonusWanted = !empty($form['use_bonus']) ? PHP_INT_MAX : (int)($form['bonus'] ?? 0);
    $calc = price_cart($cart, $receive, $bonusWanted, $client);
    if ($calc['errors']) throw new RuntimeException(implode('; ', array_unique($calc['errors'])));
    if (!$calc['lines']) throw new RuntimeException('Корзина пуста');

    $pdo = db();
    $pdo->beginTransaction();
    try {
        q('INSERT INTO orders(client_id, location_id, status_id, receive_type, contact_phone, delivery_address, total_amount, bonus_used)
           VALUES(?, ?, ?, ?, ?, ?, ?, ?)',
            [$client['id'] ?? null, $loc, ST_NEW, $receive, $phone, $receive === 'delivery' ? $address : null, $calc['total'], $calc['bonus']]);
        $orderId = (int)$pdo->lastInsertId();
        foreach ($calc['lines'] as $l) {
            if ($l['type'] === 'dish') {
                q('INSERT INTO order_items(order_id, dish_id, quantity, unit_price) VALUES(?, ?, ?, ?)', [$orderId, $l['id'], $l['qty'], $l['price']]);
            } else {
                $b = save_custom_burger($client['id'] ?? null, $l['name'], $l['items'], false);
                q('INSERT INTO order_items(order_id, custom_burger_id, quantity, unit_price) VALUES(?, ?, ?, ?)', [$orderId, $b['id'], $l['qty'], $l['price']]);
            }
        }
        if ($calc['bonus'] > 0) q('UPDATE clients SET bonus_balance = bonus_balance - ? WHERE id = ? AND bonus_balance >= ?', [$calc['bonus'], $client['id'], $calc['bonus']]);
        q('INSERT INTO order_status_history(order_id, status_id, comment) VALUES(?, ?, ?)', [$orderId, ST_NEW, 'Заказ оформлен на сайте']);
        $pdo->commit();
        return $orderId;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

function order(int $id): ?array
{
    return row('SELECT o.*, s.name AS status, l.name AS location, l.address AS location_address
                FROM orders o JOIN order_statuses s ON s.id = o.status_id JOIN locations l ON l.id = o.location_id WHERE o.id = ?', [$id]);
}

function order_lines(int $orderId): array
{
    $lines = rows('SELECT oi.*, d.name AS dish_name, d.image_url, cb.name AS burger_name
                   FROM order_items oi LEFT JOIN dishes d ON d.id = oi.dish_id LEFT JOIN custom_burgers cb ON cb.id = oi.custom_burger_id
                   WHERE oi.order_id = ? ORDER BY oi.id', [$orderId]);
    foreach ($lines as &$l) {
        $l['name'] = $l['dish_name'] ?? $l['burger_name'];
        $l['composition'] = '';
        if ($l['custom_burger_id']) {
            $l['composition'] = implode(', ', array_map(fn($x) => $x['name'] . ($x['quantity'] > 1 ? ' ×' . $x['quantity'] : ''),
                rows('SELECT i.name, cbi.quantity FROM custom_burger_items cbi JOIN ingredients i ON i.id = cbi.ingredient_id WHERE cbi.burger_id = ?', [$l['custom_burger_id']])));
        }
    }
    return $lines;
}

function order_history(int $orderId): array
{
    return rows('SELECT h.*, s.name AS status, e.full_name FROM order_status_history h JOIN order_statuses s ON s.id = h.status_id
                 LEFT JOIN employees e ON e.id = h.employee_id WHERE h.order_id = ? ORDER BY h.id', [$orderId]);
}

// ---------- Оплата (ФТ-6). Учебный эмулятор платёжного шлюза ----------
function start_payment(int $orderId, string $method): int
{
    $o = order($orderId);
    if (!$o || (int)$o['status_id'] !== ST_NEW) throw new RuntimeException('Заказ уже оплачен или отменён');
    $method = in_array($method, ['card', 'sbp'], true) ? $method : 'card';
    q("INSERT INTO payments(order_id, amount, method, status) VALUES(?, ?, ?, 'pending')", [$orderId, $o['total_amount'], $method]);
    return (int)db()->lastInsertId();
}

/** Ответ шлюза: при успехе заказ становится «Оплачен», ингредиенты списываются со склада. */
function finish_payment(int $paymentId, bool $success): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $p = row('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId]);
        if (!$p || $p['status'] !== 'pending') throw new RuntimeException('Платёж уже обработан');
        if (!$success) {
            q("UPDATE payments SET status = 'failed' WHERE id = ?", [$paymentId]);
            $pdo->commit();
            return;
        }
        $o = row('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$p['order_id']]);
        if ((int)$o['status_id'] !== ST_NEW) throw new RuntimeException('Заказ уже оплачен');
        q("UPDATE payments SET status = 'paid', paid_at = NOW() WHERE id = ?", [$paymentId]);
        q('UPDATE orders SET status_id = ? WHERE id = ?', [ST_PAID, $o['id']]);
        q('INSERT INTO order_status_history(order_id, status_id, comment) VALUES(?, ?, ?)', [$o['id'], ST_PAID, 'Оплата прошла, заказ передан на кухню']);
        write_off_stock((int)$o['id']);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/** Списание ингредиентов по составу готовых блюд и собственных бургеров. */
function write_off_stock(int $orderId): void
{
    q('UPDATE ingredients i JOIN (
         SELECT di.ingredient_id, SUM(di.quantity * oi.quantity) AS need FROM order_items oi
         JOIN dish_ingredients di ON di.dish_id = oi.dish_id WHERE oi.order_id = ? GROUP BY di.ingredient_id
       ) x ON x.ingredient_id = i.id SET i.stock_qty = GREATEST(i.stock_qty - x.need, 0)', [$orderId]);
    q('UPDATE ingredients i JOIN (
         SELECT cbi.ingredient_id, SUM(cbi.quantity * oi.quantity) AS need FROM order_items oi
         JOIN custom_burger_items cbi ON cbi.burger_id = oi.custom_burger_id WHERE oi.order_id = ? GROUP BY cbi.ingredient_id
       ) x ON x.ingredient_id = i.id SET i.stock_qty = GREATEST(i.stock_qty - x.need, 0)', [$orderId]);
}

// ---------- Статусы (ФТ-7, ФТ-14) ----------
const STATUS_FLOW = [ST_PAID => ST_COOKING, ST_COOKING => ST_READY, ST_READY => ST_DONE];

function change_status(int $orderId, int $to, ?int $employeeId, string $comment = ''): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $o = row('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
        if (!$o) throw new RuntimeException('Заказ не найден');
        $from = (int)$o['status_id'];
        $allowed = ($to === ST_CANCEL && in_array($from, [ST_NEW, ST_PAID], true)) || (STATUS_FLOW[$from] ?? 0) === $to;
        if (!$allowed) throw new RuntimeException('Недопустимая смена статуса');
        q('UPDATE orders SET status_id = ? WHERE id = ?', [$to, $orderId]);
        q('INSERT INTO order_status_history(order_id, status_id, employee_id, comment) VALUES(?, ?, ?, ?)', [$orderId, $to, $employeeId, $comment ?: null]);
        if ($to === ST_DONE && $o['client_id']) {
            // начисление бонусов после выдачи заказа
            q('UPDATE clients SET bonus_balance = bonus_balance + ? WHERE id = ?', [(int)floor((float)$o['total_amount'] * BONUS_ACCRUE_PERCENT / 100), $o['client_id']]);
        }
        if ($to === ST_CANCEL && $o['client_id'] && (int)$o['bonus_used'] > 0) {
            q('UPDATE clients SET bonus_balance = bonus_balance + ? WHERE id = ?', [$o['bonus_used'], $o['client_id']]);
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

// ---------- Отзывы (ФТ-11) ----------
function add_review(array $client, int $orderId, int $rating, string $comment): void
{
    $o = order($orderId);
    if (!$o || (int)$o['client_id'] !== (int)$client['id']) throw new RuntimeException('Заказ не найден');
    if ((int)$o['status_id'] !== ST_DONE) throw new RuntimeException('Отзыв можно оставить после получения заказа');
    if ($rating < 1 || $rating > 5) throw new RuntimeException('Оценка от 1 до 5');
    if (row('SELECT id FROM reviews WHERE order_id = ?', [$orderId])) throw new RuntimeException('Отзыв к заказу уже оставлен');
    q('INSERT INTO reviews(client_id, order_id, rating, comment) VALUES(?, ?, ?, ?)', [$client['id'], $orderId, $rating, mb_substr(trim($comment), 0, 1000)]);
}

function latest_reviews(int $limit = 6): array
{
    return rows('SELECT r.rating, r.comment, r.created_at, c.name FROM reviews r JOIN clients c ON c.id = r.client_id
                 WHERE r.comment <> \'\' ORDER BY r.id DESC LIMIT ' . (int)$limit);
}

// ---------- Отзывы о блюдах ----------
// звёзды рейтинга: заполненные по округлённой оценке, остальные — пустые
function stars_html(float $rating): string
{
    $n = max(0, min(5, (int)round($rating)));
    return str_repeat('★', $n) . '<span class="star-off">' . str_repeat('★', 5 - $n) . '</span>';
}

function plural(int $n, string $one, string $few, string $many): string
{
    $m10 = $n % 10; $m100 = $n % 100;
    if ($m10 === 1 && $m100 !== 11) return $one;
    if ($m10 >= 2 && $m10 <= 4 && ($m100 < 12 || $m100 > 14)) return $few;
    return $many;
}

// Таблица создаётся сама при первом обращении (облачная БД без повторной установки);
// при создании заполняется примерами отзывов
function ensure_dish_reviews(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    if (val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'dish_reviews'")) return;
    preg_match('/CREATE TABLE IF NOT EXISTS dish_reviews \(.*?\) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4/s', file_get_contents(__DIR__ . '/sql/schema.sql'), $m);
    db()->exec($m[0]);
    seed_dish_reviews();
}

function seed_dish_reviews(): void
{
    $demo = [
        'Классика Прожарки' => [['Анна', 5, 'Сочная котлета, бриошь мягкая — классика, к которой хочется возвращаться.'], ['Игорь', 5, 'Лучший базовый бургер в районе, соус отличный.']],
        'Золотой трюфель' => [['Марина', 5, 'Трюфельный майонез и дор блю — очень богатый вкус, две котлеты наедают надолго.'], ['Денис', 4, 'Вкусно, но для меня солоновато из-за сыра.']],
        'Бекон BBQ' => [['Олег', 5, 'Хрустящий бекон и луковые кольца прямо в бургере — огонь!']],
        'Грибной' => [['Светлана', 5, 'Шампиньоны с сулугуни — неожиданно, но очень гармонично.']],
        'Пламя' => [['Артём', 5, 'Острый по-настоящему, как и обещали. Беру с молочным коктейлем.']],
        'Чикен Голд' => [['Ксения', 4, 'Нежное куриное бедро, панировка хрустит. Хотелось бы побольше соуса.']],
        'Картофель фри' => [['Павел', 5, 'Хрустящая и не пересоленная, порция большая.']],
        'Ванильный милкшейк' => [['Юлия', 5, 'Густой, настоящий, с ванилью — дети в восторге.']],
        'Чизкейк' => [['Екатерина', 5, 'Нежный, не приторный, отличное завершение ужина.']],
    ];
    foreach ($demo as $dish => $list) {
        $id = (int)val('SELECT id FROM dishes WHERE name = ?', [$dish]);
        if (!$id) continue;
        foreach ($list as $k => [$name, $rating, $text])
            q('INSERT INTO dish_reviews(dish_id, author_name, rating, comment, created_at) VALUES(?, ?, ?, ?, NOW() - INTERVAL ? DAY)', [$id, $name, $rating, $text, 3 + $k * 5 + strlen($dish) % 9]);
    }
}

function dish_reviews(int $dishId): array
{
    ensure_dish_reviews();
    return rows('SELECT r.*, (r.client_id IS NOT NULL AND EXISTS(SELECT 1 FROM order_items oi JOIN orders o ON o.id = oi.order_id
                 WHERE oi.dish_id = r.dish_id AND o.client_id = r.client_id AND o.status_id = ?)) AS verified
                 FROM dish_reviews r WHERE r.dish_id = ? ORDER BY r.created_at DESC, r.id DESC', [ST_DONE, $dishId]);
}

// средняя оценка и число отзывов по каждому блюду: [dish_id => ['avg' => 4.5, 'cnt' => 2]]
function dish_ratings(): array
{
    ensure_dish_reviews();
    $out = [];
    foreach (rows('SELECT dish_id, AVG(rating) a, COUNT(*) n FROM dish_reviews GROUP BY dish_id') as $r)
        $out[(int)$r['dish_id']] = ['avg' => round((float)$r['a'], 1), 'cnt' => (int)$r['n']];
    return $out;
}

// отзыв о блюде: только вошедший гость, один отзыв на блюдо (повторная отправка обновляет его)
function save_dish_review(array $client, int $dishId, int $rating, string $comment): void
{
    ensure_dish_reviews();
    if (!dish($dishId)) throw new RuntimeException('Блюдо не найдено');
    if ($rating < 1 || $rating > 5) throw new RuntimeException('Поставьте оценку от 1 до 5');
    $comment = mb_substr(trim($comment), 0, 1000);
    if (mb_strlen($comment) < 5) throw new RuntimeException('Напишите хотя бы пару слов о блюде');
    q('INSERT INTO dish_reviews(dish_id, client_id, author_name, rating, comment) VALUES(?, ?, ?, ?, ?)
       ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), author_name = VALUES(author_name), created_at = CURRENT_TIMESTAMP',
        [$dishId, $client['id'], mb_substr(explode(' ', trim($client['name']))[0], 0, 100), $rating, $comment]);
}

// отзывы для слайдера на главной: о блюдах и о заказах, свежие сначала
function slider_reviews(int $limit = 10): array
{
    ensure_dish_reviews();
    return rows('(SELECT r.rating, r.comment, r.created_at, r.author_name AS name, d.name AS dish, d.id AS dish_id
                  FROM dish_reviews r JOIN dishes d ON d.id = r.dish_id)
                 UNION ALL
                 (SELECT r.rating, r.comment, r.created_at, c.name, NULL, NULL FROM reviews r JOIN clients c ON c.id = r.client_id WHERE r.comment <> \'\')
                 ORDER BY created_at DESC LIMIT ' . (int)$limit);
}

// ---------- Повтор заказа (ФТ-16) ----------
function order_to_cart(int $orderId): array
{
    $cart = [];
    foreach (rows('SELECT * FROM order_items WHERE order_id = ?', [$orderId]) as $l) {
        if ($l['dish_id']) $cart[] = ['type' => 'dish', 'id' => (int)$l['dish_id'], 'qty' => (int)$l['quantity']];
        else $cart[] = ['type' => 'custom', 'name' => (string)val('SELECT name FROM custom_burgers WHERE id = ?', [$l['custom_burger_id']]),
            'items' => custom_burger_items((int)$l['custom_burger_id']), 'qty' => (int)$l['quantity']];
    }
    return $cart;
}
