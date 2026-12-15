<script setup>
import { PhBookOpen } from '@phosphor-icons/vue'
defineProps({ items: { type: Array, default: () => [] }, categorySlug: { type: String, required: true } })
</script>
<template>
  <VCard class="related-panel" rounded="lg" elevation="0">
    <h3><PhBookOpen />相关推荐</h3>
    <div class="related-grid">
      <NuxtLink v-for="entry in items" :key="entry.id" :to="`/resource/${categorySlug}/${entry.id}`">
        <VImg :src="entry.image" cover /><strong>{{ entry.title }}</strong><small>{{ entry.progress }}</small>
      </NuxtLink>
    </div>
  </VCard>
</template>
<style scoped>
.related-panel{padding:16px;border:1px solid #e5e9ef;background:#fff}.related-panel h3{display:flex;margin:0 0 13px;align-items:center;gap:6px;font-size:16px}.related-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.related-grid a{display:grid;min-width:0;gap:6px;color:#2d333d}.related-grid .v-img{aspect-ratio:3/4;border-radius:9px;background:#edf0f4}.related-grid strong,.related-grid small{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.related-grid strong{font-size:12px}.related-grid small{color:#8b939e;font-size:10px}@media(max-width:800px){.related-panel{display:none}}
.related-panel{border-color:rgba(var(--v-theme-on-surface),.12);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}.related-grid a{color:rgba(var(--v-theme-on-surface),.84)}.related-grid .v-img{background:rgba(var(--v-theme-on-surface),.06)}.related-grid small{color:rgba(var(--v-theme-on-surface),.5)}
</style>
