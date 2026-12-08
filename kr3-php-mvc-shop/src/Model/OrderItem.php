<?php
declare(strict_types=1);

namespace Shop\Model;

use InvalidArgumentException;

/** Состав заказа: снимок позиции на момент оформления (название и цена не меняются, даже если каталог изменится). */
final class OrderItem
{
    public function __construct(
        public readonly int $productId,
        public readonly string $name,
        public readonly int|float $price,
        public readonly int $quantity
    ) {
        if ($productId < 1 || trim($name) === '' || $price < 0 || $quantity < 1) {
            throw new InvalidArgumentException('Некорректная позиция заказа.');
        }
    }

    public function subtotal(): int|float
    {
        return $this->price * $this->quantity;
    }

    public static function fromCartLine(CartLine $line): self
    {
        return new self($line->product->id, $line->product->name, $line->product->price, $line->quantity);
    }

    /** @return array{product_id: int, name: string, price: int|float, quantity: int} */
    public function toArray(): array
    {
        return ['product_id' => $this->productId, 'name' => $this->name, 'price' => $this->price, 'quantity' => $this->quantity];
    }

    /** @param array<string, mixed> $row */
    public static function fromArray(array $row): self
    {
        return new self((int) ($row['product_id'] ?? 0), (string) ($row['name'] ?? ''), $row['price'] ?? -1, (int) ($row['quantity'] ?? 0));
    }
}
