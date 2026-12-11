<script>
import sourceItems from './data/items.json'
import sourceFilters from './data/filters.json'
import uiStates from './data/ui_states.json'
import FilterPanel from './components/FilterPanel.vue'
import ItemList from './components/ItemList.vue'
export default {
  name: 'App', components: { FilterPanel, ItemList },
  data() { return {
    items: [], filters: sourceFilters, filter: 'all', query: '', newTitle: '', formError: '',
    loading: true, error: '', testState: 'success', stateOptions: uiStates
  } },
  computed: {
    visibleItems() { const q = this.query.trim().toLocaleLowerCase('ru'); return this.items.filter(item =>
      (this.filter === 'all' || item.status === this.filter) && item.title.toLocaleLowerCase('ru').includes(q)) },
    doneCount() { return this.items.filter(item => item.status === 'done').length },
    isLoading() { return this.loading || this.testState === 'loading' },
    displayError() { return this.testState === 'error' ? this.stateOptions.find(s => s.state === 'error')?.message || 'Ошибка' : this.error },
    displayedItems() { return this.testState === 'empty' ? [] : this.visibleItems }
  },
  mounted() { this.loadItems() },
  methods: {
    loadItems() { try { this.loading = true; if (!Array.isArray(sourceItems)) throw Error('Неверный формат данных');
      this.items = sourceItems.map(x => ({ id: x.id, title: x.title, status: x.status, priority: x.priority })); this.error = ''
    } catch (e) { this.error = e.message } finally { this.loading = false } },
    addItem() { const title = this.newTitle.trim(); if (!title) { this.formError = 'Укажите название задачи'; return }
      this.items.push({ id: Math.max(0, ...this.items.map(x => Number(x.id) || 0)) + 1, title, status: 'new', priority: 2 });
      this.newTitle = ''; this.formError = ''; this.filter = 'all'; this.testState = 'success' },
    removeItem(id) { this.items = this.items.filter(item => item.id !== id) },
    advanceItem(id) { const item = this.items.find(x => x.id === id); if (!item) return;
      const chain = ['new', 'doing', 'done']; item.status = chain[(chain.indexOf(item.status) + 1) % chain.length] }
  }
}
</script>
<template>
  <header class="topbar"><strong>ТРПО / Задачи</strong><span>Практическая №12 · Vue Options API</span></header>
  <main class="wrap">
    <section class="hero"><span class="kicker">Управление задачами</span><h1>Панель задач проекта</h1>
      <p class="muted">Реактивный каталог: фильтры, жизненный цикл, props, emits и валидация на Vue 3.</p></section>
    <section class="stats" aria-label="Статистика"><div class="stat">Всего задач<b>{{ items.length }}</b><small>из items.json</small></div>
      <div class="stat">Завершено<b>{{ doneCount }}</b><small>статус «Готово»</small></div>
      <div class="stat">По фильтру<b>{{ displayedItems.length }}</b><small>вычисляется через computed</small></div></section>
    <section class="panel"><h2>Создать задачу</h2><form class="row" @submit.prevent="addItem">
      <div class="field"><label for="task-title">Название задачи *</label><input id="task-title" v-model="newTitle" placeholder="Например, подготовить макет" :aria-invalid="!!formError" @input="formError = ''" />
        <span v-if="formError" class="validation" role="alert">{{ formError }}</span></div><button class="btn">Добавить</button></form></section>
    <section class="panel"><div class="toolbar"><h2>Каталог задач</h2><span class="caption">Источник: dataset/items.json</span></div>
      <div class="row"><FilterPanel v-model="filter" :filters="filters" /><div class="field"><label for="search">Поиск по названию</label><input id="search" v-model="query" placeholder="Поиск…" /></div></div>
      <div class="row" style="margin:20px 0"><div class="field"><label for="scenario">Демо состояния (ui_states.json)</label>
        <select id="scenario" v-model="testState"><option v-for="option in stateOptions" :key="option.state" :value="option.state">{{ option.state }}</option></select></div></div>
      <p v-if="isLoading" class="notice" role="status">Загрузка задач…</p>
      <p v-else-if="displayError" class="notice error" role="alert">Ошибка: {{ displayError }}</p>
      <p v-else-if="!displayedItems.length" class="notice">По выбранным условиям задач нет.</p>
      <ItemList v-else :items="displayedItems" :filters="filters" @remove="removeItem" @select="advanceItem" />
    </section>
  </main>
</template>
