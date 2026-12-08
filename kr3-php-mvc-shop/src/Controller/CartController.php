<?php
declare(strict_types=1);

namespace Shop\Controller;

use Shop\Core\ErrorPages;
use Shop\Core\Request;
use Shop\Core\Response;
use Shop\Core\Session;
use Shop\Core\View;
use Shop\Service\CartException;
use Shop\Service\CartService;
use Shop\Service\ProductNotFoundException;
use Shop\Support\Input;

/**
 * Корзина. GET /cart только показывает состояние; все изменения идут через POST,
 * после которых выполняется redirect (POST → Redirect → GET), поэтому обновление страницы не повторяет действие.
 */
final class CartController
{
    public function __construct(
        private View $view,
        private CartService $cart,
        private Session $session,
        private ErrorPages $errors
    ) {
    }

    public function index(): Response
    {
        $lines = $this->cart->lines();
        $data = ['title' => 'Корзина', 'lines' => $lines, 'total' => $this->cart->total()];

        // Два представления: пустая корзина и корзина с таблицей товаров.
        return new Response($this->view->render($lines === [] ? 'cart/empty' : 'cart/index', $data));
    }

    public function add(Request $request): Response
    {
        return $this->change($request, function (int $id): string {
            $this->cart->add($id);

            return 'Товар добавлен в корзину.';
        });
    }

    public function update(Request $request): Response
    {
        // Строго «целое число без знака и пробелов»: «-1», «0», «+5», «5 », «1e3», «2.0» и массивы не проходят.
        $quantity = Input::positiveInt($request->input('quantity'));

        return $this->change($request, function (int $id) use ($quantity): string {
            if ($quantity === null) {
                throw new CartException('Количество должно быть целым числом от 1 до ' . CartService::MAX_QUANTITY . '.');
            }
            $this->cart->setQuantity($id, $quantity);

            return 'Количество обновлено.';
        });
    }

    public function remove(Request $request): Response
    {
        return $this->change($request, function (int $id): string {
            return $this->cart->remove($id) ? 'Товар удалён из корзины.' : 'Такой позиции в корзине нет.';
        });
    }

    public function clear(): Response
    {
        $this->cart->clear();
        $this->session->flash('success', 'Корзина очищена.');

        return Response::redirect('/cart');
    }

    /**
     * Общая схема POST-действия: проверить id → выполнить операцию → flash → redirect.
     * Неизвестный товар даёт 404, некорректное значение — flash с ошибкой и redirect без изменения корзины.
     *
     * @param callable(int): string $operation возвращает текст сообщения об успехе
     */
    private function change(Request $request, callable $operation): Response
    {
        $id = Input::positiveInt($request->input('product_id'));
        $back = self::safeBackUrl($request->input('back'));

        if ($id === null) {
            $this->session->flash('error', 'Не указан корректный товар.');

            return Response::redirect($back);
        }

        try {
            $this->session->flash('success', $operation($id));
        } catch (ProductNotFoundException $e) {
            return $this->errors->productNotFound((string) $id);
        } catch (CartException $e) {
            $this->session->flash('error', $e->getMessage());
        }

        return Response::redirect($back);
    }

    /** Возврат разрешён только на внутренние адреса («/catalog?..»), чтобы форма не стала открытым redirect. */
    private static function safeBackUrl(?string $back): string
    {
        if ($back === null || !preg_match('#^/(?!/)[^\r\n\\\\]*$#', $back)) {
            return '/cart';
        }

        return $back;
    }
}
