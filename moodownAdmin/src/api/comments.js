import { http, unwrapResponse } from './http'

export async function getComments(params = {}) {
  return unwrapResponse(await http.get('/comments', { params }))
}

export async function getComment(id) {
  return unwrapResponse(await http.get(`/comments/${id}`))
}

export async function getCommentRiskConfig() {
  return unwrapResponse(await http.get('/comments/risk-config'))
}

export async function approveComment(id) {
  return unwrapResponse(await http.post(`/comments/${id}/approve`))
}

export async function hideComment(id) {
  return unwrapResponse(await http.post(`/comments/${id}/hide`))
}

export async function rejectComment(id) {
  return unwrapResponse(await http.post(`/comments/${id}/reject`))
}

export async function updateCommentStatus(id, status) {
  return unwrapResponse(await http.patch(`/comments/${id}/status`, { status }))
}

export async function batchCommentStatus(ids, status) {
  return unwrapResponse(await http.post('/comments/batch-status', { ids, status }))
}

export async function deleteComment(id) {
  return unwrapResponse(await http.delete(`/comments/${id}`))
}
