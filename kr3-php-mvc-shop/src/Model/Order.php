<?php
declare(strict_types=1);

namespace Shop\Model;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Заказ. Создаётся только после успешной проверки формы (OrderValidator), поэтому конструктор
 * проверяет лишь инварианты самой модели: номер, непустой состав, корректные контакты.
 *
 *   контакт  — name, email, phone
 *   доставка — способ (id, название, цена на момент заказа) и адрес
 *   состав   — список OrderItem
 */
final class Order
{
    /** @param list<OrderItem> $items */
    public function __construct(
        public readonly int $id,
        public readonly DateTimeImmutable $createdAt,
        public readonly string $name,
        public readonly string $email,
        public readonly string $phone,
        public readonly string $deliveryId,
        public readonly string $deliveryTitle,
        public readonly int|float $deliveryPrice,
        public readonly string $address,
        public readonly array $items
    ) {
        if ($id < 1) {
            throw new InvalidArgumentException('Номер заказа должен быть положительным числом.');
        }
        if ($items === []) {
            throw new InvalidArgumentException('Заказ не может быть пустым.');
        }
        if (trim($name) === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('У заказа должны быть имя и корректный email.');
        }
        if ($deliveryPrice < 0) {
            throw new InvalidArgumentException('Цена доставки не может быть отрицательной.');
        }
    }

    /** Номер для показа пользователю: SH-00007. */
    public function number(): string
    {
        return sprintf('SH-%05d', $this->id);
    }

    public function itemsTotal(): int|float
    {
        return array_reduce($this->items, static fn (int|float $sum, OrderItem $i): int|float => $sum + $i->subtotal(), 0);
    }

    /** Итог к оплате: товары + доставка. */
    public function total(): int|float
    {
        return $this->itemsTotal() + $this->deliveryPrice;
    }

    public function itemsCount(): int
    {
        return array_sum(array_map(static fn (OrderItem $i): int => $i->quantity, $this->items));
    }

    /** @return array<string, mixed> формат записи в orders.json */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number(),
            'created_at' => $this->createdAt->format(DATE_ATOM),
            'contact' => ['name' => $this->name, 'email' => $this->email, 'phone' => $this->phone],
            'delivery' => ['id' => $this->deliveryId, 'title' => $this->deliveryTitle, 'price' => $this->deliveryPrice, 'address' => $this->address],
            'items' => array_map(static fn (OrderItem $i): array => $i->toArray(), $this->items),
            'items_total' => $this->itemsTotal(),
            'total' => $this->total(),
        ];
    }

    /**
     * Восстанавливает заказ из записи orders.json. Повреждённая запись даёт InvalidArgumentException.
     *
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        $contact = is_array($row['contact'] ?? null) ? $row['contact'] : [];
        $delivery = is_array($row['delivery'] ?? null) ? $row['delivery'] : [];
        $items = array_map(
            static fn (mixed $item): OrderItem => OrderItem::fromArray(is_array($item) ? $item : []),
            is_array($row['items'] ?? null) ? array_values($row['items']) : []
        );

        return new self(
            (int) ($row['id'] ?? 0),
            new DateTimeImmutable((string) ($row['created_at'] ?? 'now')),
            (string) ($contact['name'] ?? ''),
            (string) ($contact['email'] ?? ''),
            (string) ($contact['phone'] ?? ''),
            (string) ($delivery['id'] ?? ''),
            (string) ($delivery['title'] ?? ''),
            $delivery['price'] ?? -1,
            (string) ($delivery['address'] ?? ''),
            $items
        );
    }
}
