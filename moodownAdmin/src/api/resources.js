import { http, unwrapResponse } from './http'

export async function getResources(params = {}) {
  return unwrapResponse(await http.get('/resources', { params }))
}

export async function getResource(id) {
  return unwrapResponse(await http.get(`/resources/${id}`))
}

export async function createResource(payload) {
  return unwrapResponse(await http.post('/resources', payload))
}

export async function updateResource(id, payload) {
  return unwrapResponse(await http.put(`/resources/${id}`, payload))
}

export async function deleteResource(id) {
  return unwrapResponse(await http.delete(`/resources/${id}`))
}

export async function approveResource(id) {
  return unwrapResponse(await http.post(`/resources/${id}/approve`))
}

export async function rejectResource(id, reason) {
  return unwrapResponse(await http.post(`/resources/${id}/reject`, { reason }))
}

export async function offlineResource(id) {
  return unwrapResponse(await http.post(`/resources/${id}/offline`))
}

export async function getResourceChapters(id) {
  return unwrapResponse(await http.get(`/resources/${id}/chapters`))
}

export async function importResourceChapters(id) {
  return unwrapResponse(await http.post(`/resources/${id}/chapters/import`))
}

export async function createResourceChapter(id, payload) {
  return unwrapResponse(await http.post(`/resources/${id}/chapters`, payload))
}

export async function rebuildResourceFileTree(id, file) {
  const body = new FormData()
  body.append('file', file)
  return unwrapResponse(await http.post(`/resources/${id}/file-tree/rebuild`, body, {
    headers: { 'Content-Type': 'multipart/form-data' },
    timeout: 600000,
  }))
}

export async function updateResourceChapterAccess(id, payload) {
  return unwrapResponse(await http.put(`/resources/${id}/chapters/access`, payload))
}

export async function deleteResourceChapter(resourceId, chapterId) {
  return unwrapResponse(await http.delete(`/resources/${resourceId}/chapters/${chapterId}`))
}
