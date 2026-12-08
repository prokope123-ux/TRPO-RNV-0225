<?php /** @var \Shop\Model\Product $product @var string $back */ ?>
<p class="crumbs"><a href="/catalog">← Каталог</a></p>
<section class="card product-page">
  <span class="badge"><?= e($product->category->name) ?></span>
  <h1><?= e($product->name) ?></h1>
  <p class="price big"><?= e($product->formattedPrice()) ?></p>
  <dl class="props">
    <dt>Артикул</dt><dd>№ <?= $product->id ?></dd>
    <dt>Категория</dt><dd><?= e($product->category->name) ?></dd>
    <dt>Наличие</dt>
    <dd class="stock <?= $product->inStock() ? 'in' : 'out' ?>"><?= $product->inStock() ? 'В наличии: ' . $product->stock . ' шт.' : 'Нет в наличии' ?></dd>
  </dl>
  <?= $this->partial('partials/add-to-cart', ['product' => $product, 'back' => $back]) ?>
</section>
