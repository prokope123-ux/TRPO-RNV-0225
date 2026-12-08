<?php
declare(strict_types=1);

namespace Shop\Service;

use DateTimeImmutable;
use InvalidArgumentException;
use Shop\Core\Session;
use Shop\Model\CheckoutData;
use Shop\Model\Order;
use Shop\Model\OrderItem;
use Shop\Repository\DeliveryRepository;
use Shop\Repository\OrderRepository;

/**
 * Создание заказа из корзины. Решение «создавать заказ» принимают контроллер (после OrderValidator) и этот сервис;
 * представление только показывает результат.
 */
final class CheckoutService
{
    private const SESSION_KEY = 'my_orders';

    public function __construct(
        private CartService $cart,
        private OrderRepository $orders,
        private DeliveryRepository $deliveries,
        private Session $session
    ) {
    }

    /**
     * Создаёт заказ из текущей корзины и уже проверенных данных формы, очищает корзину
     * и запоминает номер заказа в session (только владелец увидит страницу подтверждения).
     *
     * @throws CartException корзина пуста
     * @throws \Shop\Core\DataException хранилище заказов недоступно — корзина при этом не очищается
     */
    public function placeOrder(CheckoutData $data): Order
    {
        $lines = $this->cart->lines();
        if ($lines === []) {
            throw new CartException('Корзина пуста: добавьте товары перед оформлением заказа.');
        }

        $method = $this->deliveries->find($data->delivery)
            ?? throw new InvalidArgumentException('Способ доставки не найден: данные не прошли проверку.');

        $items = array_map(static fn ($line): OrderItem => OrderItem::fromCartLine($line), $lines);
        $order = $this->orders->create(static fn (int $id): Order => new Order(
            $id,
            new DateTimeImmutable('now'),
            $data->name,
            $data->email,
            $data->phone,
            $method->id,
            $method->title,
            $method->price,
            $method->requiresAddress() ? $data->address : '',
            $items
        ));

        // Корзина очищается только после того, как заказ успешно записан.
        $this->cart->clear();
        $mine = $this->myOrderIds();
        $mine[] = $order->id;
        $this->session->set(self::SESSION_KEY, $mine);

        return $order;
    }

    /** Заказ, оформленный в этой сессии. Чужие номера возвращают null, поэтому перебором их не посмотреть. */
    public function findMine(int $id): ?Order
    {
        return in_array($id, $this->myOrderIds(), true) ? $this->orders->find($id) : null;
    }

    /** @return list<int> */
    private function myOrderIds(): array
    {
        $raw = $this->session->get(self::SESSION_KEY, []);

        return array_values(array_filter(is_array($raw) ? $raw : [], 'is_int'));
    }
}
