<?php
declare(strict_types=1);

namespace Shop\Repository;

use InvalidArgumentException;
use Shop\Core\DataException;
use Shop\Core\JsonFile;
use Shop\Model\DeliveryMethod;

/** Способы доставки из delivery_methods.json. Форма оформления заказа строит варианты из этих данных. */
final class DeliveryRepository
{
    /** @var array<string, DeliveryMethod>|null */
    private ?array $items = null;

    public function __construct(private string $file)
    {
    }

    /** @return list<DeliveryMethod> */
    public function all(): array
    {
        return array_values($this->load());
    }

    public function find(string $id): ?DeliveryMethod
    {
        return $this->load()[$id] ?? null;
    }

    /** @return array<string, DeliveryMethod> */
    private function load(): array
    {
        if ($this->items !== null) {
            return $this->items;
        }

        $items = [];
        foreach (JsonFile::read($this->file) as $row) {
            if (!is_array($row) || !isset($row['id'], $row['title'], $row['price']) || !is_numeric($row['price'])) {
                throw new DataException('delivery_methods.json: у способа доставки должны быть поля id, title и price.');
            }
            try {
                $method = new DeliveryMethod((string) $row['id'], (string) $row['title'], $row['price'] + 0);
            } catch (InvalidArgumentException $e) {
                throw new DataException('delivery_methods.json: ' . $e->getMessage(), 0, $e);
            }
            $items[$method->id] = $method;
        }

        return $this->items = $items;
    }
}
