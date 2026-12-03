<?php /** @var \Shop\Model\ShopPage $page */ ?>
<section class="card">
  <span class="badge">О магазине</span>
  <h1><?= e($page->storeName) ?></h1>
  <p class="lead"><?= e($page->tagline) ?></p>
  <p>Учебный проект по дисциплине «Технологии разработки программного обеспечения»: интернет-магазин на PHP без фреймворка, построенный по шаблону MVC.</p>
  <ul>
    <?php foreach ($page->benefits as $benefit): ?>
      <li><?= e($benefit) ?></li>
    <?php endforeach; ?>
  </ul>
</section>
