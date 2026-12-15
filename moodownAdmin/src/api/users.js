import { http, unwrapResponse } from './http'

export async function getUsers(params = {}) {
  return unwrapResponse(await http.get('/users', { params }))
}

export async function getUser(id) {
  return unwrapResponse(await http.get(`/users/${id}`))
}

export async function updateUserStatus(id, status) {
  return unwrapResponse(await http.patch(`/users/${id}/status`, { status }))
}

export async function grantUserMembership(id, payload) {
  return unwrapResponse(await http.post(`/users/${id}/membership`, payload))
}

export async function cancelUserMembership(id) {
  return unwrapResponse(await http.delete(`/users/${id}/membership`))
}

export async function cancelUserVerification(id) {
  return unwrapResponse(await http.delete(`/users/${id}/verification`))
}

export async function resetUserPassword(id, password, passwordConfirmation) {
  return unwrapResponse(await http.post(`/users/${id}/reset-password`, {
    password,
    password_confirmation: passwordConfirmation,
  }))
}
