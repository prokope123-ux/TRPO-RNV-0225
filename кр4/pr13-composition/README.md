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

## Разделение состояния и представления

| Модуль | Ответственность |
|---|---|
| App.vue | форма, выбор сценария, подключение composable |
| useItems.js | refs, вычисляемые значения, операции с массивом |
| normalizeItem | нормализация заголовка, id и активности |
| FilterPanel | управление фильтром через v-model |
| ItemList / ItemCard | отображение и передача событий toggle/remove |

```mermaid
flowchart LR
 D[items.json / edge_cases.json] --> U[useItems]
 U --> R[refs]
 R --> C[computed]
 C --> A[App]
 A -->|props| L[ItemList / ItemCard]
 L -->|emit id| A
 A -->|toggle / remove| U
```

## Сопоставление поведения

| Операция | ПР12 | ПР13 |
|---|---|---|
| Загрузка | mounted | onMounted |
| Поиск | computed по title | computed по title |
| Фильтр | статус задачи | булева активность |
| Добавление | addItem | createItem |
| Изменение | advanceItem | toggleItem |
| Удаление | removeItem | removeItem |

ПР13 использует собственный набор данных, поэтому статус из трёх значений заменён булевой активностью. Это не буквальная миграция модели ПР12. В composable входной массив проверяется, пустой заголовок заменяется на «Без названия», отсутствующая активность становится false. При ошибке загрузки список очищается.

## Проверка граничных случаев

| Вход | Ожидаемое поведение |
|---|---|
| [] | сообщение об отсутствии элементов |
| запись без active | неактивная карточка |
| пустой title при создании | отказ и сообщение формы |
| изменение активности | обновление computed и списка |
| возврат к основному dataset | повторная загрузка исходных записей |

[Отчёт](../docs/pr13.md) · [Граничные случаи](docs/edge-cases.md)

## Пример миграции вычисляемого значения

```js
// Options API
computed: { doneCount() { return this.items.filter(x => x.status === 'done').length } }
// Composition API (модель ПР13)
const activeCount = computed(() => items.value.filter(x => x.active).length)
```

В первом случае состояние доступно через this, во втором — через ref.value. Предметная модель отличается согласно dataset.
