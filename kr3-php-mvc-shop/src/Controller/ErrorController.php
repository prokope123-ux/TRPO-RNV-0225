<?php
declare(strict_types=1);

namespace Shop\Controller;

use Shop\Core\ErrorPages;
use Shop\Core\Response;

/** Маршрут /missing из routes.csv: ведёт на тот же единый обработчик 404, что и любой неизвестный адрес. */
final class ErrorController
{
    public function __construct(private ErrorPages $errors)
    {
    }

    public function notFound(): Response
    {
        return $this->errors->notFound();
    }
}
