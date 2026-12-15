<script setup>
const { dialog, closeCheckout } = useAlipayCheckout()

const successCopy = computed(() => {
  const isRecharge = String(dialog.value.subject || '').includes('充值')
  return isRecharge
    ? { title: '充值成功', description: '充值金额已存入账户余额', action: '查看我的钱包', target: '/user/wallet' }
    : { title: '开通成功', description: '会员权益已经生效，立即开始畅享内容', action: '进入会员中心', target: '/user' }
})

async function viewResult() {
  const target = successCopy.value.target
  closeCheckout()
  await navigateTo(target)
}
</script>

<template>
  <VDialog :model-value="dialog.open" max-width="430" persistent @update:model-value="value => !value && closeCheckout()">
    <VCard class="alipay-dialog" rounded="xl">
      <VBtn class="close" icon="mdi-close" variant="text" size="small" aria-label="关闭" @click="closeCheckout" />

      <template v-if="dialog.status === 'paid'">
        <section class="success-state">
          <div class="success-visual" aria-hidden="true">
            <span class="success-halo halo-one" />
            <span class="success-halo halo-two" />
            <span class="success-icon"><VIcon icon="mdi-check" size="36" /></span>
            <i class="spark spark-one" />
            <i class="spark spark-two" />
            <i class="spark spark-three" />
          </div>
          <p class="success-eyebrow">PAYMENT COMPLETE</p>
          <h2>{{ successCopy.title }}</h2>
          <p class="success-description">{{ successCopy.description }}</p>
          <div class="success-summary">
            <div><span>支付金额</span><strong>¥{{ Number(dialog.amount || 0).toFixed(2) }}</strong></div>
            <div><span>订单状态</span><strong class="status"><VIcon icon="mdi-check-decagram" size="15" /> 已完成</strong></div>
          </div>
          <p class="success-note"><VIcon icon="mdi-shield-check-outline" size="16" /> 支付结果已由支付宝安全确认</p>
          <div class="success-actions">
            <VBtn color="primary" size="large" rounded="lg" block @click="viewResult">{{ successCopy.action }}</VBtn>
            <VBtn variant="text" size="small" @click="closeCheckout">留在当前页面</VBtn>
          </div>
        </section>
      </template>

      <template v-else>
        <div class="alipay-mark" style="background:transparent;color:#1677ff"><AlipayBrandIcon :size="46" /></div>
        <h2>支付宝扫码支付</h2>
        <p>{{ dialog.subject }}</p>
        <strong>¥{{ Number(dialog.amount || 0).toFixed(2) }}</strong>
        <div class="qr"><img :src="dialog.qrImage" alt="支付宝付款二维码"></div>
        <small>请使用支付宝扫描二维码完成付款</small>
        <div class="order">订单号：{{ dialog.orderNo }}</div>
      </template>
    </VCard>
  </VDialog>
</template>

<style scoped>
.alipay-dialog{position:relative;padding:30px;text-align:center;overflow:hidden}.close{position:absolute;top:12px;right:12px;z-index:2}.alipay-mark{display:grid;width:46px;height:46px;margin:0 auto 12px;place-items:center;border-radius:13px;background:#1677ff;color:#fff;font-size:25px;font-weight:800}.alipay-dialog h2{margin:0;color:rgb(var(--v-theme-on-surface));font-size:20px}.alipay-dialog p{margin:7px 0;color:rgba(var(--v-theme-on-surface),.58);font-size:13px}.alipay-dialog>strong{display:block;margin:10px 0;color:#1677ff;font-size:28px}.qr{width:274px;height:274px;margin:8px auto 10px;padding:7px;border:1px solid rgba(var(--v-theme-on-surface),.1);border-radius:14px;background:#fff}.qr img{display:block;width:100%;height:100%}.alipay-dialog small{color:rgba(var(--v-theme-on-surface),.62);font-size:12px}.order{margin-top:14px;color:rgba(var(--v-theme-on-surface),.4);font-size:10px}
.success-state{padding:12px 2px 0}.success-visual{position:relative;width:104px;height:104px;margin:0 auto 13px}.success-halo,.success-icon{position:absolute;inset:0;margin:auto;border-radius:50%}.success-halo{animation:success-pulse 2.2s ease-out infinite;background:rgba(35,169,92,.12)}.halo-two{width:82px;height:82px;animation-delay:.45s}.success-icon{display:grid;width:68px;height:68px;place-items:center;background:linear-gradient(145deg,#35c878,#168d4e);box-shadow:0 14px 30px rgba(22,141,78,.25);color:#fff;animation:success-enter .55s cubic-bezier(.2,.8,.2,1) both}.spark{position:absolute;width:6px;height:6px;border-radius:50%;background:#f7b731}.spark-one{top:11px;right:12px}.spark-two{right:1px;bottom:27px;width:4px;height:4px;background:#5d87ff}.spark-three{bottom:13px;left:10px;width:5px;height:5px;background:#ff7a59}.success-eyebrow{margin:0 0 5px!important;color:#1ba15b!important;font-size:10px!important;font-weight:750;letter-spacing:.16em}.success-state h2{font-size:24px}.success-description{margin-top:7px!important;font-size:13px!important}.success-summary{display:grid;margin:22px 0 13px;padding:15px 18px;grid-template-columns:1fr 1fr;border:1px solid rgba(var(--v-theme-on-surface),.08);border-radius:14px;background:rgba(var(--v-theme-on-surface),.025);text-align:left}.success-summary>div{display:grid;gap:5px}.success-summary>div+div{padding-left:20px;border-left:1px solid rgba(var(--v-theme-on-surface),.08)}.success-summary span{color:rgba(var(--v-theme-on-surface),.48);font-size:11px}.success-summary strong{font-size:15px}.success-summary .status{display:flex;align-items:center;gap:3px;color:#1ba15b}.success-note{display:flex;justify-content:center;align-items:center;gap:5px;font-size:11px!important}.success-actions{display:grid;margin-top:18px;gap:4px}.success-actions :deep(.v-btn:first-child){height:44px;font-size:14px}.success-actions :deep(.v-btn:last-child){color:rgba(var(--v-theme-on-surface),.52);font-size:12px}@keyframes success-enter{from{opacity:0;transform:scale(.55) rotate(-12deg)}to{opacity:1;transform:none}}@keyframes success-pulse{0%{opacity:.65;transform:scale(.62)}75%,100%{opacity:0;transform:scale(1)}}
</style>
