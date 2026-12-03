<?php
declare(strict_types=1);

// Единая точка входа. Здесь нет HTML: только сборка зависимостей и запуск маршрутизатора.
$root = dirname(__DIR__);

require_once "{$root}/src/Core/helpers.php";
foreach (['Request', 'Response', 'View', 'Router'] as $class) {
    require_once "{$root}/src/Core/{$class}.php";
}
require_once "{$root}/src/Model/ShopPage.php";
foreach (['HomeController', 'CatalogController', 'ErrorController'] as $class) {
    require_once "{$root}/src/Controller/{$class}.php";
}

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
