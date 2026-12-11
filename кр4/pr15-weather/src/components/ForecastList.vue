<script setup>
import { weatherIcon, weatherLabel } from '../lib/weather.js'
defineProps({ days: { type: Array, required: true } })
</script>
<template><section class="panel"><h2>Прогноз на 3 дня</h2><div v-if="!days.length" class="notice">Прогноз отсутствует</div>
  <div v-else class="list"><article v-for="day in days" :key="day.date" class="item"><span class="caption">{{ day.date }}</span>
    <div style="font-size:30px" role="img" :aria-label="weatherLabel(day.code)">{{ weatherIcon(day.code) }}</div>
    <h3>{{ day.high.toFixed(0) }}° / {{ day.low.toFixed(0) }}°C</h3>
    <span class="muted">{{ weatherLabel(day.code) }}</span></article></div></section></template>
