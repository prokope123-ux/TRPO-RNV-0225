# КР №3 — PHP MVC интернет-магазин (практические работы 7–11)

Дисциплина «Технологии разработки программного обеспечения», 3 семестр, 2026–2027 гг.
Преподаватель: Макиевский С. Е.

Один учебный интернет-магазин на PHP без фреймворка, который последовательно развивается от каркаса (ПР 7) до проверенной архитектуры (ПР 11).
История Git показывает каждый шаг, а теги отмечают границы работ.

## Состояние проекта

| ПР | Тема | Документ с результатами | Тег |
|----|------|-------------------------|-----|
| 7 | Каркас приложения, маршрутизация и контроллеры | [docs/pr07.md](docs/pr07.md) | `kr3-pr07` |
| 8 | Модели каталога, Repository, фильтр и сортировка | [docs/pr08.md](docs/pr08.md) | `kr3-pr08-done` |
| 9 | Корзина: session, CartService, POST + redirect, flash | [docs/pr09.md](docs/pr09.md) | `kr3-pr09-done` |
| 10 | Оформление заказа: форма, валидация, CSRF, сохранение заказа | [docs/pr10.md](docs/pr10.md) | `kr3-pr10-done` |

## Технологии

PHP 8.1+ (разработано на 8.3), HTML5, CSS3, встроенный веб-сервер PHP. Composer и npm не нужны.

## Запуск

```bash
git clone https://github.com/prokope123-ux/TRPO-RNV-0225.git
cd TRPO-RNV-0225/kr3-php-mvc-shop
php -S localhost:8000 -t public
```

Откройте <http://localhost:8000>.

Автопроверка (сама запускает встроенный сервер на свободном порту):

```bash
php tests/catalog_cases.php     # ПР 8: каталог
php tests/cart_scenarios.php    # ПР 9: корзина
php tests/checkout_cases.php    # ПР 10: оформление заказа
```

## Структура

```
public/index.php        единая точка входа (HTML здесь нет)
public/css, public/img  стили и логотип (shop-logo.svg из dataset)
src/autoload.php        автозагрузка классов Shop\* (spl_autoload_register)
src/Core/               Request, Response, View, Router, Session, Csrf, JsonFile, DataException, helpers
src/Controller/         HomeController, CatalogController, CartController, CheckoutController, ErrorController
src/Model/              ShopPage, Product, Category, CartLine, DeliveryMethod, CheckoutData (DTO), Order, OrderItem
src/Repository/         ProductRepository, CategoryRepository, DeliveryRepository, OrderRepository
src/Service/            CartService (корзина в session), CheckoutService (заказ), исключения
src/Validation/         OrderValidator (проверка формы заказа)
src/Support/            Money (форматирование цены)
config/routes.php       маршруты сверх dataset (/catalog/{id})
views/                  layout.php и представления страниц
data/                   файлы dataset: routes.csv, pages.json, products.json, categories.json, catalog_cases.csv
data/pr09/              dataset ПР 9: cart_scenarios.json, products.json
data/                   + delivery_methods.json, orders_seed.json (ПР 10)
data/pr10/              order_cases.json (сценарии проверки ПР 10)
storage/                session-файлы и orders.json (создаются при работе, в Git не попадают)
tests/                  автопроверки: php tests/catalog_cases.php
docs/                   результаты работ, чек-листы, скриншоты
```
