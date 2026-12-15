const STORAGE_KEYS = Object.freeze({
  accessToken: 'moodown-access-token',
  refreshToken: 'moodown-refresh-token',
  user: 'moodown-auth-user',
  expiresAt: 'moodown-token-expires-at'
})

const normalizeUser = (rawUser = {}) => ({
  ...rawUser,
  name: rawUser.nickname || rawUser.username || rawUser.email?.split('@')[0] || 'MOODOWN 用户',
  avatar: rawUser.avatar_url || rawUser.avatar || '',
  avatarFileId: rawUser.avatar_file_id ?? rawUser.avatarFileId ?? null,
  profileBanner: rawUser.profile_banner_url || rawUser.profileBanner || '',
  profileBannerFileId: rawUser.profile_banner_file_id ?? rawUser.profileBannerFileId ?? null,
  bio: rawUser.bio || '',
  gender: Number(rawUser.gender ?? 0),
  birthday: rawUser.birthday || '',
  level: rawUser.level ?? 1,
  levelName: rawUser.level_name || rawUser.levelName || '新用户',
  levelIcon: rawUser.level_icon_url || rawUser.levelIcon || '',
  levelColor: rawUser.level_color || rawUser.levelColor || '#94a3b8',
  vip: rawUser.membership_name || rawUser.vip || '',
  vipIcon: rawUser.membership_icon_url || rawUser.vipIcon || '',
  vipColor: rawUser.membership_color || rawUser.vipColor || '#f59e0b',
  membershipExpiresAt: rawUser.membership_expires_at || rawUser.membershipExpiresAt || null,
  points: rawUser.points ?? 0,
  balance: Number(rawUser.balance ?? 0),
  joinedAt: rawUser.created_at || rawUser.joinedAt || ''
})

export function useAuthState() {
  const user = useState('auth-user', () => null)
  const initialized = useState('auth-initialized', () => false)
  const isLoggedIn = computed(() => Boolean(user.value))

  const clearStorage = () => {
    if (!import.meta.client) return
    for (const storage of [localStorage, sessionStorage]) {
      Object.values(STORAGE_KEYS).forEach(key => storage.removeItem(key))
    }
    localStorage.removeItem('moodown-mock-user')
  }

  const initAuth = () => {
    if (!import.meta.client || initialized.value) return
    initialized.value = true

    try {
      const savedUser = localStorage.getItem(STORAGE_KEYS.user) || sessionStorage.getItem(STORAGE_KEYS.user)
      const accessToken = localStorage.getItem(STORAGE_KEYS.accessToken) || sessionStorage.getItem(STORAGE_KEYS.accessToken)
      if (savedUser && accessToken) user.value = normalizeUser(JSON.parse(savedUser))
    } catch {
      clearStorage()
    }
  }

  const applyAuth = (authData, remember = true) => {
    if (!authData?.access_token || !authData?.user) {
      throw new Error('登录响应缺少必要的认证信息')
    }

    const account = normalizeUser(authData.user)
    user.value = account
    initialized.value = true

    if (import.meta.client) {
      clearStorage()
      const storage = remember ? localStorage : sessionStorage
      storage.setItem(STORAGE_KEYS.accessToken, authData.access_token)
      if (authData.refresh_token) storage.setItem(STORAGE_KEYS.refreshToken, authData.refresh_token)
      storage.setItem(STORAGE_KEYS.user, JSON.stringify(account))
      if (authData.expires_in) storage.setItem(STORAGE_KEYS.expiresAt, String(Date.now() + Number(authData.expires_in) * 1000))
    }

    return account
  }

  const updateTokens = (accessToken, refreshToken, expiresIn) => {
    if (!import.meta.client || !accessToken) return
    const storage = localStorage.getItem(STORAGE_KEYS.accessToken) || localStorage.getItem(STORAGE_KEYS.refreshToken)
      ? localStorage
      : (sessionStorage.getItem(STORAGE_KEYS.accessToken) || sessionStorage.getItem(STORAGE_KEYS.refreshToken)
        ? sessionStorage
        : localStorage)
    storage.setItem(STORAGE_KEYS.accessToken, accessToken)
    if (refreshToken) storage.setItem(STORAGE_KEYS.refreshToken, refreshToken)
    if (expiresIn != null) {
      storage.setItem(STORAGE_KEYS.expiresAt, String(Date.now() + Number(expiresIn) * 1000))
    }
  }

  const logout = () => {
    user.value = null
    clearStorage()
  }

  const updateProfile = (patch) => {
    if (!user.value) return
    user.value = normalizeUser({ ...user.value, ...patch })
    if (!import.meta.client) return

    const storage = localStorage.getItem(STORAGE_KEYS.accessToken) ? localStorage : sessionStorage
    storage.setItem(STORAGE_KEYS.user, JSON.stringify(user.value))
  }

  return { user, isLoggedIn, initAuth, applyAuth, updateTokens, logout, updateProfile }
}
