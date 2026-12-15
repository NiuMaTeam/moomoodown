import { http, unwrapResponse } from './http'

export async function getMembershipLevels(params = {}) {
  return unwrapResponse(await http.get('/membership-levels', { params }))
}

export async function getMembershipLevel(id) {
  return unwrapResponse(await http.get(`/membership-levels/${id}`))
}

export async function createMembershipLevel(payload) {
  return unwrapResponse(await http.post('/membership-levels', payload))
}

export async function updateMembershipLevel(id, payload) {
  return unwrapResponse(await http.put(`/membership-levels/${id}`, payload))
}

export async function updateMembershipLevelStatus(id, status) {
  return unwrapResponse(await http.patch(`/membership-levels/${id}/status`, { status }))
}

export async function deleteMembershipLevel(id) {
  return unwrapResponse(await http.delete(`/membership-levels/${id}`))
}

export async function getUserLevels(params = {}) {
  return unwrapResponse(await http.get('/user-levels', { params }))
}

export async function createUserLevel(payload) {
  return unwrapResponse(await http.post('/user-levels', payload))
}

export async function updateUserLevel(id, payload) {
  return unwrapResponse(await http.put(`/user-levels/${id}`, payload))
}

export async function updateUserLevelStatus(id, status) {
  return unwrapResponse(await http.patch(`/user-levels/${id}/status`, { status }))
}

export async function deleteUserLevel(id) {
  return unwrapResponse(await http.delete(`/user-levels/${id}`))
}
