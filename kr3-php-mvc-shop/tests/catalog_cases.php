<?php
declare(strict_types=1);

/**
 * ПР 8: сценарии из data/catalog_cases.csv (case;category;sort;expected_min).
 * Для каждого сценария проверяются Repository и реальная страница /catalog.
 * Запуск: php tests/catalog_cases.php
 */

require __DIR__ . '/lib.php';
require dirname(__DIR__) . '/src/autoload.php';

use Shop\Repository\CategoryRepository;
use Shop\Repository\ProductRepository;

$root = dirname(__DIR__);
$products = new ProductRepository("{$root}/data/products.json", new CategoryRepository("{$root}/data/categories.json"));

$server = new Server();
$server->start();
$http = new Http($server->base);

foreach (readCsv("{$root}/data/catalog_cases.csv") as $case) {
    $category = $case['category'] === '' ? null : (int) $case['category'];
    $min = (int) $case['expected_min'];
    T::title("Сценарий «{$case['case']}»: category=" . ($case['category'] ?: '(все)') . ", sort={$case['sort']}, ожидается не меньше {$min}");

    $items = $products->search($category, $case['sort']);
    T::check('Repository вернул не меньше ожидаемого числа товаров (' . count($items) . ')', count($items) >= $min);
    T::check(
        'все товары из нужной категории',
        $category === null || array_reduce($items, static fn (bool $c, $p) => $c && $p->category->id === $category, true)
    );

    $keys = array_map(static fn ($p) => $case['sort'] === 'price' ? $p->price : $p->name, $items);
    $sorted = $keys;
    $case['sort'] === 'price' ? sort($sorted) : usort($sorted, 'strnatcasecmp');
    T::check('порядок соответствует сортировке', $keys === $sorted);

    $query = http_build_query(['category' => $case['category'], 'sort' => $case['sort']]);
    $page = $http->get('/catalog?' . $query);
    T::check("GET /catalog?{$query} -> 200", $page['status'] === 200, 'статус ' . $page['status']);
    if (count($items) > 0) {
        T::check('страница показывает «Найдено товаров: ' . count($items) . '»', str_contains($page['body'], 'Найдено товаров: ' . count($items)));
    } else {
        T::check('страница показывает пустое состояние (не ошибку и не пустой экран)', str_contains($page['body'], 'class="empty"'));
    }
}

T::title('Негативные сценарии');
T::check('GET /catalog/5 -> 200 (карточка существующего товара)', $http->get('/catalog/5')['status'] === 200);
T::check('GET /catalog/999 -> 404 (неизвестный id)', $http->get('/catalog/999')['status'] === 404);
T::check('GET /catalog/abc -> 404 (id не число)', $http->get('/catalog/abc')['status'] === 404);
$bad = $http->get('/catalog?category=abc&sort=zzz');
T::check('мусор в category/sort игнорируется, каталог открывается (200)', $bad['status'] === 200 && str_contains($bad['body'], 'Найдено товаров: 24'));

// Битый products.json: приложение показывает ошибку 500 с понятным текстом, а не PHP warning.
$broken = sys_get_temp_dir() . '/shop-broken-' . getmypid();
mkdir($broken);
foreach (array_filter(glob("{$root}/data/*"), 'is_file') as $file) {
    copy($file, $broken . '/' . basename($file));
}
file_put_contents("{$broken}/products.json", '[{"id": 1, "name": ');
$brokenServer = new Server();
$brokenServer->start(['SHOP_DATA_DIR' => $broken]);
$res = (new Http($brokenServer->base))->get('/catalog');
T::check('битый products.json -> 500 с сообщением «некорректный JSON»', $res['status'] === 500 && str_contains($res['body'], 'некорректный JSON'), 'статус ' . $res['status']);
T::check('на других страницах без данных каталога сайт работает (главная 200)', (new Http($brokenServer->base))->get('/')['status'] === 200);
$brokenServer->stop();
array_map('unlink', glob("{$broken}/*"));
rmdir($broken);

T::title('Лог сервера');
T::check('нет PHP warnings/notices/fatal', $server->phpProblems() === [], implode(' | ', $server->phpProblems()));
$server->stop();

exit(T::summary());
