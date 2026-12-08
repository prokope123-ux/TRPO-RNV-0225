<?php
declare(strict_types=1);

namespace Shop\Repository;

use Exception;
use InvalidArgumentException;
use Shop\Core\DataException;
use Shop\Core\JsonFile;
use Shop\Model\Order;

/**
 * Учебное хранилище заказов в JSON-файле (storage/orders.json, в Git не попадает).
 *
 * Пока файла нет, данные берутся из начального набора orders_seed.json (dataset), а первая запись
 * создаёт файл. Запись защищена от повреждения:
 *  1. блокировка (flock) на время «прочитать → добавить → записать», чтобы два запроса не перезатёрли друг друга;
 *  2. запись во временный файл рядом и атомарная замена через rename(): при сбое остаётся старый файл целым;
 *  3. любая ошибка ввода-вывода превращается в DataException с понятным текстом, а не в PHP warning.
 */
final class OrderRepository
{
    public function __construct(
        private string $file,
        private string $seedFile
    ) {
    }

    /** @return list<Order> */
    public function all(): array
    {
        return $this->toOrders($this->readRows());
    }

    public function find(int $id): ?Order
    {
        foreach ($this->all() as $order) {
            if ($order->id === $id) {
                return $order;
            }
        }

        return null;
    }

    /**
     * Создаёт и сохраняет заказ. Номер выбирается внутри блокировки, поэтому два одновременных
     * заказа не получат одинаковый номер. Фабрика получает свободный номер и возвращает готовый Order.
     *
     * @param callable(int): Order $factory
     */
    public function create(callable $factory): Order
    {
        $dir = dirname($this->file);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new DataException('Не удалось создать каталог для заказов.');
        }

        $lock = @fopen($this->file . '.lock', 'cb');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            throw new DataException('Не удалось заблокировать хранилище заказов.');
        }

        try {
            $rows = $this->readRows();
            $nextId = 1 + array_reduce($rows, static fn (int $max, mixed $r): int => max($max, is_array($r) ? (int) ($r['id'] ?? 0) : 0), 0);

            $order = $factory($nextId);
            $rows[] = $order->toArray();
            $this->writeAtomically($rows);

            return $order;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @return array<mixed> */
    private function readRows(): array
    {
        return JsonFile::read(is_file($this->file) ? $this->file : $this->seedFile);
    }

    /**
     * @param array<mixed> $rows
     * @return list<Order>
     */
    private function toOrders(array $rows): array
    {
        try {
            return array_values(array_map(
                static fn (mixed $row): Order => Order::fromArray(is_array($row) ? $row : []),
                $rows
            ));
        } catch (InvalidArgumentException | Exception $e) {
            throw new DataException('В файле заказов есть повреждённая запись.', 0, $e);
        }
    }

    /** @param array<mixed> $rows */
    private function writeAtomically(array $rows): void
    {
        $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new DataException('Не удалось подготовить заказ к записи.');
        }

        $tmp = @tempnam(dirname($this->file), 'orders-');
        if ($tmp === false) {
            throw new DataException('Не удалось создать временный файл для заказов.');
        }

        $written = @file_put_contents($tmp, $json . "\n");
        if ($written === false || $written !== strlen($json) + 1 || !@rename($tmp, $this->file)) {
            @unlink($tmp);
            throw new DataException('Не удалось сохранить заказ: файл заказов остался без изменений.');
        }
        @chmod($this->file, 0664);
    }
}
