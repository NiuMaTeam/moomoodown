import { http, unwrapResponse } from './http'

export const getTestDataSummary = async () => unwrapResponse(await http.get('/test-data'))
export const generateTestData = async confirmation => unwrapResponse(await http.post('/test-data/generate', { confirmation }))
export const cleanupTestData = async confirmation => unwrapResponse(await http.post('/test-data/cleanup', { confirmation }))
