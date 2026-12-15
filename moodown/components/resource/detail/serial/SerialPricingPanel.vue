<script setup>
import { PhCurrencyCircleDollar, PhTag } from '@phosphor-icons/vue'

const props = defineProps({
  mode: { type: String, default: 'chapters' },
  chapters: { type: Array, default: () => [] },
})

const unit = computed(() => props.mode === 'episodes' ? '集' : '章')
const freeCount = computed(() => props.chapters.filter(item => item.access_type === 'free' || Number(item.is_preview) === 1).length)
const paid = computed(() => props.chapters.filter(item => item.access_type === 'paid' && Number(item.is_preview) !== 1))
const memberCount = computed(() => props.chapters.filter(item => item.access_type === 'member' && Number(item.is_preview) !== 1).length)
const prices = computed(() => [...new Set(paid.value.map(item => Number(item.price || 0)))].sort((a, b) => a - b))
const priceText = computed(() => {
  if (!paid.value.length) return '—'
  if (prices.value.length === 1) return `¥ ${prices.value[0].toFixed(2)} / ${unit.value}`
  return `¥ ${prices.value[0].toFixed(2)}～${prices.value.at(-1).toFixed(2)} / ${unit.value}`
})
</script>

<template>
  <VCard class="pricing-card" rounded="lg" elevation="0">
    <div class="panel-title"><PhTag :size="20" />定价信息 <VChip size="x-small" variant="outlined">实时</VChip></div>
    <VDivider />
    <div class="pricing-summary">
      <div><span>总章节</span><strong>{{ chapters.length }} {{ unit }}</strong></div>
      <div><span>免费阅读</span><strong class="free">{{ freeCount }} {{ unit }}</strong></div>
      <div><span>付费章节</span><strong class="paid">{{ paid.length }} {{ unit }}</strong></div>
      <div><span>会员章节</span><strong>{{ memberCount }} {{ unit }}</strong></div>
    </div>
    <div v-if="paid.length" class="price-row">
      <span><PhCurrencyCircleDollar :size="23" weight="duotone" />单章价格</span>
      <strong>{{ priceText }}</strong>
    </div>
    <VAlert v-else-if="memberCount" type="info" variant="tonal" density="compact">共 {{ memberCount }} {{ unit }}需要会员权限</VAlert>
    <VAlert v-else type="success" variant="tonal" density="compact">当前全部章节免费阅读</VAlert>
  </VCard>
</template>

<style scoped>
.pricing-card{padding:18px;border:1px solid rgba(var(--v-theme-on-surface),.12);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}.panel-title{display:flex;padding:0 2px 13px;align-items:center;gap:8px;font-size:17px;font-weight:750}.pricing-summary{display:grid;margin:13px 0;padding:14px 16px;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 0;border-radius:9px;background:rgba(var(--v-theme-on-surface),.04)}.pricing-summary>div{display:grid;min-width:0;padding:0 12px;gap:3px;border-right:1px solid rgba(var(--v-theme-on-surface),.1)}.pricing-summary>div:nth-child(2n){border-right:0}.pricing-summary span{color:rgba(var(--v-theme-on-surface),.58);font-size:12px}.pricing-summary strong{overflow:hidden;font-size:15px;text-overflow:ellipsis;white-space:nowrap}.free{color:#20ad71}.paid{color:#e0a000}.price-row{display:flex;padding:14px;gap:12px;border:1px solid rgb(var(--v-theme-primary));border-radius:12px;align-items:center;justify-content:space-between}.price-row span{display:flex;flex:none;align-items:center;gap:6px;color:rgba(var(--v-theme-on-surface),.65);font-size:13px}.price-row strong{min-width:0;color:rgb(var(--v-theme-primary));font-size:18px;text-align:right}.pricing-card :deep(.v-alert){font-size:13px}@media(max-width:600px){.pricing-card{padding:13px}.pricing-summary{padding:11px 6px;gap:11px 0}.pricing-summary>div{padding:0 8px}.pricing-summary span{font-size:10px}.price-row strong{font-size:15px}}
</style>
