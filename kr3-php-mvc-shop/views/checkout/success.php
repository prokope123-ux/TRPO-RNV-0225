<?php
/**
 * Страница подтверждения: номер заказа, итоговая сумма и способ доставки.
 * Email, телефон и адрес здесь намеренно не выводятся.
 * @var \Shop\Model\Order $order
 */
use Shop\Support\Money;
?>
<section class="card success">
  <span class="badge ok">Заказ принят</span>
  <h1>Спасибо за заказ!</h1>
  <dl class="props">
    <dt>Номер заказа</dt><dd><strong><?= e($order->number()) ?></strong></dd>
    <dt>Товаров</dt><dd><?= $order->itemsCount() ?> шт. на <?= e(Money::format($order->itemsTotal())) ?></dd>
    <dt>Способ доставки</dt><dd><?= e($order->deliveryTitle) ?> (<?= $order->deliveryPrice == 0 ? 'бесплатно' : e(Money::format($order->deliveryPrice)) ?>)</dd>
    <dt>Итого к оплате</dt><dd class="total"><?= e(Money::format($order->total())) ?></dd>
  </dl>
  <p class="muted">Учебный заказ сохранён в файле storage/orders.json.</p>
  <a class="button" href="/catalog">Вернуться в каталог</a>
</section>
