<?php
/**
 * @var \Shop\Model\CheckoutData $old ранее введённые значения
 * @var array<string, string> $errors сообщения по полям
 * @var ?string $formError общая ошибка формы (CSRF, недоступное хранилище)
 * @var list<\Shop\Model\DeliveryMethod> $methods
 * @var list<\Shop\Model\CartLine> $lines
 * @var int|float $itemsTotal
 * @var string $csrfField @var string $csrfToken
 */
use Shop\Support\Money;

/** Атрибуты поля: подсветка ошибки и связь сообщения с полем для скринридеров. */
$invalid = static fn (string $field): string => isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="err-' . $field . '"' : '';
$message = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? '<p class="field-error" id="err-' . $field . '">' . e($errors[$field]) . '</p>' : '';
};
?>
<h1>Оформление заказа</h1>

<?php if ($formError !== null): ?>
  <div class="flash flash-error" role="alert"><?= e($formError) ?></div>
<?php elseif ($errors !== []): ?>
  <div class="flash flash-error" role="alert">Проверьте форму: исправьте поля, отмеченные красным.</div>
<?php endif; ?>

<div class="checkout">
  <form class="card checkout-form" method="post" action="/checkout" novalidate>
    <input type="hidden" name="<?= e($csrfField) ?>" value="<?= e($csrfToken) ?>">

    <fieldset>
      <legend>Контакт</legend>
      <label for="f-name">Имя</label>
      <input id="f-name" type="text" name="name" value="<?= e($old->name) ?>" maxlength="100" autocomplete="name" required<?= $invalid('name') ?>>
      <?= $message('name') ?>

      <label for="f-email">Email</label>
      <input id="f-email" type="email" name="email" value="<?= e($old->email) ?>" maxlength="254" autocomplete="email" required<?= $invalid('email') ?>>
      <?= $message('email') ?>

      <label for="f-phone">Телефон <span class="muted">(необязательно)</span></label>
      <input id="f-phone" type="tel" name="phone" value="<?= e($old->phone) ?>" maxlength="30" autocomplete="tel"<?= $invalid('phone') ?>>
      <?= $message('phone') ?>
    </fieldset>

    <fieldset>
      <legend>Доставка</legend>
      <?php foreach ($methods as $method): ?>
        <label class="choice">
          <input type="radio" name="delivery" value="<?= e($method->id) ?>"<?= $old->delivery === $method->id ? ' checked' : '' ?><?= $invalid('delivery') ?>>
          <?= e($method->label()) ?>
        </label>
      <?php endforeach; ?>
      <?= $message('delivery') ?>

      <label for="f-address">Адрес доставки <span class="muted">(для курьера)</span></label>
      <input id="f-address" type="text" name="address" value="<?= e($old->address) ?>" maxlength="200" autocomplete="street-address"<?= $invalid('address') ?>>
      <?= $message('address') ?>
    </fieldset>

    <button type="submit">Оформить заказ</button>
    <a class="back-link" href="/cart">← Вернуться в корзину</a>
  </form>

  <aside class="card summary" aria-labelledby="summary-title">
    <h2 id="summary-title">Состав заказа</h2>
    <ul class="summary-list">
      <?php foreach ($lines as $line): ?>
        <li><span><?= e($line->product->name) ?> × <?= $line->quantity ?></span><b><?= e(Money::format($line->subtotal())) ?></b></li>
      <?php endforeach; ?>
    </ul>
    <p class="summary-total"><span>Товары</span><b><?= e(Money::format($itemsTotal)) ?></b></p>
    <p class="muted">Стоимость доставки добавится к итогу на странице подтверждения.</p>
  </aside>
</div>
