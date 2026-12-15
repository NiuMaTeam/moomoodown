<script setup>
import { PhMagnifyingGlass, PhPackage } from '@phosphor-icons/vue'
import { mapCategoryView, mapResourceCard, mapSerialListItem } from '~/utils/apiMappers'
import ForumThreadList from '~/components/category/templates/ForumThreadList.vue'
import GalleryGrid from '~/components/category/templates/GalleryGrid.vue'
import MarketplaceGrid from '~/components/category/templates/MarketplaceGrid.vue'
import MediaResourceList from '~/components/category/templates/MediaResourceList.vue'
import SerialList from '~/components/category/templates/SerialList.vue'
import TextResourceList from '~/components/category/templates/TextResourceList.vue'
import { resolveCategorySearchConfig } from '~/config/category-search'

const route = useRoute()
const router = useRouter()
const { fetchResources } = useResourceApi()
const { fetchCategory, fetchCategoryResources } = useCategoryApi()
const { toastError } = useAppToast()

const queryInput = ref(String(route.query.q || ''))
const items = ref([])
const loading = ref(false)
const total = ref(0)
const totalPages = ref(1)
const categoryData = ref(null)
const loadedCategorySlug = ref('')
const listComponentRegistry = Object.freeze({ marketplace: MarketplaceGrid, gallery: GalleryGrid, serial: SerialList, media: MediaResourceList, forum: ForumThreadList, text: TextResourceList })
const contentTypes = [
  { title: '全部类型', value: '' },
  { title: '资源', value: 'marketplace' },
  { title: '图片', value: 'gallery' },
  { title: '连载内容', value: 'serial' },
  { title: '文章', value: 'article' },
  { title: '帖子', value: 'forum' }
]
const sorts = [
  { title: '最新发布', value: 'latest' },
  { title: '最早发布', value: 'oldest' },
  { title: '推荐优先', value: 'featured' },
  { title: '价格从低到高', value: 'price_asc' },
  { title: '价格从高到低', value: 'price_desc' }
]

const keyword = computed(() => String(route.query.q || '').trim())
const page = computed(() => Math.max(1, Number(route.query.page || 1)))
const type = computed(() => String(route.query.type || ''))
const sort = computed(() => String(route.query.sort || 'latest'))
const categorySlug = computed(() => String(route.query.category || '').trim())
const category = computed(() => categoryData.value ? mapCategoryView(categoryData.value) : null)
const categorySearch = computed(() => category.value
  ? resolveCategorySearchConfig({ icon: category.value.content_type, listConfig: category.value.listConfig }, category.value.listConfig.template)
  : null)
const configuredSorts = computed(() => categorySearch.value?.sorts?.length
  ? categorySearch.value.sorts.map(item => ({ title: item.label, value: item.value }))
  : sorts)
const effectiveSort = computed(() => configuredSorts.value.some(item => item.value === sort.value)
  ? sort.value
  : (categorySearch.value?.defaultSort || configuredSorts.value[0]?.value || 'latest'))
const activeListComponent = computed(() => category.value ? (listComponentRegistry[category.value.listConfig.template] || MarketplaceGrid) : null)
const searchPlaceholder = computed(() => categorySearch.value?.placeholder || (category.value ? `搜索${category.value.title}的标题、作者或标签` : '搜索资源、小说、文章、图片……'))

async function load() {
  if (!keyword.value) { items.value = []; total.value = 0; totalPages.value = 1; return }
  loading.value = true
  try {
    if (categorySlug.value && loadedCategorySlug.value !== categorySlug.value) {
      categoryData.value = await fetchCategory(categorySlug.value)
      loadedCategorySlug.value = categorySlug.value
    } else if (!categorySlug.value) {
      categoryData.value = null
      loadedCategorySlug.value = ''
    }
    if (categorySearch.value?.enabled === false) throw new Error('该分类未启用搜索')
    const requestedSort = effectiveSort.value
    const data = categorySlug.value
      ? await fetchCategoryResources(categorySlug.value, { keyword: keyword.value, page: page.value, pageSize: category.value?.listConfig.pageSize || 20, sort: requestedSort })
      : await fetchResources({ keyword: keyword.value, page: page.value, pageSize: 20, contentType: type.value || undefined, sort: requestedSort })
    const mapper = category.value?.listConfig.template === 'serial' ? mapSerialListItem : mapResourceCard
    items.value = (data?.items || []).map(mapper).filter(Boolean)
    total.value = Number(data?.pagination?.total || 0)
    totalPages.value = Number(data?.pagination?.total_pages || 1)
  } catch (error) {
    toastError(error?.message || '搜索失败，请稍后重试')
    items.value = []
  } finally { loading.value = false }
}

function updateQuery(patch) {
  router.push({ query: { ...route.query, ...patch, page: patch.page || undefined } })
}
function submit() {
  const q = queryInput.value.trim()
  if (!q) return
  router.push({ query: { q, category: categorySlug.value || undefined, type: categorySlug.value ? undefined : (type.value || undefined), sort: sort.value !== 'latest' ? sort.value : undefined } })
}

watch(() => route.query, () => { queryInput.value = keyword.value; load() }, { immediate: true, deep: true })
useSeoMeta({ title: () => keyword.value ? `${keyword.value} - ${category.value?.title || '全站'}搜索结果` : '全站搜索' })
</script>

<template>
  <main class="search-page">
    <VContainer>
      <form class="search-bar" @submit.prevent="submit">
        <PhMagnifyingGlass />
        <input v-model="queryInput" type="search" :placeholder="searchPlaceholder" autofocus>
        <VBtn type="submit" color="primary" elevation="0">搜索</VBtn>
      </form>

      <div v-if="keyword" class="result-toolbar">
        <div><strong>“{{ keyword }}”</strong><span>{{ category ? `在${category.title}中` : '' }}找到 {{ total }} 条结果</span></div>
        <div class="filters">
          <VSelect v-if="!category" :model-value="type" :items="contentTypes" density="compact" variant="outlined" hide-details @update:model-value="updateQuery({ type: $event || undefined })" />
          <VSelect :model-value="effectiveSort" :items="configuredSorts" density="compact" variant="outlined" hide-details @update:model-value="updateQuery({ sort: $event === 'latest' ? undefined : $event })" />
        </div>
      </div>

      <section v-if="loading" class="search-state"><VProgressCircular indeterminate color="primary" /></section>
      <section v-else-if="!keyword" class="search-state"><PhMagnifyingGlass weight="duotone" /><strong>输入关键词开始搜索</strong><span>可以搜索标题和资源简介</span></section>
      <section v-else-if="!items.length" class="search-state"><PhPackage weight="duotone" /><strong>没有找到相关内容</strong><span>试试更短的关键词或切换内容类型</span></section>
      <component v-else-if="category" :is="activeListComponent" :items="items" :category-slug="categorySlug" class="category-results" />
      <section v-else class="result-grid"><ResourceCard v-for="item in items" :key="item.id" :resource="item" :detail-to="item.detailTo" :highlight="keyword" show-description /></section>

      <VPagination v-if="!loading && totalPages > 1" :model-value="page" :length="totalPages" :total-visible="7" class="pagination" @update:model-value="updateQuery({ page: $event })" />
    </VContainer>
  </main>
</template>

<style scoped lang="scss">
.search-page{min-height:calc(100vh - 240px);padding:34px 0 56px}.search-bar{display:flex;width:min(760px,100%);height:54px;margin:0 auto;padding:0 7px 0 17px;align-items:center;gap:11px;border:1px solid rgba(var(--v-theme-on-surface),.1);border-radius:14px;background:rgb(var(--v-theme-surface));box-shadow:0 10px 28px rgba(30,45,68,.07)}.search-bar>svg{width:21px;height:21px;color:rgb(var(--v-theme-primary))}.search-bar input{min-width:0;flex:1;border:0;outline:0;background:transparent;color:inherit;font-size:14px}.result-toolbar{display:flex;margin:28px 0 16px;align-items:center;justify-content:space-between;gap:16px}.result-toolbar>div:first-child{display:flex;align-items:baseline;gap:8px}.result-toolbar strong{font-size:17px}.result-toolbar span{color:rgba(var(--v-theme-on-surface),.48);font-size:11px}.filters{display:grid;width:330px;grid-template-columns:1fr 1fr;gap:8px}.filters :deep(.v-field){font-size:11px}.result-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px}.search-state{display:grid;min-height:390px;place-items:center;align-content:center;color:rgba(var(--v-theme-on-surface),.42);gap:9px}.search-state>svg{width:78px;height:78px;color:rgba(var(--v-theme-primary),.22)}.search-state strong{color:rgba(var(--v-theme-on-surface),.68);font-size:14px}.search-state span{font-size:11px}.pagination{margin-top:28px}@media(max-width:1000px){.result-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:700px){.search-page{padding-top:18px}.result-toolbar{align-items:stretch;flex-direction:column}.filters{width:100%}.result-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.search-bar{height:48px}.search-bar :deep(.v-btn){height:36px}}
</style>
