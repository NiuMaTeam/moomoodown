<script setup>
const { rechargeOpen, closeRecharge } = useRechargeDialog()
const { recharge } = useMembershipApi()
const { clientType, showCheckout } = useAlipayCheckout()
const { isLoggedIn } = useAuthState()
const { openLogin } = useAuthDialog()
const { toastError } = useAppToast()

const presets = [10, 30, 50, 100, 200, 500]
const amount = ref(50)
const paying = ref(false)

async function submit() {
  if (!isLoggedIn.value) {
    closeRecharge()
    openLogin({ redirect: '/user?recharge=1' })
    return
  }
  const value = Number(amount.value)
  if (!value || value < 0.01) {
    toastError('请输入有效的充值金额')
    return
  }
  paying.value = true
  try {
    const result = await recharge(value, clientType())
    closeRecharge()
    await showCheckout(result, { subject: '账户充值', amount: value })
  } catch (error) {
    toastError(error?.message || '充值订单创建失败')
  } finally {
    paying.value = false
  }
}
</script>

<template>
  <VDialog v-model="rechargeOpen" max-width="480">
    <VCard class="recharge-dialog" rounded="xl">
      <header class="dialog-head">
        <span class="wallet-icon"><VIcon icon="mdi-wallet-plus-outline" size="25" /></span>
        <div><p>ACCOUNT RECHARGE</p><h2>账户充值</h2><span>充值后可用于购买资源与开通会员</span></div>
        <VBtn class="dialog-close" icon="mdi-close" variant="text" size="small" aria-label="关闭" @click="closeRecharge" />
      </header>

      <section class="amount-panel">
        <label for="recharge-amount">充值金额</label>
        <div class="amount-input"><span>¥</span><input id="recharge-amount" v-model.number="amount" type="number" min="0.01" step="0.01"></div>
        <small>单笔充值金额最低 ¥0.01</small>
      </section>

      <div class="preset-title"><span>快捷金额</span><small>人民币 CNY</small></div>
      <div class="presets">
        <button v-for="item in presets" :key="item" type="button" :class="{ active: Number(amount) === item }" @click="amount = item">
          <span>¥</span><strong>{{ item }}</strong><VIcon v-if="Number(amount) === item" icon="mdi-check-circle" size="15" />
        </button>
      </div>

      <div class="payment-method">
        <span class="alipay-mark" style="background:transparent;color:#1677ff"><AlipayBrandIcon :size="34" /></span>
        <div><strong>支付宝支付</strong><small>安全快捷，支付完成自动到账</small></div>
        <VIcon icon="mdi-check-circle" color="primary" size="20" />
      </div>

      <VBtn class="submit-button" color="primary" size="large" rounded="lg" block :loading="paying" @click="submit">
        确认充值 ¥{{ Number(amount || 0).toFixed(2) }}
      </VBtn>
      <footer><VIcon icon="mdi-shield-check-outline" size="15" />支付过程由支付宝提供安全保障</footer>
    </VCard>
  </VDialog>
</template>

<style scoped>
.recharge-dialog{position:relative;padding:0 24px 20px;overflow:hidden;color:rgb(var(--v-theme-on-surface))}.recharge-dialog::before{position:absolute;top:0;right:0;left:0;height:4px;background:linear-gradient(90deg,#3987ed,#48b4f0);content:""}.dialog-head{display:flex;padding:24px 0 18px;align-items:center;gap:12px}.wallet-icon{display:grid;width:48px;height:48px;flex:none;place-items:center;border-radius:15px;background:linear-gradient(145deg,#eaf3ff,#f4f8ff);color:#347fe6}.dialog-head>div{display:grid;flex:1;gap:2px}.dialog-head p{margin:0;color:#4d8ee9;font-size:9px;font-weight:750;letter-spacing:.13em}.dialog-head h2{margin:0;font-size:20px}.dialog-head span{color:rgba(var(--v-theme-on-surface),.5);font-size:11px}.dialog-close{align-self:flex-start}.amount-panel{padding:15px 17px;border:1px solid rgba(var(--v-theme-primary),.16);border-radius:13px;background:rgba(var(--v-theme-primary),.035)}.amount-panel label{display:block;color:rgba(var(--v-theme-on-surface),.58);font-size:11px}.amount-input{display:flex;margin:4px 0 3px;align-items:center;gap:7px;color:rgb(var(--v-theme-primary))}.amount-input>span{font-size:17px;font-weight:700}.amount-input input{min-width:0;width:100%;border:0;outline:0;background:transparent;color:rgb(var(--v-theme-on-surface));font:800 28px/1.2 inherit}.amount-panel small{color:rgba(var(--v-theme-on-surface),.4);font-size:10px}.preset-title{display:flex;margin:18px 1px 9px;align-items:center;justify-content:space-between}.preset-title span{font-size:12px;font-weight:650}.preset-title small{color:rgba(var(--v-theme-on-surface),.4);font-size:9px}.presets{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.presets button{position:relative;display:flex;height:48px;padding:0 12px;border:1px solid rgba(var(--v-theme-on-surface),.1);border-radius:10px;align-items:center;justify-content:center;gap:3px;background:transparent;color:inherit;cursor:pointer}.presets button>span{color:rgba(var(--v-theme-on-surface),.45);font-size:10px}.presets button strong{font-size:16px}.presets button .v-icon{position:absolute;top:5px;right:5px;color:rgb(var(--v-theme-primary))}.presets button:hover{border-color:rgba(var(--v-theme-primary),.45)}.presets button.active{border-color:rgb(var(--v-theme-primary));background:rgba(var(--v-theme-primary),.07);color:rgb(var(--v-theme-primary))}.payment-method{display:flex;margin:17px 0 0;padding:12px 13px;align-items:center;gap:10px;border-radius:11px;background:rgba(var(--v-theme-on-surface),.035)}.alipay-mark{display:grid;width:34px;height:34px;place-items:center;border-radius:9px;background:#1677ff;color:#fff;font-size:18px;font-weight:800}.payment-method>div{display:grid;flex:1;gap:2px}.payment-method strong{font-size:12px}.payment-method small{color:rgba(var(--v-theme-on-surface),.45);font-size:9px}.submit-button{height:46px!important;margin-top:16px;font-size:13px!important}.recharge-dialog footer{display:flex;margin-top:11px;align-items:center;justify-content:center;gap:5px;color:rgba(var(--v-theme-on-surface),.42);font-size:10px}@media(max-width:520px){.recharge-dialog{padding:0 17px 17px}.presets{grid-template-columns:repeat(2,1fr)}}
:global(html.moodown-dark) .recharge-dialog{background:rgb(var(--v-theme-surface))}
:global(html.moodown-dark) .wallet-icon{background:linear-gradient(145deg,rgba(59,130,246,.2),rgba(56,189,248,.08));color:#78b9ff}
</style>
