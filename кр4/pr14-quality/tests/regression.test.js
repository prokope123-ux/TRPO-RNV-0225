import { describe, expect, it } from 'vitest'
import { normalizeItems, filterItems, makeDataset } from '../src/lib/catalog.js'

describe('регрессии каталога', () => {
  it('не изменяет исходные записи при нормализации', () => {
    const source = Object.freeze([Object.freeze({ id: 1, title: null })])
    expect(normalizeItems(source)).toEqual([{ id: 1, title: 'Без названия', active: false }])
    expect(source[0].title).toBeNull()
  })
  it('сохраняет идентификаторы при фильтрации', () => {
    const rows = normalizeItems([{ id: 7, title: 'A', active: true }, { id: 9, title: 'B' }])
    expect(filterItems(rows, '', 'inactive').map(x => x.id)).toEqual([9])
    expect(rows.map(x => x.id)).toEqual([7, 9])
  })
  it('отклоняет повреждённую запись', () => {
    expect(() => normalizeItems([null])).toThrow()
  })
  it('отклоняет отрицательный размер набора', () => {
    expect(() => makeDataset(-1, [])).toThrow(RangeError)
  })
})
