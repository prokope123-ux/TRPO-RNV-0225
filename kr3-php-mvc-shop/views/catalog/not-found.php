<?php /** @var string $id */ ?>
<section class="card error-page">
  <span class="badge danger">Ошибка 404</span>
  <h1>Товар не найден</h1>
  <p>Товара с номером «<?= e($id) ?>» в каталоге нет.</p>
  <a class="button" href="/catalog">Вернуться в каталог</a>
</section>
