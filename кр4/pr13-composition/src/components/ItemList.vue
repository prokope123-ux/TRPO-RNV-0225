<script setup>
import ItemCard from './ItemCard.vue'
defineProps({ items: { type: Array, required: true } })
const emit = defineEmits(['toggle', 'remove'])
</script>
<template><div class="list"><ItemCard v-for="item in items" :key="item.id" :item="item" @toggle="emit('toggle', $event)" @remove="emit('remove', $event)" /></div></template>
