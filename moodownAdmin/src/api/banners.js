import { http, unwrapResponse } from './http'

export async function getBanners(params = {}) {
  return unwrapResponse(await http.get('/banners', { params }))
}

export async function getBanner(id) {
  return unwrapResponse(await http.get(`/banners/${id}`))
}

export async function createBanner(payload) {
  return unwrapResponse(await http.post('/banners', payload))
}

export async function updateBanner(id, payload) {
  return unwrapResponse(await http.put(`/banners/${id}`, payload))
}

export async function updateBannerStatus(id, status) {
  return unwrapResponse(await http.patch(`/banners/${id}/status`, { status }))
}

export async function deleteBanner(id) {
  return unwrapResponse(await http.delete(`/banners/${id}`))
}
