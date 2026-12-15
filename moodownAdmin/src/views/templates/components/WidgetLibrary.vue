<script setup>
import { widgetGroups } from '../config/widgetRegistry'
const props = defineProps({ detailTemplate: { type: String, default: 'marketplace' } })
const emit = defineEmits(['add'])
const allowedTypes = computed(() => ({
  article: new Set(['resource-info', 'comments', 'toc']),
}[props.detailTemplate] || null))
const visibleGroups = computed(() => widgetGroups.map(group => ({
  ...group,
  items: allowedTypes.value ? group.items.filter(item => allowedTypes.value.has(item.type)) : group.items,
})).filter(group => group.items.length))
function dragStart(event, widget) {
  event.dataTransfer.effectAllowed = 'copy'
  event.dataTransfer.setData('application/moodown-widget', widget.type)
}
</script>
<template>
  <VCard border class="widget-library">
    <header><div><VIcon icon="mdi-view-dashboard-edit-outline" /><h2>组件库</h2></div><small>点击或拖入页面区域</small></header><VDivider />
    <div class="library-scroll">
      <section v-for="group in visibleGroups" :key="group.title"><h3>{{ group.title }}</h3>
        <button v-for="widget in group.items" :key="widget.type" draggable="true" @dragstart="dragStart($event, widget)" @click="emit('add', widget)">
          <span><VIcon :icon="widget.icon" size="19" /></span><div><strong>{{ widget.title }}</strong><small>{{ widget.description }}</small></div><VIcon icon="mdi-drag" size="17" />
        </button>
      </section>
    </div>
  </VCard>
</template>
<style scoped>
.widget-library{display:flex;height:100%;min-height:0;border-color:var(--admin-border)!important;background:rgb(var(--v-theme-surface));box-shadow:var(--admin-shadow);flex-direction:column}.widget-library>header{display:flex;min-height:54px;padding:0 13px;align-items:center;justify-content:space-between}.widget-library header>div{display:flex;align-items:center;gap:7px}.widget-library h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}.widget-library header .v-icon{color:rgb(var(--v-theme-primary))}.widget-library header small{color:var(--admin-muted);font-size:var(--admin-font-xs)}.library-scroll{min-height:0;padding:12px;overflow-y:auto;scrollbar-width:thin}.library-scroll section+section{margin-top:18px}.library-scroll h3{margin:0 0 7px;color:var(--admin-muted);font-size:var(--admin-font-xs);font-weight:600}.library-scroll button{display:grid;width:100%;min-height:53px;margin-bottom:7px;padding:7px;grid-template-columns:33px minmax(0,1fr) 16px;align-items:center;gap:8px;border:1px solid var(--admin-border);border-radius:8px;background:rgb(var(--v-theme-background));color:inherit;text-align:left;cursor:grab;transition:.18s}.library-scroll button:hover{transform:translateY(-1px);border-color:rgba(var(--v-theme-primary),.35);background:rgba(var(--v-theme-primary),.045)}.library-scroll button>span{display:grid;width:33px;height:33px;place-items:center;border-radius:7px;background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-primary))}.library-scroll button>div{display:grid;min-width:0}.library-scroll strong{color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:600}.library-scroll small{margin-top:2px;color:var(--admin-muted);font-size:10px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.library-scroll button>.v-icon{color:var(--admin-muted)}
</style>
