<?php
declare(strict_types=1);

namespace Shop\Controller;

use Shop\Core\Response;
use Shop\Core\View;
use Shop\Model\ShopPage;

/** Главная страница и страница «О магазине». */
final class HomeController
{
    public function __construct(
        private View $view,
        private ShopPage $page
    ) {
    }

    public function index(): Response
    {
        return new Response($this->view->render('home', [
            'title' => 'Главная',
            'page' => $this->page,
        ]));
    }

    public function about(): Response
    {
        return new Response($this->view->render('about', [
            'title' => 'О магазине',
            'page' => $this->page,
        ]));
    }
}
