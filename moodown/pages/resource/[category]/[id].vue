<script setup>
import ArticleDetail from '~/components/resource/detail/templates/ArticleDetail.vue'
import GalleryDetail from '~/components/resource/detail/templates/GalleryDetail.vue'
import MarketplaceDetail from '~/components/resource/detail/templates/MarketplaceDetail.vue'
import SerialDetail from '~/components/resource/detail/templates/SerialDetail.vue'

const templates = Object.freeze({
  marketplace: MarketplaceDetail,
  gallery: GalleryDetail,
  serial: SerialDetail,
  article: ArticleDetail
})

const route = useRoute()
const { fetchResource, fetchResources, fetchChapters, recordView } = useResourceApi()
const { getVisitorKey } = useVisitorKey()
const { isDark } = useThemeMode()

const categorySlug = computed(() => String(route.params.category || ''))
const resourceId = computed(() => Number(route.params.id || 0))
const statsOverride = ref(null)

const { data: detail, error: detailError } = await useAsyncData(
  () => `resource-detail-${resourceId.value}`,
  () => fetchResource(resourceId.value),
  freshAsyncDataOptions({ watch: [resourceId] })
)

watch(resourceId, () => {
  statsOverride.value = null
})

if (detailError.value || !detail.value) {
  throwPageError(detailError.value || { code: 40401, message: '资源不存在' }, '资源不存在')
}

const { data: chaptersPayload } = await useAsyncData(
  () => `resource-chapters-${resourceId.value}`,
  async () => {
    const template = normalizeDetailTemplate(
      detail.value?.detail_template,
      detail.value?.content_type
    )
    if (template !== 'serial' && !detail.value?.serial) {
      return { chapters: [] }
    }
    try {
      return await fetchChapters(resourceId.value)
    } catch {
      return { chapters: [] }
    }
  },
  freshAsyncDataOptions({ watch: [resourceId] })
)

const category = computed(() => {
  const raw = detail.value?.category || {}
  // 分类装修（main_widgets / sidebar_widgets）来自资源详情里的 category 字段
  return mapCategoryView({
    ...raw,
    name: raw.name || '资源',
    slug: raw.slug || categorySlug.value,
    content_type: raw.content_type || detail.value?.content_type,
    list_template: raw.list_template || detail.value?.detail_template,
    detail_template: raw.detail_template || detail.value?.detail_template,
    reader_mode: raw.reader_mode || detail.value?.reader_mode,
    content_mode: raw.content_mode || detail.value?.content_mode,
    page_size: raw.page_size || 20,
    load_mode: raw.load_mode || 'pagination',
    main_widgets: raw.main_widgets || raw.mainWidgets,
    sidebar_widgets: raw.sidebar_widgets || raw.sidebarWidgets
  })
})

const item = computed(() => {
  const mapped = mapResourceDetailItem(detail.value, chaptersPayload.value?.chapters || [])
  if (!mapped) return null
  if (!statsOverride.value) return mapped
  return { ...mapped, ...statsOverride.value }
})

const onStatsUpdate = (stats = {}) => {
  statsOverride.value = {
    ...(statsOverride.value || {}),
    likes: stats.likes,
    favorites: stats.favorites,
    shares: stats.shares,
    liked: stats.liked,
    favorited: stats.favorited
  }
  if (detail.value) {
    detail.value = {
      ...detail.value,
      like_count: stats.likes,
      favorite_count: stats.favorites,
      share_count: stats.shares,
      liked: stats.liked,
      favorited: stats.favorited
    }
  }
}

onMounted(async () => {
  if (!resourceId.value) return
  try {
    const result = await recordView(resourceId.value, getVisitorKey())
    if (result?.view_count == null) return
    statsOverride.value = {
      ...(statsOverride.value || {}),
      views: Number(result.view_count)
    }
    if (detail.value) {
      detail.value = { ...detail.value, view_count: Number(result.view_count) }
    }
  } catch {
    // 浏览统计失败不影响详情阅读
  }
})

const previewConfig = computed(() => {
  if (!import.meta.dev) return null
  const source = route.query.templatePreview
  if (!source || Array.isArray(source)) return null
  try {
    return JSON.parse(source)?.detailConfig || null
  } catch {
    return null
  }
})

const detailConfig = computed(() => {
  const base = category.value?.detailConfig || {}
  return {
    ...base,
    // 组件模板：资源覆盖 > 分类装修
    template: normalizeDetailTemplate(
      detail.value?.detail_template || base.template,
      detail.value?.content_type || category.value?.content_type
    ),
    contentMode: detail.value?.content_mode || base.contentMode || '',
    readerMode: detail.value?.reader_mode || base.readerMode || null,
    mainWidgets: base.mainWidgets || [],
    sidebarWidgets: base.sidebarWidgets || [],
    ...(previewConfig.value || {})
  }
})

const detailComponent = computed(() =>
  templates[detailConfig.value.template] || MarketplaceDetail
)

// 评论总开关开启并且当前资源允许评论时，不能再被详情装修遗漏的
// comments 组件隐藏；关闭发表评论后，已有评论仍保留展示。
const allowComment = computed(() =>
  Number(item.value?.allow_comment ?? detail.value?.allow_comment ?? 0) === 1
)
const showComments = computed(() =>
  allowComment.value
  || Number(item.value?.comments || detail.value?.comment_count || 0) > 0
  || detailConfig.value.sections?.includes('comments')
)

const { data: relatedPayload } = await useAsyncData(
  () => `resource-related-${resourceId.value}`,
  async () => {
    const categoryId = detail.value?.primary_category_id || detail.value?.category?.id
    if (!categoryId) return { items: [] }
    try {
      return await fetchResources({
        page: 1,
        pageSize: 5,
        primaryCategoryId: categoryId,
        sort: 'latest'
      })
    } catch {
      return { items: [] }
    }
  },
  freshAsyncDataOptions({ watch: [resourceId] })
)

const related = computed(() =>
  (relatedPayload.value?.items || [])
    .filter(entry => Number(entry.id) !== resourceId.value)
    .slice(0, 4)
    .map(entry => mapResourceCard(entry))
    .filter(Boolean)
)

const resolvedCategorySlug = computed(() =>
  detail.value?.category?.slug || categorySlug.value || 'r'
)

if (import.meta.client && detail.value?.category?.slug && categorySlug.value === 'r') {
  navigateTo(`/resource/${detail.value.category.slug}/${resourceId.value}`, { replace: true })
}

useSeoMeta({
  title: () => detail.value?.seo_title || `${item.value?.title || ''} - Moodown`,
  description: () => detail.value?.seo_description || item.value?.description || category.value?.description || ''
})
</script>

<template>
  <main class="detail-page" :class="{ 'is-dark': isDark }">
    <VContainer>
      <VBreadcrumbs
        :items="[
          { title: '首页', to: '/' },
          { title: category.title, to: `/category/${resolvedCategorySlug}` },
          { title: item.title, disabled: true }
        ]"
        class="breadcrumbs"
      />

      <component
        :is="detailComponent"
        :item="item"
        :category="category"
        :config="detailConfig"
        :related="related"
        :category-slug="resolvedCategorySlug"
        @update:stats="onStatsUpdate"
      />

      <DetailComments
        v-if="showComments"
        id="detail-comments"
        :resource-id="resourceId"
        :count="item.comments || 0"
        :allow-comment="allowComment"
        class="detail-section"
      />

      <section
        v-if="!['serial', 'marketplace'].includes(detailConfig.template)
          && detailConfig.sections?.includes('related')
          && related.length"
        class="related detail-section"
      >
        <div class="section-heading">
          <h2>相关推荐</h2>
          <NuxtLink :to="`/category/${resolvedCategorySlug}`">
            返回{{ category.title }}列表
          </NuxtLink>
        </div>

        <div class="related-grid">
          <NuxtLink
            v-for="entry in related"
            :key="entry.id"
            :to="entry.detailTo || `/resource/${resolvedCategorySlug}/${entry.id}`"
          >
            <VImg v-if="entry.image" :src="entry.image" cover />
            <div>
              <strong>{{ entry.title }}</strong>
              <span>{{ entry.description || category.description }}</span>
            </div>
          </NuxtLink>
        </div>
      </section>
    </VContainer>
  </main>
</template>

<style scoped>
.detail-page { padding: 10px 0 48px; overflow: visible; }
.detail-page.is-dark{--v-theme-background:13,17,24;--v-theme-surface:21,27,36;--v-theme-surface-variant:39,49,63;--v-theme-on-surface:232,237,244;--v-theme-on-background:232,237,244;--v-theme-primary:96,165,250;color:rgb(var(--v-theme-on-surface))}
.detail-page.is-dark :deep(.breadcrumbs){color:rgba(var(--v-theme-on-surface),.58)}
.detail-page :deep(.v-container) { overflow: visible; }
.breadcrumbs { padding: 10px 0 16px; color: #7d8693; font-size: 12px; }
.detail-section { margin-top: 18px; }
.related { padding: 22px; border: 1px solid #e4e8ee; border-radius: 12px; background: #fff; }
.section-heading { display: flex; margin-bottom: 15px; align-items: center; justify-content: space-between; }
.section-heading h2 { margin: 0; font-size: 18px; }
.section-heading a { color: rgb(var(--v-theme-primary)); font-size: 12px; }
.related-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
.related-grid > a { overflow: hidden; border: 1px solid #e7eaf0; border-radius: 9px; color: #252b34; }
.related-grid .v-img { aspect-ratio: 16 / 9; background: #edf0f4; }
.related-grid div { display: grid; padding: 10px; gap: 5px; }
.related-grid strong,
.related-grid span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.related-grid strong { font-size: 13px; }
.related-grid span { color: #8a929e; font-size: 10px; }

@media (max-width: 800px) {
  .related-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .breadcrumbs { overflow: hidden; white-space: nowrap; }
}
</style>
