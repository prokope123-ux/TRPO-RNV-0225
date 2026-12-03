<?php
/**
 * Форма «В корзину»: изменение состояния только POST-запросом.
 * @var \Shop\Model\Product $product
 * @var string $back куда вернуться после добавления (внутренний адрес)
 */
?>
<?php if ($product->inStock()): ?>
  <form class="add-form" method="post" action="/cart/add">
    <input type="hidden" name="product_id" value="<?= $product->id ?>">
    <input type="hidden" name="back" value="<?= e($back) ?>">
    <button type="submit">В корзину</button>
  </form>
<?php else: ?>
  <button type="button" class="secondary" disabled>Нет в наличии</button>
<?php endif; ?>
