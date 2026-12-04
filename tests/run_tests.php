<?php
// Автотесты бизнес-логики «Прожарки». Запуск: php tests/run_tests.php
// Работают на отдельной базе prozharka_test, которая пересоздаётся при каждом запуске.
declare(strict_types=1);

putenv('DB_NAME=prozharka_test');
require __DIR__ . '/../api/_app/bootstrap.php';
require __DIR__ . '/../api/_app/logic.php';
require __DIR__ . '/../api/_app/install.php';

$admin = new PDO(sprintf('mysql:host=%s;port=%s;charset=utf8mb4', env('DB_HOST', '127.0.0.1'), env('DB_PORT', '3306')), env('DB_USER', 'root'), env('DB_PASS', ''));
$admin->exec('DROP DATABASE IF EXISTS prozharka_test');
$admin->exec('CREATE DATABASE prozharka_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
install_schema();

$passed = 0; $failed = 0; $n = 0;
function test(string $name, callable $fn): void
{
    global $passed, $failed, $n;
    $n++;
    try { $fn(); $passed++; printf("[OK]   T%02d %s\n", $n, $name); }
    catch (Throwable $ex) { $failed++; printf("[FAIL] T%02d %s — %s\n", $n, $name, $ex->getMessage()); }
}
function check(bool $cond, string $msg = 'условие не выполнено'): void { if (!$cond) throw new RuntimeException($msg); }
function throws(callable $fn, string $part): void
{
    try { $fn(); } catch (RuntimeException $ex) { check(str_contains($ex->getMessage(), $part), 'другая ошибка: ' . $ex->getMessage()); return; }
    throw new RuntimeException('ожидалась ошибка «' . $part . '»');
}
function ing(string $name): int { return (int)val('SELECT id FROM ingredients WHERE name = ?', [$name]); }
function stock(int $id): float { return (float)val('SELECT stock_qty FROM ingredients WHERE id = ?', [$id]); }

q("INSERT INTO clients(name, phone, email, password_hash, bonus_balance) VALUES('Тест', '+7 900 000-00-00', 'test@example.com', 'x', 300)");
$clientId = (int)db()->lastInsertId();
$client = fn() => row('SELECT * FROM clients WHERE id = ?', [$clientId]);
$form = ['receive_type' => 'pickup', 'phone' => '+7 900 000-00-00', 'location_id' => 1];
$bun = ing('Бриошь'); $patty = ing('Мраморная говядина'); $cheddar = ing('Чеддер');
$burger = [$bun => 1, $patty => 1, $cheddar => 1];
$kitchen = (int)val("SELECT id FROM employees WHERE role = 'kitchen'");

test('БД содержит 20 таблиц', fn() => check((int)val('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()') === 20));
test('Меню: поиск блюда по названию (ФТ-1, ФТ-2)', function () {
    $all = dishes();
    check(count($all) >= 20, 'мало блюд');
    $found = dishes(null, mb_substr($all[0]['name'], 0, 5));
    check(count($found) >= 1 && count($found) < count($all), 'поиск не фильтрует');
});
test('Конструктор: верный состав проходит проверку (ФТ-3)', function () use ($burger) {
    $r = builder_check($burger);
    check($r['ok'], implode('; ', $r['errors']));
    check($r['price'] > BUILDER_BASE_PRICE, 'цена не посчитана');
});
test('Конструктор: без булочки — ошибка', function () use ($patty) {
    $r = builder_check([$patty => 1]);
    check(!$r['ok'] && str_contains(implode(' ', $r['errors']), 'Булочка'));
});
test('Конструктор: больше 3 порций ингредиента не принимается', function () use ($bun, $patty) {
    $r = builder_check([$bun => 1, $patty => 10]);
    check($r['lines'][1]['qty'] === 3 || $r['lines'][0]['qty'] === 3 || !$r['ok']);
});
test('Конструктор: ингредиента нет в наличии', function () use ($burger, $cheddar) {
    q('UPDATE ingredients SET is_available = 0 WHERE id = ?', [$cheddar]);
    $r = builder_check($burger);
    q('UPDATE ingredients SET is_available = 1 WHERE id = ?', [$cheddar]);
    check(!$r['ok'] && str_contains(implode(' ', $r['errors']), 'нет в наличии'));
});
test('Корзина: цена считается на сервере, а не из браузера (ФТ-4)', function () {
    $d = dishes()[0];
    $r = price_cart([['type' => 'dish', 'id' => $d['id'], 'qty' => 2, 'price' => 1]]);
    check(abs($r['sum'] - 2 * (float)$d['price']) < .01, 'сумма неверна');
});
test('Корзина: доставка платная до 1500 ₽ и бесплатная от 1500 ₽', function () {
    $cheap = rows('SELECT id, price FROM dishes WHERE price < 1500 ORDER BY price LIMIT 1')[0];
    check(price_cart([['type' => 'dish', 'id' => $cheap['id'], 'qty' => 1]], 'delivery')['delivery'] === DELIVERY_PRICE);
    $qty = (int)ceil(FREE_DELIVERY_FROM / (float)$cheap['price']);
    check(price_cart([['type' => 'dish', 'id' => $cheap['id'], 'qty' => $qty]], 'delivery')['delivery'] === 0);
});
test('Бонусы: списание не больше 30 % суммы (ФТ-10)', function () use ($client) {
    $d = rows('SELECT id, price FROM dishes ORDER BY price LIMIT 1')[0];
    $r = price_cart([['type' => 'dish', 'id' => $d['id'], 'qty' => 1]], 'pickup', 10000, $client());
    check($r['bonus'] === (int)floor((float)$d['price'] * .3), 'списано ' . $r['bonus']);
});
test('Оформление: неверный телефон отклоняется (ФТ-5)', function () use ($form) {
    throws(fn() => create_order([['type' => 'dish', 'id' => 1, 'qty' => 1]], ['phone' => 'abc'] + $form, null), 'телефон');
});
test('Оформление: доставка без адреса отклоняется', function () use ($form) {
    throws(fn() => create_order([['type' => 'dish', 'id' => 1, 'qty' => 1]], ['receive_type' => 'delivery', 'address' => ''] + $form, null), 'адрес');
});
test('Оформление: пустая корзина отклоняется', function () use ($form) {
    throws(fn() => create_order([], $form, null), 'Корзина пуста');
});

$orderId = 0;
test('Оформление: заказ с блюдом и своим бургером, списание бонусов', function () use (&$orderId, $form, $burger, $client) {
    $before = (int)$client()['bonus_balance'];
    $orderId = create_order([['type' => 'dish', 'id' => 1, 'qty' => 2], ['type' => 'custom', 'name' => 'Тестовый', 'items' => $burger, 'qty' => 1]], ['bonus' => 50] + $form, $client());
    $o = order($orderId);
    check((int)$o['status_id'] === ST_NEW, 'статус не «Новый»');
    check(count(order_lines($orderId)) === 2, 'не все позиции');
    check((int)$client()['bonus_balance'] === $before - 50, 'бонусы не списаны');
    check(count(order_history($orderId)) === 1, 'нет истории');
});
test('Оплата: отказ банка не меняет статус (ФТ-6)', function () use (&$orderId) {
    $p = start_payment($orderId, 'card');
    finish_payment($p, false);
    check((int)order($orderId)['status_id'] === ST_NEW);
    check(val('SELECT status FROM payments WHERE id = ?', [$p]) === 'failed');
});
test('Оплата: успешная оплата и списание остатков склада', function () use (&$orderId, $patty) {
    $before = stock($patty);
    $p = start_payment($orderId, 'sbp');
    finish_payment($p, true);
    check((int)order($orderId)['status_id'] === ST_PAID, 'не оплачен');
    check(stock($patty) < $before, 'котлета не списана');
});
test('Оплата: повторная оплата невозможна', function () use (&$orderId) {
    throws(fn() => start_payment($orderId, 'card'), 'уже оплачен');
});
test('Кухня: нельзя перескочить статус (ФТ-14)', function () use (&$orderId, $kitchen) {
    throws(fn() => change_status($orderId, ST_DONE, $kitchen), 'Недопустимая');
});
test('Кухня: Оплачен → Готовится → Готов → Выдан, начисление 5 % бонусов (ФТ-7)', function () use (&$orderId, $kitchen, $client) {
    $before = (int)$client()['bonus_balance'];
    foreach ([ST_COOKING, ST_READY, ST_DONE] as $s) change_status($orderId, $s, $kitchen);
    check((int)order($orderId)['status_id'] === ST_DONE);
    check(count(order_history($orderId)) === 5, 'история неполная');
    check((int)$client()['bonus_balance'] === $before + (int)floor((float)order($orderId)['total_amount'] * .05), 'бонусы не начислены');
});
test('Отзыв: оценка вне 1–5 отклоняется (ФТ-11)', function () use (&$orderId, $client) {
    throws(fn() => add_review($client(), $orderId, 7, 'x'), 'от 1 до 5');
});
test('Отзыв: добавляется один раз', function () use (&$orderId, $client) {
    add_review($client(), $orderId, 5, 'Очень вкусно');
    check(latest_reviews()[0]['comment'] === 'Очень вкусно');
    throws(fn() => add_review($client(), $orderId, 4, 'ещё'), 'уже оставлен');
});
test('Повтор заказа восстанавливает корзину (ФТ-16)', function () use (&$orderId) {
    $cart = order_to_cart($orderId);
    check(count($cart) === 2 && $cart[1]['type'] === 'custom' && count($cart[1]['items']) === 3);
    check(price_cart($cart)['errors'] === []);
});
test('Отмена заказа возвращает списанные бонусы', function () use ($form, $client, $kitchen) {
    $id = create_order([['type' => 'dish', 'id' => 2, 'qty' => 1]], ['bonus' => 20] + $form, $client());
    $before = (int)$client()['bonus_balance'];
    change_status($id, ST_CANCEL, $kitchen, 'Тест');
    check((int)order($id)['status_id'] === ST_CANCEL);
    check((int)$client()['bonus_balance'] === $before + (int)order($id)['bonus_used']);
});
test('Рецепт: сохранение со ссылкой для друга (ФТ-9)', function () use ($burger, $clientId) {
    $r = save_custom_burger($clientId, 'Мой рецепт', $burger, true);
    check(strlen((string)$r['token']) === 16);
    check(custom_burger_items($r['id']) == $burger, 'состав не совпадает');
});
test('Защита: токен доступа к заказу уникален (HMAC)', function () {
    check(function_exists('csrf_token') && function_exists('order_token'));
    check(order_token(1) !== order_token(2) && strlen(order_token(1)) === 20);
});

test('Отзыв о блюде: проверка, один отзыв на гостя, средняя оценка', function () use ($client) {
    throws(fn() => save_dish_review($client(), 1, 6, 'Отлично'), 'оценку');
    throws(fn() => save_dish_review($client(), 1, 5, 'ок'), 'пару слов');
    save_dish_review($client(), 1, 5, 'Очень вкусно');
    save_dish_review($client(), 1, 3, 'Передумал, средне');
    $list = dish_reviews(1);
    check(count($list) === 1 && (int)$list[0]['rating'] === 3, 'повторный отзыв должен обновлять первый');
    check(dish_ratings()[1]['avg'] === 3.0);
});

printf("\nИтого тестов: %d, пройдено %d, ошибок %d\n", $n, $passed, $failed);
$admin->exec('DROP DATABASE IF EXISTS prozharka_test');
exit($failed ? 1 : 0);
