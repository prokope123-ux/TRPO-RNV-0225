# КР №3 — PHP MVC интернет-магазин (практические работы 7–11)

Дисциплина «Технологии разработки программного обеспечения», 3 семестр, 2026–2027 гг.
Преподаватель: Макиевский С. Е.

Один учебный интернет-магазин на PHP без фреймворка, который последовательно развивается от каркаса (ПР 7) до проверенной архитектуры (ПР 11).
История Git показывает каждый шаг, а теги отмечают границы работ.

**Репозиторий:** <https://github.com/prokope123-ux/TRPO-RNV-0225> · папка `kr3-php-mvc-shop` · итоговый тег `kr3-v1.0`

## Состояние проекта

| ПР | Тема | Документ с результатами | Тег |
|----|------|-------------------------|-----|
| 7 | Каркас приложения, маршрутизация и контроллеры | [docs/pr07.md](docs/pr07.md) | `kr3-pr07` |
| 8 | Модели каталога, Repository, фильтр и сортировка | [docs/pr08.md](docs/pr08.md) | `kr3-pr08-done` |
| 9 | Корзина: session, CartService, POST + redirect, flash | [docs/pr09.md](docs/pr09.md) | `kr3-pr09-done` |
| 10 | Оформление заказа: форма, валидация, CSRF, сохранение заказа | [docs/pr10.md](docs/pr10.md) | `kr3-pr10-done` |
| 11 | Рефакторинг, проверка архитектуры и безопасности, сдача через Git | [docs/pr11.md](docs/pr11.md) | `kr3-pr11-before-refactor`, `kr3-pr11-done`, `kr3-v1.0` |

## Технологии

PHP 8.1+ (разработано на 8.3), HTML5, CSS3, встроенный веб-сервер PHP. Composer и npm не нужны.

## Запуск

```bash
git clone https://github.com/prokope123-ux/TRPO-RNV-0225.git
cd TRPO-RNV-0225/kr3-php-mvc-shop
php -S localhost:8000 -t public
```

Откройте <http://localhost:8000>. Каталоги `storage/` и `storage/sessions/` создаются автоматически.

Необязательные переменные окружения:

| Переменная | Назначение |
|------------|------------|
| `SHOP_ENV=local` | на странице непредвиденной ошибки показать класс, сообщение и строку исключения (по умолчанию — только общий текст, подробности в `error_log`) |
| `SHOP_DATA_DIR` | другой каталог с dataset (используется автотестами) |
| `SHOP_STORAGE_DIR` | другой каталог для session и `orders.json` |

Автопроверка (сама запускает встроенный сервер на свободном порту и свою копию данных):

```bash
php tests/run_all.php            # все наборы подряд, 258 проверок
php tests/catalog_cases.php      # ПР 8: каталог
php tests/cart_scenarios.php     # ПР 9: корзина
php tests/checkout_cases.php     # ПР 10: оформление заказа
php tests/route_tests.php        # ПР 11: route_tests.csv
php tests/security_cases.php     # ПР 11: security_cases.json
php tests/architecture_check.php # ПР 11: architecture_checklist.csv
php tests/hygiene.php            # ПР 11: php -l, секреты в Git, .gitignore
```

## Схема MVC и ключевые классы

```mermaid
flowchart LR
    B([Браузер]) -->|HTTP| I[public/index.php]
    I --> A[Shop\Application<br/>собирает зависимости]
    A --> R[Core\Router<br/>метод + путь → контроллер::действие]
    R --> C[Controller<br/>Home · Catalog · Cart · Checkout · Error]
    C -->|данные формы| V[Validation\OrderValidator]
    C --> S[Service<br/>CartService · CheckoutService]
    C --> Rep[Repository<br/>Product · Category · Delivery · Order]
    S --> Rep
    S --> M[Model<br/>Product · Category · CartLine · Order · OrderItem · DeliveryMethod · CheckoutData]
    Rep --> M
    Rep -->|JSON| D[(data/*.json, *.csv<br/>storage/orders.json)]
    S -->|корзина| Ses[(Core\Session)]
    C --> VW[Core\View<br/>layout + views/*.php]
    C --> EP[Core\ErrorPages<br/>404 · данные · 500]
    A -->|исключения| EP
    VW --> Resp[Core\Response]
    EP --> Resp
    Resp -->|HTML + защитные заголовки| B
```

Кто от чего зависит (все зависимости передаются **только через конструктор**, собирает их `Application`):

| Класс | Получает | Ответственность |
|-------|----------|-----------------|
| `Application` | корень проекта | собирает объекты, запускает Router, превращает любой исход (404, `DataException`, исключение) в `Response` |
| `Router` | таблица маршрутов, фабрики контроллеров | сопоставляет «метод + путь», вызывает действие; HTML не формирует |
| `CatalogController` | `View`, `ProductRepository`, `CategoryRepository`, `ErrorPages` | читает фильтры из запроса, выбирает представление |
| `CartController` | `View`, `CartService`, `Session`, `ErrorPages` | принимает POST корзины, redirect + flash |
| `CheckoutController` | `View`, `CartService`, `DeliveryRepository`, `OrderValidator`, `CheckoutService`, `Csrf`, `Session`, `ErrorPages` | форма заказа, проверка CSRF, ответы 200/302/403/422/500 |
| `CartService` | `Session`, `ProductRepository` | правила корзины: количество, остаток, итог |
| `CheckoutService` | `CartService`, `OrderRepository`, `DeliveryRepository`, `Session` | создание заказа из корзины |
| `OrderValidator` | `DeliveryRepository` | правила полей формы заказа |
| `*Repository` | путь к файлу данных | чтение/запись JSON, преобразование строк в модели |
| `Product`, `Order`, … | только свои поля | данные и инварианты предметной области; ни `$_GET`, ни `$_SESSION` |
| `View` | каталог `views/` | подключает шаблон и `layout.php`, фрагменты — `View::partial()` |
| `ErrorPages` | `View`, режим отладки | единственное место, где строятся страницы ошибок |
| `Request`, `Session` | — | единственные классы, которые читают суперглобальные массивы |

Маршрут данных на примере каталога: `GET /catalog?category=1&sort=price` → `index.php` → `Application` → `Router` → `CatalogController::index()` → `Input::positiveInt()` → `ProductRepository::search()` читает `data/products.json` → `Product[]` → `views/catalog/index.php` → `layout.php` → `Response`.

## Чек-лист архитектуры (architecture_checklist.csv)

Все пункты обязательные (`required=yes`); каждый проверяется автоматически: `php tests/architecture_check.php`.

| Пункт | Где реализовано |
|-------|-----------------|
| Single entry point | `public/index.php` — единственный php-файл в `public/`, 10 строк: подключает автозагрузку и запускает `Shop\Application` |
| Router without HTML | `src/Core/Router.php` — только сопоставление «метод + путь» с контроллером и действием, ничего не выводит |
| Controllers choose views | `src/Controller/*` — выбирают представление через `View::render()` / `ErrorPages` или делают redirect; HTML и `require` в них нет |
| Models without HTTP globals | `src/Model`, `Repository`, `Service`, `Validation`, `Support` — суперглобальных массивов нет; `$_GET/$_POST/$_SERVER` читает только `Core\Request`, `$_SESSION` — только `Core\Session` |
| Views without data access | `views/*` — только вывод готовых значений через `e()`; файлов, JSON, session и репозиториев в шаблонах нет |
| Namespaces | все классы `src/` в `Shop\<Каталог>`, имя класса = имя файла (PSR-4) |
| Autoload | `src/autoload.php` (`spl_autoload_register`), подключается один раз в `public/index.php` |
| 404 handler | `Application::handle()` → `ErrorPages::notFound()` → `views/errors/404.php`, статус 404 (тот же обработчик у `/missing`) |

**Почему `spl_autoload_register`, а не Composer.** У проекта нет внешних зависимостей, поэтому достаточно 20 строк автозагрузчика: имя класса `Shop\Core\Router` превращается в путь `src/Core/Router.php`. Это тот же принцип PSR-4, что использует Composer; при появлении библиотек автозагрузчик заменяется на `vendor/autoload.php` без изменения классов. Единственная функция вне классов — `e()` (экранирование) в `src/Core/helpers.php`; функции не автозагружаются, поэтому файл подключается из `autoload.php`.

## Безопасность в учебной версии

- **XSS:** весь пользовательский текст в HTML проходит через `e()` (`htmlspecialchars`); тест `architecture_check` ищет в шаблонах вывод без `e()`, `security_cases` подаёт `<script>` во все места ввода.
- **Изменение состояния только через POST:** `add`, `update`, `remove`, `clear`, `checkout` зарегистрированы как POST; GET на эти адреса даёт 404 (тест `route_tests`).
- **CSRF:** токен на форме заказа, сравнение `hash_equals`.
- **Ввод:** целые числа разбирает `Input::positiveInt()` (без знака, пробелов, нулей, дробей и массивов); количество, идентификаторы товаров, поля формы проверяются на сервере.
- **Redirect:** `back` принимается только как путь внутри сайта (защита от open redirect).
- **Заголовки:** `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Content-Security-Policy`; версия PHP не раскрывается; session-cookie `HttpOnly`, `SameSite=Lax`.
- **Секреты и файлы:** в Git нет ключей, паролей и данных заказов (`tests/hygiene.php`); `storage/` вне `public/` и в `.gitignore`.

## Ограничения проекта

Это учебная версия, а не production-решение. Что в ней сознательно упрощено:

1. **Хранилище — JSON-файлы.** Нет базы данных и транзакций; запись заказа защищена `flock` и атомарной заменой файла, но при росте нагрузки и нескольких серверах это не масштабируется. Следующий шаг — БД и миграции.
2. **Нет аутентификации и аккаунтов.** Заказ «принадлежит» session браузера; после её потери страница подтверждения недоступна.
3. **CSRF-защита только у формы заказа.** Формы корзины (`/cart/add`, `update`, `remove`, `clear`) токена не имеют: последствия ограничены корзиной пользователя, но в production токен нужен для всех POST.
4. **Нет HTTPS.** Cookie без флага `Secure`, нет HSTS; в production приложение работает только за HTTPS.
5. **Нет ограничения частоты запросов и защиты от перебора**, нет капчи.
6. **Личные данные хранятся открытым текстом** (`storage/orders.json`: имя, email, телефон, адрес), без политики хранения и удаления.
7. **Нет оплаты, писем, статусов заказа, учёта остатков при заказе** (остаток проверяется в корзине, но не списывается).
8. **Нет логирования и мониторинга.** Непредвиденные ошибки пишутся только в `error_log` PHP.
9. **Свой маленький Router и автозагрузчик** вместо проверенных библиотек; нет middleware, шаблонизатора и DI-контейнера.
10. **Встроенный сервер PHP** (`php -S`) предназначен только для разработки.
11. **Тесты — самописные скрипты**, без PHPUnit и измерения покрытия; проверок интерфейса в браузере нет.

## Структура

```
public/index.php        единая точка входа (HTML здесь нет)
public/css, public/img  стили и логотип (shop-logo.svg из dataset)
src/Application.php     сборка зависимостей и обработка любых исходов запроса
src/autoload.php        автозагрузка классов Shop\* (spl_autoload_register)
src/Core/               Request, Response, View, Router, Session, Csrf, ErrorPages, JsonFile, DataException, helpers
src/Controller/         HomeController, CatalogController, CartController, CheckoutController, ErrorController
src/Model/              ShopPage, Product, Category, CartLine, DeliveryMethod, CheckoutData (DTO), Order, OrderItem
src/Repository/         ProductRepository, CategoryRepository, DeliveryRepository, OrderRepository
src/Service/            CartService (корзина в session), CheckoutService (заказ), исключения
src/Validation/         OrderValidator (проверка формы заказа)
src/Support/            Money (цена), Input (разбор чисел из запроса)
config/routes.php       маршруты сверх dataset (/catalog/{id}, корзина, заказ)
views/                  layout.php и представления страниц, partials/, errors/
data/                   dataset: routes.csv, pages.json, products.json, categories.json, catalog_cases.csv
data/pr09/              dataset ПР 9: cart_scenarios.json, products.json
data/                   + delivery_methods.json, orders_seed.json (ПР 10)
data/pr10/              order_cases.json (сценарии проверки ПР 10)
data/pr11/              architecture_checklist.csv, route_tests.csv, security_cases.json (ПР 11)
storage/                session-файлы и orders.json (создаются при работе, в Git не попадают)
tests/                  автопроверки (см. «Запуск»)
docs/                   результаты работ, скриншоты
```

## Как dataset используется в проекте

| Файл | Кто использует |
|------|----------------|
| `routes.csv`, `pages.json` | `Router`, `ShopPage` (главная, «О магазине», `/missing`) |
| `products.json`, `categories.json`, `catalog_cases.csv` | `ProductRepository`, `CategoryRepository`; тест каталога |
| `pr09/cart_scenarios.json`, `pr09/products.json` | `tests/cart_scenarios.php` |
| `delivery_methods.json`, `orders_seed.json` | `DeliveryRepository` (форма и проверка), `OrderRepository` (начальные данные) |
| `pr10/order_cases.json` | `tests/checkout_cases.php` |
| `pr11/route_tests.csv` | `tests/route_tests.php` |
| `pr11/security_cases.json` | `tests/security_cases.php` |
| `pr11/architecture_checklist.csv` | `tests/architecture_check.php` |

## Что показать при защите

1. Запуск с нуля по этому README: `git clone` → `php -S localhost:8000 -t public`.
2. Файл dataset в работе: `data/delivery_methods.json` → радиокнопки на `/checkout`.
3. Маршрут данных: `GET /catalog?category=1&sort=price` (схема выше).
4. Ошибочный сценарий: форма заказа без CSRF-токена (403) или с повреждённым `storage/orders.json` (500 с сохранением корзины).
5. История Git: `git log --oneline --decorate` и теги `kr3-pr07 … kr3-v1.0`.
