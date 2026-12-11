import { ref, computed } from 'vue'
import { filterItems, normalizeItems } from '../lib/catalog.js'
import originalItems from '../data/broken_items.json'
export function useItems() {
  const items = ref([]), query = ref(''), filter = ref('all'), error = ref(''), loading = ref(false)
  const visibleItems = computed(() => filterItems(items.value, query.value, filter.value))
  const activeCount = computed(() => items.value.filter(item => item.active).length)
  function load(input = originalItems) {
    loading.value = true; error.value = ''
    try { items.value = normalizeItems(input) }
    catch (e) { error.value = e.message; items.value = [] }
    finally { loading.value = false }
  }
  function toggle(id) { const item = items.value.find(x => x.id === id); if (item) item.active = !item.active }
  function remove(id) { items.value = items.value.filter(x => x.id !== id) }
  return { items, query, filter, error, loading, visibleItems, activeCount, load, toggle, remove }
}
