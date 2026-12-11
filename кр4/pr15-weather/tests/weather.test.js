import { describe, it, expect } from 'vitest'
import citiesText from '../src/data/cities.csv?raw'
import mock from '../src/data/mock_forecast.json'
import { parseCities, buildWeatherUrl, normalizeForecast, weatherLabel } from '../src/lib/weather.js'
describe('погода', () => {
  it('читает города из CSV', () => { const cities = parseCities(citiesText); expect(cities).toHaveLength(6); expect(cities[0].name).toBe('Москва') })
  it('строит адрес из параметров dataset', () => { const url = buildWeatherUrl(parseCities(citiesText)[0]); expect(url.hostname).toBe('api.open-meteo.com'); expect(url.searchParams.get('latitude')).toBe('55.7558'); expect(url.searchParams.get('daily')).toContain('temperature_2m_max') })
  it('использует mock и расшифровку погоды', () => { const result = normalizeForecast(mock); expect(result.days).toHaveLength(3); expect(weatherLabel(61)).toBe('Дождь') })
  it('отказывает на некорректном ответе', () => { expect(() => normalizeForecast({ current: {}, daily: {} })).toThrow('Некорректный ответ') })
})
