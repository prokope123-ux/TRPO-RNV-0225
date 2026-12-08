<?php
declare(strict_types=1);

namespace Shop\Core;

/**
 * Учебная защита от CSRF: случайный токен хранится в session и вставляется в форму скрытым полем.
 * Чужой сайт не может заставить браузер отправить форму с правильным токеном, потому что не знает его.
 */
final class Csrf
{
    public const FIELD = '_csrf';
    private const KEY = '_csrf_token';

    public function __construct(private Session $session)
    {
    }

    /** Токен текущей сессии (создаётся при первом запросе). */
    public function token(): string
    {
        $token = $this->session->get(self::KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::KEY, $token);
        }

        return $token;
    }

    /** Сравнение за постоянное время; пустой или отсутствующий токен всегда неверен. */
    public function isValid(?string $submitted): bool
    {
        $token = $this->session->get(self::KEY);

        return is_string($token) && $token !== '' && $submitted !== null && hash_equals($token, $submitted);
    }

    /** После успешного действия выдаётся новый токен. */
    public function rotate(): void
    {
        $this->session->forget(self::KEY);
    }
}
