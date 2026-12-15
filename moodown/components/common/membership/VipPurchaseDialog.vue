<script setup>
import {
  PhCheckCircle,
  PhCoin,
  PhCreditCard,
  PhCrown,
  PhLightning,
  PhChatCircle,
  PhWallet,
  PhX
} from '@phosphor-icons/vue'
import bl1 from '~/assets/bl1.png'
import bl2 from '~/assets/bl2.png'

const { vipOpen, closeVip } = useVipDialog()
const { fetchLevels, purchase } = useMembershipApi()
const { clientType, showCheckout } = useAlipayCheckout()
const { user, isLoggedIn, initAuth, updateProfile } = useAuthState()
const { openLogin } = useAuthDialog()
const { toastError, toastSuccess } = useAppToast()
const { site, ensureSite } = useSiteState()
const { openRecharge } = useRechargeDialog()
const { fetchOverview } = useUserApi()

const levels = ref([])
const loading = ref(false)
const paying = ref(false)
const selectedId = ref(null)
const payMethod = ref('')
const contactEmail = computed(() => site.value?.contact?.email || '')

const TIER_STYLES = [
  { key: 'gold', gradient: 'linear-gradient(135deg,#ff8fb8,#ffb35c)', soft: 'linear-gradient(180deg,#fff8ef,#ffe9c8)' },
  { key: 'diamond', gradient: 'linear-gradient(135deg,#6ea8ff,#9b7bff)', soft: 'linear-gradient(180deg,#f4f8ff,#e8eeff)' },
  { key: 'emerald', gradient: 'linear-gradient(135deg,#34d399,#059669)', soft: 'linear-gradient(180deg,#f0fdf7,#dcfce7)' },
  { key: 'ruby', gradient: 'linear-gradient(135deg,#fb7185,#e11d48)', soft: 'linear-gradient(180deg,#fff1f2,#ffe4e6)' }
]

const payMethods = computed(() => {
  const list = Array.isArray(site.value?.payment?.methods) ? site.value.payment.methods : []
  return list
    .map(item => ({
      id: String(item.id || ''),
      label: String(item.label || item.id || ''),
      enabled: Boolean(item.enabled)
    }))
    .filter(item => item.id)
})

const enabledPayMethods = computed(() => payMethods.value.filter(item => item.enabled))

const selected = computed(() => levels.value.find(item => item.id === selectedId.value) || null)
const selectedStyle = computed(() => {
  const index = Math.max(0, levels.value.findIndex(item => item.id === selectedId.value))
  return TIER_STYLES[index % TIER_STYLES.length]
})

const benefits = computed(() => {
  const raw = selected.value?.benefits
  if (Array.isArray(raw)) return raw.filter(item => typeof item === 'string' && item.trim())
  if (raw && typeof raw === 'object') {
    return Object.values(raw).filter(item => typeof item === 'string' && item.trim())
  }
  const fallback = []
  if (selected.value) {
    fallback.push(`资源购买 ${Number(selected.value.discount_rate || 100) / 10} 折`)
    fallback.push(`每日额外 ${Number(selected.value.daily_points || 0)} 积分`)
    if (Number(selected.value.daily_download_limit || 0) === 0) fallback.push('下载次数不限制')
    else fallback.push(`每日可下载 ${selected.value.daily_download_limit} 次`)
  }
  return fallback
})

const durationText = (days) => Number(days) === 0 ? '永久' : `${days} 天`
const priceText = (value) => {
  const price = Number(value || 0)
  return Number.isInteger(price) ? String(price) : price.toFixed(2)
}
const hasDiscount = computed(() => {
  if (!selected.value) return false
  return Number(selected.value.original_price || 0) > Number(selected.value.price || 0)
})

function syncPayMethod() {
  if (enabledPayMethods.value.some(item => item.id === payMethod.value)) return
  payMethod.value = enabledPayMethods.value[0]?.id || ''
}

async function loadLevels() {
  loading.value = true
  try {
    await ensureSite(true)
    syncPayMethod()
    const data = await fetchLevels()
    levels.value = Array.isArray(data) ? data : []
    if (!levels.value.some(item => item.id === selectedId.value)) {
      selectedId.value = levels.value[0]?.id || null
    }
  } catch (error) {
    toastError(error?.message || '会员档位加载失败')
    levels.value = []
  } finally {
    loading.value = false
  }
}

async function refreshCurrentUser() {
  if (!isLoggedIn.value) return
  try {
    const overview = await fetchOverview()
    if (overview?.user) updateProfile(overview.user)
  } catch {
    // 用户资料刷新失败不阻断会员档位和支付方式加载
  }
}

watch(vipOpen, async (open) => {
  if (!open) return
  initAuth()
  await Promise.all([loadLevels(), refreshCurrentUser()])
}, { immediate: true })

watch(enabledPayMethods, () => syncPayMethod(), { immediate: true })

async function submit() {
  if (!selected.value || paying.value) return
  if (!isLoggedIn.value) {
    closeVip()
    openLogin()
    return
  }
  if (!payMethod.value) {
    toastError('当前没有可用的支付方式，请先在后台开启')
    return
  }
  const method = enabledPayMethods.value.find(item => item.id === payMethod.value)
  if (!method) {
    toastError('请选择支付方式')
    return
  }

  paying.value = true
  try {
    const result = await purchase(selected.value.id, clientType(), payMethod.value)
    if (payMethod.value === 'balance' || result?.mode === 'balance') {
      if (result?.user) updateProfile(result.user)
      else if (result?.balance != null) updateProfile({ balance: result.balance })
      closeVip()
      toastSuccess('会员已开通')
      return
    }
    closeVip()
    await showCheckout(result, {
      subject: selected.value.name,
      amount: selected.value.price
    })
  } catch (error) {
    if (Number(error?.code) === 42252) {
      toastError(error.message || '余额不足')
      openRecharge()
      return
    }
    toastError(error?.message || '开通失败，请稍后重试')
  } finally {
    paying.value = false
  }
}
</script>

<template>
  <VDialog
    :model-value="vipOpen"
    max-width="610"
    content-class="vip-purchase-dialog-wrap"
    transition="dialog-bottom-transition"
    @update:model-value="(v) => !v && closeVip()"
  >
    <div class="vip-dialog">
      <button class="close-btn" type="button" aria-label="关闭" @click="closeVip">
        <PhX :size="18" />
      </button>

      <header class="vip-head">
        <div class="user-chip">
          <VAvatar size="42" color="primary">
            <img v-if="user?.avatar" class="user-avatar-image" :src="user.avatar" alt="">
            <span v-else>{{ (user?.name || '访客').slice(0, 1).toUpperCase() }}</span>
          </VAvatar>
          <div>
            <UserIdentityLine
              v-if="isLoggedIn"
              :user="user"
              :name="user?.name || 'MOODOWN 用户'"
            />
            <strong v-else>未登录用户</strong>
            <span>开通 VIP 会员，享受会员专属折扣以及多项特权</span>
          </div>
        </div>
      </header>

      <div v-if="loading" class="vip-loading">正在加载会员档位…</div>
      <template v-else-if="levels.length">
        <div class="tier-tabs">
          <button
            v-for="(level, index) in levels"
            :key="level.id"
            type="button"
            class="tier-tab"
            :class="{ active: selectedId === level.id }"
            :style="{
              '--tier-gradient': TIER_STYLES[index % TIER_STYLES.length].gradient,
              '--tier-color': level.color || 'rgb(var(--v-theme-primary))'
            }"
            @click="selectedId = level.id"
          >
            <img
              v-if="level.icon_url"
              class="tier-watermark"
              :src="level.icon_url"
              alt=""
              aria-hidden="true"
            >
            <span class="tier-icon">
              <img v-if="level.icon_url" :src="level.icon_url" :alt="level.name">
              <PhCrown v-else weight="fill" :size="22" />
            </span>
            <em>{{ level.name }}</em>
            <PhCheckCircle v-if="selectedId === level.id" class="tier-check" weight="fill" :size="20" />
          </button>
        </div>

        <div
          class="vip-body"
          :style="{
            '--soft-bg': selectedStyle.soft,
            '--tier-gradient': selectedStyle.gradient,
            '--tier-color': selected?.color || 'rgb(var(--v-theme-primary))'
          }"
        >
          <section class="benefit-panel">
            <img
              v-if="selected?.icon_url"
              class="benefit-backdrop"
              :src="selected.icon_url"
              alt=""
              aria-hidden="true"
            >
            <div class="benefit-mark">
              <img v-if="selected?.icon_url" :src="selected.icon_url" :alt="selected.name">
              <PhCrown v-else weight="fill" :size="36" />
            </div>
            <h3>{{ selected?.name }}</h3>
            <p>尊享专属特权</p>
            <ul>
              <li v-for="item in benefits" :key="item">{{ item }}</li>
              <li v-if="!benefits.length">开通后立即生效，享受站内会员权益</li>
            </ul>
            <PhCrown v-if="!selected?.icon_url" class="benefit-watermark" weight="fill" />
          </section>

          <section class="buy-panel">
            <button type="button" class="price-card active">
              <span v-if="hasDiscount" class="promo-tag"><PhLightning weight="fill" />限时活动</span>
              <div class="price-main">
                <strong><small>¥</small>{{ priceText(selected?.price) }}</strong>
                <del v-if="hasDiscount">¥{{ priceText(selected?.original_price) }}</del>
              </div>
              <span class="duration-pill">{{ durationText(selected?.duration_days) }}</span>
              <PhCheckCircle class="price-check" weight="fill" :size="22" />
            </button>

            <div class="points-bar">
              <PhCoin weight="fill" />
              <span>积分兑换会员</span>
              <small>即将开放</small>
            </div>

            <div class="notice-box">
              <p>购买后不支持退款</p>
              <p>VIP 权益仅适用于本站账号</p>
              <p>{{ contactEmail ? `如有疑问可联系：${contactEmail}` : '欢迎与站长联系获取帮助' }}</p>
            </div>

            <div class="pay-title">请选择支付方式</div>
            <div v-if="payMethods.length" class="pay-methods">
              <button
                v-for="method in payMethods"
                :key="method.id"
                type="button"
                class="pay-method"
                :class="{ active: payMethod === method.id, disabled: !method.enabled }"
                :disabled="!method.enabled"
                :title="method.enabled ? method.label : `${method.label}暂未开通`"
                @click="method.enabled && (payMethod = method.id)"
              >
                <AlipayBrandIcon v-if="method.id === 'alipay'" :size="26" />
                <PhWallet v-else-if="method.id === 'balance'" :size="22" />
                <PhChatCircle v-else-if="method.id === 'wechat'" :size="22" weight="fill" />
                <PhCreditCard v-else :size="22" />
                <em>{{ method.label }}</em>
                <PhCheckCircle v-if="payMethod === method.id && method.enabled" class="pay-check" weight="fill" :size="16" />
              </button>
            </div>
            <div v-else class="pay-empty">后台暂未配置可用支付方式</div>

            <VBtn
              class="pay-button"
              color="primary"
              size="large"
              rounded="pill"
              block
              :loading="paying"
              @click="submit"
            >
              {{ isLoggedIn ? '立即支付' : '登录后开通' }}
            </VBtn>
          </section>
        </div>
      </template>
      <div v-else class="vip-empty">后台暂未启用会员档位</div>

      <img class="deco deco-left" :src="bl1" alt="">
      <img class="deco deco-right" :src="bl2" alt="">
    </div>
  </VDialog>
</template>

<style scoped lang="scss">
.vip-dialog {
  position: relative;
  overflow: hidden;
  padding: 22px 24px 86px;
  border-radius: 22px;
  background: #fff;
  color: #2a3340;
}

.close-btn {
  position: absolute;
  top: 14px;
  right: 14px;
  z-index: 3;
  display: grid;
  width: 32px;
  height: 32px;
  place-items: center;
  border: 0;
  border-radius: 50%;
  background: rgba(15, 23, 42, 0.05);
  color: #64748b;
  cursor: pointer;
}

.vip-head { padding-right: 36px; }

.vip-head,
.tier-tabs,
.vip-body,
.vip-loading,
.vip-empty {
  position: relative;
  z-index: 2;
}

.user-chip {
  display: flex;
  align-items: center;
  gap: 12px;
}

.user-avatar-image {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.user-chip > div { display: grid; gap: 3px; min-width: 0; }

.user-chip strong {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 15px;
}

.user-chip small {
  padding: 2px 7px;
  border-radius: 999px;
  background: linear-gradient(135deg, #ffb35c, #ff7eb3);
  color: #fff;
  font-size: 10px;
  font-weight: 700;
}

.user-chip span {
  color: #8b95a3;
  font-size: 12px;
}

.tier-tabs {
  display: grid;
  margin-top: 18px;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 12px;
}

.tier-tab {
  position: relative;
  display: flex;
  min-height: 64px;
  padding: 0 18px;
  align-items: center;
  gap: 10px;
  border: 1px solid color-mix(in srgb, var(--tier-color) 14%, transparent);
  border-radius: 14px;
  background-color: rgba(var(--v-theme-surface), 0.72);
  background-image: linear-gradient(
    to bottom left,
    color-mix(in srgb, var(--tier-color) 76%, transparent) 0%,
    color-mix(in srgb, var(--tier-color) 38%, transparent) 52%,
    color-mix(in srgb, var(--tier-color) 7%, transparent) 100%
  );
  color: rgb(var(--v-theme-on-surface));
  cursor: pointer;
  box-shadow: 0 10px 24px rgba(80, 90, 120, 0.16);
  overflow: hidden;
}

.tier-watermark {
  position: absolute;
  top: 50%;
  right: -8px;
  width: 92px;
  height: 92px;
  transform: translateY(-50%) rotate(-8deg);
  object-fit: contain;
  opacity: 0.22;
  filter: saturate(0.9) brightness(1.12);
  pointer-events: none;
  user-select: none;
}

.tier-tab:not(.active) { opacity: 0.7; filter: saturate(0.82); }
.tier-tab.active {
  opacity: 1;
  transform: translateY(-1px);
  border-color: color-mix(in srgb, var(--tier-color) 30%, transparent);
  background-image: linear-gradient(
    to bottom left,
    color-mix(in srgb, var(--tier-color) 94%, transparent) 0%,
    color-mix(in srgb, var(--tier-color) 52%, transparent) 52%,
    color-mix(in srgb, var(--tier-color) 8%, transparent) 100%
  );
}

.tier-icon {
  position: relative;
  z-index: 1;
  display: grid;
  width: 34px;
  height: 34px;
  place-items: center;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.22);
  overflow: hidden;
}

.tier-icon img { width: 100%; height: 100%; object-fit: contain; }
.tier-tab em { position: relative; z-index: 1; font-style: normal; font-size: 16px; font-weight: 750; }
.tier-check { position: relative; z-index: 1; margin-left: auto; color: rgb(var(--v-theme-on-surface)); filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.12)); }

.vip-body {
  display: grid;
  margin-top: 16px;
  grid-template-columns: 0.92fr 1.08fr;
  gap: 16px;
}

.benefit-panel {
  position: relative;
  overflow: hidden;
  min-height: 340px;
  padding: 28px 22px;
  border-radius: 18px;
  background-color: rgba(var(--v-theme-surface), 0.68);
  background-image: linear-gradient(
    to bottom left,
    color-mix(in srgb, var(--tier-color) 28%, transparent) 0%,
    color-mix(in srgb, var(--tier-color) 10%, transparent) 48%,
    transparent 100%
  );
  text-align: center;
}

.benefit-backdrop {
  position: absolute;
  right: -38px;
  bottom: -24px;
  z-index: 0;
  width: 210px;
  height: 210px;
  object-fit: contain;
  opacity: 0.1;
  filter: saturate(0.75);
  pointer-events: none;
  user-select: none;
}

.benefit-mark {
  position: relative;
  z-index: 1;
  display: grid;
  width: 64px;
  height: 64px;
  margin: 8px auto 14px;
  place-items: center;
  color: color-mix(in srgb, var(--tier-color) 78%, rgb(var(--v-theme-on-surface)));
}

.benefit-mark img { width: 100%; height: 100%; object-fit: contain; }

.benefit-panel h3 {
  position: relative;
  z-index: 1;
  margin: 0;
  color: color-mix(in srgb, var(--tier-color) 76%, rgb(var(--v-theme-on-surface)));
  font-size: 28px;
  font-weight: 800;
}

.benefit-panel > p {
  position: relative;
  z-index: 1;
  margin: 6px 0 18px;
  color: color-mix(in srgb, var(--tier-color) 62%, rgb(var(--v-theme-on-surface)));
  font-size: 14px;
}

.benefit-panel ul {
  position: relative;
  z-index: 1;
  display: grid;
  gap: 12px;
  padding: 0;
  list-style: none;
}

.benefit-panel li {
  color: color-mix(in srgb, var(--tier-color) 70%, rgb(var(--v-theme-on-surface)));
  font-size: 14px;
  font-weight: 650;
}

.benefit-watermark {
  position: absolute;
  right: -18px;
  bottom: -28px;
  width: 180px;
  height: 180px;
  color: color-mix(in srgb, var(--tier-color) 12%, transparent);
}

.buy-panel { display: grid; align-content: start; gap: 12px; }

.price-card {
  position: relative;
  display: flex;
  min-height: 78px;
  padding: 16px 18px;
  align-items: center;
  gap: 12px;
  border: 1px solid color-mix(in srgb, var(--tier-color) 34%, transparent);
  border-radius: 14px;
  background: #fff;
  text-align: left;
  cursor: default;
}

.promo-tag {
  position: absolute;
  top: -10px;
  left: 14px;
  display: inline-flex;
  padding: 3px 9px;
  align-items: center;
  gap: 3px;
  border-radius: 999px;
  background: linear-gradient(135deg, #ff8a3d, #ff5d6c);
  color: #fff;
  font-size: 11px;
  font-weight: 700;
}

.price-main {
  display: flex;
  align-items: baseline;
  gap: 8px;
  color: #ef4444;
}

.price-main strong { font-size: 30px; font-weight: 850; line-height: 1; }
.price-main small { margin-right: 2px; font-size: 14px; }
.price-main del { color: #9aa3af; font-size: 13px; }

.duration-pill {
  margin-left: auto;
  padding: 5px 12px;
  border-radius: 999px;
  background: #dff7ff;
  color: #1f8fad;
  font-size: 12px;
  font-weight: 700;
}

.price-check { color: color-mix(in srgb, var(--tier-color) 82%, rgb(var(--v-theme-primary))); }

.points-bar {
  display: flex;
  height: 42px;
  padding: 0 14px;
  align-items: center;
  gap: 8px;
  border-radius: 10px;
  background: #e9f9ef;
  color: #1f9d57;
  font-size: 13px;
  font-weight: 650;
}

.points-bar small {
  margin-left: auto;
  color: #6aa987;
  font-size: 11px;
  font-weight: 500;
}

.notice-box {
  padding: 12px 14px;
  border-radius: 10px;
  background: #f3f5f8;
  color: #7b8593;
  font-size: 12px;
  line-height: 1.7;
}

.notice-box p { margin: 0; }

.pay-title {
  margin-top: 2px;
  color: #5f6b7a;
  font-size: 13px;
  font-weight: 650;
}

.pay-methods {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(88px, 1fr));
  gap: 10px;
}

.pay-method {
  position: relative;
  display: grid;
  height: 64px;
  place-items: center;
  gap: 4px;
  border: 1px solid rgba(var(--v-theme-on-surface), 0.09);
  border-radius: 12px;
  background: rgba(var(--v-theme-surface), 0.92);
  color: rgba(var(--v-theme-on-surface), 0.68);
  cursor: pointer;
  transition: border-color 0.2s ease, background-color 0.2s ease, color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
}

.pay-method:not(.disabled):hover {
  border-color: rgba(var(--v-theme-primary), 0.3);
  background: rgba(var(--v-theme-primary), 0.055);
  color: rgb(var(--v-theme-primary));
  transform: translateY(-1px);
}

.pay-method em {
  font-style: normal;
  font-size: 11px;
  line-height: 1;
}

.pay-empty {
  padding: 12px;
  border-radius: 10px;
  background: #f3f5f8;
  color: #8b95a3;
  font-size: 12px;
  text-align: center;
}

.pay-method.active {
  border-color: rgba(var(--v-theme-primary), 0.52);
  background: linear-gradient(145deg, rgba(var(--v-theme-primary), 0.14), rgba(var(--v-theme-primary), 0.045));
  color: rgb(var(--v-theme-primary));
  box-shadow: 0 7px 18px rgba(var(--v-theme-primary), 0.1);
}

.pay-method.disabled {
  opacity: 0.42;
  cursor: not-allowed;
}

.pay-check {
  position: absolute;
  top: 4px;
  right: 4px;
  color: rgb(var(--v-theme-primary));
}

.pay-button {
  height: 48px !important;
  margin-top: 4px;
  font-size: 15px !important;
  font-weight: 750 !important;
  letter-spacing: 0.04em;
}

.vip-loading,
.vip-empty {
  display: grid;
  min-height: 220px;
  place-items: center;
  color: #8b95a3;
  font-size: 14px;
}

.deco {
  position: absolute;
  bottom: 0;
  z-index: 1;
  width: 116px;
  height: auto;
  pointer-events: none;
  user-select: none;
}

.deco-left { left: -6px; bottom: -2px; }
.deco-right { right: -6px; bottom: -2px; }

@media (max-width: 760px) {
  .vip-dialog { padding: 18px 16px 78px; }
  .vip-body { grid-template-columns: 1fr; }
  .benefit-panel { min-height: 0; padding: 22px 16px; }
  .benefit-panel h3 { font-size: 22px; }
  .pay-methods { grid-template-columns: repeat(4, minmax(0, 1fr)); }
  .deco { width: 86px; }
}

/* Compact membership checkout: keep the hierarchy close to a payment dialog,
   rather than presenting a second full membership page inside the modal. */
@media (min-width: 761px) {
  .vip-dialog {
    padding: 14px 14px 58px;
    border: 1px solid rgba(var(--v-theme-on-surface), 0.05);
    border-radius: 14px;
  }

  .close-btn { top: 9px; right: 9px; width: 28px; height: 28px; }
  .vip-head { padding: 0 34px 0 2px; }
  .user-chip { gap: 9px; }
  .user-chip strong { font-size: 14px; }
  .user-chip span { font-size: 11px; }

  .tier-tabs {
    margin-top: 12px;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 8px;
  }

  .tier-tab {
    min-height: 72px;
    padding: 0 14px;
    border-radius: 9px;
    box-shadow: 0 7px 18px rgba(80, 90, 120, 0.14);
  }

  .tier-tab em { font-size: 15px; }

  .vip-body {
    margin-top: 10px;
    grid-template-columns: 190px minmax(0, 1fr);
    gap: 10px;
  }

  .benefit-panel {
    min-height: 354px;
    padding: 18px 16px 66px;
    border: 1px solid color-mix(in srgb, var(--tier-color) 18%, transparent);
    border-radius: 10px;
  }

  .benefit-mark { width: 54px; height: 54px; margin: 3px auto 8px; }
  .benefit-panel h3 { font-size: 19px; }
  .benefit-panel > p { margin: 4px 0 14px; font-size: 12px; }
  .benefit-panel ul { gap: 8px; }
  .benefit-panel li { font-size: 12px; }
  .benefit-watermark { width: 145px; height: 145px; }

  .buy-panel { min-width: 0; gap: 8px; }

  .price-card {
    width: 148px;
    min-height: 104px;
    padding: 18px 10px 10px;
    align-content: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 5px 7px;
    border-width: 1px;
    border-radius: 8px;
  }

  .promo-tag {
    top: -8px;
    left: 50%;
    padding: 2px 8px;
    transform: translateX(-50%);
    font-size: 9px;
    white-space: nowrap;
  }

  .price-main { justify-content: center; gap: 6px; }
  .price-main strong { font-size: 25px; }
  .price-main del { font-size: 11px; }
  .duration-pill { margin-left: 0; padding: 4px 11px; font-size: 10px; }
  .price-check { position: absolute; top: 5px; left: 5px; width: 17px; height: 17px; }

  .points-bar { height: 38px; padding: 0 12px; border-radius: 7px; font-size: 12px; }
  .notice-box { padding: 8px 11px; border-radius: 7px; font-size: 10px; line-height: 1.55; }
  .pay-title { margin-top: 0; font-size: 11px; }
  .pay-methods { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 7px; }
  .pay-method { height: 62px; border-radius: 8px; }
  .pay-button { height: 42px !important; margin-top: 0; font-size: 13px !important; }
  .deco { width: 108px; }
}
</style>

<style lang="scss">
.vip-purchase-dialog-wrap {
  box-shadow: none !important;
  background: transparent !important;
}

html.moodown-dark .vip-dialog {
  background: #151b24;
  color: #e8edf4;
}

html.moodown-dark .vip-dialog .close-btn {
  background: rgba(255, 255, 255, 0.06);
  color: #a4afbd;
}

html.moodown-dark .vip-dialog .user-chip span,
html.moodown-dark .vip-dialog .vip-loading,
html.moodown-dark .vip-dialog .vip-empty {
  color: #93a0b0;
}

html.moodown-dark .vip-dialog .price-card,
html.moodown-dark .vip-dialog .pay-method {
  background: rgba(var(--v-theme-surface), 0.7);
  border-color: rgba(var(--v-theme-primary), 0.2);
  color: #e8edf4;
}

html.moodown-dark .vip-dialog .pay-method:not(.active) {
  border-color: rgba(var(--v-theme-on-surface), 0.08);
}

html.moodown-dark .vip-dialog .pay-method.active {
  border-color: rgba(var(--v-theme-primary), 0.58);
  background: linear-gradient(145deg, rgba(var(--v-theme-primary), 0.24), rgba(var(--v-theme-primary), 0.08));
  color: rgb(var(--v-theme-primary));
  box-shadow: 0 8px 22px rgba(var(--v-theme-primary), 0.14);
}

html.moodown-dark .vip-dialog .notice-box,
html.moodown-dark .vip-dialog .pay-empty {
  background: #1b2430;
  color: #9aa6b5;
}

html.moodown-dark .vip-dialog .points-bar {
  background: rgba(34, 197, 94, 0.12);
}

html.moodown-dark .vip-dialog .duration-pill {
  background: rgba(56, 189, 248, 0.14);
  color: #7dd3fc;
}

html.moodown-dark .vip-dialog .pay-title {
  color: #a4afbd;
}
</style>
