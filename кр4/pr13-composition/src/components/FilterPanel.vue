<script setup>
defineProps({ modelValue: { type: String, required: true } })
const emit = defineEmits(['update:modelValue'])
const filters = [{ id: 'all', name: 'Все' }, { id: 'active', name: 'Активные' }, { id: 'inactive', name: 'Неактивные' }]
</script>
<template><div class="chips"><button v-for="entry in filters" :key="entry.id" class="chip" type="button"
  :class="{ active: entry.id === modelValue }" :aria-pressed="entry.id === modelValue"
  @click="emit('update:modelValue', entry.id)">{{ entry.name }}</button></div></template>
