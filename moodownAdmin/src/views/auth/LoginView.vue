<script setup>
import { PhEye, PhEyeSlash, PhLockKey, PhShieldCheck, PhUser } from '@phosphor-icons/vue'
import AppConfig from '@/config/app'
import AppBrand from '@/components/app/AppBrand.vue'
import LoginAside from '@/components/auth/LoginAside.vue'
import { useAuthStore } from '@/stores/auth'
import { useSettingsStore } from '@/stores/settings'
import { useNotificationStore } from '@/stores/notification'
import { useThemeTransition } from '@/composables/useThemeTransition'
import { getApiError } from '@/api/http'
import { getLoginCaptcha } from '@/api/auth'

const route = useRoute(); const router = useRouter(); const auth = useAuthStore(); const settings = useSettingsStore()
const { toggleThemeWithAnimation } = useThemeTransition()
const notification = useNotificationStore()
const formRef = ref(null)
const loading = ref(false); const showPassword = ref(false)
const form = reactive({ username: auth.rememberedUsername || '', password: '', remember: Boolean(auth.rememberedUsername) })
const captcha = reactive({ token: '', image: '', code: '', required: false, loading: false })
const requiredUsername = value => Boolean(String(value || '').trim()) || '\u8bf7\u8f93\u5165\u7528\u6237\u540d'
const requiredPassword = value => Boolean(String(value || '').trim()) || '\u8bf7\u8f93\u5165\u5bc6\u7801'
const requiredCaptcha = value => !captcha.required || Boolean(String(value || '').trim()) || '请输入图形验证码'

async function loadCaptcha() {
  if (captcha.loading) return
  captcha.loading = true
  try {
    const data = await getLoginCaptcha()
    captcha.token = data?.token || ''
    captcha.image = data?.image || ''
    captcha.code = ''
    captcha.required = Boolean(captcha.token)
  } catch {
    captcha.token = ''
    captcha.image = ''
  } finally {
    captcha.loading = false
  }
}

function resetCaptcha() {
  captcha.required = false
  captcha.token = ''
  captcha.image = ''
  captcha.code = ''
}

async function submit() {
  const { valid } = await formRef.value.validate()
  if (!valid) return
  loading.value = true
  try {
    await auth.login({ ...form, captcha_token: captcha.token, captcha_code: captcha.code.trim() })
    resetCaptcha()
    notification.success('\u767b\u5f55\u6210\u529f\uff0c\u6b63\u5728\u8fdb\u5165\u540e\u53f0')
    await router.replace(typeof route.query.redirect === 'string' ? route.query.redirect : '/')
  }
  catch (error) {
    notification.error(getApiError(error, '\u767b\u5f55\u5931\u8d25\uff0c\u8bf7\u7a0d\u540e\u91cd\u8bd5'))
    if (Number(error?.code) === 40102 || Number(error?.code) === 40105) await loadCaptcha()
  }
  finally { loading.value = false }
}
</script>

<template>
  <main class="login-page">
    <LoginAside />
    <section class="login-panel">
      <VBtn class="theme-toggle" :icon="settings.isDark ? 'mdi-white-balance-sunny' : 'mdi-weather-night'" variant="text" size="small" aria-label="theme" @click="toggleThemeWithAnimation" />
      <div class="mobile-brand"><AppBrand /></div>
      <div class="login-form-wrap">
        <header><h2>&#27426;&#36814;&#30331;&#24405;</h2><p>&#30331;&#24405; MOODOWN &#31649;&#29702;&#21518;&#21488;&#65292;&#32487;&#32493;&#20170;&#22825;&#30340;&#24037;&#20316;&#12290;</p></header>
        <VForm ref="formRef" class="login-form" validate-on="blur" @submit.prevent="submit">
          <VTextField v-model.trim="form.username" :rules="[requiredUsername]" placeholder="请输入用户名" variant="underlined" density="comfortable" autocomplete="username"><template #prepend-inner><PhUser /></template></VTextField>
          <VTextField v-model.trim="form.password" :rules="[requiredPassword]" placeholder="请输入密码" :type="showPassword ? 'text' : 'password'" variant="underlined" density="comfortable" autocomplete="current-password"><template #prepend-inner><PhLockKey /></template><template #append-inner><VBtn icon variant="text" size="x-small" @click="showPassword = !showPassword"><PhEyeSlash v-if="showPassword" /><PhEye v-else /></VBtn></template></VTextField>
          <div v-if="captcha.required" class="captcha-row">
            <VTextField v-model.trim="captcha.code" :rules="[requiredCaptcha]" placeholder="图形验证码" maxlength="4" variant="underlined" density="comfortable" autocomplete="off"><template #prepend-inner><PhShieldCheck /></template></VTextField>
            <button class="captcha-image" type="button" title="看不清？换一张" :disabled="captcha.loading" @click="loadCaptcha">
              <img v-if="captcha.image" :src="captcha.image" alt="图形验证码">
              <span v-else>{{ captcha.loading ? '加载中…' : '点击获取' }}</span>
            </button>
          </div>
          <div class="login-options"><VCheckboxBtn v-model="form.remember" color="primary" label="记住我" density="compact" /><VBtn class="forgot-button" variant="text" size="small" color="primary">&#24536;&#35760;&#23494;&#30721;&#65311;</VBtn></div>
          <VBtn type="submit" color="primary" size="large" block :loading="loading">&#30331;&#24405;&#21518;&#21488;</VBtn>
        </VForm>
      </div>
      <small class="login-copyright">{{ AppConfig.systemInfo.copyright }}</small>
    </section>
  </main>
</template>

<style scoped>
.login-page{display:flex;width:100%;height:100vh;background:rgb(var(--v-theme-surface))}.login-panel{position:relative;flex:1;height:100%}.theme-toggle{position:fixed;top:23px;right:30px;z-index:10}.theme-toggle svg{width:19px;height:19px}.mobile-brand{display:none}.login-form-wrap{position:absolute;inset:0;width:440px;height:610px;padding:0 5px;margin:auto;animation:slide-in .6s cubic-bezier(.25,.46,.45,.94) both}.login-form-wrap h2{margin:0;color:var(--admin-heading);font-size:34px;font-weight:600;letter-spacing:-.02em}.login-form-wrap header p{margin:10px 0 0;color:var(--admin-muted);font-size:14px}.login-form{display:grid;padding:25px 0 40px;align-content:start;gap:4px}.login-form :deep(.v-field){border-radius:0;font-size:14px}.login-form :deep(.v-field__input){min-height:42px}.login-form :deep(.v-input__details){min-height:24px;padding:5px 0 0 18px!important}.login-form :deep(.v-messages){min-height:16px}.login-form :deep(.v-messages__message){font-size:12px;line-height:16px}.login-form :deep(.v-field__prepend-inner svg),.login-form :deep(.v-field__append-inner svg){width:18px;height:18px;color:var(--admin-muted)}.login-options{display:flex;min-height:38px;margin-top:-2px;align-items:center;justify-content:space-between}.login-options :deep(.v-checkbox-btn){flex:0 0 auto}.login-options :deep(.v-label){font-size:14px;font-weight:400;opacity:.82}.forgot-button{font-size:14px!important;font-weight:400;letter-spacing:0;text-transform:none}.login-form>.v-btn{height:42px!important;margin-top:18px;font-size:14px!important;font-weight:500;letter-spacing:.02em}.login-copyright{position:absolute;right:0;bottom:24px;left:0;color:var(--admin-muted);font-size:11px;text-align:center}.v-theme--moodownDark .login-panel{background:#161618}@keyframes slide-in{from{opacity:0;transform:translateX(30px)}to{opacity:1;transform:none}}@media(max-width:1200px){.login-form-wrap{position:relative;width:440px;height:auto;padding:0;animation:none}.login-panel{display:grid;place-items:center}.login-copyright{bottom:18px}}@media(max-width:1024px){.login-panel{width:100%;padding:0 30px}.mobile-brand{position:fixed;top:15px;left:25px;z-index:10;display:block}.login-form-wrap{width:min(440px,100%)}.login-form{padding:25px 0 0}}@media(max-width:520px){.login-form-wrap h2{font-size:30px}.login-form{gap:4px}.login-copyright{bottom:14px}}
</style>
<style>
.v-theme--moodownDark .login-panel{background:#161618}
</style>
<style scoped>
.login-form :deep(.v-field__field){align-items:center}.login-form :deep(.v-field__input){min-height:42px;padding-block:0;align-items:center;line-height:22px}.login-form :deep(.v-field__prepend-inner),.login-form :deep(.v-field__append-inner){height:42px;padding-top:0;align-items:center}.login-form :deep(.v-field__prepend-inner .v-icon){font-size:19px;opacity:.65}.login-form :deep(.v-field__append-inner .v-btn){align-self:center}.login-options :deep(.v-selection-control__wrapper){width:34px;height:34px}.login-options :deep(.v-selection-control__input){width:34px;height:34px}
.captcha-row{display:grid;grid-template-columns:minmax(0,1fr) 112px;align-items:start;gap:10px}.captcha-image{display:grid;height:42px;padding:0;place-items:center;overflow:hidden;border:1px solid rgba(var(--v-theme-on-surface),.14);border-radius:8px;background:rgba(var(--v-theme-on-surface),.03);color:var(--admin-muted);cursor:pointer;font-size:11px}.captcha-image img{display:block;width:100%;height:100%;object-fit:contain}.captcha-image:disabled{cursor:progress}
</style>
