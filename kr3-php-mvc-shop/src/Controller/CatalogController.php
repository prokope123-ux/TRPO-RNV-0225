<?php
declare(strict_types=1);

namespace Shop\Controller;

use Shop\Core\Response;
use Shop\Core\View;

/** Каталог. На этапе ПР 7 данные — тестовый массив, полноценная модель появится в ПР 8. */
final class CatalogController
{
    public function __construct(private View $view)
    {
    }

    public function index(): Response
    {
        $items = [
            ['id' => 1, 'title' => 'Практикум по PHP', 'price' => 900],
            ['id' => 2, 'title' => 'Курс «MVC без фреймворка»', 'price' => 2500],
            ['id' => 3, 'title' => 'Механическая клавиатура', 'price' => 4300],
        ];

        return new Response($this->view->render('catalog/index', [
            'title' => 'Каталог',
            'items' => $items,
        ]));
    }
}
