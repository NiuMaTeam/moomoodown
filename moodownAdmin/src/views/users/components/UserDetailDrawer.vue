<script setup>
import { getUser } from '@/api/users'
import { getApiError } from '@/api/http'
import { useNotificationStore } from '@/stores/notification'

const props = defineProps({
  modelValue: Boolean,
  userId: { type: [Number, String], default: null },
})
const emit = defineEmits(['update:modelValue', 'grant', 'cancel', 'reset-password', 'cancel-verification'])

const notification = useNotificationStore()
const loading = ref(false)
const detail = ref(null)

const statusMeta = {
  0: { title: '禁用', color: 'warning' },
  1: { title: '正常', color: 'success' },
  2: { title: '注销', color: 'error' },
}

const membershipStatusMeta = {
  0: { title: '未生效', color: 'default' },
  1: { title: '生效中', color: 'success' },
  2: { title: '已过期', color: 'warning' },
  3: { title: '已取消', color: 'error' },
}

const orderStatusMeta = {
  0: '待支付',
  1: '已支付',
  2: '已完成',
  3: '已关闭',
  4: '退款中',
  5: '已退款',
}

const membershipPayStatusMeta = {
  0: '待支付',
  1: '已支付',
  2: '已退款',
  3: '已关闭',
}

const payTypeMeta = {
  wechat: '微信',
  alipay: '支付宝',
  balance: '余额',
  manual: '后台开通',
}

const displayName = computed(() => detail.value?.nickname || detail.value?.username || '—')
const membership = computed(() => detail.value?.membership || null)
const resourceOrders = computed(() => detail.value?.orders || [])
const membershipOrders = computed(() => detail.value?.membership_orders || [])

async function loadDetail() {
  if (!props.userId) return
  loading.value = true
  try {
    detail.value = await getUser(props.userId)
  } catch (error) {
    notification.error(getApiError(error, '会员详情加载失败'))
    detail.value = null
  } finally {
    loading.value = false
  }
}

watch(
  () => [props.modelValue, props.userId],
  ([open]) => {
    if (open && props.userId) loadDetail()
    if (!open) detail.value = null
  },
)

function close() {
  emit('update:modelValue', false)
}

function refresh() {
  return loadDetail()
}

defineExpose({ refresh })
</script>

<template>
  <VDialog
    :model-value="modelValue"
    content-class="user-detail-dialog"
    width="640"
    max-width="100%"
    location="right"
    transition="slide-x-reverse-transition"
    :z-index="3200"
    scrollable
    @update:model-value="$emit('update:modelValue', $event)"
  >
    <VCard class="user-detail" rounded="0">
      <header class="detail-header">
        <div>
          <h2>{{ displayName }}</h2>
          <p>查看资料、会员、订单与账户资产</p>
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

      <div v-else-if="detail" class="detail-scroll">
        <section class="profile-block">
          <VAvatar size="56" :color="detail.avatar_url ? undefined : 'primary'">
            <VImg v-if="detail.avatar_url" :src="detail.avatar_url" cover />
            <span v-if="!detail.avatar_url">{{ displayName.slice(0, 1).toUpperCase() }}</span>
          </VAvatar>
          <div>
            <strong>{{ displayName }}</strong>
            <small>@{{ detail.username }} · ID {{ detail.id }}</small>
            <div class="profile-actions">
              <VChip size="small" variant="tonal" :color="statusMeta[detail.status]?.color">
                {{ statusMeta[detail.status]?.title || '未知' }}
              </VChip>
              <VBtn size="small" variant="text" prepend-icon="mdi-key-outline" @click="$emit('reset-password', detail)">
                重置密码
              </VBtn>
            </div>
          </div>
        </section>

        <template v-if="detail.verification">
          <VDivider />
          <section class="detail-section verification-section">
            <div class="section-title"><h3>认证信息</h3><VBtn size="small" variant="text" color="error" @click="$emit('cancel-verification', detail)">取消认证</VBtn></div>
            <div class="verification-detail"><img v-if="detail.verification.icon_url" :src="detail.verification.icon_url"><VIcon v-else icon="mdi-check-decagram" color="primary"/><div><strong>{{detail.verification.name}}</strong><small>认证标识正在全站展示</small></div></div>
          </section>
        </template>

        <VDivider />
        <section class="detail-section">
          <h3>账号信息</h3>
          <dl class="info-grid">
            <div><dt>邮箱</dt><dd>{{ detail.email || '—' }}</dd></div>
            <div><dt>手机</dt><dd>{{ detail.mobile || '—' }}</dd></div>
            <div><dt>注册来源</dt><dd>{{ detail.register_source || '—' }}</dd></div>
            <div><dt>注册时间</dt><dd>{{ detail.created_at || '—' }}</dd></div>
            <div><dt>最后登录</dt><dd>{{ detail.last_login_at || '—' }}</dd></div>
            <div><dt>注册 IP</dt><dd>{{ detail.register_ip || '—' }}</dd></div>
          </dl>
        </section>

        <VDivider />
        <section class="detail-section">
          <div class="section-title">
            <h3>会员信息</h3>
            <div>
              <VBtn size="small" variant="tonal" color="primary" @click="$emit('grant', detail)">开通 / 续期</VBtn>
              <VBtn
                v-if="membership?.status === 1"
                size="small"
                variant="text"
                color="error"
                @click="$emit('cancel', detail)"
              >
                取消
              </VBtn>
            </div>
          </div>
          <template v-if="membership">
            <dl class="info-grid">
              <div><dt>档位</dt><dd>{{ membership.level_name }}（{{ membership.level_code }}）</dd></div>
              <div>
                <dt>状态</dt>
                <dd>
                  <VChip size="small" variant="tonal" :color="membershipStatusMeta[membership.status]?.color">
                    {{ membershipStatusMeta[membership.status]?.title }}
                  </VChip>
                </dd>
              </div>
              <div><dt>开始时间</dt><dd>{{ membership.started_at || '—' }}</dd></div>
              <div><dt>到期时间</dt><dd>{{ membership.is_permanent ? '永久' : (membership.expires_at || '—') }}</dd></div>
              <div><dt>来源</dt><dd>{{ membership.source || '—' }}</dd></div>
            </dl>
          </template>
          <p v-else class="empty-tip">尚未开通付费会员</p>
        </section>

        <VDivider />
        <section class="detail-section">
          <h3>账户资产</h3>
          <dl class="info-grid">
            <div><dt>积分</dt><dd>{{ Number(detail.points || 0).toLocaleString() }}</dd></div>
            <div><dt>余额</dt><dd>¥ {{ detail.balance || '0.00' }}</dd></div>
            <div v-if="detail.growth">
              <dt>成长等级</dt>
              <dd>{{ detail.growth.level_name || `Lv.${detail.growth.level}` }} · {{ detail.growth.experience }} EXP</dd>
            </div>
          </dl>
        </section>

        <VDivider />
        <section class="detail-section">
          <h3>会员订单</h3>
          <div v-if="membershipOrders.length" class="order-list">
            <div v-for="order in membershipOrders" :key="`m-${order.id}`" class="order-row">
              <div>
                <strong>{{ order.membership_name || '会员' }}</strong>
                <small>{{ order.order_no }} · {{ payTypeMeta[order.pay_type] || order.pay_type }}</small>
              </div>
              <div class="order-meta">
                <span>¥ {{ order.pay_amount }}</span>
                <small>{{ membershipPayStatusMeta[order.pay_status] || order.pay_status }} · {{ order.created_at }}</small>
              </div>
            </div>
          </div>
          <p v-else class="empty-tip">暂无会员订单</p>
        </section>

        <VDivider />
        <section class="detail-section">
          <h3>资源订单</h3>
          <div v-if="resourceOrders.length" class="order-list">
            <div v-for="order in resourceOrders" :key="`o-${order.id}`" class="order-row">
              <div>
                <strong>{{ order.order_type || '订单' }}</strong>
                <small>{{ order.order_no }}</small>
              </div>
              <div class="order-meta">
                <span>¥ {{ order.pay_amount }}</span>
                <small>{{ orderStatusMeta[order.status] || order.status }} · {{ order.created_at }}</small>
              </div>
            </div>
          </div>
          <p v-else class="empty-tip">暂无资源订单</p>
        </section>
      </div>
    </VCard>
  </VDialog>
</template>

<style scoped>
.user-detail{display:flex;height:100dvh;background:rgb(var(--v-theme-surface));flex-direction:column}
.detail-header{display:flex;min-height:92px;padding:17px 20px;align-items:center;justify-content:space-between;flex:none}
.detail-header h2{margin:0;color:var(--admin-heading);font-size:var(--admin-font-lg);font-weight:600}
.detail-header p{margin:4px 0 0;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.header-actions{display:flex;gap:2px}
.loading-wrap{display:grid;min-height:240px;place-items:center}
.detail-scroll{min-height:0;flex:1;overflow-y:auto}
.profile-block{display:flex;padding:20px;align-items:center;gap:14px}
.profile-block strong{display:block;color:var(--admin-heading);font-size:var(--admin-font-md)}
.profile-block small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.profile-actions{display:flex;margin-top:8px;align-items:center;gap:4px}
.verification-detail{display:flex;align-items:center;gap:10px}.verification-detail img{width:30px;height:30px;object-fit:contain}.verification-detail>div{display:grid;gap:3px}.verification-detail strong{font-size:var(--admin-font-sm)}.verification-detail small{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.detail-section{padding:18px 20px}
.detail-section h3{margin:0 0 12px;color:var(--admin-heading);font-size:var(--admin-font-md);font-weight:600}
.section-title{display:flex;margin-bottom:12px;align-items:center;justify-content:space-between;gap:8px}
.section-title h3{margin:0}
.section-title>div{display:flex;gap:4px}
.info-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px 16px;margin:0}
.info-grid dt{color:var(--admin-muted);font-size:var(--admin-font-xs)}
.info-grid dd{margin:3px 0 0;color:var(--admin-heading);font-size:var(--admin-font-sm);word-break:break-all}
.empty-tip{margin:0;color:var(--admin-muted);font-size:var(--admin-font-sm)}
.order-list{display:grid;gap:8px}
.order-row{display:flex;padding:10px 12px;align-items:center;justify-content:space-between;gap:12px;border:1px solid var(--admin-border);border-radius:8px}
.order-row strong{display:block;color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:600}
.order-row small,.order-meta small{display:block;margin-top:3px;color:var(--admin-muted);font-size:var(--admin-font-xs)}
.order-meta{text-align:right}
.order-meta span{color:var(--admin-heading);font-size:var(--admin-font-sm);font-weight:600;font-variant-numeric:tabular-nums}
@media(max-width:640px){.info-grid{grid-template-columns:1fr}.order-row{align-items:flex-start;flex-direction:column}.order-meta{text-align:left}}
</style>
