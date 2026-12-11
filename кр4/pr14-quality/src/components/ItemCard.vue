<script setup>
defineProps({ item: { type: Object, required: true } })
const emit = defineEmits(['toggle', 'remove'])
</script>
<template><article class="item"><span class="badge">{{ item.active ? 'Активен' : 'Неактивен' }}</span>
  <h3>{{ item.title }}</h3><div class="foot"><button class="btn ghost" type="button" @click="emit('toggle', item.id)">Переключить</button>
  <button class="btn danger" type="button" :aria-label="`Удалить ${item.title}`" @click="emit('remove', item.id)">×</button></div></article></template>
