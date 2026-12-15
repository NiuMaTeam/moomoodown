<script setup>
import { PhInfo } from '@phosphor-icons/vue'

const props = defineProps({
  item: { type: Object, required: true },
  category: { type: Object, required: true }
})

const fallback = computed(() =>
  props.item.description
  || `这里展示${props.category.title}资源的版本说明、运行环境、核心功能与使用提示。`
)
</script>

<template>
  <DetailModuleCard title="资源介绍">
    <template #icon><PhInfo weight="duotone" /></template>
    <ProtectedContentBody :item="item" :fallback="fallback" />
  </DetailModuleCard>
</template>

<style scoped>
:deep(.protected-content){font-size:13px;line-height:1.9}
@media(max-width:600px){:deep(.protected-content){font-size:12px}}
</style>
