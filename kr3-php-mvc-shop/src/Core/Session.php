<?php
declare(strict_types=1);

namespace Shop\Core;

/**
 * Обёртка над $_SESSION. Единственное место, где используется суперглобальный массив сессии:
 * модели и сервисы получают объект Session и не знают про $_SESSION.
 */
final class Session
{
    private const FLASH_KEY = '_flash';

    /** Запускает сессию один раз в точке входа (не в представлениях). */
    public function start(string $savePath = ''): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if ($savePath !== '') {
            if (!is_dir($savePath) && !@mkdir($savePath, 0775, true) && !is_dir($savePath)) {
                throw new DataException('Не удалось создать каталог сессий: ' . basename($savePath));
            }
            session_save_path($savePath);
        }
        session_name('shop_sid');
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
        session_start();
    }

    /** Значение по ключу; если ключа нет (новая сессия), возвращается $default без предупреждений. */
    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Одноразовое сообщение: показывается на следующей странице и после этого удаляется. */
    public function flash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_KEY] = ['type' => $type, 'message' => $message];
    }

    /** @return array{type: string, message: string}|null */
    public function pullFlash(): ?array
    {
        $flash = $_SESSION[self::FLASH_KEY] ?? null;
        unset($_SESSION[self::FLASH_KEY]);

        return is_array($flash) && isset($flash['type'], $flash['message']) ? $flash : null;
    }
}
