<?php
// Вход для сотрудников (кухня, администратор).
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $u = row('SELECT * FROM employees WHERE login = ? AND is_active = 1', [trim((string)($_POST['login'] ?? ''))]);
    if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
        login_staff((int)$u['id']);
        redirect($u['role'] === 'admin' ? 'admin' : 'kitchen');
    }
    $error = 'Неверный логин или пароль';
}
page_head('Вход для сотрудников');
?>
<div class="paybox">
  <p class="eyebrow">Персонал</p>
  <h2 style="font-size:38px">Вход для сотрудников</h2>
  <?php if ($error): ?><p class="builder-errors" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label for="sl">Логин</label><input id="sl" name="login" required autocomplete="username">
    <label for="sp">Пароль</label><input id="sp" name="password" type="password" required autocomplete="current-password">
    <button class="btn" style="margin-top:18px;width:100%">Войти</button>
  </form>
</div>
<?php page_foot();
