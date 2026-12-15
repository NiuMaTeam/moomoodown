import { http, unwrapResponse } from './http'

export async function getFiles(params = {}) {
  return unwrapResponse(await http.get('/files', { params }))
}

export async function getFile(id) {
  return unwrapResponse(await http.get(`/files/${id}`))
}

export async function uploadFile(file, subdir = '', disk = '') {
  const form = new FormData()
  form.append('file', file)
  if (subdir) form.append('subdir', subdir)
  if (disk) form.append('disk', disk)
  return unwrapResponse(await http.post('/files/upload', form, {
    headers: { 'Content-Type': 'multipart/form-data' },
    timeout: 600000,
  }))
}

export async function deleteFile(id) {
  return unwrapResponse(await http.delete(`/files/${id}`))
}
