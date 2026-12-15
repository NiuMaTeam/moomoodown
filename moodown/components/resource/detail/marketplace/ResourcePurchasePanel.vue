<script setup>
import {
  PhCloudArrowDown,
  PhCopy,
  PhCrown,
  PhCurrencyCircleDollar,
  PhLockKey,
  PhShoppingCartSimple,
  PhWarningCircle
} from '@phosphor-icons/vue'

const props = defineProps({
  item: { type: Object, required: true },
  category: { type: Object, required: true },
  embedded: { type: Boolean, default: false }
})

const { openLogin } = useAuthDialog()
const { isLoggedIn, initAuth, updateProfile } = useAuthState()
const { toastSuccess, toastError } = useAppToast()
const { openVip } = useVipDialog()
const { fetchAccess, issueDownloadLinks, purchaseResource } = useResourceApi()
const { fetchLevels, fetchAccount } = useMembershipApi()
const { clientType, showCheckout, dialog: paymentDialog } = useAlipayCheckout()
const { site, ensureSite } = useSiteState()

const access = ref(null)
const links = ref([])
const loadingAccess = ref(false)
const issuing = ref(false)
const purchasing = ref(false)
const confirmOpen = ref(false)
const passwordOpen = ref(false)
const accessPassword = ref('')
const verifyingPassword = ref(false)
const payMethod = ref('')
const purchasePaymentNo = ref('')
const errorMessage = ref('')
const copiedId = ref(null)
const membershipLevels = ref([])
const discountLevels = computed(() => membershipLevels.value.filter(level => Number(level.discount_rate || 100) < 100))
const payMethods = computed(() => {
  const supported = new Set(['alipay', 'balance'])
  const methods = (Array.isArray(site.value?.payment?.methods) ? site.value.payment.methods : [])
    .filter(method => method?.enabled && supported.has(String(method.id || '')))
    .map(method => ({ id: String(method.id), label: String(method.label || method.id) }))
  if (access.value?.download_policy?.points_available) {
    methods.unshift({ id: 'points', label: `${access.value.download_policy.vip_points_price} 积分` })
  }
  if (access.value?.download_policy?.enabled && !access.value.download_policy.cash_available) {
    return methods.filter(method => method.id === 'points')
  }
  return methods
})
const syncPayMethod = () => {
  if (payMethods.value.some(method => method.id === payMethod.value)) return
  payMethod.value = payMethods.value[0]?.id || ''
}
const pricing = computed(() => access.value?.pricing || {
  original_amount: Number(props.item.price || 0),
  pay_amount: Number(props.item.price || 0),
  discount_amount: 0,
  discount_rate: 100
})

const providerLabel = (provider) => ({
  baidu: '百度网盘',
  quark: '夸克网盘',
  lanzou: '蓝奏云',
  aliyun: '阿里云盘',
  other: '其他网盘',
  custom: '自定义',
  direct: '原图附件'
}[String(provider || '').toLowerCase()] || provider || '网盘')

const priceText = computed(() => {
  const price = Number(access.value?.pricing?.pay_amount ?? props.item.price ?? 0)
  const points = Number(props.item.points_price || 0)
  if (props.item.access_type === 'free') return '免费'
  // VIP 积分入口可用时，主价格优先展示积分；现金如开放，留在支付弹窗中作为备选。
  if (access.value?.download_policy?.points_available) return `${points} 积分`
  if (price > 0) return `¥ ${price.toFixed(2)}`
  if (points > 0) return `${points} 积分`
  if (props.item.access_type === 'member') return '会员专属'
  return '待定价'
})

const isFree = computed(() =>
  props.item.access_type === 'free'
)

const accessLabel = computed(() => Number(props.item.allow_download) !== 1 ? '付费查看' : ({
  free: '免费下载',
  paid: '付费下载',
  member: '会员专属',
  password: '密码访问'
}[props.item.access_type] || '下载资源'))

const isContentOnly = computed(() => Number(props.item.allow_download) !== 1)
const purchaseLabel = computed(() => {
  const rate = Number(access.value?.pricing?.discount_rate ?? 100)
  const hasDiscount = Number(access.value?.pricing?.discount_amount || 0) > 0 && rate < 100
  const fold = rate / 10
  const discount = hasDiscount
    ? `${access.value?.pricing?.membership_name || 'VIP'} ${Number.isInteger(fold) ? fold.toFixed(0) : fold.toFixed(1)} 折 · `
    : ''
  return `${discount}${priceText.value} ${isContentOnly.value ? '解锁全文' : '购买资源'}`
})

const primaryAction = computed(() => {
  if (!access.value) return { key: 'load', label: '检查下载权限', tone: 'primary' }
  if (access.value.can_download) {
    return { key: 'download', label: links.value.length ? '刷新下载链接' : '获取下载链接', tone: 'primary' }
  }
  if (access.value.has_entitlement && isContentOnly.value) {
    return { key: 'owned-content', label: '已购买，查看内容', tone: 'primary' }
  }
  if (access.value.need_login) {
    return { key: 'login', label: '登录后下载', tone: 'primary' }
  }
  if (access.value.need_purchase) {
    return { key: 'purchase', label: purchaseLabel.value, tone: 'primary' }
  }
  if (access.value.need_membership) {
    return { key: 'member', label: '开通会员下载', tone: 'primary' }
  }
  if (access.value.need_password) {
    return { key: 'password', label: '输入提取密令', tone: 'primary' }
  }
  return { key: 'blocked', label: access.value.message || '暂不可下载', tone: 'secondary' }
})

const loadAccess = async () => {
  if (!props.item?.id) return
  loadingAccess.value = true
  errorMessage.value = ''
  try {
    access.value = await fetchAccess(props.item.id)
  } catch (error) {
    errorMessage.value = error?.message || '无法获取下载权限'
  } finally {
    loadingAccess.value = false
  }
}

const handlePrimary = async () => {
  errorMessage.value = ''
  const key = primaryAction.value.key

  if (key === 'login') {
    openLogin()
    return
  }

  if (key === 'owned-content') {
    document.querySelector('.hidden-block')?.scrollIntoView({ behavior: 'smooth', block: 'center' })
    return
  }

  if (key === 'purchase') {
    if (!isLoggedIn.value) {
      openLogin()
      return
    }
    await ensureSite(true)
    syncPayMethod()
    confirmOpen.value = true
    return
  }

  if (key === 'member') {
    openVip()
    return
  }

  if (key === 'password') {
    accessPassword.value = ''
    passwordOpen.value = true
    return
  }

  if (key === 'blocked') return

  issuing.value = true
  try {
    const result = await issueDownloadLinks(props.item.id)
    links.value = result?.links || []
    if (!links.value.length) {
      errorMessage.value = '暂无可用下载链接'
    }
    await loadAccess()
  } catch (error) {
    if (error?.code === 40301 || error?.code === 40101) {
      openLogin()
      return
    }
    errorMessage.value = error?.message || '获取下载链接失败'
  } finally {
    issuing.value = false
  }
}

const submitAccessPassword = async () => {
  if (!accessPassword.value.trim() || verifyingPassword.value) return
  verifyingPassword.value = true
  errorMessage.value = ''
  try {
    const result = await issueDownloadLinks(props.item.id, { access_password: accessPassword.value.trim() })
    links.value = result?.links || []
    access.value = { ...access.value, can_download: true, need_password: false, code: 0, message: '密码验证成功' }
    passwordOpen.value = false
    toastSuccess('密码验证成功')
  } catch (error) {
    toastError(error?.message || '访问密码错误')
  } finally {
    verifyingPassword.value = false
  }
}

const submitPurchase = async () => {
  if (purchasing.value) return
  if (!payMethod.value) {
    errorMessage.value = '后台暂未启用可用的支付方式'
    return
  }
  purchasing.value = true
  errorMessage.value = ''
  try {
    const result = await purchaseResource(props.item.id, clientType(), payMethod.value)
    purchasePaymentNo.value = result?.order_no || ''
    if (result?.mode === 'free' || result?.mode === 'balance' || result?.mode === 'points') {
      confirmOpen.value = false
      if (result?.balance != null) {
        updateProfile({ balance: Number(result.balance) })
      } else if (result?.mode === 'balance') {
        try {
          const account = await fetchAccount()
          updateProfile({ balance: Number(account?.wallet?.balance || 0) })
        } catch {}
      }
      await loadAccess()
      if (access.value?.can_download) {
        try {
          const download = await issueDownloadLinks(props.item.id)
          links.value = download?.links || []
        } catch (downloadError) {
          errorMessage.value = downloadError?.message || '购买成功，但下载链接获取失败'
        }
      }
      toastSuccess(result?.mode === 'points' ? '积分兑换成功，下载信息已解锁' : '支付成功，下载信息已解锁')
      return
    }
    confirmOpen.value = false
    await showCheckout(result, {
      subject: `购买资源：${props.item.title}`,
      amount: Number(result?.quote?.pay_amount ?? props.item.price ?? 0)
    })
  } catch (error) {
    errorMessage.value = error?.message || '创建资源订单失败'
    toastError(errorMessage.value)
  } finally {
    purchasing.value = false
  }
}

const copyText = async (text, id) => {
  if (!text) return false
  try {
    await navigator.clipboard.writeText(text)
    copiedId.value = id
    window.setTimeout(() => {
      if (copiedId.value === id) copiedId.value = null
    }, 1600)
    return true
  } catch {
    errorMessage.value = '复制失败，请手动选择'
    return false
  }
}

const copyLink = (link) => copyText(link.url, `url-${link.id}`)

const downloadDirect = async link => {
  try {
    const response = await fetch(link.url)
    if (!response.ok) throw new Error('download failed')
    const blobUrl = URL.createObjectURL(await response.blob())
    const anchor = document.createElement('a')
    anchor.href = blobUrl
    anchor.download = link.name || 'image'
    document.body.appendChild(anchor)
    anchor.click()
    anchor.remove()
    URL.revokeObjectURL(blobUrl)
  } catch {
    window.open(link.url, '_blank', 'noopener,noreferrer')
  }
}

const copyAccessCodeAndOpen = async (link) => {
  const ok = await copyText(link.access_code, `code-${link.id}`)
  if (ok && link.url) {
    window.open(link.url, '_blank', 'noopener,noreferrer')
  }
}

watch(() => props.item?.id, () => {
  links.value = []
  access.value = null
  loadAccess()
}, { immediate: true })

onMounted(async () => {
  initAuth()
  // SSR 首屏无法读取浏览器中的 token；客户端接管后必须按真实登录身份重新报价。
  await loadAccess()
  if (isLoggedIn.value) {
    try {
      const account = await fetchAccount()
      const balance = Number(account?.wallet?.balance)
      if (Number.isFinite(balance)) updateProfile({ balance })
    } catch {}
  }
  try { membershipLevels.value = await fetchLevels() || [] } catch { membershipLevels.value = [] }
})

watch(isLoggedIn, () => {
  loadAccess()
})
watch(payMethods, syncPayMethod)

watch(() => paymentDialog.value.status, async (status) => {
  if (status === 'paid' && purchasePaymentNo.value && paymentDialog.value.orderNo === purchasePaymentNo.value) {
    await loadAccess()
  }
})
</script>

<template>
  <VCard v-if="embedded" class="pricing-widget" rounded="xl" elevation="0">
    <header class="pricing-widget-heading">
      <div><PhCurrencyCircleDollar /><strong>定价信息</strong></div>
      <VChip size="x-small" color="primary" variant="tonal">实时价格</VChip>
    </header>

    <div class="pricing-primary">
      <div>
        <span>资源价格</span>
        <strong>{{ isFree ? '免费' : priceText }}</strong>
        <small v-if="access?.pricing?.discount_amount > 0">
          原价 ¥{{ Number(access.pricing.original_amount).toFixed(2) }}，已优惠 ¥{{ Number(access.pricing.discount_amount).toFixed(2) }}
        </small>
      </div>
      <VBtn
        color="primary"
        variant="flat"
        size="small"
        :loading="loadingAccess || issuing || purchasing"
        :disabled="primaryAction.key === 'blocked'"
        @click="handlePrimary"
      >
        <PhCloudArrowDown v-if="primaryAction.key === 'download'" />
        <PhShoppingCartSimple v-else />
        {{ primaryAction.label }}
      </VBtn>
    </div>

    <div class="pricing-tiers">
      <div v-if="Number(item.points_price || 0) > 0" class="points-tier">
        <span>积分价格</span><strong>{{ item.points_price }} 积分</strong>
      </div>
      <div v-for="level in discountLevels" :key="level.id" class="member-tier">
        <span>{{ level.name }}</span><strong>{{ Number(level.discount_rate) / 10 }} 折</strong>
      </div>
      <div v-if="item.access_type === 'member'" class="member-tier free-tier">
        <span>会员权益</span><strong>会员免费</strong>
      </div>
      <div v-if="item.access_type === 'free'" class="free-tier">
        <span>当前资源</span><strong>免费</strong>
      </div>
    </div>

    <p v-if="errorMessage" class="access-error">{{ errorMessage }}</p>
    <div v-if="links.length" class="link-list">
      <article v-for="link in links" :key="link.id" class="link-card">
        <header><strong>{{ link.name || providerLabel(link.provider) }}</strong><span>{{ providerLabel(link.provider) }}</span></header>
        <div class="link-actions">
          <button v-if="link.provider === 'direct'" type="button" class="primary" @click="downloadDirect(link)"><PhCloudArrowDown />下载原图</button>
          <button type="button" @click="copyLink(link)"><PhCopy />{{ copiedId === `url-${link.id}` ? '链接已复制' : '复制链接' }}</button>
          <button v-if="link.access_code" type="button" class="primary" @click="copyAccessCodeAndOpen(link)"><PhCopy />复制提取码</button>
        </div>
      </article>
    </div>
  </VCard>

  <VCard v-else class="purchase-panel" rounded="lg" elevation="0">
    <div class="panel-label">{{ isContentOnly ? '付费内容' : accessLabel }}</div>
    <div class="price">
      <span>资源价格</span>
      <strong>
        <template v-if="isFree">免费</template>
        <template v-else>{{ priceText }}</template>
      </strong>
    </div>
    <div v-if="access?.pricing?.discount_amount > 0" class="discount-note">会员优惠 -¥{{ Number(access.pricing.discount_amount).toFixed(2) }}，原价 ¥{{ Number(access.pricing.original_amount).toFixed(2) }}</div>

    <VBtn
      :color="primaryAction.tone === 'primary' ? 'primary' : undefined"
      :variant="primaryAction.tone === 'primary' ? 'flat' : 'outlined'"
      size="large"
      block
      :loading="loadingAccess || issuing || purchasing"
      :disabled="primaryAction.key === 'blocked'"
      @click="handlePrimary"
    >
      <PhCloudArrowDown v-if="primaryAction.key === 'download'" />
      <PhShoppingCartSimple v-else-if="primaryAction.key === 'purchase'" />
      <PhCrown v-else-if="primaryAction.key === 'member'" />
      <PhLockKey v-else-if="primaryAction.key === 'login' || primaryAction.key === 'password'" />
      {{ primaryAction.label }}
    </VBtn>

    <p v-if="access?.message && !access.can_download && !access.has_entitlement && !access.need_purchase" class="access-hint">
      <PhWarningCircle />{{ access.message }}
    </p>
    <p v-if="errorMessage" class="access-error">{{ errorMessage }}</p>

    <div v-if="links.length" class="link-list">
      <article v-for="link in links" :key="link.id" class="link-card">
        <header>
          <strong>{{ link.name || providerLabel(link.provider) }}</strong>
          <span>{{ providerLabel(link.provider) }}</span>
        </header>
        <div class="link-actions">
          <button v-if="link.provider === 'direct'" type="button" class="primary" @click="downloadDirect(link)">
            <PhCloudArrowDown />下载原图
          </button>
          <button type="button" @click="copyLink(link)">
            <PhCopy />
            {{ copiedId === `url-${link.id}` ? '链接已复制' : '复制链接' }}
          </button>
          <button
            v-if="link.access_code"
            type="button"
            class="primary"
            @click="copyAccessCodeAndOpen(link)"
          >
            <PhCopy />
            {{ copiedId === `code-${link.id}` ? '提取码已复制' : '复制提取码' }}
          </button>
          <button
            v-if="link.decompression_password"
            type="button"
            @click="copyText(link.decompression_password, `pwd-${link.id}`)"
          >
            <PhCopy />
            {{ copiedId === `pwd-${link.id}` ? '解压码已复制' : '复制解压码' }}
          </button>
        </div>
      </article>
    </div>

    <h3><PhCrown />会员权益</h3>
    <div class="member-row"><span>访问方式</span><strong><PhCurrencyCircleDollar />{{ accessLabel }}</strong></div>
    <div v-if="Number(item.points_price || 0) > 0" class="member-row vip"><span>积分价格</span><strong>{{ item.points_price }} 积分</strong></div>
    <div v-if="item.access_type === 'member'" class="member-row svip"><span>会员权限</span><strong>会员可下载</strong></div>
    <template v-if="item.access_type === 'paid'">
      <div v-for="level in discountLevels" :key="level.id" class="member-row vip">
        <span>{{ level.name }}</span>
        <strong>{{ Number(level.discount_rate) / 10 }} 折</strong>
      </div>
    </template>
    <div v-else-if="item.access_type === 'free'" class="member-row free-note"><span>当前资源</span><strong>免费，无需会员折扣</strong></div>
  </VCard>

  <ResourceUnlockDialog
    v-model="confirmOpen"
    :item-title="item.title"
    :pricing="pricing"
    :payment-methods="payMethods"
    :pay-method="payMethod"
    :loading="purchasing"
    :error="errorMessage"
    :points-price="Number(access?.download_policy?.vip_points_price || 0)"
    @update:pay-method="payMethod = $event"
    @submit="submitPurchase"
  />

  <VDialog v-model="passwordOpen" width="420">
    <VCard class="password-dialog" rounded="xl">
      <div class="password-icon"><PhLockKey /></div>
      <h2>验证访问密码</h2>
      <p>输入发布者设置的访问密码后，即可获取该资源。</p>
      <VTextField
        v-model="accessPassword"
        label="访问密码"
        type="password"
        variant="outlined"
        autofocus
        :disabled="verifyingPassword"
        @keyup.enter="submitAccessPassword"
      />
      <div class="password-actions">
        <VBtn variant="text" :disabled="verifyingPassword" @click="passwordOpen = false">取消</VBtn>
        <VBtn color="primary" :loading="verifyingPassword" :disabled="!accessPassword.trim()" @click="submitAccessPassword">确认验证</VBtn>
      </div>
    </VCard>
  </VDialog>
</template>

<style scoped>
.purchase-panel{position:sticky;top:90px;min-width:0;max-width:100%;padding:22px;border:1px solid rgba(var(--v-theme-on-surface),.12);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface));box-shadow:0 8px 26px rgba(0,0,0,.12)!important;overflow:hidden}
.panel-label{display:inline-flex;padding:5px 9px;border-radius:7px;background:rgba(var(--v-theme-primary),.1);color:rgb(var(--v-theme-primary));font-size:11px;font-weight:700}
.price{display:flex;margin:20px 0 17px;align-items:end;justify-content:space-between}
.price span{color:rgba(var(--v-theme-on-surface),.52);font-size:12px}
.price strong{color:#ef5a48;font-size:34px}
.price i{font-size:16px;font-style:normal}
.discount-note{margin:-10px 0 10px;color:#d97706;font-size:11px}
.purchase-panel>.v-btn{margin-top:10px;gap:7px}
.access-hint,.access-error{display:flex;margin:12px 0 0;align-items:flex-start;gap:6px;font-size:12px;line-height:1.5}
.access-hint{color:rgb(var(--v-theme-warning))}.access-error{color:rgb(var(--v-theme-error))}
.link-list{display:grid;margin-top:16px;gap:10px;min-width:0}
.link-card{min-width:0;padding:12px;border:1px solid rgba(var(--v-theme-on-surface),.12);border-radius:10px;background:rgba(var(--v-theme-on-surface),.035);color:rgb(var(--v-theme-on-surface));overflow:hidden}
.link-card header{display:flex;margin-bottom:8px;align-items:center;justify-content:space-between;gap:8px;min-width:0}
.link-card header strong{min-width:0;overflow:hidden;font-size:13px;text-overflow:ellipsis;white-space:nowrap}
.link-card header span{flex:none;color:rgba(var(--v-theme-on-surface),.52);font-size:11px}
.link-actions{display:flex;flex-wrap:wrap;gap:8px}
.link-actions button{display:inline-flex;align-items:center;gap:4px;padding:7px 12px;border:1px solid rgba(var(--v-theme-on-surface),.16);border-radius:8px;background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface));font-size:12px;line-height:1.3;cursor:pointer}
.link-actions button.primary{border-color:rgba(var(--v-theme-primary),.28);background:rgba(var(--v-theme-primary),.08);color:rgb(var(--v-theme-primary));font-weight:600}
.purchase-panel h3{display:flex;margin:17px 0 11px;align-items:center;gap:6px;font-size:14px}
.member-row{display:flex;margin-top:7px;padding:11px 12px;align-items:center;justify-content:space-between;border:1px solid rgba(var(--v-theme-on-surface),.12);border-radius:9px;font-size:11px}
.member-row strong{display:flex;align-items:center;gap:3px;color:#3b82f6}
.member-row.vip{border-color:rgba(241,197,79,.5);background:rgba(241,197,79,.08)}
.member-row.svip{border-color:rgba(186,140,218,.5);background:rgba(186,140,218,.08)}
.member-row.svip strong{color:#26a568}
.member-row.free-note{background:rgba(34,197,94,.06)}.member-row.free-note strong{color:#22a06b}
.password-dialog{padding:26px;color:rgb(var(--v-theme-on-surface))}.password-icon{display:grid;width:48px;height:48px;margin:0 auto 12px;place-items:center;border-radius:15px;background:rgba(var(--v-theme-primary),.11);color:rgb(var(--v-theme-primary))}.password-icon svg{width:25px;height:25px}.password-dialog h2{margin:0;text-align:center;font-size:18px}.password-dialog>p{margin:7px 0 20px;color:rgba(var(--v-theme-on-surface),.58);font-size:12px;text-align:center}.password-actions{display:flex;justify-content:flex-end;gap:8px}
.pricing-widget{display:grid;padding:16px;gap:12px;border:1px solid rgba(var(--v-theme-on-surface),.12);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface))}.pricing-widget-heading,.pricing-widget-heading>div{display:flex;align-items:center}.pricing-widget-heading{justify-content:space-between}.pricing-widget-heading>div{gap:7px}.pricing-widget-heading svg{color:rgb(var(--v-theme-primary));font-size:18px}.pricing-widget-heading strong{font-size:14px}.pricing-primary{display:flex;padding:13px 14px;align-items:center;justify-content:space-between;gap:14px;border:1px solid rgba(var(--v-theme-primary),.48);border-radius:10px}.pricing-primary>div{display:grid;gap:2px}.pricing-primary span{color:rgba(var(--v-theme-on-surface),.52);font-size:10px}.pricing-primary strong{color:rgb(var(--v-theme-primary));font-size:19px}.pricing-primary small{color:rgba(var(--v-theme-on-surface),.5);font-size:9px}.pricing-primary .v-btn{flex:none;gap:5px}.pricing-tiers{display:grid;grid-template-columns:repeat(auto-fit,minmax(125px,1fr));gap:7px}.pricing-tiers>div{display:grid;min-height:52px;padding:8px;place-items:center;align-content:center;gap:3px;border:1px solid rgba(var(--v-theme-on-surface),.12);border-radius:8px}.pricing-tiers span{font-size:10px}.pricing-tiers strong{font-size:12px}.pricing-tiers .points-tier,.pricing-tiers .member-tier{border-color:rgba(var(--v-theme-warning),.55);background:rgba(var(--v-theme-warning),.055)}.pricing-tiers .free-tier{border-color:rgba(var(--v-theme-success),.4);background:rgba(var(--v-theme-success),.06)}@media(max-width:600px){.pricing-widget{padding:12px}.pricing-primary{align-items:stretch;flex-direction:column}.pricing-primary .v-btn{width:100%}.pricing-tiers{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
