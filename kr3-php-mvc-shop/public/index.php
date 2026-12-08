<?php
declare(strict_types=1);

// Единая точка входа. Здесь нет ни HTML, ни сборки зависимостей: файл только подключает
// автозагрузку и запускает приложение (всё остальное — в Shop\Application).
$root = dirname(__DIR__);

require_once "{$root}/src/autoload.php";

(new Shop\Application($root))->run();
