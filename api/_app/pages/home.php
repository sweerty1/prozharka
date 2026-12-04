<?php
// Главная страница (ФТ-1, ФТ-13): 3D-бургер, анатомия, хиты, конструктор, отзывы, рестораны.
$hits = array_slice(dishes((int)val("SELECT id FROM categories WHERE name = 'Бургеры'")), 0, 6);
$reviews = slider_reviews(10);
$ratings = dish_ratings();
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
          <?php if ($rt = $ratings[(int)$d['id']] ?? null): ?><a class="card-rating" href="/dish?id=<?= (int)$d['id'] ?>#reviews"><span class="stars"><?= stars_html($rt['avg']) ?></span> <?= number_format($rt['avg'], 1, ',', '') ?> (<?= $rt['cnt'] ?>)</a><?php endif; ?>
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
  <div class="rv-slider reveal" data-slider aria-roledescription="карусель" aria-label="Отзывы гостей">
    <div class="rv-viewport">
      <div class="rv-track" data-track>
        <?php foreach ($reviews as $k => $r): ?>
          <figure class="rv-slide" role="group" aria-roledescription="слайд" aria-label="<?= $k + 1 ?> из <?= count($reviews) ?>">
            <div class="stars" aria-label="Оценка <?= (int)$r['rating'] ?> из 5"><?= stars_html((int)$r['rating']) ?></div>
            <blockquote>«<?= e($r['comment']) ?>»</blockquote>
            <figcaption><b><?= e(explode(' ', trim($r['name']))[0]) ?></b><?php if ($r['dish']): ?> · о блюде <a href="/dish?id=<?= (int)$r['dish_id'] ?>#reviews"><?= e($r['dish']) ?></a><?php else: ?> · о заказе<?php endif; ?></figcaption>
          </figure>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if (count($reviews) > 1): ?>
      <div class="rv-nav">
        <button type="button" class="rv-arrow" data-prev aria-label="Предыдущий отзыв">←</button>
        <div class="rv-dots"><?php foreach ($reviews as $k => $r): ?><button type="button" data-dot="<?= $k ?>" aria-label="Отзыв <?= $k + 1 ?>"></button><?php endforeach; ?></div>
        <button type="button" class="rv-arrow" data-next aria-label="Следующий отзыв">→</button>
      </div>
    <?php endif; ?>
  </div>
</section>
<script>
// слайдер отзывов: автосмена каждые 5 с, стрелки, точки, свайп; пауза при наведении и фокусе
document.addEventListener('DOMContentLoaded', () => {
  const s = document.querySelector('[data-slider]'); if (!s) return;
  const track = s.querySelector('[data-track]'), n = track.children.length, dots = s.querySelectorAll('[data-dot]');
  let i = 0, timer = null, x0 = null;
  const go = (k) => {
    i = (k + n) % n;
    track.style.transform = `translateX(${-i * 100}%)`;
    [...track.children].forEach((el, j) => { el.inert = j !== i; });
    dots.forEach((d, j) => d.classList.toggle('is-active', j === i));
  };
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const play = () => { stop(); if (n > 1 && !reduce) timer = setInterval(() => go(i + 1), 5000); };
  const stop = () => clearInterval(timer);
  s.querySelector('[data-prev]')?.addEventListener('click', () => { go(i - 1); play(); });
  s.querySelector('[data-next]')?.addEventListener('click', () => { go(i + 1); play(); });
  dots.forEach((d) => d.addEventListener('click', () => { go(+d.dataset.dot); play(); }));
  s.addEventListener('mouseenter', stop); s.addEventListener('mouseleave', play);
  s.addEventListener('focusin', stop); s.addEventListener('focusout', play);
  s.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; stop(); }, { passive: true });
  s.addEventListener('touchend', (e) => { if (x0 === null) return; const dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) go(i + (dx < 0 ? 1 : -1)); x0 = null; play(); });
  go(0); play();
});
</script>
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
