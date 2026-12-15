<script setup>
import { PhArrowRight, PhClockCounterClockwise, PhCoin, PhCrown, PhGear, PhHeadset, PhWallet } from '@phosphor-icons/vue'

defineProps({
  user: { type: Object, required: true },
  activities: { type: Array, required: true }
})

const { openVip } = useVipDialog()
const { openRecharge } = useRechargeDialog()
</script>

<template>
  <aside class="user-side">
    <VCard class="wallet-card" rounded="xl" elevation="0">
      <div class="side-heading"><PhWallet /><strong>账户资产</strong></div>
      <div class="wallet-values">
        <div><span>账户余额</span><strong>¥ {{ Number(user.balance || 0).toFixed(2) }}</strong></div>
        <div><span>积分</span><strong>{{ user.points }}</strong></div>
      </div>
      <VBtn block color="primary" @click="openRecharge">充值余额</VBtn>
      <button type="button" class="upgrade-vip" @click="openVip">
        <PhCrown />升级会员 <PhArrowRight />
      </button>
    </VCard>

    <VCard class="activity-card" rounded="xl" elevation="0">
      <div class="side-heading"><PhClockCounterClockwise /><strong>最近动态</strong></div>
      <div class="activity-list">
        <div v-for="item in activities" :key="`${item.time}-${item.title}`">
          <span>{{ item.type }}</span>
          <p>{{ item.title }}</p>
          <small>{{ item.time }}</small>
        </div>
      </div>
    </VCard>

    <VCard class="quick-card" rounded="xl" elevation="0">
      <NuxtLink to="/user/profile"><PhGear />账号设置<PhArrowRight /></NuxtLink>
      <NuxtLink to="/category/notices"><PhHeadset />帮助与客服<PhArrowRight /></NuxtLink>
      <NuxtLink to="/user/check-in"><PhCoin />积分规则<PhArrowRight /></NuxtLink>
    </VCard>
  </aside>
</template>

<style scoped lang="scss">
.user-side { display: grid; align-content: start; gap: 14px; }
.wallet-card,
.activity-card,
.quick-card {
  padding: 17px;
  border: 1px solid #e2e7ee;
  background: rgba(255, 255, 255, 0.94);
}
.side-heading { display: flex; align-items: center; gap: 7px; }
.side-heading svg { color: #3b82f6; }
.side-heading strong { font-size: 14px; }
.wallet-values { display: grid; margin: 16px 0; grid-template-columns: 1fr 1fr; }
.wallet-values > div { display: grid; gap: 5px; }
.wallet-values > div + div { padding-left: 18px; border-left: 1px solid #e8ecf1; }
.wallet-values span { color: #8c95a1; font-size: 10px; }
.wallet-values strong { font-size: 18px; }
.upgrade-vip {
  display: flex;
  width: 100%;
  margin-top: 13px;
  align-items: center;
  justify-content: center;
  gap: 5px;
  border: 0;
  background: transparent;
  color: #d1971e;
  cursor: pointer;
  font-size: 11px;
}
.upgrade-vip svg:last-child { margin-left: auto; }
.activity-list { display: grid; margin-top: 14px; gap: 13px; }
.activity-list > div { position: relative; padding-left: 14px; }
.activity-list > div::before {
  position: absolute;
  top: 6px;
  left: 0;
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: #55a2ff;
  content: "";
  box-shadow: 0 0 0 4px rgba(85, 162, 255, 0.12);
}
.activity-list span { color: #4a8be2; font-size: 9px; }
.activity-list p { margin: 3px 0; color: #4c5562; font-size: 11px; line-height: 1.5; }
.activity-list small { color: #9aa2ad; font-size: 9px; }
.quick-card { padding: 7px; }
.quick-card a {
  display: grid;
  padding: 11px 10px;
  grid-template-columns: 20px 1fr 16px;
  align-items: center;
  gap: 7px;
  border-radius: 9px;
  color: #505966;
  font-size: 12px;
}
.quick-card a:hover { background: #f3f7fc; }
.quick-card a svg:first-child { color: #5894df; }
</style>
