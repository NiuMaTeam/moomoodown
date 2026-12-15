<script setup>
const props = defineProps({
  items: { type: Array, required: true },
  categorySlug: { type: String, required: true }
})

const resources = computed(() => props.items.map(item => ({
  ...item,
  slug: item.slug || item.id,
  views: Number(item.views ?? 0),
  comments: Number(item.comments ?? 0),
  likes: Number(item.likes ?? 0),
  sales: Number(item.sales ?? 0),
  updatedAt: item.updatedAt || '刚刚更新',
  badge: item.badge || (Number(item.price) === 0 ? '免费' : '')
})))
</script>

<template>
  <div class="market-grid">
    <ResourceCard
      v-for="resource in resources"
      :key="resource.slug"
      :resource="resource"
      :detail-to="resource.detailTo || `/resource/${categorySlug}/${resource.slug}`"
    />
  </div>
</template>

<style scoped lang="scss">
.market-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 16px;
}

@media (max-width: 1100px) {
  .market-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}

@media (max-width: 850px) {
  .market-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}

@media (max-width: 620px) {
  .market-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
}
</style>
