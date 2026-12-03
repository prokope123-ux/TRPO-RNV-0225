<?php
declare(strict_types=1);

namespace Shop\Core;

use RuntimeException;

/**
 * Рендер представлений. View только подставляет готовые данные в шаблон:
 * он не читает файлы данных и не выбирает маршрут.
 */
final class View
{
    /** @var array<string, mixed> данные, доступные во всех шаблонах (например, название магазина) */
    private array $shared = [];

    public function __construct(private string $viewsPath)
    {
    }

    /** @param array<string, mixed> $data */
    public function share(array $data): void
    {
        $this->shared = array_merge($this->shared, $data);
    }

    /**
     * @param array<string, mixed> $data
     * @param bool $withLayout false — вернуть только фрагмент без шапки и подвала
     */
    public function render(string $template, array $data = [], bool $withLayout = true): string
    {
        $content = $this->capture($template, $data);
        if (!$withLayout) {
            return $content;
        }

        return $this->capture('layout', array_merge($data, ['content' => $content]));
    }

    /** @param array<string, mixed> $data */
    private function capture(string $template, array $data): string
    {
        $file = $this->viewsPath . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Представление не найдено: {$template}");
        }

        extract(array_merge($this->shared, $data), EXTR_SKIP);
        ob_start();
        require $file;

        return (string) ob_get_clean();
    }
}
