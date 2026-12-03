<?php
declare(strict_types=1);

namespace Shop\Core;

use JsonException;

/** Чтение JSON-файлов с понятными ошибками вместо PHP warning. */
final class JsonFile
{
    /** @return array<mixed> */
    public static function read(string $file): array
    {
        if (!is_file($file) || !is_readable($file)) {
            throw new DataException('Файл данных недоступен: ' . basename($file));
        }

        $json = file_get_contents($file);
        if ($json === false) {
            throw new DataException('Не удалось прочитать файл данных: ' . basename($file));
        }

        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new DataException('Файл ' . basename($file) . ' содержит некорректный JSON.', 0, $e);
        }

        if (!is_array($data)) {
            throw new DataException('Файл ' . basename($file) . ' должен содержать массив.');
        }

        return $data;
    }
}
