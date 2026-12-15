<script setup>
import ResourceSellerCard from './SharedResourceSellerCard.vue'

const props = defineProps({
  sections: { type: Array, default: () => ['toc', 'actions', 'purchase', 'seller', 'plainList', 'textNumberList', 'rankedList', 'related'] },
  item: { type: Object, required: true },
  category: { type: Object, required: true },
  categorySlug: { type: String, required: true },
  relatedItems: { type: Array, default: () => [] },
  mainModules: { type: Array, default: () => [] }
})

const enabledSections = computed(() => props.sections.filter(Boolean))
const moduleTitles = {
  screenshots: '资源预览',
  fileTree: '文件目录',
  intro: '资源介绍',
  install: '安装部署',
  pricing: '定价信息',
  serialDirectory: '章节/剧集列表'
}
const tocItems = computed(() =>
  (props.mainModules?.length ? props.mainModules : ['screenshots', 'fileTree', 'intro', 'install'])
    .filter((name) => name !== 'fileTree' || props.item?.fileTree?.length)
    .map((name, index) => ({
      id: `detail-module-${name}`,
      title: moduleTitles[name] || name,
      index: String(index + 1).padStart(2, '0')
    }))
)
</script>

<template>
  <aside class="marketplace-sidebar">
    <template v-for="section in enabledSections" :key="section">
      <DetailContentToc v-if="section === 'toc'" :items="tocItems" compact />

      <DetailQuickActions
        v-else-if="section === 'actions'"
        :likes="item.likes || 0"
        :favorites="item.favorites || 0"
        :shares="item.shares || 0"
        :liked="Boolean(item.liked)"
        :favorited="Boolean(item.favorited)"
        :item="item"
      />

      <ResourcePurchasePanel v-else-if="section === 'purchase'" :item="item" :category="category" />
      <ResourceSellerCard v-else-if="section === 'seller'" />
      <DetailPlainListModule v-else-if="section === 'plainList'" />
      <DetailTextNumberListModule v-else-if="section === 'textNumberList'" />
      <DetailNumberedListModule v-else-if="section === 'rankedList'" />

      <ResourceRelatedList
        v-else-if="section === 'related'"
        :items="relatedItems"
        :category="category"
        :category-slug="categorySlug"
      />
    </template>
  </aside>
</template>

<style scoped>
.marketplace-sidebar{display:grid;position:sticky;top:90px;width:330px;min-width:0;max-width:100%;height:max-content;max-height:calc(100vh - 110px);margin-top:28px;align-self:start;gap:17px;overflow-x:hidden;overflow-y:auto;overscroll-behavior:contain;contain:layout paint}.marketplace-sidebar>*{min-width:0}.marketplace-sidebar :deep(.purchase-panel){position:static;top:auto}.marketplace-sidebar :deep(.detail-module-card){padding:15px}.marketplace-sidebar :deep(.module-heading){margin-bottom:11px}.marketplace-sidebar :deep(.module-heading span){display:none}.marketplace-sidebar :deep(.plain-list){grid-template-columns:1fr}.marketplace-sidebar :deep(.numbered-list article){grid-template-columns:30px minmax(0,1fr);gap:9px}.marketplace-sidebar :deep(.numbered-list p){display:none}.marketplace-sidebar :deep(.numbered-list span){grid-column:2;justify-self:start}
@media(max-width:1024px){.marketplace-sidebar{width:300px}}
@media(max-width:900px){.marketplace-sidebar{position:static;order:-1;width:100%;contain:none}}
</style>
<style scoped>
.marketplace-sidebar{max-height:none;overflow:visible;overscroll-behavior:auto;contain:layout}
</style>
