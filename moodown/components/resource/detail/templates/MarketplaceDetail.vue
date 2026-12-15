<script setup>
import { computed } from 'vue'
import {
  DetailLayoutShell,
  DetailWidgetRenderer,
  detailWidgetMap
} from '@moodown/detail-widgets'
import ResourceBasicInfo from '~/components/resource/detail/marketplace/ResourceBasicInfo.vue'

const props = defineProps({
  item: { type: Object, required: true },
  category: { type: Object, required: true },
  categorySlug: { type: String, required: true },
  config: { type: Object, default: () => ({}) },
  related: { type: Array, default: () => [] }
})

const defaultInstallHtml = '<ol><li>下载并解压资源压缩包</li><li>按说明配置环境与依赖</li><li>完成部署后验证下载链接可用</li></ol>'

const legacyTypes = Object.fromEntries(Object.values(detailWidgetMap).map(widget => [widget.frontendKey, widget.type]))
legacyTypes.purchase = 'purchase'
legacyTypes.intro = 'intro'
legacyTypes.install = 'install'

const createWidget = (type, index, region) => ({
  id: `${region}-${type}-${index}`,
  type,
  title: type === 'purchase'
    ? '购买下载'
    : (detailWidgetMap[type]?.title || ({ intro: '资源介绍', install: '安装部署' }[type] || '')),
  visible: true
})

const mainWidgets = computed(() => {
  let list = []
  if (props.config.mainWidgets?.length) {
    list = props.config.mainWidgets.filter(widget =>
      widget.visible !== false
      && widget.type !== 'comments'
    )
  } else {
    const modules = (props.config.mainModules || []).map(key => legacyTypes[key] || key)
    const types = ['resource-info', ...modules].filter(type =>
      (type === 'intro' || type === 'install' || detailWidgetMap[type])
    )
    list = [...new Set(types)].map((type, index) => createWidget(type, index, 'main'))
  }

  // 资源基础信息由本地组件固定置顶渲染，避免共享包在 Nuxt 中偶发不挂载
  const rest = list.filter(widget => widget.type !== 'resource-info')
  const hasContent = Boolean(
    String(props.item?.content?.content || '').trim()
    || (Array.isArray(props.item?.content?.content_blocks) && props.item.content.content_blocks.length)
  )
  // 兼容尚未配置“资源详情”组件的旧分类，避免后台富文本在前台丢失。
  if (hasContent && !rest.some(widget => widget.type === 'intro')) {
    const galleryIndex = rest.findIndex(widget => widget.type === 'media-gallery')
    rest.splice(galleryIndex >= 0 ? galleryIndex + 1 : 0, 0, createWidget('intro', 0, 'main'))
  }
  return [createWidget('resource-info', 0, 'main'), ...rest]
})

const contentWidgets = computed(() =>
  mainWidgets.value.filter(widget => widget.type !== 'resource-info')
)

const sidebarWidgets = computed(() => {
  if (props.config.sidebarWidgets?.length) {
    return props.config.sidebarWidgets.filter(widget => widget.visible !== false && widget.type !== 'ranking')
  }
  const source = props.config.sidebarModules || props.config.sidebar || ['toc', 'actions', 'purchase', 'seller', 'related', 'share']
  return source
    .map(key => legacyTypes[key] || key)
    .filter(type => type === 'purchase' || (detailWidgetMap[type] && type !== 'ranking'))
    .map((type, index) => createWidget(type, index, 'sidebar'))
})

const tocItems = computed(() => mainWidgets.value.map((widget, index) => ({
  id: `detail-widget-${widget.type}`,
  title: widget.title || detailWidgetMap[widget.type]?.title || '资源内容',
  index: String(index + 1).padStart(2, '0')
})))

const categoryForWidgets = computed(() => ({
  ...props.category,
  items: props.related?.length ? props.related : (props.category.items || [])
}))

const itemForWidgets = computed(() => ({
  ...props.item,
  images: props.item.images?.length ? props.item.images : (props.item.gallery || [])
}))

const installHtml = computed(() =>
  props.item.content?.installation || defaultInstallHtml
)

const emit = defineEmits(['update:stats'])
const onStatsUpdate = (stats) => emit('update:stats', stats)
const resourceInfoWidget = computed(() => mainWidgets.value.find(widget => widget.type === 'resource-info'))
</script>

<template>
  <DetailLayoutShell class="market-layout">
    <main class="market-main">
      <section id="detail-widget-resource-info" class="market-widget-anchor" data-widget-type="resource-info" :data-widget-id="resourceInfoWidget?.id">
        <ResourceBasicInfo
          :item="itemForWidgets"
          :category="categoryForWidgets"
          :cover-ratio="category.coverRatio || item.coverRatio || ''"
        />
      </section>

      <section
        v-for="widget in contentWidgets"
        :id="`detail-widget-${widget.type}`"
        :key="widget.id"
        class="market-widget-anchor"
        :data-widget-id="widget.id"
        :data-widget-type="widget.type"
      >
        <DetailIntroModule v-if="widget.type === 'intro'" :item="item" :category="category" />
        <ResourceScreenshotGallery
          v-else-if="widget.type === 'media-gallery'"
          :images="itemForWidgets.images || []"
          :title="item.title"
          :heading="widget.title || '图片详情'"
        />
        <ResourcePurchasePanel
          v-else-if="widget.type === 'pricing'"
          :item="item"
          :category="category"
          embedded
        />
        <DetailModuleCard
          v-else-if="widget.type === 'install'"
          title="安装与部署"
          subtitle="步骤模块"
        >
          <div class="install-body" v-html="installHtml" />
        </DetailModuleCard>
        <DetailWidgetRenderer
          v-else
          :widget="widget"
          :item="itemForWidgets"
          :category="categoryForWidgets"
        />
      </section>
    </main>
    <aside class="market-sidebar">
      <div v-for="widget in sidebarWidgets" :key="widget.id" class="market-widget-anchor" :data-widget-id="widget.id" :data-widget-type="widget.type">
        <DetailContentToc v-if="widget.type === 'toc'" :items="tocItems" compact />
        <ResourcePurchasePanel v-else-if="widget.type === 'purchase'" :item="item" :category="category" />
        <ResourcePublisherCard v-else-if="widget.type === 'publisher'" :publisher="item.publisher" />
        <ResourceRelatedList
          v-else-if="widget.type === 'related'"
          :items="related"
          :category="category"
          :category-slug="categorySlug"
        />
        <DetailQuickActions
          v-else-if="widget.type === 'interaction'"
          :likes="item.likes || 0"
          :favorites="item.favorites || 0"
          :shares="item.shares || 0"
          :liked="Boolean(item.liked)"
          :favorited="Boolean(item.favorited)"
          :item="item"
          @update:stats="onStatsUpdate"
        />
        <DetailWidgetRenderer
          v-else
          :widget="widget"
          :item="itemForWidgets"
          :category="categoryForWidgets"
          compact
        />
      </div>
    </aside>
  </DetailLayoutShell>
</template>

<style scoped>
.market-layout {
  /* 给资源信息封面上探留空，避免被面包屑/容器裁切 */
  padding-top: 8px;
  overflow: visible;
}

.market-main,
.market-sidebar {
  display: grid;
  min-width: 0;
  align-content: start;
  gap: 14px;
  overflow: visible;
}

.market-main {
  padding-top: 18px;
}

.market-widget-anchor:first-child {
  overflow: visible;
}

/* 整列 sticky；取消内部 sticky，避免购买区卡住后发布者上顶覆盖 */
.market-sidebar {
  position: sticky;
  top: 86px;
  align-self: start;
  height: max-content;
  margin-top: 42px;
  overflow: visible;
  contain: layout;
}

.market-sidebar :deep(.purchase-panel) {
  position: static;
  top: auto;
}

.market-widget-anchor {
  min-width: 0;
  scroll-margin-top: 94px;
}

.market-widget-anchor :deep(.purchase-panel) {
  position: static;
  top: auto;
}

.install-body {
  color: rgba(var(--v-theme-on-surface), .72);
  font-size: 13px;
  line-height: 1.9;
}

.install-body :deep(ol) {
  margin: 0;
  padding-left: 21px;
}

.install-body :deep(*) {
  color: inherit !important;
}

@media (max-width: 900px) {
  .market-layout {
    padding-top: 0;
  }

  .market-sidebar {
    position: static;
    max-height: none;
    margin-top: 0;
    overflow: visible;
  }
}
</style>
