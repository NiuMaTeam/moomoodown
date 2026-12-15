<script setup>
import {
  PhArrowLeft,
  PhCheck,
  PhEnvelope,
  PhEye,
  PhEyeSlash,
  PhLockKey,
  PhPaperPlaneTilt,
  PhShieldCheck,
  PhSparkle,
  PhWechatLogo,
  PhX
} from '@phosphor-icons/vue'
import characterUrl from '~/assets/game-char.png'
import logoUrl from '~/assets/logo.png'

const { authDialogOpen, authDialogMode, authRedirect, openLogin, openRegister, openResetPassword } = useAuthDialog()
const { applyAuth } = useAuthState()
const { sendEmailCode, register, loginByPassword, loginByEmailCode, fetchCaptcha } = useAuthApi()

const email = ref('')
const password = ref('')
const confirmPassword = ref('')
const code = ref('')
const captchaCode = ref('')
const captchaToken = ref('')
const captchaImage = ref('')
const needCaptcha = ref(false)
const loadingCaptcha = ref(false)
const loginMethod = ref('password')
const rememberMe = ref(true)
const showPassword = ref(false)
const showConfirmPassword = ref(false)
const agreed = ref(false)
const sendingCode = ref(false)
const submitting = ref(false)
const codeSeconds = ref(0)
const apiError = ref('')
const apiSuccess = ref('')
const feedbackOpen = ref(false)
const formRef = ref(null)
let timer

const emailRules = [
  value => Boolean(value) || '请输入邮箱地址',
  value => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) || '请输入正确的邮箱地址'
]
const accountRules = [value => Boolean(value) || '请输入用户名或邮箱']
const passwordRules = [
  value => Boolean(value) || '请输入密码',
  value => String(value || '').length >= 6 || '密码至少需要 6 位字符'
]
const codeRules = [
  value => Boolean(value) || '请输入邮箱验证码',
  value => /^\d{6}$/.test(value) || '请输入 6 位数字验证码'
]
const confirmPasswordRules = [
  value => Boolean(value) || '请再次输入密码',
  value => value === password.value || '两次输入的密码不一致'
]

const modeCopy = computed(() => ({
  login: { title: '欢迎回来', subtitle: '登录后继续发现值得收藏的资源', button: '登录' },
  register: { title: '创建账号', subtitle: '只需邮箱验证，即可加入 Moodown', button: '注册账号' },
  reset: { title: '找回密码', subtitle: '验证邮箱后重新设置登录密码', button: '重置密码' }
}[authDialogMode.value]))

const needsCode = computed(() => authDialogMode.value !== 'login' || loginMethod.value === 'email_code')
const needsPassword = computed(() => authDialogMode.value !== 'login' || loginMethod.value === 'password')
const accountLabel = computed(() => authDialogMode.value === 'login' && loginMethod.value === 'password' ? '用户名或邮箱' : '邮箱地址')
const accountPlaceholder = computed(() => authDialogMode.value === 'login' && loginMethod.value === 'password' ? '请输入用户名或邮箱' : 'name@example.com')
const accountInputRules = computed(() => authDialogMode.value === 'login' && loginMethod.value === 'password' ? accountRules : emailRules)
const feedbackIcon = computed(() => apiError.value ? 'mdi-alert-circle-outline' : 'mdi-check-circle-outline')
const feedbackMessage = computed(() => apiError.value || apiSuccess.value)
const resolveApiError = error => error?.data?.message || error?.response?._data?.message || error?.message || '网络异常，请稍后重试'
const showFeedback = (type, message) => {
  feedbackOpen.value = false
  apiError.value = type === 'error' ? message : ''
  apiSuccess.value = type === 'success' ? message : ''
  nextTick(() => { feedbackOpen.value = true })
}
const closeFeedback = () => {
  feedbackOpen.value = false
  apiError.value = ''
  apiSuccess.value = ''
}

const captchaRules = [
  value => Boolean(value) || '请输入右侧图形验证码',
  value => /^[A-Za-z0-9]{4}$/.test(String(value || '')) || '验证码为 4 位字符'
]

async function loadCaptcha() {
  if (loadingCaptcha.value) return
  loadingCaptcha.value = true
  try {
    const data = await fetchCaptcha()
    captchaToken.value = data?.token || ''
    captchaImage.value = data?.image || ''
    captchaCode.value = ''
    needCaptcha.value = Boolean(captchaToken.value)
  } catch {
    captchaToken.value = ''
    captchaImage.value = ''
  } finally {
    loadingCaptcha.value = false
  }
}

function resetCaptcha() {
  needCaptcha.value = false
  captchaToken.value = ''
  captchaImage.value = ''
  captchaCode.value = ''
}

const submitAuth = async () => {
  apiError.value = ''
  apiSuccess.value = ''
  const result = await formRef.value?.validate()
  if (!result?.valid) return

  if (authDialogMode.value === 'reset') {
    showFeedback('error', '找回密码接口尚未接入')
    return
  }

  if (authDialogMode.value === 'register' && !agreed.value) return
  submitting.value = true
  try {
    let response
    if (authDialogMode.value === 'register') {
      response = await register({
        email: email.value,
        code: code.value,
        password: password.value,
        password_confirmation: confirmPassword.value
      })
    } else if (loginMethod.value === 'email_code') {
      response = await loginByEmailCode(email.value, code.value)
    } else {
      if (needCaptcha.value && !captchaCode.value.trim()) {
        showFeedback('error', '请输入右侧图形验证码')
        return
      }
      response = await loginByPassword(email.value, password.value, {
        token: captchaToken.value,
        code: captchaCode.value.trim()
      })
    }

    applyAuth(response.data ?? response, authDialogMode.value === 'register' || rememberMe.value)
    resetCaptcha()
    authDialogOpen.value = false
    if (authRedirect.value) {
      const target = authRedirect.value
      authRedirect.value = null
      await navigateTo(target)
    }
  } catch (error) {
    showFeedback('error', resolveApiError(error))
    // 密码错一次之后，后端就要求图形验证码了：直接把验证码亮出来并换一张新图
    if (authDialogMode.value === 'login' && loginMethod.value === 'password'
      && (Number(error?.code) === 40102 || Number(error?.code) === 40105)) {
      await loadCaptcha()
    }
  } finally {
    submitting.value = false
  }
}

const switchMode = (mode) => {
  authDialogMode.value = mode
  code.value = ''
  confirmPassword.value = ''
  resetCaptcha()
  apiError.value = ''
  apiSuccess.value = ''
  formRef.value?.resetValidation()
}

const switchLoginMethod = (method) => {
  loginMethod.value = method
  code.value = ''
  password.value = ''
  resetCaptcha()
  apiError.value = ''
  apiSuccess.value = ''
  formRef.value?.resetValidation()
}

const sendCode = async () => {
  apiError.value = ''
  apiSuccess.value = ''
  if (sendingCode.value) return
  if (!email.value || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
    showFeedback('error', '请先输入正确的邮箱地址')
    return
  }
  if (authDialogMode.value === 'reset') {
    showFeedback('error', '找回密码发码接口尚未接入')
    return
  }

  sendingCode.value = true
  try {
    const purpose = authDialogMode.value === 'register' ? 'register' : 'login'
    const response = await sendEmailCode(email.value, purpose)
    showFeedback('success', response.message || '验证码已发送，请注意查收')
    codeSeconds.value = 60
    window.clearInterval(timer)
    timer = window.setInterval(() => {
      codeSeconds.value -= 1
      if (codeSeconds.value <= 0) {
        window.clearInterval(timer)
        sendingCode.value = false
      }
    }, 1000)
  } catch (error) {
    sendingCode.value = false
    showFeedback('error', resolveApiError(error))
  }
}

onBeforeUnmount(() => window.clearInterval(timer))
</script>

<template>
  <VDialog
    v-model="authDialogOpen"
    class="auth-dialog-overlay"
    content-class="auth-dialog-content"
    :z-index="5000"
    :width="$vuetify.display.xs ? 'calc(100% - 20px)' : undefined"
    :max-width="$vuetify.display.xs ? 430 : 860"
    scrim="#111827"
    scrollable
  >
    <VCard class="auth-shell" elevation="0">
      <button class="close-button" type="button" aria-label="关闭" @click="authDialogOpen = false"><PhX /></button>

      <aside class="auth-visual">
        <span class="visual-grid" />
        <div class="visual-brand"><img :src="logoUrl" alt=""><strong>MOODOWN</strong></div>
        <div class="visual-copy">
          <span><PhSparkle weight="fill" /> DIGITAL TREASURE</span>
          <h2>发现值得<br>收藏的数字资源</h2>
          <p>游戏 · 源码 · 漫画 · 小说 · 应用</p>
          <ul>
            <li><PhCheck weight="bold" />收藏和管理喜欢的数字资源</li>
            <li><PhCheck weight="bold" />购买记录与资源更新永久保留</li>
            <li><PhCheck weight="bold" />会员专属折扣与免费下载权益</li>
          </ul>
        </div>
        <img :src="characterUrl" alt="" class="character">
        <span class="visual-cut" />
        <span class="visual-index">01</span>
      </aside>

      <section class="auth-form">
        <span class="form-rail rail-top" />
        <span class="form-rail rail-bottom" />
        <span class="form-code">AUTH / GATE</span>
        <button v-if="authDialogMode === 'reset'" class="back-login" type="button" @click="openLogin"><PhArrowLeft />返回登录</button>
        <div class="form-heading">
          <h1>{{ modeCopy.title }}</h1>
          <p>{{ modeCopy.subtitle }}</p>
        </div>

        <div v-if="authDialogMode !== 'reset'" class="mode-tabs">
          <button :class="{ active: authDialogMode === 'login' }" type="button" @click="switchMode('login')">登录</button>
          <button :class="{ active: authDialogMode === 'register' }" type="button" @click="switchMode('register')">注册</button>
        </div>

        <div v-if="authDialogMode === 'login'" class="login-methods">
          <button type="button" :class="{ active: loginMethod === 'password' }" @click="switchLoginMethod('password')">账号密码</button>
          <button type="button" :class="{ active: loginMethod === 'email_code' }" @click="switchLoginMethod('email_code')">邮箱验证码</button>
        </div>

        <VForm ref="formRef" class="fields" @submit.prevent="submitAuth">
          <VTextField v-model.trim="email" color="primary" :label="accountLabel" :placeholder="accountPlaceholder" :type="loginMethod === 'password' && authDialogMode === 'login' ? 'text' : 'email'" :autocomplete="loginMethod === 'password' && authDialogMode === 'login' ? 'username' : 'email'" :rules="accountInputRules" variant="outlined" density="comfortable">
            <template #prepend-inner><PhEnvelope /></template>
          </VTextField>

          <div v-if="needsCode" class="code-field">
            <VTextField v-model.trim="code" color="primary" label="邮箱验证码" placeholder="请输入 6 位验证码" inputmode="numeric" maxlength="6" autocomplete="one-time-code" :rules="codeRules" variant="outlined" density="comfortable">
              <template #prepend-inner><PhPaperPlaneTilt /></template>
            </VTextField>
            <VBtn class="code-send-button" :class="{ 'is-counting': sendingCode }" variant="tonal" color="primary" height="48" :loading="sendingCode && !codeSeconds" :disabled="!email || sendingCode" @click="sendCode">
              {{ sendingCode ? `${codeSeconds}s` : '发送验证码' }}
            </VBtn>
          </div>

          <VTextField v-if="needsPassword" v-model="password" color="primary" :label="authDialogMode === 'reset' ? '设置新密码' : '密码'" placeholder="至少 6 位字符" :autocomplete="authDialogMode === 'login' ? 'current-password' : 'new-password'" :rules="passwordRules" variant="outlined" density="comfortable" :type="showPassword ? 'text' : 'password'">
            <template #prepend-inner><PhLockKey /></template>
            <template #append-inner>
              <button class="field-icon" type="button" @click="showPassword = !showPassword"><PhEyeSlash v-if="showPassword" /><PhEye v-else /></button>
            </template>
          </VTextField>

          <div v-if="authDialogMode === 'login' && loginMethod === 'password' && needCaptcha" class="captcha-field">
            <VTextField v-model.trim="captchaCode" color="primary" label="图形验证码" placeholder="输入右侧 4 位字符" maxlength="4" autocomplete="off" :rules="captchaRules" variant="outlined" density="comfortable"><template #prepend-inner><PhShieldCheck /></template></VTextField>
            <button class="captcha-image" type="button" title="看不清？换一张" :disabled="loadingCaptcha" @click="loadCaptcha">
              <img v-if="captchaImage" :src="captchaImage" alt="图形验证码" />
              <span v-else>{{ loadingCaptcha ? '加载中…' : '点击获取' }}</span>
            </button>
          </div>

          <VTextField v-if="authDialogMode !== 'login'" v-model="confirmPassword" color="primary" label="确认密码" placeholder="请再次输入密码" autocomplete="new-password" :rules="confirmPasswordRules" variant="outlined" density="comfortable" :type="showConfirmPassword ? 'text' : 'password'">
            <template #prepend-inner><PhLockKey /></template>
            <template #append-inner>
              <button class="field-icon" type="button" aria-label="显示或隐藏确认密码" @click="showConfirmPassword = !showConfirmPassword"><PhEyeSlash v-if="showConfirmPassword" /><PhEye v-else /></button>
            </template>
          </VTextField>

          <div class="form-options">
            <VCheckbox v-if="authDialogMode === 'register'" v-model="agreed" color="primary" density="compact" hide-details>
              <template #label><span>我已阅读并同意 <NuxtLink to="/terms" @click="authDialogOpen = false">用户协议</NuxtLink> 和 <NuxtLink to="/privacy" @click="authDialogOpen = false">隐私政策</NuxtLink></span></template>
            </VCheckbox>
            <VCheckbox v-else-if="authDialogMode === 'login'" v-model="rememberMe" color="primary" density="compact" label="记住登录状态" hide-details />
            <button v-if="authDialogMode === 'login' && loginMethod === 'password'" type="button" @click="openResetPassword">忘记密码？</button>
          </div>

          <VBtn color="primary" block size="large" type="submit" :loading="submitting" :disabled="authDialogMode === 'register' && !agreed">
            <PhCheck />{{ modeCopy.button }}
          </VBtn>
        </VForm>

        <div v-if="authDialogMode !== 'reset'" class="social-login">
          <span>其他登录方式</span>
          <div>
            <VBtn variant="outlined" class="wechat"><PhWechatLogo weight="fill" />微信登录</VBtn>
            <VBtn variant="outlined" class="qq"><b>QQ</b> QQ登录</VBtn>
          </div>
        </div>
      </section>
    </VCard>

    <VSnackbar v-model="feedbackOpen" color="surface" location="top center" :timeout="3600" class="auth-feedback" :class="apiError ? 'is-error' : 'is-success'">
      <div class="feedback-content">
        <span class="feedback-icon"><VIcon :icon="feedbackIcon" size="16" /></span>
        <span class="feedback-message">{{ feedbackMessage }}</span>
      </div>
      <template #actions>
        <VBtn icon="mdi-close" size="small" variant="text" aria-label="关闭提示" @click="closeFeedback" />
      </template>
    </VSnackbar>
  </VDialog>
</template>

<style scoped>
.auth-shell{display:grid;position:relative;min-height:610px;padding:18px 8px 14px 0;grid-template-columns:310px minmax(0,1fr);overflow:visible!important;border:0;border-radius:0!important;background:transparent!important;box-shadow:none!important}.auth-shell::before{position:absolute;z-index:-2;inset:34px 0 0 266px;background:rgba(19,30,46,.18);content:"";filter:blur(24px)}.close-button{position:absolute;z-index:8;top:34px;right:23px;display:grid;width:34px;height:34px;place-items:center;border:1px solid #dce4ee;border-radius:5px 15px 5px 5px;background:#f7f9fc;color:#596371;cursor:pointer;clip-path:polygon(0 0,72% 0,100% 28%,100% 100%,0 100%)}.close-button svg{width:18px}.auth-visual{position:relative;z-index:3;min-height:560px;margin:22px -28px 22px 0;padding:29px 52px 29px 28px;overflow:hidden;color:#fff;background:linear-gradient(155deg,#1e63c8 0%,#3b82f6 54%,#22a2b9 100%);clip-path:polygon(0 0,78% 0,100% 9%,91% 37%,100% 46%,90% 75%,100% 91%,77% 100%,0 100%,8% 84%,0 70%,7% 48%,0 30%);filter:drop-shadow(0 18px 25px rgba(25,73,138,.22))}.auth-visual::after{position:absolute;inset:9px 34px 9px 8px;border:1px solid rgba(255,255,255,.28);content:"";clip-path:polygon(0 0,81% 0,100% 8%,91% 37%,100% 46%,90% 75%,100% 91%,79% 100%,0 100%,7% 84%,0 70%,6% 48%,0 30%)}.visual-grid{position:absolute;inset:0;opacity:.18;background-image:linear-gradient(rgba(255,255,255,.3) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.3) 1px,transparent 1px);background-size:24px 24px;transform:skewY(-8deg) scale(1.2)}.auth-visual::before{position:absolute;top:-70px;right:-90px;width:220px;height:220px;border:38px solid rgba(255,255,255,.1);border-radius:50%;content:""}.visual-brand{position:relative;z-index:2;display:flex;align-items:center;gap:9px;font-size:13px;letter-spacing:.1em}.visual-brand img{width:38px;height:38px;padding:3px;border-radius:3px 12px 3px 3px;background:rgba(255,255,255,.92);object-fit:contain;clip-path:polygon(0 0,75% 0,100% 25%,100% 100%,0 100%)}.visual-copy{position:relative;z-index:2;margin-top:82px}.visual-copy>span{display:flex;align-items:center;gap:5px;color:#dff8ff;font-size:9px;font-weight:700;letter-spacing:.12em}.visual-copy h2{margin:13px 0 9px;font-size:28px;line-height:1.35}.visual-copy p{color:rgba(255,255,255,.78);font-size:10px}.character{position:absolute;z-index:2;right:-51px;bottom:2px;width:275px;filter:drop-shadow(0 14px 18px rgba(19,56,104,.28))}.visual-cut{position:absolute;right:-42px;bottom:-48px;width:150px;height:150px;border:24px solid rgba(255,255,255,.13);transform:rotate(35deg)}.visual-index{position:absolute;z-index:3;left:21px;bottom:21px;color:rgba(255,255,255,.4);font-size:31px;font-weight:900;letter-spacing:.08em}.auth-form{position:relative;z-index:2;margin:0;padding:47px 43px 31px 65px;background:#fff;clip-path:polygon(0 7%,6% 3%,6% 0,92% 0,100% 7%,100% 88%,94% 88%,94% 96%,87% 100%,8% 100%,0 92%,0 75%,3% 72%,0 68%);filter:drop-shadow(0 20px 32px rgba(32,44,61,.17))}.auth-form::before{position:absolute;z-index:-1;inset:8px;border:1px solid #dfe6ef;content:"";clip-path:polygon(0 7%,5% 3%,5% 0,92% 0,100% 7%,100% 88%,94% 88%,94% 96%,87% 100%,8% 100%,0 92%,0 75%,3% 72%,0 68%)}.form-rail{position:absolute;height:3px;background:#3b82f6}.rail-top{top:0;left:38%;width:28%}.rail-bottom{right:13%;bottom:0;width:25%;background:#2bb2be}.form-code{position:absolute;top:17px;right:60px;color:#b4bdc8;font-size:8px;font-weight:700;letter-spacing:.18em}.back-login{display:flex;margin-bottom:18px;padding:0;align-items:center;gap:5px;border:0;background:none;color:#778290;cursor:pointer;font-size:11px}.form-heading h1{margin:0;color:#1e2631;font-size:27px}.form-heading p{margin:7px 0 0;color:#8a94a1;font-size:11px}.mode-tabs{display:grid;margin:25px 0 20px;padding:4px;grid-template-columns:1fr 1fr;background:#f2f5f8;clip-path:polygon(0 0,96% 0,100% 35%,96% 100%,4% 100%,0 65%)}.mode-tabs button{height:36px;border:0;background:transparent;color:#7b8592;cursor:pointer;font-weight:650;clip-path:polygon(4% 0,96% 0,100% 50%,96% 100%,4% 100%,0 50%)}.mode-tabs button.active{background:#fff;color:#2675e3;box-shadow:0 3px 10px rgba(43,55,72,.09)}.fields{display:grid;margin-top:22px;gap:13px}.fields :deep(.v-field){border-radius:4px 12px 4px 4px;clip-path:polygon(0 0,96% 0,100% 25%,100% 100%,0 100%)}.fields :deep(.v-field__prepend-inner svg){width:18px;color:#7c8794}.code-field{display:grid;grid-template-columns:minmax(0,1fr) 112px;gap:8px}.captcha-field{display:grid;grid-template-columns:minmax(0,1fr) 120px;align-items:start;gap:8px}.captcha-image{display:grid;height:48px;padding:0;place-items:center;overflow:hidden;border:1px solid #dbe3ee;border-radius:10px;background:#f4f7fb;color:#8a94a1;cursor:pointer;font-size:11px}.captcha-image img{display:block;width:100%;height:100%;object-fit:contain}.captcha-image:disabled{cursor:progress}.code-field :deep(.v-btn){font-size:10px;clip-path:polygon(0 0,88% 0,100% 25%,100% 100%,12% 100%,0 75%)}.field-icon{display:grid;padding:0;border:0;background:none;color:#778391;cursor:pointer}.field-icon svg{width:18px}.form-options{display:flex;min-height:26px;align-items:center;justify-content:space-between;color:#7d8794;font-size:10px}.form-options :deep(.v-checkbox){flex:none}.form-options :deep(.v-label){font-size:10px}.form-options button,.form-options a{border:0;background:none;color:#3b82f6;cursor:pointer;text-decoration:none}.fields>.v-btn{font-weight:750;clip-path:polygon(0 0,96% 0,100% 28%,100% 100%,4% 100%,0 72%)}.fields>.v-btn svg{margin-right:6px}.social-login{margin-top:22px;text-align:center}.social-login>span{display:flex;align-items:center;gap:10px;color:#a0a8b2;font-size:9px}.social-login>span::before,.social-login>span::after{height:1px;flex:1;background:#edf0f3;content:""}.social-login>div{display:grid;margin-top:13px;grid-template-columns:1fr 1fr;gap:9px}.social-login :deep(.v-btn){font-size:11px;border-radius:3px 10px 3px 3px;clip-path:polygon(0 0,92% 0,100% 25%,100% 100%,8% 100%,0 75%)}.wechat{color:#239b5d!important}.qq{color:#2386d8!important}.qq b{display:grid;width:20px;height:20px;margin-right:6px;place-items:center;border-radius:50%;background:#2386d8;color:#fff;font-size:8px}
@media(max-width:600px){.auth-shell{min-height:100%;padding:0;grid-template-columns:1fr;overflow:hidden!important;background:#fff!important}.auth-shell::before{display:none}.auth-visual{height:148px;min-height:148px;margin:0;padding:18px 22px;clip-path:polygon(0 0,100% 0,100% 82%,88% 100%,0 100%);filter:none}.auth-visual::after{display:none}.visual-brand img{width:32px;height:32px}.visual-copy{margin-top:19px}.visual-copy h2{margin:7px 0 0;font-size:19px}.visual-copy p,.visual-copy>span,.visual-index{display:none}.character{right:8px;width:150px}.auth-form{margin:-1px 0 0;padding:27px 20px;clip-path:none;filter:none}.auth-form::before,.form-rail,.form-code{display:none}.form-heading h1{font-size:23px}.mode-tabs{margin:18px 0 15px}.fields{margin-top:17px}.close-button{top:12px;right:12px;background:rgba(255,255,255,.88)}}

/* Digital pass layout: a calm brand canvas with one floating ticket-shaped form. */
.auth-shell{min-height:590px;padding:0;grid-template-columns:440px minmax(0,1fr);overflow:visible!important}.auth-shell::before{inset:42px 20px 26px 45px;border-radius:28px;background:rgba(25,45,74,.22);filter:blur(30px)}.auth-visual{z-index:1;min-height:560px;margin:15px 0;padding:36px 78px 34px 38px;border-radius:24px;clip-path:none;filter:none;box-shadow:0 22px 55px rgba(34,91,164,.22)}.auth-visual::after{inset:12px;border:1px solid rgba(255,255,255,.2);border-radius:17px;clip-path:none}.auth-visual::before{top:-95px;right:-70px;width:270px;height:270px;border-width:52px}.visual-grid{opacity:.11;background-size:28px 28px}.visual-brand img{border-radius:11px;clip-path:none}.visual-copy{margin-top:61px}.visual-copy h2{font-size:30px}.visual-copy ul{display:grid;margin:30px 0 0;padding:0;gap:13px;list-style:none}.visual-copy li{display:flex;align-items:center;gap:8px;color:rgba(255,255,255,.88);font-size:11px}.visual-copy li svg{width:15px;height:15px;padding:3px;border-radius:50%;background:rgba(255,255,255,.18)}.character{right:-18px;bottom:0;width:250px;opacity:.94}.visual-index{left:35px;bottom:26px;font-size:24px}.visual-cut{right:42px;bottom:-71px;width:170px;height:170px;border-width:30px;opacity:.55}.auth-form{z-index:3;min-height:520px;margin:35px 0 35px -62px;padding:48px 43px 31px 54px;border:1px solid #e1e6ed;border-radius:6px 22px 22px 22px;background:#fff;clip-path:none;filter:none;box-shadow:0 22px 48px rgba(31,43,61,.18)}.auth-form::before{z-index:1;top:76px;right:auto;bottom:auto;left:-13px;width:26px;height:52px;border:1px solid #dce4ed;border-right:0;border-radius:26px 0 0 26px;background:#fff;clip-path:none}.auth-form::after{position:absolute;top:0;left:0;width:78px;height:22px;background:linear-gradient(135deg,transparent 49%,#dfe7f1 50%,#dfe7f1 52%,#fff 53%);content:""}.close-button{top:48px;right:18px;border:0;border-radius:50%;clip-path:none}.form-code{top:19px;right:58px}.rail-top{left:93px;width:90px}.rail-bottom{right:42px;width:90px}.mode-tabs{border-radius:10px;clip-path:none}.mode-tabs button{border-radius:8px;clip-path:none}.fields :deep(.v-field){border-radius:10px;clip-path:none}.code-field :deep(.v-btn),.fields>.v-btn,.social-login :deep(.v-btn){border-radius:9px;clip-path:none}.fields>.v-btn{background:linear-gradient(90deg,#3b82f6,#299bd1)!important}.social-login :deep(.v-btn){height:42px}
@media(max-width:760px) and (min-width:601px){.auth-shell{grid-template-columns:350px minmax(0,1fr)}.auth-visual{padding-left:28px}.auth-form{margin-left:-54px;padding-right:30px;padding-left:45px}.character{right:-45px;width:220px}.visual-copy ul{display:none}}
@media(max-width:600px){.auth-shell{min-height:100%;grid-template-columns:1fr}.auth-visual{height:154px;min-height:154px;margin:0;padding:18px 22px;border-radius:0 0 22px 0;box-shadow:none}.auth-visual::after{display:none}.visual-copy{margin-top:18px}.visual-copy ul{display:none}.character{right:4px;width:155px}.auth-form{min-height:0;margin:-12px 0 0;padding:32px 20px 25px;border:0;border-radius:18px 18px 0 0;box-shadow:none}.auth-form::before,.auth-form::after{display:none}.close-button{top:12px;right:12px}.visual-copy p,.visual-copy>span,.visual-index{display:none}}
.login-methods{display:flex;margin:-8px 0 2px;align-items:center;gap:18px;border-bottom:1px solid rgba(var(--v-border-color),.2)}.login-methods button{position:relative;height:36px;padding:0 1px;border:0;background:transparent;color:rgba(var(--v-theme-on-surface),.55);cursor:pointer;font-size:12px;font-weight:600}.login-methods button.active{color:rgb(var(--v-theme-primary))}.login-methods button.active::after{position:absolute;right:0;bottom:-1px;left:0;height:2px;border-radius:2px;background:rgb(var(--v-theme-primary));content:""}
.auth-form{font-size:13px}.fields{gap:2px}.fields :deep(.v-input__details){min-height:20px;padding:3px 12px 0}.fields :deep(.v-messages){min-height:15px;font-size:11px;line-height:15px}.fields :deep(.v-label),.fields :deep(input){font-size:13px}.form-options{min-height:30px;font-size:12px}.form-options :deep(.v-label){font-size:12px;line-height:1.45}.form-options :deep(.v-checkbox-btn){--v-input-control-height:30px}.social-login>span{font-size:11px}.social-login :deep(.v-btn){font-size:12px}.code-field :deep(.v-btn){font-size:11px}.back-login{font-size:12px}.form-heading p{font-size:12px}
.close-button{transition:transform .28s ease,background-color .2s ease,color .2s ease,box-shadow .2s ease}.close-button:hover{background:#fff;color:#2563eb;box-shadow:0 6px 16px rgba(38,117,227,.14);transform:rotate(90deg) scale(1.06)}.close-button:active{transform:rotate(90deg) scale(.94)}.close-button:focus-visible{outline:2px solid rgba(59,130,246,.5);outline-offset:2px}
.auth-feedback{--feedback-color:#3b82f6}.auth-feedback.is-error{--feedback-color:#d85f5f}.auth-feedback.is-success{--feedback-color:#36946f}.auth-feedback :deep(.v-snackbar__wrapper){position:relative;min-width:300px;max-width:min(440px,calc(100vw - 28px));overflow:hidden;border:1px solid rgba(var(--v-border-color),.14);border-radius:10px!important;background:rgb(var(--v-theme-surface))!important;color:rgb(var(--v-theme-on-surface))!important;box-shadow:0 12px 32px rgba(15,23,42,.12)!important}.auth-feedback :deep(.v-snackbar__wrapper)::after{position:absolute;top:0;right:0;left:0;height:1px;background:linear-gradient(90deg,transparent,color-mix(in srgb,var(--feedback-color) 34%,transparent),transparent);content:""}.auth-feedback :deep(.v-snackbar__content){min-width:0;padding:11px 5px 11px 12px}.auth-feedback :deep(.v-snackbar__actions){margin-right:5px}.auth-feedback :deep(.v-btn){width:28px;height:28px;border-radius:7px!important;color:rgba(var(--v-theme-on-surface),.42)}.auth-feedback :deep(.v-btn:hover){background:rgba(var(--v-theme-on-surface),.055);color:rgba(var(--v-theme-on-surface),.68)}.feedback-content{display:flex;min-width:0;align-items:center;gap:10px}.feedback-icon{display:grid;width:30px;height:30px;flex:0 0 30px;place-items:center;border:1px solid color-mix(in srgb,var(--feedback-color) 18%,transparent);border-radius:8px;background:color-mix(in srgb,var(--feedback-color) 8%,transparent);color:var(--feedback-color)}.feedback-message{max-width:330px;overflow:hidden;color:rgba(var(--v-theme-on-surface),.78);font-size:12px;font-weight:550;line-height:1.5;text-overflow:ellipsis;white-space:nowrap}
:global(.auth-dialog-overlay .v-overlay__scrim){background:#111827!important;opacity:.5!important}
.auth-form{border-color:rgba(var(--v-border-color),.22);background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-on-surface));box-shadow:0 22px 48px rgba(15,23,42,.18)}
.auth-form::before{border-color:rgba(var(--v-border-color),.22);background:rgb(var(--v-theme-surface))}
.auth-form::after{background:linear-gradient(135deg,transparent 49%,rgba(var(--v-border-color),.25) 50%,rgba(var(--v-border-color),.25) 52%,rgb(var(--v-theme-surface)) 53%)}
.form-heading h1{color:rgba(var(--v-theme-on-surface),.94)}.form-heading p,.form-options{color:rgba(var(--v-theme-on-surface),.58)}
.mode-tabs{background:rgba(var(--v-theme-on-surface),.055)}.mode-tabs button{color:rgba(var(--v-theme-on-surface),.55)}.mode-tabs button.active{background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-primary));box-shadow:0 3px 10px rgba(15,23,42,.08)}
.login-methods{border-color:rgba(var(--v-border-color),.2)}.login-methods button{color:rgba(var(--v-theme-on-surface),.55)}.login-methods button.active{color:rgb(var(--v-theme-primary))}
.fields :deep(.v-input){background:transparent!important}.fields :deep(.v-field){background-color:rgb(var(--v-theme-surface))!important;color:rgb(var(--v-theme-on-surface))}.fields :deep(.v-field__prepend-inner svg),.field-icon{color:rgba(var(--v-theme-on-surface),.55)}
.fields :deep(.v-field__overlay){background:transparent!important;opacity:0!important}.fields :deep(.v-field__outline){color:rgba(var(--v-theme-on-surface),.24)!important}.fields :deep(.v-field--focused .v-field__outline){color:rgb(var(--v-theme-primary))!important}.fields :deep(.v-field--error .v-field__outline){color:rgb(var(--v-theme-error))!important}
.fields :deep(input:-webkit-autofill),.fields :deep(input:-webkit-autofill:hover),.fields :deep(input:-webkit-autofill:focus){-webkit-text-fill-color:rgb(var(--v-theme-on-surface));box-shadow:0 0 0 1000px rgb(var(--v-theme-surface)) inset!important;caret-color:rgb(var(--v-theme-on-surface));transition:background-color 9999s ease-out 0s}
.social-login>span{color:rgba(var(--v-theme-on-surface),.5)}.social-login>span::before,.social-login>span::after{background:rgba(var(--v-border-color),.18)}
.close-button{border-color:rgba(var(--v-border-color),.2);background:rgb(var(--v-theme-surface));color:rgba(var(--v-theme-on-surface),.62)}.close-button:hover{background:rgb(var(--v-theme-surface));color:rgb(var(--v-theme-primary))}
@media(max-width:600px){.auth-feedback :deep(.v-snackbar__wrapper){max-width:calc(100vw - 24px);margin:10px}.feedback-message{max-width:calc(100vw - 125px)}.auth-shell{background:rgb(var(--v-theme-surface))!important}.auth-form{background:rgb(var(--v-theme-surface))}}
.code-field :deep(.code-send-button){border:1px solid rgba(var(--v-theme-primary),.22);background:rgba(var(--v-theme-primary),.1)!important;color:rgb(var(--v-theme-primary))!important;opacity:1!important}
.code-field :deep(.code-send-button:hover){background:rgba(var(--v-theme-primary),.16)!important}
.code-field :deep(.code-send-button.v-btn--disabled){border-color:rgba(var(--v-theme-on-surface),.16);background:rgba(var(--v-theme-on-surface),.08)!important;color:rgba(var(--v-theme-on-surface),.68)!important;opacity:1!important}
.code-field :deep(.code-send-button.v-btn--disabled.is-counting){border-color:rgba(var(--v-theme-primary),.24);background:rgba(var(--v-theme-primary),.14)!important;color:rgb(var(--v-theme-primary))!important}
.code-field :deep(.code-send-button.v-btn--disabled .v-btn__overlay){opacity:0!important}
.code-field :deep(.code-send-button .v-btn__content){font-weight:650;letter-spacing:0}

/* Mobile auth is a compact, keyboard-safe dialog rather than a full-screen page. */
@media(max-width:600px){
  :global(.auth-dialog-content){
    width:calc(100% - 20px)!important;
    max-width:430px!important;
    max-height:calc(100dvh - max(20px, env(safe-area-inset-top)) - max(20px, env(safe-area-inset-bottom)))!important;
    margin:max(10px, env(safe-area-inset-top)) 10px max(10px, env(safe-area-inset-bottom))!important;
    overflow:hidden!important;
    border-radius:20px!important;
  }
  .auth-shell{
    width:100%;
    min-height:0;
    max-height:inherit;
    overflow-y:auto!important;
    overscroll-behavior:contain;
    border-radius:20px!important;
    scrollbar-width:none;
    -webkit-overflow-scrolling:touch;
  }
  .auth-shell::-webkit-scrollbar{display:none}
  .auth-visual{
    height:118px;
    min-height:118px;
    padding:15px 18px;
    border-radius:0 0 18px 0;
  }
  .visual-brand{gap:7px;font-size:12px}
  .visual-brand img{width:29px;height:29px}
  .visual-copy{margin-top:13px}
  .visual-copy h2{margin-top:5px;font-size:17px;line-height:1.25}
  .character{right:0;bottom:-5px;width:126px}
  .auth-form{
    margin:-9px 0 0;
    padding:25px 17px max(20px, env(safe-area-inset-bottom));
    border-radius:17px 17px 0 0;
  }
  .close-button{top:10px;right:10px;width:32px;height:32px}
  .form-heading h1{font-size:21px}
  .form-heading p{margin-top:5px;font-size:11px;line-height:1.5}
  .mode-tabs{margin:15px 0 13px}
  .login-methods{margin:-5px 0 2px}
  .fields{margin-top:14px;gap:1px}
  .fields :deep(.v-field__input){min-height:48px;padding-top:8px;padding-bottom:8px}
  .fields :deep(input){font-size:16px!important;line-height:1.35}
  .code-field{grid-template-columns:minmax(0,1fr) 104px;gap:7px}
  .form-options{align-items:flex-start;gap:8px;font-size:11px}
  .form-options :deep(.v-label){font-size:11px}
  .social-login{margin-top:16px}
  .social-login>div{margin-top:10px;gap:7px}
  .social-login :deep(.v-btn){height:40px;padding:0 9px!important;font-size:11px}
}
</style>
