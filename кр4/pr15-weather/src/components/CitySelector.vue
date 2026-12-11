<script setup>
defineProps({ cities: { type: Array, required: true }, modelValue: { type: String, required: true }, disabled: Boolean })
const emit = defineEmits(['update:modelValue'])
</script>
<template><div class="field"><label for="city">Город из cities.csv</label>
  <select id="city" :value="modelValue" :disabled="disabled" @change="emit('update:modelValue', $event.target.value)">
    <option value="">Выберите город</option><option v-for="city in cities" :key="city.name" :value="city.name">{{ city.name }}</option>
  </select></div></template>
