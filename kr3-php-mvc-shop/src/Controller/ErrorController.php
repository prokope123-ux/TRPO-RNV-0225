<?php
declare(strict_types=1);

namespace Shop\Controller;

use Shop\Core\Response;
use Shop\Core\View;

/** Страницы ошибок. Неизвестный путь возвращает собственное представление и статус 404. */
final class ErrorController
{
    public function __construct(private View $view)
    {
    }

    public function notFound(): Response
    {
        return new Response($this->view->render('errors/404', ['title' => 'Страница не найдена']), 404);
    }
}
