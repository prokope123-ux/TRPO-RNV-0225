<?php
declare(strict_types=1);

/**
 * ПР 11: data/pr11/security_cases.json — три класса входных данных:
 *   { "input": "<script>…", "expected": "escaped" }    строка с HTML должна выводиться экранированной;
 *   { "qty": -1,           "expected": "rejected" }    некорректное количество отклоняется;
 *   { "product_id": 99999, "expected": "not_found" }   неизвестный товар даёт «не найдено».
 * Каждый случай прогоняется на всех местах, где значение может попасть в приложение или в HTML.
 * Дополнительно проверяются пустые значения. Запуск: php tests/security_cases.php
 */

require __DIR__ . '/lib.php';

$root = dirname(__DIR__);
$cases = json_decode((string) file_get_contents("{$root}/data/pr11/security_cases.json"), true, 512, JSON_THROW_ON_ERROR);
[$dataDir, $storageDir, $tmp] = sandbox($root);
$server = new Server();
$server->start(['SHOP_DATA_DIR' => $dataDir, 'SHOP_STORAGE_DIR' => $storageDir]);

/** @return array<int, int> id => количество из HTML корзины */
function cartLines(Http $http): array
{
    $page = $http->get('/cart');
    preg_match_all('/name="product_id" value="(\d+)">\s*<label[^>]*>[^<]*<\/label>\s*<input[^>]*name="quantity" value="(\d+)"/u', $page['body'], $m, PREG_SET_ORDER);
    $lines = [];
    foreach ($m as $row) {
        $lines[(int) $row[1]] = (int) $row[2];
    }

    return $lines;
}

function checkoutToken(Http $http): string
{
    return preg_match('/name="_csrf" value="([0-9a-f]+)"/', $http->get('/checkout')['body'], $m) ? $m[1] : '';
}

/** Страница не содержит исполняемой разметки из $raw, но содержит её экранированный вид. */
function isEscaped(string $body, string $raw): bool
{
    return !str_contains($body, $raw) && str_contains($body, htmlspecialchars($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
}

foreach ($cases as $i => $case) {
    // ---------- escaped ----------
    if (($case['expected'] ?? '') === 'escaped') {
        $raw = (string) $case['input'];
        T::title('Случай ' . ($i + 1) . ': input = ' . $raw . ' → escaped');

        $http = new Http($server->base);
        $http->post('/cart/add', ['product_id' => 1]);

        $form = ['_csrf' => checkoutToken($http), 'name' => $raw, 'email' => $raw, 'phone' => $raw, 'delivery' => 'courier', 'address' => $raw];
        $res = $http->post('/checkout', $form);
        T::check('поля формы заказа: значения возвращены в форме экранированными', $res['status'] === 422 && isEscaped($res['body'], $raw));

        $valid = ['_csrf' => checkoutToken($http), 'name' => 'Иван', 'email' => 'ivan@example.test', 'delivery' => 'courier', 'address' => $raw . ' дом 1'];
        $res = $http->post('/checkout', $valid);
        T::check('адрес с HTML проходит как текст (заказ создан) …', $res['status'] === 302);
        $page = $http->get($res['headers']['location'] ?? '/');
        T::check('… и на странице подтверждения HTML не исполняется', !str_contains($page['body'], $raw));
        T::check('в хранилище значение лежит как текст, экранируется при выводе', str_contains((string) file_get_contents("{$storageDir}/orders.json"), 'alert(1)'));

        $res = $http->get('/catalog/' . rawurlencode($raw));
        T::check('адрес /catalog/{id}: 404, значение экранировано или не выводится', $res['status'] === 404 && !str_contains($res['body'], $raw));
        $res = $http->get('/catalog?category=' . rawurlencode($raw) . '&sort=' . rawurlencode($raw) . '&x=' . rawurlencode($raw));
        T::check('query-параметры category, sort и произвольный: HTML не выводится', $res['status'] === 200 && !str_contains($res['body'], $raw));
        $res = $http->get('/order/' . rawurlencode($raw));
        T::check('адрес /order/{id}: 404 без вывода значения', $res['status'] === 404 && !str_contains($res['body'], $raw));
        $res = $http->post('/cart/add', ['product_id' => $raw, 'back' => $raw]);
        T::check('POST product_id и back с HTML: 302, разметка в ответ не попадает', $res['status'] === 302 && !str_contains($res['body'], $raw));
        T::check('следующая страница тоже без исполняемой разметки', !str_contains($http->get('/cart')['body'], $raw));
        continue;
    }

    // ---------- rejected ----------
    if (array_key_exists('qty', $case)) {
        $qty = $case['qty'];
        T::title('Случай ' . ($i + 1) . ': qty = ' . json_encode($qty) . ' → rejected');
        $http = new Http($server->base);
        $http->post('/cart/add', ['product_id' => 1]);
        $http->post('/cart/add', ['product_id' => 1]);
        $before = cartLines($http);

        $res = $http->post('/cart/update', ['product_id' => 1, 'quantity' => $qty]);
        T::check("update quantity={$qty}: 302 с flash-ошибкой", $res['status'] === 302 && str_contains($http->get('/cart')['body'], 'flash-error'));
        T::check('количество в корзине не изменилось', cartLines($http) === $before, json_encode(cartLines($http)));
        T::check('отрицательное/нулевое количество не создаёт позицию', $http->post('/cart/update', ['product_id' => 2, 'quantity' => $qty])['status'] === 302 && !isset(cartLines($http)[2]));

        foreach (['0', '-1', '-0', '1e3', '0x10', ' 5', '5 ', '+5', '2.0', '١٢', '999999999999999999999', ''] as $bad) {
            $http->post('/cart/update', ['product_id' => 1, 'quantity' => $bad]);
        }
        $http->post('/cart/update', ['product_id' => 1, 'quantity' => ['5']]);
        T::check('ещё 13 «странных» значений (0, -0, 1e3, 0x10, пробелы, +5, 2.0, арабские цифры, очень большое, пусто, массив) не изменили корзину', cartLines($http) === $before, json_encode(cartLines($http)));

        $res = $http->post('/cart/add', ['product_id' => 3, 'quantity' => $qty]);
        T::check('quantity в POST /cart/add игнорируется: добавляется ровно 1 шт.', $res['status'] === 302 && (cartLines($http)[3] ?? 0) === 1);
        continue;
    }

    // ---------- not_found ----------
    if (array_key_exists('product_id', $case)) {
        $id = $case['product_id'];
        T::title('Случай ' . ($i + 1) . ': product_id = ' . json_encode($id) . ' → not_found');
        $http = new Http($server->base);
        $http->post('/cart/add', ['product_id' => 1]);
        $before = cartLines($http);

        T::check("GET /catalog/{$id} → 404 «Товар не найден»", ($r = $http->get("/catalog/{$id}"))['status'] === 404 && str_contains($r['body'], 'Товар не найден'));
        foreach (['add' => [], 'update' => ['quantity' => 2], 'remove' => []] as $action => $extra) {
            $r = $http->post("/cart/{$action}", ['product_id' => $id] + $extra);
            T::check("POST /cart/{$action} product_id={$id} → 404", $r['status'] === 404, (string) $r['status']);
        }
        T::check('корзина осталась прежней', cartLines($http) === $before);
        T::check("GET /order/{$id} → 404", $http->get("/order/{$id}")['status'] === 404);

        // «пустые» и некорректные идентификаторы — не «не найдено», а ошибка ввода
        foreach (['', '0', '-5', '1.5', 'abc', '1e2', ' 1', '١'] as $bad) {
            $r = $http->post('/cart/add', ['product_id' => $bad]);
            T::check('product_id=' . json_encode($bad) . ' → 302 (ошибка ввода), корзина цела', $r['status'] === 302 && cartLines($http) === $before, (string) $r['status']);
        }
        T::check('POST /cart/add без product_id → 302, корзина цела', $http->post('/cart/add')['status'] === 302 && cartLines($http) === $before);
        continue;
    }

    T::check('случай ' . ($i + 1) . ' известного вида', false, json_encode($case));
}

T::title('Пустые значения в форме заказа');
$http = new Http($server->base);
$http->post('/cart/add', ['product_id' => 1]);
$res = $http->post('/checkout', ['_csrf' => checkoutToken($http), 'name' => '', 'email' => '', 'phone' => '', 'delivery' => '', 'address' => '']);
T::check('все поля пустые → 422, у обязательных полей сообщения', $res['status'] === 422 && substr_count($res['body'], 'class="field-error"') === 3);
$res = $http->post('/checkout', ['_csrf' => checkoutToken($http), 'name' => '   ', 'email' => " \t ", 'delivery' => 'pickup']);
T::check('значения из пробелов считаются пустыми → 422', $res['status'] === 422 && substr_count($res['body'], 'class="field-error"') === 2);

T::title('Лог сервера');
T::check('нет PHP warnings/notices/fatal', $server->phpProblems() === [], implode(' | ', $server->phpProblems()));
$server->stop();
rmTree($tmp);

exit(T::summary());
