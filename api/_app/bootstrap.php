<?php
// Ядро приложения: настройки, подключение к БД, авторизация, защита форм.
declare(strict_types=1);

mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Moscow');

const APP_NAME = 'Прожарка';
const BONUS_ACCRUE_PERCENT = 5;   // начисление бонусов от суммы выданного заказа
const BONUS_MAX_PERCENT = 30;     // доля заказа, которую можно оплатить бонусами
const DELIVERY_PRICE = 199;       // стоимость доставки
const FREE_DELIVERY_FROM = 1500;  // бесплатная доставка от суммы

function env(string $key, string $default = ''): string
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

// ---------- База данных ----------
// Параметры подключения — переменные окружения DB_*; на хостинге префикс переменных можно задать в DB_ENV_PREFIX
// Префикс переменных подключения: группа *_HOST + *_PASSWORD, которую задаёт хостинг (иначе DB_)
function db_env_prefix(): string
{
    foreach (getenv() as $k => $v) {
        if (preg_match('/^([A-Z]+_)HOST$/', $k, $m) && $m[1] !== 'DB_' && getenv($m[1] . 'PASSWORD') !== false) return $m[1];
    }
    return 'DB_';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $p = env('DB_ENV_PREFIX', db_env_prefix());
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        env($p . 'HOST', env('DB_HOST', '127.0.0.1')), env($p . 'PORT', env('DB_PORT', '3306')), env('DB_NAME', 'prozharka'));
    $opt = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (env('DB_SSL') === '1') {
        // облачная БД требует TLS
        $ca = env('DB_SSL_CA', '/etc/pki/tls/certs/ca-bundle.crt');
        if (is_file($ca)) $opt[PDO::MYSQL_ATTR_SSL_CA] = $ca;
        $opt[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }
    $pdo = new PDO($dsn, env($p . 'USER', env('DB_USER', 'root')), env($p . 'PASSWORD', env('DB_PASS', '')), $opt);
    $pdo->exec("SET time_zone = '+03:00'");
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function rows(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function row(string $sql, array $params = []): ?array { $r = q($sql, $params)->fetch(); return $r ?: null; }
function val(string $sql, array $params = []) { return q($sql, $params)->fetchColumn(); }

// ---------- Вывод ----------
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($v): string { return number_format((float)$v, 0, ',', ' ') . ' ₽'; }
function url(string $path = ''): string { return '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------- Подписанные cookie (без серверных сессий — подходит для Vercel) ----------
function secret(): string { return env('APP_SECRET', 'local-dev-secret-change-me'); }
function sign(string $data): string { return hash_hmac('sha256', $data, secret()); }

function set_signed_cookie(string $name, array $payload, int $ttl): void
{
    $data = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
    $value = $data . '.' . sign($name . '|' . $data);
    setcookie($name, $value, [
        'expires' => $ttl ? time() + $ttl : 0, 'path' => '/', 'httponly' => true,
        'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) || env('VERCEL') !== '',
    ]);
    $_COOKIE[$name] = $value;
}
function get_signed_cookie(string $name): ?array
{
    $raw = $_COOKIE[$name] ?? '';
    if (!str_contains($raw, '.')) return null;
    [$data, $sig] = explode('.', $raw, 2);
    if (!hash_equals(sign($name . '|' . $data), $sig)) return null;
    $p = json_decode((string)base64_decode(strtr($data, '-_', '+/')), true);
    if (!is_array($p) || ($p['exp'] ?? 0) < time()) return null;
    return $p;
}
function clear_cookie(string $name): void
{
    setcookie($name, '', ['expires' => time() - 3600, 'path' => '/']);
    unset($_COOKIE[$name]);
}

// ---------- Пользователи ----------
// Клиент (pz_client) и сотрудник (pz_staff) хранятся в разных cookie.
function client(): ?array
{
    static $c = false;
    if ($c !== false) return $c;
    $p = get_signed_cookie('pz_client');
    $c = $p ? row('SELECT id, name, phone, email, bonus_balance FROM clients WHERE id = ?', [$p['id']]) : null;
    return $c;
}
function staff(): ?array
{
    static $s = false;
    if ($s !== false) return $s;
    $p = get_signed_cookie('pz_staff');
    $s = $p ? row('SELECT id, full_name, login, role FROM employees WHERE id = ? AND is_active = 1', [$p['id']]) : null;
    return $s;
}
function login_client(int $id): void { set_signed_cookie('pz_client', ['id' => $id, 'exp' => time() + 30 * 86400], 30 * 86400); }
function login_staff(int $id): void { set_signed_cookie('pz_staff', ['id' => $id, 'exp' => time() + 12 * 3600], 12 * 3600); }

function require_client(): array
{
    $c = client();
    if (!$c) redirect('account?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
    return $c;
}
function require_staff(array $roles): array
{
    $s = staff();
    if (!$s || !in_array($s['role'], $roles, true)) redirect('staff-login');
    return $s;
}

// ---------- CSRF: токен привязан к посетителю ----------
function visitor_id(): string
{
    if (empty($_COOKIE['pz_vid']) || !preg_match('/^[a-f0-9]{32}$/', $_COOKIE['pz_vid'])) {
        $_COOKIE['pz_vid'] = bin2hex(random_bytes(16));
        setcookie('pz_vid', $_COOKIE['pz_vid'], ['expires' => time() + 365 * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    }
    return $_COOKIE['pz_vid'];
}
function csrf_token(): string { return sign('csrf|' . visitor_id()); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">'; }
function check_csrf(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals(csrf_token(), (string)$t)) {
        http_response_code(419);
        exit('Срок действия формы истёк. Обновите страницу.');
    }
}

// ---------- Флеш-сообщения ----------
function flash(string $msg, string $type = 'ok'): void
{
    setcookie('pz_flash', json_encode([$type, $msg], JSON_UNESCAPED_UNICODE), ['path' => '/', 'samesite' => 'Lax']);
}
function take_flash(): ?array
{
    if (empty($_COOKIE['pz_flash'])) return null;
    $f = json_decode($_COOKIE['pz_flash'], true);
    setcookie('pz_flash', '', ['expires' => time() - 3600, 'path' => '/']);
    return is_array($f) ? $f : null;
}

// ---------- Доступ к заказу гостя по подписанной ссылке ----------
function order_token(int $orderId): string { return substr(sign('order|' . $orderId), 0, 20); }
function order_link(int $orderId): string { return url('order?id=' . $orderId . '&t=' . order_token($orderId)); }

function phone_ok(string $p): bool { return (bool)preg_match('/^\+?[0-9\s\-()]{10,18}$/', $p); }
