<script setup>
import {
  PhArticle,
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

const orderItems = computed(() => [
  { label: '待付款', icon: PhCreditCard, value: Number(props.orders.pending_payment || 0), status: 'pending_payment' },
  { label: '待处理', icon: PhPackage, value: Number(props.orders.paid || 0), status: 'paid' },
  { label: '已完成', icon: PhTruck, value: Number(props.orders.completed || 0), status: 'completed' },
  { label: '退款中', icon: PhStar, value: Number(props.orders.refunding || 0), status: 'refunding' }
])
</script>

<template>
  <aside class="dashboard-nav">
    <VCard class="mini-brand" rounded="lg" elevation="0">
      <strong>MOODOWN</strong>
      <span>发现值得收藏的数字资源</span>
    </VCard>

    <VCard class="mini-stats" rounded="lg" elevation="0">
      <div><strong>{{ stats.published || 0 }}</strong><span>发布</span></div>
      <div><strong>{{ stats.purchases || 0 }}</strong><span>购买</span></div>
      <div><strong>{{ stats.favorites || 0 }}</strong><span>收藏</span></div>
      <div><strong>{{ stats.downloads || 0 }}</strong><span>下载</span></div>
    </VCard>

    <button class="open-vip" type="button" @click="openVip"><span><PhCrown />会员权益</span><small>{{ user.vip || '开通尊享权益' }}</small></button>

    <VCard class="nav-block" rounded="lg" elevation="0">
      <div class="block-title"><strong>我的订单</strong><NuxtLink to="/user/orders">全部 ›</NuxtLink></div>
      <div class="order-grid">
        <NuxtLink v-for="item in orderItems" :key="item.label" class="order-item" :to="`/user/orders?status=${item.status}`">
          <component :is="item.icon" />
          <span>{{ item.label }}</span>
          <small v-if="item.value">{{ item.value > 99 ? '99+' : item.value }}</small>
        </NuxtLink>
      </div>
    </VCard>

    <VCard class="balance-grid" rounded="lg" elevation="0">
      <div class="balance-actions"><button @click="openRecharge">充值</button><NuxtLink to="/user/wallet?tab=withdraw">提现</NuxtLink></div>
      <NuxtLink class="asset-link" to="/user/wallet?tab=wallet"><span>余额</span><strong>¥ {{ Number(user.balance || 0).toFixed(2) }}</strong><PhWallet /></NuxtLink>
      <NuxtLink class="asset-link" to="/user/wallet?tab=points"><span>积分</span><strong>{{ user.points || 0 }}</strong><PhCoins /></NuxtLink>
    </VCard>

    <VCard class="nav-block compact" rounded="lg" elevation="0">
      <div class="block-title"><strong>功能设置</strong></div>
      <div class="feature-grid">
        <button type="button" @click="openSignIn"><PhCalendarCheck /><span>每日签到</span></button>
        <NuxtLink to="/user/messages" class="msg-link">
          <PhBell />
          <span>消息通知</span>
          <small v-if="unreadCount">{{ unreadCount > 99 ? '99+' : unreadCount }}</small>
        </NuxtLink>
        <NuxtLink to="/user"><PhArticle /><span>用户中心</span></NuxtLink>
        <NuxtLink to="/user/verification"><PhSealCheck /><span>申请认证</span></NuxtLink>
      </div>
    </VCard>
  </aside>
</template>

<style scoped lang="scss">
.balance-grid{position:relative;padding-bottom:46px!important}.balance-actions{position:absolute!important;right:12px;bottom:10px;left:12px;display:flex!important;padding:0!important;gap:7px!important;border:0!important}.balance-actions button,.balance-actions a{display:grid;height:27px;flex:1;place-items:center;border:0;border-radius:7px;background:#edf5ff;color:#2878df;font-size:10px;cursor:pointer}.balance-actions a{background:#f3f4f6;color:#606976}
.dashboard-nav{display:grid;align-content:start;gap:12px;font-size:12px}.mini-brand{display:grid;min-height:86px;padding:17px;align-content:center;background:linear-gradient(125deg,#1da5b4,#37c8c4)!important;color:#fff!important}.mini-brand strong{font-size:18px;letter-spacing:.06em}.mini-brand span{margin-top:6px;color:rgba(255,255,255,.82);font-size:11px}.mini-stats{display:grid;padding:15px 8px;grid-template-columns:repeat(4,1fr);border:1px solid #e5e9ef}.mini-stats div{display:grid;place-items:center;gap:6px}.mini-stats div+div{border-left:1px solid #edf0f4}.mini-stats strong{font-size:17px}.mini-stats span{color:#838e9c;font-size:11px}.open-vip{display:flex;width:100%;height:44px;padding:0 13px;align-items:center;border:0;border-radius:9px;background:linear-gradient(100deg,#35363a,#53545a);color:#ffcc83;cursor:pointer}.open-vip span{display:flex;align-items:center;gap:5px;font-size:12px;font-weight:700}.open-vip small{margin-left:auto;color:#f3f3f3;font-size:10px}.nav-block,.balance-grid{padding:15px;border:1px solid #e4e9ef;background:rgba(255,255,255,.94)}.block-title{display:flex;align-items:center;justify-content:space-between}.block-title strong{font-size:13px}.block-title span{color:#838e9c;font-size:11px}.order-grid{display:grid;margin-top:16px;grid-template-columns:repeat(4,1fr)}.order-item{position:relative;display:grid;place-items:center;gap:7px;color:#596371;font-size:11px}.order-item svg{width:20px;height:20px}.order-item small{position:absolute;top:-7px;right:9px;display:grid;width:16px;height:16px;place-items:center;border-radius:50%;background:#ff6d71;color:#fff;font-size:9px}.balance-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}.balance-grid>div{position:relative;display:grid;padding:4px 5px;gap:6px}.balance-grid>div+div{border-left:1px solid #edf0f4}.balance-grid span{color:#838e9c;font-size:11px}.balance-grid strong{color:#3b82f6;font-size:15px}.balance-grid>div:last-child strong{color:#f07824}.balance-grid svg{position:absolute;right:5px;bottom:5px;color:#7baaf0}.compact{padding-bottom:12px}.feature-grid{display:grid;margin-top:15px;grid-template-columns:repeat(4,1fr)}.feature-grid a{position:relative;display:grid;place-items:center;gap:7px;color:#68717d;font-size:10px}.feature-grid svg{width:20px;height:20px;color:#4b91ea}.feature-grid a:nth-child(2) svg{color:#f17a82}.feature-grid a:nth-child(3) svg{color:#29a867}.feature-grid a:nth-child(4) svg{color:#826ee0}.msg-link small{position:absolute;top:-6px;right:10px;display:grid;min-width:16px;height:16px;padding:0 3px;place-items:center;border-radius:999px;background:#ff6d71;color:#fff;font-size:9px}@media(max-width:900px){.dashboard-nav{grid-template-columns:repeat(2,minmax(0,1fr))}.open-vip{grid-column:1/-1}.nav-block,.balance-grid{min-height:114px}}@media(max-width:580px){.dashboard-nav{grid-template-columns:1fr}.open-vip{grid-column:auto}}
.feature-grid button{position:relative;display:grid;padding:0;border:0;place-items:center;gap:7px;background:transparent;color:#68717d;cursor:pointer;font-size:10px}
.block-title a{color:#838e9c;font-size:11px}
.asset-link{position:relative;display:grid;padding:4px 5px;gap:6px;border-radius:7px}.asset-link:hover{background:rgba(59,130,246,.06)}.asset-link+.asset-link{border-left:1px solid #edf0f4}.asset-link:last-of-type strong{color:#f07824}
</style>
