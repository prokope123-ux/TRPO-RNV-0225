<script setup>
defineProps({ item: { type: Object, required: true } })
const emit = defineEmits(['toggle', 'remove'])
</script>
<template><article class="item"><span class="badge">{{ item.active ? 'Активен' : 'Неактивен' }}</span>
  <h3>{{ item.title }}</h3><div class="foot"><button type="button" class="btn ghost" @click="emit('toggle', item.id)">Переключить</button>
  <button type="button" class="btn danger" :aria-label="`Удалить ${item.title}`" @click="emit('remove', item.id)">×</button></div></article></template>
