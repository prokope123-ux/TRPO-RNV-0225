import { describe, expect, it } from 'vitest'
import { filterItems, makeDataset, normalizeItems } from '../src/lib/catalog.js'
import broken from '../src/data/broken_items.json'
import cases from '../src/data/performance_cases.json'
describe('очистка данных и фильтрация', () => {
  it('подставляет заголовок при null/отсутствии и не падает', () => {
    const result = normalizeItems(broken)
    expect(result).toHaveLength(3)
    expect(result[1].title).toBe('Без названия')
    expect(result[2].title).toBe('Без названия')
  })
  it('фильтрует без учёта регистра', () => {
    const result = normalizeItems([{ id: 1, title: 'Vue задача', active: true }, { id: 2, title: 'PHP', active: false }])
    expect(filterItems(result, 'vUE')).toHaveLength(1)
    expect(filterItems(result, '', 'active')).toHaveLength(1)
  })
  it('обрабатывает пустой список и неверную структуру', () => {
    expect(filterItems(normalizeItems([]), 'Vue')).toEqual([])
    expect(() => normalizeItems(null)).toThrow('Ожидался массив')
  })
  it('создаёт устойчивые уникальные идентификаторы при дубликатах', () => {
    const data = normalizeItems([{id:1,title:'A'},{id:1,title:'B'},{}])
    expect(new Set(data.map(x => x.id)).size).toBe(3)
  })
  it('генерирует 1000 элементов из сценария performance', () => {
    const size = cases.find(x => x.case === 'filter_1000').items
    const data = makeDataset(size, normalizeItems(broken))
    expect(data).toHaveLength(1000)
    expect(filterItems(data, '', 'active')).toHaveLength(500)
  })
})
