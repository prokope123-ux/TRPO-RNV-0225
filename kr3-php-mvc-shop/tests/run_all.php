<?php
declare(strict_types=1);

/**
 * Запускает все проверки проекта подряд и печатает сводку.
 * Запуск: php tests/run_all.php   (код возврата 0 — всё прошло)
 */

$suites = [
    'catalog_cases.php' => 'ПР 8: каталог (catalog_cases.csv)',
    'cart_scenarios.php' => 'ПР 9: корзина (cart_scenarios.json)',
    'checkout_cases.php' => 'ПР 10: заказ (order_cases.json, CSRF, хранилище)',
    'route_tests.php' => 'ПР 11: маршруты (route_tests.csv)',
    'security_cases.php' => 'ПР 11: безопасность (security_cases.json)',
    'architecture_check.php' => 'ПР 11: архитектура (architecture_checklist.csv)',
    'hygiene.php' => 'ПР 11: lint, секреты, .gitignore',
];

$failed = 0;
echo "Набор проверок" . str_repeat(' ', 41) . "Результат\n";
echo str_repeat('-', 78) . "\n";
foreach ($suites as $file => $title) {
    $out = [];
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/' . $file) . ' 2>&1', $out, $code);
    $summary = '';
    foreach (array_reverse($out) as $line) {
        if (str_starts_with($line, 'Итого:')) {
            $summary = trim(substr($line, strlen('Итого:')));
            break;
        }
    }
    $ok = $code === 0 && $summary !== '';
    $failed += $ok ? 0 : 1;
    $pad = str_repeat(' ', max(1, 56 - mb_strlen($title))); // printf считает байты, а не символы
    echo ($ok ? '[ OK ]' : '[FAIL]') . " {$title}{$pad}" . ($summary ?: "код {$code}") . "\n";
}
echo str_repeat('-', 78) . "\n";
echo $failed === 0 ? 'Все наборы проверок пройдены.' : "Наборов с ошибками: {$failed}.";
echo "\n";
exit($failed === 0 ? 0 : 1);
