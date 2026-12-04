<?php
// Главная страница (ФТ-1, ФТ-13): 3D-бургер, анатомия, хиты, конструктор, отзывы, рестораны.
$hits = array_slice(dishes((int)val("SELECT id FROM categories WHERE name = 'Бургеры'")), 0, 6);
$reviews = latest_reviews(3);
$locations = rows('SELECT * FROM locations ORDER BY id');
$schema = ['@context' => 'https://schema.org', '@type' => 'Restaurant', 'name' => 'Бургерная «Прожарка»', 'servesCuisine' => 'Бургеры',
    'priceRange' => '₽₽', 'telephone' => '+7 495 123-45-67', 'image' => '/img/photo/hero.webp',
    'address' => array_map(fn($l) => ['@type' => 'PostalAddress', 'streetAddress' => $l['address'], 'addressLocality' => 'Москва'], $locations)];
page_head(APP_NAME, '', ['active' => '', 'schema' => $schema]);
?>
<section class="wrap hero">
  <div>
    <p class="eyebrow reveal">Бургерная на открытом огне · Москва</p>
    <h1><span class="split">Бургер,</span><span class="gold split">прожаренный</span><span class="split">до совершенства</span></h1>
    <p class="lead reveal" data-delay=".2">Мраморная говядина, бриошь из собственной пекарни и угли из дуба. Закажите готовый бургер или соберите свой — в 3D, слой за слоем.</p>
    <div class="hero-actions reveal" data-delay=".35">
      <a class="btn" href="/builder">Собрать свой бургер</a>
      <a class="btn btn-ghost" href="/menu">Смотреть меню</a>
    </div>
    <div class="hero-badges reveal" data-delay=".5">
      <div><b>27</b><span>ингредиентов в конструкторе</span></div>
      <div><b>15 мин</b><span>от заказа до выдачи</span></div>
      <div><b>5%</b><span>бонусами с каждого заказа</span></div>
    </div>
  </div>
  <div class="hero-stage"><canvas id="hero3d" aria-label="3D-модель бургера"></canvas></div>
  <div class="scroll-hint">Листайте</div>
</section>

<div class="marquee" aria-hidden="true"><div class="marquee-track">
  <?php for ($i = 0; $i < 2; $i++): ?><span>Мраморная говядина</span><span>Бриошь каждое утро</span><span>Дубовые угли</span><span>Соусы собственного рецепта</span><span>Самовывоз и доставка</span><?php endfor; ?>
</div></div>

<section class="anatomy" aria-label="Из чего состоит бургер">
  <div class="wrap anatomy-sticky">
    <div>
      <p class="eyebrow">Анатомия вкуса</p>
      <h2>Каждый слой <span class="gold">имеет значение</span></h2>
      <p class="muted">Прокрутите страницу — бургер разберётся на слои и соберётся обратно.</p>
      <ol class="layer-list">
        <li><b>Бриошь</b><span>Мягкая сдобная булочка, обжаренная на гриле</span></li>
        <li><b>Соус «Прожарка»</b><span>Копчёная паприка, маринованный огурец, горчица</span></li>
        <li><b>Романо и котлета</b><span>150 г мраморной говядины, прожарка medium</span></li>
        <li><b>Чеддер и бекон</b><span>Выдержанный сыр тает на горячей котлете</span></li>
        <li><b>Овощи</b><span>Томат, красный лук, маринованный огурец</span></li>
        <li><b>Кунжутная шапка</b><span>И бургер готов к подаче</span></li>
      </ol>
    </div>
    <canvas id="anatomy3d" aria-label="Разлёт слоёв бургера"></canvas>
  </div>
</section>

<section class="section wrap">
  <div class="toolbar">
    <div><p class="eyebrow reveal">Хиты гриля</p><h2 class="reveal">Выбор <span class="gold">гостей</span></h2></div>
    <a class="btn btn-ghost reveal" href="/menu">Всё меню</a>
  </div>
  <div class="grid" style="margin-top:34px">
    <?php foreach ($hits as $i => $d): ?>
      <article class="card reveal" data-tilt data-delay="<?= $i * .08 ?>">
        <a class="card-img" href="/dish?id=<?= (int)$d['id'] ?>"><img src="/<?= e($d['image_url']) ?>" alt="<?= e($d['name']) ?>" loading="lazy" width="400" height="300"></a>
        <div class="card-body">
          <div class="card-head"><h3><a href="/dish?id=<?= (int)$d['id'] ?>" style="color:inherit"><?= e($d['name']) ?></a></h3><span class="price"><?= money($d['price']) ?></span></div>
          <p><?= e($d['description']) ?></p>
          <div class="card-foot"><span class="weight"><?= (int)$d['weight_g'] ?> г</span><button class="btn btn-sm" data-add-dish="<?= (int)$d['id'] ?>">В корзину</button></div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="section wrap">
  <div class="cta-builder reveal">
    <div>
      <p class="eyebrow">3D-конструктор</p>
      <h2>Соберите бургер <span class="gold">своей мечты</span></h2>
      <p class="muted">Выберите булочку, котлету, сыр, овощи и соусы — бургер соберётся на экране, а цена и калорийность посчитаются сразу. Сохраните рецепт и поделитесь им с друзьями.</p>
      <div class="steps">
        <div class="step"><b>01</b><p>Булочка и котлета</p></div>
        <div class="step"><b>02</b><p>Сыр, овощи, соусы</p></div>
        <div class="step"><b>03</b><p>В корзину или сохранить</p></div>
      </div>
      <p style="margin-top:30px"><a class="btn" href="/builder">Открыть конструктор</a></p>
    </div>
    <img src="/img/photo/grill.webp" alt="Бургер на гриле" loading="lazy" data-parallax="-10" width="560" height="420">
  </div>
</section>

<?php if ($reviews): ?>
<section class="section wrap">
  <p class="eyebrow reveal">Отзывы</p><h2 class="reveal">Говорят <span class="gold">гости</span></h2>
  <div class="reviews" style="margin-top:30px">
    <?php foreach ($reviews as $r): ?>
      <div class="review reveal"><div class="stars"><?= str_repeat('★', (int)$r['rating']) ?></div><p><?= e($r['comment']) ?></p><p class="muted small"><?= e($r['name']) ?></p></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="section wrap">
  <p class="eyebrow reveal">Рестораны</p><h2 class="reveal">Приходите <span class="gold">к огню</span></h2>
  <div class="places" style="margin-top:30px">
    <?php foreach ($locations as $l): ?>
      <div class="place reveal" data-tilt><h3><?= e($l['name']) ?></h3><p><?= e($l['address']) ?></p><p class="muted"><?= e($l['work_hours']) ?></p></div>
    <?php endforeach; ?>
  </div>
</section>
<?php page_foot(['/js/home3d.js']);
