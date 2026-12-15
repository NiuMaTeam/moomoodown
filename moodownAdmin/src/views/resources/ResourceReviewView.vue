<script setup>
import { useRoute } from 'vue-router'
import { useNotificationStore } from '@/stores/notification'
import {
  approveResource,
  getResources,
  rejectResource,
} from '@/api/resources'
import { getApiError } from '@/api/http'
import {
  RESOURCE_CONTENT_TYPE_FILTERS,
  RESOURCE_STATUS_META,
  contentTypeLabel,
  resolveResourceSource,
  sourceLabel,
} from './config/resourceOptions'

const route = useRoute()
const notification = useNotificationStore()

const defaultFilters = () => ({
  keyword: String(route.query.keyword || ''),
  contentType: 'all',
  status: '1',
  source: 'user',
})
const filters = ref(defaultFilters())
const appliedFilters = ref(defaultFilters())
const page = ref(1)
const itemsPerPage = ref(20)
const totalItems = ref(0)
const loading = ref(false)
const items = ref([])
const rejectDialog = ref(false)
const rejecting = ref(null)
const rejectReason = ref('')
const actionLoading = ref(false)
let loadSeq = 0

const statusFilterItems = [
  { title: '待审核', value: '1' },
  { title: '已拒绝', value: '3' },
  { title: '全部可审', value: 'all' },
]

const sourceFilterItems = [
  { title: '用户投稿', value: 'user' },
  { title: '全部来源', value: 'all' },
]

const searchFields = computed(() => [
  { key: 'keyword', type: 'text', label: '资源搜索', placeholder: '标题 / 编号 / 作者', icon: 'mdi-magnify' },
  { key: 'status', type: 'select', label: '状态', items: statusFilterItems },
  { key: 'contentType', type: 'select', label: '类型', items: RESOURCE_CONTENT_TYPE_FILTERS },
  { key: 'source', type: 'select', label: '来源', items: sourceFilterItems },
])

const headers = [
  { title: '资源', key: 'resource', sortable: false },
  { title: '分类', key: 'category', sortable: false },
  { title: '类型', key: 'content_type', sortable: false },
  { title: '投稿人', key: 'submitter', sortable: false },
  { title: '来源', key: 'source', align: 'center', sortable: false },
  { title: '状态', key: 'status', align: 'center', sortable: false },
  { title: '提交时间', key: 'created_at', sortable: false },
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
  else if (f.status === 'all') params.status_in = '1,3'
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
    if (showFeedback) notification.success('审核列表已刷新')
  } catch (error) {
    if (seq !== loadSeq) return
    notification.error(getApiError(error, '审核列表加载失败'))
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

function coverUrl(item) {
  return item?.cover?.url || item?.cover_url || item?.cover_file?.url || ''
}

function categoryName(item) {
  return item?.primary_category?.name
    || item?.category?.name
    || item?.category_name
    || '—'
}

function submitterName(item) {
  return item?.user?.nickname
    || item?.user?.username
    || item?.author_name
    || (item?.user_id ? `用户 #${item.user_id}` : '—')
}

async function approve(item) {
  actionLoading.value = true
  try {
    await approveResource(item.id)
    notification.success('已通过审核')
    await loadItems()
  } catch (error) {
    notification.error(getApiError(error, '审核通过失败'))
  } finally {
    actionLoading.value = false
  }
}

function askReject(item) {
  rejecting.value = item
  rejectReason.value = ''
  rejectDialog.value = true
}

async function confirmReject() {
  const reason = String(rejectReason.value || '').trim()
  if (!reason) {
    notification.error('请填写拒绝原因')
    return
  }
  if (!rejecting.value?.id) return
  actionLoading.value = true
  try {
    await rejectResource(rejecting.value.id, reason)
    rejectDialog.value = false
    rejecting.value = null
    rejectReason.value = ''
    notification.success('已拒绝投稿')
    await loadItems()
  } catch (error) {
    notification.error(getApiError(error, '拒绝失败'))
  } finally {
    actionLoading.value = false
  }
}

watch([page, itemsPerPage], () => loadItems())
onMounted(() => loadItems())
</script>

<template>
  <div class="review-page">
    <div class="review-tip">
      <VIcon icon="mdi-information-outline" size="18" />
      <p>仅用户投稿需审核；后台发布免审。可在基础配置「资源设置」开关「开放用户投稿」</p>
    </div>

    <AppDataTablePage
      v-model:filters="filters"
      v-model:page="page"
      v-model:items-per-page="itemsPerPage"
      :search-fields="searchFields"
      search-description="默认展示待审核的用户投稿"
      :headers="headers"
      :items="items"
      :total-items="totalItems"
      :loading="loading"
      table-title="资源审核"
      :show-create="false"
      @search="search"
      @reset="resetSearch"
      @refresh="loadItems(true)"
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

      <template #item.submitter="{ item }">
        <span class="text-cell">{{ submitterName(item) }}</span>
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
        <div class="status-stack">
          <VChip
            size="small"
            variant="tonal"
            :color="RESOURCE_STATUS_META[item.status]?.color"
          >
            {{ RESOURCE_STATUS_META[item.status]?.title || '未知' }}
          </VChip>
          <small v-if="Number(item.status) === 3 && item.reject_reason">{{ item.reject_reason }}</small>
        </div>
      </template>

      <template #item.created_at="{ item }">
        <span class="time-cell">{{ item.created_at || '—' }}</span>
      </template>

      <template #item.actions="{ item }">
        <div class="row-actions">
          <template v-if="Number(item.status) === 1">
            <VBtn
              color="success"
              variant="tonal"
              size="small"
              :loading="actionLoading"
              @click="approve(item)"
            >
              通过
            </VBtn>
            <VBtn
              color="error"
              variant="tonal"
              size="small"
              :disabled="actionLoading"
              @click="askReject(item)"
            >
              拒绝
            </VBtn>
          </template>
          <VChip v-else size="small" variant="tonal" color="default">已处理</VChip>
        </div>
      </template>
    </AppDataTablePage>

    <VDialog v-model="rejectDialog" width="460">
      <VCard class="reject-card">
        <h3>拒绝投稿</h3>
        <p>请填写拒绝「{{ rejecting?.title }}」的原因，将反馈给投稿用户。</p>
        <VTextarea
          v-model="rejectReason"
          label="拒绝原因"
          placeholder="例如：封面不清晰、简介不完整…"
          variant="outlined"
          density="comfortable"
          rows="3"
          hide-details="auto"
          autofocus
        />
        <div class="reject-actions">
          <VBtn variant="text" :disabled="actionLoading" @click="rejectDialog = false">取消</VBtn>
          <VBtn color="error" :loading="actionLoading" @click="confirmReject">确认拒绝</VBtn>
        </div>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.review-page{display:flex;height:100%;min-height:0;padding:12px 0;overflow:hidden;flex-direction:column;gap:10px}
.review-tip{
  display:flex;flex:none;align-items:flex-start;gap:8px;padding:10px 12px;
  border:1px solid color-mix(in srgb, rgb(var(--v-theme-info)) 28%, var(--admin-border));
  border-radius:10px;background:color-mix(in srgb, rgb(var(--v-theme-info)) 8%, transparent);
  color:rgb(var(--v-theme-info));
}
.review-tip p{margin:0;color:var(--admin-heading);font-size:var(--admin-font-sm);line-height:1.5}
.review-page :deep(.app-data-table-page){flex:1;min-height:0}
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
.status-stack{display:grid;gap:4px;justify-items:center}
.status-stack small{max-width:140px;color:var(--admin-muted);font-size:var(--admin-font-xs);line-height:1.4;text-align:center}
.row-actions{display:flex;justify-content:flex-end;gap:6px;flex-wrap:wrap}
.reject-card{display:grid;gap:12px;padding:22px}
.reject-card h3{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg)}
.reject-card p{margin:0;color:var(--admin-muted);font-size:var(--admin-font-sm);line-height:1.5}
.reject-actions{display:flex;justify-content:flex-end;gap:8px}
@media(max-width:700px){.review-page{height:auto;overflow:visible}}
</style>
