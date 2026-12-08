<?php
declare(strict_types=1);

namespace Shop\Controller;

use Shop\Core\Csrf;
use Shop\Core\DataException;
use Shop\Core\Request;
use Shop\Core\Response;
use Shop\Core\Session;
use Shop\Core\View;
use Shop\Model\CheckoutData;
use Shop\Repository\DeliveryRepository;
use Shop\Service\CartException;
use Shop\Service\CartService;
use Shop\Service\CheckoutService;
use Shop\Validation\OrderValidator;

/**
 * Оформление заказа: GET /checkout показывает форму, POST /checkout принимает её,
 * GET /order/{id} показывает подтверждение (Post → Redirect → Get).
 */
final class CheckoutController
{
    public function __construct(
        private View $view,
        private CartService $cart,
        private DeliveryRepository $deliveries,
        private OrderValidator $validator,
        private CheckoutService $checkout,
        private Csrf $csrf,
        private Session $session
    ) {
    }

    public function show(): Response
    {
        if ($this->cart->isEmpty()) {
            return $this->emptyCart();
        }

        try {
            return $this->form(new CheckoutData());
        } catch (DataException $e) {
            return $this->dataError($e);
        }
    }

    public function submit(Request $request): Response
    {
        if ($this->cart->isEmpty()) {
            return $this->emptyCart();
        }

        $data = CheckoutData::fromInput($request->post());

        try {
            if (!$this->csrf->isValid($request->input(Csrf::FIELD))) {
                return $this->form($data, [], 'Срок действия формы истёк. Проверьте данные и отправьте форму ещё раз.', 403);
            }

            $errors = $this->validator->validate($data);
            if ($errors !== []) {
                return $this->form($data, $errors, null, 422);
            }

            $order = $this->checkout->placeOrder($data);
        } catch (CartException $e) {
            $this->session->flash('error', $e->getMessage());

            return Response::redirect('/cart');
        } catch (DataException $e) {
            // Заказ не сохранён, корзина цела: показываем форму с введёнными данными и понятной причиной.
            return $this->form($data, [], 'Не удалось оформить заказ: ' . $e->getMessage() . ' Корзина сохранена, попробуйте ещё раз позже.', 500);
        }

        $this->csrf->rotate();
        $this->session->flash('success', 'Заказ оформлен.');

        return Response::redirect('/order/' . $order->id);
    }

    public function confirmation(Request $request, string $id): Response
    {
        try {
            $order = ctype_digit($id) ? $this->checkout->findMine((int) $id) : null;
        } catch (DataException $e) {
            return $this->dataError($e);
        }

        if ($order === null) {
            return new Response($this->view->render('errors/404', ['title' => 'Заказ не найден']), 404);
        }

        return new Response($this->view->render('checkout/success', ['title' => 'Заказ оформлен', 'order' => $order]));
    }

    /**
     * @param array<string, string> $errors
     */
    private function form(CheckoutData $old, array $errors = [], ?string $formError = null, int $status = 200): Response
    {
        return new Response($this->view->render('checkout/form', [
            'title' => 'Оформление заказа',
            'old' => $old,
            'errors' => $errors,
            'formError' => $formError,
            'methods' => $this->deliveries->all(),
            'lines' => $this->cart->lines(),
            'itemsTotal' => $this->cart->total(),
            'csrfField' => Csrf::FIELD,
            'csrfToken' => $this->csrf->token(),
        ]), $status);
    }

    private function emptyCart(): Response
    {
        $this->session->flash('error', 'Корзина пуста: добавьте товары перед оформлением заказа.');

        return Response::redirect('/cart');
    }

    private function dataError(DataException $e): Response
    {
        return new Response($this->view->render('errors/500', [
            'title' => 'Данные недоступны',
            'message' => $e->getMessage(),
        ]), 500);
    }
}
