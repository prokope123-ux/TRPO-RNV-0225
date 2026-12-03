<?php /** @var list<array{id: int, title: string, price: int}> $items */ ?>
<h1>Каталог</h1>
<?php if ($items === []): ?>
  <p class="empty">В каталоге пока нет товаров.</p>
<?php else: ?>
  <div class="grid">
    <?php foreach ($items as $item): ?>
      <article class="card product">
        <h3><?= e($item['title']) ?></h3>
        <p class="price"><?= e(number_format($item['price'], 0, ',', ' ')) ?> ₽</p>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
