<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import citiesCsv from './data/cities.csv?raw'
import CitySelector from './components/CitySelector.vue'
import CurrentWeather from './components/CurrentWeather.vue'
import ForecastList from './components/ForecastList.vue'
import { parseCities } from './lib/weather.js'
import { useWeather } from './composables/useWeather.js'
const cities = parseCities(citiesCsv)
const cityName = ref('')
const offline = ref(false)
const { weather, loading, error, updatedAt, load, cancel } = useWeather()
const selectedCity = computed(() => cities.find(c => c.name === cityName.value) ?? null)
function reload() { load(selectedCity.value, offline.value) }
watch([cityName, offline], () => { cancel(); if (selectedCity.value) reload() })
onMounted(() => { cityName.value = cities[0]?.name ?? '' })
</script>
<template><header class="topbar"><strong>ТРПО / Погода</strong><span>Практическая №15 · Open-Meteo</span></header>
  <main class="wrap"><section class="hero"><span class="kicker">Погодный менеджер</span><h1>Погода в городах России</h1>
    <p class="muted">Текущая погода и прогноз на три дня. Координаты — из CSV, параметры — из api_fields.json.</p></section>
    <section class="panel"><div class="toolbar"><h2>Параметры запроса</h2><span class="badge">{{ offline ? 'OFFLINE DEMO' : 'LIVE API' }}</span></div>
      <div class="row"><CitySelector v-model="cityName" :cities="cities" :disabled="loading" />
        <div class="field"><label for="mode">Источник данных</label><select id="mode" v-model="offline" :disabled="loading">
          <option :value="false">Open-Meteo (онлайн)</option><option :value="true">mock_forecast.json (офлайн)</option></select></div>
        <button class="btn" type="button" :disabled="loading || !selectedCity" @click="reload">{{ loading ? 'Загрузка…' : 'Обновить' }}</button></div>
      <p v-if="updatedAt" class="caption" style="margin-bottom:0">Последнее успешное обновление: {{ updatedAt }}</p></section>
    <p v-if="loading" class="notice" role="status">Запрашиваем прогноз…</p>
    <p v-else-if="error" class="notice error" role="alert">{{ error }} <button class="btn ghost" style="margin-left:10px" type="button" @click="reload">Повторить</button></p>
    <p v-else-if="!selectedCity" class="notice">Выберите город для просмотра погоды.</p>
    <template v-else-if="weather"><CurrentWeather :weather="weather.current" :city-name="cityName" /><ForecastList :days="weather.days" /></template>
    <p v-else class="notice">Данные прогноза отсутствуют.</p>
  </main></template>
