<?php
declare(strict_types=1);

namespace Shop\Core;

use RuntimeException;

/**
 * Простой маршрутизатор: сопоставляет «метод + путь» с парой «контроллер + действие».
 * Router не формирует HTML — он только выбирает и вызывает действие контроллера.
 */
final class Router
{
    /**
     * @param list<array{method: string, path: string, controller: string, action: string}> $routes
     * @param array<string, callable(): object> $controllers фабрики контроллеров по имени класса
     */
    public function __construct(
        private array $routes,
        private array $controllers
    ) {
    }

    /**
     * Читает таблицу маршрутов из CSV (разделитель «;», первая строка — заголовок).
     *
     * @return list<array{method: string, path: string, controller: string, action: string}>
     */
    public static function routesFromCsv(string $file): array
    {
        $handle = @fopen($file, 'rb');
        if ($handle === false) {
            throw new RuntimeException("Не удалось открыть файл маршрутов: {$file}");
        }

        $routes = [];
        $first = true;
        while (($row = fgetcsv($handle, 0, ';', '"', '')) !== false) {
            if ($first) {
                $first = false;
                $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]); // BOM из Excel
                continue; // строка заголовка
            }
            if ($row === [null] || count($row) < 4) {
                continue; // пустая или неполная строка
            }
            [$method, $path, $controller, $action] = array_map('trim', $row);
            $routes[] = [
                'method' => strtoupper($method),
                'path' => '/' . trim($path, '/'),
                'controller' => $controller,
                'action' => $action,
            ];
        }
        fclose($handle);

        return $routes;
    }

    /**
     * Возвращает Response действия или null, если маршрут не найден.
     * Действие контроллера получает Request и значения параметров пути ({id}) по порядку.
     */
    public function dispatch(Request $request): ?Response
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $request->method()) {
                continue;
            }
            $params = self::match($route['path'], $request->path());
            if ($params !== null) {
                return $this->call($route['controller'], $route['action'], $request, $params);
            }
        }

        return null;
    }

    /**
     * Сравнивает шаблон маршрута («/catalog/{id}») с путём запроса.
     *
     * @return list<string>|null значения параметров или null, если путь не подходит
     */
    private static function match(string $pattern, string $path): ?array
    {
        if (!str_contains($pattern, '{')) {
            return $pattern === $path ? [] : null;
        }

        $regex = '#^' . preg_replace('/\\\{\w+\\\}/', '([^/]+)', preg_quote($pattern, '#')) . '$#u';
        if (preg_match($regex, $path, $m) !== 1) {
            return null;
        }
        array_shift($m);

        return array_map('rawurldecode', $m);
    }

    /** @param list<string> $params */
    private function call(string $controllerName, string $action, Request $request, array $params): Response
    {
        if (!isset($this->controllers[$controllerName])) {
            throw new RuntimeException("Контроллер не зарегистрирован: {$controllerName}");
        }
        $controller = ($this->controllers[$controllerName])();
        if (!method_exists($controller, $action)) {
            throw new RuntimeException("У {$controllerName} нет действия {$action}");
        }

        return $controller->$action($request, ...$params);
    }
}
