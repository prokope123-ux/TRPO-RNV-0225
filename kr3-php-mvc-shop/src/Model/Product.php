<?php
declare(strict_types=1);

namespace Shop\Model;

use InvalidArgumentException;
use Shop\Support\Money;

/**
 * Товар. Связь с категорией — объект Category (товар хранит ссылку на свою категорию),
 * дополнительное свойство — остаток на складе (stock).
 */
final class Product
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly int|float $price,
        public readonly Category $category,
        public readonly int $stock = 0
    ) {
        if ($id <= 0) {
            throw new InvalidArgumentException('Идентификатор товара должен быть положительным числом.');
        }
        if (trim($name) === '') {
            throw new InvalidArgumentException("Название товара #{$id} не может быть пустым.");
        }
        if ($price < 0) {
            throw new InvalidArgumentException("Цена товара #{$id} не может быть отрицательной.");
        }
        if ($stock < 0) {
            throw new InvalidArgumentException("Остаток товара #{$id} не может быть отрицательным.");
        }
    }

    public function inStock(): bool
    {
        return $this->stock > 0;
    }

    public function formattedPrice(): string
    {
        return Money::format($this->price);
    }
}
