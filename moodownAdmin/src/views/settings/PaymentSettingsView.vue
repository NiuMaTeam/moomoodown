<script setup>
import { getSettingsByGroup, saveSettings } from '@/api/settings'
import { getApiError } from '@/api/http'
import { useNotificationStore } from '@/stores/notification'

const notice = useNotificationStore()
const loading = ref(false)
const saving = ref(false)
const tab = ref('wechat')
const showWechatKey = ref(false)

const form = reactive({
  'payment.wechat_enabled': false,
  'payment.wechat_app_id': '',
  'payment.wechat_mch_id': '',
  'payment.wechat_api_key': '',
  'payment.wechat_cert_path': '',
  'payment.wechat_private_key_path': '',
  'payment.wechat_notify_url': '',
  'payment.alipay_enabled': false,
  'payment.alipay_app_id': '',
  'payment.alipay_private_key': '',
  'payment.alipay_public_key': '',
  'payment.alipay_gateway': 'https://openapi.alipay.com/gateway.do',
  'payment.alipay_sign_type': 'RSA2',
  'payment.alipay_notify_url': '',
  'payment.alipay_return_url': '',
})

async function load() {
  loading.value = true
  try {
    const data = await getSettingsByGroup('payment')
    for (const item of data?.items || []) {
      if (Object.hasOwn(form, item.key)) form[item.key] = item.value
    }
  } catch (error) {
    notice.error(getApiError(error, '支付配置加载失败'))
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  try {
    await saveSettings('payment', { ...form })
    notice.success('支付配置已保存')
  } catch (error) {
    notice.error(getApiError(error, '支付配置保存失败'))
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="payment-page" :class="{ loading }">
    <VAlert class="security-alert" type="warning" variant="tonal" density="compact">
      支付密钥属于敏感信息，请勿公开。支付总开关、币种和订单超时请在“配置项管理 → 支付基础设置”中维护。
    </VAlert>

    <VTabs v-model="tab" class="tabs" color="primary">
      <VTab value="wechat" prepend-icon="mdi-wechat">微信支付</VTab>
      <VTab value="alipay" prepend-icon="mdi-alpha-a-circle">支付宝</VTab>
    </VTabs>

    <div class="content">
      <VCard v-show="tab === 'wechat'" border class="card">
        <header>
          <div><VIcon icon="mdi-wechat" color="success" /><span><b>微信支付</b><small>微信支付商户平台参数</small></span></div>
          <VSwitch v-model="form['payment.wechat_enabled']" label="启用微信" color="success" hide-details />
        </header>
        <VCardText class="grid">
          <VTextField v-model="form['payment.wechat_app_id']" label="AppID" />
          <VTextField v-model="form['payment.wechat_mch_id']" label="商户号" />
          <VTextField v-model="form['payment.wechat_api_key']" :type="showWechatKey ? 'text' : 'password'" label="API 密钥" :append-inner-icon="showWechatKey ? 'mdi-eye-off-outline' : 'mdi-eye-outline'" @click:append-inner="showWechatKey = !showWechatKey" />
          <VTextField v-model="form['payment.wechat_notify_url']" label="异步回调地址" />
          <VTextField v-model="form['payment.wechat_cert_path']" class="wide" label="证书路径" hint="例如 D:\secure\wechat\apiclient_cert.pem" persistent-hint />
          <VTextField v-model="form['payment.wechat_private_key_path']" class="wide" label="私钥路径" hint="例如 D:\secure\wechat\apiclient_key.pem" persistent-hint />
        </VCardText>
      </VCard>

      <VCard v-show="tab === 'alipay'" border class="card">
        <header>
          <div><VIcon icon="mdi-alpha-a-circle" color="info" /><span><b>支付宝</b><small>支付宝开放平台电脑网站支付参数</small></span></div>
          <VSwitch v-model="form['payment.alipay_enabled']" label="启用支付宝" color="info" hide-details />
        </header>
        <VCardText class="grid">
          <VTextField v-model="form['payment.alipay_app_id']" label="应用 AppID" />
          <VSelect v-model="form['payment.alipay_sign_type']" :items="['RSA2']" label="签名方式" hint="Yansongda Pay 3.x 使用 SHA256withRSA" persistent-hint />
          <VTextField v-model="form['payment.alipay_gateway']" class="wide" label="支付宝网关" />
          <VTextarea v-model="form['payment.alipay_private_key']" class="wide" label="应用私钥（内容或服务器路径）" rows="3" />
          <VTextarea v-model="form['payment.alipay_public_key']" class="wide" label="支付宝公钥" rows="3" />
          <VTextField v-model="form['payment.alipay_notify_url']" label="异步回调地址" />
          <VTextField v-model="form['payment.alipay_return_url']" label="同步返回地址" />
        </VCardText>
      </VCard>
    </div>

    <div class="actions">
      <span>切换 Tab 不会丢失未保存内容</span>
      <VBtn color="primary" :loading="saving" @click="save">保存支付配置</VBtn>
    </div>
  </div>
</template>

<style scoped>
.payment-page{display:grid;height:100%;min-height:0;padding:12px 0;grid-template-rows:auto auto minmax(0,1fr) auto;gap:12px;overflow:hidden}.payment-page.loading{opacity:.6;pointer-events:none}.security-alert{min-height:34px!important;padding:5px 11px!important;font-size:var(--admin-font-xs)!important;line-height:1.55}.security-alert :deep(.v-alert__prepend){margin-inline-end:7px}.security-alert :deep(.v-alert__prepend .v-icon){font-size:16px}.security-alert :deep(.v-alert__content){font-size:inherit;line-height:inherit}.tabs{flex:none;border:1px solid var(--admin-border);border-radius:10px;background:rgb(var(--v-theme-surface))}.tabs :deep(.v-tab){font-size:12px;letter-spacing:0}.content{min-height:0;overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin}.card{min-height:100%;border-color:var(--admin-border)!important;background:rgb(var(--v-theme-surface))}.card header{display:flex;min-height:70px;padding:10px 18px;align-items:center;justify-content:space-between;border-bottom:1px solid var(--admin-border)}.card header>div{display:flex;align-items:center;gap:12px}.card header>div>.v-icon{font-size:25px}.card header span{display:grid}.card header b{font-size:var(--admin-font-md)}.card header small{margin-top:3px;color:var(--admin-muted);font-size:var(--admin-font-xs)}.grid{display:grid;padding:18px!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:5px 14px}.wide{grid-column:1/-1}.actions{display:flex;padding:11px 15px;align-items:center;justify-content:space-between;border:1px solid var(--admin-border);border-radius:10px;background:rgb(var(--v-theme-surface));box-shadow:var(--admin-shadow)}.actions span{color:var(--admin-muted);font-size:var(--admin-font-xs)}@media(max-width:700px){.grid{grid-template-columns:1fr}.wide{grid-column:auto}.card header{align-items:flex-start;flex-direction:column}.actions span{display:none}}
</style>
