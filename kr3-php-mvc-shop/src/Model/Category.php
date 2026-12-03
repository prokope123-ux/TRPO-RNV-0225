<?php
declare(strict_types=1);

namespace Shop\Model;

use InvalidArgumentException;

/** Категория товара. */
final class Category
{
    public function __construct(
        public readonly int $id,
        public readonly string $name
    ) {
        if ($id <= 0) {
            throw new InvalidArgumentException('Идентификатор категории должен быть положительным числом.');
        }
        if (trim($name) === '') {
            throw new InvalidArgumentException("Название категории #{$id} не может быть пустым.");
        }
    }
}
