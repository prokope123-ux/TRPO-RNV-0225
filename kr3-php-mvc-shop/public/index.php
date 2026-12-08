<?php
declare(strict_types=1);

use Shop\Controller\CartController;
use Shop\Controller\CatalogController;
use Shop\Controller\CheckoutController;
use Shop\Controller\ErrorController;
use Shop\Controller\HomeController;
use Shop\Core\Csrf;
use Shop\Core\Request;
use Shop\Core\Router;
use Shop\Core\Session;
use Shop\Core\View;
use Shop\Model\ShopPage;
use Shop\Repository\CategoryRepository;
use Shop\Repository\DeliveryRepository;
use Shop\Repository\OrderRepository;
use Shop\Repository\ProductRepository;
use Shop\Service\CartService;
use Shop\Service\CheckoutService;
use Shop\Validation\OrderValidator;

// Единая точка входа. Здесь нет HTML: только сборка зависимостей и запуск маршрутизатора.
$root = dirname(__DIR__);

require_once "{$root}/src/autoload.php"; // автозагрузка классов Shop\*

$dataDir = getenv('SHOP_DATA_DIR') ?: "{$root}/data"; // можно подменить для тестов
$storageDir = getenv('SHOP_STORAGE_DIR') ?: "{$root}/storage"; // сессии и сохранённые данные

// Session запускается один раз здесь, а не в представлениях.
$session = new Session();
$session->start("{$storageDir}/sessions");

$page = ShopPage::fromFile("{$dataDir}/pages.json");
$categories = new CategoryRepository("{$dataDir}/categories.json");
$products = new ProductRepository("{$dataDir}/products.json", $categories);
$request = Request::fromGlobals();
$view = new View("{$root}/views");
$cart = new CartService($session, $products);
$deliveries = new DeliveryRepository("{$dataDir}/delivery_methods.json");
$orders = new OrderRepository("{$storageDir}/orders.json", "{$dataDir}/orders_seed.json");
$checkout = new CheckoutService($cart, $orders, $deliveries, $session);
$csrf = new Csrf($session);
$view->share([
    'shop' => $page,
    'currentPath' => $request->path(),
    // Функции вызываются при рендере страницы: счётчик учитывает уже выполненное действие,
    // а flash-сообщение читается один раз и сразу удаляется из session.
    'cartCount' => fn (): int => $cart->count(),
    'flash' => fn (): ?array => $session->pullFlash(),
]);

$controllers = [
    'HomeController' => fn () => new HomeController($view, $page),
    'CatalogController' => fn () => new CatalogController($view, $products, $categories),
    'CartController' => fn () => new CartController($view, $cart, $session),
    'CheckoutController' => fn () => new CheckoutController($view, $cart, $deliveries, new OrderValidator($deliveries), $checkout, $csrf, $session),
    'ErrorController' => fn () => new ErrorController($view),
];

$router = new Router(
    array_merge(Router::routesFromCsv("{$dataDir}/routes.csv"), require "{$root}/config/routes.php"),
    $controllers
);

$response = $router->dispatch($request) ?? $controllers['ErrorController']()->notFound();
$response->send();
