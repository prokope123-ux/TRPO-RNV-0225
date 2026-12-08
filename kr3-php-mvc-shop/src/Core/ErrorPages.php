<?php
declare(strict_types=1);

namespace Shop\Core;

use Throwable;

/**
 * Единое место, где строятся страницы ошибок (404, «данные недоступны», непредвиденная ошибка).
 * Контроллеры и Application используют его вместо того, чтобы каждый сам рендерил errors/*.
 */
final class ErrorPages
{
    public function __construct(
        private View $view,
        private bool $debug = false
    ) {
    }

    /** Неизвестный адрес или ресурс: собственное представление и статус 404. */
    public function notFound(): Response
    {
        return new Response($this->view->render('errors/404', ['title' => 'Страница не найдена']), 404);
    }

    public function productNotFound(string $id): Response
    {
        return new Response($this->view->render('catalog/not-found', ['title' => 'Товар не найден', 'id' => $id]), 404);
    }

    /** Источник данных недоступен или повреждён: сообщение DataException безопасно показывать пользователю. */
    public function dataError(string $message): Response
    {
        return new Response($this->view->render('errors/500', [
            'title' => 'Данные недоступны',
            'heading' => 'Данные недоступны',
            'message' => $message,
            'details' => null,
        ]), 500);
    }

    /**
     * Непредвиденное исключение. Пользователь видит общий текст; подробности (класс, сообщение, файл)
     * показываются только в локальном режиме (SHOP_ENV=local) — в обычном они уходят в error_log.
     */
    public function serverError(Throwable $e): Response
    {
        error_log(sprintf('[shop] %s: %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));

        return new Response($this->view->render('errors/500', [
            'title' => 'Внутренняя ошибка',
            'heading' => 'Что-то пошло не так',
            'message' => 'Произошла непредвиденная ошибка. Мы уже знаем о ней — попробуйте позже.',
            'details' => $this->debug ? sprintf('%s: %s (%s:%d)', $e::class, $e->getMessage(), basename($e->getFile()), $e->getLine()) : null,
        ]), 500);
    }
}
