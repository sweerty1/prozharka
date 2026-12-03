<?php
// Установка БД: /install?key=<INSTALL_KEY>. Без ключа страница недоступна.
require __DIR__ . '/../install.php';
$key = env('INSTALL_KEY', 'local');
if (!hash_equals($key, (string)($_GET['key'] ?? ''))) { http_response_code(404); require __DIR__ . '/404.php'; return; }
header('Content-Type: text/plain; charset=utf-8');
foreach (install_schema() as $line) echo $line, "\n";
echo "Готово\n";
