<?php
declare(strict_types=1);

namespace Shop\Model;

/**
 * DTO данных формы оформления заказа: только то, что ввёл пользователь, как строки.
 * Это ещё не заказ: объект Order создаётся только после успешной проверки (OrderValidator).
 *
 *   контакт  — name, email, phone
 *   доставка — delivery (id способа), address
 */
final class CheckoutData
{
    public function __construct(
        public readonly string $name = '',
        public readonly string $email = '',
        public readonly string $phone = '',
        public readonly string $delivery = '',
        public readonly string $address = ''
    ) {
    }

    /**
     * Собирает DTO из полей формы. Нестроковые значения (массивы вида name[]=x) считаются пустыми,
     * пробелы по краям убираются. Поле, которого нет в запросе, даёт пустую строку.
     *
     * @param array<string, mixed> $input
     */
    public static function fromInput(array $input): self
    {
        $field = static fn (string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';

        return new self($field('name'), $field('email'), $field('phone'), $field('delivery'), $field('address'));
    }
}
