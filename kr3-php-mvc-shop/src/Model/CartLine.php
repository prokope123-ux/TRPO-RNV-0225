<?php
declare(strict_types=1);

namespace Shop\Model;

use InvalidArgumentException;

/** Позиция корзины: товар и количество. Стоимость позиции считается здесь, в одном месте. */
final class CartLine
{
    public function __construct(
        public readonly Product $product,
        public readonly int $quantity
    ) {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Количество в позиции корзины должно быть не меньше 1.');
        }
    }

    public function subtotal(): int|float
    {
        return $this->product->price * $this->quantity;
    }
}
