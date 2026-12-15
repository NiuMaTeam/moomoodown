<script setup>
import { PhDownloadSimple } from '@phosphor-icons/vue'

const props = defineProps({
  modules: { type: Array, default: () => [] },
  item: { type: Object, required: true },
  category: { type: Object, required: true },
  categorySlug: { type: String, required: true },
  config: { type: Object, default: () => ({}) },
  previewImages: { type: Array, default: () => [] }
})

const moduleTitles = computed(() => ({
  screenshots: '资源预览',
  fileTree: '文件目录',
  intro: '资源介绍',
  install: '安装部署',
  plainList: '内容清单',
  textNumberList: '纯文字序号列表',
  rankedList: '资源亮点排行',
  pricing: '定价信息',
  serialDirectory: props.config.contentMode === 'episodes' ? '剧集列表' : '章节列表'
}))

const enabledModules = computed(() => {
  const fallback = props.config.template === 'serial'
    ? ['pricing', 'serialDirectory']
    : ['screenshots', 'fileTree', 'intro', 'install']

  return (props.modules?.length ? props.modules : fallback).filter((name) => {
    if (!name) return false
    if (name === 'fileTree' && !props.item?.fileTree?.length) return false
    return true
  })
})

const tocItems = computed(() =>
  enabledModules.value.map((name, index) => ({
    id: `detail-module-${name}`,
    title: moduleTitles.value[name] || name,
    index: String(index + 1).padStart(2, '0')
  }))
)

defineExpose({ tocItems })
</script>

<template>
  <div class="detail-content-modules">
    <section
      v-for="moduleName in enabledModules"
      :id="`detail-module-${moduleName}`"
      :key="moduleName"
      class="module-anchor"
    >
      <ResourceScreenshotGallery
        v-if="moduleName === 'screenshots'"
        :images="previewImages.length ? previewImages : (item.gallery || item.images || [])"
        :title="item.title"
      />

      <ResourceFileTree
        v-else-if="moduleName === 'fileTree'"
        title="资源文件目录"
        :files="item.fileTree || []"
        :file-count="item.fileTreeFileCount || 0"
        :dir-count="item.fileTreeDirCount || 0"
      />

      <DetailIntroModule
        v-else-if="moduleName === 'intro'"
        :item="item"
        :category="category"
      />

      <DetailPlainListModule v-else-if="moduleName === 'plainList'" />
      <DetailTextNumberListModule v-else-if="moduleName === 'textNumberList'" />
      <DetailNumberedListModule v-else-if="moduleName === 'rankedList'" />

      <SerialPricingPanel
        v-else-if="moduleName === 'pricing'"
        :mode="config.contentMode"
        :chapters="item.chapters || []"
      />

      <template v-else-if="moduleName === 'serialDirectory'">
        <SerialEpisodeGrid
          v-if="config.contentMode === 'episodes'"
          :item="item"
          :chapters="item.chapters || []"
          :category-slug="categorySlug"
        />
        <SerialChapterList
          v-else
          :chapters="item.chapters || []"
          :count="item.chapters?.length || item.serial?.total_chapters || 0"
          :category-slug="categorySlug"
          :resource-id="item.id"
        />
      </template>

      <DetailModuleCard
        v-else-if="moduleName === 'install'"
        title="安装与部署"
        subtitle="步骤模块"
      >
        <template #icon><PhDownloadSimple weight="duotone" /></template>
        <div
          v-if="item.content?.installation"
          class="install-list"
          v-html="item.content.installation"
        />
        <ol v-else class="install-list">
          <li>下载并解压资源压缩包</li>
          <li>按 README 配置环境、数据库或运行依赖</li>
          <li>导入演示数据并检查目录权限</li>
          <li>完成部署后绑定域名或网盘下载地址</li>
        </ol>
      </DetailModuleCard>
    </section>
  </div>
</template>

<style scoped>
.detail-content-modules{display:grid;gap:17px}.module-anchor{scroll-margin-top:94px}.install-list{margin:0;padding-left:21px}.install-list li{color:rgba(var(--v-theme-on-surface),.72);font-size:13px;line-height:1.9}
.install-list :deep(*){color:inherit!important}
</style>
