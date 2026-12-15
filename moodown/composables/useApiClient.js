const ACCESS_TOKEN_KEY = 'moodown-access-token'
const REFRESH_TOKEN_KEY = 'moodown-refresh-token'
const EXPIRES_AT_KEY = 'moodown-token-expires-at'

/** 与后端 UnauthorizedException / 前端未登录约定对齐 */
const AUTH_EXPIRED_CODES = new Set([40101, 40301])

let refreshPromise = null

function readStorageItem(key) {
  if (!import.meta.client) return ''
  return localStorage.getItem(key) || sessionStorage.getItem(key) || ''
}

function getActiveStorage() {
  if (!import.meta.client) return null
  if (localStorage.getItem(ACCESS_TOKEN_KEY) || localStorage.getItem(REFRESH_TOKEN_KEY)) {
    return localStorage
  }
  if (sessionStorage.getItem(ACCESS_TOKEN_KEY) || sessionStorage.getItem(REFRESH_TOKEN_KEY)) {
    return sessionStorage
  }
  return localStorage
}

function createApiError(message, code, data) {
  const error = new Error(message || '请求失败，请稍后重试')
  error.code = code
  error.data = data
  return error
}

function getErrorPayload(error) {
  return error?.data
    || error?.response?._data
    || error?.response?.data
    || null
}

function getBusinessCode(errorOrPayload) {
  if (errorOrPayload == null) return null
  if (typeof errorOrPayload === 'number') return errorOrPayload
  if (Object.prototype.hasOwnProperty.call(errorOrPayload, 'code')) {
    return Number(errorOrPayload.code)
  }
  const payload = getErrorPayload(errorOrPayload)
  if (payload && Object.prototype.hasOwnProperty.call(payload, 'code')) {
    return Number(payload.code)
  }
  return Number(errorOrPayload?.code) || null
}

function isAuthExpiredError(error) {
  const code = getBusinessCode(error)
  if (AUTH_EXPIRED_CODES.has(code)) return true
  const status = error?.statusCode || error?.status || error?.response?.status
  if (status === 401) return true
  const message = String(error?.message || getErrorPayload(error)?.message || '')
  return /token|令牌|登录.*(过期|失效)|未登录/i.test(message)
}

function shouldAttemptRefresh(path, options = {}) {
  if (options._retried) return false
  if (!import.meta.client) return false
  if (!readStorageItem(REFRESH_TOKEN_KEY)) return false
  const url = String(path || '')
  return !url.includes('/auth/login')
    && !url.includes('/auth/refresh')
    && !url.includes('/auth/register')
}

export function useApiClient() {
  const config = useRuntimeConfig()

  const getAccessToken = () => readStorageItem(ACCESS_TOKEN_KEY)
  const getRefreshToken = () => readStorageItem(REFRESH_TOKEN_KEY)

  const persistTokens = (accessToken, refreshToken, expiresIn) => {
    if (!import.meta.client || !accessToken) return
    const storage = getActiveStorage()
    storage.setItem(ACCESS_TOKEN_KEY, accessToken)
    if (refreshToken) storage.setItem(REFRESH_TOKEN_KEY, refreshToken)
    if (expiresIn) {
      storage.setItem(EXPIRES_AT_KEY, String(Date.now() + Number(expiresIn) * 1000))
    }
  }

  const forceReLogin = () => {
    if (!import.meta.client) return
    try {
      const { logout } = useAuthState()
      logout()
    } catch {
      // ignore
    }
    try {
      const { openLogin } = useAuthDialog()
      openLogin()
    } catch {
      // ignore
    }
  }

  const refreshSession = async () => {
    const refreshToken = getRefreshToken()
    if (!refreshToken) {
      throw createApiError('登录已过期，请重新登录', 40101)
    }

    refreshPromise ||= $fetch('/auth/refresh', {
      baseURL: config.public.apiBase,
      method: 'POST',
      body: { refresh_token: refreshToken },
      timeout: 8000,
      headers: { Accept: 'application/json' }
    })
      .then((response) => {
        if (typeof response?.code === 'number' && response.code !== 0) {
          throw createApiError(response.message || '登录已过期，请重新登录', response.code, response.data)
        }
        const data = response?.data !== undefined ? response.data : response
        if (!data?.access_token) {
          throw createApiError('登录已过期，请重新登录', 40101)
        }
        persistTokens(data.access_token, data.refresh_token, data.expires_in)
        try {
          useAuthState().updateTokens(data.access_token, data.refresh_token, data.expires_in)
        } catch {
          // token 已写入即可
        }
        return data
      })
      .finally(() => {
        refreshPromise = null
      })

    return refreshPromise
  }

  const execute = async (path, options = {}) => {
    const { auth = 'auto', unwrap = false, headers = {}, _retried, ...fetchOptions } = options
    const accessToken = getAccessToken()

    if (auth === true && !accessToken) {
      throw createApiError('请先登录', 40301)
    }

    const includeToken = auth !== false && Boolean(accessToken)

    try {
      const response = await $fetch(path, {
        baseURL: config.public.apiBase,
        // 后端未启动时，Nitro 代理会长时间挂起；限制超时避免首屏卡死几十秒
        timeout: 8000,
        ...fetchOptions,
        headers: {
          Accept: 'application/json',
          ...(includeToken ? { Authorization: `Bearer ${accessToken}` } : {}),
          ...headers
        }
      })

      if (typeof response?.code === 'number' && response.code !== 0) {
        throw createApiError(response?.message || '请求失败，请稍后重试', response?.code, response?.data)
      }

      if (unwrap) {
        return response?.data !== undefined ? response.data : response
      }

      return response
    } catch (error) {
      const payload = getErrorPayload(error)
      if (payload && typeof payload.code === 'number' && !error.code) {
        error.code = payload.code
        error.message = payload.message || error.message
        error.data = payload.data
      }
      throw error
    }
  }

  /**
   * @param {string} path
   * @param {{ auth?: boolean|'auto', unwrap?: boolean, headers?: Record<string,string>, _retried?: boolean } & Record<string, any>} [options]
   */
  const request = async (path, options = {}) => {
    try {
      return await execute(path, options)
    } catch (error) {
      if (isAuthExpiredError(error) && shouldAttemptRefresh(path, options)) {
        try {
          await refreshSession()
          return await execute(path, { ...options, _retried: true })
        } catch {
          forceReLogin()
          throw createApiError('登录已过期，请重新登录', 40101)
        }
      }

      if (isAuthExpiredError(error)) {
        forceReLogin()
        throw createApiError('登录已过期，请重新登录', 40101)
      }

      throw error
    }
  }

  return {
    request,
    getAccessToken,
    getRefreshToken,
    refreshSession
  }
}
