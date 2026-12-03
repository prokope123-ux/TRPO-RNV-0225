<?php
declare(strict_types=1);

/**
 * ПР 9: сценарии из data/pr09/cart_scenarios.json и товары из data/pr09/products.json.
 *
 * Часть 1 — товары и цены из dataset ПР 9 (Книга 900, Курс 2500, Мышь 1800, Клавиатура 4300):
 *           после каждой последовательности шагов сверяются количества и итоговая сумма на странице /cart.
 * Часть 2 — те же сценарии на реальном каталоге магазина (data/products.json).
 * Часть 3 — негативные проверки: POST → redirect, flash, пустая корзина без warning, неверные значения.
 * Запуск: php tests/cart_scenarios.php
 */

require __DIR__ . '/lib.php';

$root = dirname(__DIR__);
$scenarios = json_decode((string) file_get_contents("{$root}/data/pr09/cart_scenarios.json"), true, 512, JSON_THROW_ON_ERROR);
$dataset = json_decode((string) file_get_contents("{$root}/data/pr09/products.json"), true, 512, JSON_THROW_ON_ERROR);
$real = json_decode((string) file_get_contents("{$root}/data/products.json"), true, 512, JSON_THROW_ON_ERROR);

/** @return array<int, int|float> id => цена */
function prices(array $rows): array
{
    $result = [];
    foreach ($rows as $row) {
        $result[(int) $row['id']] = $row['price'];
    }

    return $result;
}

/** Временная копия data/ (+ подмена products.json) и каталог для session. */
function sandbox(string $root, ?array $products = null): array
{
    $dir = sys_get_temp_dir() . '/shop-test-' . getmypid() . '-' . bin2hex(random_bytes(3));
    mkdir($dir . '/data', 0775, true);
    mkdir($dir . '/storage', 0775, true);
    foreach (glob("{$root}/data/*") as $file) {
        if (is_file($file)) {
            copy($file, $dir . '/data/' . basename($file));
        }
    }
    if ($products !== null) {
        file_put_contents($dir . '/data/products.json', json_encode($products, JSON_UNESCAPED_UNICODE));
    }

    return [$dir . '/data', $dir . '/storage', $dir];
}

function rmTree(string $dir): void
{
    foreach (array_diff(scandir($dir) ?: [], ['.', '..']) as $name) {
        is_dir("{$dir}/{$name}") ? rmTree("{$dir}/{$name}") : unlink("{$dir}/{$name}");
    }
    rmdir($dir);
}

/** Выполняет шаг «add:1», «remove:3» или «set:4:3» как POST-запрос и возвращает ответ. */
function runStep(Http $http, string $step): array
{
    $parts = explode(':', $step);
    $form = ['product_id' => $parts[1]];
    if ($parts[0] === 'set') {
        $form['quantity'] = $parts[2];
    }
    $route = ['add' => '/cart/add', 'remove' => '/cart/remove', 'set' => '/cart/update'][$parts[0]];

    return $http->post($route, $form);
}

/** @return array{lines: array<int, int>, total: ?int, empty: bool} состояние корзины по HTML страницы /cart */
function readCart(Http $http): array
{
    $page = $http->get('/cart');
    preg_match_all('/name="product_id" value="(\d+)">\s*<label[^>]*>[^<]*<\/label>\s*<input[^>]*name="quantity" value="(\d+)"/u', $page['body'], $m, PREG_SET_ORDER);
    $lines = [];
    foreach ($m as $row) {
        $lines[(int) $row[1]] = (int) $row[2];
    }
    $total = preg_match('/class="num total">([^<]+)</u', $page['body'], $t) ? (int) preg_replace('/\D+/u', '', $t[1]) : null;

    return ['lines' => $lines, 'total' => $total, 'empty' => str_contains($page['body'], 'class="empty"') && $lines === [], 'status' => $page['status']];
}

/** Ожидаемая сумма: количество × цена по каждой позиции. */
function expectedTotal(array $expected, array $prices): int
{
    $sum = 0;
    foreach ($expected as $id => $qty) {
        $sum += $prices[(int) $id] * $qty;
    }

    return (int) $sum;
}

/** Прогоняет все сценарии dataset на сервере с заданными данными. */
function runScenarios(string $label, array $scenarios, array $prices, ?array $products, string $root): void
{
    [$dataDir, $storageDir, $tmp] = sandbox($root, $products);
    $server = new Server();
    $server->start(['SHOP_DATA_DIR' => $dataDir, 'SHOP_STORAGE_DIR' => $storageDir]);

    foreach ($scenarios as $i => $scenario) {
        $http = new Http($server->base); // новый клиент = новая session
        $name = implode(' → ', $scenario['steps']);
        T::title("{$label}. Сценарий " . ($i + 1) . ": {$name}");

        $statuses = [];
        foreach ($scenario['steps'] as $step) {
            $statuses[] = runStep($http, $step)['status'];
        }
        T::check('каждый POST-шаг ответил redirect 302', array_unique($statuses) === [302], implode(',', $statuses));

        $cart = readCart($http);
        $expected = array_map('intval', $scenario['expected']);
        $expectedKeys = array_map('intval', array_keys($expected));
        $expected = array_combine($expectedKeys, array_values($expected)) ?: [];
        ksort($expected);
        $actual = $cart['lines'];
        ksort($actual);

        T::check('количества совпали с expected ' . json_encode($scenario['expected']), $actual === $expected, 'получено ' . json_encode($actual));
        if ($expected === []) {
            T::check('корзина пуста: показано пустое состояние', $cart['empty']);
        } else {
            $sum = expectedTotal($expected, $prices);
            T::check("итоговая сумма = {$sum}", $cart['total'] === $sum, 'на странице ' . var_export($cart['total'], true));
        }
    }

    T::check("{$label}: нет PHP warnings/notices в логе сервера", $server->phpProblems() === [], implode(' | ', $server->phpProblems()));
    $server->stop();
    rmTree($tmp);
}

// Часть 1: товары dataset ПР 9 дополняются полями, которых требует модель магазина (категория, остаток).
$fromDataset = array_map(static fn (array $p): array => $p + ['category_id' => 1, 'stock' => 10], $dataset);
runScenarios('Dataset ПР 9', $scenarios, prices($dataset), $fromDataset, $root);

// Часть 2: те же сценарии на реальном каталоге.
runScenarios('Каталог магазина', $scenarios, prices($real), null, $root);

// Часть 3: негативные и системные проверки.
[$dataDir, $storageDir, $tmp] = sandbox($root);
$server = new Server();
$server->start(['SHOP_DATA_DIR' => $dataDir, 'SHOP_STORAGE_DIR' => $storageDir]);

T::title('Прямой переход на /cart в новой (приватной) сессии');
$fresh = new Http($server->base);
$page = $fresh->get('/cart');
T::check('GET /cart без session-ключей → 200', $page['status'] === 200);
T::check('показано представление пустой корзины', str_contains($page['body'], 'В корзине пока ничего нет'));
T::check('счётчик в шапке показывает 0', str_contains($page['body'], 'товаров в корзине: 0'));

T::title('POST → Redirect → GET и flash-сообщение');
$http = new Http($server->base);
$add = $http->post('/cart/add', ['product_id' => 1, 'back' => '/catalog?category=2']);
T::check('POST /cart/add → 302', $add['status'] === 302);
T::check('redirect ведёт обратно на каталог с фильтром', ($add['headers']['location'] ?? '') === '/catalog?category=2', $add['headers']['location'] ?? '');
$after = $http->get('/catalog?category=2');
T::check('flash «Товар добавлен в корзину.» показан один раз', str_contains($after['body'], 'Товар добавлен в корзину.'));
T::check('счётчик в шапке стал 1', str_contains($after['body'], 'товаров в корзине: 1'));
T::check('при повторной загрузке flash исчез', !str_contains($http->get('/catalog?category=2')['body'], 'Товар добавлен в корзину.'));
$http->get('/cart');
$http->get('/cart');
T::check('обновление страницы /cart не повторяет добавление (количество = 1)', readCart($http)['lines'] === [1 => 1]);

T::title('Счётчик считает единицы товара, а не позиции');
$http->post('/cart/add', ['product_id' => 1]);
$http->post('/cart/add', ['product_id' => 2]);
T::check('1 + 1 + 1 = 3 в шапке', str_contains($http->get('/cart')['body'], 'товаров в корзине: 3'));

T::title('Некорректный ввод не меняет корзину');
$before = readCart($http)['lines'];
foreach (['0', '-1', 'abc', '1.5', '', '100'] as $bad) {
    $res = $http->post('/cart/update', ['product_id' => 1, 'quantity' => $bad]);
    T::check('quantity=' . var_export($bad, true) . ' → 302 и сообщение об ошибке', $res['status'] === 302 && str_contains($http->get('/cart')['body'], 'flash-error'));
}
T::check('количества не изменились и не отрицательные', readCart($http)['lines'] === $before);
T::check('POST без product_id → 302, корзина цела', $http->post('/cart/add', [])['status'] === 302 && readCart($http)['lines'] === $before);
T::check('product_id=99999 → 404', $http->post('/cart/add', ['product_id' => 99999])['status'] === 404);
T::check('product_id=abc → 302 (ошибка в flash), корзина цела', $http->post('/cart/add', ['product_id' => 'abc'])['status'] === 302 && readCart($http)['lines'] === $before);
T::check('товар без остатка (id 11) не добавляется', $http->post('/cart/add', ['product_id' => 11])['status'] === 302 && !isset(readCart($http)['lines'][11]));
T::check('удаление отсутствующей позиции → 302 без ошибки PHP', $http->post('/cart/remove', ['product_id' => 5])['status'] === 302);
T::check('изменение несуществующей в корзине позиции не создаёт её', $http->post('/cart/update', ['product_id' => 7, 'quantity' => 2])['status'] === 302 && !isset(readCart($http)['lines'][7]));

T::title('Безопасность форм');
T::check('GET /cart/add не меняет состояние (маршрута нет → 404)', $http->get('/cart/add?product_id=3')['status'] === 404 && !isset(readCart($http)['lines'][3]));
foreach (['//evil.example/x', 'https://evil.example', "/a\r\nSet-Cookie: x=1", "\\\\evil"] as $evil) {
    $res = $http->post('/cart/add', ['product_id' => 3, 'back' => $evil]);
    T::check('back=' . json_encode($evil) . ' → redirect на /cart, не наружу', ($res['headers']['location'] ?? '') === '/cart', $res['headers']['location'] ?? '');
}

T::title('Очистка корзины');
T::check('POST /cart/clear → 302', $http->post('/cart/clear')['status'] === 302);
T::check('после очистки корзина пуста', readCart($http)['empty']);

T::title('Лог сервера');
T::check('нет PHP warnings/notices/fatal', $server->phpProblems() === [], implode(' | ', $server->phpProblems()));
$server->stop();
rmTree($tmp);

exit(T::summary());
