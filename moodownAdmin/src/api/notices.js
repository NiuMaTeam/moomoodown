import { http, unwrapResponse } from './http'
export const getNotices = async (params = {}) => unwrapResponse(await http.get('/notices', { params }))
export const createNotice = async data => unwrapResponse(await http.post('/notices', data))
export const updateNotice = async (id, data) => unwrapResponse(await http.put(`/notices/${id}`, data))
export const updateNoticeStatus = async (id, status) => unwrapResponse(await http.patch(`/notices/${id}/status`, { status }))
export const deleteNotice = async id => unwrapResponse(await http.delete(`/notices/${id}`))
