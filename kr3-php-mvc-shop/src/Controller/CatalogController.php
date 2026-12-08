<?php
declare(strict_types=1);

namespace Shop\Controller;

use Shop\Core\DataException;
use Shop\Core\ErrorPages;
use Shop\Core\Request;
use Shop\Core\Response;
use Shop\Core\View;
use Shop\Repository\CategoryRepository;
use Shop\Repository\ProductRepository;
use Shop\Support\Input;

/**
 * Каталог: список товаров и карточка товара.
 * Данные приходят из ProductRepository (передан через конструктор), JSON-файл контроллер не открывает.
 */
final class CatalogController
{
    public function __construct(
        private View $view,
        private ProductRepository $products,
        private CategoryRepository $categories,
        private ErrorPages $errors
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
        $categoryId = Input::positiveInt($query['category'] ?? null);
        $sort = is_string($query['sort'] ?? null) && in_array($query['sort'], ProductRepository::SORTS, true)
            ? $query['sort']
            : ProductRepository::SORT_NAME;

        try {
            $items = $this->products->search($categoryId, $sort);
            $categories = $this->categories->all();
            $knownCategory = $categoryId === null || $this->categories->find($categoryId) !== null;
        } catch (DataException $e) {
            return $this->errors->dataError($e->getMessage());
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
            $productId = Input::positiveInt($id);
            $product = $productId === null ? null : $this->products->find($productId);
        } catch (DataException $e) {
            return $this->errors->dataError($e->getMessage());
        }

        if ($product === null) {
            return $this->errors->productNotFound($id);
        }

        return new Response($this->view->render('catalog/show', [
            'title' => $product->name,
            'product' => $product,
            'back' => $request->uri(),
        ]));
    }
}
