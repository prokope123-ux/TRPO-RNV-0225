<script setup>
import { ref, onMounted } from 'vue'
import { useItems } from './composables/useItems.js'
import { makeDataset, filterItems, normalizeItems } from './lib/catalog.js'
import broken from './data/broken_items.json'
import performanceCases from './data/performance_cases.json'
import bugCases from './data/bug_cases.json'
import ItemList from './components/ItemList.vue'
const { items, query, filter, error, loading, visibleItems, activeCount, load, toggle, remove } = useItems()
const measurement = ref(null)
const activeScenario = ref('broken')
function scenario(value) { activeScenario.value = value; query.value = ''; filter.value = 'all'
  if (value === 'empty') load([])
  else if (value === 'large') load(makeDataset(performanceCases.find(x => x.case === 'filter_1000')?.items ?? 1000, normalizeItems(broken)))
  else load(broken) }
function measure() {
  const data = makeDataset(performanceCases.find(x => x.case === 'filter_1000')?.items ?? 1000, normalizeItems(broken))
  const switches = performanceCases.find(x => x.case === 'rapid_filter_switch')?.switches ?? 50
  const before = performance.now()
  for (let i = 0; i < switches; i++) filterItems(data, i % 2 ? 'Элемент' : '#1', i % 2 ? 'active' : 'all')
  const elapsed = performance.now() - before
  measurement.value = { items: data.length, switches, elapsed: elapsed.toFixed(2) }
}
onMounted(() => load())
</script>
<template><header class="topbar"><strong>ТРПО / Качество</strong><span>Практическая №14 · Оптимизация</span></header>
  <main class="wrap"><section class="hero"><span class="kicker">Контроль качества</span><h1>Аудит каталога элементов</h1>
    <p class="muted">Обработка некорректных записей, стабильные ключи, вычисляемая фильтрация и тесты.</p></section>
    <section class="stats"><div class="stat">Элементов<b>{{ items.length }}</b><small>после нормализации</small></div>
      <div class="stat">Активных<b>{{ activeCount }}</b><small>по dataset</small></div>
      <div class="stat">Выведено<b>{{ visibleItems.length }}</b><small>из computed</small></div></section>
    <section class="panel"><div class="toolbar"><h2>Проверка B01–B04</h2><span class="caption">Источник: bug_cases.json</span></div>
      <div class="chips" style="margin-bottom:20px"><span v-for="bug in bugCases" :key="bug.id" class="badge" :title="bug.description">{{ bug.id }} · исправлен</span></div>
      <div class="row"><div class="field"><label for="scenario">Набор записей</label><select id="scenario" :value="activeScenario" @change="scenario($event.target.value)">
        <option value="broken">broken_items.json</option><option value="large">1000 записей</option><option value="empty">Пустой список</option></select></div>
        <div class="field"><label for="search">Поиск</label><input id="search" v-model="query" placeholder="Заголовок…" /></div>
        <div class="field"><label for="filter">Статус</label><select id="filter" v-model="filter"><option value="all">Все</option><option value="active">Активные</option><option value="inactive">Неактивные</option></select></div></div>
      <div style="margin-top:20px"><p v-if="loading" class="notice">Загрузка…</p><p v-else-if="error" class="notice error" role="alert">{{ error }}</p>
        <p v-else-if="!visibleItems.length" class="notice">Нет подходящих записей</p>
        <ItemList v-else :items="visibleItems" @toggle="toggle" @remove="remove" /></div></section>
    <section class="panel"><div class="toolbar"><h2>Измерение производительности</h2><button class="btn" type="button" @click="measure">Запустить</button></div>
      <p class="muted">По performance_cases.json: фильтрация 1000 элементов при 50 переключениях. Повторите замер в DevTools для сравнения окружений.</p>
      <p v-if="measurement" class="notice" role="status">{{ measurement.items }} элементов × {{ measurement.switches }} фильтров: {{ measurement.elapsed }} мс (в текущем браузере).</p></section>
  </main></template>
