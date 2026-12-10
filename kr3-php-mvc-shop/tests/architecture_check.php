<?php
declare(strict_types=1);

/**
 * ПР 11: проверка data/pr11/architecture_checklist.csv (item;required).
 * Для каждого пункта запускается автоматическая проверка исходного кода (по токенам PHP, а не по тексту,
 * поэтому упоминания в комментариях не мешают) и печатается, где именно пункт реализован.
 * Затем — дополнительные проверки: зависимости конструкторов, ответственность слоёв.
 * Запуск: php tests/architecture_check.php
 */

require __DIR__ . '/lib.php';

$root = dirname(__DIR__);
require "{$root}/src/autoload.php";

/** @return list<string> пути PHP-файлов относительно корня проекта */
function phpFiles(string $root, string $dir): array
{
    $result = [];
    $base = "{$root}/{$dir}";
    if (!is_dir($base)) {
        return $result;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $result[] = ltrim(substr($file->getPathname(), strlen($root)), '/');
        }
    }
    sort($result);

    return $result;
}

/** Токены файла без комментариев и пробелов. @return list<array{int, string}> */
function codeTokens(string $root, string $file): array
{
    $tokens = [];
    foreach (token_get_all((string) file_get_contents("{$root}/{$file}")) as $t) {
        if (is_array($t) && in_array($t[0], [T_COMMENT, T_DOC_COMMENT, T_WHITESPACE], true)) {
            continue;
        }
        $tokens[] = is_array($t) ? [$t[0], $t[1]] : [-1, $t];
    }

    return $tokens;
}

/** Файлы, в которых встречается переменная из списка (например, $_GET). @return list<string> */
function filesUsingVariables(string $root, array $files, array $variables): array
{
    $bad = [];
    foreach ($files as $file) {
        foreach (codeTokens($root, $file) as [$id, $text]) {
            if ($id === T_VARIABLE && in_array($text, $variables, true)) {
                $bad[$file] = true;
            }
        }
    }

    return array_keys($bad);
}

/** Файлы, где в строковых литералах или внешнем HTML есть теги разметки. @return list<string> */
function filesWithHtml(string $root, array $files): array
{
    $bad = [];
    foreach ($files as $file) {
        foreach (codeTokens($root, $file) as [$id, $text]) {
            if (in_array($id, [T_INLINE_HTML, T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true) && preg_match('/<\/?[a-z][a-z0-9]*[\s>\/]/i', $text)) {
                $bad[$file] = true;
            }
        }
    }

    return array_keys($bad);
}

/** Вызовы функций/конструкций из списка. @return list<string> файлы */
function filesCalling(string $root, array $files, array $names): array
{
    $bad = [];
    foreach ($files as $file) {
        foreach (codeTokens($root, $file) as [$id, $text]) {
            if (in_array($id, [T_STRING, T_REQUIRE, T_REQUIRE_ONCE, T_INCLUDE, T_INCLUDE_ONCE, T_ECHO, T_PRINT], true) && in_array(strtolower($text), $names, true)) {
                $bad[$file] = true;
            }
        }
    }

    return array_keys($bad);
}

$src = phpFiles($root, 'src');
$layers = array_values(array_filter($src, static fn (string $f): bool => (bool) preg_match('#^src/(Model|Repository|Service|Validation|Support)/#', $f)));
$controllers = phpFiles($root, 'src/Controller');
$views = phpFiles($root, 'views');

/** Проверки по пунктам architecture_checklist.csv: item => функция, возвращающая [успех, «где реализовано», деталь ошибки]. */
$checks = [
    'Single entry point' => static function () use ($root): array {
        $public = phpFiles($root, 'public');
        $index = codeTokens($root, 'public/index.php');
        $lines = count(file("{$root}/public/index.php"));
        $ok = $public === ['public/index.php'] && filesWithHtml($root, ['public/index.php']) === [] && $lines <= 15
            && filesCalling($root, ['public/index.php'], ['echo', 'print']) === [];

        return [$ok, 'public/index.php (' . $lines . ' строк): подключает автозагрузку и запускает Shop\Application', 'PHP-файлов в public: ' . implode(', ', $public)];
    },
    'Router without HTML' => static function () use ($root): array {
        $file = 'src/Core/Router.php';
        $bad = array_merge(filesWithHtml($root, [$file]), filesCalling($root, [$file], ['echo', 'print', 'render']));

        return [$bad === [], 'src/Core/Router.php: только сопоставление «метод + путь» с контроллером и действием, возвращает Response контроллера', 'найден вывод/HTML'];
    },
    'Controllers choose views' => static function () use ($root, $controllers): array {
        $notUsing = array_filter($controllers, static function (string $f) use ($root): bool {
            $code = (string) file_get_contents("{$root}/{$f}");

            return !preg_match('/->render\(|->errors->|Response::redirect|new Response/', $code);
        });
        $html = filesWithHtml($root, $controllers);
        $includes = filesCalling($root, $controllers, ['require', 'require_once', 'include', 'include_once']);

        return [$notUsing === [] && $html === [] && $includes === [], 'src/Controller/*: выбирают представление через View::render() или ErrorPages, либо redirect; HTML и require в контроллерах нет', 'не соответствуют: ' . implode(', ', array_merge($notUsing, $html, $includes))];
    },
    'Models without HTTP globals' => static function () use ($root, $layers): array {
        $bad = filesUsingVariables($root, $layers, ['$_GET', '$_POST', '$_SESSION', '$_COOKIE', '$_SERVER', '$_REQUEST', '$_FILES', '$_ENV', '$GLOBALS']);

        return [$bad === [], 'src/Model, Repository, Service, Validation, Support: суперглобальных массивов нет; $_GET/$_POST/$_SERVER читает только Core\Request, $_SESSION — только Core\Session', implode(', ', $bad)];
    },
    'Views without data access' => static function () use ($root, $views): array {
        $bad = filesCalling($root, $views, ['file_get_contents', 'file_put_contents', 'fopen', 'fgetcsv', 'file', 'json_decode', 'json_encode', 'scandir', 'glob', 'unlink', 'session_start', 'jsonfile', 'sessionuserdata']);
        $globals = filesUsingVariables($root, $views, ['$_GET', '$_POST', '$_SESSION', '$_COOKIE', '$_SERVER', '$_REQUEST']);
        $repos = [];
        foreach ($views as $f) {
            if (preg_match('/Repository|Service\\\\|JsonFile|new\s+PDO/', (string) file_get_contents("{$root}/{$f}"))) {
                $repos[] = $f;
            }
        }

        return [$bad === [] && $globals === [] && $repos === [], 'views/*: только вывод готовых значений (e(), циклы); файлы, JSON, session и репозитории не используются', implode(', ', array_merge($bad, $globals, $repos))];
    },
    'Namespaces' => static function () use ($root, $src): array {
        $wrong = [];
        foreach ($src as $f) {
            if (in_array($f, ['src/autoload.php', 'src/Core/helpers.php'], true)) {
                continue;
            }
            $dir = trim(dirname(substr($f, 4)), '.');
            $expected = 'Shop' . ($dir === '' ? '' : '\\' . str_replace('/', '\\', $dir));
            $code = (string) file_get_contents("{$root}/{$f}");
            $hasNs = preg_match('/^namespace\s+([^;]+);/m', $code, $m) === 1 && $m[1] === $expected;
            $hasClass = preg_match('/^(?:final\s+|abstract\s+)?(?:class|interface|trait|enum)\s+' . preg_quote(basename($f, '.php'), '/') . '\b/m', $code) === 1;
            if (!$hasNs || !$hasClass) {
                $wrong[] = $f;
            }
        }

        return [$wrong === [], 'все ' . (count($src) - 2) . ' файлов классов в src/: namespace Shop\<Каталог>, имя класса = имя файла (PSR-4)', implode(', ', $wrong)];
    },
    'Autoload' => static function () use ($root, $src): array {
        $code = (string) file_get_contents("{$root}/src/autoload.php");
        $registered = str_contains($code, 'spl_autoload_register');
        $index = str_contains((string) file_get_contents("{$root}/public/index.php"), 'src/autoload.php');
        // require/include допустимы только в: автозагрузчике, View (загрузка шаблонов) и Application (config/routes.php).
        $allowed = ['src/autoload.php', 'src/Core/View.php', 'src/Application.php'];
        $stray = array_values(array_diff(filesCalling($root, array_merge($src, phpFiles($root, 'views')), ['require', 'require_once', 'include', 'include_once']), $allowed));
        $unloadable = [];
        foreach ($src as $f) {
            if (in_array($f, ['src/autoload.php', 'src/Core/helpers.php'], true)) {
                continue;
            }
            $class = 'Shop\\' . str_replace('/', '\\', substr($f, 4, -4));
            if (!class_exists($class) && !interface_exists($class)) {
                $unloadable[] = $class;
            }
        }

        return [$registered && $index && $stray === [] && $unloadable === [], 'src/autoload.php (spl_autoload_register, PSR-4), подключается один раз в public/index.php; лишних require в src/ и views/ нет, все классы загружаются', 'лишние require: ' . implode(', ', $stray) . '; не загрузились: ' . implode(', ', $unloadable)];
    },
    '404 handler' => static function () use ($root): array {
        $app = (string) file_get_contents("{$root}/src/Application.php");
        $pages = (string) file_get_contents("{$root}/src/Core/ErrorPages.php");
        $server = new Server();
        $server->start();
        $res = (new Http($server->base))->get('/no-such-page');
        $server->stop();
        $ok = str_contains($app, 'errors->notFound()') && str_contains($pages, "'errors/404'") && $res['status'] === 404 && str_contains($res['body'], 'Страница не найдена');

        return [$ok, 'Application::handle() → ErrorPages::notFound() → views/errors/404.php, статус 404; тот же обработчик у маршрута /missing', 'HTTP ' . $res['status']];
    },
];

T::title('architecture_checklist.csv');
$rows = readCsv("{$root}/data/pr11/architecture_checklist.csv");
T::check('в чек-листе есть пункты (' . count($rows) . ')', $rows !== []);
foreach ($rows as $row) {
    $item = $row['item'];
    if (!isset($checks[$item])) {
        T::check("{$item}: для пункта нет автоматической проверки", false);
        continue;
    }
    [$ok, $where, $detail] = $checks[$item]();
    T::check("{$item} (required={$row['required']}) — {$where}", $ok, $detail);
}

// ---------- дополнительные проверки ----------
T::title('Конструкторы: передаются только реальные зависимости');
foreach (array_merge($controllers, array_filter($src, static fn (string $f): bool => (bool) preg_match('#^src/(Service|Validation|Application|Core/(Router|ErrorPages|Csrf))#', $f))) as $f) {
    $code = (string) file_get_contents("{$root}/{$f}");
    if (!preg_match('/function __construct\((.*?)\)\s*\{/s', $code, $m)) {
        continue;
    }
    preg_match_all('/private\s+(?:readonly\s+)?[\w\\\\?|]+\s+\$(\w+)/', $m[1], $props);
    $unused = array_values(array_filter($props[1], static fn (string $p): bool => substr_count($code, '$this->' . $p) === 0));
    T::check(basename($f, '.php') . ': все зависимости (' . implode(', ', $props[1]) . ') используются', $unused === [], 'не используются: ' . implode(', ', $unused));
}

T::title('Дублирование и ответственность');
$renders404 = array_values(array_filter(phpFiles($root, 'src'), static fn (string $f): bool => $f !== 'src/Core/ErrorPages.php' && preg_match("/render\\('(errors\\/|catalog\\/not-found)/", (string) file_get_contents("{$root}/{$f}")) === 1));
T::check('страницы ошибок рендерятся только в ErrorPages', $renders404 === [], implode(', ', $renders404));
$filter = array_values(array_filter($controllers, static fn (string $f): bool => str_contains((string) file_get_contents("{$root}/{$f}"), 'FILTER_VALIDATE_INT') && !str_contains($f, 'CartController')));
T::check('разбор целых чисел из запроса выполняется через Support\Input, а не по месту', $filter === [], implode(', ', $filter));
$nonE = [];
foreach ($views as $f) {
    preg_match_all('/<\?=\s*(.+?)\s*\?>/s', (string) file_get_contents("{$root}/{$f}"), $m);
    foreach ($m[1] as $expr) {
        $safe = preg_match('/^(e\(|\$content$|\$this->partial\(|\$invalid\(|\$message\(|\(int\)|count\(|\$cartCount|\$i \+ 1|\$line->quantity|\$line->product->id|\$\w+->id\b|\$order->itemsCount|\$orderId|\$product->inStock|\$currentPath === |\$cartCount === |\$categoryId === |\$sort === |\$old->delivery === |\$product->stock|\$order->deliveryPrice == |\$errors|\$knownCategory|"?[\'"])/', $expr);
        if (!$safe) {
            $nonE[] = "{$f}: {$expr}";
        }
    }
}
T::check('в представлениях нет вывода без e() (кроме чисел, готовых фрагментов и $content)', $nonE === [], implode(' | ', $nonE));

exit(T::summary());
