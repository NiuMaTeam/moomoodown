const STORAGE_KEY = 'moodown_admin_auth'

export function readAdminSession() {
  try {
    return JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}')
  } catch {
    return {}
  }
}

export function getAccessToken() {
  return readAdminSession().token || ''
}

export function getRefreshToken() {
  return readAdminSession().refreshToken || ''
}

export function updateSessionTokens(accessToken, refreshToken) {
  const current = readAdminSession()
  localStorage.setItem(STORAGE_KEY, JSON.stringify({
    ...current,
    token: accessToken,
    refreshToken: refreshToken || current.refreshToken || '',
  }))
}

export function clearAdminSession() {
  localStorage.removeItem(STORAGE_KEY)
}
