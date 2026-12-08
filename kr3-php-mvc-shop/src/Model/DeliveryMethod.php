<?php
declare(strict_types=1);

namespace Shop\Model;

use InvalidArgumentException;
use Shop\Support\Money;

/** Способ доставки из delivery_methods.json: идентификатор, название и цена. */
final class DeliveryMethod
{
    /** Для самовывоза адрес не нужен: товар забирают в магазине. Для остальных способов адрес обязателен. */
    public const PICKUP = 'pickup';

    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly int|float $price
    ) {
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $id)) {
            throw new InvalidArgumentException("Некорректный идентификатор способа доставки «{$id}».");
        }
        if (trim($title) === '') {
            throw new InvalidArgumentException("У способа доставки «{$id}» нет названия.");
        }
        if ($price < 0) {
            throw new InvalidArgumentException("Цена доставки «{$id}» не может быть отрицательной.");
        }
    }

    public function requiresAddress(): bool
    {
        return $this->id !== self::PICKUP;
    }

    /** Подпись для формы: «Курьер — 450 ₽», бесплатный способ — «Самовывоз — бесплатно». */
    public function label(): string
    {
        return $this->title . ' — ' . ($this->price == 0 ? 'бесплатно' : Money::format($this->price));
    }
}
