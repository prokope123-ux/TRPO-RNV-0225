<?php
declare(strict_types=1);

namespace Shop\Controller;

use Shop\Core\DataException;
use Shop\Core\Request;
use Shop\Core\Response;
use Shop\Core\View;
use Shop\Repository\ProductRepository;

/**
 * Каталог: список товаров и карточка товара.
 * Данные приходят из ProductRepository (передан через конструктор), JSON-файл контроллер не открывает.
 */
final class CatalogController
{
    public function __construct(
        private View $view,
        private ProductRepository $products
    ) {
    }

    public function index(Request $request): Response
    {
        try {
            $items = $this->products->search();
        } catch (DataException $e) {
            return $this->dataError($e);
        }

        return new Response($this->view->render('catalog/index', [
            'title' => 'Каталог',
            'items' => $items,
        ]));
    }

    public function show(Request $request, string $id): Response
    {
        try {
            $product = ctype_digit($id) ? $this->products->find((int) $id) : null;
        } catch (DataException $e) {
            return $this->dataError($e);
        }

        if ($product === null) {
            return new Response($this->view->render('catalog/not-found', [
                'title' => 'Товар не найден',
                'id' => $id,
            ]), 404);
        }

        return new Response($this->view->render('catalog/show', [
            'title' => $product->name,
            'product' => $product,
        ]));
    }

    private function dataError(DataException $e): Response
    {
        return new Response($this->view->render('errors/500', [
            'title' => 'Данные недоступны',
            'message' => $e->getMessage(),
        ]), 500);
    }
}
