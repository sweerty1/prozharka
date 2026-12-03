<?php
// Авторы фотографий (лицензии CC BY 2.0 и CC0 требуют указания источника).
$credits = require __DIR__ . '/../photo_credits.php';
page_head('Фотографии', 'Авторы и лицензии фотографий сайта.');
?>
<section class="wrap page-head" style="padding-bottom:90px">
  <p class="eyebrow">Источники</p><h1 style="font-size:56px">Фотографии</h1>
  <div class="panel"><table class="table"><tr><th>Файл</th><th>Название</th><th>Автор</th><th>Лицензия</th></tr>
    <?php foreach ($credits as [$f, $t, $a, $l, $u]): ?><tr><td><?= e($f) ?></td><td><a href="<?= e($u) ?>" rel="nofollow noopener" target="_blank"><?= e($t) ?></a></td><td><?= e($a) ?></td><td>CC <?= e($l) ?></td></tr><?php endforeach; ?>
  </table></div>
</section>
<?php page_foot();
