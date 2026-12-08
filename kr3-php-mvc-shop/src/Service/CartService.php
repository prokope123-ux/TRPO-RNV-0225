<?php
declare(strict_types=1);

namespace Shop\Service;

use Shop\Core\Session;
use Shop\Model\CartLine;
use Shop\Model\Product;
use Shop\Repository\ProductRepository;

/**
 * Корзина как отдельная модель пользовательской сессии (выбран подход CartService).
 *
 * В session хранится только «id товара => количество»: $_SESSION['cart'] = [1 => 2, 4 => 3].
 * Название и цена берутся из ProductRepository, поэтому копий описаний товаров в session нет.
 * Здесь же находятся все расчёты: стоимость позиции (CartLine::subtotal) и итог (total).
 */
final class CartService
{
    public const MAX_QUANTITY = 99;
    private const KEY = 'cart';

    public function __construct(
        private Session $session,
        private ProductRepository $products
    ) {
    }

    /** Добавляет единицу товара. Неизвестный товар — ProductNotFoundException, нет в наличии — CartException. */
    public function add(int $productId): void
    {
        $product = $this->requireProduct($productId);
        if (!$product->inStock()) {
            throw new CartException("Товар «{$product->name}» сейчас нет в наличии.");
        }

        $items = $this->items();
        $quantity = ($items[$productId] ?? 0) + 1;
        if ($quantity > self::MAX_QUANTITY) {
            throw new CartException('В корзине не может быть больше ' . self::MAX_QUANTITY . ' штук одного товара.');
        }
        $items[$productId] = $quantity;
        $this->save($items);
    }

    /** Устанавливает количество позиции. Допустимо только целое число от 1 до MAX_QUANTITY. */
    public function setQuantity(int $productId, int $quantity): void
    {
        $product = $this->requireProduct($productId);
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw new CartException('Количество должно быть целым числом от 1 до ' . self::MAX_QUANTITY . '.');
        }

        $items = $this->items();
        if (!isset($items[$productId])) {
            throw new CartException("Товара «{$product->name}» нет в корзине.");
        }
        $items[$productId] = $quantity;
        $this->save($items);
    }

    /**
     * Удаляет позицию. Возвращает false, если такого товара в корзине не было;
     * для товара, которого нет и в каталоге, — ProductNotFoundException (404).
     */
    public function remove(int $productId): bool
    {
        $items = $this->items();
        if (!isset($items[$productId])) {
            $this->requireProduct($productId);

            return false;
        }
        unset($items[$productId]);
        $this->save($items);

        return true;
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }

    /**
     * Позиции для отображения. Товары, которых уже нет в каталоге, молча убираются из session.
     *
     * @return list<CartLine>
     */
    public function lines(): array
    {
        $lines = [];
        $clean = [];
        foreach ($this->items() as $productId => $quantity) {
            $product = $this->products->find($productId);
            if ($product === null) {
                continue;
            }
            $lines[] = new CartLine($product, $quantity);
            $clean[$productId] = $quantity;
        }
        if ($clean !== $this->items()) {
            $this->save($clean);
        }

        return $lines;
    }

    /** Итоговая стоимость корзины — единственное место, где суммируются позиции. */
    public function total(): int|float
    {
        return array_reduce($this->lines(), static fn (int|float $sum, CartLine $l): int|float => $sum + $l->subtotal(), 0);
    }

    /** Общее число единиц товара (для счётчика в шапке). */
    public function count(): int
    {
        return array_sum(array_map(static fn (CartLine $l): int => $l->quantity, $this->lines()));
    }

    public function isEmpty(): bool
    {
        return $this->lines() === [];
    }

    private function requireProduct(int $productId): Product
    {
        return $this->products->find($productId)
            ?? throw new ProductNotFoundException("Товар №{$productId} не найден.");
    }

    /**
     * Читает корзину из session и приводит к виду «int id => int quantity > 0».
     * Испорченные значения игнорируются, поэтому отсутствие ключа или мусор не дают warning.
     *
     * @return array<int, int>
     */
    private function items(): array
    {
        $raw = $this->session->get(self::KEY, []);
        $items = [];
        foreach (is_array($raw) ? $raw : [] as $id => $qty) {
            if (is_int($id) && is_int($qty) && $id > 0 && $qty > 0) {
                $items[$id] = $qty;
            }
        }

        return $items;
    }

    /** @param array<int, int> $items */
    private function save(array $items): void
    {
        $items === [] ? $this->session->forget(self::KEY) : $this->session->set(self::KEY, $items);
    }
}
