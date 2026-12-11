<script>
export default {
  name: 'ItemCard',
  props: { item: { type: Object, required: true }, statusName: { type: String, required: true } },
  emits: ['remove', 'select']
}
</script>
<template>
  <article class="item">
    <span class="badge">{{ statusName }} · Приоритет {{ item.priority }}</span>
    <h3>{{ item.title }}</h3>
    <div class="foot">
      <button class="btn ghost" type="button" @click="$emit('select', item.id)">Следующий статус</button>
      <button class="btn danger" type="button" :aria-label="`Удалить ${item.title}`" @click="$emit('remove', item.id)">×</button>
    </div>
  </article>
</template>
