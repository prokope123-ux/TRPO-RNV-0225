<?php /** @var \Shop\Model\ShopPage $page */ ?>
<section class="card hero">
  <div>
    <span class="badge">Главная</span>
    <h1><?= e($page->storeName) ?></h1>
    <p class="lead"><?= e($page->tagline) ?></p>
    <a class="button" href="/catalog">Перейти в каталог</a>
  </div>
  <img src="/img/shop-logo.svg" alt="Логотип магазина «<?= e($page->storeName) ?>»" width="450" height="260">
</section>

<section aria-labelledby="benefits-title">
  <h2 id="benefits-title">Преимущества</h2>
  <?php if ($page->benefits === []): ?>
    <p class="empty">Список преимуществ пока пуст.</p>
  <?php else: ?>
    <ul class="grid benefits">
      <?php foreach ($page->benefits as $i => $benefit): ?>
        <li class="card"><span class="num"><?= $i + 1 ?></span><h3><?= e($benefit) ?></h3></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
