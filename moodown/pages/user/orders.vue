<script setup>
import { PhPackage } from '@phosphor-icons/vue'

definePageMeta({ layout: 'user-center' })
const route = useRoute()
const router = useRouter()
const { fetchOrders } = useUserApi()
const { toastError } = useAppToast()

const tabs = [
  { value: 'all', label: '全部' },
  { value: 'pending_payment', label: '待付款' },
  { value: 'paid', label: '待处理' },
  { value: 'completed', label: '已完成' },
  { value: 'refunding', label: '退款中' }
]
const allowed = new Set(tabs.map(item => item.value))
const active = ref(allowed.has(String(route.query.status || '')) ? String(route.query.status) : 'all')
const items = ref([])
const page = ref(1)
const totalPages = ref(1)
const loading = ref(false)
const statusText = status => ({ 0: '待付款', 1: '待处理', 2: '已完成', 3: '已关闭', 4: '退款中', 5: '已退款' }[status] || '未知')
const statusColor = status => ({ 0: 'warning', 1: 'info', 2: 'success', 3: 'default', 4: 'error', 5: 'default' }[status] || 'default')

async function load(reset = false) {
  if (reset) page.value = 1
  loading.value = true
  try {
    const data = await fetchOrders({ status: active.value, page: page.value, pageSize: 10 })
    items.value = data?.items || []
    totalPages.value = Number(data?.pagination?.total_pages || 1)
  } catch (error) {
    toastError(error?.message || '订单加载失败')
  } finally {
    loading.value = false
  }
}

async function changeTab(value) {
  active.value = value
  await router.replace({ query: value === 'all' ? {} : { status: value } })
  await load(true)
}

onMounted(() => load(true))
useSeoMeta({ title: '我的订单' })
</script>

<template>
  <main class="orders-page">
    <VTabs :model-value="active" class="order-tabs" color="primary" density="comfortable" grow @update:model-value="changeTab">
      <VTab v-for="item in tabs" :key="item.value" :value="item.value">{{ item.label }}</VTab>
    </VTabs>
    <section v-if="loading" class="order-loading"><VProgressCircular indeterminate color="primary" size="34" width="3" /></section>
    <section v-else-if="!items.length" class="empty-state">
      <PhPackage weight="duotone" /><strong>暂无{{ tabs.find(item => item.value === active)?.label }}订单</strong><span>购买资源或解锁章节后，订单会显示在这里</span>
    </section>
    <section v-else class="order-list">
      <article v-for="order in items" :key="order.id" class="order-card">
        <header><span>订单号：{{ order.order_no }}</span><time>{{ order.created_at }}</time><VChip :color="statusColor(order.status)" size="small" variant="tonal">{{ statusText(order.status) }}</VChip></header>
        <div v-for="product in order.items" :key="product.id" class="product-row">
          <VImg v-if="product.cover_url" :src="product.cover_url" width="58" height="58" cover rounded="lg" />
          <div v-else class="cover-placeholder"><PhPackage /></div>
          <div class="product-info"><strong>{{ product.title || '资源订单' }}</strong><span>数量 × {{ product.quantity || 1 }}</span></div>
          <b>¥{{ Number(product.pay_amount || 0).toFixed(2) }}</b>
        </div>
        <footer><span>共 {{ order.items.length }} 项</span><strong>实付：¥{{ Number(order.pay_amount || 0).toFixed(2) }}</strong></footer>
      </article>
    </section>
    <footer v-if="totalPages > 1" class="pager"><VBtn size="small" variant="tonal" :disabled="page <= 1 || loading" @click="page--; load()">上一页</VBtn><span>{{ page }} / {{ totalPages }}</span><VBtn size="small" variant="tonal" :disabled="page >= totalPages || loading" @click="page++; load()">下一页</VBtn></footer>
  </main>
</template>

<style scoped lang="scss">
.orders-page{display:grid;gap:12px;padding-bottom:50px}.page-head{display:flex;padding:20px 22px;align-items:center;justify-content:space-between;border:1px solid rgba(var(--v-theme-on-surface),.06);border-radius:12px;background:rgb(var(--v-theme-surface))}.page-head h1{margin:0;font-size:20px}.page-head p{margin:5px 0 0;color:rgba(var(--v-theme-on-surface),.52);font-size:11px}.page-head>svg{width:31px;height:31px;color:rgb(var(--v-theme-primary))}.order-tabs{display:flex;padding:7px;border-radius:11px;background:rgb(var(--v-theme-surface));gap:4px;overflow-x:auto}.order-tabs button{height:38px;padding:0 18px;border:0;border-radius:8px;background:transparent;color:rgba(var(--v-theme-on-surface),.62);cursor:pointer;white-space:nowrap;font-size:12px}.order-tabs button.active{background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary));font-weight:700}.empty-state{display:grid;min-height:390px;place-items:center;align-content:center;border-radius:12px;background:rgb(var(--v-theme-surface));color:rgba(var(--v-theme-on-surface),.42);gap:9px}.empty-state svg{width:76px;height:76px;color:rgba(var(--v-theme-primary),.2)}.empty-state strong{color:rgba(var(--v-theme-on-surface),.68);font-size:14px}.empty-state span{font-size:11px}.order-list{display:grid;gap:10px}.order-card{overflow:hidden;border:1px solid rgba(var(--v-theme-on-surface),.07);border-radius:12px;background:rgb(var(--v-theme-surface))}.order-card>header,.order-card>footer{display:flex;min-height:46px;padding:0 16px;align-items:center;gap:13px;background:rgba(var(--v-theme-on-surface),.025);font-size:10px}.order-card>header time{margin-left:auto;color:rgba(var(--v-theme-on-surface),.45)}.product-row{display:grid;padding:15px 16px;grid-template-columns:58px minmax(0,1fr) auto;align-items:center;gap:12px}.cover-placeholder{display:grid;width:58px;height:58px;place-items:center;border-radius:8px;background:rgba(var(--v-theme-primary),.08);color:rgb(var(--v-theme-primary))}.product-info{display:grid;gap:6px}.product-info strong{font-size:13px}.product-info span{color:rgba(var(--v-theme-on-surface),.48);font-size:10px}.product-row>b{font-size:13px}.order-card>footer{justify-content:flex-end}.order-card>footer strong{font-size:12px}.pager{display:flex;align-items:center;justify-content:center;gap:12px;font-size:11px}@media(max-width:600px){.page-head{padding:16px}.product-row{grid-template-columns:48px minmax(0,1fr) auto;padding:12px}.cover-placeholder{width:48px;height:48px}.order-card>header time{display:none}}
.order-tabs{height:auto!important;min-height:54px;padding:6px;overflow:hidden!important;border:1px solid rgba(var(--v-theme-on-surface),.06)}.order-tabs :deep(.v-slide-group__container){min-height:42px;overflow:hidden}.order-tabs :deep(.v-slide-group__content){align-items:center}.order-tabs :deep(.v-tab){min-width:auto;height:42px;padding:0 18px;border-radius:8px;text-transform:none;font-size:12px}.order-tabs :deep(.v-tab-item--selected){background:rgba(var(--v-theme-primary),.08);font-weight:700}
.order-tabs :deep(.v-slide-group__content){width:100%}.order-tabs :deep(.v-tab){flex:1 1 20%;max-width:none}.order-loading{display:grid;min-height:390px;place-items:center;border-radius:12px;background:rgb(var(--v-theme-surface))}.orders-page{overflow:hidden}.order-tabs{scrollbar-width:none}.order-tabs::-webkit-scrollbar{display:none}
</style>
