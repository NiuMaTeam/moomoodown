import { defineStore } from 'pinia'
import { getCurrentAdmin, loginAdmin, logoutAdmin } from '@/api/auth'
import { clearAdminSession, updateSessionTokens } from '@/api/session'

export const useAuthStore = defineStore('auth', () => {
  const token = ref('')
  const refreshToken = ref('')
  const expiresIn = ref(0)
  const user = ref(null)
  const rememberedUsername = ref('')
  const justLoggedIn = ref(false)
  const isAuthenticated = computed(() => Boolean(token.value))
  const capabilities = computed(() => Array.isArray(user.value?.capabilities) ? user.value.capabilities : [])
  const roles = computed(() => Array.isArray(user.value?.roles) ? user.value.roles : [])
  const can = capability => !capability || capabilities.value.includes(capability)

  async function login(payload) {
    const result = await loginAdmin({
      username: payload.username.trim(),
      password: payload.password,
      ...(payload.captcha_token ? { captcha_token: payload.captcha_token, captcha_code: payload.captcha_code || '' } : {}),
    })
    if (!result?.access_token || !result?.refresh_token || !result?.admin) {
      throw new Error('登录响应缺少 Token 或管理员信息')
    }
    token.value = result.access_token
    refreshToken.value = result.refresh_token
    expiresIn.value = Number(result.expires_in || 0)
    user.value = result.admin
    rememberedUsername.value = payload.remember ? payload.username.trim() : ''
    updateSessionTokens(result.access_token, result.refresh_token)
    justLoggedIn.value = true
    return result
  }

  function consumeLoginNotice() {
    if (!justLoggedIn.value) return false
    justLoggedIn.value = false
    return true
  }

  async function fetchCurrentAdmin() {
    if (!token.value) return null
    user.value = await getCurrentAdmin()
    return user.value
  }

  async function logout() {
    try {
      if (token.value) await logoutAdmin()
    } finally {
      token.value = ''
      refreshToken.value = ''
      expiresIn.value = 0
      user.value = null
      clearAdminSession()
    }
  }

  return { token, refreshToken, expiresIn, user, rememberedUsername, isAuthenticated, capabilities, roles, can, login, fetchCurrentAdmin, logout, consumeLoginNotice }
}, {
  persist: {
    key: 'moodown_admin_auth',
    pick: ['token', 'refreshToken', 'expiresIn', 'user', 'rememberedUsername'],
  },
})
