import { http, unwrapResponse } from './http'

export async function getNavigations(params = {}) {
  return unwrapResponse(await http.get('/navigations', { params }))
}

export async function createNavigation(payload) {
  return unwrapResponse(await http.post('/navigations', payload))
}

export async function updateNavigation(id, payload) {
  return unwrapResponse(await http.put(`/navigations/${id}`, payload))
}

export async function deleteNavigation(id) {
  return unwrapResponse(await http.delete(`/navigations/${id}`))
}

export async function reorderNavigations(payload) {
  return unwrapResponse(await http.put('/navigations/reorder', payload))
}

export async function createNavigationsFromCategories(payload) {
  return unwrapResponse(await http.post('/navigations/from-categories', payload))
}

export async function copyNavigationsFrom(payload) {
  return unwrapResponse(await http.post('/navigations/copy-from', payload))
}
