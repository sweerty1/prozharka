<?php
// Карточка блюда: фото, описание, состав, калорийность (ФТ-2).
$d = dish((int)($_GET['id'] ?? 0));
if (!$d) { http_response_code(404); require __DIR__ . '/404.php'; return; }
$comp = dish_composition((int)$d['id']);
$kcal = dish_calories((int)$d['id']);
$schema = ['@context' => 'https://schema.org', '@type' => 'MenuItem', 'name' => $d['name'], 'description' => $d['description'],
    'image' => '/' . $d['image_url'], 'offers' => ['@type' => 'Offer', 'price' => (float)$d['price'], 'priceCurrency' => 'RUB']];
page_head($d['name'], $d['name'] . ' — ' . $d['description'] . ' Цена ' . money($d['price']) . '.', ['active' => 'menu', 'schema' => $schema]);
?>
<section class="wrap dish-page">
  <div class="dish-photo reveal" data-tilt><img src="/<?= e($d['image_url']) ?>" alt="<?= e($d['name']) ?>" width="640" height="480"></div>
  <div>
    <p class="eyebrow"><a href="/menu?cat=<?= (int)$d['category_id'] ?>"><?= e($d['category']) ?></a></p>
    <h1 style="font-size:clamp(40px,5vw,68px)"><?= e($d['name']) ?></h1>
    <p class="muted" style="font-size:18px"><?= e($d['description']) ?></p>
    <p><span class="badge"><?= (int)$d['weight_g'] ?> г</span> <?php if ($kcal): ?><span class="badge"><?= $kcal ?> ккал</span><?php endif; ?></p>
    <?php if ($comp): ?>
      <h3 style="margin-top:26px">Состав</h3>
      <ul class="comp"><?php foreach ($comp as $c): ?><li><span><?= e($c['name']) ?><?= $c['quantity'] > 1 ? ' ×' . (int)$c['quantity'] : '' ?></span><span class="muted"><?= e($c['grp']) ?></span></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;margin-top:26px">
      <span class="price" style="font-size:40px"><?= money($d['price']) ?></span>
      <div class="qty" data-qty><button type="button" data-step="-1" aria-label="Меньше">−</button><span data-qty-value>1</span><button type="button" data-step="1" aria-label="Больше">+</button></div>
      <button class="btn" data-add-dish="<?= (int)$d['id'] ?>" data-use-qty>В корзину</button>
    </div>
    <?php if ($comp): ?><p style="margin-top:24px"><a class="btn btn-ghost btn-sm" href="/builder?from=<?= (int)$d['id'] ?>">Изменить состав в конструкторе</a></p><?php endif; ?>
  </div>
</section>
<?php page_foot();
