import { describe, expect, it } from 'vitest'
import mock from '../src/data/mock_forecast.json'
import { buildWeatherUrl, normalizeForecast, parseCities, weatherLabel } from '../src/lib/weather.js'

describe('граничные случаи погодных данных', () => {
  it('не формирует запрос без города', () => {
    expect(() => buildWeatherUrl(null)).toThrow('Город не выбран')
  })
  it('отклоняет несовпадающие длины массивов', () => {
    const payload = structuredClone(mock)
    payload.daily.weather_code.pop()
    expect(() => normalizeForecast(payload)).toThrow('несовпадающие длины')
  })
  it('отклоняет нечисловую температуру', () => {
    const payload = structuredClone(mock)
    payload.current.temperature_2m = null
    expect(() => normalizeForecast(payload)).toThrow()
  })
  it('обрабатывает неизвестный код', () => {
    expect(weatherLabel(999)).toBe('Код погоды 999')
  })
  it('отбрасывает строку с неверными координатами', () => {
    expect(parseCities('name;latitude;longitude;timezone\nTest;bad;37;UTC')).toEqual([])
  })
})
