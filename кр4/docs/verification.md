# Комплексная проверка КР4

Из каталога кр4:

```bash
node --test tests/architecture_check.mjs tests/hygiene.mjs
node tests/run_all.mjs --install
```

Первая команда не требует npm-зависимостей; вторая устанавливает зависимости, проверяет сборки, модульные тесты и линтер. Код возврата 1 означает наличие ошибок.

| Требование | Реализация | Проверка |
|---|---|---|
| ПР12 Options API | App.vue | architecture_check |
| ПР12–14 стабильные ключи | ItemList.vue | architecture_check |
| ПР13 script setup | App.vue, useItems | architecture_check |
| ПР14 нормализация и фильтрация | catalog.js | Vitest |
| ПР14 производительность | scripts/benchmark.js | микробенчмарк |
| ПР15 HTTP и отмена | useWeather.js | architecture_check |
| ПР15 контракт ответа | weather.js | Vitest |
| Сохранность dataset | src/data | architecture_check |
| Сборка | vite.config.js | npm run build |
| Чистота Git | .gitignore | hygiene |

Статические проверки проверяют конкретные признаки в исходниках и не заменяют браузерное тестирование. Проверка секретов ограничена типовыми форматами. Фактические результаты выполнения не зафиксированы.
