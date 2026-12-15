import { http, unwrapResponse } from './http'

export async function loginAdmin(payload) {
  return unwrapResponse(await http.post('/auth/login', payload))
}

export async function getLoginCaptcha() {
  return unwrapResponse(await http.get('/auth/captcha'))
}

export async function getCurrentAdmin() {
  const data = unwrapResponse(await http.get('/auth/me'))
  return data?.admin || data
}

export async function logoutAdmin() {
  return unwrapResponse(await http.post('/auth/logout'))
}
