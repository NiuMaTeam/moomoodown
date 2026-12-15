import { http, unwrapResponse } from './http'

export async function getDashboardSummary() {
  return unwrapResponse(await http.get('/dashboard/summary'))
}

export async function getDashboardTrends(range = '30d') {
  return unwrapResponse(await http.get('/dashboard/trends', { params: { range } }))
}
