import { http, unwrapResponse } from './http'

export async function getOrders(params = {}) {
  return unwrapResponse(await http.get('/orders', { params }))
}

export async function getOrder(id, channel) {
  return unwrapResponse(await http.get(`/orders/${id}`, { params: { channel } }))
}

export async function closeOrder(id, channel, reason = '') {
  return unwrapResponse(await http.post(`/orders/${id}/close`, { channel, reason }))
}

export async function refundOrder(id, channel, reason) {
  return unwrapResponse(await http.post(`/orders/${id}/refund`, { channel, reason }))
}
