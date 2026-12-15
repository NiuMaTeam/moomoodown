import { http, unwrapResponse } from './http'

export const getFriendLinks = async (params = {}) => unwrapResponse(await http.get('/friend-links', { params }))
export const createFriendLink = async data => unwrapResponse(await http.post('/friend-links', data))
export const updateFriendLink = async (id, data) => unwrapResponse(await http.put(`/friend-links/${id}`, data))
export const updateFriendLinkStatus = async (id, status) => unwrapResponse(await http.patch(`/friend-links/${id}/status`, { status }))
export const deleteFriendLink = async id => unwrapResponse(await http.delete(`/friend-links/${id}`))
