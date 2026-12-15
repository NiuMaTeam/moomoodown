<script setup>
import { useNotificationStore } from '@/stores/notification'
import { getOrders } from '@/api/orders'
import { getApiError } from '@/api/http'
import OrderDetailDrawer from './components/OrderDetailDrawer.vue'
import {
  ALL_STATUS_FILTERS,
  CHANNEL_META,
  COMMERCE_STATUS_FILTERS,
  MEMBERSHIP_STATUS_FILTERS,
  PAYMENT_STATUS_FILTERS,
  ORDER_CHANNEL_FILTERS,
  ORDER_SOURCE_FILTERS,
  ORDER_TYPE_FILTERS,
  canClose,
  canRefund,
  formatAmount,
  statusMetaFor,
  userDisplay,
} from './config/orderOptions'

const notification = useNotificationStore()

const defaultFilters = () => ({
  keyword: '',
  channel: 'all',
  source: 'all',
  status: 'all',
  orderType: 'all',
  dateRange: [],
})
const filters = ref(defaultFilters())
const appliedFilters = ref(defaultFilters())
const page = ref(1)
const itemsPerPage = ref(20)
const totalItems = ref(0)
const loading = ref(false)
const items = ref([])
const detailOpen = ref(false)
const detailId = ref(null)
const detailChannel = ref('')
let loadSeq = 0

const statusFilterItems = computed(() => {
  const channel = filters.value.channel
  if (channel === 'commerce') return COMMERCE_STATUS_FILTERS
  if (channel === 'membership') return MEMBERSHIP_STATUS_FILTERS
  if (channel === 'payment') return PAYMENT_STATUS_FILTERS
  return ALL_STATUS_FILTERS
})

const searchFields = computed(() => [
  { key: 'keyword', type: 'text', label: '订单搜索', placeholder: '订单号 / 用户 / 标题', icon: 'mdi-magnify' },
  { key: 'channel', type: 'select', label: '渠道', items: ORDER_CHANNEL_FILTERS },
  { key: 'source', type: 'select', label: '来源', items: ORDER_SOURCE_FILTERS },
  { key: 'status', type: 'select', label: '状态', items: statusFilterItems.value },
  { key: 'orderType', type: 'select', label: '类型', items: ORDER_TYPE_FILTERS },
  { key: 'dateRange', type: 'daterange', label: '下单时间' },
])

const headers = [
  { title: '订单', key: 'order', sortable: false },
  { title: '用户', key: 'user', sortable: false },
  { title: '渠道', key: 'channel', align: 'center', sortable: false },
  { title: '来源', key: 'source', align: 'center', sortable: false },
  { title: '金额', key: 'pay_amount', align: 'end', sortable: false },
  { title: '状态', key: 'status', align: 'center', sortable: false },
  { title: '下单时间', key: 'created_at', sortable: false },
  { title: '操作', key: 'actions', align: 'end', sortable: false },
]

watch(() => filters.value.channel, (next, prev) => {
  if (next !== prev) filters.value.status = 'all'
})

function buildListParams() {
  const f = appliedFilters.value
  const params = {
    page: page.value,
    page_size: itemsPerPage.value < 0 ? 100 : itemsPerPage.value,
    channel: f.channel || 'all',
  }
  const keyword = String(f.keyword || '').trim()
  if (keyword) params.keyword = keyword
  if (f.source && f.source !== 'all') params.source = f.source
  if (f.status && f.status !== 'all') params.status = Number(f.status)
  if (f.orderType && f.orderType !== 'all') params.order_type = f.orderType
  const range = Array.isArray(f.dateRange) ? f.dateRange : []
  if (range[0]) params.created_from = range[0]
  if (range[1]) params.created_to = range[1]
  return params
}

async function loadItems(showFeedback = false) {
  const seq = ++loadSeq
  loading.value = true
  try {
    const result = await getOrders(buildListParams())
    if (seq !== loadSeq) return
    const rows = Array.isArray(result) ? result : (result?.items || [])
    const pagination = result?.pagination || {}
    items.value = rows
    totalItems.value = Number(pagination.total ?? rows.length)
    if (showFeedback) notification.success('订单列表已刷新')
  } catch (error) {
    if (seq !== loadSeq) return
    notification.error(getApiError(error, '订单列表加载失败'))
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

function openDetail(item) {
  detailId.value = item.id
  detailChannel.value = item.channel
  detailOpen.value = true
}

function rowKey(item) {
  return `${item.channel}-${item.id}`
}

watch([page, itemsPerPage], () => loadItems())
onMounted(() => loadItems())
</script>

<template>
  <div class="order-page">
    <AppDataTablePage
      v-model:filters="filters"
      v-model:page="page"
      v-model:items-per-page="itemsPerPage"
      :search-fields="searchFields"
      search-description="查看资源购买、会员开通与管理员赠送订单"
      :headers="headers"
      :items="items"
      :item-value="rowKey"
      :total-items="totalItems"
      :loading="loading"
      table-title="订单列表"
      :show-create="false"
      @search="search"
      @reset="resetSearch"
      @refresh="loadItems(true)"
    >
      <template #item.order="{ item }">
        <div class="order-cell">
          <strong>{{ item.title || '—' }}</strong>
          <small>{{ item.order_no || `#${item.id}` }}</small>
        </div>
      </template>

      <template #item.user="{ item }">
        <div class="user-cell">
          <strong>{{ userDisplay(item.user) }}</strong>
          <small v-if="item.user_id">#{{ item.user_id }}</small>
        </div>
      </template>

      <template #item.channel="{ item }">
        <VChip size="small" variant="tonal" :color="CHANNEL_META[item.channel]?.color">
          {{ CHANNEL_META[item.channel]?.title || item.channel }}
        </VChip>
      </template>

      <template #item.source="{ item }">
        <VChip
          size="small"
          variant="tonal"
          :color="item.source === 'admin_gift' ? 'info' : 'default'"
        >
          {{ item.source_label || '—' }}
        </VChip>
      </template>

      <template #item.pay_amount="{ item }">
        <span class="amount-cell">{{ formatAmount(item.pay_amount) }}</span>
      </template>

      <template #item.status="{ item }">
        <VChip size="small" variant="tonal" :color="statusMetaFor(item).color">
          {{ statusMetaFor(item).title }}
        </VChip>
      </template>

      <template #item.created_at="{ item }">
        <span class="time-cell">{{ item.created_at || '—' }}</span>
      </template>

      <template #item.actions="{ item }">
        <div class="row-actions">
          <VBtn
            icon="mdi-eye-outline"
            variant="text"
            size="small"
            title="详情"
            @click="openDetail(item)"
          />
          <VChip
            v-if="canClose(item)"
            size="x-small"
            variant="text"
            color="warning"
            class="hint-chip"
          >
            可关闭
          </VChip>
          <VChip
            v-else-if="canRefund(item)"
            size="x-small"
            variant="text"
            color="error"
            class="hint-chip"
          >
            可退款
          </VChip>
        </div>
      </template>
    </AppDataTablePage>

    <OrderDetailDrawer
      v-model="detailOpen"
      :order-id="detailId"
      :channel="detailChannel"
      @changed="loadItems()"
    />
  </div>
</template>

<style scoped>
.order-page{height:100%;min-height:0;padding:12px 0;overflow:hidden}
.order-cell,.user-cell{display:grid;gap:2px;min-width:120px}
.order-cell strong,.user-cell strong{overflow:hidden;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600;text-overflow:ellipsis;white-space:nowrap}
.order-cell small,.user-cell small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.amount-cell{color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:600}
.time-cell{font-size:var(--admin-font-sm);color:var(--admin-heading)}
.row-actions{display:flex;align-items:center;justify-content:flex-end;gap:2px}
.hint-chip{opacity:.85}
@media(max-width:700px){.order-page{height:auto;overflow:visible}}
</style>
