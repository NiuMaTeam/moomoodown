<script setup>
import { PhBag, PhChatCircle, PhDownloadSimple, PhHeart, PhUploadSimple } from '@phosphor-icons/vue'

defineProps({ items: { type: Array, required: true } })
const emit = defineEmits(['select'])

const icons = {
  bag: PhBag,
  heart: PhHeart,
  download: PhDownloadSimple,
  upload: PhUploadSimple,
  comment: PhChatCircle
}
</script>

<template>
  <section class="stats-grid">
    <VCard v-for="item in items" :key="item.key" class="stat-card" :class="item.tone" rounded="lg" elevation="0" role="button" tabindex="0" @click="emit('select', item.key)" @keydown.enter="emit('select', item.key)">
      <span class="stat-icon"><component :is="icons[item.icon]" :size="22" weight="duotone" /></span>
      <div><strong>{{ item.value }}</strong><small>{{ item.label }}</small></div>
    </VCard>
  </section>
</template>

<style scoped lang="scss">
.stats-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.stat-card{display:flex;min-height:92px;padding:17px;align-items:center;gap:13px;border:1px solid #e4e9f0;background:rgba(255,255,255,.9)}.stat-icon{display:grid;width:43px;height:43px;place-items:center;border-radius:13px;background:#edf5ff;color:#3b82f6}.pink .stat-icon{background:#fff0f6;color:#e45d99}.cyan .stat-icon{background:#eafafa;color:#1a9da7}.gold .stat-icon{background:#fff7df;color:#d89b1d}.stat-card div{display:grid;gap:3px}.stat-card strong{font-size:21px}.stat-card small{color:#87919e;font-size:11px}@media(max-width:700px){.stats-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.stat-card{min-height:82px;padding:13px}}
.stats-grid{grid-template-columns:repeat(5,minmax(0,1fr))}@media(max-width:900px){.stats-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:700px){.stats-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
.stat-card{cursor:pointer;transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease}.stat-card:hover{border-color:rgba(59,130,246,.35);box-shadow:0 8px 22px rgba(30,64,175,.08);transform:translateY(-2px)}
</style>
