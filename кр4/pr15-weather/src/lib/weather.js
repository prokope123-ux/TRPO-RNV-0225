import codes from '../data/weather_codes.json'
import fields from '../data/api_fields.json'
export function parseCities(csv) {
  const lines = csv.replace(/^\uFEFF/, '').trim().split(/\r?\n/)
  const headers = lines.shift().split(';')
  return lines.map(line => { const columns = line.split(';'); const item = Object.fromEntries(headers.map((h, i) => [h, columns[i]]))
    return { name: item.name, latitude: Number(item.latitude), longitude: Number(item.longitude), timezone: item.timezone } })
    .filter(x => x.name && Number.isFinite(x.latitude) && Number.isFinite(x.longitude) && x.timezone)
}
export function weatherLabel(code) { return codes[String(code)] || `Код погоды ${code}` }
export function weatherIcon(code) { if (code === 0 || code === 1) return '☀️'; if (code === 2 || code === 3) return '☁️'; if (code >= 51 && code <= 82) return '🌧️'; if (code >= 71 && code <= 77) return '❄️'; return '🌤️' }
export function buildWeatherUrl(city) {
  if (!city || !Number.isFinite(city.latitude) || !Number.isFinite(city.longitude)) throw new Error('Город не выбран')
  const url = new URL('https://api.open-meteo.com/v1/forecast')
  url.searchParams.set('latitude', String(city.latitude)); url.searchParams.set('longitude', String(city.longitude))
  url.searchParams.set('current', fields.current.join(',')); url.searchParams.set('daily', fields.daily.join(','))
  url.searchParams.set('timezone', city.timezone); url.searchParams.set('forecast_days', '3')
  return url
}
export function normalizeForecast(payload) {
  const current = payload?.current, daily = payload?.daily
  if (!current || !daily || !Number.isFinite(current.temperature_2m) || !Number.isFinite(current.wind_speed_10m) || !Number.isFinite(current.weather_code))
    throw new Error('Некорректный ответ: отсутствуют значения текущей погоды')
  if (!Array.isArray(daily.time) || !Array.isArray(daily.weather_code) || !Array.isArray(daily.temperature_2m_max) || !Array.isArray(daily.temperature_2m_min))
    throw new Error('Некорректный ответ: отсутствует прогноз по дням')
  const count = daily.time.length
  if (!count || [daily.weather_code, daily.temperature_2m_max, daily.temperature_2m_min].some(x => x.length !== count))
    throw new Error('Некорректный ответ: несовпадающие длины массивов')
  if (!daily.temperature_2m_max.every(Number.isFinite) || !daily.temperature_2m_min.every(Number.isFinite) || !daily.weather_code.every(Number.isFinite))
    throw new Error('Некорректный ответ: повреждённые значения прогноза')
  return {
    current: { temperature: current.temperature_2m, wind: current.wind_speed_10m, code: current.weather_code },
    days: daily.time.map((date, index) => ({ date, high: daily.temperature_2m_max[index], low: daily.temperature_2m_min[index], code: daily.weather_code[index] }))
  }
}
