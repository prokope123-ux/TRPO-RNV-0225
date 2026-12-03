# КР №3 — PHP MVC интернет-магазин (практические работы 7–11)

Дисциплина «Технологии разработки программного обеспечения», 3 семестр, 2026–2027 гг.
Преподаватель: Макиевский С. Е.

Один учебный интернет-магазин на PHP без фреймворка, который последовательно развивается от каркаса (ПР 7) до проверенной архитектуры (ПР 11).
История Git показывает каждый шаг, а теги отмечают границы работ.

## Состояние проекта

| ПР | Тема | Документ с результатами | Тег |
|----|------|-------------------------|-----|
| 7 | Каркас приложения, маршрутизация и контроллеры | [docs/pr07.md](docs/pr07.md) | `kr3-pr07` |

## Технологии

PHP 8.1+ (разработано на 8.3), HTML5, CSS3, встроенный веб-сервер PHP. Composer и npm не нужны.

## Запуск

```bash
git clone https://github.com/prokope123-ux/TRPO-RNV-0225.git
cd TRPO-RNV-0225/kr3-php-mvc-shop
php -S localhost:8000 -t public
```

Откройте <http://localhost:8000>.

## Структура

```
public/index.php        единая точка входа (HTML здесь нет)
public/css, public/img  стили и логотип (shop-logo.svg из dataset)
src/Core/               Request, Response, View, Router, helpers
src/Controller/         HomeController, CatalogController, ErrorController
src/Model/              ShopPage (pages.json)
views/                  layout.php и представления страниц
data/                   файлы dataset: routes.csv, pages.json
docs/                   результаты работ, чек-листы, скриншоты
```
