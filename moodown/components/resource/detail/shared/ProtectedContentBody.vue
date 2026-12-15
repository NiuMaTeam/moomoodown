<script setup>
import { PhCrown, PhLockKey, PhShoppingCartSimple } from '@phosphor-icons/vue'
import hljs from 'highlight.js/lib/core'
import xml from 'highlight.js/lib/languages/xml'
import css from 'highlight.js/lib/languages/css'
import javascript from 'highlight.js/lib/languages/javascript'
import php from 'highlight.js/lib/languages/php'
import bash from 'highlight.js/lib/languages/bash'

hljs.registerLanguage('html', xml)
hljs.registerLanguage('css', css)
hljs.registerLanguage('javascript', javascript)
hljs.registerLanguage('php', php)
hljs.registerLanguage('shell', bash)

const decodeCode = value => String(value)
  .replace(/&lt;/gi, '<').replace(/&gt;/gi, '>').replace(/&quot;/gi, '"')
  .replace(/&#0?39;|&apos;/gi, "'").replace(/&amp;/gi, '&')

const highlightHtml = value => String(value || '').replace(
  /<pre([^>]*)>\s*<code(?:\s+class=["'](?:language-)?([^"']+)["'])?>([\s\S]*?)<\/code>\s*<\/pre>/gi,
  (match, preAttrs, languageName, source) => {
    const requested = String(languageName || '').trim().toLowerCase()
    const code = decodeCode(source)
    const result = requested && hljs.getLanguage(requested)
      ? hljs.highlight(code, { language: requested, ignoreIllegals: true })
      : hljs.highlightAuto(code, ['html', 'css', 'javascript', 'php', 'shell'])
    const language = requested || result.language || 'plaintext'
    return `<pre${preAttrs}><button type="button" class="code-copy-button" aria-label="复制代码">复制</button><code class="hljs language-${language}">${result.value}</code></pre>`
  }
)

const props = defineProps({
  item: { type: Object, required: true },
  fallback: { type: String, default: '' }
})

const blocks = computed(() => Array.isArray(props.item.content?.content_blocks) ? props.item.content.content_blocks : [])
const rawBody = computed(() => blocks.value.length ? '' : String(props.item.content?.content || '').trim())
const isPlainText = computed(() => ['text', 'plain'].includes(String(props.item.content?.editor_type || 'html')))
const unlocked = reactive({})
const loadingBlock = ref('')
const errorMessage = ref('')
const access = ref(null)
const pendingBlock = ref(null)
const purchasePaymentNo = ref('')
const confirmOpen = ref(false)
const imageViewerOpen = ref(false)
const imageViewerIndex = ref(0)
const imageViewerImages = ref([])
const purchasing = ref(false)
const payMethod = ref('')
const { fetchAccess, fetchHiddenContent, purchaseResource } = useResourceApi()
const { isLoggedIn, initAuth } = useAuthState()
const { openLogin } = useAuthDialog()
const { openVip } = useVipDialog()
const { clientType, showCheckout, dialog: paymentDialog } = useAlipayCheckout()
const { site, ensureSite } = useSiteState()
const { refreshSession } = useApiClient()
const { toastError, toastInfo } = useAppToast()

const reportError = message => {
  errorMessage.value = message
  toastError(message)
}

const payMethods = computed(() => {
  const supported = new Set(['alipay', 'balance'])
  return (Array.isArray(site.value?.payment?.methods) ? site.value.payment.methods : [])
    .filter(item => item?.enabled && supported.has(String(item.id || '')))
    .map(item => ({ id: String(item.id), label: String(item.label || item.id) }))
})

const syncPayMethod = () => {
  if (payMethods.value.some(item => item.id === payMethod.value)) return
  payMethod.value = payMethods.value[0]?.id || ''
}

const memberBlocks = computed(() => blocks.value.filter(block => block?.type === 'hidden' && block?.access_type === 'member'))
const hasMemberContent = computed(() => memberBlocks.value.length > 0)
const memberNotice = computed(() => access.value?.is_member
  ? '会员权益已生效，本文可免费阅读全文'
  : '本文为会员免费内容，开通会员后可阅读全文')

const loadMemberContent = async () => {
  if (!access.value?.is_member) return
  const results = await Promise.allSettled(memberBlocks.value.map(async block => {
    if (!unlocked[block.id]) unlocked[block.id] = await fetchHiddenContent(props.item.id, block.id)
  }))
  if (results.some(result => result.status === 'rejected')) {
    reportError('会员权益已生效，正文加载失败，请稍后重试')
  }
}

const loadAccess = async () => {
  if (!props.item?.id) return
  try {
    access.value = await fetchAccess(props.item.id)
    // 顶部用户资料可能来自缓存；访问接口才是登录态的最终依据。
    // 两者不一致时先刷新令牌，避免已登录用户再次弹登录框。
    if (isLoggedIn.value && access.value?.logged_in === false) {
      await refreshSession()
      access.value = await fetchAccess(props.item.id)
    }
    await loadMemberContent()
  } catch {
    access.value = null
  }
}

const priceText = computed(() => {
  const amount = Number(access.value?.pricing?.pay_amount ?? props.item?.price ?? 0)
  const points = Number(props.item?.points_price || 0)
  if (amount > 0) return `¥ ${amount.toFixed(2)}`
  if (points > 0) return `${points} 积分`
  return '购买资源'
})

const pricing = computed(() => access.value?.pricing || {
  original_amount: Number(props.item?.price || 0),
  pay_amount: Number(props.item?.price || 0),
  discount_amount: 0,
  discount_rate: 100
})
const discountText = computed(() => {
  const rate = Number(pricing.value?.discount_rate ?? 100)
  if (!(Number(pricing.value?.discount_amount || 0) > 0) || rate >= 100) return ''
  const fold = rate / 10
  return `${pricing.value?.membership_name || 'VIP'} ${Number.isInteger(fold) ? fold.toFixed(0) : fold.toFixed(1)} 折`
})

const blockAction = block => {
  if (block.access_type === 'member') {
    return { icon: 'member', label: '开通 VIP 阅读全文' }
  }
  if (access.value?.has_entitlement) return { icon: 'lock', label: '继续阅读完整内容' }
  return { icon: 'purchase', label: discountText.value ? `${discountText.value} · ${priceText.value} 解锁全文` : `${priceText.value} 解锁全文` }
}

const fetchUnlocked = async block => {
  unlocked[block.id] = await fetchHiddenContent(props.item.id, block.id)
}

const unlock = async block => {
  initAuth()
  if (!isLoggedIn.value) {
    toastInfo('请先登录后解锁全文')
    return openLogin()
  }
  loadingBlock.value = block.id
  errorMessage.value = ''
  try {
    await loadAccess()
    if (!access.value?.logged_in) {
      toastInfo('登录状态已失效，请重新登录')
      openLogin()
      return
    }
    if (block.access_type === 'member') {
      try {
        await fetchUnlocked(block)
      } catch {
        openVip()
      }
      return
    }

    if (access.value?.has_entitlement) {
      await fetchUnlocked(block)
      return
    }

    if (access.value?.need_membership) {
      openVip()
      return
    }

    if (!access.value?.need_purchase) {
      reportError(access.value?.message || '当前内容暂时无法购买')
      return
    }

    pendingBlock.value = block
    await ensureSite(true)
    syncPayMethod()
    confirmOpen.value = true
  } catch (error) {
    reportError(error?.message || '暂时无法解锁该内容')
  } finally {
    loadingBlock.value = ''
  }
}

const submitPurchase = async () => {
  if (!pendingBlock.value || purchasing.value) return
  if (!payMethod.value) {
    reportError('后台暂未启用可用的支付方式')
    return
  }
  purchasing.value = true
  errorMessage.value = ''
  try {
    const block = pendingBlock.value
    const result = await purchaseResource(props.item.id, clientType(), payMethod.value)
    purchasePaymentNo.value = result?.order_no || ''
    if (result?.mode === 'free' || result?.mode === 'balance') {
      confirmOpen.value = false
      await loadAccess()
      await fetchUnlocked(block)
      pendingBlock.value = null
      return
    }
    confirmOpen.value = false
    await showCheckout(result, {
      subject: `解锁全文：${props.item.title}`,
      amount: Number(result?.quote?.pay_amount ?? props.item.price ?? 0)
    })
  } catch (error) {
    reportError(error?.message || '创建购买订单失败')
  } finally {
    purchasing.value = false
  }
}

const renderHtml = value => highlightHtml(value)

watch(() => props.item?.id, loadAccess, { immediate: true })
watch(isLoggedIn, loadAccess)
watch(payMethods, syncPayMethod)
watch(() => paymentDialog.value.status, async status => {
  if (status !== 'paid' || !pendingBlock.value) return
  if (purchasePaymentNo.value && paymentDialog.value.orderNo !== purchasePaymentNo.value) return
  const block = pendingBlock.value
  pendingBlock.value = null
  await loadAccess()
  try {
    await fetchUnlocked(block)
  } catch (error) {
    reportError(error?.message || '支付成功，正文加载失败，请刷新后重试')
  }
})

const copyText = async value => {
  if (navigator.clipboard?.writeText) return navigator.clipboard.writeText(value)
  const textarea = document.createElement('textarea')
  textarea.value = value
  textarea.style.position = 'fixed'
  textarea.style.opacity = '0'
  document.body.appendChild(textarea)
  textarea.select()
  document.execCommand('copy')
  textarea.remove()
}

const handleContentClick = async event => {
  const image = event.target.closest?.('.rich-body img')
  if (image) {
    const images = [...event.currentTarget.querySelectorAll('.rich-body img')]
      .map(node => node.currentSrc || node.src)
      .filter(Boolean)
    imageViewerImages.value = [...new Set(images)]
    imageViewerIndex.value = Math.max(0, imageViewerImages.value.indexOf(image.currentSrc || image.src))
    imageViewerOpen.value = true
    return
  }
  const button = event.target.closest?.('.code-copy-button')
  if (!button) return
  const code = button.parentElement?.querySelector('code')?.textContent || ''
  if (!code) return
  try {
    await copyText(code)
    button.textContent = '已复制'
    button.classList.add('is-copied')
    window.setTimeout(() => { button.textContent = '复制'; button.classList.remove('is-copied') }, 1600)
  } catch {
    button.textContent = '复制失败'
    window.setTimeout(() => { button.textContent = '复制' }, 1600)
  }
}
</script>

<template>
  <div class="protected-content" @click="handleContentClick">
    <div v-if="hasMemberContent" class="member-content-notice" :class="{ active: access?.is_member }">
      <PhCrown weight="fill" />
      <span>{{ memberNotice }}</span>
    </div>
    <div v-if="rawBody" class="rich-body" :class="{ 'plain-text': isPlainText }">
      <div v-if="isPlainText">{{ rawBody }}</div>
      <div v-else v-html="renderHtml(rawBody)" />
    </div>
    <template v-else-if="blocks.length">
      <section v-for="block in blocks" :key="block.id" class="content-block" :class="{ public: block.type === 'public' }">
        <div v-if="block.type === 'public'" class="rich-body" v-html="renderHtml(block.content)" />
        <div v-else-if="unlocked[block.id]" class="rich-body" v-html="renderHtml(unlocked[block.id].content)" />
        <template v-else-if="block.type === 'hidden'">
          <div class="locked-preview" aria-hidden="true"><p v-if="block.preview">{{ block.preview }}</p><template v-else><i /><i /><i class="short" /></template></div>
          <div class="content-gate">
            <button type="button" :disabled="loadingBlock === block.id" @click="unlock(block)">
              <PhCrown v-if="blockAction(block).icon === 'member'" weight="fill" />
              <PhShoppingCartSimple v-else-if="blockAction(block).icon === 'purchase'" weight="bold" />
              <PhLockKey v-else weight="bold" />
              {{ loadingBlock === block.id ? '正在处理…' : blockAction(block).label }}
            </button>
          </div>
        </template>
      </section>
    </template>
    <p v-else-if="fallback" class="fallback">{{ fallback }}</p>
    <div v-else class="empty">暂无正文内容</div>
  </div>

  <ResourceUnlockDialog
    v-model="confirmOpen"
    :item-title="item.title"
    :pricing="pricing"
    :payment-methods="payMethods"
    :pay-method="payMethod"
    :loading="purchasing"
    :error="errorMessage"
    @update:pay-method="payMethod = $event"
    @submit="submitPurchase"
  />

  <ImageViewer
    v-model="imageViewerOpen"
    v-model:index="imageViewerIndex"
    :images="imageViewerImages"
    :title="item.title"
  />
</template>

<style scoped>
.protected-content{color:inherit}.rich-body{overflow-wrap:anywhere}.rich-body.plain-text{white-space:pre-wrap}.rich-body :deep(p){margin:0 0 1.25em}.rich-body :deep(img){display:block;max-width:100%;height:auto;margin:18px auto;border-radius:8px;cursor:zoom-in}.rich-body :deep(pre){max-width:100%;padding:14px;overflow:auto;border-radius:8px;background:rgba(var(--v-theme-on-surface),.06)}.content-block{position:relative;min-height:190px;overflow:hidden}.content-block.public{min-height:0;overflow:visible}.locked-preview{min-height:150px;padding:8px 0 78px;filter:blur(2.6px);pointer-events:none;user-select:none}.locked-preview p{margin:0;line-height:1.9}.locked-preview i{display:block;width:100%;height:12px;margin-bottom:12px;border-radius:3px;background:rgba(var(--v-theme-on-surface),.12)}.locked-preview i.short{width:68%}.locked-preview::after{position:absolute;inset:0;background:linear-gradient(180deg,transparent,rgba(var(--v-theme-surface),.45) 45%,rgb(var(--v-theme-surface)) 82%);content:''}.content-gate{position:absolute;z-index:2;right:0;bottom:9px;left:0;display:flex;align-items:center;justify-content:center;gap:12px}.content-gate button{display:flex;min-width:190px;padding:9px 18px;align-items:center;justify-content:center;gap:6px;border:1px solid rgba(var(--v-theme-primary),.72);border-radius:999px;background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-primary));font-size:12px;font-weight:700;cursor:pointer}.content-gate button:hover{background:rgb(var(--v-theme-primary));color:#fff}.content-gate button:disabled{cursor:wait;opacity:.68}.content-gate svg{width:15px}.content-gate span{color:rgba(var(--v-theme-on-surface),.52);font-size:10px}.fallback{margin:0}.empty{padding:38px 0;color:rgba(var(--v-theme-on-surface),.42);text-align:center}.error-message{margin-top:10px;color:rgb(var(--v-theme-error));font-size:11px}@media(max-width:600px){.content-gate{display:grid;gap:6px}.content-gate span{display:none}}
.member-content-notice{display:flex;margin:0 0 18px;padding:10px 13px;align-items:center;gap:7px;border:1px solid rgba(var(--v-theme-primary),.18);border-radius:9px;background:rgba(var(--v-theme-primary),.06);color:rgba(var(--v-theme-on-surface),.68);font-size:12px}.member-content-notice svg{flex:none;color:rgb(var(--v-theme-primary));font-size:16px}.member-content-notice.active{border-color:rgba(var(--v-theme-success),.22);background:rgba(var(--v-theme-success),.08);color:rgb(var(--v-theme-success))}.member-content-notice.active svg{color:inherit}
</style>
