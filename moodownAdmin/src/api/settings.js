import { http, unwrapResponse } from './http'

export async function getSettingsGroups() {
  return unwrapResponse(await http.get('/settings/groups'))
}

export async function getSettingsByGroup(group) {
  return unwrapResponse(await http.get(`/settings/${group}`))
}

export async function saveSettings(group, values) {
  return unwrapResponse(await http.put(`/settings/${group}`, { values }))
}

export async function createSettingsGroup(data) { return unwrapResponse(await http.post('/settings/groups', data)) }
export async function updateSettingsGroup(id, data) { return unwrapResponse(await http.put(`/settings/groups/${id}`, data)) }
export async function deleteSettingsGroup(id) { return unwrapResponse(await http.delete(`/settings/groups/${id}`)) }
export async function getConfigItems(params = {}) { return unwrapResponse(await http.get('/settings/items', { params })) }
export async function createConfigItem(data) { return unwrapResponse(await http.post('/settings/items', data)) }
export async function updateConfigItem(id, data) { return unwrapResponse(await http.put(`/settings/items/${id}`, data)) }
export async function deleteConfigItem(id) { return unwrapResponse(await http.delete(`/settings/items/${id}`)) }
