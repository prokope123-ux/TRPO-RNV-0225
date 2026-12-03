<?php
declare(strict_types=1);

use Shop\Controller\CatalogController;
use Shop\Controller\ErrorController;
use Shop\Controller\HomeController;
use Shop\Core\Request;
use Shop\Core\Router;
use Shop\Core\View;
use Shop\Model\ShopPage;
use Shop\Repository\CategoryRepository;
use Shop\Repository\ProductRepository;

// Единая точка входа. Здесь нет HTML: только сборка зависимостей и запуск маршрутизатора.
$root = dirname(__DIR__);

require_once "{$root}/src/autoload.php"; // автозагрузка классов Shop\*

$dataDir = getenv('SHOP_DATA_DIR') ?: "{$root}/data"; // можно подменить для тестов

$page = ShopPage::fromFile("{$dataDir}/pages.json");
$categories = new CategoryRepository("{$dataDir}/categories.json");
$products = new ProductRepository("{$dataDir}/products.json", $categories);
$request = Request::fromGlobals();
$view = new View("{$root}/views");
$view->share(['shop' => $page, 'currentPath' => $request->path()]);

$controllers = [
    'HomeController' => fn () => new HomeController($view, $page),
    'CatalogController' => fn () => new CatalogController($view, $products, $categories),
    'ErrorController' => fn () => new ErrorController($view),
];

$router = new Router(
    array_merge(Router::routesFromCsv("{$dataDir}/routes.csv"), require "{$root}/config/routes.php"),
    $controllers
);

$response = $router->dispatch($request) ?? $controllers['ErrorController']()->notFound();
$response->send();
