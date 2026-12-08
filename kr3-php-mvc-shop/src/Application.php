<?php
declare(strict_types=1);

namespace Shop;

use Shop\Controller\CartController;
use Shop\Controller\CatalogController;
use Shop\Controller\CheckoutController;
use Shop\Controller\ErrorController;
use Shop\Controller\HomeController;
use Shop\Core\Csrf;
use Shop\Core\DataException;
use Shop\Core\ErrorPages;
use Shop\Core\Request;
use Shop\Core\Response;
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
use Throwable;

/**
 * Приложение: собирает зависимости (простой «ручной» контейнер), запускает Router и превращает
 * любой исход в Response. public/index.php только создаёт Application и вызывает run().
 *
 * Настройки окружения (все необязательные):
 *   SHOP_DATA_DIR    каталог dataset (по умолчанию data/)
 *   SHOP_STORAGE_DIR каталог session-файлов и заказов (по умолчанию storage/)
 *   SHOP_ENV=local   показывать подробности непредвиденных ошибок (в обычном режиме они только в error_log)
 */
final class Application
{
    private Router $router;
    private ErrorPages $errors;
    private View $view;

    public function __construct(string $root)
    {
        $dataDir = getenv('SHOP_DATA_DIR') ?: "{$root}/data";
        $storageDir = getenv('SHOP_STORAGE_DIR') ?: "{$root}/storage";

        // Session запускается один раз здесь, а не в представлениях.
        $session = new Session();
        $session->start("{$storageDir}/sessions");

        $view = new View("{$root}/views");
        $this->view = $view;
        $this->errors = new ErrorPages($view, getenv('SHOP_ENV') === 'local');

        $page = ShopPage::fromFile("{$dataDir}/pages.json");
        $categories = new CategoryRepository("{$dataDir}/categories.json");
        $products = new ProductRepository("{$dataDir}/products.json", $categories);
        $deliveries = new DeliveryRepository("{$dataDir}/delivery_methods.json");
        $orders = new OrderRepository("{$storageDir}/orders.json", "{$dataDir}/orders_seed.json");
        $cart = new CartService($session, $products);
        $checkout = new CheckoutService($cart, $orders, $deliveries, $session);
        $csrf = new Csrf($session);

        $view->share([
            'shop' => $page,
            // Функции вызываются при рендере страницы: счётчик учитывает уже выполненное действие,
            // а flash-сообщение читается один раз и сразу удаляется из session.
            'cartCount' => fn (): int => $cart->count(),
            'flash' => fn (): ?array => $session->pullFlash(),
        ]);

        // Контроллеры создаются по требованию; каждый получает только те зависимости, которыми пользуется.
        $controllers = [
            'HomeController' => fn () => new HomeController($view, $page),
            'CatalogController' => fn () => new CatalogController($view, $products, $categories, $this->errors),
            'CartController' => fn () => new CartController($view, $cart, $session, $this->errors),
            'CheckoutController' => fn () => new CheckoutController(
                $view, $cart, $deliveries, new OrderValidator($deliveries), $checkout, $csrf, $session, $this->errors
            ),
            'ErrorController' => fn () => new ErrorController($this->errors),
        ];

        $this->router = new Router(
            array_merge(Router::routesFromCsv("{$dataDir}/routes.csv"), require "{$root}/config/routes.php"),
            $controllers
        );
    }

    /** Обрабатывает запрос из суперглобальных массивов и отправляет ответ браузеру. */
    public function run(): void
    {
        $this->handle(Request::fromGlobals())->send();
    }

    /**
     * Один обработчик для всех исходов:
     *  - маршрут не найден → единый 404;
     *  - DataException (нет файла, битый JSON) → страница «данные недоступны»;
     *  - любое другое исключение → общая страница 500 (подробности только в локальном режиме).
     */
    public function handle(Request $request): Response
    {
        // Текущий путь нужен layout для подсветки пункта меню.
        $this->view->share(['currentPath' => $request->path()]);

        try {
            return $this->router->dispatch($request) ?? $this->errors->notFound();
        } catch (DataException $e) {
            return $this->errors->dataError($e->getMessage());
        } catch (Throwable $e) {
            return $this->errors->serverError($e);
        }
    }
}
