<?php
declare(strict_types=1);

/**
 * Мини-библиотека для автопроверок без PHPUnit:
 *  - T      — проверки и итоговый счёт;
 *  - Server — запуск встроенного веб-сервера PHP на свободном порту (с лог-файлом ошибок);
 *  - Http   — HTTP-клиент с cookie-сессией, не следующий за редиректами;
 *  - readCsv() — чтение CSV из dataset (разделитель «;», BOM, CRLF);
 *  - sandbox()/rmTree() — временная копия data/ и каталог session для изолированного запуска сервера.
 */

final class T
{
    public static int $ok = 0;
    public static int $fail = 0;

    public static function title(string $text): void
    {
        echo "\n== {$text}\n";
    }

    public static function check(string $name, bool $condition, string $detail = ''): void
    {
        if ($condition) {
            self::$ok++;
            echo "  [ OK ] {$name}\n";
        } else {
            self::$fail++;
            echo "  [FAIL] {$name}" . ($detail !== '' ? "  -> {$detail}" : '') . "\n";
        }
    }

    /** Печатает итог и возвращает код выхода процесса. */
    public static function summary(): int
    {
        $total = self::$ok + self::$fail;
        echo "\nИтого: " . self::$ok . " из {$total} проверок пройдено" . (self::$fail ? ', ЕСТЬ ОШИБКИ' : '') . "\n";

        return self::$fail === 0 ? 0 : 1;
    }
}

final class Server
{
    /** @var resource|null */
    private $process = null;
    public string $base = '';
    public string $logFile = '';

    /** @param array<string, string> $env переменные окружения для сервера (SHOP_DATA_DIR, SHOP_STORAGE_DIR ...) */
    public function start(array $env = []): void
    {
        $probe = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr((string) stream_socket_get_name($probe, false), ':'), 1);
        fclose($probe);

        $this->logFile = tempnam(sys_get_temp_dir(), 'shop-server-') ?: '/tmp/shop-server.log';
        $public = dirname(__DIR__) . '/public';
        $this->process = proc_open(
            [PHP_BINARY, '-S', "127.0.0.1:{$port}", '-t', $public],
            [0 => ['file', '/dev/null', 'r'], 1 => ['file', $this->logFile, 'a'], 2 => ['file', $this->logFile, 'a']],
            $pipes,
            dirname(__DIR__),
            array_merge(getenv(), $env)
        );

        for ($i = 0; $i < 50; $i++) {
            $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
            if ($socket) {
                fclose($socket);
                $this->base = "http://127.0.0.1:{$port}";

                return;
            }
            usleep(100000);
        }
        throw new RuntimeException('Не удалось запустить встроенный сервер PHP');
    }

    /** Строки лога сервера, похожие на предупреждения PHP. */
    public function phpProblems(): array
    {
        $log = (string) file_get_contents($this->logFile);

        return array_values(array_filter(explode("\n", $log), static fn (string $l): bool => (bool) preg_match('/(Warning|Notice|Deprecated|Fatal error|Parse error|Uncaught)/', $l)));
    }

    public function stop(): void
    {
        if (is_resource($this->process)) {
            proc_terminate($this->process);
            proc_close($this->process);
        }
        if ($this->logFile !== '' && is_file($this->logFile)) {
            @unlink($this->logFile);
        }
    }
}

final class Http
{
    /** @var array<string, string> */
    public array $cookies = [];

    public function __construct(private string $base)
    {
    }

    /**
     * @param array<string, scalar> $form поля POST (application/x-www-form-urlencoded)
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    public function request(string $method, string $path, array $form = []): array
    {
        $headers = ['Accept: text/html'];
        if ($this->cookies !== []) {
            $headers[] = 'Cookie: ' . implode('; ', array_map(static fn ($k, $v) => "{$k}={$v}", array_keys($this->cookies), $this->cookies));
        }
        $options = ['method' => $method, 'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 10];
        if ($form !== [] || $method === 'POST') {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            $options['content'] = http_build_query($form);
        }
        $options['header'] = implode("\r\n", $headers);

        $body = @file_get_contents($this->base . $path, false, stream_context_create(['http' => $options]));
        $result = ['status' => 0, 'headers' => [], 'body' => $body === false ? '' : $body];

        foreach ($http_response_header ?? [] as $line) { // переменная создаётся функцией file_get_contents
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
                $result['status'] = (int) $m[1];
            } elseif (str_contains($line, ':')) {
                [$name, $value] = array_map('trim', explode(':', $line, 2));
                $result['headers'][strtolower($name)] = $value;
                if (strtolower($name) === 'set-cookie' && preg_match('/^([^=]+)=([^;]*)/', $value, $m)) {
                    $this->cookies[$m[1]] = $m[2];
                }
            }
        }

        return $result;
    }

    public function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    public function post(string $path, array $form = []): array
    {
        return $this->request('POST', $path, $form);
    }
}

/** Временная копия data/ (+ подмена products.json) и каталог для session. */
function sandbox(string $root, ?array $products = null): array
{
    $dir = sys_get_temp_dir() . '/shop-test-' . getmypid() . '-' . bin2hex(random_bytes(3));
    mkdir($dir . '/data', 0775, true);
    mkdir($dir . '/storage', 0775, true);
    foreach (glob("{$root}/data/*") as $file) {
        if (is_file($file)) {
            copy($file, $dir . '/data/' . basename($file));
        }
    }
    if ($products !== null) {
        file_put_contents($dir . '/data/products.json', json_encode($products, JSON_UNESCAPED_UNICODE));
    }

    return [$dir . '/data', $dir . '/storage', $dir];
}

function rmTree(string $dir): void
{
    foreach (array_diff(scandir($dir) ?: [], ['.', '..']) as $name) {
        is_dir("{$dir}/{$name}") ? rmTree("{$dir}/{$name}") : unlink("{$dir}/{$name}");
    }
    rmdir($dir);
}

/** @return list<array<string, string>> строки CSV как ассоциативные массивы */
function readCsv(string $file): array
{
    $rows = [];
    $header = null;
    $handle = fopen($file, 'rb');
    while (($row = fgetcsv($handle, 0, ';', '"', '')) !== false) {
        if ($row === [null]) {
            continue;
        }
        if ($header === null) {
            $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);
            $header = array_map('trim', $row);
            continue;
        }
        $rows[] = array_combine($header, array_pad(array_map('trim', $row), count($header), ''));
    }
    fclose($handle);

    return $rows;
}
