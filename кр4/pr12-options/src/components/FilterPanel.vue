<script>
export default {
  name: 'FilterPanel',
  props: { filters: { type: Array, required: true }, modelValue: { type: String, required: true } },
  emits: ['update:modelValue']
}
</script>
<template>
  <div class="chips" aria-label="Фильтры по состоянию">
    <button v-for="entry in filters" :key="entry.id" type="button" class="chip"
      :class="{ active: entry.id === modelValue }" :aria-pressed="entry.id === modelValue"
      @click="$emit('update:modelValue', entry.id)">{{ entry.title }}</button>
  </div>
</template>
