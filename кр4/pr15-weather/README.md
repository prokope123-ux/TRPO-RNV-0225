# Практическая работа №15 — погодный менеджер Vue + Open-Meteo

Vue 3, Composition API, Vite. Для города из **реального** `dataset/cities.csv` получаем текущую погоду и ежедневный прогноз через Open-Meteo Forecast API. Файлы `api_fields.json`, `weather_codes.json`, `mock_forecast.json` импортируются кодом, не лежат без использования.

## Запуск

Требуется Node.js 20.19+ / 22.12+ и npm.

```bash
npm install
npm run dev
npm run test
npm run build
```

Ссылка для браузера выводится Vite (`http://localhost:5173`). Для онлайн-режима нужен интернет; API-ключ не нужен. Выберите «mock_forecast.json (офлайн)» для демонстрации без интернета.

## Структура и поток данных

1. `src/App.vue`: `cities.csv?raw` → `parseCities` → список городов и координаты.
2. `CitySelector` передаёт `name` через `update:modelValue`; App вычисляет выбранную запись.
3. `useWeather` формирует `URL` и `searchParams` через `buildWeatherUrl`; проверяет `response.ok`, преобразует JSON через `normalizeForecast`.
4. `CurrentWeather` и `ForecastList` получают подготовленные данные через props. `weather_codes.json` переводит код в подпись, иконку выбирает `weatherIcon`.
5. Есть `loading`, `error`, `empty`, `success`, повторный запрос, время последнего успешного обновления и offline-режим. Смена города отменяет предыдущий запрос через `AbortController`.

Пример URL без секретов:

```text
https://api.open-meteo.com/v1/forecast?latitude=55.7558&longitude=37.6176&current=temperature_2m%2Cweather_code%2Cwind_speed_10m&daily=weather_code%2Ctemperature_2m_max%2Ctemperature_2m_min&timezone=Europe%2FMoscow&forecast_days=3
```

Используются `current.temperature_2m`, `current.weather_code`, `current.wind_speed_10m`, `daily.time`, `daily.weather_code`, `daily.temperature_2m_max`, `daily.temperature_2m_min`. Валидация запрещает отсутствие и несогласованную длину массивов.

## Ошибки и тесты

- Нет города: UI просит выбрать город, `buildWeatherUrl(null)` не допускает запрос.
- Нет сети / HTTP ошибка: понятное уведомление и кнопка «Повторить».
- Некорректная структура JSON: переход в `error`, без аварийного падения шаблона.
- При задержке показывается loading и блокируется повторное нажатие. Для офлайн-режима используется исходный mock (даты внутри mock фиксированы и не означают реальный прогноз на сегодня).
- `npm run test` запускает 4 автоматических теста CSV, URL, mock и валидации; `npm run build` проверяет production.

Для защиты откройте Network и покажите фактический запрос и поля ответа; для гарантированного показа без сети включите offline demo.

## Ответственность модулей

| Модуль | Назначение |
|---|---|
| App.vue | выбор города и источника, переключение состояний |
| CitySelector | выбор имени города через v-model |
| useWeather | запрос, отмена, обработка ошибок, время обновления |
| parseCities | преобразование CSV в записи с координатами |
| buildWeatherUrl | формирование URL из параметров dataset |
| normalizeForecast | проверка ответа и преобразование массивов в записи по дням |
| CurrentWeather | текущая температура, ветер, код погоды |
| ForecastList | ежедневные минимумы и максимумы |

```mermaid
sequenceDiagram
 participant A as App
 participant W as useWeather
 participant API as Open-Meteo
 A->>W: load(city, offline)
 alt Online
 W->>API: GET forecast
 API-->>W: HTTP JSON
 else Offline
 W->>W: mock_forecast.json
 end
 W->>W: normalizeForecast
 W-->>A: weather / error
```

## Контракт данных

| Поле API | Поле модели |
|---|---|
| current.temperature_2m | current.temperature |
| current.wind_speed_10m | current.wind |
| current.weather_code | current.code |
| daily.time | days[].date |
| daily.temperature_2m_max | days[].high |
| daily.temperature_2m_min | days[].low |
| daily.weather_code | days[].code |

## Управление запросами

Флаг loading блокирует повторный запуск. AbortController отменяет запрос при смене параметров и размонтировании; requestId не позволяет устаревшему ответу заменить актуальное состояние. Проверяются HTTP-статус, числовые поля и согласованность массивов. В offline-режиме используется один фиксированный набор, не зависящий от выбранного города.

| Тест | Проверка |
|---|---|
| CSV | шесть городов, первая запись Москва |
| URL | хост, широта Москвы, daily-поля |
| Mock | три дня и расшифровка кода 61 |
| Некорректный ответ | исключение в normalizeForecast |

[Отчёт](../docs/pr15.md) · [Требования](docs/requirements.md)

## Дополнительная проверка контракта API

Файл tests/validation.test.js проверяет отсутствие города, несовпадение длин массивов, null вместо температуры, неизвестный код и некорректные координаты. Всего предусмотрено девять модульных тестов.
