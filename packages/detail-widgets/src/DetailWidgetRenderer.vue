<script setup>
import { computed } from 'vue'
import ContentWidget from './widgets/ContentWidget.vue'
import FileTreeWidget from './widgets/FileTreeWidget.vue'
import InteractionWidget from './widgets/InteractionWidget.vue'
import RankingWidget from './widgets/RankingWidget.vue'
import ResourceInfoWidget from './widgets/ResourceInfoWidget.vue'

const props = defineProps({
  widget: { type: Object, required: true },
  item: { type: Object, default: () => ({}) },
  category: { type: Object, default: () => ({}) },
  editable: Boolean,
  compact: Boolean,
  /** serial 封面比例等透传 */
  coverRatio: { type: String, default: '' },
  variant: { type: String, default: 'resource' },
})

const component = computed(() => {
  switch (props.widget.type) {
    case 'resource-info':
      return ResourceInfoWidget
    case 'file-tree':
      return FileTreeWidget
    case 'interaction':
      return InteractionWidget
    case 'ranking':
      return RankingWidget
    default:
      return ContentWidget
  }
})

const componentProps = computed(() => {
  const type = props.widget.type

  if (type === 'resource-info') {
    return {
      item: props.item,
      category: props.category,
      variant: props.variant,
      coverRatio: props.coverRatio,
    }
  }

  if (type === 'file-tree') {
    return {
      title: props.widget.title || '资源文件目录',
      files: props.item.fileTree || [],
      fileCount: props.item.fileTreeFileCount || 0,
      dirCount: props.item.fileTreeDirCount || 0,
      showEmptyPreview: props.editable,
    }
  }

  if (type === 'interaction') {
    return {
      editable: props.editable,
      likes: props.item.likes || 86,
      favorites: props.item.favorites || 128,
      shares: props.item.shares || '1,700',
    }
  }

  if (type === 'ranking') {
    return { title: props.widget.title }
  }

  return {
    type,
    title: props.widget.title,
    compact: props.compact,
    item: props.item,
    category: props.category,
  }
})
</script>

<template>
  <div class="detail-widget-renderer" :data-widget-type="widget.type">
    <component :is="component" v-bind="componentProps" />
  </div>
</template>

<style scoped>
.detail-widget-renderer {
  width: 100%;
  min-width: 0;
}
</style>
