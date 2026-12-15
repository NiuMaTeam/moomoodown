import { http, unwrapResponse } from './http'
export const getVerificationTypes=async()=>unwrapResponse(await http.get('/verifications/types'))
export const createVerificationType=async data=>unwrapResponse(await http.post('/verifications/types',data))
export const updateVerificationType=async(id,data)=>unwrapResponse(await http.put(`/verifications/types/${id}`,data))
export const deleteVerificationType=async id=>unwrapResponse(await http.delete(`/verifications/types/${id}`))
export const getVerificationApplications=async params=>unwrapResponse(await http.get('/verifications/applications',{params}))
export const reviewVerification=async(id,data)=>unwrapResponse(await http.put(`/verifications/applications/${id}/review`,data))
