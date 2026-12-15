<script setup>
import { useNotificationStore } from '@/stores/notification'
import { getFiles } from '@/api/files'
import { importBaiduPanFiles, listBaiduPanFiles } from '@/api/baiduPan'
import { getApiError } from '@/api/http'
import { FILE_TYPE_ICON } from '@/utils/files'
import AppFileCard from './AppFileCard.vue'
import AppFilePreviewDialog from './AppFilePreviewDialog.vue'
import AppFileUploadZone from './AppFileUploadZone.vue'

const props = defineProps({
  modelValue: Boolean,
  /** 单选时为对象/null，多选时为数组 */
  multiple: { type: Boolean, default: false },
  max: { type: Number, default: 20 },
  /** 库筛选：image / video / ... */
  fileType: { type: String, default: '' },
  accept: { type: [String, Array], default: '' },
  subdir: { type: String, default: 'admin' },
  /** qiniu | baidu_pan | auto | '' */
  disk: { type: String, default: '' },
  title: { type: String, default: '选择文件' },
  /** library | upload | both */
  mode: { type: String, default: 'both' },
})

const emit = defineEmits(['update:modelValue', 'confirm', 'uploaded'])

const notification = useNotificationStore()
const tab = ref(props.mode === 'upload' ? 'upload' : 'library')
const keyword = ref('')
const page = ref(1)
const pageSize = 24
const total = ref(0)
const loading = ref(false)
const files = ref([])
const selectedMap = ref(new Map())
const previewOpen = ref(false)
const previewFile = ref(null)
let loadSeq = 0

const panDir = ref('')
const panRoot = ref('')
const panKeyword = ref('')
const panItems = ref([])
const panLoading = ref(false)
const panSelected = ref(new Map())
const panImporting = ref(false)
let panSeq = 0

const open = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})

const showLibrary = computed(() => props.mode === 'both' || props.mode === 'library')
const showUpload = computed(() => props.mode === 'both' || props.mode === 'upload')
const showPan = computed(() => props.disk === 'baidu_pan' && (props.mode === 'both' || props.mode === 'library'))
const selectedList = computed(() => Array.from(selectedMap.value.values()))
const selectedCount = computed(() => selectedList.value.length)
const panSelectedList = computed(() => Array.from(panSelected.value.values()))
const panSelectedCount = computed(() => panSelectedList.value.length)
const showTabs = computed(() => {
  const n = Number(showLibrary.value) + Number(showUpload.value) + Number(showPan.value)
  return n > 1
})

const acceptForUpload = computed(() => {
  if (props.accept) return props.accept
  if (props.fileType === 'image') return 'image/*'
  if (props.fileType === 'video') return 'video/*'
  if (props.fileType === 'audio') return 'audio/*'
  return ''
})

const panCrumbs = computed(() => {
  const root = panRoot.value || ''
  const dir = panDir.value || root
  if (!root) return [{ label: '网盘', path: '/' }]
  const crumbs = [{ label: '应用目录', path: root }]
  if (dir === root) return crumbs
  const rest = dir.slice(root.length).replace(/^\/+/, '')
  let cur = root
  for (const part of rest.split('/').filter(Boolean)) {
    cur = `${cur}/${part}`
    crumbs.push({ label: part, path: cur })
  }
  return crumbs
})

watch(open, (v) => {
  if (!v) return
  tab.value = props.mode === 'upload' ? 'upload' : 'library'
  keyword.value = ''
  page.value = 1
  selectedMap.value = new Map()
  panKeyword.value = ''
  panSelected.value = new Map()
  panDir.value = ''
  panItems.value = []
  if (showLibrary.value) loadLibrary()
})

watch([page, tab], () => {
  if (open.value && tab.value === 'library') loadLibrary()
  if (open.value && tab.value === 'pan') loadPan()
})

async function loadLibrary() {
  const seq = ++loadSeq
  loading.value = true
  try {
    const params = { page: page.value, page_size: pageSize, status: 1 }
    const kw = keyword.value.trim()
    if (kw) params.keyword = kw
    if (props.fileType) params.file_type = props.fileType
    if (props.disk) params.disk = props.disk
    const result = await getFiles(params)
    if (seq !== loadSeq) return
    files.value = Array.isArray(result) ? result : (result?.items || [])
    total.value = Number(result?.pagination?.total ?? files.value.length)
  } catch (error) {
    if (seq !== loadSeq) return
    notification.error(getApiError(error, '文件库加载失败'))
  } finally {
    if (seq === loadSeq) loading.value = false
  }
}

function searchLibrary() {
  if (page.value !== 1) {
    page.value = 1
    return
  }
  loadLibrary()
}

async function loadPan() {
  const seq = ++panSeq
  panLoading.value = true
  try {
    const params = { limit: 100, start: 0 }
    if (panDir.value) params.dir = panDir.value
    const kw = panKeyword.value.trim()
    if (kw) params.keyword = kw
    const result = await listBaiduPanFiles(params)
    if (seq !== panSeq) return
    panRoot.value = String(result?.root_dir || '')
    panDir.value = String(result?.dir || panRoot.value)
    panItems.value = Array.isArray(result?.items) ? result.items : []
  } catch (error) {
    if (seq !== panSeq) return
    notification.error(getApiError(error, '网盘目录加载失败'))
  } finally {
    if (seq === panSeq) panLoading.value = false
  }
}

function searchPan() {
  loadPan()
}

function openPanDir(path) {
  panKeyword.value = ''
  panDir.value = path
  loadPan()
}

function goPanUp() {
  if (!panDir.value || panDir.value === panRoot.value) return
  const parent = panDir.value.replace(/\/[^/]+$/, '') || panRoot.value
  openPanDir(parent.startsWith(panRoot.value) ? parent : panRoot.value)
}

function matchAcceptExt(ext) {
  if (!props.accept) return true
  const tokens = (Array.isArray(props.accept) ? props.accept : String(props.accept).split(','))
    .map((t) => t.trim().toLowerCase())
    .filter(Boolean)
  if (!tokens.length) return true
  const e = String(ext || '').toLowerCase()
  return tokens.some((token) => {
    if (token.startsWith('.')) return `.${e}` === token || e === token.slice(1)
    if (token.includes('/')) return true
    return e === token
  })
}

function panIcon(item) {
  if (item.isdir) return 'mdi-folder-outline'
  const ext = String(item.extension || '').toLowerCase()
  if (['zip', 'rar', '7z', 'tar', 'gz', 'iso'].includes(ext)) return FILE_TYPE_ICON.archive
  if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'].includes(ext)) return FILE_TYPE_ICON.image
  return FILE_TYPE_ICON.other
}

function isPanSelected(item) {
  return panSelected.value.has(item.fs_id)
}

function togglePanSelect(item) {
  if (item.isdir) {
    openPanDir(item.path)
    return
  }
  if (!matchAcceptExt(item.extension)) {
    notification.error(`不支持的文件类型：.${item.extension || '?'}`)
    return
  }
  const next = new Map(panSelected.value)
  if (next.has(item.fs_id)) {
    next.delete(item.fs_id)
  } else {
    if (!props.multiple) next.clear()
    if (props.multiple && next.size >= props.max) {
      notification.error(`最多选择 ${props.max} 个文件`)
      return
    }
    next.set(item.fs_id, item)
  }
  panSelected.value = next
}

function isSelected(file) {
  return selectedMap.value.has(file.id)
}

function toggleSelect(file) {
  const next = new Map(selectedMap.value)
  if (next.has(file.id)) {
    next.delete(file.id)
  } else {
    if (!props.multiple) next.clear()
    if (props.multiple && next.size >= props.max) {
      notification.error(`最多选择 ${props.max} 个文件`)
      return
    }
    next.set(file.id, file)
  }
  selectedMap.value = next
}

function openPreview(file) {
  previewFile.value = file
  previewOpen.value = true
}

function copyUrl(file) {
  if (!file?.url) return
  navigator.clipboard?.writeText(file.url)
    .then(() => notification.success('链接已复制'))
    .catch(() => notification.error('复制失败'))
}

function onUploaded(payload) {
  const list = Array.isArray(payload) ? payload : [payload]
  emit('uploaded', props.multiple ? list : list[0])

  if (props.mode === 'upload') {
    emit('confirm', props.multiple ? list : list[0])
    open.value = false
    return
  }

  const next = props.multiple ? new Map(selectedMap.value) : new Map()
  for (const file of list) {
    if (!file?.id) continue
    if (props.multiple && next.size >= props.max) break
    next.set(file.id, file)
  }
  selectedMap.value = next
  tab.value = 'library'
  page.value = 1
  loadLibrary()
  notification.success('上传完成，已加入选择')
}

function confirmSelect() {
  if (!selectedCount.value) {
    notification.error('请先选择文件')
    return
  }
  const value = props.multiple ? selectedList.value : selectedList.value[0]
  emit('confirm', value)
  open.value = false
}

async function confirmPanImport() {
  if (!panSelectedCount.value) {
    notification.error('请先选择网盘文件')
    return
  }
  panImporting.value = true
  try {
    const fsIds = panSelectedList.value.map((item) => item.fs_id)
    const result = await importBaiduPanFiles(fsIds)
    const list = Array.isArray(result) ? result : [result]
    const value = props.multiple ? list : list[0]
    emit('confirm', value)
    open.value = false
    notification.success('已从网盘导入并选中')
  } catch (error) {
    notification.error(getApiError(error, '导入网盘文件失败'))
  } finally {
    panImporting.value = false
  }
}

function switchTab(next) {
  tab.value = next
  if (next === 'pan' && !panItems.value.length && !panLoading.value) {
    loadPan()
  }
}
</script>

<template>
  <VDialog v-model="open" width="980" max-width="96vw" scrollable>
    <VCard class="file-picker">
      <VCardTitle class="file-picker__header">
        <div>
          <strong>{{ title }}</strong>
          <span>{{ multiple ? `可多选，最多 ${max} 个` : '单击卡片选择' }} · 已选 {{ tab === 'pan' ? panSelectedCount : selectedCount }}</span>
        </div>
        <VBtn icon="mdi-close" variant="text" size="small" @click="open = false" />
      </VCardTitle>

      <div v-if="showTabs" class="file-picker__tabs">
        <button v-if="showLibrary" type="button" :class="{ active: tab === 'library' }" @click="switchTab('library')">文件库</button>
        <button v-if="showPan" type="button" :class="{ active: tab === 'pan' }" @click="switchTab('pan')">从网盘</button>
        <button v-if="showUpload" type="button" :class="{ active: tab === 'upload' }" @click="switchTab('upload')">上传文件</button>
      </div>

      <VCardText class="file-picker__body">
        <template v-if="tab === 'library' && showLibrary">
          <div class="library-toolbar">
            <VTextField
              v-model="keyword"
              density="compact"
              variant="outlined"
              hide-details
              clearable
              prepend-inner-icon="mdi-magnify"
              placeholder="搜索文件名 / 编号"
              @keyup.enter="searchLibrary"
            />
            <VBtn variant="tonal" @click="searchLibrary">搜索</VBtn>
            <VBtn v-if="showPan" variant="tonal" prepend-icon="mdi-cloud-search-outline" @click="switchTab('pan')">网盘</VBtn>
            <VBtn v-if="showUpload" color="primary" prepend-icon="mdi-upload" @click="switchTab('upload')">上传</VBtn>
          </div>

          <div v-if="loading" class="library-loading">
            <VProgressCircular indeterminate color="primary" size="28" />
          </div>
          <div v-else-if="!files.length" class="library-empty">
            <VEmptyState class="admin-empty-state" icon="mdi-folder-open-outline" title="暂无文件" text="可以切换到网盘或上传，或调整搜索条件" />
          </div>
          <div v-else class="library-grid">
            <AppFileCard
              v-for="file in files"
              :key="file.id"
              :file="file"
              selectable
              :selected="isSelected(file)"
              :show-actions="false"
              @select="toggleSelect"
              @preview="openPreview"
            />
          </div>

          <div v-if="total > pageSize" class="library-pager">
            <VPagination
              v-model="page"
              :length="Math.max(1, Math.ceil(total / pageSize))"
              density="compact"
              rounded="circle"
              total-visible="5"
            />
          </div>
        </template>

        <template v-else-if="tab === 'pan' && showPan">
          <div class="pan-toolbar">
            <VTextField
              v-model="panKeyword"
              density="compact"
              variant="outlined"
              hide-details
              clearable
              prepend-inner-icon="mdi-magnify"
              placeholder="搜索当前目录及子目录"
              @keyup.enter="searchPan"
            />
            <VBtn variant="tonal" @click="searchPan">搜索</VBtn>
            <VBtn variant="text" :disabled="!panDir || panDir === panRoot" @click="goPanUp">上级</VBtn>
          </div>

          <div class="pan-crumbs">
            <button
              v-for="(crumb, idx) in panCrumbs"
              :key="crumb.path"
              type="button"
              @click="openPanDir(crumb.path)"
            >
              <span v-if="idx">/</span>{{ crumb.label }}
            </button>
          </div>

          <div v-if="panLoading" class="library-loading">
            <VProgressCircular indeterminate color="primary" size="28" />
          </div>
          <div v-else-if="!panItems.length" class="library-empty">
            <VEmptyState class="admin-empty-state" icon="mdi-cloud-off-outline" title="目录为空" text="可返回上级，或换个关键词搜索" />
          </div>
          <div v-else class="pan-list">
            <button
              v-for="item in panItems"
              :key="item.fs_id"
              type="button"
              class="pan-row"
              :class="{ selected: !item.isdir && isPanSelected(item) }"
              @click="togglePanSelect(item)"
              @dblclick="item.isdir && openPanDir(item.path)"
            >
              <VIcon :icon="panIcon(item)" size="22" />
              <span class="pan-row__main">
                <strong>{{ item.name }}</strong>
                <small>{{ item.isdir ? '文件夹' : item.size_text }}{{ item.extension ? ` · .${item.extension}` : '' }}</small>
              </span>
              <VIcon v-if="item.isdir" icon="mdi-chevron-right" size="18" />
              <VIcon v-else-if="isPanSelected(item)" icon="mdi-check-circle" color="primary" size="20" />
            </button>
          </div>
        </template>

        <template v-else-if="showUpload">
          <AppFileUploadZone
            :accept="acceptForUpload"
            :multiple="multiple"
            :max="max"
            :subdir="subdir"
            :disk="disk"
            auto-upload
            @uploaded="onUploaded"
          />
        </template>
      </VCardText>

      <VCardActions v-if="tab === 'library'" class="file-picker__footer">
        <small v-if="selectedCount">已选：{{ selectedList.map((f) => f.original_name).slice(0, 3).join('、') }}{{ selectedCount > 3 ? ` 等 ${selectedCount} 个` : '' }}</small>
        <VSpacer />
        <VBtn variant="text" @click="open = false">取消</VBtn>
        <VBtn color="primary" :disabled="!selectedCount" @click="confirmSelect">确认选择</VBtn>
      </VCardActions>

      <VCardActions v-else-if="tab === 'pan'" class="file-picker__footer">
        <small v-if="panSelectedCount">已选：{{ panSelectedList.map((f) => f.name).slice(0, 3).join('、') }}{{ panSelectedCount > 3 ? ` 等 ${panSelectedCount} 个` : '' }}</small>
        <VSpacer />
        <VBtn variant="text" @click="open = false">取消</VBtn>
        <VBtn color="primary" :loading="panImporting" :disabled="!panSelectedCount" @click="confirmPanImport">导入并选择</VBtn>
      </VCardActions>
    </VCard>
  </VDialog>

  <AppFilePreviewDialog v-model="previewOpen" :file="previewFile" @copy="copyUrl" />
</template>

<style scoped>
.file-picker{display:flex;flex-direction:column;max-height:min(88vh,860px);overflow:hidden}
.file-picker__header{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:16px 18px 10px!important}
.file-picker__header>div{display:grid;gap:4px}
.file-picker__header strong{color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:650}
.file-picker__header span{color:var(--admin-muted);font-size:var(--admin-font-xs);font-weight:400}
.file-picker__tabs{display:flex;gap:4px;margin:0 18px;padding:4px;border-radius:10px;background:rgb(var(--v-theme-background))}
.file-picker__tabs button{
  flex:1;height:34px;border:0;border-radius:8px;background:transparent;color:var(--admin-muted);
  font-size:var(--admin-font-sm);font-weight:550;cursor:pointer
}
.file-picker__tabs button.active{background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-primary));box-shadow:var(--admin-shadow)}
.file-picker__body{flex:1;min-height:360px;overflow:auto}
.library-toolbar,.pan-toolbar{display:grid;grid-template-columns:minmax(0,1fr) auto auto auto;gap:8px;margin-bottom:14px}
.pan-toolbar{grid-template-columns:minmax(0,1fr) auto auto}
.pan-crumbs{display:flex;flex-wrap:wrap;gap:4px;margin:-4px 0 12px;align-items:center}
.pan-crumbs button{border:0;background:transparent;color:rgb(var(--v-theme-primary));font-size:var(--admin-font-xs);cursor:pointer;padding:0}
.pan-crumbs button span{margin-right:4px;color:var(--admin-muted)}
.library-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(168px,1fr));gap:12px}
.library-loading,.library-empty{display:grid;min-height:280px;place-items:center}
.library-pager{display:flex;justify-content:center;padding-top:14px}
.pan-list{display:grid;gap:6px}
.pan-row{
  display:flex;align-items:center;gap:10px;width:100%;padding:10px 12px;border:1px solid var(--admin-border);
  border-radius:10px;background:rgb(var(--v-theme-surface));color:var(--admin-heading);text-align:left;cursor:pointer
}
.pan-row:hover{border-color:rgba(var(--v-theme-primary),.28);background:rgba(var(--v-theme-primary),.04)}
.pan-row.selected{border-color:rgba(var(--v-theme-primary),.45);background:rgba(var(--v-theme-primary),.08)}
.pan-row__main{display:grid;min-width:0;margin-right:auto;gap:2px}
.pan-row__main strong{overflow:hidden;font-size:var(--admin-font-sm);font-weight:600;text-overflow:ellipsis;white-space:nowrap}
.pan-row__main small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.file-picker__footer{padding:10px 18px 16px!important;border-top:1px solid var(--admin-border)}
.file-picker__footer small{max-width:50%;overflow:hidden;color:var(--admin-muted);font-size:var(--admin-font-xs);text-overflow:ellipsis;white-space:nowrap}
@media(max-width:700px){
  .library-toolbar,.pan-toolbar{grid-template-columns:1fr}
  .library-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
</style>
