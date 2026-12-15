<script setup>
import { widgetMap } from '../config/widgetRegistry'
const props = defineProps({ widget: { type: Object, default: null } })
const emit = defineEmits(['update', 'remove'])
const update = (key, value) => emit('update', { ...props.widget, [key]: value })
</script>
<template>
  <VCard border class="property-panel"><header><VIcon icon="mdi-tune-variant" /><h2>组件设置</h2></header><VDivider />
    <div v-if="widget" class="property-scroll">
      <div class="selected-widget"><span><VIcon :icon="widgetMap[widget.type]?.icon" /></span><div><strong>{{ widgetMap[widget.type]?.title }}</strong><small>{{ widget.type }}</small></div></div>
      <VTextField :model-value="widget.title" label="组件标题" variant="outlined" density="compact" hide-details @update:model-value="update('title',$event)" />
      <div v-if="widget.type === 'media-gallery'" class="property-hint">
        <VIcon icon="mdi-information-outline" size="14" />
        <span>优先展示发布资源时上传的预览图；未上传预览图时，自动读取富文本正文中的图片。</span>
      </div>
      <VSwitch :model-value="widget.visible" label="前台显示此组件" color="primary" density="compact" hide-details @update:model-value="update('visible',$event)" />
      <VSelect :model-value="widget.titleStyle||'default'" :items="[{title:'标准标题',value:'default'},{title:'强调标题',value:'accent'},{title:'隐藏标题',value:'hidden'}]" label="标题样式" variant="outlined" density="compact" hide-details @update:model-value="update('titleStyle',$event)" />
      <VTextField v-if="['ranking','related','chapter-list'].includes(widget.type)" :model-value="widget.limit||6" type="number" label="显示数量" min="1" max="30" variant="outlined" density="compact" hide-details @update:model-value="update('limit',Number($event))" />
      <VSelect v-if="widget.type==='ranking'" :model-value="widget.orderBy||'views'" :items="[{title:'浏览量',value:'views'},{title:'点赞数',value:'likes'},{title:'收藏数',value:'favorites'},{title:'更新时间',value:'updatedAt'}]" label="排行依据" variant="outlined" density="compact" hide-details @update:model-value="update('orderBy',$event)" />
      <VDivider /><VBtn color="error" variant="tonal" prepend-icon="mdi-delete-outline" block @click="$emit('remove',widget.id)">删除组件</VBtn>
    </div>
    <div v-else class="property-empty"><VIcon icon="mdi-cursor-default-click-outline" size="28" /><strong>选择一个组件</strong><span>点击画布中的组件后，可在这里修改配置。</span></div>
  </VCard>
</template>
<style scoped>
.property-panel{display:flex;height:100%;min-height:0;border-color:var(--admin-border)!important;background:rgb(var(--v-theme-surface));box-shadow:var(--admin-shadow);flex-direction:column}.property-panel>header{display:flex;min-height:54px;padding:0 13px;align-items:center;gap:7px}.property-panel h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}.property-panel header .v-icon{color:rgb(var(--v-theme-primary))}.property-scroll{display:grid;min-height:0;padding:13px;align-content:start;gap:13px;overflow-y:auto}.selected-widget{display:flex;padding:9px;align-items:center;gap:8px;border-radius:8px;background:rgb(var(--v-theme-background))}.selected-widget>span{display:grid;width:33px;height:33px;place-items:center;border-radius:7px;background:rgba(var(--v-theme-primary),.09);color:rgb(var(--v-theme-primary))}.selected-widget>div{display:grid}.selected-widget strong{color:var(--admin-heading);font-size:var(--admin-font-sm)}.selected-widget small{color:var(--admin-muted);font-size:10px}.property-scroll :deep(.v-label),.property-scroll :deep(.v-field__input){font-size:var(--admin-font-sm)}.property-empty{display:grid;padding:52px 18px;place-items:center;color:var(--admin-muted);text-align:center}.property-empty strong{margin-top:9px;color:var(--admin-heading);font-size:var(--admin-font-md)}.property-empty span{margin-top:5px;font-size:var(--admin-font-xs);line-height:1.6}
.property-hint{display:flex;align-items:flex-start;gap:6px;padding:8px;border-radius:7px;background:rgba(var(--v-theme-info),.06);color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.5}.property-hint .v-icon{flex:none;margin-top:1px;color:rgb(var(--v-theme-info))}
</style>
