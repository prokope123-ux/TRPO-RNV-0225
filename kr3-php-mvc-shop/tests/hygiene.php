<?php
declare(strict_types=1);

/**
 * ПР 11: гигиена репозитория.
 *  1. PHP lint (php -l) для всех php-файлов проекта.
 *  2. В Git не отслеживаются секреты, локальные пароли, ключи, session-файлы, заказы и временные файлы.
 *  3. .gitignore закрывает типичные локальные файлы.
 * Запуск: php tests/hygiene.php
 */

require __DIR__ . '/lib.php';

$root = dirname(__DIR__);

// ---------- 1. lint ----------
T::title('PHP lint: php -l для всех php-файлов');
$files = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $rel = ltrim(substr($f->getPathname(), strlen($root)), '/');
    if ($f->isFile() && $f->getExtension() === 'php' && !str_starts_with($rel, 'storage/')) {
        $files[] = $rel;
    }
}
sort($files);
$bad = [];
foreach ($files as $rel) {
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg("{$root}/{$rel}") . ' 2>&1', $out, $code);
    if ($code !== 0) {
        $bad[] = $rel . ': ' . implode(' ', $out);
    }
    $out = [];
}
T::check('проверено php-файлов: ' . count($files) . ', синтаксических ошибок нет', $bad === [] && count($files) > 30, implode(' | ', $bad));

// ---------- 2. отслеживаемые файлы ----------
exec('git -C ' . escapeshellarg($root) . ' ls-files -- . 2>/dev/null', $tracked, $gitCode);
if ($gitCode !== 0 || $tracked === []) {
    echo "\n(Git недоступен или проект не в репозитории: проверки Git пропущены)\n";
    exit(T::summary());
}
// ls-files печатает пути от корня репозитория; приводим к путям внутри проекта
exec('git -C ' . escapeshellarg($root) . ' rev-parse --show-prefix', $prefix);
$prefix = $prefix[0] ?? '';
$tracked = array_map(static fn (string $p): string => $prefix !== '' && str_starts_with($p, $prefix) ? substr($p, strlen($prefix)) : $p, $tracked);

T::title('Git: отслеживаемые файлы (' . count($tracked) . ')');
$forbidden = '#(^|/)(\.env(\..*)?|.*\.(log|tmp|bak|orig|swp|pem|key|p12|sqlite|sqlite3|db)|\.DS_Store|Thumbs\.db|node_modules/.*|vendor/.*|\.idea/.*|\.vscode/.*)$#';
$badNames = array_values(array_filter($tracked, static fn (string $f): bool => preg_match($forbidden, $f) === 1));
T::check('нет .env, логов, ключей, баз данных, временных файлов и каталогов IDE', $badNames === [], implode(', ', $badNames));
$storage = array_values(array_filter($tracked, static fn (string $f): bool => str_starts_with($f, 'storage/') && $f !== 'storage/.gitkeep'));
T::check('из storage/ в Git только .gitkeep (нет session-файлов и orders.json)', $storage === [], implode(', ', $storage));

$patterns = [
    'приватный ключ' => '/-----BEGIN (?:RSA |EC |OPENSSH |DSA )?PRIVATE KEY-----/',
    'токен GitHub' => '/\bgh[pousr]_[A-Za-z0-9]{20,}\b/',
    'ключ AWS' => '/\bAKIA[0-9A-Z]{16}\b/',
    'пароль в коде' => '/\b(?:password|passwd|pwd|secret|api[_-]?key|token)\b\s*[=:]\s*[\'"][^\'"\s]{4,}[\'"]/i',
    'строка подключения с паролем' => '#\b[a-z]+://[^/\s:@]+:[^/\s:@]+@#i',
];
$found = [];
foreach ($tracked as $rel) {
    if ($rel === 'tests/hygiene.php' || preg_match('/\.(png|jpe?g|gif|ico|woff2?)$/i', $rel) || !is_file("{$root}/{$rel}")) {
        continue; // сам файл содержит образцы шаблонов; картинки не текст
    }
    $text = (string) file_get_contents("{$root}/{$rel}");
    foreach ($patterns as $name => $regex) {
        if (preg_match($regex, $text, $m)) {
            $found[] = "{$rel} ({$name})";
        }
    }
}
T::check('в отслеживаемых файлах нет секретов: ключей, токенов, паролей и строк подключения', $found === [], implode(', ', $found));

// ---------- 3. .gitignore ----------
T::title('.gitignore закрывает локальные файлы');
$ignored = ['storage/orders.json', 'storage/orders.json.lock', 'storage/sessions/sess_abc', 'storage/orders-abc123', '.env', 'debug.log', 'cache.tmp', '.idea/workspace.xml', '.vscode/settings.json', 'vendor/autoload.php', 'node_modules/x/index.js', '.DS_Store', 'backup.php.bak', 'secret.pem'];
foreach ($ignored as $path) {
    exec('git -C ' . escapeshellarg($root) . ' check-ignore -q ' . escapeshellarg($path), $o, $code);
    T::check("{$path} игнорируется", $code === 0);
}
exec('git -C ' . escapeshellarg($root) . ' check-ignore -q storage/.gitkeep', $o, $code);
T::check('storage/.gitkeep НЕ игнорируется (каталог остаётся в репозитории)', $code !== 0);

exit(T::summary());
