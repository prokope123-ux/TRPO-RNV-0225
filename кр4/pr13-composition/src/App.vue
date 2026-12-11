<script setup>
import { onMounted, ref } from 'vue'
import { useItems } from './composables/useItems.js'
import edgeCases from './data/edge_cases.json'
import FilterPanel from './components/FilterPanel.vue'
import ItemList from './components/ItemList.vue'
const { items, filter, query, loading, error, visibleItems, activeCount, loadItems, createItem, toggleItem, removeItem } = useItems()
const newTitle = ref('')
const formError = ref('')
const scenario = ref('dataset')
function add() { if (!createItem(newTitle.value)) { formError.value = 'Название обязательно'; return }
  newTitle.value = ''; formError.value = ''; scenario.value = 'dataset'; filter.value = 'all' }
function runScenario(value) { scenario.value = value; const edge = edgeCases.find(x => x.case === value)
  if (edge) loadItems(edge.items); else loadItems() }
onMounted(() => loadItems())
</script>
<template>
  <header class="topbar"><strong>ТРПО / Задачи</strong><span>Практическая №13 · Composition API</span></header>
  <main class="wrap"><section class="hero"><span class="kicker">Рефакторинг Vue</span><h1>Панель активности</h1>
    <p class="muted">Composition API, script setup, useItems и воспроизводимые граничные случаи.</p></section>
    <section class="stats"><div class="stat">Всего элементов<b>{{ items.length }}</b><small>из dataset №13</small></div>
      <div class="stat">Активных<b>{{ activeCount }}</b><small>вычисляемое значение</small></div>
      <div class="stat">По фильтру<b>{{ visibleItems.length }}</b><small>computed</small></div></section>
    <section class="panel"><h2>Новый элемент</h2><form class="row" @submit.prevent="add">
      <div class="field"><label for="name">Название *</label><input id="name" v-model="newTitle" placeholder="Новый элемент" @input="formError = ''" />
        <span v-if="formError" class="validation" role="alert">{{ formError }}</span></div><button class="btn">Создать</button></form></section>
    <section class="panel"><div class="toolbar"><h2>Элементы</h2><span class="caption">src/data/items.json</span></div>
      <div class="row"><FilterPanel v-model="filter" /><div class="field"><label for="search">Поиск</label><input id="search" v-model="query" placeholder="По названию…" /></div>
      <div class="field"><label for="scenario">Тестовый набор</label><select id="scenario" :value="scenario" @change="runScenario($event.target.value)">
        <option value="dataset">Основной dataset</option><option v-for="edge in edgeCases" :key="edge.case" :value="edge.case">{{ edge.case }}</option>
      </select></div></div><div style="margin-top:20px">
      <p v-if="loading" class="notice">Загрузка…</p><p v-else-if="error" class="notice error" role="alert">{{ error }}</p>
      <p v-else-if="!visibleItems.length" class="notice">Элементы отсутствуют</p>
      <ItemList v-else :items="visibleItems" @toggle="toggleItem" @remove="removeItem" /></div>
    </section></main>
</template>
