<script setup>
import {
  PhBell,
  PhCalendarCheck,
  PhCoins,
  PhCreditCard,
  PhCrown,
  PhPackage,
  PhSealCheck,
  PhStar,
  PhTruck,
  PhWallet
} from '@phosphor-icons/vue'
import { EMPTY_ORDERS, EMPTY_STATS } from '~/utils/userCenter'

const props = defineProps({
  user: { type: Object, required: true },
  stats: { type: Object, default: () => ({ ...EMPTY_STATS }) },
  orders: { type: Object, default: () => ({ ...EMPTY_ORDERS }) },
  unreadCount: { type: Number, default: 0 }
})

const { openRecharge } = useRechargeDialog()
const { openSignIn } = useSignInDialog()
const { openVip } = useVipDialog()

const statItems = computed(() => [
  { label: '发布', value: Number(props.stats.published || 0) },
  { label: '购买', value: Number(props.stats.purchases || 0) },
  { label: '收藏', value: Number(props.stats.favorites || 0) },
  { label: '下载', value: Number(props.stats.downloads || 0) }
])

const orderItems = computed(() => [
  { label: '待付款', icon: PhCreditCard, badge: Number(props.orders.pending_payment || 0), status: 'pending_payment' },
  { label: '待处理', icon: PhPackage, badge: Number(props.orders.paid || 0), status: 'paid' },
  { label: '已完成', icon: PhTruck, badge: Number(props.orders.completed || 0), status: 'completed' },
  { label: '退款中', icon: PhStar, badge: Number(props.orders.refunding || 0), status: 'refunding' }
])

const settings = [
  { label: '消息通知', icon: PhBell, tone: 'orange', to: '/user/messages' },
  { label: '申请认证', icon: PhSealCheck, tone: 'blue', to: '/user/verification' },
  { label: '每日签到', icon: PhCalendarCheck, tone: 'pink', action: 'sign-in' }
]
</script>

<template>
  <section class="mobile-dashboard">
    <VCard class="brand-card" rounded="lg" elevation="0">
      <div>
        <strong>MOODOWN</strong>
        <span>{{ user.vip || '发现值得收藏的数字资源' }}</span>
      </div>
      <span class="brand-mark">M</span>
    </VCard>

    <VCard class="mobile-stats" rounded="lg" elevation="0">
      <div v-for="item in statItems" :key="item.label">
        <strong>{{ item.value }}</strong>
        <span>{{ item.label }}</span>
      </div>
    </VCard>

    <button class="mobile-vip" type="button" v-ripple @click="openVip">
      <span><PhCrown weight="fill" />{{ user.vip || '开通会员' }}</span>
      <strong>{{ user.vip ? '续费 / 升级会员' : '尊享会员权益' }}</strong>
      <i>›</i>
    </button>

    <VCard class="mobile-block" rounded="lg" elevation="0">
      <header>
        <strong>我的订单</strong>
        <NuxtLink to="/user/orders">全部 ›</NuxtLink>
      </header>
      <div class="order-grid">
        <NuxtLink
          v-for="item in orderItems"
          :key="item.label"
          class="order-item"
          :to="`/user/orders?status=${item.status}`"
        >
          <i>
            <component :is="item.icon" />
            <small v-if="item.badge">{{ item.badge > 99 ? '99+' : item.badge }}</small>
          </i>
          <span>{{ item.label }}</span>
        </NuxtLink>
      </div>
    </VCard>

    <div class="wallet-row">
      <VCard rounded="lg" elevation="0">
        <div class="mobile-money-actions">
          <button type="button" @click="openRecharge">充值</button>
          <NuxtLink to="/user/wallet?tab=withdraw">提现</NuxtLink>
        </div>
        <span>余额</span>
        <strong>¥ {{ Number(user.balance || 0).toFixed(2) }}</strong>
        <PhWallet />
      </VCard>
      <VCard to="/user/wallet?tab=points" rounded="lg" elevation="0">
        <span>积分</span>
        <strong>{{ user.points || 0 }}</strong>
        <PhCoins />
      </VCard>
    </div>

    <VCard class="mobile-block" rounded="lg" elevation="0">
      <header><strong>功能设置</strong></header>
      <div class="setting-grid">
        <template v-for="item in settings" :key="item.label">
          <button
            v-if="item.action === 'sign-in'"
            v-ripple
            class="setting-link"
            type="button"
            @click="openSignIn"
          >
            <component :is="item.icon" :class="item.tone" />
            <span>{{ item.label }}</span>
          </button>
          <NuxtLink v-else :to="item.to" v-ripple class="setting-link">
            <component :is="item.icon" :class="item.tone" />
            <span>{{ item.label }}</span>
            <small v-if="item.to === '/user/messages' && unreadCount">
              {{ unreadCount > 99 ? '99+' : unreadCount }}
            </small>
          </NuxtLink>
        </template>
      </div>
    </VCard>
  </section>
</template>

<style scoped lang="scss">
.mobile-dashboard { display: grid; gap: 10px; }
.brand-card{position:relative;display:flex;min-height:102px;padding:17px;align-items:center;overflow:hidden;background:linear-gradient(125deg,#12aebb,#25c6c4)!important;color:#fff!important}
.brand-card::before{position:absolute;right:-25px;width:150px;height:150px;border:28px solid rgba(255,255,255,.1);border-radius:50%;content:""}
.brand-card>div{display:grid;justify-items:start;gap:3px}
.brand-card strong{font-size:20px}
.brand-card span{color:rgba(255,255,255,.86);font-size:12px}
.brand-mark{position:absolute;right:24px!important;color:rgba(255,255,255,.88)!important;font-size:50px!important;font-weight:900;transform:rotate(-8deg)}
.mobile-stats{display:grid;padding:15px 8px;grid-template-columns:repeat(4,1fr);border:1px solid #e7ebf0}
.mobile-stats div{display:grid;place-items:center;gap:5px}
.mobile-stats div+div{border-left:1px solid #edf0f4}
.mobile-stats strong{font-size:18px}
.mobile-stats span{color:#929aa4;font-size:12px}
.mobile-vip{display:flex;width:100%;min-height:54px;padding:0 14px;align-items:center;gap:10px;border:0;border-radius:12px;background:linear-gradient(100deg,#35363a,#53545a);color:#ffd08a;cursor:pointer;text-align:left}
.mobile-vip span{display:flex;align-items:center;gap:5px;font-size:13px;font-weight:750}
.mobile-vip strong{margin-left:8px;color:#e9e9e9;font-size:12px}
.mobile-vip i{margin-left:auto;color:#fff;font-size:20px;font-style:normal}
.mobile-block{padding:15px;border:1px solid #e6eaf0}
.mobile-block header{display:flex;align-items:center;justify-content:space-between}
.mobile-block header strong{font-size:13px}
.order-grid{display:grid;margin-top:17px;grid-template-columns:repeat(4,1fr)}
.order-item,.setting-grid a,.setting-grid button{display:grid;place-items:center;gap:8px;color:#636d79;font-size:11px}
.order-item i{position:relative;display:grid;place-items:center;font-style:normal}
.order-item svg{width:22px;height:22px}
.order-item small{position:absolute;top:-8px;right:-9px;display:grid;width:16px;height:16px;place-items:center;border-radius:50%;background:#ff6671;color:#fff;font-size:9px}
.wallet-row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.wallet-row .v-card{position:relative;display:grid;min-height:72px;padding:13px;gap:5px;border:1px solid #e6eaf0}
.wallet-row .v-card:first-child{padding-bottom:42px}
.wallet-row span{color:#858e9a;font-size:11px}
.wallet-row strong{color:#3b82f6;font-size:16px}
.wallet-row .v-card:last-child strong{color:#f07824}
.wallet-row svg{position:absolute;right:13px;bottom:13px;color:#6b9ce9}
.mobile-money-actions{position:absolute;right:10px;bottom:9px;left:10px;display:flex;gap:6px}
.mobile-money-actions button,.mobile-money-actions a{display:grid;height:24px;flex:1;place-items:center;border:0;border-radius:6px;background:#edf5ff;color:#2878df;font-size:9px}
.setting-grid{display:grid;margin-top:17px;grid-template-columns:repeat(4,1fr)}
.setting-grid svg{width:25px;height:25px}
.setting-grid button{border:0;background:transparent;cursor:pointer}
.setting-link{position:relative}
.setting-link small{position:absolute;top:-4px;right:12px;display:grid;min-width:16px;height:16px;padding:0 3px;place-items:center;border-radius:999px;background:#ff6671;color:#fff;font-size:9px}
.orange{color:#ff824b}.blue{color:#528cf4}.pink{color:#ef598c}.violet{color:#7166e4}
</style>
