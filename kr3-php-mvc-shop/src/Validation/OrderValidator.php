<?php
declare(strict_types=1);

namespace Shop\Validation;

use Shop\Model\CheckoutData;
use Shop\Repository\DeliveryRepository;

/**
 * Серверная проверка формы оформления заказа. Возвращает сообщения об ошибках по полям;
 * пустой результат означает, что данные корректны и можно создавать заказ.
 * Контроллер не содержит цепочки проверок — он только вызывает validate().
 */
final class OrderValidator
{
    private const CONTROL_CHARS = '/[\x00-\x1F\x7F]/u';

    public function __construct(private DeliveryRepository $deliveries)
    {
    }

    /** @return array<string, string> поле формы => сообщение (только для ошибочных полей) */
    public function validate(CheckoutData $data): array
    {
        $errors = [];

        $errors += $this->validateName($data->name);
        $errors += $this->validateEmail($data->email);
        $errors += $this->validatePhone($data->phone);

        $method = $data->delivery === '' ? null : $this->deliveries->find($data->delivery);
        if ($data->delivery === '') {
            $errors['delivery'] = 'Выберите способ доставки.';
        } elseif ($method === null) {
            $errors['delivery'] = 'Неизвестный способ доставки. Выберите вариант из списка.';
        } elseif ($method->requiresAddress()) {
            // Адрес нужен только тем способам, для которых он имеет смысл (курьер); для самовывоза поле игнорируется.
            $errors += $this->validateAddress($data->address);
        }

        return $errors;
    }

    /** @return array<string, string> */
    private function validateName(string $name): array
    {
        if ($name === '') {
            return ['name' => 'Укажите имя.'];
        }
        $length = mb_strlen($name);
        if ($length < 2 || $length > 100) {
            return ['name' => 'Имя должно содержать от 2 до 100 символов.'];
        }
        if (!preg_match('/^\p{L}[\p{L}\p{M}\s.\'’-]*$/u', $name)) {
            return ['name' => 'Имя может содержать только буквы, пробелы, дефис и апостроф.'];
        }

        return [];
    }

    /** @return array<string, string> */
    private function validateEmail(string $email): array
    {
        if ($email === '') {
            return ['email' => 'Укажите email.'];
        }
        if (mb_strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['email' => 'Введите корректный email, например name@example.com.'];
        }

        return [];
    }

    /** Телефон необязателен, но если указан — должен быть похож на телефон. @return array<string, string> */
    private function validatePhone(string $phone): array
    {
        if ($phone === '') {
            return [];
        }
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (!preg_match('/^\+?[0-9\s().-]+$/', $phone) || strlen($digits) < 10 || strlen($digits) > 15) {
            return ['phone' => 'Телефон: от 10 до 15 цифр, допустимы +, пробелы, скобки и дефис.'];
        }

        return [];
    }

    /** @return array<string, string> */
    private function validateAddress(string $address): array
    {
        if ($address === '') {
            return ['address' => 'Укажите адрес доставки.'];
        }
        $length = mb_strlen($address);
        if ($length < 5 || $length > 200 || preg_match(self::CONTROL_CHARS, $address)) {
            return ['address' => 'Адрес должен содержать от 5 до 200 символов без управляющих знаков.'];
        }

        return [];
    }
}
