<script setup>
import { useNotificationStore } from '@/stores/notification'
import { detailTemplates, listTemplates, normalizeDetailTemplate, normalizeListTemplate } from './config/categoryTemplates'
import CategoryFormDrawer from './components/CategoryFormDrawer.vue'
import { createCategory, deleteCategory, getCategories, getCategory, getCategoryPageConfig, getCategoryTree, saveCategoryPageConfig, updateCategory } from '@/api/categories'
import { getApiError } from '@/api/http'

const notification = useNotificationStore()
const defaultFilters = () => ({ keyword: '', status: 'all', listTemplate: 'all' })
const filters = ref(defaultFilters())
const appliedFilters = ref(defaultFilters())
const page = ref(1)
const itemsPerPage = ref(10)
const totalItems = ref(0)
const loading = ref(false)
const drawer = ref(false)
const editingId = ref(null)
const editing = ref(null)
const deleteDialog = ref(false)
const deleting = ref(null)
const categories = ref([])
const parentTree = ref([])
let loadSeq = 0

const searchFields = computed(() => [
  { key: 'keyword', type: 'text', label: '分类名称', placeholder: '请输入名称或分类标识', icon: 'mdi-magnify' },
  { key: 'status', type: 'select', label: '分类状态', items: [{ title: '全部状态', value: 'all' }, { title: '已启用', value: 'enabled' }, { title: '已停用', value: 'disabled' }] },
  { key: 'listTemplate', type: 'select', label: '列表模板', items: [{ title: '全部模板', value: 'all' }, ...listTemplates] },
])

const headers = [
  { title: '分类名称', key: 'name', sortable: false },
  { title: '访问路径', key: 'slug', sortable: false },
  { title: '列表模板', key: 'listTemplate', sortable: false },
  { title: '详情模板', key: 'detailTemplate', sortable: false },
  { title: '资源数量', key: 'count', align: 'end' },
  { title: '状态', key: 'status', align: 'center', sortable: false },
  { title: '排序', key: 'sort', align: 'center' },
  { title: '操作', key: 'actions', align: 'end', sortable: false },
]

const templateMap = items => Object.fromEntries(items.map(item => [item.value, item]))
const listMap = templateMap(listTemplates)
const detailMap = templateMap(detailTemplates)

const parentOptions = computed(() => parentTree.value.filter(item => item.id !== editing.value?.id))

function buildListParams() {
  const f = appliedFilters.value
  const params = {
    page: page.value,
    page_size: itemsPerPage.value < 0 ? 100 : itemsPerPage.value,
  }
  const keyword = String(f.keyword || '').trim()
  if (keyword) params.name = keyword
  if (f.status === 'enabled') params.status = 1
  if (f.status === 'disabled') params.status = 0
  if (f.listTemplate && f.listTemplate !== 'all') params.list_template = f.listTemplate
  return params
}

function openCreate() {
  editing.value = null
  drawer.value = true
}

function search() {
  appliedFilters.value = { ...filters.value }
  if (page.value !== 1) {
    page.value = 1
    return
  }
  loadCategories()
}

function resetSearch() {
  filters.value = defaultFilters()
  appliedFilters.value = defaultFilters()
  if (page.value !== 1) {
    page.value = 1
    return
  }
  loadCategories()
}

function parseConfig(value) {
  if (!value) return {}
  if (typeof value === 'object') return value
  try { return JSON.parse(value) || {} } catch { return {} }
}

function mapCategory(item) {
  const pageConfig = item.page_config || {}
  const listConfig = parseConfig(pageConfig.list_config || item.category_display_config?.list_config)
  const detailConfig = parseConfig(pageConfig.detail_config || item.category_display_config?.detail_config)
  const searchConfig = parseConfig(pageConfig.search || listConfig.search)
  return {
    id: item.id,
    name: item.name,
    slug: item.slug,
    parentId: item.parent_id ?? null,
    contentType: item.content_type || 'marketplace',
    description: item.description || '',
    status: Number(item.status) === 1,
    sort: Number(item.sort || 0),
    listTemplate: normalizeListTemplate(pageConfig.list_template || item.list_template || listConfig.list_template || 'marketplace'),
    detailTemplate: normalizeDetailTemplate(pageConfig.detail_template || item.detail_template || detailConfig.detail_template || item.content_type || 'marketplace'),
    readerMode: pageConfig.reader_mode || item.reader_mode || detailConfig.reader_mode || '',
    contentMode: pageConfig.content_mode || item.content_mode || detailConfig.content_mode || '',
    loadMode: String(pageConfig.load_mode || 'pagination').replaceAll('_', '-'),
    pageSize: Number(pageConfig.page_size || item.category_display_config?.page_size || 20),
    showCount: Boolean(Number(pageConfig.show_count ?? listConfig.show_count ?? 1)),
    allowSubmit: Boolean(Number(pageConfig.allow_submit ?? detailConfig.allow_submit ?? 0)),
    searchEnabled: searchConfig.enabled !== false,
    searchPlaceholder: searchConfig.placeholder || '',
    searchFields: Array.isArray(searchConfig.fields) && searchConfig.fields.length ? searchConfig.fields : ['title', 'summary'],
    searchSorts: Array.isArray(searchConfig.sorts) && searchConfig.sorts.length ? searchConfig.sorts : ['latest', 'featured'],
    searchDefaultSort: searchConfig.default_sort || 'latest',
    searchIncludeChildren: Boolean(searchConfig.include_children),
    seoTitle: item.seo_title || '',
    seoKeywords: item.seo_keywords || '',
    seoDescription: item.seo_description || '',
    isNavigation: Boolean(Number(item.is_navigation ?? 1)),
    isFeatured: Boolean(Number(item.is_featured ?? 0)),
    count: Number(item.resource_count ?? item.resources_count ?? item.count ?? 0),
  }
}

function flattenTree(nodes, level = 0) {
  return (nodes || []).flatMap(node => [
    { id: node.id, name: `${'　'.repeat(level)}${level ? '└ ' : ''}${node.name}` },
    ...flattenTree(node.children, level + 1),
  ])
}

async function loadParentTree() {
  try {
    const tree = await getCategoryTree()
    parentTree.value = flattenTree(Array.isArray(tree) ? tree : (tree?.items || tree?.tree || []))
  } catch {
    // 父级树失败不阻断列表
  }
}

async function loadCategories(showFeedback = false) {
  const seq = ++loadSeq
  loading.value = true
  try {
    const result = await getCategories(buildListParams())
    if (seq !== loadSeq) return
    const rows = Array.isArray(result) ? result : (result?.items || result?.list || result?.rows || [])
    const pagination = result?.pagination || {}
    categories.value = rows.map(mapCategory)
    totalItems.value = Number(pagination.total ?? rows.length)
    if (showFeedback) notification.success('分类数据已刷新')
  } catch (error) {
    if (seq !== loadSeq) return
    notification.error(getApiError(error, '分类数据加载失败'))
  } finally {
    if (seq === loadSeq) loading.value = false
  }
}

async function refresh() {
  await Promise.all([loadCategories(true), loadParentTree()])
}

async function openEdit(item) {
  if (editingId.value) return
  editingId.value = item.id
  try {
    const detail = await getCategory(item.id)
    let pageConfig = detail?.page_config
    if (!pageConfig) pageConfig = await getCategoryPageConfig(item.id)
    editing.value = mapCategory({ ...(detail?.category || detail), page_config: pageConfig })
    drawer.value = true
  } catch (error) {
    notification.error(getApiError(error, '分类详情加载失败'))
  } finally {
    editingId.value = null
  }
}

function toBasePayload(payload) {
  return {
    name: payload.name,
    slug: payload.slug || '',
    content_type: payload.contentType || 'marketplace',
    description: payload.description || '',
    parent_id: payload.parentId || null,
    status: payload.status ? 1 : 0,
    is_navigation: payload.isNavigation === false ? 0 : 1,
    is_featured: payload.isFeatured ? 1 : 0,
    sort: Number(payload.sort || 0),
    seo_title: payload.seoTitle || '',
    seo_keywords: payload.seoKeywords || '',
    seo_description: payload.seoDescription || '',
  }
}

function toPageConfigPayload(payload) {
  return {
    list_template: payload.listTemplate,
    detail_template: payload.detailTemplate,
    reader_mode: payload.readerMode || undefined,
    content_mode: payload.contentMode || undefined,
    load_mode: String(payload.loadMode || 'pagination').replaceAll('-', '_'),
    page_size: Number(payload.pageSize || 20),
    show_count: payload.showCount ? 1 : 0,
    allow_submit: payload.allowSubmit ? 1 : 0,
    search_enabled: payload.searchEnabled ? 1 : 0,
    search_placeholder: payload.searchPlaceholder || '',
    search_fields: payload.searchFields || [],
    search_sorts: payload.searchSorts || [],
    search_default_sort: payload.searchDefaultSort || 'latest',
    search_include_children: payload.searchIncludeChildren ? 1 : 0,
  }
}

async function saveCategory(payload) {
  try {
    const saved = payload.id
      ? await updateCategory(payload.id, toBasePayload(payload))
      : await createCategory(toBasePayload(payload))
    const categoryId = payload.id || saved?.id || saved?.category?.id
    if (!categoryId) throw new Error('后端未返回分类 ID，页面配置无法保存')
    await saveCategoryPageConfig(categoryId, toPageConfigPayload(payload))
    notification.success(payload.id ? '分类配置已更新' : '分类创建成功')
    drawer.value = false
    await Promise.all([loadCategories(), loadParentTree()])
  } catch (error) {
    notification.error(getApiError(error, '分类保存失败'))
  }
}

async function duplicate(item) {
  await saveCategory({ ...item, id: null, name: `${item.name} 副本`, slug: `${item.slug}-copy`, status: false })
}

async function confirmDelete() {
  if (!deleting.value?.id) return
  try {
    await deleteCategory(deleting.value.id)
    deleteDialog.value = false
    notification.success('分类已删除')
    deleting.value = null
    await Promise.all([loadCategories(), loadParentTree()])
  } catch (error) {
    notification.error(getApiError(error, '分类删除失败'))
  }
}

function askDelete(item) {
  deleting.value = item
  deleteDialog.value = true
}

async function toggleStatus(item, value) {
  try {
    await updateCategory(item.id, { status: value ? 1 : 0 })
    notification.success(value ? '分类已启用' : '分类已停用')
  } catch (error) {
    item.status = !value
    notification.error(getApiError(error, '状态更新失败'))
  }
}

watch([page, itemsPerPage], () => {
  loadCategories()
})

onMounted(async () => {
  await Promise.all([loadCategories(), loadParentTree()])
})
</script>

<template>
  <div class="category-page">
    <AppDataTablePage
      v-model:filters="filters"
      v-model:page="page"
      v-model:items-per-page="itemsPerPage"
      :search-fields="searchFields"
      search-description="根据分类名称、状态和列表模板筛选"
      :headers="headers"
      :items="categories"
      :total-items="totalItems"
      :loading="loading"
      table-title="分类列表"
      create-text="新建分类"
      show-select
      @search="search"
      @reset="resetSearch"
      @create="openCreate"
      @refresh="refresh"
    >
      <template #item.name="{ item }">
        <div class="category-name">
          <span class="category-name__mark"><VIcon icon="mdi-folder-outline" size="18" /></span>
          <div><strong>{{ item.name }}</strong><small>{{ item.description }}</small></div>
        </div>
      </template>
      <template #item.slug="{ item }"><code>/category/{{ item.slug }}</code></template>
      <template #item.listTemplate="{ item }"><VChip size="small" variant="tonal" color="primary" :prepend-icon="listMap[item.listTemplate]?.icon">{{ listMap[item.listTemplate]?.title || item.listTemplate }}</VChip></template>
      <template #item.detailTemplate="{ item }"><VChip size="small" variant="outlined" :prepend-icon="detailMap[item.detailTemplate]?.icon">{{ detailMap[item.detailTemplate]?.title || item.detailTemplate }}</VChip></template>
      <template #item.count="{ item }"><span class="resource-count">{{ item.count.toLocaleString() }}</span></template>
      <template #item.status="{ item }">
        <div class="status-cell">
          <VSwitch v-model="item.status" color="success" density="compact" hide-details @update:model-value="toggleStatus(item, $event)" />
        </div>
      </template>
      <template #item.actions="{ item }">
        <div class="row-actions">
          <VBtn icon="mdi-pencil-outline" variant="text" size="small" title="编辑" :loading="editingId === item.id" @click="openEdit(item)" />
          <VMenu location="bottom end">
            <template #activator="{ props }"><VBtn v-bind="props" icon="mdi-dots-horizontal" variant="text" size="small" /></template>
            <VList density="compact" min-width="150" class="action-menu">
              <VListItem title="复制分类" prepend-icon="mdi-content-copy" @click="duplicate(item)" />
              <VListItem title="前台预览" prepend-icon="mdi-open-in-new" />
              <VDivider />
              <VListItem title="删除分类" prepend-icon="mdi-delete-outline" class="text-error" @click="askDelete(item)" />
            </VList>
          </VMenu>
        </div>
      </template>
    </AppDataTablePage>

    <CategoryFormDrawer v-model="drawer" :category="editing" :parent-options="parentOptions" @save="saveCategory" />
    <VDialog v-model="deleteDialog" width="420">
      <VCard class="delete-card">
        <VIcon icon="mdi-alert-circle-outline" color="error" size="34" />
        <h3>删除分类</h3>
        <p>确定删除“{{ deleting?.name }}”吗？若分类下仍有资源，请先处理归属后再删除。</p>
        <div><VBtn variant="text" @click="deleteDialog = false">取消</VBtn><VBtn color="error" @click="confirmDelete">确认删除</VBtn></div>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.category-page{height:100%;min-height:0;padding:12px 0;overflow:hidden}.category-name{display:flex;min-width:180px;align-items:center;gap:10px}.category-name>span{display:grid;width:34px;height:34px;place-items:center;border-radius:8px;background:rgba(var(--v-theme-primary),.08);color:rgb(var(--v-theme-primary));flex:none}.category-name>div{display:grid}.category-name strong{font-size:var(--admin-font-md);font-weight:600}.category-name small{max-width:180px;margin-top:2px;color:var(--admin-muted);font-size:var(--admin-font-xs);overflow:hidden;text-overflow:ellipsis}.category-page code{padding:4px 6px;border-radius:5px;background:rgb(var(--v-theme-background));color:var(--admin-muted);font-family:inherit;font-size:var(--admin-font-xs)}.resource-count{font-variant-numeric:tabular-nums}.status-cell{display:flex;justify-content:center;align-items:center}.row-actions{display:flex;justify-content:flex-end}.action-menu{padding:5px;border:1px solid var(--admin-border)}.action-menu :deep(.v-list-item){min-height:34px;border-radius:6px;font-size:var(--admin-font-sm)}.delete-card{padding:24px;text-align:center}.delete-card>.v-icon{margin:auto}.delete-card h3{margin:12px 0 0;color:var(--admin-heading);font-size:var(--admin-font-lg)}.delete-card p{margin:8px 0 20px;color:var(--admin-muted);font-size:var(--admin-font-sm);line-height:var(--admin-line-normal)}.delete-card>div{display:flex;justify-content:center;gap:8px}@media(max-width:700px){.category-page{height:auto;overflow:visible}}
</style>
