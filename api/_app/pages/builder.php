<?php
// 3D-конструктор бургера (ФТ-3) и сохранение рецепта (ФТ-9).
$data = builder_data();
$preset = []; $presetName = '';
if (!empty($_GET['r'])) {
    $b = row('SELECT * FROM custom_burgers WHERE share_token = ? AND is_saved = 1', [(string)$_GET['r']]);
    if ($b) { $preset = custom_burger_items((int)$b['id']); $presetName = $b['name']; }
} elseif (!empty($_GET['from'])) {
    $d = dish((int)$_GET['from']);
    if ($d) {
        foreach (dish_composition((int)$d['id']) as $c) $preset[(int)$c['id']] = (int)$c['quantity'];
        $presetName = $d['name'] . ' по-моему';
    }
} else {
    // стартовый набор: бриошь + говядина
    $preset = [(int)val("SELECT id FROM ingredients WHERE name = 'Бриошь'") => 1, (int)val("SELECT id FROM ingredients WHERE name = 'Мраморная говядина'") => 1];
}
$data['preset'] = (object)$preset;
page_head('3D-конструктор бургера', 'Соберите собственный бургер в 3D: булочка, котлета, сыр, овощи, соусы. Цена и калорийность считаются сразу.', ['active' => 'builder', 'body' => 'page-builder']);
?>
<section class="wrap page-head" style="padding-bottom:0">
  <p class="eyebrow">Конструктор</p>
  <h1 style="font-size:clamp(40px,5.5vw,76px)">Соберите <span class="gold">свой бургер</span></h1>
</section>
<section class="wrap builder">
  <div class="builder-stage">
    <span class="stage-hint">Потяните, чтобы повернуть</span>
    <canvas id="builder3d" aria-label="3D-модель собираемого бургера"></canvas>
    <div class="stage-info"><div><div class="muted small" id="bMeta"></div><div class="price" id="bPrice"></div></div></div>
  </div>
  <div>
    <div id="ingGroups"></div>
    <div class="panel">
      <label for="bName">Название бургера</label>
      <input id="bName" maxlength="100" value="<?= e($presetName ?: 'Мой бургер') ?>">
      <p class="builder-errors" id="bErrors" role="alert"></p>
      <div class="builder-actions">
        <button class="btn" id="bToCart" data-need-valid>В корзину</button>
        <?php if (client()): ?><button class="btn btn-ghost" id="bSave" data-need-valid>Сохранить рецепт</button>
        <?php else: ?><a class="btn btn-ghost" href="/account?next=/builder">Войти, чтобы сохранить рецепт</a><?php endif; ?>
        <button class="btn btn-ghost btn-sm" id="bReset" type="button">Сбросить</button>
      </div>
      <p class="small muted" id="bShare" style="margin-top:14px">Цена включает сборку и упаковку — <?= BUILDER_BASE_PRICE ?> ₽.</p>
    </div>
  </div>
</section>
<script>window.PZ_BUILDER = <?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_NUMERIC_CHECK) ?>;</script>
<?php page_foot(['/js/builder3d.js']);
