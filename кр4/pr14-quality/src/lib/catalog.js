export function normalizeItems(input) {
  if (!Array.isArray(input)) throw new TypeError('Ожидался массив элементов')
  const ids = new Set()
  return input.map((item, index) => {
    if (!item || typeof item !== 'object') throw new TypeError(`Неверный элемент ${index}`)
    const title = typeof item.title === 'string' && item.title.trim() ? item.title.trim() : 'Без названия'
    let id = item.id ?? `generated-${index}`
    if (ids.has(id)) id = `generated-duplicate-${index}`
    ids.add(id)
    return { id, title, active: item.active === true }
  })
}
export function filterItems(items, query = '', filter = 'all') {
  const text = String(query ?? '').trim().toLocaleLowerCase('ru')
  return items.filter(item => (filter === 'all' || (filter === 'active' ? item.active : !item.active)) &&
    item.title.toLocaleLowerCase('ru').includes(text))
}
export function makeDataset(size, seed) {
  if (!Number.isInteger(size) || size < 0) throw new RangeError('Размер должен быть неотрицательным целым числом')
  return Array.from({ length: size }, (_, i) => ({ id: i + 1, title: `${seed[i % seed.length]?.title ?? 'Элемент'} #${i + 1}`, active: i % 2 === 0 }))
}
