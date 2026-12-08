<?php
/**
 * @var list<\Shop\Model\Product> $items
 * @var list<\Shop\Model\Category> $categories
 * @var ?int $categoryId
 * @var bool $knownCategory
 * @var string $sort
 * @var array<string, string> $sortLabels
 * @var string $back адрес текущей страницы для возврата после «В корзину»
 */
?>
<h1>Каталог</h1>

<form class="filters card" method="get" action="/catalog">
  <label>Категория
    <select name="category">
      <option value="">Все категории</option>
      <?php foreach ($categories as $category): ?>
        <option value="<?= $category->id ?>"<?= $categoryId === $category->id ? ' selected' : '' ?>><?= e($category->name) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Сортировка
    <select name="sort">
      <?php foreach ($sortLabels as $value => $label): ?>
        <option value="<?= e($value) ?>"<?= $sort === $value ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button type="submit">Показать</button>
  <?php if ($categoryId !== null): ?><a href="/catalog">Сбросить</a><?php endif; ?>
</form>

<?php if ($items === []): ?>
  <p class="empty">
    <?php if (!$knownCategory): ?>
      Категории с номером <?= (int) $categoryId ?> нет. <a href="/catalog">Показать все товары</a>
    <?php elseif ($categoryId !== null): ?>
      В выбранной категории пока нет товаров. <a href="/catalog">Показать все товары</a>
    <?php else: ?>
      В каталоге пока нет товаров.
    <?php endif; ?>
  </p>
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
        <?= $this->partial('partials/add-to-cart', ['product' => $product, 'back' => $back]) ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
