<?php
declare(strict_types=1);

/**
 * ПР 10: сценарии из data/pr10/order_cases.json, способы доставки из data/delivery_methods.json
 * и начальный набор заказов data/orders_seed.json.
 *
 * Часть 1 — валидатор без сети: valid из order_cases.json сверяется с результатом OrderValidator.
 * Часть 2 — те же случаи через HTTP (GET формы → POST с CSRF-токеном): статус, ошибки, заказ в orders.json.
 * Часть 3 — отдельные сценарии: пустая форма, неверный email, неизвестный способ доставки, корректный заказ,
 *           повторное заполнение формы, экранирование, CSRF, пустая корзина, подтверждение без лишних данных,
 *           нумерация от orders_seed.json и повреждённый файл заказов.
 * Запуск: php tests/checkout_cases.php
 */

require __DIR__ . '/lib.php';
require dirname(__DIR__) . '/src/autoload.php';

use Shop\Model\CheckoutData;
use Shop\Repository\DeliveryRepository;
use Shop\Validation\OrderValidator;

$root = dirname(__DIR__);
$cases = json_decode((string) file_get_contents("{$root}/data/pr10/order_cases.json"), true, 512, JSON_THROW_ON_ERROR);
$deliveryRows = json_decode((string) file_get_contents("{$root}/data/delivery_methods.json"), true, 512, JSON_THROW_ON_ERROR);

// ---------- Часть 1: валидатор ----------
T::title('Валидатор: order_cases.json');
$validator = new OrderValidator(new DeliveryRepository("{$root}/data/delivery_methods.json"));
foreach ($cases as $case) {
    $errors = $validator->validate(CheckoutData::fromInput($case['input']));
    T::check(
        "{$case['case']}: valid = " . var_export($case['valid'], true),
        ($errors === []) === $case['valid'],
        json_encode($errors, JSON_UNESCAPED_UNICODE)
    );
}

T::title('Валидатор: дополнительные правила');
$ok = ['name' => 'Анна-Мария', 'email' => 'anna@example.com', 'delivery' => 'courier', 'address' => 'Москва, ул. Ленина, 1'];
$check = static fn (array $input): array => $validator->validate(CheckoutData::fromInput($input));
T::check('курьер с адресом — корректно', $check($ok) === []);
T::check('курьер без адреса → ошибка address', array_keys($check(['address' => ''] + $ok)) === ['address']);
T::check('самовывоз: адрес не требуется и не проверяется', $check(['delivery' => 'pickup', 'address' => ''] + $ok) === []);
T::check('имя из пробелов считается пустым', isset($check(['name' => "   \t "] + $ok)['name']));
T::check('имя с HTML отклоняется', isset($check(['name' => '<b>Иван</b>'] + $ok)['name']));
T::check('email без домена отклоняется', isset($check(['email' => 'ivan@'] + $ok)['email']));
T::check('неизвестный способ доставки отклоняется', isset($check(['delivery' => 'drone'] + $ok)['delivery']));
T::check('delivery[] (массив) считается пустым', isset($check(['delivery' => ['pickup']] + $ok)['delivery']));
T::check('телефон необязателен', $check(['phone' => ''] + $ok) === []);
T::check('телефон +7 (999) 123-45-67 допустим', $check(['phone' => '+7 (999) 123-45-67'] + $ok) === []);
T::check('телефон «12» и «abc» отклоняются', isset($check(['phone' => '12'] + $ok)['phone']) && isset($check(['phone' => 'abc'] + $ok)['phone']));
T::check('способы доставки в форме берутся из JSON (' . count($deliveryRows) . ' шт.)', count((new DeliveryRepository("{$root}/data/delivery_methods.json"))->all()) === count($deliveryRows));

// ---------- Вспомогательные функции HTTP-части ----------
/** Новый клиент (новая session) с одним товаром в корзине. */
function shopper(Server $server, int $productId = 1): Http
{
    $http = new Http($server->base);
    $http->post('/cart/add', ['product_id' => $productId]);

    return $http;
}

function csrfOf(Http $http): string
{
    $page = $http->get('/checkout');

    return preg_match('/name="_csrf" value="([0-9a-f]+)"/', $page['body'], $m) ? $m[1] : '';
}

/** @return list<array<string, mixed>> */
function savedOrders(string $storageDir): array
{
    $file = "{$storageDir}/orders.json";

    return is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
}

// ---------- Часть 2: order_cases.json через HTTP ----------
[$dataDir, $storageDir, $tmp] = sandbox($root);
$server = new Server();
$server->start(['SHOP_DATA_DIR' => $dataDir, 'SHOP_STORAGE_DIR' => $storageDir]);

foreach ($cases as $case) {
    T::title("HTTP: случай «{$case['case']}» из order_cases.json");
    $before = count(savedOrders($storageDir));
    $http = shopper($server);
    $res = $http->post('/checkout', $case['input'] + ['_csrf' => csrfOf($http)]);
    $after = count(savedOrders($storageDir));

    if ($case['valid']) {
        T::check('POST /checkout → 302 на страницу подтверждения', $res['status'] === 302 && str_starts_with($res['headers']['location'] ?? '', '/order/'), (string) $res['status']);
        T::check('заказ записан в orders.json', $after === $before + 1);
        T::check('корзина очищена', str_contains($http->get('/cart')['body'], 'В корзине пока ничего нет'));
    } else {
        T::check('POST /checkout → 422 и форма с ошибками', $res['status'] === 422 && str_contains($res['body'], 'field-error'), (string) $res['status']);
        T::check('заказ не создан', $after === $before);
        T::check('корзина осталась нетронутой', str_contains($http->get('/cart')['body'], 'Продукт 1'));
    }
}

// ---------- Часть 3: отдельные сценарии ----------
T::title('Форма строится из delivery_methods.json, а не из HTML');
$form = (shopper($server))->get('/checkout');
T::check('GET /checkout → 200', $form['status'] === 200);
foreach ($deliveryRows as $row) {
    T::check("вариант «{$row['title']}» (value={$row['id']}) есть в форме", str_contains($form['body'], 'value="' . $row['id'] . '"') && str_contains($form['body'], $row['title']));
}
T::check('в форме есть скрытое поле CSRF-токена', (bool) preg_match('/name="_csrf" value="[0-9a-f]{64}"/', $form['body']));

T::title('Пустая форма');
$http = shopper($server);
$res = $http->post('/checkout', ['_csrf' => csrfOf($http)]);
T::check('422', $res['status'] === 422);
foreach (['err-name' => 'Укажите имя.', 'err-email' => 'Укажите email.', 'err-delivery' => 'Выберите способ доставки.'] as $id => $text) {
    T::check("у поля есть сообщение: {$text}", str_contains($res['body'], "id=\"{$id}\">{$text}<"));
}

T::title('Неверный email, повторное заполнение формы и экранирование');
$http = shopper($server);
$evil = '"><script>alert(1)</script>';
$res = $http->post('/checkout', ['_csrf' => csrfOf($http), 'name' => $evil, 'email' => 'bad', 'phone' => '+7 999 123-45-67', 'delivery' => 'courier', 'address' => 'ул. Мира, 5']);
T::check('422 и ошибка email', $res['status'] === 422 && str_contains($res['body'], 'id="err-email"'));
T::check('телефон и адрес остались в форме', str_contains($res['body'], 'value="+7 999 123-45-67"') && str_contains($res['body'], 'value="ул. Мира, 5"'));
T::check('выбранный способ доставки остался отмеченным', (bool) preg_match('/value="courier" checked/', $res['body']));
T::check('введённый HTML экранирован, <script> не попал в страницу', !str_contains($res['body'], '<script>alert(1)') && str_contains($res['body'], '&lt;script&gt;'));
T::check('неверный email не пустой «ошибкой имени»: у имени тоже ошибка', str_contains($res['body'], 'id="err-name"'));

T::title('Неизвестный способ доставки');
$http = shopper($server);
$res = $http->post('/checkout', ['_csrf' => csrfOf($http), 'name' => 'Иван', 'email' => 'ivan@example.test', 'delivery' => 'drone']);
T::check('422 и сообщение у поля delivery', $res['status'] === 422 && str_contains($res['body'], 'Неизвестный способ доставки'));

T::title('Курьер: адрес обязателен, цена доставки входит в итог');
$http = shopper($server, 2); // Продукт 2 = 690 ₽
$token = csrfOf($http);
$res = $http->post('/checkout', ['_csrf' => $token, 'name' => 'Иван', 'email' => 'ivan@example.test', 'delivery' => 'courier']);
T::check('без адреса → 422, ошибка у address', $res['status'] === 422 && str_contains($res['body'], 'id="err-address"'));
$res = $http->post('/checkout', ['_csrf' => $token, 'name' => 'Иван', 'email' => 'ivan@example.test', 'delivery' => 'courier', 'address' => 'Москва, ул. Тестовая, 1']);
T::check('с адресом → 302', $res['status'] === 302);
$page = $http->get($res['headers']['location'] ?? '/order/0');
T::check('страница подтверждения → 200', $page['status'] === 200);
$orders = savedOrders($storageDir);
$stored = $orders[array_key_last($orders)] ?? [];
T::check('показан номер заказа ' . ($stored['number'] ?? '?'), isset($stored['number']) && str_contains($page['body'], $stored['number']));
T::check('итог = 690 + 450 = 1 140 ₽', str_contains(preg_replace('/\x{00A0}/u', ' ', $page['body']), '1 140 ₽'));
T::check('показан способ доставки «Курьер»', str_contains($page['body'], 'Курьер'));
T::check('email, телефон и адрес на странице не выводятся', !str_contains($page['body'], 'ivan@example.test') && !str_contains($page['body'], 'Тестовая'));
$n = count($orders);
T::check('обновление страницы подтверждения не создаёт новый заказ', $http->get($res['headers']['location'])['status'] === 200 && count(savedOrders($storageDir)) === $n);
T::check('в orders.json лежит снимок состава заказа и итог 1140', ($stored['total'] ?? null) === 1140 && ($stored['items'][0]['name'] ?? '') === 'Продукт 2');
T::check('нет временных файлов записи в storage', glob("{$storageDir}/orders-*") === []);

T::title('Повторная отправка той же формы после успеха');
$count = count(savedOrders($storageDir));
$again = $http->post('/checkout', ['_csrf' => $token, 'name' => 'Иван', 'email' => 'ivan@example.test', 'delivery' => 'pickup']);
T::check('корзина пуста → redirect на /cart, дубликата заказа нет', $again['status'] === 302 && ($again['headers']['location'] ?? '') === '/cart' && count(savedOrders($storageDir)) === $count);

T::title('Чужой заказ и неверные номера');
$stranger = new Http($server->base);
T::check('другая session не видит чужой заказ (404)', $stranger->get($res['headers']['location'])['status'] === 404);
T::check('/order/abc → 404', $http->get('/order/abc')['status'] === 404);
T::check('/order/99999 → 404', $http->get('/order/99999')['status'] === 404);

T::title('CSRF-токен');
$http = shopper($server);
$valid = ['name' => 'Иван', 'email' => 'ivan@example.test', 'delivery' => 'pickup'];
$before = count(savedOrders($storageDir));
$res = $http->post('/checkout', $valid);
T::check('без токена → 403, заказ не создан', $res['status'] === 403 && count(savedOrders($storageDir)) === $before);
T::check('403: значения формы сохранены, сообщение понятное', str_contains($res['body'], 'value="Иван"') && str_contains($res['body'], 'Срок действия формы истёк'));
$res = $http->post('/checkout', $valid + ['_csrf' => str_repeat('0', 64)]);
T::check('чужой токен → 403', $res['status'] === 403 && count(savedOrders($storageDir)) === $before);
T::check('корзина после отказа цела', str_contains($http->get('/cart')['body'], 'Продукт 1'));

T::title('Пустая корзина');
$empty = new Http($server->base);
$res = $empty->get('/checkout');
T::check('GET /checkout с пустой корзиной → redirect на /cart', $res['status'] === 302 && ($res['headers']['location'] ?? '') === '/cart');
T::check('на /cart показано сообщение', str_contains($empty->get('/cart')['body'], 'Корзина пуста'));
T::check('POST /checkout с пустой корзиной → redirect, заказа нет', $empty->post('/checkout', $valid)['status'] === 302);

T::title('Состояние сервера');
T::check('нет PHP warnings/notices в логе', $server->phpProblems() === [], implode(' | ', $server->phpProblems()));
$server->stop();
rmTree($tmp);

// ---------- Нумерация от orders_seed.json ----------
T::title('orders_seed.json: пустой набор → первый заказ № 1; непустой → продолжение нумерации');
[$dataDir, $storageDir, $tmp] = sandbox($root);
$server = new Server();
$server->start(['SHOP_DATA_DIR' => $dataDir, 'SHOP_STORAGE_DIR' => $storageDir]);
$http = shopper($server);
$http->post('/checkout', $valid + ['_csrf' => csrfOf($http)]);
T::check('seed = [] → первый заказ получил id 1', (savedOrders($storageDir)[0]['id'] ?? null) === 1);
$server->stop();
rmTree($tmp);

[$dataDir, $storageDir, $tmp] = sandbox($root);
$seedOrder = [
    'id' => 41, 'number' => 'SH-00041', 'created_at' => '2026-01-01T10:00:00+00:00',
    'contact' => ['name' => 'Пётр', 'email' => 'petr@example.test', 'phone' => ''],
    'delivery' => ['id' => 'pickup', 'title' => 'Самовывоз', 'price' => 0, 'address' => ''],
    'items' => [['product_id' => 1, 'name' => 'Продукт 1', 'price' => 570, 'quantity' => 1]],
    'items_total' => 570, 'total' => 570,
];
file_put_contents("{$dataDir}/orders_seed.json", json_encode([$seedOrder], JSON_UNESCAPED_UNICODE));
$server = new Server();
$server->start(['SHOP_DATA_DIR' => $dataDir, 'SHOP_STORAGE_DIR' => $storageDir]);
$http = shopper($server);
$http->post('/checkout', $valid + ['_csrf' => csrfOf($http)]);
$saved = savedOrders($storageDir);
T::check('seed с заказом № 41 → новый заказ получил № 42, старый сохранён', count($saved) === 2 && $saved[0]['id'] === 41 && $saved[1]['id'] === 42);
$server->stop();
rmTree($tmp);

// ---------- Повреждённый файл заказов ----------
T::title('Повреждённый storage/orders.json');
[$dataDir, $storageDir, $tmp] = sandbox($root);
file_put_contents("{$storageDir}/orders.json", '{ это не JSON');
$server = new Server();
$server->start(['SHOP_DATA_DIR' => $dataDir, 'SHOP_STORAGE_DIR' => $storageDir]);
$http = shopper($server);
$res = $http->post('/checkout', $valid + ['_csrf' => csrfOf($http)]);
T::check('POST → 500 с понятным текстом, а не PHP warning', $res['status'] === 500 && str_contains($res['body'], 'Не удалось оформить заказ'));
T::check('введённые данные остались в форме', str_contains($res['body'], 'value="Иван"'));
T::check('корзина не очищена', str_contains($http->get('/cart')['body'], 'Продукт 1'));
T::check('битый файл не перезаписан', file_get_contents("{$storageDir}/orders.json") === '{ это не JSON');
T::check('путь к файлу не раскрывается пользователю', !str_contains($res['body'], $storageDir));
T::check('нет PHP warnings/notices в логе', $server->phpProblems() === [], implode(' | ', $server->phpProblems()));
$server->stop();
rmTree($tmp);

exit(T::summary());
