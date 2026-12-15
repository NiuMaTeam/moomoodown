<script setup>
import { PhChecks, PhListBullets } from '@phosphor-icons/vue'

defineProps({
  title: { type: String, default: '内容清单' },
  items: {
    type: Array,
    default: () => [
      '完整资源包与版本说明',
      '安装部署文档与常见问题',
      '后台配置说明与权限规则',
      '更新记录与售后说明'
    ]
  }
})
</script>

<template>
  <DetailModuleCard :title="title" subtitle="后台可配置列表模块">
    <template #icon><PhListBullets weight="duotone" /></template>
    <div class="plain-list">
      <div v-for="entry in items" :key="entry">
        <PhChecks weight="duotone" />
        <span>{{ entry }}</span>
      </div>
    </div>
  </DetailModuleCard>
</template>

<style scoped>
.plain-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.plain-list>div{display:flex;min-height:42px;padding:10px 12px;align-items:center;gap:8px;border:1px solid rgba(var(--v-theme-on-surface),.06);border-radius:8px;background:rgba(var(--v-theme-on-surface),.045);color:rgba(var(--v-theme-on-surface),.74);font-size:13px}.plain-list svg{width:17px;height:17px;flex:none;color:rgb(var(--v-theme-primary))}@media(max-width:600px){.plain-list{grid-template-columns:1fr}.plain-list>div{font-size:12px}}
</style>
