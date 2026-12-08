<?php
/**
 * @var string $heading
 * @var string $message
 * @var ?string $details техническая причина — только в локальном режиме (SHOP_ENV=local)
 */
?>
<section class="card error-page">
  <span class="badge danger">Ошибка 500</span>
  <h1><?= e($heading) ?></h1>
  <p><?= e($message) ?></p>
  <?php if ($details !== null): ?>
    <p class="debug"><strong>Локальный режим:</strong> <code><?= e($details) ?></code></p>
  <?php endif; ?>
  <a class="button" href="/">На главную</a>
</section>
