<script setup>
import { resolveCategorySearchConfig } from '~/config/category-search'
import ForumThreadList from '~/components/category/templates/ForumThreadList.vue'
import GalleryGrid from '~/components/category/templates/GalleryGrid.vue'
import MarketplaceGrid from '~/components/category/templates/MarketplaceGrid.vue'
import MediaResourceList from '~/components/category/templates/MediaResourceList.vue'
import SerialList from '~/components/category/templates/SerialList.vue'
import TextResourceList from '~/components/category/templates/TextResourceList.vue'

const listComponentRegistry = Object.freeze({
  marketplace: MarketplaceGrid,
  gallery: GalleryGrid,
  serial: SerialList,
  media: MediaResourceList,
  forum: ForumThreadList,
  text: TextResourceList
})

const route = useRoute()
const { fetchCategory, fetchCategoryResources } = useCategoryApi()

const slug = computed(() => String(route.params.slug || ''))
const keyword = ref('')
const sort = ref('latest')
const page = ref(1)
const filtersOpen = ref(false)
const activeFilters = ref({ values: {}, switches: {}, direction: 'desc' })
const loadingMore = ref(false)
const accumulated = ref([])

const apiSort = computed(() => {
  if (['popular', 'featured', 'likes', 'favorites', 'comments', 'rating', 'created', 'price_asc', 'price_desc', 'oldest'].includes(sort.value)) {
    return sort.value
  }
  return 'latest'
})

const { data: categoryPayload, error: categoryError } = await useAsyncData(
  () => `category-meta-${slug.value}`,
  () => fetchCategory(slug.value),
  freshAsyncDataOptions({ watch: [slug] })
)

if (categoryError.value || !categoryPayload.value) {
  throwPageError(categoryError.value || { code: 40401, message: '分类不存在' }, '分类不存在')
}

const category = computed(() => {
  const mapped = mapCategoryView(categoryPayload.value)
  if (!mapped) return null
  mapped.listConfig.search = resolveCategorySearchConfig({
    icon: mapped.content_type,
    listConfig: mapped.listConfig
  }, mapped.listConfig.template)
  return mapped
})

const listConfig = computed(() => category.value?.listConfig || {
  template: 'marketplace',
  loadMode: 'pagination',
  pageSize: 20,
  search: resolveCategorySearchConfig({}, 'marketplace')
})

const listComponent = computed(() => listComponentRegistry[listConfig.value.template] || MarketplaceGrid)

const queryKey = computed(() => [
  slug.value,
  page.value,
  keyword.value,
  apiSort.value,
  listConfig.value.pageSize,
  listConfig.value.loadMode
].join('|'))

const { data: listPayload, pending: listPending } = await useAsyncData(
  () => `category-resources-${queryKey.value}`,
  () => fetchCategoryResources(slug.value, {
    page: listConfig.value.loadMode === 'pagination' ? page.value : 1,
    pageSize: listConfig.value.pageSize,
    keyword: keyword.value.trim() || undefined,
    sort: apiSort.value
  }),
  freshAsyncDataOptions({ watch: [queryKey] })
)

watch(listPayload, (payload) => {
  if (!payload) return
  if (listConfig.value.loadMode === 'pagination' || page.value <= 1) {
    accumulated.value = payload.items || []
  }
}, { immediate: true })

const total = computed(() => Number(listPayload.value?.pagination?.total || category.value?.resource_count || 0))
const pageCount = computed(() => Math.max(1, Number(listPayload.value?.pagination?.total_pages || 1)))

const displayedItems = computed(() => {
  const mapper = listConfig.value.template === 'serial' ? mapSerialListItem : mapResourceCard
  return accumulated.value.map(item => mapper(item)).filter(Boolean)
})

const hasMore = computed(() => {
  if (listConfig.value.loadMode === 'pagination') return false
  return accumulated.value.length < total.value
})

const loadMore = async () => {
  if (!hasMore.value || loadingMore.value) return
  loadingMore.value = true
  try {
    const nextPage = Math.floor(accumulated.value.length / listConfig.value.pageSize) + 1
    const result = await fetchCategoryResources(slug.value, {
      page: nextPage,
      pageSize: listConfig.value.pageSize,
      keyword: keyword.value.trim() || undefined,
      sort: apiSort.value
    })
    accumulated.value = [...accumulated.value, ...(result.items || [])]
  } finally {
    loadingMore.value = false
  }
}

const resetLoading = () => {
  page.value = 1
}

const applyMobileFilters = payload => {
  sort.value = payload.sort
  activeFilters.value = {
    values: payload.values,
    switches: payload.switches,
    direction: payload.direction
  }
}

watch(slug, () => {
  accumulated.value = []
  keyword.value = ''
  sort.value = 'latest'
  activeFilters.value = { values: {}, switches: {}, direction: 'desc' }
  resetLoading()
})

watch([keyword, sort], () => {
  resetLoading()
})

useSeoMeta({
  title: () => `${category.value?.title || ''}资源 - Moodown`,
  description: () => category.value?.description || ''
})
</script>

<template>
  <main class="category-page">
    <VContainer>
      <VCard class="category-control-card" rounded="lg" elevation="0">
        <CategoryHero
          :category="category"
          :count="total"
          @update:keyword="keyword = $event"
          @open-filters="filtersOpen = true"
        />
        <CategoryToolbar
          :config="listConfig.search"
          @update:sort="sort = $event"
          @update:filters="activeFilters = $event"
        />
      </VCard>

      <component
        :is="listComponent"
        :items="displayedItems"
        :category-slug="slug"
        v-bind="listConfig.template === 'serial' ? { coverRatio: category.coverRatio || '2 / 3' } : {}"
      />

      <div v-if="!listPending && !displayedItems.length" class="empty-state">
        没有找到相关资源，换个关键词试试。
      </div>

      <CategoryPagination
        v-if="displayedItems.length && listConfig.loadMode === 'pagination'"
        v-model:page="page"
        :pages="pageCount"
      />
      <CategoryLoadControl
        v-else-if="displayedItems.length"
        :mode="listConfig.loadMode"
        :has-more="hasMore"
        :loading="loadingMore"
        @load-more="loadMore"
      />
    </VContainer>
    <MobileFilterDrawer
      v-model="filtersOpen"
      :config="listConfig.search"
      @apply="applyMobileFilters"
    />
  </main>
</template>

<style scoped lang="scss">
.category-page {
  padding-top: 18px;
}

.category-control-card {
  position: relative;
  overflow: hidden;
  margin-bottom: 30px;
  border: 1px solid #e0e6ef;
  background:
    radial-gradient(circle at 1px 1px, rgba(59, 130, 246, .055) 1px, transparent 1.2px) 0 0 / 17px 17px,
    radial-gradient(circle at 92% 8%, rgba(255, 137, 187, .14), transparent 21%),
    radial-gradient(circle at 82% 92%, rgba(67, 207, 215, .11), transparent 23%),
    linear-gradient(118deg, rgba(255, 255, 255, .98), rgba(246, 249, 255, .97) 68%, rgba(255, 248, 252, .97));
  box-shadow: 0 10px 30px rgba(39, 53, 75, .055) !important;
}

.empty-state {
  padding: 72px 20px;
  border-radius: 16px;
  background: rgba(255, 255, 255, 0.8);
  color: #858b95;
  text-align: center;
}

@media (max-width: 600px) {
  .category-page {
    padding-top: 12px;
  }

  .category-control-card {
    margin-bottom: 20px;
  }
}
</style>
