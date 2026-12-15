<script setup>
import { PUBLISH_PROFILES, serialTypeLabel, readerModeToSerialType } from '../config/resourceOptions'

defineProps({
  groups: { type: Array, default: () => [] },
  loading: Boolean,
})
defineEmits(['select'])

function profileOf(item) {
  return PUBLISH_PROFILES[item.detailTemplate] || PUBLISH_PROFILES.marketplace
}

function badge(item) {
  if (item.detailTemplate !== 'serial') return profileOf(item).label
  return serialTypeLabel(readerModeToSerialType(item.readerMode || 'novel'))
}
</script>

<template>
  <div class="picker">
    <header class="picker-head">
      <h2>快捷发布</h2>
      <p>先选分类，表单会按该分类的详情模板自动切换字段</p>
    </header>

    <div v-if="loading" class="picker-empty">分类加载中…</div>
    <div v-else-if="!groups.length" class="picker-empty">暂无可用分类，请先在分类管理中配置模板</div>

    <section v-for="group in groups" :key="group.key" class="picker-group">
      <h3>{{ group.title }}</h3>
      <div class="picker-grid">
        <button
          v-for="item in group.items"
          :key="item.id"
          type="button"
          class="picker-card"
          @click="$emit('select', item)"
        >
          <span class="picker-card__icon">
            <VIcon :icon="profileOf(item).icon" size="22" />
          </span>
          <span class="picker-card__body">
            <strong>{{ item.name }}</strong>
            <small>{{ badge(item) }} · {{ profileOf(item).hint }}</small>
          </span>
          <VIcon icon="mdi-chevron-right" size="18" class="picker-card__arrow" />
        </button>
      </div>
    </section>
  </div>
</template>

<style scoped>
.picker{display:grid;gap:18px;padding:4px 2px 20px;max-width:920px}
.picker-head h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:650}
.picker-head p{margin:6px 0 0;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.picker-empty{padding:28px;border:1px dashed var(--admin-border);border-radius:12px;color:var(--admin-muted);text-align:center}
.picker-group{display:grid;gap:10px}
.picker-group h3{margin:0;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.picker-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.picker-card{
  display:grid;grid-template-columns:44px 1fr 18px;align-items:center;gap:12px;
  padding:14px;border:1px solid var(--admin-border);border-radius:12px;
  background:rgb(var(--v-theme-surface));text-align:left;cursor:pointer;color:inherit;
  transition:border-color .15s ease,background .15s ease;
}
.picker-card:hover{border-color:rgba(var(--v-theme-primary),.35);background:rgba(var(--v-theme-primary),.03)}
.picker-card__icon{
  display:grid;place-items:center;width:44px;height:44px;border-radius:10px;
  background:rgba(var(--v-theme-primary),.08);color:rgb(var(--v-theme-primary));
}
.picker-card__body{display:grid;min-width:0;gap:3px}
.picker-card__body strong{color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.picker-card__body small{color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.4}
.picker-card__arrow{color:var(--admin-muted)}
@media(max-width:720px){.picker-grid{grid-template-columns:1fr}}
</style>
