<script>
import ItemCard from './ItemCard.vue'
export default {
  name: 'ItemList', components: { ItemCard },
  props: { items: { type: Array, required: true }, filters: { type: Array, required: true } },
  emits: ['remove', 'select'],
  methods: { statusName(id) { return this.filters.find(f => f.id === id)?.title || 'Без статуса' } }
}
</script>
<template>
  <div class="list"><ItemCard v-for="item in items" :key="item.id" :item="item"
    :status-name="statusName(item.status)" @remove="$emit('remove', $event)" @select="$emit('select', $event)" /></div>
</template>
