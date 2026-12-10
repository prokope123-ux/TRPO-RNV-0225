<?php
declare(strict_types=1);

/**
 * ПР 11: все строки data/pr11/route_tests.csv (method;path;expected_status).
 * Для каждого маршрута проверяются метод, HTTP-статус и ожидаемый результат (страница, заголовок Location).
 * Дополнительно: изменение состояния магазина возможно только через POST, защитные заголовки, маршруты dataset.
 * Запуск: php tests/route_tests.php
 */

require __DIR__ . '/lib.php';

$root = dirname(__DIR__);
[$dataDir, $storageDir, $tmp] = sandbox($root);
$server = new Server();
$server->start(['SHOP_DATA_DIR' => $dataDir, 'SHOP_STORAGE_DIR' => $storageDir]);

/** Ожидаемый результат, помимо статуса: «METHOD путь» => [описание, проверка по ответу]. */
$expectations = [
    'GET /' => ['главная страница с заголовком магазина', static fn (array $r): bool => str_contains($r['body'], '<h1>Учебный магазин</h1>')],
    'GET /catalog' => ['каталог со списком товаров', static fn (array $r): bool => str_contains($r['body'], 'Найдено товаров: 24')],
    'GET /cart' => ['пустая корзина без warning', static fn (array $r): bool => str_contains($r['body'], 'В корзине пока ничего нет')],
    'GET /unknown' => ['собственная страница 404', static fn (array $r): bool => str_contains($r['body'], 'Страница не найдена')],
    'POST /cart/add' => ['redirect на /cart (товар не указан → flash-ошибка)', static fn (array $r): bool => ($r['headers']['location'] ?? '') === '/cart'],
];

T::title('route_tests.csv: метод, статус и ожидаемый результат');
$rows = readCsv("{$root}/data/pr11/route_tests.csv");
T::check('в файле есть маршруты (' . count($rows) . ')', $rows !== []);
foreach ($rows as $row) {
    $key = "{$row['method']} {$row['path']}";
    $http = new Http($server->base); // каждая строка — новая session
    $res = $http->request($row['method'], $row['path']);
    T::check("{$key} → {$row['expected_status']}", $res['status'] === (int) $row['expected_status'], 'получен ' . $res['status']);
    if (isset($expectations[$key])) {
        T::check("{$key}: {$expectations[$key][0]}", $expectations[$key][1]($res));
    } else {
        T::check("{$key}: для маршрута не описан ожидаемый результат", false);
    }
}

T::title('Маршруты из routes.csv (dataset ПР 7)');
foreach (readCsv("{$root}/data/routes.csv") as $row) {
    $res = (new Http($server->base))->request($row['method'], $row['path']);
    $expected = $row['path'] === '/missing' ? 404 : 200;
    T::check("{$row['method']} {$row['path']} → {$expected} ({$row['controller']}::{$row['action']})", $res['status'] === $expected, (string) $res['status']);
}

T::title('Единый обработчик неизвестного маршрута');
foreach ([['GET', '/no-such-page'], ['GET', '/catalog/1/extra'], ['POST', '/'], ['POST', '/catalog'], ['GET', '/cart/add'], ['GET', '/cart/update'], ['GET', '/cart/remove'], ['GET', '/cart/clear'], ['DELETE', '/cart'], ['GET', '/index.php/../secret'], ['GET', '/..%2f..%2fetc/passwd']] as [$method, $path]) {
    $res = (new Http($server->base))->request($method, $path);
    T::check("{$method} {$path} → 404 со страницей магазина", $res['status'] === 404 && str_contains($res['body'], 'Учебный магазин'), (string) $res['status']);
}

$res = (new Http($server->base))->get('/storage/orders.json');
T::check('GET /storage/orders.json → 404: каталог storage вне public, файл заказов недоступен', $res['status'] === 404 && !str_contains($res['body'], 'contact'));

T::title('Состояние магазина не меняется через GET');
$http = new Http($server->base);
$http->post('/cart/add', ['product_id' => 1]);
$state = static function (Http $http) use ($storageDir): string {
    $cart = $http->get('/cart');
    preg_match_all('/name="quantity" value="(\d+)"/', $cart['body'], $q);
    preg_match('/товаров в корзине: (\d+)/u', $cart['body'], $count);

    return json_encode([$q[1], $count[1] ?? null, is_file("{$storageDir}/orders.json")]);
};
$before = $state($http);
$getRoutes = [];
foreach (array_merge(readCsv("{$root}/data/routes.csv"), require "{$root}/config/routes.php") as $route) {
    if (strtoupper($route['method']) === 'GET') {
        $getRoutes[] = str_replace('{id}', '1', $route['path']);
    }
}
foreach (array_unique($getRoutes) as $path) {
    $http->get($path);
}
T::check('после GET по всем GET-маршрутам (' . count(array_unique($getRoutes)) . ' шт.) корзина и заказы прежние', $state($http) === $before, $before . ' ≠ ' . $state($http));
foreach (['/cart/add?product_id=2', '/cart/update?product_id=1&quantity=5', '/cart/remove?product_id=1', '/cart/clear', '/checkout?name=Ivan&email=a@b.cc&delivery=pickup'] as $path) {
    $http->get($path);
}
T::check('GET с параметрами действий (add, update, remove, clear, checkout) ничего не меняет', $state($http) === $before);

T::title('Все маршруты, меняющие состояние, зарегистрированы только как POST');
$mutating = ['CartController::add', 'CartController::update', 'CartController::remove', 'CartController::clear', 'CheckoutController::submit'];
$all = array_merge(
    array_map(static fn (array $r): array => $r, readCsv("{$root}/data/routes.csv")),
    require "{$root}/config/routes.php"
);
foreach ($mutating as $name) {
    [$controller, $action] = explode('::', $name);
    $methods = array_values(array_unique(array_map(
        static fn (array $r): string => strtoupper($r['method']),
        array_filter($all, static fn (array $r): bool => $r['controller'] === $controller && $r['action'] === $action)
    )));
    T::check("{$name}: методы = " . implode(',', $methods), $methods === ['POST']);
}

T::title('Защитные заголовки');
$res = (new Http($server->base))->get('/');
foreach (['x-content-type-options' => 'nosniff', 'x-frame-options' => 'DENY', 'referrer-policy' => 'same-origin'] as $name => $value) {
    T::check("{$name}: {$value}", ($res['headers'][$name] ?? '') === $value);
}
T::check('Content-Security-Policy ограничивает источники и формы', str_contains($res['headers']['content-security-policy'] ?? '', "default-src 'self'") && str_contains($res['headers']['content-security-policy'] ?? '', "form-action 'self'"));
T::check('версия PHP не раскрывается (нет X-Powered-By)', !isset($res['headers']['x-powered-by']));
T::check('заголовки есть и у страницы 404', isset((new Http($server->base))->get('/nope')['headers']['x-frame-options']));
$fresh = new Http($server->base);
$fresh->get('/');
T::check('session-cookie выдаётся под именем shop_sid', isset($fresh->cookies['shop_sid']));

T::title('Лог сервера');
T::check('нет PHP warnings/notices/fatal', $server->phpProblems() === [], implode(' | ', $server->phpProblems()));
$server->stop();
rmTree($tmp);

exit(T::summary());
