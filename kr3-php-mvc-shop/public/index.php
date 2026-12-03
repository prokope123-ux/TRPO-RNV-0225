<?php
declare(strict_types=1);

use Shop\Controller\CatalogController;
use Shop\Controller\ErrorController;
use Shop\Controller\HomeController;
use Shop\Core\Request;
use Shop\Core\Router;
use Shop\Core\View;
use Shop\Model\ShopPage;

// Единая точка входа. Здесь нет HTML: только сборка зависимостей и запуск маршрутизатора.
$root = dirname(__DIR__);

require_once "{$root}/src/autoload.php"; // автозагрузка классов Shop\*

$page = ShopPage::fromFile("{$root}/data/pages.json");
$request = Request::fromGlobals();
$view = new View("{$root}/views");
$view->share(['shop' => $page, 'currentPath' => $request->path()]);

$controllers = [
    'HomeController' => fn () => new HomeController($view, $page),
    'CatalogController' => fn () => new CatalogController($view),
    'ErrorController' => fn () => new ErrorController($view),
];

$router = new Router(Router::routesFromCsv("{$root}/data/routes.csv"), $controllers);

$response = $router->dispatch($request) ?? $controllers['ErrorController']()->notFound();
$response->send();
