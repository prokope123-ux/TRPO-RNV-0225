<?php
declare(strict_types=1);

namespace Shop\Model;

/** Тексты магазина из pages.json: название, описание и блок преимуществ. */
final class ShopPage
{
    /** @param list<string> $benefits */
    public function __construct(
        public readonly string $storeName,
        public readonly string $tagline,
        public readonly array $benefits
    ) {
    }

    public static function fromFile(string $file): self
    {
        $json = is_file($file) ? file_get_contents($file) : false;
        $data = $json === false ? null : json_decode($json, true);

        // Состояние ошибочных данных: приложение не падает, а показывает значения по умолчанию.
        if (!is_array($data)) {
            return new self('Магазин', 'Данные страницы недоступны', []);
        }

        return new self(
            (string) ($data['store_name'] ?? 'Магазин'),
            (string) ($data['tagline'] ?? ''),
            array_values(array_map('strval', (array) ($data['benefits'] ?? [])))
        );
    }
}
