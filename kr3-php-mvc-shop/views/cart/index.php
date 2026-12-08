<?php
/**
 * @var list<\Shop\Model\CartLine> $lines
 * @var int|float $total
 */
use Shop\Support\Money;
?>
<h1>Корзина</h1>
<section class="card">
  <table class="cart-table">
    <caption class="sr-only">Товары в корзине</caption>
    <thead>
      <tr><th scope="col">Товар</th><th scope="col">Цена</th><th scope="col">Количество</th><th scope="col">Стоимость</th><th scope="col"><span class="sr-only">Действия</span></th></tr>
    </thead>
    <tbody>
    <?php foreach ($lines as $line): ?>
      <tr>
        <td><a href="/catalog/<?= $line->product->id ?>"><?= e($line->product->name) ?></a></td>
        <td><?= e($line->product->formattedPrice()) ?></td>
        <td>
          <form class="qty-form" method="post" action="/cart/update">
            <input type="hidden" name="product_id" value="<?= $line->product->id ?>">
            <label class="sr-only" for="qty-<?= $line->product->id ?>">Количество: <?= e($line->product->name) ?></label>
            <input id="qty-<?= $line->product->id ?>" type="number" name="quantity" value="<?= $line->quantity ?>" min="1" max="99" step="1" required>
            <button type="submit" class="secondary">Обновить</button>
          </form>
        </td>
        <td class="num"><?= e(Money::format($line->subtotal())) ?></td>
        <td>
          <form method="post" action="/cart/remove">
            <input type="hidden" name="product_id" value="<?= $line->product->id ?>">
            <button type="submit" class="danger-btn">Удалить</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr><th scope="row" colspan="3">Итого</th><td class="num total"><?= e(Money::format($total)) ?></td><td></td></tr>
    </tfoot>
  </table>
  <div class="cart-actions">
    <a href="/catalog">← Продолжить покупки</a>
    <div class="cart-buttons">
      <form method="post" action="/cart/clear"><button type="submit" class="secondary">Очистить корзину</button></form>
      <a class="button" href="/checkout">Оформить заказ</a>
    </div>
  </div>
</section>
