<script setup>
import { weatherIcon, weatherLabel } from '../lib/weather.js'
defineProps({ weather: { type: Object, required: true }, cityName: { type: String, required: true } })
</script>
<template><section class="panel"><h2>Сейчас · {{ cityName }}</h2><div class="row" style="align-items:center;gap:26px">
  <div style="font-size:52px" role="img" :aria-label="weatherLabel(weather.code)">{{ weatherIcon(weather.code) }}</div>
  <div><div style="font-size:48px;font-weight:800">{{ weather.temperature.toFixed(1) }}°C</div>
    <p class="muted">{{ weatherLabel(weather.code) }} · ветер {{ weather.wind.toFixed(1) }} км/ч</p></div></div></section></template>
