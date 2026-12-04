<?php
// Карточка блюда: фото, описание, состав, калорийность (ФТ-2), отзывы гостей о блюде.
$d = dish((int)($_GET['id'] ?? 0));
if (!$d) { http_response_code(404); require __DIR__ . '/404.php'; return; }
$c = client();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $c) {
    check_csrf();
    try {
        save_dish_review($c, (int)$d['id'], (int)($_POST['rating'] ?? 0), (string)($_POST['comment'] ?? ''));
        flash('Спасибо за отзыв!');
        redirect('dish?id=' . (int)$d['id'] . '#reviews');
    } catch (RuntimeException $ex) { $error = $ex->getMessage(); }
}
$comp = dish_composition((int)$d['id']);
$kcal = dish_calories((int)$d['id']);
$reviews = dish_reviews((int)$d['id']);
$avg = $reviews ? round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1) : 0;
$mine = null;
if ($c) foreach ($reviews as $r) if ((int)$r['client_id'] === (int)$c['id']) $mine = $r;
$form = $error ? ['rating' => (int)($_POST['rating'] ?? 0), 'comment' => (string)($_POST['comment'] ?? '')]
               : ['rating' => (int)($mine['rating'] ?? 0), 'comment' => (string)($mine['comment'] ?? '')];
$schema = ['@context' => 'https://schema.org', '@type' => 'MenuItem', 'name' => $d['name'], 'description' => $d['description'],
    'image' => '/' . $d['image_url'], 'offers' => ['@type' => 'Offer', 'price' => (float)$d['price'], 'priceCurrency' => 'RUB']];
if ($reviews) $schema['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $avg, 'reviewCount' => count($reviews)];
page_head($d['name'], $d['name'] . ' — ' . $d['description'] . ' Цена ' . money($d['price']) . '.', ['active' => 'menu', 'schema' => $schema]);
?>
<section class="wrap dish-page">
  <div class="dish-photo reveal" data-tilt><img src="/<?= e($d['image_url']) ?>" alt="<?= e($d['name']) ?>" width="640" height="480"></div>
  <div>
    <p class="eyebrow"><a href="/menu?cat=<?= (int)$d['category_id'] ?>"><?= e($d['category']) ?></a></p>
    <h1 style="font-size:clamp(40px,5vw,68px)"><?= e($d['name']) ?></h1>
    <?php if ($reviews): ?><p><a href="#reviews" class="rating-link"><span class="stars"><?= stars_html($avg) ?></span> <?= number_format($avg, 1, ',', '') ?> · <?= count($reviews) ?> <?= plural(count($reviews), 'отзыв', 'отзыва', 'отзывов') ?></a></p><?php endif; ?>
    <p class="muted" style="font-size:18px"><?= e($d['description']) ?></p>
    <p><span class="badge"><?= (int)$d['weight_g'] ?> г</span> <?php if ($kcal): ?><span class="badge"><?= $kcal ?> ккал</span><?php endif; ?></p>
    <?php if ($comp): ?>
      <h3 style="margin-top:26px">Состав</h3>
      <ul class="comp"><?php foreach ($comp as $ci): ?><li><span><?= e($ci['name']) ?><?= $ci['quantity'] > 1 ? ' ×' . (int)$ci['quantity'] : '' ?></span><span class="muted"><?= e($ci['grp']) ?></span></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;margin-top:26px">
      <span class="price" style="font-size:40px"><?= money($d['price']) ?></span>
      <div class="qty" data-qty><button type="button" data-step="-1" aria-label="Меньше">−</button><span data-qty-value>1</span><button type="button" data-step="1" aria-label="Больше">+</button></div>
      <button class="btn" data-add-dish="<?= (int)$d['id'] ?>" data-use-qty>В корзину</button>
    </div>
    <?php if ($comp): ?><p style="margin-top:24px"><a class="btn btn-ghost btn-sm" href="/builder?from=<?= (int)$d['id'] ?>">Изменить состав в конструкторе</a></p><?php endif; ?>
  </div>
</section>
<section class="wrap dish-reviews" id="reviews">
  <div class="dish-reviews-head">
    <div><p class="eyebrow">Отзывы</p><h2>Что говорят <span class="gold">гости</span></h2></div>
    <?php if ($reviews): ?><div class="rating-big"><b><?= number_format($avg, 1, ',', '') ?></b><span class="stars"><?= stars_html($avg) ?></span><span class="muted small"><?= count($reviews) ?> <?= plural(count($reviews), 'отзыв', 'отзыва', 'отзывов') ?></span></div><?php endif; ?>
  </div>
  <div class="dish-reviews-grid">
    <div class="review-list">
      <?php if (!$reviews): ?><p class="muted">Отзывов пока нет — станьте первым!</p><?php endif; ?>
      <?php foreach ($reviews as $r): ?>
        <article class="review">
          <div class="review-top"><b><?= e($r['author_name']) ?></b><span class="stars" aria-label="Оценка <?= (int)$r['rating'] ?> из 5"><?= stars_html((int)$r['rating']) ?></span></div>
          <p><?= nl2br(e($r['comment'])) ?></p>
          <p class="muted small" style="margin:0"><?= date('d.m.Y', strtotime($r['created_at'])) ?><?= $r['verified'] ? ' · <span class="gold">заказывал(а) это блюдо</span>' : '' ?></p>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="panel review-form">
      <?php if ($c): ?>
        <form method="post" action="/dish?id=<?= (int)$d['id'] ?>#reviews">
          <?= csrf_field() ?>
          <h3><?= $mine ? 'Ваш отзыв' : 'Оставить отзыв' ?></h3>
          <?php if ($error): ?><p class="builder-errors" role="alert"><?= e($error) ?></p><?php endif; ?>
          <label>Оценка</label>
          <div class="rating" role="radiogroup" aria-label="Оценка"><?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" name="rating" id="dr<?= $i ?>" value="<?= $i ?>" required <?= $form['rating'] === $i ? 'checked' : '' ?>><label for="dr<?= $i ?>" title="<?= $i ?> из 5">★</label><?php endfor; ?></div>
          <label for="drText">Отзыв</label>
          <textarea name="comment" id="drText" rows="4" minlength="5" maxlength="1000" required placeholder="Что понравилось, что улучшить?"><?= e($form['comment']) ?></textarea>
          <button class="btn btn-sm" style="margin-top:12px"><?= $mine ? 'Обновить отзыв' : 'Отправить отзыв' ?></button>
        </form>
      <?php else: ?>
        <h3>Оставить отзыв</h3>
        <p class="muted">Отзывы могут писать зарегистрированные гости.</p>
        <a class="btn btn-sm" href="/account?next=/dish?id=<?= (int)$d['id'] ?>">Войти или зарегистрироваться</a>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php page_foot();
