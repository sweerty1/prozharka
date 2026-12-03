<?php
// Регистрация, вход и личный кабинет клиента (ФТ-12): заказы, бонусы, сохранённые рецепты.
$next = (string)($_GET['next'] ?? $_POST['next'] ?? '/account');
if (!preg_match('~^/[a-z0-9\-/?=&]*$~i', $next)) $next = '/account';
$error = ''; $tab = $_POST['form'] ?? 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    $pass = (string)($_POST['password'] ?? '');
    if (($_POST['form'] ?? '') === 'register') {
        $name = trim((string)($_POST['name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        if (mb_strlen($name) < 2) $error = 'Укажите имя';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Некорректный e-mail';
        elseif (!phone_ok($phone)) $error = 'Телефон в формате +7 999 123-45-67';
        elseif (mb_strlen($pass) < 8) $error = 'Пароль — не короче 8 символов';
        elseif (empty($_POST['agree'])) $error = 'Нужно согласие на обработку персональных данных';
        elseif (row('SELECT id FROM clients WHERE email = ?', [$email])) $error = 'Этот e-mail уже зарегистрирован';
        else {
            q('INSERT INTO clients(name, phone, email, password_hash, bonus_balance) VALUES(?, ?, ?, ?, 100)', [mb_substr($name, 0, 100), $phone, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            login_client((int)db()->lastInsertId());
            flash('Добро пожаловать! Начислили 100 приветственных бонусов');
            header('Location: ' . $next); exit;
        }
    } else {
        $u = row('SELECT id, password_hash FROM clients WHERE email = ?', [$email]);
        if ($u && password_verify($pass, $u['password_hash'])) { login_client((int)$u['id']); header('Location: ' . $next); exit; }
        $error = 'Неверный e-mail или пароль';
    }
}

$c = client();
if (!$c) {
    page_head('Вход и регистрация', '', ['active' => 'account']);
    ?>
<section class="wrap two-col">
  <div>
    <p class="eyebrow">Клуб «Прожарки»</p>
    <h1 style="font-size:clamp(40px,5vw,70px)">Бонусы, рецепты <span class="gold">и история заказов</span></h1>
    <p class="muted">5% от каждого заказа возвращается бонусами, ими можно оплатить до 30% следующего заказа. Сохраняйте собственные бургеры и делитесь ими по ссылке.</p>
  </div>
  <div class="panel">
    <?php if ($error): ?><p class="builder-errors" role="alert"><?= e($error) ?></p><?php endif; ?>
    <div class="tabs"><button class="chip <?= $tab !== 'register' ? 'is-active' : '' ?>" data-tab="login" type="button">Вход</button><button class="chip <?= $tab === 'register' ? 'is-active' : '' ?>" data-tab="register" type="button">Регистрация</button></div>
    <form method="post" data-pane="login" <?= $tab === 'register' ? 'hidden' : '' ?>>
      <?= csrf_field() ?><input type="hidden" name="form" value="login"><input type="hidden" name="next" value="<?= e($next) ?>">
      <label for="le">E-mail</label><input id="le" name="email" type="email" required autocomplete="email">
      <label for="lp">Пароль</label><input id="lp" name="password" type="password" required autocomplete="current-password">
      <button class="btn" style="margin-top:18px">Войти</button>
    </form>
    <form method="post" data-pane="register" <?= $tab !== 'register' ? 'hidden' : '' ?>>
      <?= csrf_field() ?><input type="hidden" name="form" value="register"><input type="hidden" name="next" value="<?= e($next) ?>">
      <label for="rn">Имя</label><input id="rn" name="name" required maxlength="100" value="<?= e($_POST['name'] ?? '') ?>">
      <div class="field-row">
        <div><label for="rp">Телефон</label><input id="rp" name="phone" type="tel" required value="<?= e($_POST['phone'] ?? '') ?>" placeholder="+7 999 123-45-67"></div>
        <div><label for="re">E-mail</label><input id="re" name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
      </div>
      <label for="rpw">Пароль (не короче 8 символов)</label><input id="rpw" name="password" type="password" required minlength="8" autocomplete="new-password">
      <label style="display:flex;gap:10px;align-items:flex-start"><input type="checkbox" name="agree" value="1" style="width:auto" required> Согласен(на) на обработку персональных данных по 152-ФЗ</label>
      <button class="btn" style="margin-top:12px">Зарегистрироваться</button>
    </form>
  </div>
</section>
<script>document.querySelectorAll('[data-tab]').forEach(b => b.addEventListener('click', () => { document.querySelectorAll('[data-tab]').forEach(x => x.classList.toggle('is-active', x === b)); document.querySelectorAll('[data-pane]').forEach(p => p.hidden = p.dataset.pane !== b.dataset.tab); }));</script>
<?php
    page_foot();
    return;
}

$orders = rows('SELECT o.*, s.name AS status FROM orders o JOIN order_statuses s ON s.id = o.status_id WHERE o.client_id = ? ORDER BY o.id DESC', [$c['id']]);
$recipes = rows('SELECT * FROM custom_burgers WHERE client_id = ? AND is_saved = 1 ORDER BY id DESC', [$c['id']]);
page_head('Личный кабинет', '', ['active' => 'account']);
?>
<section class="wrap page-head">
  <p class="eyebrow">Личный кабинет</p>
  <h1 style="font-size:clamp(40px,5vw,70px)">Привет, <span class="gold"><?= e($c['name']) ?></span></h1>
</section>
<section class="wrap" style="padding-bottom:90px">
  <div class="stat-grid">
    <div class="stat"><b><?= (int)$c['bonus_balance'] ?></b><span class="muted">бонусов</span></div>
    <div class="stat"><b><?= count($orders) ?></b><span class="muted">заказов</span></div>
    <div class="stat"><b><?= count($recipes) ?></b><span class="muted">рецептов</span></div>
    <div class="stat"><b style="font-size:18px"><?= e($c['email']) ?></b><span class="muted"><?= e($c['phone']) ?> · <a href="/logout">выйти</a></span></div>
  </div>
  <div class="two-col" style="padding:0">
    <div class="panel">
      <h3>Мои заказы</h3>
      <?php if (!$orders): ?><p class="muted">Заказов пока нет. <a href="/menu">Перейти в меню</a></p><?php else: ?>
      <table class="table"><tr><th>№</th><th>Дата</th><th>Сумма</th><th>Статус</th></tr>
        <?php foreach ($orders as $o): ?><tr><td><a href="/order?id=<?= (int)$o['id'] ?>">№<?= (int)$o['id'] ?></a></td><td><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></td><td><?= money($o['total_amount']) ?></td><td><span class="badge"><?= e($o['status']) ?></span></td></tr><?php endforeach; ?>
      </table><?php endif; ?>
    </div>
    <div class="panel">
      <h3>Мои рецепты</h3>
      <?php if (!$recipes): ?><p class="muted">Соберите бургер в <a href="/builder">конструкторе</a> и нажмите «Сохранить рецепт».</p><?php endif; ?>
      <?php foreach ($recipes as $r): ?>
        <div class="sum-row"><span><a href="/builder?r=<?= e($r['share_token']) ?>"><?= e($r['name']) ?></a></span><b><?= money($r['total_price']) ?></b></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php page_foot();
