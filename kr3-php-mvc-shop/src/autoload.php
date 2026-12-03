<?php
declare(strict_types=1);

/**
 * Учебная автозагрузка по правилу PSR-4: пространство имён Shop\ соответствует каталогу src/.
 * Shop\Controller\HomeController -> src/Controller/HomeController.php
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'Shop\\';
    if (!str_starts_with($class, $prefix)) {
        return; // чужие классы (PHP, библиотеки) здесь не загружаем
    }

    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// Функции не загружаются автозагрузчиком классов — подключаем helper с e() один раз.
require_once __DIR__ . '/Core/helpers.php';
