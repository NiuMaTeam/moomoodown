<script setup>
import { useNotificationStore } from '@/stores/notification'
import { deleteFile, getFiles } from '@/api/files'
import { getApiError } from '@/api/http'
import AppFileCard from '@/components/common/file/AppFileCard.vue'
import AppFilePickerDialog from '@/components/common/file/AppFilePickerDialog.vue'
import AppFilePreviewDialog from '@/components/common/file/AppFilePreviewDialog.vue'

const notification = useNotificationStore()
const defaultFilters = () => ({ keyword: '', fileType: 'all', status: 'all', dateRange: [] })
const filters = ref(defaultFilters())
const appliedFilters = ref(defaultFilters())
const page = ref(1)
const itemsPerPage = ref(24)
const totalItems = ref(0)
const loading = ref(false)
const files = ref([])
const deleteDialog = ref(false)
const deleting = ref(null)
const previewDialog = ref(false)
const previewItem = ref(null)
const uploadDialog = ref(false)
let loadSeq = 0

const fileTypeItems = [
  { title: '全部类型', value: 'all' },
  { title: '图片', value: 'image' },
  { title: '文档', value: 'document' },
  { title: '压缩包', value: 'archive' },
  { title: '视频', value: 'video' },
  { title: '音频', value: 'audio' },
  { title: '其他', value: 'other' },
]

const statusItems = [
  { title: '全部状态', value: 'all' },
  { title: '正常', value: '1' },
  { title: '处理中', value: '0' },
  { title: '失效', value: '2' },
  { title: '隔离', value: '3' },
]

const searchFields = computed(() => [
  { key: 'keyword', type: 'text', label: '文件名 / 编号', placeholder: '搜索原始名、编号或路径', icon: 'mdi-magnify' },
  { key: 'fileType', type: 'select', label: '文件类型', items: fileTypeItems },
  { key: 'status', type: 'select', label: '状态', items: statusItems },
  { key: 'dateRange', type: 'daterange', label: '上传时间' },
])

const totalPages = computed(() => Math.max(1, Math.ceil(totalItems.value / itemsPerPage.value)))

function buildListParams() {
  const f = appliedFilters.value
  const params = {
    page: page.value,
    page_size: itemsPerPage.value,
  }
  const keyword = String(f.keyword || '').trim()
  if (keyword) params.keyword = keyword
  if (f.fileType && f.fileType !== 'all') params.file_type = f.fileType
  if (f.status && f.status !== 'all') params.status = Number(f.status)
  const range = Array.isArray(f.dateRange) ? f.dateRange : []
  if (range[0]) params.created_from = range[0]
  if (range[1]) params.created_to = range[1]
  return params
}

async function loadFiles(showFeedback = false) {
  const seq = ++loadSeq
  loading.value = true
  try {
    const result = await getFiles(buildListParams())
    if (seq !== loadSeq) return
    const rows = Array.isArray(result) ? result : (result?.items || [])
    const pagination = result?.pagination || {}
    files.value = rows
    totalItems.value = Number(pagination.total ?? rows.length)
    if (showFeedback) notification.success('文件列表已刷新')
  } catch (error) {
    if (seq !== loadSeq) return
    notification.error(getApiError(error, '文件列表加载失败'))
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
  loadFiles()
}

function resetSearch() {
  filters.value = defaultFilters()
  appliedFilters.value = defaultFilters()
  if (page.value !== 1) {
    page.value = 1
    return
  }
  loadFiles()
}

function openPreview(item) {
  previewItem.value = item
  previewDialog.value = true
}

function copyUrl(item) {
  const url = item?.url
  if (!url) {
    notification.error('暂无访问地址')
    return
  }
  navigator.clipboard?.writeText(url)
    .then(() => notification.success('链接已复制'))
    .catch(() => notification.error('复制失败，请手动复制'))
}

function askDelete(item) {
  deleting.value = item
  deleteDialog.value = true
}

async function confirmDelete() {
  if (!deleting.value?.id) return
  try {
    await deleteFile(deleting.value.id)
    deleteDialog.value = false
    deleting.value = null
    notification.success('文件已删除')
    await loadFiles()
  } catch (error) {
    notification.error(getApiError(error, '删除失败'))
  }
}

function onUploaded() {
  uploadDialog.value = false
  loadFiles()
}

watch([page, itemsPerPage], () => loadFiles())
onMounted(() => loadFiles())
</script>

<template>
  <div class="file-page">
    <AppDataTableSearch
      :model-value="filters"
      :fields="searchFields"
      title="搜索条件"
      description="按文件名、类型、状态和上传时间筛选；卡片点击可预览"
      @update:model-value="filters = $event"
      @search="search"
      @reset="resetSearch"
    />

    <VCard border class="file-panel" elevation="0">
      <header class="file-panel__head">
        <div>
          <h2>文件库</h2>
          <small>共 {{ totalItems }} 个文件</small>
        </div>
        <div class="file-panel__actions">
          <VBtn variant="outlined" prepend-icon="mdi-refresh" :loading="loading" @click="loadFiles(true)">刷新</VBtn>
          <VBtn color="primary" prepend-icon="mdi-upload" @click="uploadDialog = true">上传文件</VBtn>
        </div>
      </header>

      <div v-if="loading && !files.length" class="file-panel__state">
        <VProgressCircular indeterminate color="primary" size="32" />
      </div>
      <div v-else-if="!files.length" class="file-panel__state">
        <VEmptyState class="admin-empty-state" icon="mdi-folder-open-outline" title="暂无文件" text="点击右上角上传，支持多选与剪贴板粘贴图片/视频" />
      </div>
      <div v-else class="file-grid" :class="{ dimmed: loading }">
        <AppFileCard
          v-for="file in files"
          :key="file.id"
          :file="file"
          @preview="openPreview"
          @copy="copyUrl"
          @delete="askDelete"
        />
      </div>

      <footer v-if="totalItems > 0" class="file-panel__foot">
        <VSelect
          v-model="itemsPerPage"
          :items="[{ title: '每页 12', value: 12 }, { title: '每页 24', value: 24 }, { title: '每页 48', value: 48 }]"
          density="compact"
          variant="outlined"
          hide-details
          style="max-width: 130px"
        />
        <VPagination
          v-model="page"
          :length="totalPages"
          density="compact"
          rounded="circle"
          total-visible="7"
        />
      </footer>
    </VCard>

    <AppFilePreviewDialog
      v-model="previewDialog"
      :file="previewItem"
      @copy="copyUrl"
    />

    <AppFilePickerDialog
      v-model="uploadDialog"
      mode="upload"
      multiple
      :max="30"
      title="上传文件"
      subdir="admin"
      @uploaded="onUploaded"
    />

    <VDialog v-model="deleteDialog" width="420">
      <VCard class="delete-card">
        <VIcon icon="mdi-alert-circle-outline" color="error" size="34" />
        <h3>删除文件</h3>
        <p>确定删除“{{ deleting?.original_name }}”吗？将从文件库移除（软删除），已引用处可能仍保留历史地址。</p>
        <div>
          <VBtn variant="text" @click="deleteDialog = false">取消</VBtn>
          <VBtn color="error" @click="confirmDelete">确认删除</VBtn>
        </div>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.file-page{display:flex;height:100%;min-height:0;padding:12px 0;flex-direction:column;gap:12px;overflow:hidden}
.file-panel{display:flex;flex:1;min-height:0;flex-direction:column;overflow:hidden;border-color:var(--admin-border)!important;background:rgb(var(--v-theme-surface))}
.file-panel__head{display:flex;flex:none;align-items:center;justify-content:space-between;gap:12px;padding:14px 16px;border-bottom:1px solid var(--admin-border)}
.file-panel__head h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:650}
.file-panel__head small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.file-panel__actions{display:flex;gap:8px}
.file-panel__state{display:grid;flex:1;place-items:center;padding:40px 16px}
.file-grid{
  display:grid;flex:1;align-content:start;gap:14px;padding:16px;overflow:auto;
  grid-template-columns:repeat(auto-fill,minmax(196px,1fr))
}
.file-grid.dimmed{opacity:.65}
.file-panel__foot{display:flex;flex:none;align-items:center;justify-content:space-between;gap:12px;padding:10px 16px;border-top:1px solid var(--admin-border)}
.delete-card{padding:24px;text-align:center}
.delete-card>.v-icon{margin:auto}
.delete-card h3{margin:12px 0 0;color:var(--admin-heading);font-size:var(--admin-font-lg)}
.delete-card p{margin:8px 0 20px;color:var(--admin-muted);font-size:var(--admin-font-sm);line-height:var(--admin-line-normal)}
.delete-card>div{display:flex;justify-content:center;gap:8px}
@media(max-width:700px){
  .file-page{height:auto;overflow:visible}
  .file-panel{overflow:visible}
  .file-panel__head{flex-wrap:wrap}
  .file-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  .file-panel__foot{flex-direction:column}
}
</style>
