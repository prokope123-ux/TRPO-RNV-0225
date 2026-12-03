<?php
declare(strict_types=1);

namespace Shop\Core;

use RuntimeException;

/** Источник данных недоступен или содержит неверные данные (нет файла, битый JSON, неверная запись). */
final class DataException extends RuntimeException
{
}
