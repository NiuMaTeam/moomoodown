<script setup>
import { useNotificationStore } from '@/stores/notification'
import { deleteBanner, getBanners, updateBannerStatus } from '@/api/banners'
import { getApiError } from '@/api/http'
import BannerFormDrawer from './components/BannerFormDrawer.vue'
import { BANNER_STATUS_FILTERS, positionLabel, targetTypeLabel } from './config/bannerOptions'

const notification = useNotificationStore()
const defaultFilters = () => ({ keyword: '', status: 'all', position: 'all' })
const filters = ref(defaultFilters())
const appliedFilters = ref(defaultFilters())
const page = ref(1)
const itemsPerPage = ref(20)
const totalItems = ref(0)
const loading = ref(false)
const items = ref([])
const drawer = ref(false)
const editing = ref(null)
const deleteDialog = ref(false)
const deleting = ref(null)
let loadSeq = 0

const searchFields = computed(() => [
  { key: 'keyword', type: 'text', label: '搜索', placeholder: '标题 / 副标题', icon: 'mdi-magnify' },
  { key: 'status', type: 'select', label: '状态', items: BANNER_STATUS_FILTERS },
  {
    key: 'position',
    type: 'select',
    label: '位置',
    items: [
      { title: '全部位置', value: 'all' },
      { title: '首页', value: 'home' },
      { title: '分类页', value: 'category' },
      { title: '资源页', value: 'resource' },
      { title: '用户中心', value: 'user_center' },
    ],
  },
])

const headers = [
  { title: 'Banner', key: 'banner', sortable: false },
  { title: '位置', key: 'position', sortable: false },
  { title: '跳转', key: 'target', sortable: false },
  { title: '排序', key: 'sort', align: 'center', sortable: false },
  { title: '状态', key: 'status', align: 'center', sortable: false },
  { title: '操作', key: 'actions', align: 'end', sortable: false },
]

function buildListParams() {
  const f = appliedFilters.value
  const params = {
    page: page.value,
    page_size: itemsPerPage.value < 0 ? 100 : itemsPerPage.value,
  }
  const keyword = String(f.keyword || '').trim()
  if (keyword) params.keyword = keyword
  if (f.status && f.status !== 'all') params.status = Number(f.status)
  if (f.position && f.position !== 'all') params.position = f.position
  return params
}

async function loadItems(showFeedback = false) {
  const seq = ++loadSeq
  loading.value = true
  try {
    const result = await getBanners(buildListParams())
    if (seq !== loadSeq) return
    const rows = Array.isArray(result) ? result : (result?.items || [])
    items.value = rows
    totalItems.value = Number(result?.pagination?.total ?? rows.length)
    if (showFeedback) notification.success('Banner 已刷新')
  } catch (error) {
    if (seq !== loadSeq) return
    notification.error(getApiError(error, 'Banner 加载失败'))
  } finally {
    if (seq === loadSeq) loading.value = false
  }
}

function search() {
  appliedFilters.value = { ...filters.value }
  if (page.value !== 1) { page.value = 1; return }
  loadItems()
}

function resetSearch() {
  filters.value = defaultFilters()
  appliedFilters.value = defaultFilters()
  if (page.value !== 1) { page.value = 1; return }
  loadItems()
}

function openCreate() {
  editing.value = null
  drawer.value = true
}

function openEdit(item) {
  editing.value = item
  drawer.value = true
}

function askDelete(item) {
  deleting.value = item
  deleteDialog.value = true
}

async function toggleStatus(item, enabled) {
  const next = enabled ? 1 : 0
  const prev = item.status
  item.status = next
  try {
    Object.assign(item, await updateBannerStatus(item.id, next))
  } catch (error) {
    item.status = prev
    notification.error(getApiError(error, '状态更新失败'))
  }
}

async function confirmDelete() {
  try {
    await deleteBanner(deleting.value.id)
    deleteDialog.value = false
    notification.success('已删除')
    await loadItems()
  } catch (error) {
    notification.error(getApiError(error, '删除失败'))
  }
}

watch([page, itemsPerPage], () => loadItems())
onMounted(loadItems)
</script>

<template>
  <div class="banner-page">
    <AppDataTablePage
      v-model:filters="filters"
      v-model:page="page"
      v-model:items-per-page="itemsPerPage"
      :search-fields="searchFields"
      search-description="管理首页与各频道 Banner"
      :headers="headers"
      :items="items"
      :total-items="totalItems"
      :loading="loading"
      table-title="Banner 列表"
      create-text="新建 Banner"
      @search="search"
      @reset="resetSearch"
      @refresh="loadItems(true)"
      @create="openCreate"
    >
      <template #item.banner="{ item }">
        <div class="banner-cell">
          <div class="thumb" :class="{ empty: !item.image_url }">
            <img v-if="item.image_url" :src="item.image_url" :alt="item.title">
            <VIcon v-else icon="mdi-image-outline" size="18" />
          </div>
          <div>
            <strong>{{ item.title }}</strong>
            <small>{{ item.subtitle || '—' }}</small>
          </div>
        </div>
      </template>
      <template #item.position="{ item }">
        <span class="text-cell">{{ positionLabel(item.position) }}</span>
      </template>
      <template #item.target="{ item }">
        <span class="text-cell">{{ targetTypeLabel(item.target_type) }}</span>
      </template>
      <template #item.sort="{ item }">
        <span class="text-cell">{{ item.sort }}</span>
      </template>
      <template #item.status="{ item }">
        <VSwitch
          :model-value="Number(item.status) === 1"
          color="primary"
          density="compact"
          hide-details
          @update:model-value="toggleStatus(item, $event)"
        />
      </template>
      <template #item.actions="{ item }">
        <div class="row-actions">
          <VBtn icon="mdi-pencil-outline" variant="text" size="small" @click="openEdit(item)" />
          <VBtn icon="mdi-delete-outline" variant="text" size="small" color="error" @click="askDelete(item)" />
        </div>
      </template>
    </AppDataTablePage>

    <BannerFormDrawer v-model="drawer" :banner="editing" @success="loadItems()" />

    <VDialog v-model="deleteDialog" width="420">
      <VCard class="confirm-card">
        <h3>删除 Banner</h3>
        <p>确定删除「{{ deleting?.title }}」吗？</p>
        <div>
          <VBtn variant="text" @click="deleteDialog = false">取消</VBtn>
          <VBtn color="error" @click="confirmDelete">确认删除</VBtn>
        </div>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.banner-page{height:100%;min-height:0;padding:12px 0;overflow:hidden}
.banner-cell{display:flex;min-width:200px;align-items:center;gap:10px}
.banner-cell>div:last-child{display:grid;gap:2px;min-width:0}
.banner-cell strong{overflow:hidden;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600;text-overflow:ellipsis;white-space:nowrap}
.banner-cell small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.thumb{display:flex;flex:none;width:56px;height:36px;align-items:center;justify-content:center;overflow:hidden;border:1px solid var(--admin-border);border-radius:6px;background:rgb(var(--v-theme-background));color:var(--admin-muted)}
.thumb img{width:100%;height:100%;object-fit:cover}
.text-cell{font-size:var(--admin-font-sm);color:var(--admin-heading)}
.row-actions{display:flex;justify-content:flex-end}
.confirm-card{padding:22px;display:grid;gap:12px}
.confirm-card h3{margin:0;color:var(--admin-heading)}
.confirm-card p{margin:0;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.confirm-card>div{display:flex;justify-content:flex-end;gap:8px}
@media(max-width:700px){.banner-page{height:auto;overflow:visible}}
</style>
