<?php
/**
 * @var string $title @var string $content @var \Shop\Model\ShopPage $shop @var string $currentPath
 * @var int $cartCount число единиц товара в корзине
 * @var array{type: string, message: string}|null $flash одноразовое сообщение
 */
$nav = ['/' => 'Главная', '/catalog' => 'Каталог', '/about' => 'О магазине'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> — <?= e($shop->storeName) ?></title>
  <link rel="icon" href="/img/shop-logo.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<header class="site-header">
  <a class="brand" href="/"><?= e($shop->storeName) ?></a>
  <nav aria-label="Основная навигация">
    <?php foreach ($nav as $path => $label): ?>
      <a href="<?= e($path) ?>"<?= $currentPath === $path ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
    <a href="/cart"<?= $currentPath === '/cart' ? ' class="active" aria-current="page"' : '' ?>>Корзина
      <span class="cart-count<?= $cartCount === 0 ? ' zero' : '' ?>" aria-label="товаров в корзине: <?= $cartCount ?>"><?= $cartCount ?></span></a>
  </nav>
</header>
<main>
<?php if ($flash !== null): ?>
  <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<?= $content ?>
</main>
<footer class="site-footer">
  <?= e($shop->storeName) ?> · учебный MVC-магазин · ТРПО, КР3
</footer>
</body>
</html>
