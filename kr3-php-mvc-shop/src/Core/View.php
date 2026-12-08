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

    /**
     * Значение может быть функцией: она вызывается при рендере страницы с layout
     * (так счётчик корзины и flash-сообщение берутся уже после действия контроллера).
     *
     * @param array<string, mixed> $data
     */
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
        if (!$withLayout) {
            return $this->capture($template, $data, $this->shared);
        }

        $shared = array_map(static fn (mixed $v): mixed => $v instanceof \Closure ? $v() : $v, $this->shared);
        $content = $this->capture($template, $data, $shared);

        return $this->capture('layout', array_merge($data, ['content' => $content]), $shared);
    }

    /**
     * Вставка фрагмента (partial) из шаблона: `<?= $this->partial('partials/add-to-cart', [...]) ?>`.
     * Заменяет разбросанные `require __DIR__ . '/../...'` в представлениях: пути к шаблонам знает только View.
     *
     * @param array<string, mixed> $data
     */
    public function partial(string $template, array $data = []): string
    {
        return $this->capture($template, $data, $this->shared);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $shared
     */
    private function capture(string $template, array $data, array $shared): string
    {
        $file = $this->viewsPath . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Представление не найдено: {$template}");
        }

        extract(array_merge($shared, $data), EXTR_SKIP);
        ob_start();
        require $file;

        return (string) ob_get_clean();
    }
}
