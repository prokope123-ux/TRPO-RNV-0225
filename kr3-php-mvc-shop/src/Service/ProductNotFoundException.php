<?php
declare(strict_types=1);

namespace Shop\Service;

use RuntimeException;

/** Запрошен товар, которого нет в каталоге (контроллер превращает это в ответ 404). */
final class ProductNotFoundException extends RuntimeException
{
}
