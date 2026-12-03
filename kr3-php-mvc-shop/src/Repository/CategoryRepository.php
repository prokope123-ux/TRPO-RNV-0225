<?php
declare(strict_types=1);

namespace Shop\Repository;

use InvalidArgumentException;
use Shop\Core\DataException;
use Shop\Core\JsonFile;
use Shop\Model\Category;

/** Читает categories.json и возвращает модели Category. HTML не формирует. */
final class CategoryRepository
{
    /** @var array<int, Category>|null кэш на время запроса, ключ — id */
    private ?array $items = null;

    public function __construct(private string $file)
    {
    }

    /** @return list<Category> */
    public function all(): array
    {
        return array_values($this->load());
    }

    public function find(int $id): ?Category
    {
        return $this->load()[$id] ?? null;
    }

    /** @return array<int, Category> */
    private function load(): array
    {
        if ($this->items !== null) {
            return $this->items;
        }

        $items = [];
        foreach (JsonFile::read($this->file) as $row) {
            try {
                $category = new Category((int) ($row['id'] ?? 0), (string) ($row['name'] ?? ''));
            } catch (InvalidArgumentException $e) {
                throw new DataException('categories.json: ' . $e->getMessage(), 0, $e);
            }
            $items[$category->id] = $category;
        }

        return $this->items = $items;
    }
}
