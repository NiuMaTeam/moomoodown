import { useApiClient } from '~/composables/useApiClient'

export function useUploadApi() {
  const { request } = useApiClient()

  /**
   * 上传图片（头像等）
   * @param {File} file
   * @param {string} [subdir]
   */
  const uploadImage = (file, subdir = 'avatar') => {
    const body = new FormData()
    body.append('file', file)
    if (subdir) body.append('subdir', subdir)

    return request('/uploads', {
      method: 'POST',
      auth: true,
      unwrap: true,
      body
    })
  }

  return { uploadImage }
}
