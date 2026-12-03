<?php
declare(strict_types=1);

namespace Shop\Controller;

use Shop\Core\DataException;
use Shop\Core\Request;
use Shop\Core\Response;
use Shop\Core\View;
use Shop\Repository\CategoryRepository;
use Shop\Repository\ProductRepository;

/**
 * Каталог: список товаров и карточка товара.
 * Данные приходят из ProductRepository (передан через конструктор), JSON-файл контроллер не открывает.
 */
final class CatalogController
{
    public function __construct(
        private View $view,
        private ProductRepository $products,
        private CategoryRepository $categories
    ) {
    }

    /** Режимы сортировки: значение параметра sort => подпись в форме. */
    private const SORT_LABELS = [
        ProductRepository::SORT_NAME => 'По названию',
        ProductRepository::SORT_PRICE => 'Сначала дешёвые',
        ProductRepository::SORT_PRICE_DESC => 'Сначала дорогие',
    ];

    /**
     * Фильтр и сортировка приходят в query string (?category=1&sort=price) и обрабатываются здесь,
     * до представления; выбранный режим остаётся в URL.
     */
    public function index(Request $request): Response
    {
        $query = $request->query();
        $categoryId = filter_var($query['category'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $categoryId = $categoryId === false ? null : $categoryId;
        $sort = is_string($query['sort'] ?? null) && in_array($query['sort'], ProductRepository::SORTS, true)
            ? $query['sort']
            : ProductRepository::SORT_NAME;

        try {
            $items = $this->products->search($categoryId, $sort);
            $categories = $this->categories->all();
            $knownCategory = $categoryId === null || $this->categories->find($categoryId) !== null;
        } catch (DataException $e) {
            return $this->dataError($e);
        }

        return new Response($this->view->render('catalog/index', [
            'title' => 'Каталог',
            'items' => $items,
            'categories' => $categories,
            'categoryId' => $categoryId,
            'knownCategory' => $knownCategory,
            'sort' => $sort,
            'sortLabels' => self::SORT_LABELS,
            'back' => $request->uri(),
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
            'back' => $request->uri(),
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
