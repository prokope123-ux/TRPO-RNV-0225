import { computed, ref } from 'vue'
import sourceItems from '../data/items.json'
export function normalizeItem(x, position) {
  const title = typeof x?.title === 'string' && x.title.trim() ? x.title.trim() : 'Без названия'
  return { id: x?.id ?? `generated-${position}`, title, active: x?.active === true }
}
export function useItems() {
  const items = ref([])
  const filter = ref('all')
  const query = ref('')
  const loading = ref(false)
  const error = ref('')
  const visibleItems = computed(() => items.value.filter(item =>
    (filter.value === 'all' || (filter.value === 'active' ? item.active : !item.active)) &&
    item.title.toLocaleLowerCase('ru').includes(query.value.trim().toLocaleLowerCase('ru'))))
  const activeCount = computed(() => items.value.filter(item => item.active).length)
  function loadItems(input = sourceItems) {
    loading.value = true; error.value = ''
    try { if (!Array.isArray(input)) throw new Error('Ожидался массив элементов')
      items.value = input.map(normalizeItem)
    } catch (e) { items.value = []; error.value = e.message }
    finally { loading.value = false }
  }
  function createItem(title) {
    const name = title.trim()
    if (!name) return false
    const id = Math.max(0, ...items.value.map(x => Number(x.id) || 0)) + 1
    items.value.push({ id, title: name, active: false }); return true
  }
  function toggleItem(id) { const item = items.value.find(x => x.id === id); if (item) item.active = !item.active }
  function removeItem(id) { items.value = items.value.filter(x => x.id !== id) }
  return { items, filter, query, loading, error, visibleItems, activeCount, loadItems, createItem, toggleItem, removeItem }
}
