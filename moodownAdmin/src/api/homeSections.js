import { http, unwrapResponse } from './http'
import axios from 'axios'

export async function getHomeSections(params = {}) {
  return unwrapResponse(await http.get('/home-sections', { params }))
}

export async function getHomeSection(id) {
  return unwrapResponse(await http.get(`/home-sections/${id}`))
}

export async function createHomeSection(payload) {
  return unwrapResponse(await http.post('/home-sections', payload))
}

export async function updateHomeSection(id, payload) {
  return unwrapResponse(await http.put(`/home-sections/${id}`, payload))
}

export async function updateHomeSectionStatus(id, status) {
  return unwrapResponse(await http.patch(`/home-sections/${id}/status`, { status }))
}

export async function deleteHomeSection(id) {
  return unwrapResponse(await http.delete(`/home-sections/${id}`))
}

export async function saveHomeSectionItems(id, items) {
  return unwrapResponse(await http.put(`/home-sections/${id}/items`, { items }))
}

export async function reorderHomeSections(items) {
  return unwrapResponse(await http.put('/home-sections/reorder', { items }))
}

export async function getHomePreview() {
  return unwrapResponse(await axios.get('/api/home', {
    params: { position: 'home', _t: Date.now() },
    headers: { 'Cache-Control': 'no-cache' }
  }))
}
