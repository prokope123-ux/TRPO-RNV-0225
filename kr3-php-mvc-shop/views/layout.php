<?php
/** @var string $title @var string $content @var \Shop\Model\ShopPage $shop @var string $currentPath */
$nav = ['/' => 'Главная', '/catalog' => 'Каталог', '/about' => 'О магазине'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> — <?= e($shop->storeName) ?></title>
  <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<header class="site-header">
  <a class="brand" href="/"><?= e($shop->storeName) ?></a>
  <nav aria-label="Основная навигация">
    <?php foreach ($nav as $path => $label): ?>
      <a href="<?= e($path) ?>"<?= $currentPath === $path ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
</header>
<main>
<?= $content ?>
</main>
<footer class="site-footer">
  <?= e($shop->storeName) ?> · учебный MVC-магазин · ТРПО, КР3
</footer>
</body>
</html>
