import { ref, onBeforeUnmount } from 'vue'
import mock from '../data/mock_forecast.json'
import { buildWeatherUrl, normalizeForecast } from '../lib/weather.js'
export function useWeather() {
  const weather = ref(null), loading = ref(false), error = ref(''), updatedAt = ref('')
  let controller = null
  let requestId = 0
  async function load(city, offline = false) {
    if (!city) { error.value = 'Сначала выберите город'; weather.value = null; return }
    if (loading.value) return // защита от повторного запуска того же действия
    loading.value = true; error.value = ''; weather.value = null
    const id = ++requestId
    controller = new AbortController()
    try {
      let payload
      if (offline) { payload = mock }
      else {
        const response = await fetch(buildWeatherUrl(city), { signal: controller.signal })
        if (!response.ok) throw new Error(`Сервис погоды вернул HTTP ${response.status}`)
        payload = await response.json()
      }
      const normalized = normalizeForecast(payload)
      if (id === requestId) { weather.value = normalized; updatedAt.value = new Date().toLocaleString('ru-RU') }
    } catch (e) {
      if (id === requestId && e.name !== 'AbortError') error.value = e instanceof TypeError ? 'Сетевая ошибка: проверьте подключение' : e.message
    } finally { if (id === requestId) loading.value = false }
  }
  function cancel() { requestId++; if (controller) controller.abort(); loading.value = false }
  onBeforeUnmount(cancel)
  return { weather, loading, error, updatedAt, load, cancel }
}
