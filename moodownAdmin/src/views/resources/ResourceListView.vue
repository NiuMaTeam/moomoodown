<script setup>
import { useRouter } from 'vue-router'
import { useNotificationStore } from '@/stores/notification'
import {
  deleteResource,
  getResources,
  offlineResource,
  rebuildResourceFileTree,
} from '@/api/resources'
import { getApiError } from '@/api/http'
import {
  RESOURCE_CONTENT_TYPE_FILTERS,
  RESOURCE_SOURCE_FILTERS,
  RESOURCE_STATUS_FILTERS,
  RESOURCE_STATUS_META,
  contentTypeLabel,
  resolveResourceSource,
  sourceLabel,
} from './config/resourceOptions'

const router = useRouter()
const notification = useNotificationStore()

const defaultFilters = () => ({
  keyword: '',
  status: 'all',
  contentType: 'all',
  source: 'all',
})
const filters = ref(defaultFilters())
const appliedFilters = ref(defaultFilters())
const page = ref(1)
const itemsPerPage = ref(20)
const totalItems = ref(0)
const loading = ref(false)
const items = ref([])
const deleteDialog = ref(false)
const deleting = ref(null)
const offlineDialog = ref(false)
const offlining = ref(null)
const actionLoading = ref(false)
const directoryDialog = ref(false)
const directoryResource = ref(null)
const directoryFile = ref(null)
const directoryInput = ref(null)
const rebuildingDirectory = ref(false)
let loadSeq = 0

const searchFields = computed(() => [
  { key: 'keyword', type: 'text', label: '资源搜索', placeholder: '标题 / 编号 / 作者', icon: 'mdi-magnify' },
  { key: 'status', type: 'select', label: '状态', items: RESOURCE_STATUS_FILTERS },
  { key: 'contentType', type: 'select', label: '类型', items: RESOURCE_CONTENT_TYPE_FILTERS },
  { key: 'source', type: 'select', label: '来源', items: RESOURCE_SOURCE_FILTERS },
])

const headers = [
  { title: '资源', key: 'resource', sortable: false },
  { title: '分类', key: 'category', sortable: false },
  { title: '类型', key: 'content_type', sortable: false },
  { title: '来源', key: 'source', align: 'center', sortable: false },
  { title: '状态', key: 'status', align: 'center', sortable: false },
  { title: '发布时间', key: 'published_at', sortable: false },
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
  if (f.contentType && f.contentType !== 'all') params.content_type = f.contentType
  if (f.source && f.source !== 'all') params.source = f.source
  return params
}

async function loadItems(showFeedback = false) {
  const seq = ++loadSeq
  loading.value = true
  try {
    const result = await getResources(buildListParams())
    if (seq !== loadSeq) return
    const rows = Array.isArray(result) ? result : (result?.items || [])
    const pagination = result?.pagination || {}
    items.value = rows
    totalItems.value = Number(pagination.total ?? rows.length)
    if (showFeedback) notification.success('资源列表已刷新')
  } catch (error) {
    if (seq !== loadSeq) return
    notification.error(getApiError(error, '资源列表加载失败'))
  } finally {
    if (seq === loadSeq) loading.value = false
  }
}

function search() {
  appliedFilters.value = { ...filters.value }
  if (page.value !== 1) {
    page.value = 1
    return
  }
  loadItems()
}

function resetSearch() {
  filters.value = defaultFilters()
  appliedFilters.value = defaultFilters()
  if (page.value !== 1) {
    page.value = 1
    return
  }
  loadItems()
}

function goCreate() {
  router.push({ name: 'resource-publish' })
}

function goEdit(item) {
  router.push({ name: 'resource-edit', params: { id: item.id } })
}

function goChapters(item) {
  router.push({ name: 'resource-serial-chapters', params: { id: item.id } })
}

function goReview(item) {
  router.push({ name: 'resource-review', query: { keyword: item.resource_no || item.title || '' } })
}

function isSerial(item) {
  const type = item?.detail_template || item?.content_type
  return type === 'serial' || Number(item?.serial_id) > 0
}

function isMarketplace(item) {
  return (item?.detail_template || item?.content_type) === 'marketplace'
}

function openDirectory(item) {
  directoryResource.value = item
  directoryFile.value = null
  directoryDialog.value = true
}

function selectDirectoryFile(event) {
  directoryFile.value = event.target.files?.[0] || null
  event.target.value = ''
}

async function confirmRebuildDirectory() {
  if (!directoryResource.value?.id || !directoryFile.value) {
    notification.error('请先选择 ZIP 文件')
    return
  }
  rebuildingDirectory.value = true
  try {
    const result = await rebuildResourceFileTree(directoryResource.value.id, directoryFile.value)
    notification.success(`目录已更新：${result.file_count || 0} 个文件，${result.dir_count || 0} 个文件夹`)
    directoryDialog.value = false
  } catch (error) {
    notification.error(getApiError(error, '目录解析失败'))
  } finally {
    rebuildingDirectory.value = false
  }
}

function coverUrl(item) {
  return item?.cover?.url || item?.cover_url || item?.cover_file?.url || ''
}

function categoryName(item) {
  return item?.primary_category?.name
    || item?.category?.name
    || item?.category_name
    || '—'
}

function askDelete(item) {
  deleting.value = item
  deleteDialog.value = true
}

function askOffline(item) {
  offlining.value = item
  offlineDialog.value = true
}

async function confirmDelete() {
  if (!deleting.value?.id) return
  actionLoading.value = true
  try {
    await deleteResource(deleting.value.id)
    deleteDialog.value = false
    deleting.value = null
    notification.success('资源已删除')
    await loadItems()
  } catch (error) {
    notification.error(getApiError(error, '删除失败'))
  } finally {
    actionLoading.value = false
  }
}

async function confirmOffline() {
  if (!offlining.value?.id) return
  actionLoading.value = true
  try {
    await offlineResource(offlining.value.id)
    offlineDialog.value = false
    offlining.value = null
    notification.success('资源已下架')
    await loadItems()
  } catch (error) {
    notification.error(getApiError(error, '下架失败'))
  } finally {
    actionLoading.value = false
  }
}

watch([page, itemsPerPage], () => loadItems())
onMounted(() => loadItems())
</script>

<template>
  <div class="resource-page">
    <AppDataTablePage
      v-model:filters="filters"
      v-model:page="page"
      v-model:items-per-page="itemsPerPage"
      :search-fields="searchFields"
      search-description="按标题、状态、类型和来源筛选站内资源"
      :headers="headers"
      :items="items"
      :total-items="totalItems"
      :loading="loading"
      table-title="资源列表"
      create-text="发布资源"
      @search="search"
      @reset="resetSearch"
      @refresh="loadItems(true)"
      @create="goCreate"
    >
      <template #item.resource="{ item }">
        <div class="resource-cell">
          <div class="cover-thumb" :class="{ empty: !coverUrl(item) }">
            <img v-if="coverUrl(item)" :src="coverUrl(item)" :alt="item.title">
            <VIcon v-else icon="mdi-image-outline" size="18" />
          </div>
          <div>
            <strong>{{ item.title || '未命名' }}</strong>
            <small>{{ item.resource_no || `#${item.id}` }}</small>
          </div>
        </div>
      </template>

      <template #item.category="{ item }">
        <span class="text-cell">{{ categoryName(item) }}</span>
      </template>

      <template #item.content_type="{ item }">
        <VChip size="small" variant="tonal">
          {{ contentTypeLabel(item.detail_template || item.content_type) }}
        </VChip>
      </template>

      <template #item.source="{ item }">
        <VChip
          size="small"
          variant="tonal"
          :color="resolveResourceSource(item) === 'user' ? 'info' : 'default'"
        >
          {{ sourceLabel(resolveResourceSource(item)) }}
        </VChip>
      </template>

      <template #item.status="{ item }">
        <VChip
          size="small"
          variant="tonal"
          :color="RESOURCE_STATUS_META[item.status]?.color"
        >
          {{ RESOURCE_STATUS_META[item.status]?.title || '未知' }}
        </VChip>
      </template>

      <template #item.published_at="{ item }">
        <span class="time-cell">{{ item.published_at || '—' }}</span>
      </template>

      <template #item.actions="{ item }">
        <div class="row-actions">
          <VBtn
            icon="mdi-pencil-outline"
            variant="text"
            size="small"
            title="编辑"
            @click="goEdit(item)"
          />
          <VMenu location="bottom end">
            <template #activator="{ props: menuProps }">
              <VBtn v-bind="menuProps" icon="mdi-dots-horizontal" variant="text" size="small" />
            </template>
            <VList density="compact" min-width="168" class="action-menu">
              <VListItem
                v-if="isSerial(item)"
                title="章节管理"
                prepend-icon="mdi-book-open-page-variant-outline"
                @click="goChapters(item)"
              />
              <VListItem
                v-if="isMarketplace(item)"
                title="文件目录"
                prepend-icon="mdi-folder-outline"
                @click="openDirectory(item)"
              />
              <VListItem
                v-if="Number(item.status) === 1"
                title="去审核"
                prepend-icon="mdi-clipboard-check-outline"
                @click="goReview(item)"
              />
              <VListItem
                v-if="Number(item.status) === 2"
                title="下架"
                prepend-icon="mdi-eye-off-outline"
                @click="askOffline(item)"
              />
              <VListItem
                title="删除"
                prepend-icon="mdi-delete-outline"
                class="text-error"
                @click="askDelete(item)"
              />
            </VList>
          </VMenu>
        </div>
      </template>
    </AppDataTablePage>

    <VDialog v-model="directoryDialog" width="480">
      <VCard class="directory-card">
        <div class="directory-card__head">
          <VIcon icon="mdi-folder-refresh-outline" color="primary" size="28" />
          <div><h3>补充文件目录</h3><p>{{ directoryResource?.title }}</p></div>
        </div>
        <div class="directory-tip">
          <VIcon icon="mdi-information-outline" size="15" />
          <span>选择与网盘文件内容相同的 ZIP。系统只读取并替换目录，不会重新上传或删除百度网盘文件。</span>
        </div>
        <input ref="directoryInput" type="file" accept=".zip,application/zip" hidden @change="selectDirectoryFile">
        <button type="button" class="directory-picker" @click="directoryInput?.click()">
          <VIcon icon="mdi-archive-arrow-up-outline" size="24" />
          <span>{{ directoryFile?.name || '选择 ZIP 文件' }}</span>
          <small>{{ directoryFile ? '点击可重新选择' : '当前目录解析仅支持 ZIP' }}</small>
        </button>
        <div class="directory-card__actions">
          <VBtn variant="text" :disabled="rebuildingDirectory" @click="directoryDialog = false">取消</VBtn>
          <VBtn color="primary" :disabled="!directoryFile" :loading="rebuildingDirectory" @click="confirmRebuildDirectory">开始解析</VBtn>
        </div>
      </VCard>
    </VDialog>

    <VDialog v-model="offlineDialog" width="420">
      <VCard class="confirm-card">
        <VIcon icon="mdi-eye-off-outline" color="warning" size="34" />
        <h3>下架资源</h3>
        <p>确定下架「{{ offlining?.title }}」吗？下架后前台将不可见。</p>
        <div>
          <VBtn variant="text" :disabled="actionLoading" @click="offlineDialog = false">取消</VBtn>
          <VBtn color="warning" :loading="actionLoading" @click="confirmOffline">确认下架</VBtn>
        </div>
      </VCard>
    </VDialog>

    <VDialog v-model="deleteDialog" width="420">
      <VCard class="confirm-card">
        <VIcon icon="mdi-alert-circle-outline" color="error" size="34" />
        <h3>删除资源</h3>
        <p>确定删除「{{ deleting?.title }}」吗？删除后不可恢复。</p>
        <div>
          <VBtn variant="text" :disabled="actionLoading" @click="deleteDialog = false">取消</VBtn>
          <VBtn color="error" :loading="actionLoading" @click="confirmDelete">确认删除</VBtn>
        </div>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.resource-page{height:100%;min-height:0;padding:12px 0;overflow:hidden}
.resource-cell{display:flex;min-width:200px;align-items:center;gap:10px}
.resource-cell>div:last-child{display:grid;gap:2px;min-width:0}
.resource-cell strong{overflow:hidden;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600;text-overflow:ellipsis;white-space:nowrap}
.resource-cell small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.cover-thumb{
  display:flex;flex:none;width:40px;height:40px;align-items:center;justify-content:center;overflow:hidden;
  border:1px solid var(--admin-border);border-radius:8px;background:rgb(var(--v-theme-background));color:var(--admin-muted);
}
.cover-thumb img{width:100%;height:100%;object-fit:cover}
.text-cell,.time-cell{font-size:var(--admin-font-sm);color:var(--admin-heading)}
.row-actions{display:flex;justify-content:flex-end}
.action-menu{padding:5px;border:1px solid var(--admin-border)}
.action-menu :deep(.v-list-item){min-height:34px;border-radius:6px;font-size:var(--admin-font-sm)}
.directory-card{display:grid;gap:16px;padding:22px}.directory-card__head{display:flex;align-items:center;gap:12px}.directory-card__head h3{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg)}.directory-card__head p{margin:2px 0 0;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.directory-tip{display:flex;align-items:flex-start;gap:7px;padding:8px 10px;border:1px solid rgba(var(--v-theme-info),.18);border-radius:8px;background:rgba(var(--v-theme-info),.07);color:rgb(var(--v-theme-info));font-size:var(--admin-font-xs);line-height:1.5}.directory-tip .v-icon{flex:none;margin-top:1px}.directory-tip span{color:var(--admin-muted)}
.directory-picker{display:grid;place-items:center;gap:5px;min-height:112px;padding:16px;border:1px dashed rgba(var(--v-theme-primary),.42);border-radius:10px;background:rgba(var(--v-theme-primary),.035);color:rgb(var(--v-theme-primary));cursor:pointer}.directory-picker span{max-width:100%;overflow:hidden;font-size:var(--admin-font-sm);font-weight:600;text-overflow:ellipsis;white-space:nowrap}.directory-picker small{color:var(--admin-muted);font-size:var(--admin-font-xs)}.directory-card__actions{display:flex;justify-content:flex-end;gap:8px}
.confirm-card{padding:24px;text-align:center}
.confirm-card>.v-icon{margin:auto}
.confirm-card h3{margin:12px 0 0;color:var(--admin-heading);font-size:var(--admin-font-lg)}
.confirm-card p{margin:8px 0 20px;color:var(--admin-muted);font-size:var(--admin-font-sm);line-height:var(--admin-line-normal)}
.confirm-card>div{display:flex;justify-content:center;gap:8px}
@media(max-width:700px){.resource-page{height:auto;overflow:visible}}
</style>
