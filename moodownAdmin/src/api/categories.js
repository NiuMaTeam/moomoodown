import { http, unwrapResponse } from './http'

export async function getCategories(params = {}) {
  return unwrapResponse(await http.get('/categories', { params }))
}

export async function getCategoryTree(params = {}) {
  return unwrapResponse(await http.get('/categories/tree', { params }))
}

export async function getCategory(id) {
  return unwrapResponse(await http.get(`/categories/${id}`))
}

export async function createCategory(payload) {
  return unwrapResponse(await http.post('/categories', payload))
}

export async function updateCategory(id, payload) {
  return unwrapResponse(await http.put(`/categories/${id}`, payload))
}

export async function deleteCategory(id) {
  return unwrapResponse(await http.delete(`/categories/${id}`))
}

export async function getCategoryPageConfig(id) {
  return unwrapResponse(await http.get(`/categories/${id}/page-config`))
}

export async function saveCategoryPageConfig(id, payload) {
  return unwrapResponse(await http.put(`/categories/${id}/page-config`, payload))
}
