<script setup>
import { PhCoins, PhShoppingCartSimple, PhWallet, PhX } from '@phosphor-icons/vue'

const props = defineProps({
  modelValue: Boolean,
  itemTitle: { type: String, default: '' },
  pricing: { type: Object, default: () => ({}) },
  paymentMethods: { type: Array, default: () => [] },
  payMethod: { type: String, default: '' },
  loading: Boolean,
  error: { type: String, default: '' },
  pointsPrice: { type: Number, default: 0 }
})
const emit = defineEmits(['update:modelValue', 'update:payMethod', 'submit'])

const originalAmount = computed(() => Number(props.pricing?.original_amount || 0))
const payAmount = computed(() => Number(props.pricing?.pay_amount ?? originalAmount.value))
const discountAmount = computed(() => Number(props.pricing?.discount_amount || 0))
const discountRate = computed(() => Number(props.pricing?.discount_rate ?? 100))
const hasDiscount = computed(() => discountAmount.value > 0 && discountRate.value < 100)
const discountText = computed(() => {
  const value = discountRate.value / 10
  return `${Number.isInteger(value) ? value.toFixed(0) : value.toFixed(1)} 折`
})
const memberName = computed(() => String(props.pricing?.membership_name || 'VIP'))
const money = value => `¥${Number(value || 0).toFixed(2)}`
</script>

<template>
  <VDialog :model-value="modelValue" max-width="430" @update:model-value="emit('update:modelValue',$event)">
    <VCard class="unlock-dialog" rounded="xl" elevation="18">
      <header class="unlock-hero">
        <VBtn class="dialog-close" icon variant="text" size="small" aria-label="关闭" @click="emit('update:modelValue',false)"><PhX /></VBtn>
        <PhShoppingCartSimple :size="38" weight="duotone" />
        <h2>确认购买</h2>
        <p>购买成功后即可继续阅读完整内容</p>
      </header>
      <div class="unlock-body">
        <div class="resource-line"><span>付费全文</span><strong>{{ itemTitle }}</strong></div>
        <div class="price-card">
          <div><span>实付价格</span><small v-if="hasDiscount"><b>{{ memberName }} {{ discountText }}</b><del>{{ money(originalAmount) }}</del></small></div>
          <strong>{{ money(payAmount) }}</strong>
        </div>
        <div v-if="hasDiscount" class="discount-line">会员权益已生效，本次优惠 {{ money(discountAmount) }}</div>
        <div class="payment-title">请选择支付方式</div>
        <div v-if="paymentMethods.length" class="payment-methods">
          <button v-for="method in paymentMethods" :key="method.id" type="button" :class="{ active:payMethod===method.id }" @click="emit('update:payMethod',method.id)">
            <AlipayBrandIcon v-if="method.id==='alipay'" class="alipay-icon" :size="28" />
            <PhCoins v-else-if="method.id==='points'" :size="25" weight="duotone" />
            <PhWallet v-else :size="25" weight="duotone" />
            <span>{{ method.label }}</span>
          </button>
        </div>
        <div v-else class="payment-empty">后台暂未启用支付方式</div>
        <p v-if="error" class="dialog-error">{{ error }}</p>
        <VBtn color="primary" size="large" rounded="pill" block :loading="loading" :disabled="!payMethod" @click="emit('submit')">
          {{ payMethod === 'points' ? `立即兑换 ${pointsPrice} 积分` : `立即支付 ${money(payAmount)}` }}
        </VBtn>
      </div>
    </VCard>
  </VDialog>
</template>

<style scoped>
.unlock-dialog{overflow:hidden;background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}.unlock-hero{position:relative;display:grid;min-height:128px;padding:20px;place-items:center;align-content:center;overflow:hidden;background:radial-gradient(circle at 10% 0,rgba(255,255,255,.3) 0 62px,transparent 63px),radial-gradient(circle at 95% 5%,rgba(255,255,255,.28) 0 72px,transparent 73px),linear-gradient(135deg,#5cc1f3,#3494ee);color:#fff}.unlock-hero h2{margin:6px 0 0;font-size:18px}.unlock-hero p{margin:3px 0 0;color:rgba(255,255,255,.8);font-size:11px}.dialog-close{position:absolute!important;top:8px;right:8px;color:#fff!important;transition:transform .28s ease}.dialog-close:hover{transform:rotate(90deg) scale(1.08)}.unlock-body{display:grid;padding:15px 16px 18px;gap:12px}.resource-line{display:flex;align-items:flex-start;gap:9px}.resource-line>span{flex:none;padding:3px 7px;border-radius:5px;background:#ff6680;color:#fff;font-size:10px;font-weight:700}.resource-line strong{font-size:13px;line-height:1.6}.price-card{display:flex;padding:12px 14px;align-items:center;justify-content:space-between;border-radius:10px;background:rgba(var(--v-theme-on-surface),.045)}.price-card>div{display:grid;gap:5px}.price-card span,.payment-title{color:rgba(var(--v-theme-on-surface),.58);font-size:11px}.price-card small{display:flex;align-items:center;gap:7px;font-size:10px}.price-card small b{padding:2px 6px;border-radius:999px;background:#fff0dd;color:#e78212}.price-card del{color:rgba(var(--v-theme-on-surface),.42)}.price-card>strong{color:rgb(var(--v-theme-primary));font-size:20px}.discount-line{padding:8px 10px;border-radius:8px;background:rgba(var(--v-theme-warning),.09);color:rgb(var(--v-theme-warning));font-size:10px}.payment-methods{display:grid;grid-template-columns:repeat(auto-fit,minmax(96px,1fr));gap:9px}.payment-methods button{display:flex;height:68px;align-items:center;justify-content:center;gap:7px;border:1px solid rgba(var(--v-theme-on-surface),.1);border-radius:9px;background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface));cursor:pointer}.payment-methods button.active{border-color:rgb(var(--v-theme-primary));background:rgba(var(--v-theme-primary),.06)}.payment-methods span{font-size:12px}.alipay-icon{color:#1677ff}.payment-empty{padding:14px;border-radius:9px;background:rgba(var(--v-theme-on-surface),.04);color:rgba(var(--v-theme-on-surface),.55);font-size:11px;text-align:center}.dialog-error{margin:0;color:rgb(var(--v-theme-error));font-size:11px}
</style>
