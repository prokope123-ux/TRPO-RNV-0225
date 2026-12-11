# Практическая работа №13 — миграция на Composition API

Версия логики каталога из работы №12, переписанная на `script setup` и `useItems()`. В работе №13 **другая схема dataset** (`active: boolean` вместо `status`, `priority`), поэтому пользовательский интерфейс отображает активность, сохраняя функциональность поиска, фильтра, добавления и событий.

## Запуск

Node.js 20.19+ / 22.12+ и npm. `npm install && npm run dev`, production: `npm run build`. Откройте URL из Vite.

## Карта миграции из dataset/migration_map.csv

| Options API (№12) | Composition API (№13) | Реализация |
|---|---|---|
| `data()` | `ref()` | `useItems.js`: `items`, `filter`, `loading`, `error` |
| `computed` (объект) | `computed()` | `visibleItems`, `activeCount` |
| `methods` | функции | `createItem`, `removeItem`, `toggleItem` |
| `mounted` | `onMounted` | `App.vue`: `onMounted(() => loadItems())` |
| `props` | `defineProps` | `ItemCard.vue`, `ItemList.vue` |
| `emits` | `defineEmits` | карточки и панель фильтров |

`useItems` не зависит от HTML: возвращает refs, computed и операции. В JS для refs нужна `.value`, в шаблоне Vue разворачивает их автоматически. Источник загружается импортом JSON при инициализации; загрузка без сетевого запроса воспроизводима.

## Edge cases

- Выберите `empty_list` из списка сценариев: корректное пустое состояние.
- Выберите `missing_optional`: запись без `active` превращается в `active: false`, приложение не падает.
- Создайте элемент с пустым названием: текст ошибки рядом с полем.
- Поменяйте активность карточки и убедитесь, что фильтр и счётчик обновились.

Для защиты сравните с №12: та же цепочка пользовательских действий и однонаправленный поток `props → emit → App/composable`. Исходные данные задания находятся в `dataset/`, реально используемые их копии — в `src/data/`.
