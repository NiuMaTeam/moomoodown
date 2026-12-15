import { http, unwrapResponse } from './http'

export const getRoles = async () => unwrapResponse(await http.get('/roles'))
export const getCapabilities = async () => unwrapResponse(await http.get('/roles/capabilities'))
export const getRoleUsers = async params => unwrapResponse(await http.get('/roles/users', { params }))
export const createRole = async payload => unwrapResponse(await http.post('/roles', payload))
export const updateRole = async (id, payload) => unwrapResponse(await http.put(`/roles/${id}`, payload))
export const saveRoleCapabilities = async (id, capabilityIds) => unwrapResponse(await http.put(`/roles/${id}/capabilities`, { capability_ids: capabilityIds }))
export const saveUserRoles = async (id, roleIds) => unwrapResponse(await http.put(`/roles/users/${id}`, { role_ids: roleIds }))
