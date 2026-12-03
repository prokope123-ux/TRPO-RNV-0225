<?php
declare(strict_types=1);

namespace Shop\Core;

/**
 * Данные HTTP-запроса: метод, путь и query string.
 * Единственное место, где читаются суперглобальные массивы сервера.
 */
final class Request
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     */
    public function __construct(
        private string $method,
        private string $path,
        private array $query = [],
        private array $post = []
    ) {
        $this->method = strtoupper($method);
        $this->path = self::normalizePath($path);
    }

    public static function fromGlobals(): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);

        return new self(
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
            is_string($path) ? rawurldecode($path) : '/',
            $_GET,
            $_POST
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    /** Путь с query string для возврата на ту же страницу после POST-действия. */
    public function uri(): string
    {
        return $this->path . ($this->query === [] ? '' : '?' . http_build_query($this->query));
    }

    /** @return array<string, mixed> */
    public function query(): array
    {
        return $this->query;
    }

    /** @return array<string, mixed> поля формы (тело POST-запроса) */
    public function post(): array
    {
        return $this->post;
    }

    /** Строковое поле формы; если поля нет или оно массив — null. */
    public function input(string $name): ?string
    {
        $value = $this->post[$name] ?? null;

        return is_string($value) ? $value : null;
    }

    /** «/catalog/» и «/catalog» — один и тот же адрес; пустой путь — «/». */
    private static function normalizePath(string $path): string
    {
        $path = '/' . trim($path, '/');

        return $path === '' ? '/' : $path;
    }
}
