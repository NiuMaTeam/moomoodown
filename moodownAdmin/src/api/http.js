import axios from 'axios'
import { clearAdminSession, getAccessToken, getRefreshToken, updateSessionTokens } from './session'

const baseURL = import.meta.env.VITE_API_BASE_URL || '/admin'
const createRequestId = () => globalThis.crypto?.randomUUID?.()
  || `admin_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`

/** 与后端 UnauthorizedException 对齐 */
const AUTH_EXPIRED_CODES = new Set([40101])

export const http = axios.create({
  baseURL,
  timeout: 15000,
  headers: { 'Content-Type': 'application/json' },
})

let refreshPromise = null

http.interceptors.request.use((config) => {
  const token = getAccessToken()
  if (token) config.headers.Authorization = `Bearer ${token}`
  config.headers['X-Request-Id'] ||= createRequestId()
  return config
})

function getBusinessCode(errorOrPayload) {
  if (errorOrPayload == null) return null
  if (typeof errorOrPayload === 'number') return errorOrPayload
  if (Object.prototype.hasOwnProperty.call(errorOrPayload, 'code')) {
    return Number(errorOrPayload.code)
  }
  return Number(errorOrPayload?.response?.data?.code ?? errorOrPayload?.code)
}

function isAuthExpiredError(error) {
  const status = error?.response?.status
  const code = getBusinessCode(error)
  return status === 401 || AUTH_EXPIRED_CODES.has(code)
}

function shouldAttemptRefresh(config) {
  if (!config || config._retried) return false
  if (!getRefreshToken()) return false
  const url = String(config.url || '')
  return !url.includes('/auth/login') && !url.includes('/auth/refresh')
}

function createBusinessError(payload, response) {
  const businessError = new Error(payload?.message || '请求失败')
  businessError.code = Number(payload?.code)
  businessError.requestId = payload?.request_id || response?.headers?.['x-request-id'] || ''
  businessError.response = response
  return businessError
}

async function refreshAndRetry(original) {
  original._retried = true
  try {
    refreshPromise ||= axios.post(`${baseURL}/auth/refresh`, { refresh_token: getRefreshToken() }, {
      headers: { 'X-Request-Id': createRequestId() },
    })
      .then(({ data }) => {
        if (data && Object.prototype.hasOwnProperty.call(data, 'code') && Number(data.code) !== 0) {
          const err = new Error(data.message || '登录状态已失效')
          err.code = Number(data.code)
          throw err
        }
        return data?.data || data
      })
      .finally(() => { refreshPromise = null })

    const refreshed = await refreshPromise
    updateSessionTokens(refreshed.access_token, refreshed.refresh_token)
    original.headers = original.headers || {}
    original.headers.Authorization = `Bearer ${refreshed.access_token}`
    return http(original)
  } catch (refreshError) {
    clearAdminSession()
    if (location.pathname !== '/login') {
      location.assign(`/login?redirect=${encodeURIComponent(location.pathname + location.search)}`)
    }
    return Promise.reject(refreshError)
  }
}

http.interceptors.response.use(
  async (response) => {
    const payload = response.data
    if (payload && Object.prototype.hasOwnProperty.call(payload, 'code') && Number(payload.code) !== 0) {
      const businessError = createBusinessError(payload, response)
      if (isAuthExpiredError(businessError) && shouldAttemptRefresh(response.config)) {
        return refreshAndRetry(response.config)
      }
      return Promise.reject(businessError)
    }
    return response
  },
  async (error) => {
    if (isAuthExpiredError(error) && shouldAttemptRefresh(error.config)) {
      return refreshAndRetry(error.config)
    }
    return Promise.reject(error)
  },
)

export function unwrapResponse(response) {
  return response?.data?.data ?? response?.data
}

export function getApiError(error, fallback = '请求失败，请稍后重试') {
  const message = error?.response?.data?.message || error?.response?.data?.error || error?.message || fallback
  const requestId = error?.requestId
    || error?.response?.data?.request_id
    || error?.response?.headers?.['x-request-id']
    || error?.response?.headers?.['request-id']
  return requestId ? `${message}（Request ID：${requestId}）` : message
}
