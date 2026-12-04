<?php
// Единая точка входа (фронт-контроллер). На Vercel все адреса переписываются сюда.
declare(strict_types=1);

// буфер вывода: cookie и редиректы работают, даже если страница уже начала выводиться
// (на Vercel output_buffering выключен)
ob_start();

require __DIR__ . '/_app/bootstrap.php';
require __DIR__ . '/_app/logic.php';
require __DIR__ . '/_app/layout.php';

$path = trim((string)($_GET['__p'] ?? parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)), '/');
$path = preg_replace('/\.php$/', '', $path);
unset($_GET['__p']);

$routes = [
    '' => 'home', 'menu' => 'menu', 'dish' => 'dish', 'builder' => 'builder', 'cart' => 'cart',
    'checkout' => 'checkout', 'pay' => 'pay', 'order' => 'order', 'account' => 'account',
    'about' => 'about', 'kitchen' => 'kitchen', 'admin' => 'admin', 'staff-login' => 'staff_login',
    'logout' => 'logout', 'api' => 'api', 'install' => 'install', 'sitemap.xml' => 'sitemap', 'credits' => 'credits',
    'loyalty' => 'loyalty',
];

$page = $routes[$path] ?? null;
try {
    if ($page === null) {
        http_response_code(404);
        require __DIR__ . '/_app/pages/404.php';
    } else {
        require __DIR__ . '/_app/pages/' . $page . '.php';
    }
} catch (PDOException $ex) {
    http_response_code(500);
    error_log((string)$ex);
    $dbError = true;
    require __DIR__ . '/_app/pages/500.php';
}
