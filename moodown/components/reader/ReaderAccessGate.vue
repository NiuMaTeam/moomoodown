<script setup>
import { PhBookOpen, PhCheckCircle, PhCrown, PhLockKey, PhShoppingCart, PhSignIn } from '@phosphor-icons/vue'

const props = defineProps({
  loggedIn: { type: Boolean, default: false },
  contentIndex: { type: Number, required: true },
  contentLabel: { type: String, default: '章节' },
  title: { type: String, default: '' },
  accessType: { type: String, default: 'paid' },
  price: { type: Number, default: 0 },
  pointsPrice: { type: Number, default: 0 },
  message: { type: String, default: '' }
})
const emit = defineEmits(['login', 'purchase'])
const isMemberOnly = computed(() => props.accessType === 'member')
const priceLabel = computed(() => {
  if (props.price > 0 && props.pointsPrice > 0) return `¥ ${props.price.toFixed(2)} 或 ${props.pointsPrice} 积分`
  if (props.price > 0) return `¥ ${props.price.toFixed(2)}`
  if (props.pointsPrice > 0) return `${props.pointsPrice} 积分`
  return '待定价'
})
</script>

<template>
  <div class="access-gate">
    <VCard class="gate-card" rounded="xl" elevation="0">
      <span class="lock-emblem"><PhLockKey weight="duotone" /></span>
      <p class="eyebrow">PREMIUM CONTENT</p>
      <h1>第 {{ contentIndex }} {{ contentLabel }}需要解锁</h1>
      <p class="description">{{ message || (!loggedIn ? '登录后可检查你的会员与章节阅读权益' : isMemberOnly ? `开通会员后即可继续阅读《${title}》` : `解锁后即可继续阅读《${title}》当前内容`) }}</p>

      <div v-if="loggedIn && isMemberOnly" class="member-only">
        <PhCrown /><strong>会员专属内容</strong><span>有效会员可免费阅读本章节</span>
      </div>
      <div v-else-if="loggedIn" class="price-options">
        <button type="button" class="price-option active" @click="emit('purchase', 'single')">
          <span>解锁本章节</span><strong>{{ priceLabel }}</strong><small>按本章节实际定价</small>
        </button>
      </div>

      <div class="benefits">
        <span><PhCheckCircle weight="fill" />免费章节无需登录即可阅读</span>
        <span><PhCheckCircle weight="fill" />{{ isMemberOnly ? '会员有效期内免费阅读' : '解锁记录与账号绑定' }}</span>
        <span><PhBookOpen />支持手机与电脑阅读</span>
      </div>

      <VBtn v-if="!loggedIn" block color="primary" size="large" @click="emit('login')"><PhSignIn />登录后继续</VBtn>
      <VBtn v-else block color="primary" size="large" @click="emit('purchase', isMemberOnly ? 'member' : 'single')">
        <PhCrown v-if="isMemberOnly" /><PhShoppingCart v-else />{{ isMemberOnly ? '开通会员' : '立即解锁本章节' }}
      </VBtn>
    </VCard>
  </div>
</template>

<style scoped>
.access-gate{--gate-text:13px;--gate-small:12px;display:grid;position:fixed;z-index:120;inset:0;padding:82px 18px 24px;place-items:center;background:rgba(16,22,31,.38);backdrop-filter:blur(7px)}.gate-card{width:min(460px,100%);padding:30px;border:1px solid rgba(255,255,255,.72);background:rgba(255,255,255,.96)!important;font-size:var(--gate-text);text-align:center;box-shadow:0 28px 70px rgba(17,27,42,.25)!important}.lock-emblem{display:grid;width:58px;height:58px;margin:0 auto 14px;place-items:center;border-radius:18px;background:#eaf3ff;color:rgb(var(--v-theme-primary))}.lock-emblem svg{width:30px;height:30px}.eyebrow{margin:0;color:rgb(var(--v-theme-primary));font-size:var(--gate-small);font-weight:700;letter-spacing:.1em}.gate-card h1{margin:9px 0;font-size:20px;line-height:1.45}.description{margin:0;color:#727e8d;font-size:var(--gate-text);line-height:1.65}.price-options{display:grid;margin:20px 0 16px}.price-option{display:grid;padding:14px;border:1px solid #72a9fa;border-radius:11px;background:#f2f7ff;color:#657180;cursor:pointer;gap:5px;text-align:left}.price-option span,.price-option small{font-size:var(--gate-small);line-height:1.5}.price-option strong{color:rgb(var(--v-theme-primary));font-size:16px;line-height:1.45}.member-only{display:grid;margin:20px 0 16px;padding:16px;place-items:center;gap:6px;border:1px solid #e5bb55;border-radius:12px;background:#fff9e9;color:#8b6512}.member-only svg{width:24px;height:24px}.member-only strong{font-size:15px;line-height:1.45}.member-only span{font-size:var(--gate-small);line-height:1.5}.benefits{display:grid;margin:16px 0;grid-template-columns:1fr 1fr;gap:9px;text-align:left}.benefits span{display:flex;align-items:center;gap:6px;color:#606c7b;font-size:var(--gate-small);line-height:1.5}.benefits svg{width:15px;flex:none;color:#35a56c}.gate-card :deep(.v-btn__content){gap:6px;font-size:var(--gate-text)}@media(max-width:600px){.access-gate{padding-top:70px}.gate-card{padding:24px 19px}.gate-card h1{font-size:18px}.benefits{grid-template-columns:1fr}}
</style>
