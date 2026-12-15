import { http, unwrapResponse } from './http'

export async function getBaiduPanStatus() {
  return unwrapResponse(await http.get('/baidu-pan/status'))
}

export async function getBaiduPanAuthorizeUrl() {
  return unwrapResponse(await http.get('/baidu-pan/oauth/url'))
}

export async function unbindBaiduPan() {
  return unwrapResponse(await http.post('/baidu-pan/unbind'))
}

export async function getBaiduPanDownloadUrl(fsId) {
  return unwrapResponse(await http.post('/baidu-pan/download-url', { fs_id: fsId }))
}

/** 浏览 / 搜索网盘应用目录 */
export async function listBaiduPanFiles(params = {}) {
  return unwrapResponse(await http.get('/baidu-pan/files', { params }))
}

/** 将网盘文件导入本地文件库，返回 file 对象或数组 */
export async function importBaiduPanFiles(fsIds) {
  return unwrapResponse(await http.post('/baidu-pan/import', { fs_ids: fsIds }))
}

/** 创建对外分享链接（非临时 dlink） */
export async function createBaiduPanShare(payload) {
  return unwrapResponse(await http.post('/baidu-pan/share', payload))
}
