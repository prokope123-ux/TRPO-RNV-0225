<?php
declare(strict_types=1);

namespace Shop\Core;

/**
 * Данные HTTP-запроса: метод, путь и query string.
 * Единственное место, где читаются суперглобальные массивы сервера.
 */
final class Request
{
    /** @param array<string, mixed> $query */
    public function __construct(
        private string $method,
        private string $path,
        private array $query = []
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
            $_GET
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

    /** @return array<string, mixed> */
    public function query(): array
    {
        return $this->query;
    }

    /** «/catalog/» и «/catalog» — один и тот же адрес; пустой путь — «/». */
    private static function normalizePath(string $path): string
    {
        $path = '/' . trim($path, '/');

        return $path === '' ? '/' : $path;
    }
}
