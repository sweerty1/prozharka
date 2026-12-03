<?php
// Каталог меню с фильтром по категориям и поиском (ФТ-1, ФТ-2).
$cats = categories();
$cat = (int)($_GET['cat'] ?? 0);
$search = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60);
$list = dishes($cat ?: null, $search);
page_head('Меню', 'Меню бургерной «Прожарка»: бургеры из мраморной говядины, закуски, салаты, напитки и десерты. Заказ онлайн.', ['active' => 'menu']);
?>
<section class="wrap page-head">
  <p class="eyebrow">Меню</p>
  <h1 class="reveal">Огонь, мясо и <span class="gold">ничего лишнего</span></h1>
  <div class="toolbar">
    <nav class="chips" aria-label="Категории">
      <a class="chip <?= !$cat ? 'is-active' : '' ?>" href="/menu">Всё</a>
      <?php foreach ($cats as $c): ?><a class="chip <?= $cat === (int)$c['id'] ? 'is-active' : '' ?>" href="/menu?cat=<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
    </nav>
    <form class="search" method="get" action="/menu" role="search">
      <?php if ($cat): ?><input type="hidden" name="cat" value="<?= $cat ?>"><?php endif; ?>
      <input type="search" name="q" value="<?= e($search) ?>" placeholder="Поиск: бекон, курица, трюфель…" aria-label="Поиск по меню">
    </form>
  </div>
</section>
<section class="wrap" style="padding-bottom:90px">
  <?php if (!$list): ?><p class="empty">Ничего не найдено. Попробуйте другой запрос или <a href="/builder">соберите свой бургер</a>.</p><?php endif; ?>
  <div class="grid">
    <?php foreach ($list as $i => $d): ?>
      <article class="card reveal" data-tilt data-delay="<?= ($i % 4) * .06 ?>">
        <a class="card-img" href="/dish?id=<?= (int)$d['id'] ?>"><img src="/<?= e($d['image_url']) ?>" alt="<?= e($d['name']) ?>" loading="lazy" width="400" height="300"></a>
        <div class="card-body">
          <span class="badge"><?= e($d['category']) ?></span>
          <h3 style="margin-top:10px"><a href="/dish?id=<?= (int)$d['id'] ?>" style="color:inherit"><?= e($d['name']) ?></a></h3>
          <p><?= e($d['description']) ?></p>
          <div class="card-foot"><div><span class="price"><?= money($d['price']) ?></span><div class="weight"><?= (int)$d['weight_g'] ?> г</div></div><button class="btn btn-sm" data-add-dish="<?= (int)$d['id'] ?>">В корзину</button></div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php page_foot();
