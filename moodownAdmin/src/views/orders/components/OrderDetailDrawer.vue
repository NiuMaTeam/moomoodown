<script setup>
import { getOrder, closeOrder, refundOrder } from '@/api/orders'
import { getApiError } from '@/api/http'
import { useNotificationStore } from '@/stores/notification'
import {
  CHANNEL_META,
  canClose,
  canRefund,
  formatAmount,
  statusMetaFor,
  userDisplay,
} from '../config/orderOptions'

const props = defineProps({
  modelValue: Boolean,
  orderId: { type: [Number, String], default: null },
  channel: { type: String, default: '' },
})
const emit = defineEmits(['update:modelValue', 'changed'])

const notification = useNotificationStore()
const loading = ref(false)
const actionLoading = ref(false)
const detail = ref(null)
const closeDialog = ref(false)
const refundDialog = ref(false)
const reason = ref('')

const statusMeta = computed(() => statusMetaFor(detail.value))
const channelMeta = computed(() => CHANNEL_META[detail.value?.channel] || { title: '订单', color: 'default' })
const payTypeLabel = computed(() => {
  const map = { wechat: '微信', alipay: '支付宝', balance: '余额', manual: '后台开通' }
  const type = detail.value?.pay_type
  if (type) return map[type] || type
  return detail.value?.payment_status_label || '—'
})

async function loadDetail() {
  if (!props.orderId || !props.channel) return
  loading.value = true
  try {
    detail.value = await getOrder(props.orderId, props.channel)
  } catch (error) {
    notification.error(getApiError(error, '订单详情加载失败'))
    detail.value = null
  } finally {
    loading.value = false
  }
}

watch(
  () => [props.modelValue, props.orderId, props.channel],
  ([open]) => {
    if (open && props.orderId && props.channel) loadDetail()
    if (!open) {
      detail.value = null
      reason.value = ''
      closeDialog.value = false
      refundDialog.value = false
    }
  },
)

function close() {
  emit('update:modelValue', false)
}

function askClose() {
  reason.value = ''
  closeDialog.value = true
}

function askRefund() {
  reason.value = ''
  refundDialog.value = true
}

async function confirmClose() {
  actionLoading.value = true
  try {
    detail.value = await closeOrder(props.orderId, props.channel, reason.value)
    closeDialog.value = false
    notification.success('订单已关闭')
    emit('changed')
  } catch (error) {
    notification.error(getApiError(error, '关闭失败'))
  } finally {
    actionLoading.value = false
  }
}

async function confirmRefund() {
  const text = String(reason.value || '').trim()
  if (!text) {
    notification.error('请填写退款原因')
    return
  }
  actionLoading.value = true
  try {
    detail.value = await refundOrder(props.orderId, props.channel, text)
    refundDialog.value = false
    notification.success(props.channel === 'payment' ? '支付宝退款成功，用户余额已同步扣回' : '已标记退款')
    emit('changed')
  } catch (error) {
    notification.error(getApiError(error, '退款标记失败'))
  } finally {
    actionLoading.value = false
  }
}
</script>

<template>
  <VDialog
    :model-value="modelValue"
    content-class="order-detail-dialog"
    width="560"
    max-width="100%"
    location="right"
    transition="slide-x-reverse-transition"
    :z-index="3200"
    scrollable
    @update:model-value="$emit('update:modelValue', $event)"
  >
    <VCard class="order-detail" rounded="0">
      <header class="detail-header">
        <div>
          <h2>订单详情</h2>
          <p>{{ detail?.order_no || '查看订单信息、明细与操作' }}</p>
        </div>
        <div class="header-actions">
          <VBtn icon="mdi-refresh" variant="text" size="small" :loading="loading" title="刷新" @click="loadDetail" />
          <VBtn icon="mdi-close" variant="text" size="small" @click="close" />
        </div>
      </header>
      <VDivider />

      <div v-if="loading && !detail" class="loading-wrap">
        <VProgressCircular indeterminate color="primary" size="32" />
      </div>

      <template v-else-if="detail">
        <div class="detail-scroll">
          <section class="detail-section">
            <div class="meta-row">
              <VChip size="small" variant="tonal" :color="channelMeta.color">{{ channelMeta.title }}</VChip>
              <VChip size="small" variant="tonal" :color="statusMeta.color">{{ statusMeta.title }}</VChip>
              <VChip
                v-if="detail.source_label"
                size="small"
                variant="tonal"
                :color="detail.source === 'admin_gift' ? 'info' : 'default'"
              >
                {{ detail.source_label }}
              </VChip>
            </div>
            <dl class="info-grid">
              <div>
                <dt>用户</dt>
                <dd>{{ userDisplay(detail.user) }} <small v-if="detail.user_id">#{{ detail.user_id }}</small></dd>
              </div>
              <div>
                <dt>标题</dt>
                <dd>{{ detail.title || '—' }}</dd>
              </div>
              <div>
                <dt>应付金额</dt>
                <dd class="amount">{{ formatAmount(detail.pay_amount) }}</dd>
              </div>
              <div>
                <dt>原价</dt>
                <dd>{{ formatAmount(detail.original_amount) }}</dd>
              </div>
              <div>
                <dt>支付方式</dt>
                <dd>{{ payTypeLabel }}</dd>
              </div>
              <div>
                <dt>支付时间</dt>
                <dd>{{ detail.paid_at || '—' }}</dd>
              </div>
              <div>
                <dt>下单时间</dt>
                <dd>{{ detail.created_at || '—' }}</dd>
              </div>
              <div v-if="detail.duration_days != null && detail.channel === 'membership'">
                <dt>天数</dt>
                <dd>{{ detail.duration_days === 0 ? '永久' : `${detail.duration_days} 天` }}</dd>
              </div>
              <div v-if="detail.remark" class="span-2">
                <dt>备注</dt>
                <dd>{{ detail.remark }}</dd>
              </div>
            </dl>
          </section>

          <VDivider />
          <section class="detail-section">
            <h3>订单明细</h3>
            <div v-if="detail.items?.length" class="item-list">
              <div v-for="(row, idx) in detail.items" :key="row.id || idx" class="item-row">
                <div>
                  <strong>{{ row.item_title || row.item_type || '—' }}</strong>
                  <small v-if="row.version_name">{{ row.version_name }}</small>
                </div>
                <span>{{ formatAmount(row.pay_amount) }}</span>
              </div>
            </div>
            <p v-else class="empty-tip">暂无明细</p>
          </section>
        </div>

        <div v-if="canClose(detail) || canRefund(detail)" class="detail-footer">
          <VBtn
            v-if="canClose(detail)"
            variant="outlined"
            color="warning"
            :disabled="actionLoading"
            @click="askClose"
          >
            关闭订单
          </VBtn>
          <VBtn
            v-if="canRefund(detail)"
            color="error"
            variant="flat"
            :disabled="actionLoading"
            @click="askRefund"
          >
            {{ detail.channel === 'payment' ? '原路退款' : '标记退款' }}
          </VBtn>
        </div>
      </template>

      <div v-else class="loading-wrap empty-tip">暂无数据</div>
    </VCard>
  </VDialog>

  <VDialog v-model="closeDialog" width="420" :z-index="3300">
    <VCard class="confirm-card">
      <h3>关闭订单</h3>
      <p>仅待支付订单可关闭。可选填原因。</p>
      <VTextField v-model="reason" label="关闭原因" variant="outlined" density="compact" hide-details />
      <div>
        <VBtn variant="text" :disabled="actionLoading" @click="closeDialog = false">取消</VBtn>
        <VBtn color="warning" :loading="actionLoading" @click="confirmClose">确认关闭</VBtn>
      </div>
    </VCard>
  </VDialog>

  <VDialog v-model="refundDialog" width="420" :z-index="3300">
    <VCard class="confirm-card">
      <h3>{{ detail?.channel === 'payment' ? '支付宝原路退款' : '标记退款' }}</h3>
      <p v-if="detail?.channel === 'payment'">退款将原路退回支付宝，并同步扣回用户充值余额。操作不可撤销。</p>
      <p v-else>仅改订单状态，不会自动调用支付通道退款。</p>
      <VTextField v-model="reason" label="退款原因" variant="outlined" density="compact" hide-details />
      <div>
        <VBtn variant="text" :disabled="actionLoading" @click="refundDialog = false">取消</VBtn>
        <VBtn color="error" :loading="actionLoading" @click="confirmRefund">确认退款</VBtn>
      </div>
    </VCard>
  </VDialog>
</template>

<style scoped>
.order-detail{display:flex;height:100dvh;background:rgb(var(--v-theme-surface));flex-direction:column}
.detail-header{display:flex;min-height:92px;padding:17px 20px;align-items:center;justify-content:space-between;flex:none}
.detail-header h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:600}
.detail-header p{margin:4px 0 0;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.header-actions{display:flex;gap:2px}
.loading-wrap{display:grid;min-height:240px;place-items:center}
.detail-scroll{min-height:0;flex:1;overflow-y:auto}
.detail-section{padding:18px 20px}
.detail-section h3{margin:0 0 12px;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.meta-row{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:16px}
.info-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px 16px;margin:0}
.info-grid .span-2{grid-column:1/-1}
.info-grid dt{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.info-grid dd{margin:3px 0 0;color:var(--admin-heading);font-size:var(--admin-font-sm);word-break:break-all}
.info-grid dd small{margin-left:4px;color:var(--admin-muted)}
.info-grid .amount{font-weight:650}
.item-list{display:grid;gap:8px}
.item-row{display:flex;padding:10px 12px;align-items:center;justify-content:space-between;gap:12px;border:1px solid var(--admin-border);border-radius:8px}
.item-row strong{display:block;color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:600}
.item-row small{display:block;margin-top:3px;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.item-row span{flex:none;color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:600;font-variant-numeric:tabular-nums}
.empty-tip{margin:0;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.detail-footer{display:flex;padding:14px 20px;justify-content:flex-end;gap:8px;border-top:1px solid var(--admin-border);flex:none}
.confirm-card{padding:22px;display:grid;gap:12px}
.confirm-card h3{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg)}
.confirm-card p{margin:0;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.confirm-card>div:last-child{display:flex;justify-content:flex-end;gap:8px;margin-top:4px}
@media(max-width:560px){.info-grid{grid-template-columns:1fr}}
</style>
