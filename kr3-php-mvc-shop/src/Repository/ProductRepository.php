<?php
declare(strict_types=1);

namespace Shop\Repository;

use InvalidArgumentException;
use Shop\Core\DataException;
use Shop\Core\JsonFile;
use Shop\Model\Product;

/**
 * Источник данных о товарах. Читает products.json, сопоставляет category_id с категорией
 * и возвращает модели Product. Контроллер не знает ни про файл, ни про формат хранения.
 */
final class ProductRepository
{
    public const SORT_NAME = 'name';
    public const SORT_PRICE = 'price';
    public const SORT_PRICE_DESC = 'price_desc';
    public const SORTS = [self::SORT_NAME, self::SORT_PRICE, self::SORT_PRICE_DESC];

    /** @var array<int, Product>|null */
    private ?array $items = null;

    public function __construct(
        private string $file,
        private CategoryRepository $categories
    ) {
    }

    /** @return list<Product> */
    public function all(): array
    {
        return array_values($this->load());
    }

    public function find(int $id): ?Product
    {
        return $this->load()[$id] ?? null;
    }

    /**
     * Список товаров с фильтром по категории и сортировкой.
     * Неизвестная категория даёт пустой список, неизвестная сортировка — сортировку по названию.
     *
     * @return list<Product>
     */
    public function search(?int $categoryId = null, string $sort = self::SORT_NAME): array
    {
        $products = $this->all();

        if ($categoryId !== null) {
            $products = array_values(array_filter(
                $products,
                static fn (Product $p): bool => $p->category->id === $categoryId
            ));
        }

        usort($products, match ($sort) {
            self::SORT_PRICE => static fn (Product $a, Product $b): int => $a->price <=> $b->price ?: $a->id <=> $b->id,
            self::SORT_PRICE_DESC => static fn (Product $a, Product $b): int => $b->price <=> $a->price ?: $a->id <=> $b->id,
            default => static fn (Product $a, Product $b): int => strnatcasecmp($a->name, $b->name) ?: $a->id <=> $b->id,
        });

        return $products;
    }

    /** @return array<int, Product> */
    private function load(): array
    {
        if ($this->items !== null) {
            return $this->items;
        }

        $items = [];
        foreach (JsonFile::read($this->file) as $row) {
            $categoryId = (int) ($row['category_id'] ?? 0);
            $category = $this->categories->find($categoryId);
            if ($category === null) {
                throw new DataException("products.json: у товара #{$row['id']} неизвестная категория {$categoryId}.");
            }

            try {
                $product = new Product(
                    (int) ($row['id'] ?? 0),
                    (string) ($row['name'] ?? ''),
                    $row['price'] ?? 0,
                    $category,
                    (int) ($row['stock'] ?? 0)
                );
            } catch (InvalidArgumentException $e) {
                throw new DataException('products.json: ' . $e->getMessage(), 0, $e);
            }
            $items[$product->id] = $product;
        }

        return $this->items = $items;
    }
}
