<?php
// JSON API для страниц: расчёт корзины, сохранение рецепта, статус заказа, повтор заказа, данные конструктора.
$action = (string)($_GET['action'] ?? '');
$in = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];

try {
    switch ($action) {
        case 'builder':                 // GET: группы и ингредиенты
            json_out(['ok' => true] + builder_data());
        case 'status':                  // GET: текущий статус заказа (для автообновления)
            $id = (int)($_GET['id'] ?? 0);
            $o = order($id);
            $own = $o && client() && (int)$o['client_id'] === (int)client()['id'];
            if (!$o || (!$own && !hash_equals(order_token($id), (string)($_GET['t'] ?? '')))) json_out(['ok' => false, 'error' => 'Заказ не найден'], 404);
            json_out(['ok' => true, 'status_id' => (int)$o['status_id'], 'status' => $o['status']]);
    }

    // все изменяющие запросы — только POST с CSRF-токеном
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Метод не поддерживается'], 405);
    if (!hash_equals(csrf_token(), (string)($_SERVER['HTTP_X_CSRF'] ?? ''))) json_out(['ok' => false, 'error' => 'Обновите страницу'], 419);

    switch ($action) {
        case 'price':
            $r = price_cart(is_array($in['cart'] ?? null) ? $in['cart'] : [], (string)($in['receive'] ?? 'pickup'), !empty($in['use_bonus']) ? PHP_INT_MAX : (int)($in['bonus'] ?? 0), client());
            json_out(['ok' => true] + $r);
        case 'check_burger':
            json_out(builder_check(is_array($in['items'] ?? null) ? $in['items'] : []));
        case 'save_recipe':
            $c = client();
            if (!$c) json_out(['ok' => false, 'error' => 'Войдите в личный кабинет'], 401);
            $b = save_custom_burger((int)$c['id'], (string)($in['name'] ?? ''), is_array($in['items'] ?? null) ? $in['items'] : [], true);
            json_out(['ok' => true, 'token' => $b['token'], 'price' => $b['price']]);
        case 'repeat':
            $id = (int)($in['id'] ?? 0);
            $o = order($id);
            $own = $o && client() && (int)$o['client_id'] === (int)client()['id'];
            if (!$o || (!$own && !hash_equals(order_token($id), (string)($in['t'] ?? '')))) json_out(['ok' => false, 'error' => 'Заказ не найден'], 404);
            json_out(['ok' => true, 'cart' => order_to_cart($id)]);
    }
    json_out(['ok' => false, 'error' => 'Неизвестное действие'], 404);
} catch (RuntimeException $ex) {
    json_out(['ok' => false, 'error' => $ex->getMessage()], 422);
}
