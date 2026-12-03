<?php
declare(strict_types=1);

namespace Shop\Service;

use RuntimeException;

/** Ошибка операции с корзиной, текст которой можно показать пользователю (например, в flash-сообщении). */
final class CartException extends RuntimeException
{
}
