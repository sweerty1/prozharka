<?php
// Общий шаблон страниц: шапка, навигация, подвал, SEO-метаданные.
declare(strict_types=1);

function page_head(string $title, string $description = '', array $opt = []): void
{
    $active = $opt['active'] ?? '';
    $bodyClass = $opt['body'] ?? '';
    $full = $title === APP_NAME ? APP_NAME . ' — бургерная с конструктором бургеров' : $title . ' — ' . APP_NAME;
    $desc = $description ?: 'Бургерная «Прожарка»: премиальные бургеры из мраморной говядины, 3D-конструктор собственного бургера, заказ онлайн, самовывоз и доставка по Москве.';
    $c = client();
    $nav = ['menu' => 'Меню', 'builder' => 'Конструктор', 'loyalty' => 'Бонусы', 'about' => 'О нас'];
    $flash = take_flash();
    $host = ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $canonical = 'https://' . $host . strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    ?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($full) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:title" content="<?= e($full) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:type" content="website">
<meta property="og:image" content="/img/photo/hero.webp">
<meta name="theme-color" content="#0b0a08">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<link rel="icon" href="/img/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/css/site.css?v=4">
<?php if (!empty($opt['schema'])): ?><script type="application/ld+json"><?= json_encode($opt['schema'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script><?php endif; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<canvas id="embers" aria-hidden="true"></canvas>
<div class="cursor-glow" aria-hidden="true"></div>
<header class="site-header">
  <a class="logo" href="/" aria-label="Прожарка — на главную">
    <svg viewBox="0 0 40 40" width="34" height="34" aria-hidden="true"><defs><linearGradient id="lg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f6dc93"/><stop offset="1" stop-color="#b7862c"/></linearGradient></defs><path d="M20 3c3 6 9 8 9 16a9 9 0 0 1-18 0c0-4 2-6 4-8 0 3 1 5 3 5-1-5 0-9 2-13z" fill="url(#lg)"/><rect x="6" y="30" width="28" height="3" rx="1.5" fill="url(#lg)"/><rect x="9" y="35" width="22" height="2.4" rx="1.2" fill="url(#lg)" opacity=".6"/></svg>
    <span>Прожарка</span>
  </a>
  <nav class="main-nav" id="mainNav">
    <?php foreach ($nav as $k => $v): ?><a href="/<?= $k ?>" class="<?= $active === $k ? 'is-active' : '' ?>"><?= $v ?></a><?php endforeach; ?>
    <a href="/account" class="<?= $active === 'account' ? 'is-active' : '' ?>"><?= $c ? e(explode(' ', $c['name'])[0]) : 'Войти' ?></a>
  </nav>
  <a class="cart-btn" href="/cart" aria-label="Корзина">
    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7zm3 0a3 3 0 0 1 6 0" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
    <span class="cart-count" data-cart-count>0</span>
  </a>
  <button class="burger-toggle" aria-label="Меню" aria-controls="mainNav" data-nav-toggle><span></span><span></span></button>
</header>
<?php if ($flash): ?><div class="flash flash-<?= e($flash[0]) ?>" role="status"><?= e($flash[1]) ?></div><?php endif; ?>
<main id="main">
<?php
}

function page_foot(array $scripts = []): void
{
    $locs = [];
    try { $locs = rows('SELECT * FROM locations ORDER BY id'); } catch (Throwable) {}
    ?>
</main>
<footer class="site-footer">
  <div class="footer-grid">
    <div>
      <div class="logo logo-foot"><span>Прожарка</span></div>
      <p class="muted">Бургеры, приготовленные на открытом огне. Соберите свой — мы прожарим.</p>
    </div>
    <div>
      <h4>Рестораны</h4>
      <?php foreach ($locs as $l): ?><p><?= e($l['address']) ?><br><span class="muted"><?= e($l['work_hours']) ?></span></p><?php endforeach; ?>
    </div>
    <div>
      <h4>Гостям</h4>
      <p><a href="/menu">Меню</a><br><a href="/builder">Конструктор бургера</a><br><a href="/loyalty">Система лояльности</a><br><a href="/cart">Корзина</a><br><a href="/account">Личный кабинет</a></p>
    </div>
    <div>
      <h4>Связь</h4>
      <p><a href="tel:+74951234567">+7 495 123-45-67</a><br><a href="mailto:hello@prozharka.example">hello@prozharka.example</a></p>
      <p class="muted small"><a href="/staff-login">Вход для сотрудников</a> · <a href="/credits">Фото</a></p>
    </div>
  </div>
  <p class="copy muted small">© <?= date('Y') ?> Бургерная «Прожарка». Учебный проект: курсовой проект по МДК.09.01, К.Д. Соловцова, 4ИСИП-823. Оплата на сайте — учебная, деньги не списываются.</p>
</footer>
<script src="/js/vendor/gsap.min.js"></script>
<script src="/js/vendor/ScrollTrigger.min.js"></script>
<script src="/js/app.js?v=1"></script>
<?php foreach ($scripts as $s): ?><script type="module" src="<?= e($s) ?>?v=1"></script><?php endforeach; ?>
</body>
</html>
<?php
}
