<?php /** @var list<\Shop\Model\Product> $items */ ?>
<h1>Каталог</h1>
<?php if ($items === []): ?>
  <p class="empty">В каталоге пока нет товаров.</p>
<?php else: ?>
  <p class="muted">Найдено товаров: <?= count($items) ?></p>
  <div class="grid">
    <?php foreach ($items as $product): ?>
      <article class="card product">
        <span class="badge"><?= e($product->category->name) ?></span>
        <h3><a href="/catalog/<?= $product->id ?>"><?= e($product->name) ?></a></h3>
        <p class="price"><?= e($product->formattedPrice()) ?></p>
        <p class="stock <?= $product->inStock() ? 'in' : 'out' ?>">
          <?= $product->inStock() ? 'В наличии: ' . $product->stock . ' шт.' : 'Нет в наличии' ?>
        </p>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
