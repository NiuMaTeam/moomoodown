<script setup>
import { useRouter } from 'vue-router'
import { useNotificationStore } from '@/stores/notification'
import {
  approveComment,
  deleteComment,
  getCommentRiskConfig,
  getComments,
  hideComment,
  rejectComment,
} from '@/api/comments'
import { getApiError } from '@/api/http'
import { COMMENT_STATUS_FILTERS, COMMENT_STATUS_META, userLabel } from './config/commentOptions'

const router = useRouter()
const notification = useNotificationStore()

const defaultFilters = () => ({
  keyword: '',
  status: '0',
  dateRange: [],
})
const filters = ref(defaultFilters())
const appliedFilters = ref(defaultFilters())
const page = ref(1)
const itemsPerPage = ref(20)
const totalItems = ref(0)
const loading = ref(false)
const items = ref([])
const risk = ref(null)
const deleteDialog = ref(false)
const deleting = ref(null)
const actionLoading = ref(false)
let loadSeq = 0

const searchFields = computed(() => [
  { key: 'keyword', type: 'text', label: '评论搜索', placeholder: '内容 / 用户 / 资源', icon: 'mdi-magnify' },
  { key: 'status', type: 'select', label: '状态', items: COMMENT_STATUS_FILTERS },
  { key: 'dateRange', type: 'daterange', label: '发表时间' },
])

const headers = [
  { title: '评论', key: 'content', sortable: false },
  { title: '用户', key: 'user', sortable: false },
  { title: '资源', key: 'resource', sortable: false },
  { title: '状态', key: 'status', align: 'center', sortable: false },
  { title: '时间', key: 'created_at', sortable: false },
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
  const range = Array.isArray(f.dateRange) ? f.dateRange : []
  if (range[0]) params.created_from = range[0]
  if (range[1]) params.created_to = range[1]
  return params
}

async function loadRisk() {
  try {
    risk.value = await getCommentRiskConfig()
  } catch {
    risk.value = null
  }
}

async function loadItems(showFeedback = false) {
  const seq = ++loadSeq
  loading.value = true
  try {
    const result = await getComments(buildListParams())
    if (seq !== loadSeq) return
    const rows = Array.isArray(result) ? result : (result?.items || [])
    const pagination = result?.pagination || {}
    items.value = rows
    totalItems.value = Number(pagination.total ?? rows.length)
    if (showFeedback) notification.success('评论列表已刷新')
  } catch (error) {
    if (seq !== loadSeq) return
    notification.error(getApiError(error, '评论列表加载失败'))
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

async function doApprove(item) {
  try {
    await approveComment(item.id)
    notification.success('已通过')
    await loadItems()
  } catch (error) {
    notification.error(getApiError(error, '操作失败'))
  }
}

async function doHide(item) {
  try {
    await hideComment(item.id)
    notification.success('已隐藏')
    await loadItems()
  } catch (error) {
    notification.error(getApiError(error, '操作失败'))
  }
}

async function doReject(item) {
  try {
    await rejectComment(item.id)
    notification.success('已标为违规')
    await loadItems()
  } catch (error) {
    notification.error(getApiError(error, '操作失败'))
  }
}

function askDelete(item) {
  deleting.value = item
  deleteDialog.value = true
}

async function confirmDelete() {
  if (!deleting.value?.id) return
  actionLoading.value = true
  try {
    await deleteComment(deleting.value.id)
    deleteDialog.value = false
    notification.success('已删除')
    await loadItems()
  } catch (error) {
    notification.error(getApiError(error, '删除失败'))
  } finally {
    actionLoading.value = false
  }
}

watch([page, itemsPerPage], () => loadItems())
onMounted(() => {
  loadRisk()
  loadItems()
})
</script>

<template>
  <div class="comment-page">
    <div v-if="risk" class="risk-bar">
      <div>
        <strong>评论风控</strong>
        <span>
          {{ risk.enabled ? '已开放' : '已关闭' }}
          · {{ risk.require_review ? '需审核' : '免审发布' }}
          · 敏感词 {{ risk.sensitive_words_count }} 个
          · 间隔 {{ risk.min_interval_seconds }}s
        </span>
      </div>
      <VBtn variant="tonal" size="small" prepend-icon="mdi-cog-outline" @click="router.push({ name: 'comment-settings' })">
        审核设置
      </VBtn>
    </div>

    <AppDataTablePage
      v-model:filters="filters"
      v-model:page="page"
      v-model:items-per-page="itemsPerPage"
      :search-fields="searchFields"
      search-description="审核用户评论，支持通过、隐藏与违规标记"
      :headers="headers"
      :items="items"
      :total-items="totalItems"
      :loading="loading"
      table-title="评论列表"
      :show-create="false"
      @search="search"
      @reset="resetSearch"
      @refresh="loadItems(true)"
    >
      <template #toolbar-append>
        <VBtn size="small" variant="text" prepend-icon="mdi-cog-outline" @click="router.push({ name: 'comment-settings' })">
          设置
        </VBtn>
      </template>

      <template #item.content="{ item }">
        <div class="content-cell">
          <p>{{ item.content }}</p>
          <small v-if="item.ip_address">IP {{ item.ip_address }}</small>
        </div>
      </template>

      <template #item.user="{ item }">
        <span class="text-cell">{{ userLabel(item.user) }}</span>
      </template>

      <template #item.resource="{ item }">
        <div class="resource-cell">
          <strong>{{ item.resource?.title || '—' }}</strong>
          <small v-if="item.resource?.resource_no">{{ item.resource.resource_no }}</small>
        </div>
      </template>

      <template #item.status="{ item }">
        <VChip size="small" variant="tonal" :color="COMMENT_STATUS_META[item.status]?.color">
          {{ COMMENT_STATUS_META[item.status]?.title || item.status_label }}
        </VChip>
      </template>

      <template #item.created_at="{ item }">
        <span class="text-cell">{{ item.created_at || '—' }}</span>
      </template>

      <template #item.actions="{ item }">
        <div class="row-actions">
          <VBtn
            v-if="Number(item.status) !== 1"
            icon="mdi-check"
            variant="text"
            size="small"
            color="success"
            title="通过"
            @click="doApprove(item)"
          />
          <VBtn
            v-if="Number(item.status) !== 2"
            icon="mdi-eye-off-outline"
            variant="text"
            size="small"
            color="warning"
            title="隐藏"
            @click="doHide(item)"
          />
          <VBtn
            v-if="Number(item.status) !== 3"
            icon="mdi-shield-alert-outline"
            variant="text"
            size="small"
            color="error"
            title="违规"
            @click="doReject(item)"
          />
          <VBtn icon="mdi-delete-outline" variant="text" size="small" title="删除" @click="askDelete(item)" />
        </div>
      </template>
    </AppDataTablePage>

    <VDialog v-model="deleteDialog" width="420">
      <VCard class="confirm-card">
        <VIcon icon="mdi-alert-circle-outline" color="error" size="34" />
        <h3>删除评论</h3>
        <p>确定删除这条评论吗？删除后不可恢复。</p>
        <div>
          <VBtn variant="text" :disabled="actionLoading" @click="deleteDialog = false">取消</VBtn>
          <VBtn color="error" :loading="actionLoading" @click="confirmDelete">确认删除</VBtn>
        </div>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.comment-page{height:100%;min-height:0;padding:12px 0;overflow:hidden;display:grid;grid-template-rows:auto 1fr;gap:10px}
.risk-bar{display:flex;padding:12px 14px;align-items:center;justify-content:space-between;gap:12px;border:1px solid var(--admin-border);border-radius:10px;background:rgb(var(--v-theme-surface))}
.risk-bar strong{display:block;color:var(--admin-heading);font-size:var(--admin-font-md)}
.risk-bar span{display:block;margin-top:2px;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.content-cell{max-width:360px}
.content-cell p{margin:0;color:var(--admin-heading);font-size:var(--admin-font-sm);line-height:1.5;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.content-cell small{display:block;margin-top:4px;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.resource-cell{display:grid;gap:2px;min-width:120px}
.resource-cell strong{overflow:hidden;color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:600;text-overflow:ellipsis;white-space:nowrap}
.resource-cell small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.text-cell{color:var(--admin-heading);font-size:var(--admin-font-sm)}
.row-actions{display:flex;justify-content:flex-end}
.confirm-card{padding:24px;text-align:center}
.confirm-card>.v-icon{margin:auto}
.confirm-card h3{margin:12px 0 0;color:var(--admin-heading);font-size:var(--admin-font-lg)}
.confirm-card p{margin:8px 0 20px;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.confirm-card>div{display:flex;justify-content:center;gap:8px}
@media(max-width:700px){.comment-page{height:auto;overflow:visible}.risk-bar{align-items:flex-start;flex-direction:column}}
</style>
