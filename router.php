<?php
// Маршрутизатор для локального запуска: php -S localhost:8080 router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;
if ($path !== '/' && is_file($file) && !str_starts_with($path, '/api/')) return false; // статика
$_GET['__p'] = ltrim($path, '/');
require __DIR__ . '/api/index.php';
