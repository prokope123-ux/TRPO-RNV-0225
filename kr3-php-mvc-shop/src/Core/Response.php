<?php
declare(strict_types=1);

namespace Shop\Core;

/** Результат работы контроллера: статус, заголовки и тело ответа. */
final class Response
{
    /**
     * Базовые защитные заголовки для каждого ответа. В приложении нет встроенных стилей и скриптов,
     * поэтому политика CSP может быть строгой: ресурсы только с собственного сайта, формы только на него же.
     */
    public const SECURITY_HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'same-origin',
        'Content-Security-Policy' => "default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'",
    ];

    /** @param array<string, string> $headers */
    public function __construct(
        private string $body = '',
        private int $status = 200,
        private array $headers = ['Content-Type' => 'text/html; charset=utf-8']
    ) {
    }

    /** Перенаправление (Post/Redirect/Get): после изменения состояния браузер сам делает GET. */
    public static function redirect(string $location, int $status = 302): self
    {
        return new self('', $status, ['Location' => $location]);
    }

    public function header(string $name): ?string
    {
        return $this->headers[$name] ?? null;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function send(): void
    {
        http_response_code($this->status);
        header_remove('X-Powered-By'); // не сообщаем версию PHP
        foreach (self::SECURITY_HEADERS + $this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo $this->body;
    }
}
